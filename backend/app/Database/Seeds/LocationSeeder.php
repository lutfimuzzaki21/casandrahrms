<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'name' => 'Kantor Pusat Jakarta',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'radius' => 100,
                'address' => 'Jl. Sudirman No. 123, Jakarta Pusat',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Kantor Cabang Bandung',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'radius' => 100,
                'address' => 'Jl. Asia Afrika No. 45, Bandung',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Kantor Cabang Surabaya',
                'latitude' => -7.2575,
                'longitude' => 112.7521,
                'radius' => 100,
                'address' => 'Jl. Tunjungan No. 67, Surabaya',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ];

        $this->db->table('locations')->insertBatch($data);

        echo "Location seeder completed: " . count($data) . " locations added.\n";
    }
}
