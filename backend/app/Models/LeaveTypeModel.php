<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveTypeModel extends Model
{
    protected $table = 'leave_types';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'name',
        'name_en',
        'code',
        'color',
        'max_days',
        'is_paid',
        'requires_attachment',
        'description',
        'status'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[20]',
        'color' => 'required|max_length[7]',
        'is_paid' => 'permit_empty|in_list[0,1]',
        'requires_attachment' => 'permit_empty|in_list[0,1]',
        'status' => 'permit_empty|in_list[active,inactive]'
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Nama jenis cuti wajib diisi'
        ],
        'code' => [
            'required' => 'Kode wajib diisi',
            'is_unique' => 'Kode sudah digunakan'
        ]
    ];

    /**
     * Get all active leave types
     */
    public function getActiveTypes()
    {
        return $this->where('status', 'active')->findAll();
    }

    /**
     * Get leave type by code
     */
    public function getByCode($code)
    {
        return $this->where('code', $code)->first();
    }
}
