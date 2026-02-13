<?php

namespace App\Models;

use CodeIgniter\Model;

class LeaveRequestModel extends Model
{
    protected $table = 'leave_requests';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'user_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'attachment',
        'status',
        'approved_by',
        'approved_at',
        'approval_notes'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'user_id' => 'required|integer',
        'leave_type_id' => 'required|integer',
        'start_date' => 'required|valid_date',
        'end_date' => 'required|valid_date',
        'total_days' => 'required|integer|greater_than[0]',
        'reason' => 'required|min_length[10]',
        'status' => 'in_list[pending,approved,rejected,cancelled]'
    ];

    protected $validationMessages = [
        'reason' => [
            'required' => 'Alasan cuti wajib diisi',
            'min_length' => 'Alasan minimal 10 karakter'
        ],
        'total_days' => [
            'greater_than' => 'Jumlah hari harus lebih dari 0'
        ]
    ];

    /**
     * Get leave requests with details
     */
    public function getWithDetails($filters = [])
    {
        $builder = $this->builder();
        
        $builder->select('leave_requests.*, 
                         users.full_name as employee_name, 
                         users.nip as employee_nip,
                         leave_types.name as leave_type_name,
                         leave_types.color as leave_type_color,
                         approver.full_name as approver_name')
                ->join('users', 'users.id = leave_requests.user_id')
                ->join('leave_types', 'leave_types.id = leave_requests.leave_type_id')
                ->join('users as approver', 'approver.id = leave_requests.approved_by', 'left');

        // Filter by user
        if (isset($filters['user_id'])) {
            $builder->where('leave_requests.user_id', $filters['user_id']);
        }

        // Filter by status
        if (isset($filters['status'])) {
            $builder->where('leave_requests.status', $filters['status']);
        }

        // Filter by date range
        if (isset($filters['date_from'])) {
            $builder->where('leave_requests.start_date >=', $filters['date_from']);
        }
        if (isset($filters['date_to'])) {
            $builder->where('leave_requests.end_date <=', $filters['date_to']);
        }

        // Filter by leave type
        if (isset($filters['leave_type_id'])) {
            $builder->where('leave_requests.leave_type_id', $filters['leave_type_id']);
        }

        $builder->orderBy('leave_requests.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get pending requests for approval
     */
    public function getPendingRequests()
    {
        return $this->getWithDetails(['status' => 'pending']);
    }

    /**
     * Get user's leave requests
     */
    public function getUserLeaves($userId, $year = null)
    {
        $filters = ['user_id' => $userId];
        
        if ($year) {
            $filters['date_from'] = "$year-01-01";
            $filters['date_to'] = "$year-12-31";
        }
        
        return $this->getWithDetails($filters);
    }

    /**
     * Get leave balance for user
     */
    public function getLeaveBalance($userId, $year = null)
    {
        $year = $year ?? date('Y');
        
        $builder = $this->builder();
        $builder->select('leave_types.id, 
                         leave_types.name, 
                         leave_types.max_days,
                         COALESCE(SUM(CASE WHEN leave_requests.status = "approved" THEN leave_requests.total_days ELSE 0 END), 0) as used_days')
                ->join('leave_types', 'leave_types.id = leave_requests.leave_type_id', 'left')
                ->where('leave_requests.user_id', $userId)
                ->where('YEAR(leave_requests.start_date)', $year)
                ->groupBy('leave_types.id');

        $used = $builder->get()->getResultArray();

        // Get all leave types
        $leaveTypeModel = new LeaveTypeModel();
        $allTypes = $leaveTypeModel->getActiveTypes();

        $balance = [];
        foreach ($allTypes as $type) {
            $usedDays = 0;
            foreach ($used as $u) {
                if ($u['id'] == $type['id']) {
                    $usedDays = $u['used_days'];
                    break;
                }
            }

            $balance[] = [
                'leave_type_id' => $type['id'],
                'leave_type_name' => $type['name'],
                'name' => $type['name'],
                'code' => $type['code'],
                'color' => $type['color'],
                'max_days' => $type['max_days'],
                'used_days' => $usedDays,
                'remaining_days' => $type['max_days'] ? ($type['max_days'] - $usedDays) : null,
                'status' => $type['status']
            ];
        }

        return $balance;
    }

    /**
     * Calculate total days between dates (excluding weekends)
     */
    public function calculateWorkDays($startDate, $endDate)
    {
        $start = strtotime($startDate);
        $end = strtotime($endDate);
        $days = 0;

        while ($start <= $end) {
            $dayOfWeek = date('N', $start);
            // Count only weekdays (Monday = 1, Sunday = 7)
            if ($dayOfWeek < 6) {
                $days++;
            }
            $start = strtotime('+1 day', $start);
        }

        return $days;
    }

    /**
     * Check if dates overlap with existing approved leave
     */
    public function hasOverlap($userId, $startDate, $endDate, $excludeId = null)
    {
        $builder = $this->builder();
        $builder->where('user_id', $userId)
                ->where('status', 'approved')
                ->groupStart()
                    ->where('start_date <=', $endDate)
                    ->where('end_date >=', $startDate)
                ->groupEnd();

        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }
}
