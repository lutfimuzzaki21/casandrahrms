<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFaceDataToUsers extends Migration
{
    public function up()
    {
        $fields = [
            'face_data' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'avatar',
                'comment' => 'Face-api.js descriptor for face recognition (JSON)'
            ]
        ];
        
        $this->forge->addColumn('users', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'face_data');
    }
}
