<?php

namespace App\Controllers;

use App\Models\UserModel;
use Config\JWTConfig;
use Firebase\JWT\JWT;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class AuthController extends ResourceController
{
    protected $userModel;
    protected $jwtConfig;
    protected $format = 'json';

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->jwtConfig = new JWTConfig();
    }

    /**
     * Login endpoint
     * POST /api/auth/login
     */
    public function login()
    {
        // Set CORS headers - paksa langsung
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        // Validasi input
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $email = $this->request->getVar('email');
        $password = $this->request->getVar('password');

        // Cari user berdasarkan email
        $user = $this->userModel->getUserByEmail($email);

        if (!$user) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Email atau password salah',
            ], ResponseInterface::HTTP_UNAUTHORIZED);
        }

        // Verifikasi password
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Email atau password salah',
            ], ResponseInterface::HTTP_UNAUTHORIZED);
        }

        // Generate JWT token
        $token = $this->generateToken($user);

        // Update last login
        $this->userModel->updateLastLogin($user['id']);

        // Get user dengan data employee
        $userData = $this->userModel->getUserWithEmployee($user['id']);

        // Hapus password dari response
        unset($userData['password']);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Login berhasil',
            'data'    => [
                'user'  => $userData,
                'token' => $token,
            ],
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Register endpoint
     * POST /api/auth/register
     */
    public function register()
    {
        // Validasi input
        $rules = [
            'username' => 'required|min_length[3]|max_length[50]|is_unique[users.username]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[6]',
            'role'     => 'permit_empty|in_list[owner,admin,manager,employee]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $data = [
            'username'  => $this->request->getVar('username'),
            'email'     => $this->request->getVar('email'),
            'password'  => $this->request->getVar('password'),
            'role'      => $this->request->getVar('role') ?? 'employee',
            'is_active' => 1,
        ];

        // Simpan user baru
        $userId = $this->userModel->insert($data);

        if (!$userId) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Gagal membuat akun',
                'errors'  => $this->userModel->errors(),
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        // Ambil data user yang baru dibuat
        $user = $this->userModel->find($userId);
        unset($user['password']);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Registrasi berhasil',
            'data'    => $user,
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Get current user profile
     * GET /api/auth/me
     */
    public function me()
    {
        // User data sudah di-inject oleh AuthFilter
        $userId = $this->request->user->sub;

        $userData = $this->userModel->getUserWithEmployee($userId);

        if (!$userData) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'User tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        unset($userData['password']);

        return $this->respond([
            'status' => 'success',
            'data'   => $userData,
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Logout endpoint (optional - untuk blacklist token jika perlu)
     * POST /api/auth/logout
     */
    public function logout()
    {
        // Untuk implementasi sederhana, logout di handle di frontend
        // (hapus token dari localStorage)
        
        // Untuk implementasi advanced, bisa simpan token ke blacklist table
        
        return $this->respond([
            'status'  => 'success',
            'message' => 'Logout berhasil',
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Refresh token endpoint
     * POST /api/auth/refresh
     */
    public function refresh()
    {
        // User data dari AuthFilter
        $userId = $this->request->user->sub;

        $user = $this->userModel->find($userId);

        if (!$user) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'User tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Generate token baru
        $token = $this->generateToken($user);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Token berhasil di-refresh',
            'data'    => [
                'token' => $token,
            ],
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Change password
     * POST /api/auth/change-password
     */
    public function changePassword()
    {
        $userId = $this->request->user->sub;

        $rules = [
            'old_password' => 'required',
            'new_password' => 'required|min_length[6]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $user = $this->userModel->find($userId);

        // Verifikasi password lama
        if (!$this->userModel->verifyPassword($this->request->getVar('old_password'), $user['password'])) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Password lama tidak sesuai',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Update password
        $updated = $this->userModel->update($userId, [
            'password' => $this->request->getVar('new_password'),
        ]);

        if (!$updated) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Gagal mengubah password',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status'  => 'success',
            'message' => 'Password berhasil diubah',
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Update face data for face recognition
     * POST /api/auth/update-face-data
     */
    public function updateFaceData()
    {
        $userId = $this->request->user->sub;

        $rules = [
            'face_data' => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $faceData = $this->request->getVar('face_data');

        // Validasi JSON
        if (is_string($faceData)) {
            $decoded = json_decode($faceData, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->respond([
                    'status'  => 'error',
                    'message' => 'Format face data tidak valid (harus JSON)',
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        } else {
            // Jika sudah array, encode ke JSON
            $faceData = json_encode($faceData);
        }

        // Update face data
        $updated = $this->userModel->update($userId, [
            'face_data' => $faceData,
        ]);

        if (!$updated) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Gagal menyimpan data wajah',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status'  => 'success',
            'message' => 'Data wajah berhasil disimpan',
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Verify face for attendance
     * POST /api/auth/verify-face
     */
    public function verifyFaceData()
    {
        $userId = $this->request->user->sub;

        $rules = [
            'face_descriptor' => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Get user face data
        $user = $this->userModel->find($userId);

        if (!$user || empty($user['face_data'])) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Data wajah tidak ditemukan. Silakan daftar wajah terlebih dahulu.',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Get stored descriptor
        $storedDescriptor = json_decode($user['face_data'], true);
        $currentDescriptor = $this->request->getVar('face_descriptor');

        if (is_string($currentDescriptor)) {
            $currentDescriptor = json_decode($currentDescriptor, true);
        }

        // Calculate euclidean distance
        $distance = $this->calculateEuclideanDistance($storedDescriptor, $currentDescriptor);
        $threshold = 0.85; // Threshold for matching (higher = more permissive, typical range: 0.6-1.0)

        $isMatch = $distance < $threshold;
        $confidence = max(0, min(1, 1 - ($distance / $threshold))); // Confidence 0-1

        // Log for debugging
        log_message('info', "Face verification: distance={$distance}, threshold={$threshold}, match=" . ($isMatch ? 'true' : 'false') . ", confidence=" . round($confidence, 4));

        return $this->respond([
            'status'  => 'success',
            'data'    => [
                'match'      => $isMatch,  // Use 'match' instead of 'is_match' for frontend
                'is_match'   => $isMatch,  // Keep for backward compatibility
                'distance'   => round($distance, 4),
                'threshold'  => $threshold,
                'confidence' => round($confidence, 4),
            ],
        ], ResponseInterface::HTTP_OK);
    }

    /**
     * Calculate euclidean distance between two face descriptors
     */
    private function calculateEuclideanDistance(array $descriptor1, array $descriptor2): float
    {
        if (count($descriptor1) !== count($descriptor2)) {
            return PHP_FLOAT_MAX;
        }

        $sum = 0;
        for ($i = 0; $i < count($descriptor1); $i++) {
            $diff = $descriptor1[$i] - $descriptor2[$i];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    /**
     * Generate JWT Token
     */
    private function generateToken(array $user): string
    {
        $issuedAt = time();
        $expirationTime = $issuedAt + $this->jwtConfig->expiration;

        $payload = [
            'iss' => $this->jwtConfig->issuer,
            'aud' => $this->jwtConfig->audience,
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'sub' => $user['id'],
            'email' => $user['email'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];

        return JWT::encode($payload, $this->jwtConfig->key, $this->jwtConfig->algorithm);
    }
}
