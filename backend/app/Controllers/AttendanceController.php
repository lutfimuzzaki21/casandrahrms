<?php

namespace App\Controllers;

use App\Models\AttendanceModel;
use App\Models\LocationModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class AttendanceController extends ResourceController
{
    protected $attendanceModel;
    protected $locationModel;
    protected $userModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->attendanceModel = new AttendanceModel();
        $this->locationModel = new LocationModel();
        $this->userModel = new UserModel();
        helper('filesystem');
        
        // Set timezone to Asia/Jakarta
        date_default_timezone_set('Asia/Jakarta');
    }

    /**
     * Check-in endpoint
     * POST /api/attendance/checkin
     */
    public function checkin()
    {
        $userId = $this->request->user->sub;

        // Check if already checked in today
        if ($this->attendanceModel->hasCheckedInToday($userId)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Anda sudah melakukan check-in hari ini',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Validasi input
        $rules = [
            'location_id' => 'required|integer',
            'latitude' => 'required|decimal',
            'longitude' => 'required|decimal',
            'notes' => 'permit_empty|max_length[500]',
            'photo' => 'permit_empty',
            'face_match_score' => 'permit_empty|decimal',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $locationId = $this->request->getVar('location_id');
        $latitude = $this->request->getVar('latitude');
        $longitude = $this->request->getVar('longitude');

        // Check if location exists and is active
        $location = $this->locationModel->find($locationId);
        if (!$location || $location['status'] !== 'active') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Lokasi tidak valid atau tidak aktif',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Check if user is within location radius
        if (!$this->locationModel->isWithinRadius($locationId, $latitude, $longitude)) {
            $distance = $this->locationModel->calculateDistance(
                $location['latitude'],
                $location['longitude'],
                $latitude,
                $longitude
            );

            return $this->respond([
                'status' => 'error',
                'message' => 'Anda berada di luar jangkauan lokasi',
                'data' => [
                    'distance' => round($distance, 2),
                    'max_radius' => $location['radius'],
                ],
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Handle photo upload
        $photoPath = null;
        $photoBase64 = $this->request->getVar('photo');
        if ($photoBase64) {
            $photoPath = $this->saveBase64Image($photoBase64, 'checkin', $userId);
        }

        // Calculate distance from location
        $distance = $this->locationModel->calculateDistance(
            $location['latitude'],
            $location['longitude'],
            $latitude,
            $longitude
        );

        // Determine status (present or late)
        $checkInTime = date('H:i:s');
        $status = ($checkInTime <= '09:00:00') ? 'present' : 'late';
        
        // Calculate late duration in minutes
        $lateDuration = 0;
        if ($status === 'late') {
            $workStart = strtotime(date('Y-m-d') . ' 09:00:00');
            $checkInDateTime = strtotime(date('Y-m-d H:i:s'));
            $lateDuration = round(($checkInDateTime - $workStart) / 60);
        }

        // Save attendance
        $data = [
            'user_id' => $userId,
            'location_id' => $locationId,
            'check_in' => date('Y-m-d H:i:s'),
            'check_in_latitude' => $latitude,
            'check_in_longitude' => $longitude,
            'check_in_photo' => $photoPath,
            'check_in_distance' => round($distance, 2),
            'notes' => $this->request->getVar('notes'),
            'status' => $status,
            'late_duration' => $lateDuration,
            'check_in_face_match' => $this->request->getVar('face_match_score'),
            'date' => date('Y-m-d'),
        ];

        $attendanceId = $this->attendanceModel->insert($data);

        if (!$attendanceId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menyimpan data check-in',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $attendance = $this->attendanceModel->find($attendanceId);

        return $this->respond([
            'status' => 'success',
            'message' => 'Check-in berhasil',
            'data' => $attendance,
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Check-out endpoint
     * POST /api/attendance/checkout
     */
    public function checkout()
    {
        $userId = $this->request->user->sub;

        // Get today's attendance
        $attendance = $this->attendanceModel->getTodayAttendance($userId);

        if (!$attendance) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Anda belum melakukan check-in hari ini',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        if ($attendance['check_out']) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Anda sudah melakukan check-out hari ini',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Validasi input
        $rules = [
            'latitude' => 'required|decimal',
            'longitude' => 'required|decimal',
            'notes' => 'permit_empty|max_length[500]',
            'photo' => 'permit_empty',
            'face_match_score' => 'permit_empty|decimal',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $latitude = $this->request->getVar('latitude');
        $longitude = $this->request->getVar('longitude');

        // Check if user is within location radius
        if (!$this->locationModel->isWithinRadius($attendance['location_id'], $latitude, $longitude)) {
            $location = $this->locationModel->find($attendance['location_id']);
            $distance = $this->locationModel->calculateDistance(
                $location['latitude'],
                $location['longitude'],
                $latitude,
                $longitude
            );

            return $this->respond([
                'status' => 'error',
                'message' => 'Anda berada di luar jangkauan lokasi',
                'data' => [
                    'distance' => round($distance, 2),
                    'max_radius' => $location['radius'],
                ],
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Handle photo upload
        $photoPath = null;
        $photoBase64 = $this->request->getVar('photo');
        if ($photoBase64) {
            $photoPath = $this->saveBase64Image($photoBase64, 'checkout', $userId);
        }

        // Calculate distance from location
        $location = $this->locationModel->find($attendance['location_id']);
        $distance = $this->locationModel->calculateDistance(
            $location['latitude'],
            $location['longitude'],
            $latitude,
            $longitude
        );

        // Calculate work hours
        $checkInTime = strtotime($attendance['check_in']);
        $checkOutTime = strtotime(date('Y-m-d H:i:s'));
        $workHours = round(($checkOutTime - $checkInTime) / 3600, 2);

        // Update attendance
        $data = [
            'check_out' => date('Y-m-d H:i:s'),
            'check_out_latitude' => $latitude,
            'check_out_longitude' => $longitude,
            'check_out_photo' => $photoPath,
            'check_out_distance' => round($distance, 2),
            'check_out_face_match' => $this->request->getVar('face_match_score'),
            'work_hours' => $workHours,
        ];

        $success = $this->attendanceModel->checkOut($attendance['id'], $data);

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menyimpan data check-out',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $updatedAttendance = $this->attendanceModel->find($attendance['id']);

        return $this->respond([
            'status' => 'success',
            'message' => 'Check-out berhasil',
            'data' => $updatedAttendance,
        ]);
    }

    /**
     * Get today's attendance status
     * GET /api/attendance/today
     */
    public function today()
    {
        $userId = $this->request->user->sub;
        $attendance = $this->attendanceModel->getTodayAttendance($userId);

        if (!$attendance) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Belum ada data presensi hari ini',
                'data' => null,
            ]);
        }

        // Add location info
        $location = $this->locationModel->find($attendance['location_id']);
        $attendance['location'] = $location;

        return $this->respond([
            'status' => 'success',
            'data' => $attendance,
        ]);
    }

    /**
     * Get attendance history
     * GET /api/attendance/history
     */
    public function history()
    {
        // Check if admin is requesting another user's history
        $requestedUserId = $this->request->getVar('user_id');
        $currentUserId = $this->request->user->sub;
        $currentUserRole = $this->request->user->role ?? 'employee';
        
        // If requesting another user's data, check if user has permission
        if ($requestedUserId && $requestedUserId != $currentUserId) {
            if (!in_array($currentUserRole, ['owner', 'admin', 'manager'])) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Unauthorized to view other users attendance'
                ], ResponseInterface::HTTP_FORBIDDEN);
            }
            $userId = $requestedUserId;
        } else {
            $userId = $currentUserId;
        }
        
        $startDate = $this->request->getVar('start_date');
        $endDate = $this->request->getVar('end_date');
        $limit = $this->request->getVar('limit') ?? 30;

        $attendances = $this->attendanceModel->getUserAttendanceHistory($userId, $startDate, $endDate, $limit);

        return $this->respond([
            'status' => 'success',
            'data' => $attendances,
        ]);
    }

    /**
     * Get monthly summary
     * GET /api/attendance/monthly-summary
     */
    public function monthlySummary()
    {
        $userId = $this->request->user->sub;
        $year = $this->request->getVar('year') ?? date('Y');
        $month = $this->request->getVar('month') ?? date('m');

        $summary = $this->attendanceModel->getMonthlyAttendanceSummary($userId, $year, $month);

        return $this->respond([
            'status' => 'success',
            'data' => $summary,
        ]);
    }

    /**
     * Get attendance statistics
     * GET /api/attendance/stats
     */
    public function stats()
    {
        $userId = $this->request->user->sub;
        $days = $this->request->getVar('days') ?? 30;

        $stats = $this->attendanceModel->getAttendanceStats($userId, $days);

        return $this->respond([
            'status' => 'success',
            'data' => $stats,
        ]);
    }

    /**
     * Get attendance records with filters
     * GET /api/attendance/records
     */
    public function records()
    {
        $search = $this->request->getVar('search');
        $departmentId = $this->request->getVar('department_id');
        $dateFrom = $this->request->getVar('date_from') ?? date('Y-m-01');
        $dateTo = $this->request->getVar('date_to') ?? date('Y-m-d');

        $builder = $this->attendanceModel->builder();
        
        // Join with users and employees tables
        $builder->select('attendances.*, users.full_name as employee_name, users.nip as employee_id, users.avatar as employee_photo, locations.name as location_name, employees.department_id')
                ->join('users', 'users.id = attendances.user_id')
                ->join('employees', 'employees.user_id = users.id', 'left')
                ->join('locations', 'locations.id = attendances.location_id', 'left')
                ->where('attendances.date >=', $dateFrom)
                ->where('attendances.date <=', $dateTo);

        // Search filter
        if ($search) {
            $builder->groupStart()
                    ->like('users.full_name', $search)
                    ->orLike('users.nip', $search)
                    ->groupEnd();
        }

        // Department filter (only if provided, not null, and not empty)
        if (!empty($departmentId) && $departmentId !== null && $departmentId !== 'null') {
            $builder->where('employees.department_id', $departmentId);
        }

        $builder->orderBy('attendances.check_in', 'DESC');

        // Debug: Log the SQL query
        $sql = $builder->getCompiledSelect(false);
        log_message('debug', 'Attendance Records SQL: ' . $sql);

        $records = $builder->get()->getResultArray();
        
        // Debug: Log the count
        log_message('debug', 'Records found: ' . count($records));

        // Format data
        foreach ($records as &$record) {
            // Use date column from database if available, otherwise extract from check_in
            if (!empty($record['date'])) {
                $dateTimestamp = strtotime($record['date']);
                $record['date_formatted'] = date('l, j F Y', $dateTimestamp);
            } elseif ($record['check_in']) {
                $timestamp = strtotime($record['check_in']);
                $record['date'] = date('Y-m-d', $timestamp);
                $record['date_formatted'] = date('l, j F Y', $timestamp);
            } else {
                $record['date'] = null;
                $record['date_formatted'] = null;
            }

            // Check if late
            if ($record['check_in']) {
                $checkInTime = date('H:i:s', strtotime($record['check_in']));
                $record['is_late'] = $checkInTime > '09:00:00';
            } else {
                $record['is_late'] = false;
            }

            // Work hours already in database
            $record['work_hours'] = $record['work_hours'] ?? 0;
            $record['late_duration'] = $record['late_duration'] ?? 0;
            
            // Format times
            $record['check_in_time'] = $record['check_in'] ? date('H:i', strtotime($record['check_in'])) : null;
            $record['check_out_time'] = $record['check_out'] ? date('H:i', strtotime($record['check_out'])) : null;
        }

        return $this->respond([
            'status' => 'success',
            'data' => $records,
        ]);
    }

    /**
     * Get all attendances (Admin only)
     * GET /api/attendance
     */
    public function index()
    {
        $startDate = $this->request->getVar('start_date');
        $endDate = $this->request->getVar('end_date');
        $limit = $this->request->getVar('limit') ?? 50;

        $attendances = $this->attendanceModel->getAllAttendancesWithDetails($startDate, $endDate, $limit);

        return $this->respond([
            'status' => 'success',
            'data' => $attendances,
        ]);
    }

    /**
     * Get active locations
     * GET /api/attendance/locations
     */
    public function locations()
    {
        $locations = $this->locationModel->getActiveLocations();

        return $this->respond([
            'status' => 'success',
            'data' => $locations,
        ]);
    }

    /**
     * Get nearest location
     * POST /api/attendance/nearest-location
     */
    public function nearestLocation()
    {
        $rules = [
            'latitude' => 'required|decimal',
            'longitude' => 'required|decimal',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $latitude = $this->request->getVar('latitude');
        $longitude = $this->request->getVar('longitude');

        $nearest = $this->locationModel->getNearestLocation($latitude, $longitude);

        return $this->respond([
            'status' => 'success',
            'data' => $nearest,
        ]);
    }

    /**
     * Save base64 image to file
     */
    private function saveBase64Image($base64String, $type, $userId)
    {
        // Remove data:image/...;base64, prefix if exists
        if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $type_match)) {
            $base64String = substr($base64String, strpos($base64String, ',') + 1);
            $imageType = $type_match[1];
        } else {
            $imageType = 'jpg';
        }

        $imageData = base64_decode($base64String);

        if ($imageData === false) {
            return null;
        }

        // Create directory in public folder if not exists
        $uploadPath = FCPATH . 'uploads/attendance/' . date('Y/m/');
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Generate unique filename
        $filename = $type . '_' . $userId . '_' . date('YmdHis') . '_' . uniqid() . '.' . $imageType;
        $filepath = $uploadPath . $filename;

        // Save file
        if (file_put_contents($filepath, $imageData)) {
            return 'uploads/attendance/' . date('Y/m/') . $filename;
        }

        return null;
    }
}
