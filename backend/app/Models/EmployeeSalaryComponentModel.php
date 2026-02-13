<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeSalaryComponentModel extends Model
{
    protected $table = 'employee_salary_components';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'employee_id',
        'component_id',
        'amount',
        'effective_date',
        'status'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'employee_id' => 'required|integer',
        'component_id' => 'required|integer',
        'amount' => 'required|decimal'
    ];

    /**
     * Get employee-specific salary components
     */
    public function getByEmployeeId($employeeId)
    {
        $builder = $this->builder();
        
        // Get active components
        $builder->where('employee_id', $employeeId)
                ->where('status', 'active');

        return $builder->get()->getResultArray();
    }

    /**
     * Get with component details
     */
    public function getWithDetails($employeeId)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('employee_salary_components');
        
        $builder->select('employee_salary_components.*, 
                         salary_components.name,
                         salary_components.name_en,
                         salary_components.code,
                         salary_components.type,
                         salary_components.is_taxable')
                ->join('salary_components', 'salary_components.id = employee_salary_components.component_id', 'left')
                ->where('employee_salary_components.employee_id', $employeeId)
                ->where('employee_salary_components.status', 'active');

        $query = $builder->get();
        return $query ? $query->getResultArray() : [];
    }
}
