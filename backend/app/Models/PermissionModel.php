<?php

namespace App\Models;

use CodeIgniter\Model;

class PermissionModel extends Model
{
    protected $table = 'permissions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'name',
        'slug',
        'module',
        'description',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Validation
    protected $validationRules = [
        'name' => 'required|string|max_length[100]',
        'slug' => 'required|string|max_length[100]|is_unique[permissions.slug,id,{id}]',
        'module' => 'required|string|max_length[50]',
        'status' => 'in_list[active,inactive]'
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'Permission name is required',
        ],
        'slug' => [
            'required' => 'Permission slug is required',
            'is_unique' => 'Permission slug already exists',
        ],
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    /**
     * Get all permissions grouped by module
     */
    public function getGroupedByModule($status = 'active')
    {
        $builder = $this->where('status', $status)->orderBy('module', 'ASC')->orderBy('name', 'ASC');
        $permissions = $builder->findAll();

        $grouped = [];
        foreach ($permissions as $permission) {
            $module = $permission['module'];
            if (!isset($grouped[$module])) {
                $grouped[$module] = [];
            }
            $grouped[$module][] = $permission;
        }

        return $grouped;
    }

    /**
     * Get permissions by role
     */
    public function getByRole($role)
    {
        return $this->select('permissions.*')
            ->join('role_permissions', 'role_permissions.permission_id = permissions.id')
            ->where('role_permissions.role', $role)
            ->where('permissions.status', 'active')
            ->findAll();
    }

    /**
     * Get permission slugs by role (for quick checking)
     */
    public function getSlugsByRole($role)
    {
        $permissions = $this->getByRole($role);
        return array_column($permissions, 'slug');
    }

    /**
     * Check if role has specific permission
     */
    public function hasPermission($role, $permissionSlug)
    {
        $slugs = $this->getSlugsByRole($role);
        return in_array($permissionSlug, $slugs);
    }

    /**
     * Get all unique modules
     */
    public function getModules()
    {
        return $this->select('module')
            ->distinct()
            ->orderBy('module', 'ASC')
            ->findColumn('module');
    }
}
