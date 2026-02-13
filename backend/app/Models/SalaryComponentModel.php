<?php

namespace App\Models;

use CodeIgniter\Model;

class SalaryComponentModel extends Model
{
    protected $table = 'salary_components';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'name',
        'name_en',
        'code',
        'type',
        'is_taxable',
        'is_fixed',
        'calculation_type',
        'default_amount',
        'status'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[20]',
        'type' => 'required|in_list[allowance,deduction]',
        'calculation_type' => 'required|in_list[fixed,percentage,formula]',
        'status' => 'permit_empty|in_list[active,inactive]'
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Nama komponen wajib diisi'
        ],
        'code' => [
            'required' => 'Kode wajib diisi'
        ]
    ];

    /**
     * Get active components
     */
    public function getActiveComponents()
    {
        try {
            return $this->where('status', 'active')->findAll();
        } catch (\Exception $e) {
            log_message('error', 'Error in getActiveComponents: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get components by type
     */
    public function getByType($type)
    {
        return $this->where('type', $type)
                    ->where('status', 'active')
                    ->findAll();
    }

    /**
     * Get component by code
     */
    public function getByCode($code)
    {
        return $this->where('code', $code)->first();
    }
}
