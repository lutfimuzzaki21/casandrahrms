<?php

namespace App\Models;

use CodeIgniter\Model;

class CompanySettingsModel extends Model
{
    protected $table = 'company_settings';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'name',
        'code',
        'email',
        'phone',
        'website',
        'tax_number',
        'address',
        'city',
        'province',
        'postal_code',
        'country',
        'description',
        'logo'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'name' => 'required|max_length[255]',
        'email' => 'permit_empty|valid_email',
        'code' => 'permit_empty|max_length[50]',
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Nama perusahaan wajib diisi',
            'max_length' => 'Nama perusahaan maksimal 255 karakter'
        ],
        'email' => [
            'valid_email' => 'Format email tidak valid'
        ]
    ];

    /**
     * Get company profile
     */
    public function getProfile()
    {
        $profile = $this->first();
        
        if (!$profile) {
            // Create default profile if not exists
            $defaultData = [
                'name' => 'Casandra HRMS',
                'country' => 'Indonesia'
            ];
            $this->insert($defaultData);
            return $this->first();
        }
        
        return $profile;
    }

    /**
     * Update company profile
     */
    public function updateProfile($data)
    {
        $profile = $this->first();
        
        if ($profile) {
            return $this->update($profile['id'], $data);
        } else {
            return $this->insert($data);
        }
    }
}
