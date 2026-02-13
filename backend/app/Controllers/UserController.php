<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class UserController extends ResourceController
{
    protected $userModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Get all users
     * GET /api/users
     */
    public function index()
    {
        $users = $this->userModel->findAll();

        return $this->respond([
            'status' => 'success',
            'data' => $users
        ]);
    }

    /**
     * Get single user by ID
     * GET /api/users/:id
     */
    public function show($id = null)
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Remove password from response
        unset($user['password']);

        return $this->respond([
            'status' => 'success',
            'data' => $user
        ]);
    }

    /**
     * Create new user
     * POST /api/users
     */
    public function create()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Check duplicate username
        if (isset($data['username'])) {
            $existingUser = $this->userModel->where('username', $data['username'])->first();
            if ($existingUser) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Username sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Check duplicate email
        if (isset($data['email'])) {
            $existingUser = $this->userModel->where('email', $data['email'])->first();
            if ($existingUser) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Email sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Validate
        if (!$this->userModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->userModel->errors()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $userId = $this->userModel->insert($data);

        if (!$userId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menambahkan user'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $user = $this->userModel->find($userId);
        unset($user['password']);

        return $this->respond([
            'status' => 'success',
            'message' => 'User berhasil ditambahkan',
            'data' => $user
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update user
     * PUT /api/users/:id
     */
    public function update($id = null)
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Check duplicate username
        if (isset($data['username']) && $data['username'] !== $user['username']) {
            $existingUser = $this->userModel->where('username', $data['username'])->first();
            if ($existingUser) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Username sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Check duplicate email
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            $existingUser = $this->userModel->where('email', $data['email'])->first();
            if ($existingUser) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Email sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Remove password if empty (don't update if not provided)
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Validate
        if (!$this->userModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->userModel->errors()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $success = $this->userModel->update($id, $data);

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate user'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $updatedUser = $this->userModel->find($id);
        unset($updatedUser['password']);

        return $this->respond([
            'status' => 'success',
            'message' => 'Data user berhasil diupdate',
            'data' => $updatedUser
        ]);
    }

    /**
     * Delete user
     * DELETE /api/users/:id
     */
    public function delete($id = null)
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Soft delete
        $success = $this->userModel->delete($id);

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menghapus user'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'User berhasil dihapus'
        ]);
    }

    /**
     * Generate unique NIP
     * GET /api/users/generate-nip
     */
    public function generateNip()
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
}
