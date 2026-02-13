<?php

namespace App\Models;

use CodeIgniter\Model;

class DepartmentModel extends Model
{
    protected $table = 'departments';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'name',
        'code',
        'description',
        'manager_id',
        'status'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'code' => 'permit_empty|max_length[20]',
    ];

    public function getDepartmentWithManager($id)
    {
        return $this->select('departments.*, users.full_name as manager_name')
                    ->join('users', 'users.id = departments.manager_id', 'left')
                    ->find($id);
    }

    public function getAllWithDetails()
    {
        return $this->select('departments.*, users.full_name as manager_name, COUNT(employees.id) as employee_count')
                    ->join('users', 'users.id = departments.manager_id', 'left')
                    ->join('employees', 'employees.department_id = departments.id', 'left')
                    ->groupBy('departments.id')
                    ->findAll();
    }
}
