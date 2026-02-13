<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Models\PermissionModel;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $response = service('response');
        
        // Set CORS headers untuk error responses
        $response->setHeader('Access-Control-Allow-Origin', '*')
                 ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS, PUT, DELETE')
                 ->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        
        // Get JWT from header
        $authHeader = $request->getHeaderLine('Authorization');
        
        if (!$authHeader) {
            return $response->setJSON([
                'status' => 'error',
                'message' => 'Authorization header missing'
            ])->setStatusCode(401);
        }

        $parts = explode(' ', $authHeader);
        if (count($parts) !== 2 || $parts[0] !== 'Bearer') {
            return $response->setJSON([
                'status' => 'error',
                'message' => 'Invalid authorization format'
            ])->setStatusCode(401);
        }

        $token = $parts[1];

        try {
            $jwtConfig = config('JWTConfig');
            $decoded = JWT::decode($token, new Key($jwtConfig->key, $jwtConfig->algorithm));
            
            $role = $decoded->role ?? null;
            
            if (!$role) {
                return $response->setJSON([
                    'status' => 'error',
                    'message' => 'Role not found in token'
                ])->setStatusCode(401);
            }

            // Owner has all permissions
            if ($role === 'owner') {
                return;
            }

            // Check if arguments (required permissions) provided
            if (empty($arguments)) {
                // No specific permission required, but user must be authenticated
                return;
            }

            // Check permission
            $permissionModel = new PermissionModel();
            $requiredPermission = $arguments[0]; // First argument is permission slug
            
            $hasPermission = $permissionModel->hasPermission($role, $requiredPermission);
            
            if (!$hasPermission) {
                return $response->setJSON([
                    'status' => 'error',
                    'message' => 'Access denied: You do not have permission to access this resource',
                    'required_permission' => $requiredPermission,
                    'your_role' => $role
                ])->setStatusCode(403);
            }

        } catch (\Exception $e) {
            return $response->setJSON([
                'status' => 'error',
                'message' => 'Invalid or expired token'
            ])->setStatusCode(401);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
