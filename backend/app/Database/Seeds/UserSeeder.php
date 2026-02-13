<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        // Hash password untuk semua user
        $password = password_hash('password123', PASSWORD_BCRYPT);

        $data = [
            [
                'nip'         => 'OWN001',
                'username'    => 'owner',
                'email'       => 'owner@casandrahrms.com',
                'password'    => $password,
                'full_name'   => 'System Owner',
                'phone'       => '081234567890',
                'role'        => 'owner',
                'status'      => 'active',
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ],
            [
                'nip'         => 'ADM001',
                'username'    => 'admin',
                'email'       => 'admin@casandrahrms.com',
                'password'    => $password,
                'full_name'   => 'System Admin',
                'phone'       => '081234567891',
                'role'        => 'admin',
                'status'      => 'active',
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ],
            [
                'nip'         => 'MGR001',
                'username'    => 'manager',
                'email'       => 'manager@casandrahrms.com',
                'password'    => $password,
                'full_name'   => 'Department Manager',
                'phone'       => '081234567892',
                'role'        => 'manager',
                'status'      => 'active',
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ],
            [
                'nip'         => 'EMP001',
                'username'    => 'employee',
                'email'       => 'employee@casandrahrms.com',
                'password'    => $password,
                'full_name'   => 'Regular Employee',
                'phone'       => '081234567893',
                'role'        => 'employee',
                'status'      => 'active',
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ],
        ];

        // Menggunakan Query Builder untuk insert
        $this->db->table('users')->insertBatch($data);

        echo "✅ User seeder berhasil dijalankan!\n";
        echo "Login credentials:\n";
        echo "- Owner: owner@casandrahrms.com / password123\n";
        echo "- Admin: admin@casandrahrms.com / password123\n";
        echo "- Manager: manager@casandrahrms.com / password123\n";
        echo "- Employee: employee@casandrahrms.com / password123\n";
    }
}
