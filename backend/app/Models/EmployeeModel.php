<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table = 'employees';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    protected $allowedFields = [
        'user_id',
        'department_id',
        'position_id',
        'location_id',
        'manager_id',
        'nik',
        'npwp',
        'bpjs_kesehatan',
        'bpjs_ketenagakerjaan',
        'birth_date',
        'birth_place',
        'gender',
        'address',
        'join_date',
        'contract_type',
        'contract_start',
        'contract_end',
        'contract_file',
        'basic_salary',
        'daily_salary',
        'salary_type',
        'leave_quota',
        'leave_used',
        'ptkp_status'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'user_id' => 'required|integer',
        'department_id' => 'permit_empty|integer',
        'position_id' => 'permit_empty|integer',
        'join_date' => 'permit_empty|valid_date',
        'contract_type' => 'required|in_list[PKWT,PKWTT,Probation,Internship]',
        'basic_salary' => 'permit_empty|decimal',
        'daily_salary' => 'permit_empty|decimal',
        'salary_type' => 'permit_empty|in_list[fixed,daily,mixed]',
        'ptkp_status' => 'permit_empty|max_length[10]'
    ];

    protected $validationMessages = [
        'user_id' => [
            'required' => 'User ID wajib diisi'
        ],
        'contract_type' => [
            'required' => 'Tipe kontrak wajib diisi'
        ]
    ];

    /**
     * Get employee with relations (users, department, position, location)
     */
    public function getEmployeeWithDetails($id)
    {
        return $this->select('employees.*, 
                            users.nip, users.email, users.full_name, users.phone, users.role, users.status as user_status, users.avatar,
                            departments.name as department_name, 
                            positions.name as position_name,
                            locations.name as location_name')
                    ->join('users', 'users.id = employees.user_id', 'left')
                    ->join('departments', 'departments.id = employees.department_id', 'left')
                    ->join('positions', 'positions.id = employees.position_id', 'left')
                    ->join('locations', 'locations.id = employees.location_id', 'left')
                    ->find($id);
    }

    /**
     * Get all employees with filters
     */
    public function getEmployeesWithFilters($filters = [])
    {
        $builder = $this->distinct()
                        ->select('employees.*, 
                                users.nip, users.email, users.full_name, users.phone, users.role, users.status as user_status, users.avatar,
                                departments.name as department_name, 
                                positions.name as position_name,
                                locations.name as location_name')
                        ->join('users', 'users.id = employees.user_id', 'left')
                        ->join('departments', 'departments.id = employees.department_id', 'left')
                        ->join('positions', 'positions.id = employees.position_id', 'left')
                        ->join('locations', 'locations.id = employees.location_id', 'left');

        // Search filter
        if (!empty($filters['search'])) {
            $builder->groupStart()
                    ->like('users.full_name', $filters['search'])
                    ->orLike('users.nip', $filters['search'])
                    ->orLike('users.email', $filters['search'])
                    ->orLike('employees.nik', $filters['search'])
                    ->groupEnd();
        }

        // Department filter
        if (!empty($filters['department_id'])) {
            $builder->where('employees.department_id', $filters['department_id']);
        }

        // Position filter
        if (!empty($filters['position_id'])) {
            $builder->where('employees.position_id', $filters['position_id']);
        }

        // Status filter
        if (!empty($filters['status'])) {
            $builder->where('users.status', $filters['status']);
        }

        // Contract type filter
        if (!empty($filters['contract_type'])) {
            $builder->where('employees.contract_type', $filters['contract_type']);
        }

        // Order
        $orderBy = $filters['order_by'] ?? 'users.full_name';
        $orderDir = $filters['order_dir'] ?? 'ASC';
        $builder->orderBy($orderBy, $orderDir);

        return $builder->findAll();
    }

    /**
     * Get employee statistics
     */
    public function getStatistics()
    {
        $db = \Config\Database::connect();
        
        $total = $this->countAllResults(false);
        
        $builder = $db->table('employees')
                      ->join('users', 'users.id = employees.user_id', 'left');
        
        $active = $builder->where('users.status', 'active')->countAllResults(false);
        $inactive = $builder->where('users.status', 'inactive')->countAllResults(false);
        $resigned = $builder->where('users.status', 'resigned')->countAllResults();

        // New employees this month
        $thisMonth = $this->where('MONTH(employees.join_date)', date('m'))
                          ->where('YEAR(employees.join_date)', date('Y'))
                          ->countAllResults();

        // Employees by department
        $byDepartment = $this->select('departments.name as department, COUNT(employees.id) as count')
                             ->join('users', 'users.id = employees.user_id', 'left')
                             ->join('departments', 'departments.id = employees.department_id', 'left')
                             ->where('users.status', 'active')
                             ->groupBy('employees.department_id')
                             ->findAll();

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $inactive,
            'resigned' => $resigned,
            'new_this_month' => $thisMonth,
            'by_department' => $byDepartment
        ];
    }

    /**
     * Get employees by department
     */
    public function getByDepartment($departmentId)
    {
        return $this->select('employees.*, users.full_name, users.email, users.nip')
                    ->join('users', 'users.id = employees.user_id', 'left')
                    ->where('employees.department_id', $departmentId)
                    ->where('users.status', 'active')
                    ->findAll();
    }

    /**
     * Get active employees count
     */
    public function getActiveCount()
    {
        return $this->join('users', 'users.id = employees.user_id', 'left')
                    ->where('users.status', 'active')
                    ->countAllResults();
    }
}
