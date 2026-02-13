<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nip',
        'username',
        'email',
        'password',
        'full_name',
        'phone',
        'role',
        'status',
        'avatar',
        'face_data',
        'last_login',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [
        'username' => 'required|min_length[3]|max_length[50]',
        'email'    => 'required|valid_email',
        'password' => 'permit_empty|min_length[6]',
        'role'     => 'required|in_list[owner,admin,manager,employee]',
    ];
    protected $validationMessages   = [
        'username' => [
            'required'    => 'Username harus diisi',
            'min_length'  => 'Username minimal 3 karakter',
        ],
        'email' => [
            'required'    => 'Email harus diisi',
            'valid_email' => 'Email tidak valid',
        ],
        'password' => [
            'min_length'  => 'Password minimal 6 karakter',
        ],
        'role' => [
            'required' => 'Role harus diisi',
            'in_list'  => 'Role tidak valid',
        ],
    ];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['hashPassword'];
    protected $beforeUpdate   = ['hashPassword'];

    /**
     * Hash password sebelum menyimpan ke database
     */
    protected function hashPassword(array $data)
    {
        if (isset($data['data']['password'])) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_BCRYPT);
        }

        return $data;
    }

    /**
     * Verifikasi password
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Get user by email
     */
    public function getUserByEmail(string $email)
    {
        return $this->where('email', $email)
                    ->where('status', 'active')
                    ->first();
    }

    /**
     * Get user by username
     */
    public function getUserByUsername(string $username)
    {
        return $this->where('username', $username)
                    ->where('status', 'active')
                    ->first();
    }

    /**
     * Get user dengan data lengkap
     */
    public function getUserWithEmployee(int $userId)
    {
        return $this->where('id', $userId)->first();
    }

    /**
     * Update last login
     */
    public function updateLastLogin(int $userId)
    {
        return $this->update($userId, [
            'last_login' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Update face data untuk face recognition
     */
    public function updateFaceData(int $userId, array $faceDescriptors)
    {
        return $this->update($userId, [
            'face_data' => json_encode($faceDescriptors),
        ]);
    }

    /**
     * Get active users by role
     */
    public function getUsersByRole(string $role)
    {
        return $this->where('role', $role)
                    ->where('status', 'active')
                    ->findAll();
    }
}
