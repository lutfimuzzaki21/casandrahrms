<?php

namespace App\Controllers;

use App\Models\CompanySettingsModel;
use App\Models\AppSettingsModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class SettingsController extends ResourceController
{
    protected $companyModel;
    protected $appSettingsModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->companyModel = new CompanySettingsModel();
        $this->appSettingsModel = new AppSettingsModel();
        helper('filesystem');
    }

    /**
     * Get company profile
     * GET /api/company/profile
     */
    public function getCompanyProfile()
    {
        $profile = $this->companyModel->getProfile();

        return $this->respond([
            'status' => 'success',
            'data' => $profile,
        ]);
    }

    /**
     * Update company profile
     * POST /api/company/profile
     */
    public function updateCompanyProfile()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Handle logo upload if base64
        if (isset($data['logo']) && strpos($data['logo'], 'data:image') === 0) {
            $logoPath = $this->saveBase64Image($data['logo'], 'company');
            $data['logo'] = $logoPath;
        }

        // Validate
        if (!$this->companyModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->companyModel->errors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $success = $this->companyModel->updateProfile($data);

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menyimpan profil perusahaan',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $profile = $this->companyModel->getProfile();

        return $this->respond([
            'status' => 'success',
            'message' => 'Profil perusahaan berhasil disimpan',
            'data' => $profile,
        ]);
    }

    /**
     * Get app settings
     * GET /api/settings/app
     */
    public function getAppSettings()
    {
        $settings = $this->appSettingsModel->getSettingsByGroup('app');

        return $this->respond([
            'status' => 'success',
            'data' => $settings,
        ]);
    }

    /**
     * Update app settings
     * POST /api/settings/app
     */
    public function updateAppSettings()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $success = $this->appSettingsModel->updateSettings($data, 'app');

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menyimpan pengaturan aplikasi',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $settings = $this->appSettingsModel->getSettingsByGroup('app');

        return $this->respond([
            'status' => 'success',
            'message' => 'Pengaturan aplikasi berhasil disimpan',
            'data' => $settings,
        ]);
    }

    /**
     * Get attendance settings
     * GET /api/settings/attendance
     */
    public function getAttendanceSettings()
    {
        $settings = $this->appSettingsModel->getSettingsByGroup('attendance');

        // Convert string booleans to actual booleans
        foreach (['require_photo', 'require_face_recognition', 'allow_offline'] as $key) {
            if (isset($settings[$key])) {
                $settings[$key] = (bool) $settings[$key];
            }
        }

        return $this->respond([
            'status' => 'success',
            'data' => $settings,
        ]);
    }

    /**
     * Update attendance settings
     * POST /api/settings/attendance
     */
    public function updateAttendanceSettings()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Convert booleans to strings for storage
        foreach (['require_photo', 'require_face_recognition', 'allow_offline'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = $data[$key] ? '1' : '0';
            }
        }

        $success = $this->appSettingsModel->updateSettings($data, 'attendance');

        if (!$success) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menyimpan pengaturan presensi',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Pengaturan presensi berhasil disimpan',
        ]);
    }

    /**
     * Update notification settings
     * POST /api/settings/notifications
     */
    public function updateNotificationSettings()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        if (!isset($data['notifications']) || !is_array($data['notifications'])) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Data notifikasi tidak valid',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        foreach ($data['notifications'] as $notif) {
            $this->appSettingsModel->setSetting(
                $notif['key'],
                $notif['enabled'] ? '1' : '0',
                'notifications'
            );
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Pengaturan notifikasi berhasil disimpan',
        ]);
    }

    /**
     * Save base64 image
     */
    private function saveBase64Image($base64String, $folder)
    {
        // Extract base64 data
        $base64Data = explode(',', $base64String);
        $imageData = base64_decode($base64Data[1] ?? $base64String);

        // Determine file extension
        $extension = 'png';
        if (strpos($base64String, 'image/jpeg') !== false) {
            $extension = 'jpg';
        } elseif (strpos($base64String, 'image/jpg') !== false) {
            $extension = 'jpg';
        }

        // Generate filename
        $filename = $folder . '_' . time() . '_' . uniqid() . '.' . $extension;
        
        // Create directory in public folder if not exists
        $uploadPath = FCPATH . 'uploads/' . $folder . '/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Save file
        $filePath = $uploadPath . $filename;
        file_put_contents($filePath, $imageData);

        // Return relative path
        return 'uploads/' . $folder . '/' . $filename;
    }
}
