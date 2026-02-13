<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPtkpStatusToEmployees extends Migration
{
    public function up()
    {
        $fields = [
            'ptkp_status' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
                'default' => 'TK/0',
                'after' => 'salary_type'
            ]
        ];
        
        $this->forge->addColumn('employees', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('employees', 'ptkp_status');
    }
}
