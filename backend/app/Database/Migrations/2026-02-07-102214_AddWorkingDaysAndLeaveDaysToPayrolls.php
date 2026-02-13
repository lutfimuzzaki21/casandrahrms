<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWorkingDaysAndLeaveDaysToPayrolls extends Migration
{
    public function up()
    {
        $fields = [
            'working_days' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
                'after' => 'attendance_days'
            ],
            'leave_days' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
                'after' => 'working_days'
            ]
        ];
        
        $this->forge->addColumn('payrolls', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('payrolls', ['working_days', 'leave_days']);
    }
}
