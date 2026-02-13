<?php

namespace App\Controllers;

use App\Models\EmployeeSalaryComponentModel;
use App\Models\SalaryComponentModel;
use App\Models\EmployeeModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class EmployeeSalaryComponentController extends ResourceController
{
    protected $employeeSalaryComponentModel;
    protected $salaryComponentModel;
    protected $employeeModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->employeeSalaryComponentModel = new EmployeeSalaryComponentModel();
        $this->salaryComponentModel = new SalaryComponentModel();
        $this->employeeModel = new EmployeeModel();
    }

    /**
     * Get all salary components for an employee
     * GET /api/employees/{employee_id}/salary-components
     */
    public function index($employeeId = null)
    {
        try {
            if (!$employeeId) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee ID is required'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Check if employee exists
            $employee = $this->employeeModel->find($employeeId);
            if (!$employee) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee not found'
                ], ResponseInterface::HTTP_NOT_FOUND);
            }

            // Get employee-specific components with details
            $components = $this->employeeSalaryComponentModel->getWithDetails($employeeId);

            return $this->respond([
                'status' => 'success',
                'message' => 'Employee salary components retrieved successfully',
                'data' => $components
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error getting employee salary components: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to retrieve employee salary components: ' . $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get available salary components (not yet assigned to employee)
     * GET /api/employees/{employee_id}/available-components
     */
    public function availableComponents($employeeId = null)
    {
        try {
            if (!$employeeId) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee ID is required'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Get all active salary components
            $allComponents = $this->salaryComponentModel
                ->where('status', 'active')
                ->findAll();

            // Get employee's current components
            $employeeComponents = $this->employeeSalaryComponentModel
                ->where('employee_id', $employeeId)
                ->where('status', 'active')
                ->findAll();

            $assignedComponentIds = array_column($employeeComponents, 'component_id');

            // Filter out already assigned components
            $availableComponents = array_filter($allComponents, function($component) use ($assignedComponentIds) {
                return !in_array($component['id'], $assignedComponentIds);
            });

            return $this->respond([
                'status' => 'success',
                'message' => 'Available salary components retrieved successfully',
                'data' => array_values($availableComponents)
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error getting available components: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to retrieve available components: ' . $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Add salary component to employee
     * POST /api/employees/{employee_id}/salary-components
     */
    public function create($employeeId = null)
    {
        try {
            if (!$employeeId) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee ID is required'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Check if employee exists
            $employee = $this->employeeModel->find($employeeId);
            if (!$employee) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee not found'
                ], ResponseInterface::HTTP_NOT_FOUND);
            }

            $data = $this->request->getJSON(true);
            $data['employee_id'] = $employeeId;

            // Set default status and effective date
            if (!isset($data['status'])) {
                $data['status'] = 'active';
            }
            if (!isset($data['effective_date'])) {
                $data['effective_date'] = date('Y-m-d');
            }

            // Check if component already assigned
            $existing = $this->employeeSalaryComponentModel
                ->where('employee_id', $employeeId)
                ->where('component_id', $data['component_id'])
                ->where('status', 'active')
                ->first();

            if ($existing) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Component already assigned to this employee'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Validate
            if (!$this->employeeSalaryComponentModel->validate($data)) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $this->employeeSalaryComponentModel->errors()
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Insert
            $id = $this->employeeSalaryComponentModel->insert($data);

            if (!$id) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Failed to add salary component'
                ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
            }

            // Get the created component with details
            $component = $this->employeeSalaryComponentModel
                ->select('employee_salary_components.*, 
                         salary_components.name,
                         salary_components.code,
                         salary_components.type')
                ->join('salary_components', 'salary_components.id = employee_salary_components.component_id')
                ->find($id);

            return $this->respond([
                'status' => 'success',
                'message' => 'Salary component added successfully',
                'data' => $component
            ], ResponseInterface::HTTP_CREATED);
        } catch (\Exception $e) {
            log_message('error', 'Error adding salary component: ' . $e->getMessage());
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to add salary component: ' . $e->getMessage()
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update employee salary component
     * PUT /api/employees/{employee_id}/salary-components/{id}
     */
    public function update($employeeId = null, $id = null)
    {
        try {
            if (!$employeeId || !$id) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee ID and Component ID are required'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            $component = $this->employeeSalaryComponentModel->find($id);
            if (!$component) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Component not found'
                ], ResponseInterface::HTTP_NOT_FOUND);
            }

            if ($component['employee_id'] != $employeeId) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Component does not belong to this employee'
                ], ResponseInterface::HTTP_FORBIDDEN);
            }

            $data = $this->request->getJSON(true);

            // Only allow updating amount and status
            $allowedFields = ['amount', 'status', 'effective_date'];
            $updateData = array_intersect_key($data, array_flip($allowedFields));

            if (empty($updateData)) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'No valid fields to update'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            $updated = $this->employeeSalaryComponentModel->update($id, $updateData);

            if (!$updated) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Failed to update salary component'
                ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
            }

            // Get updated component
            $component = $this->employeeSalaryComponentModel
                ->select('employee_salary_components.*, 
                         salary_components.name,
                         salary_components.code,
                         salary_components.type')
                ->join('salary_components', 'salary_components.id = employee_salary_components.component_id')
                ->find($id);

            return $this->respond([
                'status' => 'success',
                'message' => 'Salary component updated successfully',
                'data' => $component
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error updating salary component: ' . $e->getMessage());
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to update salary component'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete employee salary component
     * DELETE /api/employees/{employee_id}/salary-components/{id}
     */
    public function delete($employeeId = null, $id = null)
    {
        try {
            if (!$employeeId || !$id) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Employee ID and Component ID are required'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }

            $component = $this->employeeSalaryComponentModel->find($id);
            if (!$component) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Component not found'
                ], ResponseInterface::HTTP_NOT_FOUND);
            }

            if ($component['employee_id'] != $employeeId) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Component does not belong to this employee'
                ], ResponseInterface::HTTP_FORBIDDEN);
            }

            // Soft delete by setting status to inactive
            $deleted = $this->employeeSalaryComponentModel->update($id, ['status' => 'inactive']);

            if (!$deleted) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Failed to delete salary component'
                ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
            }

            return $this->respond([
                'status' => 'success',
                'message' => 'Salary component deleted successfully'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error deleting salary component: ' . $e->getMessage());
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to delete salary component'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
