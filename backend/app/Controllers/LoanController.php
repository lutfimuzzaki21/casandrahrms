<?php

namespace App\Controllers;

use App\Models\LoanModel;
use App\Models\LoanPaymentModel;
use App\Models\EmployeeModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class LoanController extends ResourceController
{
    protected $loanModel;
    protected $loanPaymentModel;
    protected $employeeModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->loanModel = new LoanModel();
        $this->loanPaymentModel = new LoanPaymentModel();
        $this->employeeModel = new EmployeeModel();
    }

    /**
     * GET /api/loans
     * Get all loans with filters
     */
    public function index()
    {
        try {
            $filters = [
                'employee_id' => $this->request->getGet('employee_id'),
                'status' => $this->request->getGet('status'),
                'loan_type' => $this->request->getGet('loan_type'),
            ];

            // Remove null filters
            $filters = array_filter($filters, function($value) {
                return $value !== null;
            });

            $loans = $this->loanModel->getWithDetails($filters);

            return $this->respond([
                'status' => 'success',
                'data' => $loans
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to fetch loans: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/loans/:id
     * Get loan detail with payment history
     */
    public function show($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Loan ID required');
        }

        try {
            $loan = $this->loanModel->find($id);

            if (!$loan) {
                return $this->failNotFound('Loan not found');
            }

            // Get employee details
            $employee = $this->employeeModel->find($loan['employee_id']);
            if ($employee && isset($employee['user_id'])) {
                $userModel = new \App\Models\UserModel();
                $user = $userModel->find($employee['user_id']);
                $loan['employee_name'] = $user['full_name'] ?? 'Unknown';
                $loan['employee_nip'] = $user['nip'] ?? '-';
            }

            // Get payment history
            $loan['payments'] = $this->loanPaymentModel->getByLoanId($id);

            return $this->respond([
                'status' => 'success',
                'data' => $loan
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to fetch loan: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/loans
     * Create new loan request
     */
    public function create()
    {
        $data = $this->request->getJSON(true);

        // Validate
        if (!$this->loanModel->validate($data)) {
            return $this->failValidationErrors($this->loanModel->errors());
        }

        try {
            // Calculate installment
            $amount = $data['amount'];
            $months = $data['installment_months'];
            $installmentAmount = $amount / $months;

            $insertData = [
                'employee_id' => $data['employee_id'],
                'loan_type' => $data['loan_type'] ?? 'casbon',
                'amount' => $amount,
                'remaining_amount' => $amount,
                'installment_amount' => $installmentAmount,
                'installment_months' => $months,
                'paid_installments' => 0,
                'status' => 'pending',
                'request_date' => date('Y-m-d'),
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null
            ];

            $id = $this->loanModel->insert($insertData);

            return $this->respondCreated([
                'status' => 'success',
                'message' => 'Loan request created successfully',
                'data' => ['id' => $id]
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to create loan: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/loans/:id
     * Update loan
     */
    public function update($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Loan ID required');
        }

        $data = $this->request->getJSON(true);
        
        try {
            $loan = $this->loanModel->find($id);
            if (!$loan) {
                return $this->failNotFound('Loan not found');
            }

            // Recalculate installment if amount or months changed
            if (isset($data['amount']) || isset($data['installment_months'])) {
                $amount = $data['amount'] ?? $loan['amount'];
                $months = $data['installment_months'] ?? $loan['installment_months'];
                $data['installment_amount'] = $amount / $months;
            }

            $this->loanModel->update($id, $data);

            return $this->respond([
                'status' => 'success',
                'message' => 'Loan updated successfully'
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to update loan: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/loans/:id
     * Delete loan (soft delete)
     */
    public function delete($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Loan ID required');
        }

        try {
            $loan = $this->loanModel->find($id);
            if (!$loan) {
                return $this->failNotFound('Loan not found');
            }

            // Only allow delete if status is pending or rejected
            if (!in_array($loan['status'], ['pending', 'rejected'])) {
                return $this->fail('Cannot delete approved or active loan');
            }

            $this->loanModel->delete($id);

            return $this->respondDeleted([
                'status' => 'success',
                'message' => 'Loan deleted successfully'
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to delete loan: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/loans/:id/approve
     * Approve loan request
     */
    public function approve($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Loan ID required');
        }

        try {
            $loan = $this->loanModel->find($id);
            if (!$loan) {
                return $this->failNotFound('Loan not found');
            }

            if ($loan['status'] !== 'pending') {
                return $this->fail('Only pending loans can be approved');
            }

            $userId = auth()->user()->id ?? null;

            $this->loanModel->update($id, [
                'status' => 'active',
                'approved_date' => date('Y-m-d'),
                'approved_by' => $userId
            ]);

            return $this->respond([
                'status' => 'success',
                'message' => 'Loan approved successfully'
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to approve loan: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/loans/:id/reject
     * Reject loan request
     */
    public function reject($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Loan ID required');
        }

        try {
            $loan = $this->loanModel->find($id);
            if (!$loan) {
                return $this->failNotFound('Loan not found');
            }

            if ($loan['status'] !== 'pending') {
                return $this->fail('Only pending loans can be rejected');
            }

            $data = $this->request->getJSON(true);
            $userId = auth()->user()->id ?? null;

            $this->loanModel->update($id, [
                'status' => 'rejected',
                'approved_by' => $userId,
                'notes' => $data['notes'] ?? null
            ]);

            return $this->respond([
                'status' => 'success',
                'message' => 'Loan rejected successfully'
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to reject loan: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/loans/:id/payment
     * Record manual payment
     */
    public function recordPayment($id = null)
    {
        if (!$id) {
            return $this->failValidationErrors('Loan ID required');
        }

        try {
            $data = $this->request->getJSON(true);
            $amount = $data['amount'] ?? 0;

            if ($amount <= 0) {
                return $this->failValidationErrors('Invalid payment amount');
            }

            $success = $this->loanModel->recordPayment($id, $amount);

            if ($success) {
                return $this->respond([
                    'status' => 'success',
                    'message' => 'Payment recorded successfully'
                ]);
            } else {
                return $this->fail('Failed to record payment');
            }
        } catch (\Exception $e) {
            return $this->fail('Failed to record payment: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/loans/my
     * Get current user's loans (for employee)
     */
    public function myLoans()
    {
        try {
            $userId = auth()->user()->id ?? null;
            if (!$userId) {
                return $this->failUnauthorized('Unauthorized');
            }

            // Get employee_id from user_id
            $employee = $this->employeeModel->where('user_id', $userId)->first();
            if (!$employee) {
                return $this->respond([
                    'status' => 'success',
                    'data' => []
                ]);
            }

            $loans = $this->loanModel->getWithDetails(['employee_id' => $employee['id']]);

            return $this->respond([
                'status' => 'success',
                'data' => $loans
            ]);
        } catch (\Exception $e) {
            return $this->fail('Failed to fetch loans: ' . $e->getMessage());
        }
    }
}
