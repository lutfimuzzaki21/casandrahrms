<?php

namespace App\Models;

use CodeIgniter\Model;

class PayrollDetailModel extends Model
{
    protected $table = 'payroll_details';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'payroll_id',
        'component_id',
        'component_name',
        'component_type',
        'amount'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = null;

    /**
     * Get details by payroll ID
     */
    public function getByPayrollId($payrollId)
    {
        return $this->where('payroll_id', $payrollId)
                    ->orderBy('component_type', 'ASC')
                    ->orderBy('component_name', 'ASC')
                    ->findAll();
    }

    /**
     * Delete details by payroll ID
     */
    public function deleteByPayrollId($payrollId)
    {
        return $this->where('payroll_id', $payrollId)->delete();
    }

    /**
     * Insert multiple details (override parent to match signature)
     */
    public function insertDetailsBatch($data)
    {
        return $this->builder()->insertBatch($data);
    }
}
