<?php

use CodeIgniter\HTTP\RequestInterface;

if (!function_exists('auth')) {
    /**
     * Get authenticated user data from request
     * 
     * @return object|null
     */
    function auth()
    {
        $request = service('request');
        
        // Create a simple object to hold auth data
        $auth = new stdClass();
        $auth->user = function() use ($request) {
            // Get user data that was set by AuthFilter
            $userData = $request->auth_user ?? null;
            return $userData;
        };
        
        return $auth;
    }
}

if (!function_exists('get_user_id')) {
    /**
     * Get current user ID
     * 
     * @return int|null
     */
    function get_user_id()
    {
        $request = service('request');
        $userData = $request->auth_user ?? null;
        return $userData['id'] ?? null;
    }
}
