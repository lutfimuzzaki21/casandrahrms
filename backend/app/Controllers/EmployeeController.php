<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\UserModel;
use App\Models\DepartmentModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class EmployeeController extends ResourceController
{
    protected $employeeModel;
    protected $userModel;
    protected $departmentModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->employeeModel = new EmployeeModel();
        $this->userModel = new UserModel();
        $this->departmentModel = new DepartmentModel();
        helper('filesystem');
    }

    /**
     * Get all employees with filters
     * GET /api/employees
     */
    public function index()
    {
        $filters = [
            'search' => $this->request->getVar('search'),
            'department_id' => $this->request->getVar('department_id'),
            'position_id' => $this->request->getVar('position_id'),
            'status' => $this->request->getVar('status'),
            'employment_type' => $this->request->getVar('employment_type'),
            'order_by' => $this->request->getVar('order_by'),
            'order_dir' => $this->request->getVar('order_dir')
        ];

        $employees = $this->employeeModel->getEmployeesWithFilters($filters);

        return $this->respond([
            'status' => 'success',
            'data' => $employees
        ]);
    }

    /**
     * Get single employee by ID
     * GET /api/employees/:id
     */
    public function show($id = null)
    {
        $employee = $this->employeeModel->getEmployeeWithDetails($id);

        if (!$employee) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Karyawan tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        return $this->respond([
            'status' => 'success',
            'data' => $employee
        ]);
    }

    /**
     * Get employee by user_id
     * GET /api/employees/user/:user_id
     */
    public function getByUserId($userId = null)
    {
        $employee = $this->employeeModel->where('user_id', $userId)->first();

        if (!$employee) {
            return $this->respond([
                'status' => 'success',
                'data' => null,
                'message' => 'Data employee belum dilengkapi'
            ]);
        }

        $employeeDetails = $this->employeeModel->getEmployeeWithDetails($employee['id']);

        return $this->respond([
            'status' => 'success',
            'data' => $employeeDetails
        ]);
    }

    /**
     * Create new employee
     * POST /api/employees
     */
    public function create()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Check if user already has employee data
            if (isset($data['user_id'])) {
                $existingEmployee = $this->employeeModel->where('user_id', $data['user_id'])->first();
                if ($existingEmployee) {
                    return $this->respond([
                        'status' => 'error',
                        'message' => 'User sudah memiliki data employee'
                    ], ResponseInterface::HTTP_BAD_REQUEST);
                }
            }

            // If creating from admin (new user + employee)
            if (isset($data['nip']) && isset($data['email'])) {
                // Separate user data and employee data
                $userData = [
                    'nip' => $data['nip'] ?? '',
                    'email' => $data['email'] ?? '',
                    'username' => $data['username'] ?? $data['email'],
                    'password' => $data['password'] ?? 'password123',
                    'full_name' => $data['full_name'] ?? '',
                    'phone' => $data['phone'] ?? '',
                    'role' => $data['role'] ?? 'employee',
                    'status' => $data['status'] ?? 'active'
                ];

                // Handle avatar upload if base64
                if (isset($data['avatar']) && strpos($data['avatar'], 'data:image') === 0) {
                    $avatarPath = $this->saveBase64Image($data['avatar'], 'avatars');
                    $userData['avatar'] = $avatarPath;
                }

                // Validate and insert user
                if (!$this->userModel->validate($userData)) {
                    return $this->respond([
                        'status' => 'error',
                        'message' => 'Validasi user gagal',
                        'errors' => $this->userModel->errors()
                    ], ResponseInterface::HTTP_BAD_REQUEST);
                }

                $userId = $this->userModel->insert($userData);

                if (!$userId) {
                    throw new \Exception('Gagal membuat user');
                }
            } else {
                // Creating employee data only (from user profile)
                $userId = $data['user_id'] ?? null;
                if (!$userId) {
                    throw new \Exception('User ID diperlukan');
                }
            }

            // Prepare employee data
            $employeeData = [
                'user_id' => $userId,
                'department_id' => $data['department_id'] ?? null,
                'position_id' => $data['position_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'manager_id' => $data['manager_id'] ?? null,
                'nik' => $data['nik'] ?? null,
                'npwp' => $data['npwp'] ?? null,
                'bpjs_kesehatan' => $data['bpjs_kesehatan'] ?? null,
                'bpjs_ketenagakerjaan' => $data['bpjs_ketenagakerjaan'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'birth_place' => $data['birth_place'] ?? null,
                'gender' => $data['gender'] ?? null,
                'address' => $data['address'] ?? null,
                'join_date' => $data['join_date'] ?? date('Y-m-d'),
                'contract_type' => $data['contract_type'] ?? 'PKWT',
                'contract_start' => $data['contract_start'] ?? null,
                'contract_end' => $data['contract_end'] ?? null,
                'contract_file' => $data['contract_file'] ?? null,
                'basic_salary' => $data['basic_salary'] ?? 0,
                'leave_quota' => $data['leave_quota'] ?? 12,
                'leave_used' => 0
            ];

            // Validate and insert employee
            if (!$this->employeeModel->validate($employeeData)) {
                throw new \Exception('Validasi employee gagal');
            }

            $employeeId = $this->employeeModel->insert($employeeData);

            if (!$employeeId) {
                throw new \Exception('Gagal membuat employee');
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            $employee = $this->employeeModel->getEmployeeWithDetails($employeeId);

            return $this->respond([
                'status' => 'success',
                'message' => 'Karyawan berhasil ditambahkan',
                'data' => $employee
            ], ResponseInterface::HTTP_CREATED);

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->respond([
                'status' => 'error',
                'message' => $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update employee
     * PUT /api/employees/:id
     */
    public function update($id = null)
    {
        $employee = $this->employeeModel->find($id);

        if (!$employee) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Karyawan tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Update user data if provided
            if (isset($data['full_name']) || isset($data['email']) || isset($data['phone']) || isset($data['status'])) {
                $userData = [];
                
                if (isset($data['nip'])) $userData['nip'] = $data['nip'];
                if (isset($data['email'])) $userData['email'] = $data['email'];
                if (isset($data['full_name'])) $userData['full_name'] = $data['full_name'];
                if (isset($data['phone'])) $userData['phone'] = $data['phone'];
                if (isset($data['role'])) $userData['role'] = $data['role'];
                if (isset($data['status'])) $userData['status'] = $data['status'];

                // Handle avatar upload if base64
                if (isset($data['avatar']) && strpos($data['avatar'], 'data:image') === 0) {
                    $avatarPath = $this->saveBase64Image($data['avatar'], 'avatars');
                    $userData['avatar'] = $avatarPath;
                }

                if (!empty($userData)) {
                    $this->userModel->update($employee['user_id'], $userData);
                }
            }

            // Update employee data
            $employeeData = [];
            
            if (isset($data['department_id'])) $employeeData['department_id'] = $data['department_id'];
            if (isset($data['position_id'])) $employeeData['position_id'] = $data['position_id'];
            if (isset($data['location_id'])) $employeeData['location_id'] = $data['location_id'];
            if (isset($data['manager_id'])) $employeeData['manager_id'] = $data['manager_id'];
            if (isset($data['nik'])) $employeeData['nik'] = $data['nik'];
            if (isset($data['npwp'])) $employeeData['npwp'] = $data['npwp'];
            if (isset($data['bpjs_kesehatan'])) $employeeData['bpjs_kesehatan'] = $data['bpjs_kesehatan'];
            if (isset($data['bpjs_ketenagakerjaan'])) $employeeData['bpjs_ketenagakerjaan'] = $data['bpjs_ketenagakerjaan'];
            if (isset($data['birth_date'])) $employeeData['birth_date'] = $data['birth_date'];
            if (isset($data['birth_place'])) $employeeData['birth_place'] = $data['birth_place'];
            if (isset($data['gender'])) $employeeData['gender'] = $data['gender'];
            if (isset($data['address'])) $employeeData['address'] = $data['address'];
            if (isset($data['join_date'])) $employeeData['join_date'] = $data['join_date'];
            if (isset($data['contract_type'])) $employeeData['contract_type'] = $data['contract_type'];
            if (isset($data['contract_start'])) $employeeData['contract_start'] = $data['contract_start'];
            if (isset($data['contract_end'])) $employeeData['contract_end'] = $data['contract_end'];
            if (isset($data['contract_file'])) $employeeData['contract_file'] = $data['contract_file'];
            if (isset($data['basic_salary'])) $employeeData['basic_salary'] = $data['basic_salary'];
            if (isset($data['daily_salary'])) $employeeData['daily_salary'] = $data['daily_salary'];
            if (isset($data['salary_type'])) $employeeData['salary_type'] = $data['salary_type'];
            if (isset($data['ptkp_status'])) $employeeData['ptkp_status'] = $data['ptkp_status'];
            if (isset($data['leave_quota'])) $employeeData['leave_quota'] = $data['leave_quota'];

            if (!empty($employeeData)) {
                $this->employeeModel->update($id, $employeeData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }

            $updatedEmployee = $this->employeeModel->getEmployeeWithDetails($id);

            return $this->respond([
                'status' => 'success',
                'message' => 'Data karyawan berhasil diupdate',
                'data' => $updatedEmployee
            ]);

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->respond([
                'status' => 'error',
                'message' => $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete employee
     * DELETE /api/employees/:id
     */
    public function delete($id = null)
    {
        $employee = $this->employeeModel->find($id);

        if (!$employee) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Karyawan tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Soft delete by setting user status to resigned
        $success = $this->userModel->update($employee['user_id'], [
            'status' => 'resigned'
        ]);

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menghapus karyawan'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Karyawan berhasil dihapus'
        ]);
    }

    /**
     * Get employee statistics
     * GET /api/employees/statistics
     */
    public function statistics()
    {
        $stats = $this->employeeModel->getStatistics();

        return $this->respond([
            'status' => 'success',
            'data' => $stats
        ]);
    }

    /**
     * Generate unique employee ID (NIP)
     * GET /api/employees/generate-id
     */
    public function generateId()
    {
        // Get last NIP from users table
        $lastUser = $this->userModel->orderBy('id', 'DESC')->first();
        
        if ($lastUser && !empty($lastUser['nip'])) {
            // Extract number from NIP (e.g., EMP001 -> 001)
            $lastNumber = intval(preg_replace('/[^0-9]/', '', $lastUser['nip']));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        $nip = 'EMP' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

        return $this->respond([
            'status' => 'success',
            'data' => ['nip' => $nip]
        ]);
    }

    /**
     * Save base64 image
     */
    private function saveBase64Image($base64String, $folder)
    {
        // Extract base64 data
        $base64Data = explode(',', $base64String);
        $imageData = base64_decode($base64Data[1] ?? $base64String);

        // Determine file extension
        $extension = 'png';
        if (strpos($base64String, 'image/jpeg') !== false) {
            $extension = 'jpg';
        } elseif (strpos($base64String, 'image/jpg') !== false) {
            $extension = 'jpg';
        }

        // Generate filename
        $filename = $folder . '_' . time() . '_' . uniqid() . '.' . $extension;
        
        // Create directory in public folder if not exists
        $uploadPath = FCPATH . 'uploads/' . $folder . '/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Save file
        $filePath = $uploadPath . $filename;
        file_put_contents($filePath, $imageData);

        // Return relative path
        return 'uploads/' . $folder . '/' . $filename;
    }

    /**
     * GET /api/employees/:id/salary-components
     * Get employee salary components
     */
    public function getSalaryComponents($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Employee ID required');
        }

        try {
            $employeeSalaryModel = new \App\Models\EmployeeSalaryComponentModel();
            $components = $employeeSalaryModel->getWithDetails($id);

            return $this->respond([
                'status' => 'success',
                'data' => $components
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to fetch salary components: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/employees/:id/salary-components
     * Add employee salary component
     */
    public function addSalaryComponent($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Employee ID required');
        }

        try {
            $data = $this->request->getJSON(true);
            $data['employee_id'] = $id;

            $employeeSalaryModel = new \App\Models\EmployeeSalaryComponentModel();
            
            if (!$employeeSalaryModel->validate($data)) {
                return $this->failValidationErrors($employeeSalaryModel->errors());
            }

            $componentId = $employeeSalaryModel->insert($data);

            return $this->respondCreated([
                'status' => 'success',
                'message' => 'Salary component added successfully',
                'data' => ['id' => $componentId]
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to add salary component: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/employees/salary-components/:id
     * Update employee salary component
     */
    public function updateSalaryComponent($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Component ID required');
        }

        try {
            $data = $this->request->getJSON(true);
            $employeeSalaryModel = new \App\Models\EmployeeSalaryComponentModel();
            
            $component = $employeeSalaryModel->find($id);
            if (!$component) {
                return $this->failNotFound('Salary component not found');
            }

            $employeeSalaryModel->update($id, $data);

            return $this->respond([
                'status' => 'success',
                'message' => 'Salary component updated successfully'
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to update salary component: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/employees/salary-components/:id
     * Delete employee salary component
     */
    public function deleteSalaryComponent($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Component ID required');
        }

        try {
            $employeeSalaryModel = new \App\Models\EmployeeSalaryComponentModel();
            
            $component = $employeeSalaryModel->find($id);
            if (!$component) {
                return $this->failNotFound('Salary component not found');
            }

            $employeeSalaryModel->delete($id);

            return $this->respondDeleted([
                'status' => 'success',
                'message' => 'Salary component deleted successfully'
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to delete salary component: ' . $e->getMessage());
        }
    }
}
