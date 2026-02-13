<?php

namespace App\Controllers;

use App\Models\PermissionModel;
use App\Models\RolePermissionModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class PermissionController extends ResourceController
{
    protected $format = 'json';
    
    protected $permissionModel;
    protected $rolePermissionModel;

    public function __construct()
    {
        $this->permissionModel = new PermissionModel();
        $this->rolePermissionModel = new RolePermissionModel();
    }

    /**
     * Get all permissions grouped by module
     * GET /api/permissions
     */
    public function index()
    {
        try {
            $grouped = $this->permissionModel->getGroupedByModule();
            
            return $this->respond([
                'status' => 'success',
                'data' => $grouped
            ]);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get permissions by role
     * GET /api/permissions/role/{role}
     */
    public function getByRole($role)
    {
        try {
            if (!in_array($role, ['owner', 'admin', 'manager', 'employee'])) {
                return $this->fail('Invalid role', ResponseInterface::HTTP_BAD_REQUEST);
            }

            $permissions = $this->permissionModel->getByRole($role);
            $permissionIds = array_column($permissions, 'id');

            return $this->respond([
                'status' => 'success',
                'data' => [
                    'role' => $role,
                    'permissions' => $permissions,
                    'permission_ids' => $permissionIds
                ]
            ]);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update permissions for a role
     * POST /api/permissions/role/{role}
     * Body: { "permission_ids": [1, 2, 3] }
     */
    public function updateRolePermissions($role)
    {
        try {
            if (!in_array($role, ['owner', 'admin', 'manager', 'employee'])) {
                return $this->fail('Invalid role', ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Owner permissions cannot be changed
            if ($role === 'owner') {
                return $this->fail('Owner permissions cannot be modified', ResponseInterface::HTTP_FORBIDDEN);
            }

            $json = $this->request->getJSON();
            $permissionIds = $json->permission_ids ?? [];

            // Validate permission IDs
            if (!is_array($permissionIds)) {
                return $this->fail('Permission IDs must be an array', ResponseInterface::HTTP_BAD_REQUEST);
            }

            // Sync permissions
            $success = $this->rolePermissionModel->syncPermissions($role, $permissionIds);

            if ($success) {
                // Get updated permissions
                $updatedPermissions = $this->permissionModel->getByRole($role);

                return $this->respond([
                    'status' => 'success',
                    'message' => 'Role permissions updated successfully',
                    'data' => [
                        'role' => $role,
                        'permissions' => $updatedPermissions
                    ]
                ]);
            } else {
                return $this->fail('Failed to update role permissions', ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
            }
        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all available roles
     * GET /api/permissions/roles
     */
    public function getRoles()
    {
        try {
            $roles = [
                [
                    'value' => 'owner',
                    'label' => 'Owner',
                    'description' => 'Full system access (cannot be modified)',
                    'editable' => false
                ],
                [
                    'value' => 'admin',
                    'label' => 'Administrator',
                    'description' => 'Almost full access to all modules',
                    'editable' => true
                ],
                [
                    'value' => 'manager',
                    'label' => 'Manager',
                    'description' => 'Can manage employees and operations',
                    'editable' => true
                ],
                [
                    'value' => 'employee',
                    'label' => 'Employee',
                    'description' => 'Basic access for regular employees',
                    'editable' => true
                ]
            ];

            return $this->respond([
                'status' => 'success',
                'data' => $roles
            ]);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Check current user's permissions
     * GET /api/permissions/me
     */
    public function getMyPermissions()
    {
        try {
            // Get user from auth filter (already decoded by AuthFilter)
            $user = $this->request->auth_user ?? null;
            
            if (!$user) {
                return $this->fail('User not authenticated', ResponseInterface::HTTP_UNAUTHORIZED);
            }

            $role = $user['role'];
            $permissions = $this->permissionModel->getByRole($role);
            $slugs = array_column($permissions, 'slug');

            return $this->respond([
                'status' => 'success',
                'data' => [
                    'role' => $role,
                    'permissions' => $permissions,
                    'permission_slugs' => $slugs
                ]
            ]);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Check if user has specific permission
     * GET /api/permissions/check/{slug}
     */
    public function checkPermission($slug)
    {
        try {
            // Get user from auth filter (already decoded by AuthFilter)
            $user = $this->request->auth_user ?? null;
            
            if (!$user) {
                return $this->fail('User not authenticated', ResponseInterface::HTTP_UNAUTHORIZED);
            }

            $role = $user['role'];
            $hasPermission = $this->permissionModel->hasPermission($role, $slug);

            return $this->respond([
                'status' => 'success',
                'data' => [
                    'permission' => $slug,
                    'has_permission' => $hasPermission
                ]
            ]);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage(), ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
