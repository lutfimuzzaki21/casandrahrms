<?php

namespace App\Models;

use CodeIgniter\Model;

class PayrollModel extends Model
{
    protected $table = 'payrolls';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'employee_id',
        'period_month',
        'period_year',
        'basic_salary',
        'total_allowances',
        'total_deductions',
        'gross_salary',
        'tax_amount',
        'net_salary',
        'attendance_days',
        'working_days',
        'leave_days',
        'late_days',
        'absent_days',
        'overtime_hours',
        'status',
        'payment_date',
        'notes',
        'created_by',
        'approved_by',
        'approved_at'
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'employee_id' => 'required|integer',
        'period_month' => 'required|integer|greater_than[0]|less_than[13]',
        'period_year' => 'required|integer',
        'status' => 'permit_empty|in_list[draft,approved,paid]'
    ];

    /**
     * Get payroll with employee details
     */
    public function getWithDetails($filters = [])
    {
        $builder = $this->builder();
        
        // Simplified query without complex joins to avoid structure issues
        $builder->select('payrolls.*')
                ->join('employees', 'employees.id = payrolls.employee_id', 'left');

        // Filter by employee
        if (isset($filters['employee_id'])) {
            $builder->where('payrolls.employee_id', $filters['employee_id']);
        }

        // Filter by period
        if (isset($filters['period_month'])) {
            $builder->where('payrolls.period_month', $filters['period_month']);
        }
        if (isset($filters['period_year'])) {
            $builder->where('payrolls.period_year', $filters['period_year']);
        }

        // Filter by status
        if (isset($filters['status'])) {
            $builder->where('payrolls.status', $filters['status']);
        }

        // Filter by department
        if (isset($filters['department_id'])) {
            $builder->where('employees.department_id', $filters['department_id']);
        }

        $builder->orderBy('payrolls.period_year', 'DESC')
                ->orderBy('payrolls.period_month', 'DESC')
                ->orderBy('payrolls.id', 'DESC');

        $payrolls = $builder->get()->getResultArray();
        
        // Manually fetch employee details to avoid JOIN issues
        if (!empty($payrolls)) {
            $employeeModel = new \App\Models\EmployeeModel();
            $userModel = new \App\Models\UserModel();
            
            foreach ($payrolls as &$payroll) {
                if ($payroll['employee_id']) {
                    $employee = $employeeModel->find($payroll['employee_id']);
                    if ($employee && isset($employee['user_id'])) {
                        $user = $userModel->find($employee['user_id']);
                        $payroll['employee_name'] = $user['full_name'] ?? 'Unknown';
                        $payroll['employee_nip'] = $user['nip'] ?? '-';
                        
                        // Calculate actual salary split based on employee setup
                        $basicSalarySetup = $employee['basic_salary'] ?? 0;
                        $dailySalarySetup = $employee['daily_salary'] ?? 0;
                        $salaryType = $employee['salary_type'] ?? 'mixed';
                        
                        // The stored basic_salary in payroll is combined, split it back
                        if ($salaryType === 'fixed') {
                            $payroll['basic_salary_actual'] = $payroll['basic_salary'];
                            $payroll['daily_salary_actual'] = 0;
                        } elseif ($salaryType === 'daily') {
                            $payroll['basic_salary_actual'] = 0;
                            $payroll['daily_salary_actual'] = $payroll['basic_salary'];
                        } else {
                            // Mixed: use the setup ratio
                            $payroll['basic_salary_actual'] = $basicSalarySetup;
                            $payroll['daily_salary_actual'] = $dailySalarySetup;
                        }
                        
                        $payroll['salary_type'] = $salaryType;
                        $payroll['ptkp_status'] = $employee['ptkp_status'] ?? 'TK/0';
                    } else {
                        $payroll['employee_name'] = 'Unknown';
                        $payroll['employee_nip'] = '-';
                        $payroll['basic_salary_actual'] = 0;
                        $payroll['daily_salary_actual'] = 0;
                        $payroll['salary_type'] = 'mixed';
                        $payroll['ptkp_status'] = 'TK/0';
                    }
                    $payroll['department_name'] = $employee['department_name'] ?? '-';
                    $payroll['position_name'] = $employee['position_name'] ?? '-';
                }
            }
        }

        return $payrolls;
    }

    /**
     * Get payroll by employee and period
     */
    public function getByEmployeePeriod($employeeId, $month, $year)
    {
        return $this->where('employee_id', $employeeId)
                    ->where('period_month', $month)
                    ->where('period_year', $year)
                    ->first();
    }

    /**
     * Check if payroll exists for period
     */
    public function existsForPeriod($employeeId, $month, $year)
    {
        $count = $this->where('employee_id', $employeeId)
                     ->where('period_month', $month)
                     ->where('period_year', $year)
                     ->countAllResults();
        
        return $count > 0;
    }

    /**
     * Get payroll summary for period
     */
    public function getPeriodSummary($month, $year)
    {
        $builder = $this->builder();
        
        $result = $builder->select('COUNT(id) as total_employees,
                                   SUM(gross_salary) as total_gross,
                                   SUM(total_deductions) as total_deductions,
                                   SUM(net_salary) as total_net,
                                   status')
                         ->where('period_month', $month)
                         ->where('period_year', $year)
                         ->groupBy('status')
                         ->get()
                         ->getResultArray();

        return $result;
    }
}
