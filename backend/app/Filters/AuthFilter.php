<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use Config\JWTConfig;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $jwtConfig = new JWTConfig();
        
        // Ambil token dari header
        $authHeader = $request->getHeaderLine('Authorization');
        
        if (empty($authHeader)) {
            return service('response')->setJSON([
                'status' => 'error',
                'message' => 'Token tidak ditemukan',
            ])->setStatusCode(401);
        }
        
        // Extract token (format: "Bearer <token>")
        $token = null;
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
        }
        
        if (empty($token)) {
            return service('response')->setJSON([
                'status' => 'error',
                'message' => 'Format token tidak valid',
            ])->setStatusCode(401);
        }
        
        try {
            // Decode JWT token
            $decoded = JWT::decode($token, new Key($jwtConfig->key, $jwtConfig->algorithm));
            
            // Simpan user data ke request untuk digunakan di controller
            $request->user = $decoded;
            $request->auth_user = [
                'id' => $decoded->sub,
                'email' => $decoded->email,
                'username' => $decoded->username,
                'role' => $decoded->role,
            ];
            
        } catch (Exception $e) {
            return service('response')->setJSON([
                'status' => 'error',
                'message' => 'Token tidak valid atau sudah kadaluarsa',
                'error' => $e->getMessage(),
            ])->setStatusCode(401);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do something here
    }
}
