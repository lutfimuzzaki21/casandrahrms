<?php

namespace App\Models;

use CodeIgniter\Model;

class AttendanceModel extends Model
{
    protected $table            = 'attendances';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'location_id',
        'check_in',
        'check_out',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'check_in_photo',
        'check_out_photo',
        'check_in_face_match',
        'check_out_face_match',
        'check_in_distance',
        'check_out_distance',
        'work_hours',
        'late_duration',
        'status',
        'notes',
        'date'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'user_id'     => 'required|integer',
        'location_id' => 'required|integer',
        'check_in'    => 'required|valid_date',
    ];

    protected $validationMessages = [
        'user_id' => [
            'required' => 'User ID harus diisi',
            'integer' => 'User ID harus berupa angka',
        ],
        'location_id' => [
            'required' => 'Lokasi harus dipilih',
            'integer' => 'Location ID harus berupa angka',
        ],
        'check_in' => [
            'required' => 'Waktu check-in harus diisi',
            'valid_date' => 'Format waktu check-in tidak valid',
        ],
    ];

    /**
     * Get today's attendance for user
     */
    public function getTodayAttendance($userId)
    {
        return $this->where('user_id', $userId)
                    ->where('DATE(check_in)', date('Y-m-d'))
                    ->first();
    }

    /**
     * Check if user has checked in today
     */
    public function hasCheckedInToday($userId)
    {
        return $this->getTodayAttendance($userId) !== null;
    }

    /**
     * Get attendance history for user
     */
    public function getUserAttendanceHistory($userId, $startDate = null, $endDate = null, $limit = 30)
    {
        $builder = $this->select('attendances.*, locations.name as location_name, locations.address as location_address')
                        ->join('locations', 'locations.id = attendances.location_id', 'left')
                        ->where('attendances.user_id', $userId)
                        ->orderBy('attendances.check_in', 'DESC');

        if ($startDate) {
            $builder->where('DATE(attendances.check_in) >=', $startDate);
        }

        if ($endDate) {
            $builder->where('DATE(attendances.check_in) <=', $endDate);
        }

        return $builder->findAll($limit);
    }

    /**
     * Get monthly attendance summary
     */
    public function getMonthlyAttendanceSummary($userId, $year, $month)
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $attendances = $this->where('user_id', $userId)
                            ->where('DATE(check_in) >=', $startDate)
                            ->where('DATE(check_in) <=', $endDate)
                            ->findAll();

        $totalDays = count($attendances);
        $totalWorkDuration = array_sum(array_column($attendances, 'work_duration'));
        $onTime = 0;
        $late = 0;

        foreach ($attendances as $att) {
            if ($att['status'] === 'present') {
                $onTime++;
            } elseif ($att['status'] === 'late') {
                $late++;
            }
        }

        return [
            'total_days' => $totalDays,
            'total_work_hours' => round($totalWorkDuration / 60, 2),
            'on_time' => $onTime,
            'late' => $late,
            'attendances' => $attendances,
        ];
    }

    /**
     * Calculate work duration in minutes
     */
    public function calculateWorkDuration($checkIn, $checkOut)
    {
        $start = strtotime($checkIn);
        $end = strtotime($checkOut);
        
        return ($end - $start) / 60; // in minutes
    }

    /**
     * Update check-out
     */
    public function checkOut($attendanceId, $data)
    {
        $attendance = $this->find($attendanceId);
        
        if (!$attendance) {
            return false;
        }

        // Calculate work duration
        if (isset($data['check_out'])) {
            $data['work_duration'] = $this->calculateWorkDuration(
                $attendance['check_in'],
                $data['check_out']
            );
        }

        return $this->update($attendanceId, $data);
    }

    /**
     * Get attendance statistics for dashboard
     */
    public function getAttendanceStats($userId, $days = 30)
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        
        $attendances = $this->where('user_id', $userId)
                            ->where('DATE(check_in) >=', $startDate)
                            ->findAll();

        $stats = [
            'total_days' => count($attendances),
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'avg_work_hours' => 0,
        ];

        foreach ($attendances as $att) {
            switch ($att['status']) {
                case 'present':
                    $stats['present']++;
                    break;
                case 'late':
                    $stats['late']++;
                    break;
            }
        }

        $totalWorkMinutes = array_sum(array_column($attendances, 'work_duration'));
        $stats['avg_work_hours'] = count($attendances) > 0 
            ? round($totalWorkMinutes / count($attendances) / 60, 2) 
            : 0;

        return $stats;
    }

    /**
     * Get all attendances with user and location info (for admin)
     */
    public function getAllAttendancesWithDetails($startDate = null, $endDate = null, $limit = 50)
    {
        $builder = $this->select('attendances.*, users.full_name, users.nip, locations.name as location_name')
                        ->join('users', 'users.id = attendances.user_id')
                        ->join('locations', 'locations.id = attendances.location_id', 'left')
                        ->orderBy('attendances.check_in', 'DESC');

        if ($startDate) {
            $builder->where('DATE(attendances.check_in) >=', $startDate);
        }

        if ($endDate) {
            $builder->where('DATE(attendances.check_in) <=', $endDate);
        }

        return $builder->findAll($limit);
    }
}
