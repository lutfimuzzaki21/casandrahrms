<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAttendanceRelatedTables extends Migration
{
    public function up()
    {
        // Locations Table
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
            ],
            'address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'type' => [
                'type' => 'ENUM',
                'constraint' => ['office', 'branch', 'client', 'other'],
                'default' => 'office',
            ],
            'latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,8',
            ],
            'longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,8',
            ],
            'radius' => [
                'type' => 'INT',
                'constraint' => 6,
                'default' => 100,
                'comment' => 'Radius in meters'
            ],
            'timezone' => [
                'type' => 'VARCHAR',
                'constraint' => '50',
                'default' => 'Asia/Jakarta',
            ],
            'work_start' => [
                'type' => 'TIME',
                'default' => '08:00:00',
            ],
            'work_end' => [
                'type' => 'TIME',
                'default' => '17:00:00',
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
        $this->forge->createTable('locations');

        // Attendances Table
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'location_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'date' => [
                'type' => 'DATE',
            ],
            'check_in' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'check_in_latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,8',
                'null' => true,
            ],
            'check_in_longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,8',
                'null' => true,
            ],
            'check_in_photo' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => true,
            ],
            'check_in_face_match' => [
                'type' => 'DECIMAL',
                'constraint' => '5,2',
                'null' => true,
                'comment' => 'Face recognition confidence score (0-100)'
            ],
            'check_in_distance' => [
                'type' => 'INT',
                'constraint' => 6,
                'null' => true,
                'comment' => 'Distance from location in meters'
            ],
            'check_out' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'check_out_latitude' => [
                'type' => 'DECIMAL',
                'constraint' => '10,8',
                'null' => true,
            ],
            'check_out_longitude' => [
                'type' => 'DECIMAL',
                'constraint' => '11,8',
                'null' => true,
            ],
            'check_out_photo' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
                'null' => true,
            ],
            'check_out_face_match' => [
                'type' => 'DECIMAL',
                'constraint' => '5,2',
                'null' => true,
            ],
            'check_out_distance' => [
                'type' => 'INT',
                'constraint' => 6,
                'null' => true,
            ],
            'work_hours' => [
                'type' => 'DECIMAL',
                'constraint' => '5,2',
                'default' => 0,
                'comment' => 'Total work hours'
            ],
            'late_duration' => [
                'type' => 'INT',
                'constraint' => 6,
                'default' => 0,
                'comment' => 'Late duration in minutes'
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['present', 'late', 'absent', 'leave', 'holiday'],
                'default' => 'present',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_synced' => [
                'type' => 'BOOLEAN',
                'default' => true,
                'comment' => 'For offline mode tracking'
            ],
            'synced_at' => [
                'type' => 'DATETIME',
                'null' => true,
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
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('location_id', 'locations', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('attendances');
    }

    public function down()
    {
        $this->forge->dropTable('attendances');
        $this->forge->dropTable('locations');
    }
}
