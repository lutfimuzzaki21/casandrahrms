<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'CasandraHRMS API is running',
            'version' => '1.0.0',
            'endpoints' => [
                'POST /api/auth/login' => 'Login endpoint',
                'POST /api/auth/register' => 'Register endpoint',
                'GET /api/auth/me' => 'Get current user (protected)',
            ]
        ]);
    }
}
