<?php

namespace App\Controllers;

use App\Models\LocationModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class LocationController extends ResourceController
{
    protected $locationModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->locationModel = new LocationModel();
    }

    /**
     * Create new location
     * POST /api/attendance/locations
     */
    public function create()
    {
        $rules = [
            'name' => 'required|max_length[255]',
            'latitude' => 'required|decimal',
            'longitude' => 'required|decimal',
            'radius' => 'required|integer|greater_than[0]',
            'address' => 'permit_empty|max_length[255]',
            'status' => 'in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $data = [
            'name' => $this->request->getVar('name'),
            'latitude' => $this->request->getVar('latitude'),
            'longitude' => $this->request->getVar('longitude'),
            'radius' => $this->request->getVar('radius'),
            'address' => $this->request->getVar('address'),
            'status' => $this->request->getVar('status') ?? 'active',
            'work_start' => $this->request->getVar('work_start') ?? '08:00:00',
            'work_end' => $this->request->getVar('work_end') ?? '17:00:00',
        ];

        $locationId = $this->locationModel->insert($data);

        if (!$locationId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menyimpan lokasi',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $location = $this->locationModel->find($locationId);

        return $this->respond([
            'status' => 'success',
            'message' => 'Lokasi berhasil ditambahkan',
            'data' => $location,
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update location
     * PUT /api/attendance/locations/:id
     */
    public function update($id = null)
    {
        $location = $this->locationModel->find($id);

        if (!$location) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Lokasi tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $rules = [
            'name' => 'permit_empty|max_length[255]',
            'latitude' => 'permit_empty|decimal',
            'longitude' => 'permit_empty|decimal',
            'radius' => 'permit_empty|integer|greater_than[0]',
            'address' => 'permit_empty|max_length[255]',
            'status' => 'permit_empty|in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $data = [];
        $allowedFields = ['name', 'latitude', 'longitude', 'radius', 'address', 'status', 'work_start', 'work_end'];
        
        foreach ($allowedFields as $field) {
            $value = $this->request->getVar($field);
            if ($value !== null) {
                $data[$field] = $value;
            }
        }

        $updated = $this->locationModel->update($id, $data);

        if (!$updated) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate lokasi',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $location = $this->locationModel->find($id);

        return $this->respond([
            'status' => 'success',
            'message' => 'Lokasi berhasil diupdate',
            'data' => $location,
        ]);
    }

    /**
     * Delete location
     * DELETE /api/attendance/locations/:id
     */
    public function delete($id = null)
    {
        $location = $this->locationModel->find($id);

        if (!$location) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Lokasi tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $deleted = $this->locationModel->delete($id);

        if (!$deleted) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menghapus lokasi',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Lokasi berhasil dihapus',
        ]);
    }

    /**
     * Get single location
     * GET /api/attendance/locations/:id
     */
    public function show($id = null)
    {
        $location = $this->locationModel->find($id);

        if (!$location) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Lokasi tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        return $this->respond([
            'status' => 'success',
            'data' => $location,
        ]);
    }
}
