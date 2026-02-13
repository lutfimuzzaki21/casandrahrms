<?php

namespace App\Controllers;

use App\Models\DepartmentModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class DepartmentController extends ResourceController
{
    protected $departmentModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->departmentModel = new DepartmentModel();
    }

    /**
     * Get all departments
     * GET /api/departments
     */
    public function index()
    {
        $departments = $this->departmentModel->orderBy('created_at', 'DESC')->findAll();

        return $this->respond([
            'status' => 'success',
            'data' => $departments
        ]);
    }

    /**
     * Get department by ID
     * GET /api/departments/:id
     */
    public function show($id = null)
    {
        $department = $this->departmentModel->find($id);

        if (!$department) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Departemen tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        return $this->respond([
            'status' => 'success',
            'data' => $department
        ]);
    }

    /**
     * Create new department
     * POST /api/departments
     */
    public function create()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Check duplicate code
        if (isset($data['code'])) {
            $existingDept = $this->departmentModel->where('code', $data['code'])->first();
            if ($existingDept) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Kode departemen sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Validate
        if (!$this->departmentModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->departmentModel->errors()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $deptId = $this->departmentModel->insert($data);

        if (!$deptId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menambahkan departemen'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $department = $this->departmentModel->find($deptId);

        return $this->respond([
            'status' => 'success',
            'message' => 'Departemen berhasil ditambahkan',
            'data' => $department
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update department
     * PUT /api/departments/:id
     */
    public function update($id = null)
    {
        $department = $this->departmentModel->find($id);

        if (!$department) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Departemen tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Check duplicate code
        if (isset($data['code']) && $data['code'] !== $department['code']) {
            $existingDept = $this->departmentModel->where('code', $data['code'])->first();
            if ($existingDept) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Kode departemen sudah digunakan'
                ], ResponseInterface::HTTP_BAD_REQUEST);
            }
        }

        // Validate
        if (!$this->departmentModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->departmentModel->errors()
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        if (!$this->departmentModel->update($id, $data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate departemen'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        $department = $this->departmentModel->find($id);

        return $this->respond([
            'status' => 'success',
            'message' => 'Departemen berhasil diupdate',
            'data' => $department
        ]);
    }

    /**
     * Delete department
     * DELETE /api/departments/:id
     */
    public function delete($id = null)
    {
        $department = $this->departmentModel->find($id);

        if (!$department) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Departemen tidak ditemukan'
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if (!$this->departmentModel->delete($id)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal menghapus departemen'
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Departemen berhasil dihapus'
        ]);
    }
}
