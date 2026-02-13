<?php

namespace App\Models;

use CodeIgniter\Model;

class RolePermissionModel extends Model
{
    protected $table = 'role_permissions';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'role',
        'permission_id'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = null; // No updated_at field

    // Validation
    protected $validationRules = [
        'role' => 'required|in_list[owner,admin,manager,employee]',
        'permission_id' => 'required|integer'
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    /**
     * Sync permissions for a role (delete old, insert new)
     */
    public function syncPermissions($role, array $permissionIds)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        // Delete existing permissions
        $this->where('role', $role)->delete();

        // Insert new permissions
        if (!empty($permissionIds)) {
            $data = [];
            $now = date('Y-m-d H:i:s');
            
            foreach ($permissionIds as $permissionId) {
                $data[] = [
                    'role' => $role,
                    'permission_id' => (int)$permissionId,
                    'created_at' => $now
                ];
            }
            
            // Use insertBatch without timestamps auto-set
            $builder = $db->table($this->table);
            $builder->insertBatch($data);
        }

        $db->transComplete();

        return $db->transStatus();
    }

    /**
     * Get permission IDs for a role
     */
    public function getPermissionIds($role)
    {
        return $this->where('role', $role)
            ->findColumn('permission_id');
    }

    /**
     * Check if role has permission
     */
    public function roleHasPermission($role, $permissionId)
    {
        return $this->where('role', $role)
            ->where('permission_id', $permissionId)
            ->countAllResults() > 0;
    }

    /**
     * Add permission to role
     */
    public function addPermission($role, $permissionId)
    {
        // Check if already exists
        if ($this->roleHasPermission($role, $permissionId)) {
            return true;
        }

        return $this->insert([
            'role' => $role,
            'permission_id' => $permissionId
        ]);
    }

    /**
     * Remove permission from role
     */
    public function removePermission($role, $permissionId)
    {
        return $this->where('role', $role)
            ->where('permission_id', $permissionId)
            ->delete();
    }
}
