<?php

namespace App\Controllers;

use App\Models\PositionModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class PositionController extends ResourceController
{
    protected $positionModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->positionModel = new PositionModel();
    }

    /**
     * Get all positions
     * GET /api/positions
     */
    public function index()
    {
        $positions = $this->positionModel->orderBy('created_at', 'DESC')->findAll();

        return $this->respond([
            'status' => 'success',
            'data' => $positions
        ]);
    }

    /**
     * Get position by ID
     * GET /api/positions/:id
     */
    public function show($id = null)
    {
        $position = $this->positionModel->find($id);

        if (!$position) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Jabatan tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        return $this->respond([
            'status' => 'success',
            'data' => $position
        ]);
    }

    /**
     * Create new position
     * POST /api/positions
     */
    public function create()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Check duplicate code
        if (isset($data['code'])) {
            $existingPos = $this->positionModel->where('code', $data['code'])->first();
            if ($existingPos) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Kode jabatan sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Validate
        if (!$this->positionModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->positionModel->errors()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $posId = $this->positionModel->insert($data);

        if (!$posId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menambahkan jabatan'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $position = $this->positionModel->find($posId);

        return $this->respond([
            'status' => 'success',
            'message' => 'Jabatan berhasil ditambahkan',
            'data' => $position
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update position
     * PUT /api/positions/:id
     */
    public function update($id = null)
    {
        $position = $this->positionModel->find($id);

        if (!$position) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Jabatan tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Check duplicate code
        if (isset($data['code']) && $data['code'] !== $position['code']) {
            $existingPos = $this->positionModel->where('code', $data['code'])->first();
            if ($existingPos) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Kode jabatan sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Validate
        if (!$this->positionModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->positionModel->errors()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        if (!$this->positionModel->update($id, $data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate jabatan'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $position = $this->positionModel->find($id);

        return $this->respond([
            'status' => 'success',
            'message' => 'Jabatan berhasil diupdate',
            'data' => $position
        ]);
    }

    /**
     * Delete position
     * DELETE /api/positions/:id
     */
    public function delete($id = null)
    {
        $position = $this->positionModel->find($id);

        if (!$position) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Jabatan tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if (!$this->positionModel->delete($id)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menghapus jabatan'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Jabatan berhasil dihapus'
        ]);
    }
}
