<?php

namespace App\Controllers;

use App\Models\LeaveRequestModel;
use App\Models\LeaveTypeModel;
use App\Models\EmployeeModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class LeaveController extends ResourceController
{
    protected $leaveRequestModel;
    protected $leaveTypeModel;
    protected $employeeModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->leaveRequestModel = new LeaveRequestModel();
        $this->leaveTypeModel = new LeaveTypeModel();
        $this->employeeModel = new EmployeeModel();
        helper('filesystem');
    }

    /**
     * Get all leave types
     * GET /api/leave/types
     */
    public function getTypes()
    {
        // Get all types (active and inactive) for admin management
        $types = $this->leaveTypeModel->findAll();

        return $this->respond([
            'status' => 'success',
            'data' => $types,
        ]);
    }

    /**
     * Get active leave types only (for employee leave request form)
     * GET /api/leave/types/active
     */
    public function getActiveTypes()
    {
        $types = $this->leaveTypeModel->getActiveTypes();

        return $this->respond([
            'status' => 'success',
            'data' => $types,
        ]);
    }

    /**
     * Create new leave type (Admin only)
     * POST /api/leave/types
     */
    public function createType()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Convert boolean fields
        if (isset($data['is_paid'])) {
            $data['is_paid'] = $data['is_paid'] ? 1 : 0;
        }
        if (isset($data['requires_approval'])) {
            $data['requires_approval'] = $data['requires_approval'] ? 1 : 0;
        }
        if (isset($data['is_active'])) {
            $data['status'] = $data['is_active'] ? 'active' : 'inactive';
            unset($data['is_active']);
        } else {
            $data['status'] = 'active';
        }

        if (!$this->leaveTypeModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->leaveTypeModel->errors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $id = $this->leaveTypeModel->insert($data);

        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal membuat jenis cuti',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Jenis cuti berhasil ditambahkan',
            'data' => $this->leaveTypeModel->find($id),
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update leave type (Admin only)
     * PUT /api/leave/types/:id
     */
    public function updateType($id)
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $existing = $this->leaveTypeModel->find($id);
        if (!$existing) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Jenis cuti tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Convert boolean fields
        if (isset($data['is_paid'])) {
            $data['is_paid'] = $data['is_paid'] ? 1 : 0;
        }
        if (isset($data['requires_approval'])) {
            $data['requires_approval'] = $data['requires_approval'] ? 1 : 0;
        }
        if (isset($data['is_active'])) {
            $data['status'] = $data['is_active'] ? 'active' : 'inactive';
            unset($data['is_active']);
        }

        if (!$this->leaveTypeModel->update($id, $data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate jenis cuti',
                'errors' => $this->leaveTypeModel->errors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Jenis cuti berhasil diupdate',
            'data' => $this->leaveTypeModel->find($id),
        ]);
    }

    /**
     * Delete leave type (Admin only)
     * DELETE /api/leave/types/:id
     */
    public function deleteType($id)
    {
        if (!$this->leaveTypeModel->find($id)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Jenis cuti tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $this->leaveTypeModel->delete($id);

        return $this->respond([
            'status' => 'success',
            'message' => 'Jenis cuti berhasil dihapus',
        ]);
    }

    /**
     * Get user's leave requests
     * GET /api/leave/requests
     */
    public function getRequests()
    {
        $userId = $this->request->user->sub;
        $status = $this->request->getVar('status');
        $year = $this->request->getVar('year') ?? date('Y');

        $filters = ['user_id' => $userId];
        
        if ($status) {
            $filters['status'] = $status;
        }

        $filters['date_from'] = "$year-01-01";
        $filters['date_to'] = "$year-12-31";

        $requests = $this->leaveRequestModel->getWithDetails($filters);

        return $this->respond([
            'status' => 'success',
            'data' => $requests,
        ]);
    }

    /**
     * Get all leave requests (Manager/Admin)
     * GET /api/leave/requests/all
     */
    public function getAllRequests()
    {
        $status = $this->request->getVar('status');
        $year = $this->request->getVar('year') ?? date('Y');
        $userId = $this->request->getVar('user_id');

        $filters = [];
        
        if ($status) {
            $filters['status'] = $status;
        }
        
        if ($userId) {
            $filters['user_id'] = $userId;
        }

        $filters['date_from'] = "$year-01-01";
        $filters['date_to'] = "$year-12-31";

        $requests = $this->leaveRequestModel->getWithDetails($filters);

        return $this->respond([
            'status' => 'success',
            'data' => $requests,
        ]);
    }

    /**
     * Get pending requests for approval
     * GET /api/leave/pending
     */
    public function getPendingRequests()
    {
        $requests = $this->leaveRequestModel->getPendingRequests();

        return $this->respond([
            'status' => 'success',
            'data' => $requests,
        ]);
    }

    /**
     * Create leave request
     * POST /api/leave/requests
     */
    public function createRequest()
    {
        $userId = $this->request->user->sub;
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Debug logging
        log_message('debug', 'Leave Request Data: ' . json_encode($data));
        log_message('debug', 'User ID: ' . $userId);

        // Set user_id from authenticated user
        $data['user_id'] = $userId;

        // Validate required fields first
        if (empty($data['leave_type_id'])) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Jenis cuti wajib dipilih',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        if (empty($data['start_date']) || empty($data['end_date'])) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Tanggal mulai dan selesai wajib diisi',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        if (empty($data['reason']) || strlen($data['reason']) < 10) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Alasan cuti wajib diisi minimal 10 karakter',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Calculate total days
        $data['total_days'] = $this->leaveRequestModel->calculateWorkDays(
            $data['start_date'], 
            $data['end_date']
        );

        if ($data['total_days'] <= 0) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Tanggal selesai harus lebih besar dari tanggal mulai',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Check for overlapping leaves
        if ($this->leaveRequestModel->hasOverlap($userId, $data['start_date'], $data['end_date'])) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Tanggal cuti bertabrakan dengan cuti yang sudah disetujui',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // Check leave balance
        $leaveType = $this->leaveTypeModel->find($data['leave_type_id']);
        if ($leaveType && $leaveType['max_days']) {
            $balance = $this->leaveRequestModel->getLeaveBalance($userId);
            foreach ($balance as $b) {
                if ($b['leave_type_id'] == $data['leave_type_id']) {
                    if ($b['remaining_days'] < $data['total_days']) {
                        return $this->respond([
                            'status' => 'error',
                            'message' => 'Sisa cuti tidak mencukupi',
                            'data' => [
                                'remaining' => $b['remaining_days'],
                                'requested' => $data['total_days']
                            ]
                        ], ResponseInterface::HTTP_BAD_REQUEST);
                    }
                }
            }
        }

        // Handle attachment upload
        if (isset($data['attachment']) && strpos($data['attachment'], 'data:') === 0) {
            $attachmentPath = $this->saveBase64File($data['attachment'], 'leave');
            $data['attachment'] = $attachmentPath;
        }

        // Default status
        $data['status'] = 'pending';

        if (!$this->leaveRequestModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->leaveRequestModel->errors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $id = $this->leaveRequestModel->insert($data);

        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengajukan cuti',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Pengajuan cuti berhasil dikirim',
            'data' => $this->leaveRequestModel->find($id),
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update leave request status (Approve/Reject)
     * PUT /api/leave/requests/:id/status
     */
    public function updateRequestStatus($id)
    {
        $approverId = $this->request->user->sub;
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $request = $this->leaveRequestModel->find($id);
        if (!$request) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Pengajuan cuti tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if ($request['status'] !== 'pending') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Pengajuan cuti sudah diproses',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $updateData = [
            'status' => $data['status'],
            'approved_by' => $approverId,
            'approved_at' => date('Y-m-d H:i:s'),
            'approval_notes' => $data['notes'] ?? null
        ];

        if (!$this->leaveRequestModel->update($id, $updateData)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate status',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        // If approved, update employee leave balance
        if ($data['status'] === 'approved') {
            $employee = $this->employeeModel->where('user_id', $request['user_id'])->first();
            if ($employee) {
                $this->employeeModel->update($employee['id'], [
                    'leave_used' => $employee['leave_used'] + $request['total_days']
                ]);
            }
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Status pengajuan berhasil diupdate',
            'data' => $this->leaveRequestModel->find($id),
        ]);
    }

    /**
     * Cancel leave request
     * PUT /api/leave/requests/:id/cancel
     */
    public function cancelRequest($id)
    {
        $userId = $this->request->user->sub;

        $request = $this->leaveRequestModel->find($id);
        if (!$request) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Pengajuan cuti tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Only owner can cancel
        if ($request['user_id'] != $userId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses',
            ], ResponseInterface::HTTP_FORBIDDEN);
        }

        // Can only cancel pending or approved requests
        if (!in_array($request['status'], ['pending', 'approved'])) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Pengajuan tidak dapat dibatalkan',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        // If was approved, restore leave balance
        if ($request['status'] === 'approved') {
            $employee = $this->employeeModel->where('user_id', $userId)->first();
            if ($employee) {
                $this->employeeModel->update($employee['id'], [
                    'leave_used' => max(0, $employee['leave_used'] - $request['total_days'])
                ]);
            }
        }

        $this->leaveRequestModel->update($id, ['status' => 'cancelled']);

        return $this->respond([
            'status' => 'success',
            'message' => 'Pengajuan cuti berhasil dibatalkan',
        ]);
    }

    /**
     * Get leave balance
     * GET /api/leave/balance
     */
    public function getBalance()
    {
        $userId = $this->request->user->sub;
        $year = $this->request->getVar('year') ?? date('Y');

        $balance = $this->leaveRequestModel->getLeaveBalance($userId, $year);

        return $this->respond([
            'status' => 'success',
            'data' => $balance,
        ]);
    }

    /**
     * Get leave statistics
     * GET /api/leave/statistics
     */
    public function getStatistics()
    {
        $userId = $this->request->user->sub;
        $year = date('Y');

        $builder = $this->leaveRequestModel->builder();
        
        $stats = [
            'total_requests' => $builder->where('user_id', $userId)
                                        ->where('YEAR(start_date)', $year)
                                        ->countAllResults(false),
            'pending' => $builder->where('status', 'pending')->countAllResults(false),
            'approved' => $builder->where('status', 'approved')->countAllResults(false),
            'rejected' => $builder->where('status', 'rejected')->countAllResults(false),
        ];

        return $this->respond([
            'status' => 'success',
            'data' => $stats,
        ]);
    }

    /**
     * Save base64 file
     */
    private function saveBase64File($base64String, $folder)
    {
        $base64Data = explode(',', $base64String);
        $fileData = base64_decode($base64Data[1] ?? $base64String);

        $extension = 'pdf';
        if (strpos($base64String, 'image/jpeg') !== false) {
            $extension = 'jpg';
        } elseif (strpos($base64String, 'image/png') !== false) {
            $extension = 'png';
        }

        $filename = $folder . '_' . time() . '_' . uniqid() . '.' . $extension;
        $uploadPath = FCPATH . 'uploads/' . $folder . '/';
        
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $filePath = $uploadPath . $filename;
        file_put_contents($filePath, $fileData);

        return 'uploads/' . $folder . '/' . $filename;
    }
}
