<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePermissionsTables extends Migration
{
    public function up()
    {
        // Permissions table
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => '100',
                'unique' => true,
            ],
            'slug' => [
                'type' => 'VARCHAR',
                'constraint' => '100',
                'unique' => true,
                'comment' => 'Used for checking permission in code'
            ],
            'module' => [
                'type' => 'VARCHAR',
                'constraint' => '50',
                'comment' => 'Module group: employees, attendance, payroll, etc'
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['active', 'inactive'],
                'default' => 'active',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('module');
        $this->forge->createTable('permissions');

        // Role Permissions table (many-to-many)
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'role' => [
                'type' => 'ENUM',
                'constraint' => ['owner', 'admin', 'manager', 'employee'],
            ],
            'permission_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['role', 'permission_id']);
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('role_permissions');

        // Insert default permissions
        $permissions = [
            // Dashboard
            ['name' => 'View Dashboard', 'slug' => 'view_dashboard', 'module' => 'dashboard', 'description' => 'Can view dashboard and statistics'],
            
            // Employees
            ['name' => 'View Employees', 'slug' => 'view_employees', 'module' => 'employees', 'description' => 'Can view employee list and details'],
            ['name' => 'Add Employee', 'slug' => 'add_employee', 'module' => 'employees', 'description' => 'Can add new employee'],
            ['name' => 'Edit Employee', 'slug' => 'edit_employee', 'module' => 'employees', 'description' => 'Can edit employee information'],
            ['name' => 'Delete Employee', 'slug' => 'delete_employee', 'module' => 'employees', 'description' => 'Can delete employee'],
            ['name' => 'Import Employees', 'slug' => 'import_employees', 'module' => 'employees', 'description' => 'Can import employees from Excel'],
            
            // Attendance
            ['name' => 'View Attendance', 'slug' => 'view_attendance', 'module' => 'attendance', 'description' => 'Can view attendance records'],
            ['name' => 'Clock In/Out', 'slug' => 'clock_attendance', 'module' => 'attendance', 'description' => 'Can clock in and out'],
            ['name' => 'Edit Attendance', 'slug' => 'edit_attendance', 'module' => 'attendance', 'description' => 'Can edit attendance records'],
            ['name' => 'Delete Attendance', 'slug' => 'delete_attendance', 'module' => 'attendance', 'description' => 'Can delete attendance records'],
            
            // Leave
            ['name' => 'View Leave', 'slug' => 'view_leave', 'module' => 'leave', 'description' => 'Can view leave requests'],
            ['name' => 'Request Leave', 'slug' => 'request_leave', 'module' => 'leave', 'description' => 'Can request leave'],
            ['name' => 'Approve Leave', 'slug' => 'approve_leave', 'module' => 'leave', 'description' => 'Can approve/reject leave requests'],
            ['name' => 'Manage Leave Types', 'slug' => 'manage_leave_types', 'module' => 'leave', 'description' => 'Can add/edit/delete leave types'],
            
            // Payroll
            ['name' => 'View Payroll', 'slug' => 'view_payroll', 'module' => 'payroll', 'description' => 'Can view payroll records'],
            ['name' => 'Generate Payroll', 'slug' => 'generate_payroll', 'module' => 'payroll', 'description' => 'Can generate payroll'],
            ['name' => 'Approve Payroll', 'slug' => 'approve_payroll', 'module' => 'payroll', 'description' => 'Can approve payroll'],
            ['name' => 'Pay Payroll', 'slug' => 'pay_payroll', 'module' => 'payroll', 'description' => 'Can mark payroll as paid'],
            ['name' => 'View Own Payslip', 'slug' => 'view_own_payslip', 'module' => 'payroll', 'description' => 'Can view own payroll slip'],
            ['name' => 'Manage Salary Components', 'slug' => 'manage_salary_components', 'module' => 'payroll', 'description' => 'Can manage salary components'],
            
            // Loans
            ['name' => 'View Loans', 'slug' => 'view_loans', 'module' => 'loans', 'description' => 'Can view loan records'],
            ['name' => 'Request Loan', 'slug' => 'request_loan', 'module' => 'loans', 'description' => 'Can request loan'],
            ['name' => 'Approve Loan', 'slug' => 'approve_loan', 'module' => 'loans', 'description' => 'Can approve/reject loan requests'],
            ['name' => 'Manage Loan Payments', 'slug' => 'manage_loan_payments', 'module' => 'loans', 'description' => 'Can manage loan payments'],
            
            // Recruitment
            ['name' => 'View Jobs', 'slug' => 'view_jobs', 'module' => 'recruitment', 'description' => 'Can view job postings'],
            ['name' => 'Manage Jobs', 'slug' => 'manage_jobs', 'module' => 'recruitment', 'description' => 'Can add/edit/delete job postings'],
            ['name' => 'View Applicants', 'slug' => 'view_applicants', 'module' => 'recruitment', 'description' => 'Can view job applications'],
            ['name' => 'Manage Applicants', 'slug' => 'manage_applicants', 'module' => 'recruitment', 'description' => 'Can review and manage applications'],
            
            // Reports
            ['name' => 'View Reports', 'slug' => 'view_reports', 'module' => 'reports', 'description' => 'Can view all reports'],
            ['name' => 'Export Reports', 'slug' => 'export_reports', 'module' => 'reports', 'description' => 'Can export reports to PDF/Excel'],
            
            // Performance
            ['name' => 'View Performance', 'slug' => 'view_performance', 'module' => 'performance', 'description' => 'Can view performance reviews'],
            ['name' => 'Manage Performance', 'slug' => 'manage_performance', 'module' => 'performance', 'description' => 'Can create and manage performance reviews'],
            
            // Organization
            ['name' => 'Manage Departments', 'slug' => 'manage_departments', 'module' => 'organization', 'description' => 'Can add/edit/delete departments'],
            ['name' => 'Manage Positions', 'slug' => 'manage_positions', 'module' => 'organization', 'description' => 'Can add/edit/delete positions'],
            ['name' => 'Manage Locations', 'slug' => 'manage_locations', 'module' => 'organization', 'description' => 'Can add/edit/delete office locations'],
            
            // Users & Permissions
            ['name' => 'View Users', 'slug' => 'view_users', 'module' => 'users', 'description' => 'Can view user list'],
            ['name' => 'Manage Users', 'slug' => 'manage_users', 'module' => 'users', 'description' => 'Can add/edit/delete users'],
            ['name' => 'Manage Permissions', 'slug' => 'manage_permissions', 'module' => 'users', 'description' => 'Can manage role permissions'],
            
            // Settings
            ['name' => 'View Settings', 'slug' => 'view_settings', 'module' => 'settings', 'description' => 'Can view settings'],
            ['name' => 'Manage Settings', 'slug' => 'manage_settings', 'module' => 'settings', 'description' => 'Can edit company and app settings'],
        ];

        $this->db->table('permissions')->insertBatch($permissions);

        // Assign permissions to roles
        $permissionIds = $this->db->table('permissions')->select('id, slug')->get()->getResultArray();
        $permissionMap = array_column($permissionIds, 'id', 'slug');

        $rolePermissions = [];

        // Owner - Full Access
        foreach ($permissionMap as $id) {
            $rolePermissions[] = ['role' => 'owner', 'permission_id' => $id];
        }

        // Admin - Almost Full Access (except manage_permissions)
        foreach ($permissionMap as $slug => $id) {
            if ($slug !== 'manage_permissions') {
                $rolePermissions[] = ['role' => 'admin', 'permission_id' => $id];
            }
        }

        // Manager - Operational Access
        $managerPermissions = [
            'view_dashboard', 'view_employees', 'edit_employee', 'view_attendance', 
            'edit_attendance', 'view_leave', 'approve_leave', 'view_payroll', 
            'view_loans', 'approve_loan', 'view_jobs', 'manage_jobs', 
            'view_applicants', 'manage_applicants', 'view_reports', 'export_reports',
            'view_performance', 'manage_performance', 'view_settings'
        ];
        foreach ($managerPermissions as $slug) {
            if (isset($permissionMap[$slug])) {
                $rolePermissions[] = ['role' => 'manager', 'permission_id' => $permissionMap[$slug]];
            }
        }

        // Employee - Basic Access
        $employeePermissions = [
            'view_dashboard', 'clock_attendance', 'view_attendance', 
            'request_leave', 'view_leave', 'view_own_payslip',
            'request_loan', 'view_loans'
        ];
        foreach ($employeePermissions as $slug) {
            if (isset($permissionMap[$slug])) {
                $rolePermissions[] = ['role' => 'employee', 'permission_id' => $permissionMap[$slug]];
            }
        }

        $this->db->table('role_permissions')->insertBatch($rolePermissions);
    }

    public function down()
    {
        $this->forge->dropTable('role_permissions', true);
        $this->forge->dropTable('permissions', true);
    }
}
