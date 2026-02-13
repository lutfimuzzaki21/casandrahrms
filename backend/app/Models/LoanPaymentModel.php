<?php

namespace App\Models;

use CodeIgniter\Model;

class LoanPaymentModel extends Model
{
    protected $table = 'loan_payments';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'loan_id',
        'payroll_id',
        'amount',
        'payment_date',
        'payment_method',
        'notes'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = false;
    protected $deletedField = null;

    /**
     * Get payments for a loan
     */
    public function getByLoanId($loanId)
    {
        return $this->where('loan_id', $loanId)
                    ->orderBy('payment_date', 'DESC')
                    ->findAll();
    }
}
