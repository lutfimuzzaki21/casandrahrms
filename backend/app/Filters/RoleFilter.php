<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Cek apakah user sudah login (dari AuthFilter)
        if (!isset($request->user)) {
            return service('response')->setJSON([
                'status' => 'error',
                'message' => 'Unauthorized',
            ])->setStatusCode(401);
        }
        
        // Cek role jika ada argument
        if (!empty($arguments)) {
            $allowedRoles = $arguments;
            $userRole = $request->user->role ?? null;
            
            if (!in_array($userRole, $allowedRoles)) {
                return service('response')->setJSON([
                    'status' => 'error',
                    'message' => 'Forbidden - Anda tidak memiliki akses',
                    'required_roles' => $allowedRoles,
                    'your_role' => $userRole,
                ])->setStatusCode(403);
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do something here
    }
}
