<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDailySalaryToEmployees extends Migration
{
    public function up()
    {
        // Add daily_salary field to employees table
        $fields = [
            'daily_salary' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'default' => 0.00,
                'after' => 'basic_salary'
            ],
            'salary_type' => [
                'type' => 'ENUM',
                'constraint' => ['fixed', 'daily', 'mixed'],
                'default' => 'mixed',
                'after' => 'daily_salary'
            ],
            'ptkp_status' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
                'default' => 'TK/0',
                'after' => 'salary_type'
            ]
        ];
        
        $this->forge->addColumn('employees', $fields);

        // Add PPh21 settings to app_settings table
        $data = [
            [
                'setting_key' => 'pph21_enabled',
                'setting_value' => '1',
                'setting_group' => 'payroll',
                'description' => 'Enable/disable PPh21 tax calculation'
            ],
            [
                'setting_key' => 'ptkp_status_default',
                'setting_value' => 'TK/0',
                'setting_group' => 'payroll',
                'description' => 'Default PTKP status (TK/0, K/0, K/1, etc)'
            ],
            [
                'setting_key' => 'ptkp_tk0',
                'setting_value' => '54000000',
                'setting_group' => 'payroll',
                'description' => 'PTKP for TK/0 status (yearly)'
            ],
            [
                'setting_key' => 'ptkp_k0',
                'setting_value' => '58500000',
                'setting_group' => 'payroll',
                'description' => 'PTKP for K/0 status (yearly)'
            ],
            [
                'setting_key' => 'ptkp_k1',
                'setting_value' => '63000000',
                'setting_group' => 'payroll',
                'description' => 'PTKP for K/1 status (yearly)'
            ],
            [
                'setting_key' => 'ptkp_k2',
                'setting_value' => '67500000',
                'setting_group' => 'payroll',
                'description' => 'PTKP for K/2 status (yearly)'
            ],
            [
                'setting_key' => 'ptkp_k3',
                'setting_value' => '72000000',
                'setting_group' => 'payroll',
                'description' => 'PTKP for K/3 status (yearly)'
            ],
            [
                'setting_key' => 'biaya_jabatan_rate',
                'setting_value' => '0.05',
                'setting_group' => 'payroll',
                'description' => 'Biaya jabatan rate (5%)'
            ],
            [
                'setting_key' => 'biaya_jabatan_max',
                'setting_value' => '500000',
                'setting_group' => 'payroll',
                'description' => 'Biaya jabatan max per month'
            ]
        ];

        $this->db->table('app_settings')->insertBatch($data);
    }

    public function down()
    {
        // Remove fields
        $this->forge->dropColumn('employees', ['daily_salary', 'salary_type', 'ptkp_status']);

        // Remove settings
        $this->db->table('app_settings')
                 ->whereIn('setting_key', [
                     'pph21_enabled', 
                     'ptkp_status_default',
                     'ptkp_tk0',
                     'ptkp_k0',
                     'ptkp_k1',
                     'ptkp_k2',
                     'ptkp_k3',
                     'biaya_jabatan_rate',
                     'biaya_jabatan_max'
                 ])
                 ->delete();
    }
}
