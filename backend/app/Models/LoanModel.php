<?php

namespace App\Models;

use CodeIgniter\Model;

class LoanModel extends Model
{
    protected $table = 'loans';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    
    protected $allowedFields = [
        'employee_id',
        'loan_type',
        'amount',
        'remaining_amount',
        'installment_amount',
        'installment_months',
        'paid_installments',
        'status',
        'request_date',
        'approved_date',
        'approved_by',
        'reason',
        'notes'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    protected $validationRules = [
        'employee_id' => 'required|integer',
        'amount' => 'required|decimal',
        'installment_months' => 'required|integer|greater_than[0]'
    ];

    /**
     * Get loans with employee details
     */
    public function getWithDetails($filters = [])
    {
        $builder = $this->builder();
        
        $builder->select('loans.*, employees.id as employee_id')
                ->join('employees', 'employees.id = loans.employee_id', 'left');

        if (isset($filters['employee_id'])) {
            $builder->where('loans.employee_id', $filters['employee_id']);
        }

        if (isset($filters['status'])) {
            $builder->where('loans.status', $filters['status']);
        }

        if (isset($filters['loan_type'])) {
            $builder->where('loans.loan_type', $filters['loan_type']);
        }

        $builder->orderBy('loans.request_date', 'DESC');

        $loans = $builder->get()->getResultArray();
        
        // Manually fetch related data
        if (!empty($loans)) {
            $employeeModel = new EmployeeModel();
            $userModel = new UserModel();
            
            foreach ($loans as &$loan) {
                if ($loan['employee_id']) {
                    $employee = $employeeModel->find($loan['employee_id']);
                    if ($employee && isset($employee['user_id'])) {
                        $user = $userModel->find($employee['user_id']);
                        $loan['employee_name'] = $user['full_name'] ?? 'Unknown';
                        $loan['employee_nip'] = $user['nip'] ?? '-';
                    }
                }
                
                if ($loan['approved_by']) {
                    $approver = $userModel->find($loan['approved_by']);
                    $loan['approver_name'] = $approver['full_name'] ?? 'Unknown';
                }
            }
        }

        return $loans;
    }

    /**
     * Get active loans for employee (for payroll deduction)
     */
    public function getActiveLoansForEmployee($employeeId)
    {
        return $this->where('employee_id', $employeeId)
                    ->where('status', 'active')
                    ->where('remaining_amount >', 0)
                    ->findAll();
    }

    /**
     * Record loan payment
     */
    public function recordPayment($loanId, $amount, $payrollId = null)
    {
        $loan = $this->find($loanId);
        if (!$loan) {
            return false;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Update loan
        $newRemaining = $loan['remaining_amount'] - $amount;
        $newPaidInstallments = $loan['paid_installments'] + 1;
        
        $updateData = [
            'remaining_amount' => max(0, $newRemaining),
            'paid_installments' => $newPaidInstallments
        ];

        if ($newRemaining <= 0) {
            $updateData['status'] = 'completed';
        }

        $this->update($loanId, $updateData);

        // Insert payment record
        $paymentModel = new LoanPaymentModel();
        $paymentModel->insert([
            'loan_id' => $loanId,
            'payroll_id' => $payrollId,
            'amount' => $amount,
            'payment_date' => date('Y-m-d'),
            'payment_method' => $payrollId ? 'payroll_deduction' : 'manual'
        ]);

        $db->transComplete();

        return $db->transStatus();
    }
}
