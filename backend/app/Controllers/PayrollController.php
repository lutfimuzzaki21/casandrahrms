<?php

namespace App\Controllers;

use App\Models\PayrollModel;
use App\Models\PayrollDetailModel;
use App\Models\SalaryComponentModel;
use App\Models\EmployeeModel;
use App\Models\AttendanceModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;

class PayrollController extends ResourceController
{
    protected $payrollModel;
    protected $payrollDetailModel;
    protected $salaryComponentModel;
    protected $employeeModel;
    protected $attendanceModel;
    protected $format = 'json';

    public function __construct()
    {
        $this->payrollModel = new PayrollModel();
        $this->payrollDetailModel = new PayrollDetailModel();
        $this->salaryComponentModel = new SalaryComponentModel();
        $this->employeeModel = new EmployeeModel();
        $this->attendanceModel = new AttendanceModel();
    }

    /**
     * Get salary components
     * GET /api/payroll/components
     */
    public function getComponents()
    {
        try {
            $type = $this->request->getVar('type');
            
            if ($type) {
                $components = $this->salaryComponentModel->getByType($type);
            } else {
                $components = $this->salaryComponentModel->getActiveComponents();
            }

            return $this->respond([
                'status' => 'success',
                'data' => $components,
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengambil data komponen: ' . $e->getMessage(),
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Create salary component
     * POST /api/payroll/components
     */
    public function createComponent()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Convert boolean fields
        if (isset($data['is_taxable'])) {
            $data['is_taxable'] = $data['is_taxable'] ? 1 : 0;
        }
        if (isset($data['is_fixed'])) {
            $data['is_fixed'] = $data['is_fixed'] ? 1 : 0;
        }
        if (!isset($data['status'])) {
            $data['status'] = 'active';
        }

        if (!$this->salaryComponentModel->validate($data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $this->salaryComponentModel->errors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $id = $this->salaryComponentModel->insert($data);

        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal membuat komponen gaji',
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Komponen gaji berhasil ditambahkan',
            'data' => $this->salaryComponentModel->find($id),
        ], ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update salary component
     * PUT /api/payroll/components/:id
     */
    public function updateComponent($id = null)
    {
        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'ID komponen wajib diisi',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        if (!$this->salaryComponentModel->find($id)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Komponen tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        // Convert boolean fields
        if (isset($data['is_taxable'])) {
            $data['is_taxable'] = $data['is_taxable'] ? 1 : 0;
        }
        if (isset($data['is_fixed'])) {
            $data['is_fixed'] = $data['is_fixed'] ? 1 : 0;
        }

        if (!$this->salaryComponentModel->update($id, $data)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengupdate komponen',
                'errors' => $this->salaryComponentModel->errors(),
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Komponen berhasil diupdate',
            'data' => $this->salaryComponentModel->find($id),
        ]);
    }

    /**
     * Delete salary component
     * DELETE /api/payroll/components/:id
     */
    public function deleteComponent($id = null)
    {
        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'ID komponen wajib diisi',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        if (!$this->salaryComponentModel->find($id)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Komponen tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        $this->salaryComponentModel->delete($id);

        return $this->respond([
            'status' => 'success',
            'message' => 'Komponen berhasil dihapus',
        ]);
    }

    /**
     * Get payroll list
     * GET /api/payroll
     */
    public function index()
    {
        try {
            $filters = [
                'period_month' => $this->request->getVar('month'),
                'period_year' => $this->request->getVar('year'),
                'status' => $this->request->getVar('status'),
                'department_id' => $this->request->getVar('department_id'),
            ];

            // Remove null filters
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            $payrolls = $this->payrollModel->getWithDetails($filters);

            return $this->respond([
                'status' => 'success',
                'data' => $payrolls,
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengambil data payroll: ' . $e->getMessage(),
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get my payslips
     * GET /api/payroll/my-payslips
     */
    public function getMyPayslips()
    {
        try {
            if (!isset($this->request->user) || !isset($this->request->user->sub)) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'User tidak terautentikasi',
                ], ResponseInterface::HTTP_UNAUTHORIZED);
            }

            $userId = $this->request->user->sub;
            
            // Get employee by user_id
            $employee = $this->employeeModel->where('user_id', $userId)->first();
            if (!$employee) {
                // Return empty array instead of error for better UX
                return $this->respond([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'Belum ada data karyawan'
                ]);
            }

            $year = $this->request->getVar('year') ?? date('Y');
            
            $filters = [
                'employee_id' => $employee['id'],
                'period_year' => $year,
                'status' => 'paid' // Only show paid payslips
            ];

            $payslips = $this->payrollModel->getWithDetails($filters);

            return $this->respond([
                'status' => 'success',
                'data' => $payslips,
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengambil slip gaji: ' . $e->getMessage(),
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get payroll detail
     * GET /api/payroll/:id
     */
    public function show($id = null)
    {
        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'ID payroll wajib diisi',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $payroll = $this->payrollModel->find($id);
        
        if (!$payroll) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Payroll tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }
        
        // Enrich with employee details
        if ($payroll['employee_id']) {
            $employeeModel = new \App\Models\EmployeeModel();
            $userModel = new \App\Models\UserModel();
            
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
            }
        }
        
        // Get details
        $details = $this->payrollDetailModel->getByPayrollId($id);
        $payroll['details'] = $details;

        return $this->respond([
            'status' => 'success',
            'data' => $payroll,
        ]);
    }

    /**
     * Generate payroll for period
     * POST /api/payroll/generate
     */
    public function generate()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        $userId = $this->request->user->sub;

        $month = $data['month'] ?? date('n');
        $year = $data['year'] ?? date('Y');
        $employeeIds = $data['employee_ids'] ?? [];

        if (empty($employeeIds)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Pilih minimal satu karyawan',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $generated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($employeeIds as $employeeId) {
            try {
                // Check if already exists
                if ($this->payrollModel->existsForPeriod($employeeId, $month, $year)) {
                    $skipped++;
                    continue;
                }

                // Generate payroll
                $payrollId = $this->generateEmployeePayroll($employeeId, $month, $year, $userId);
                
                if ($payrollId) {
                    $generated++;
                } else {
                    $skipped++;
                }
            } catch (\Exception $e) {
                $errors[] = "Employee ID $employeeId: " . $e->getMessage();
            }
        }

        return $this->respond([
            'status' => 'success',
            'message' => "Berhasil generate $generated payroll, $skipped dilewati",
            'data' => [
                'generated' => $generated,
                'skipped' => $skipped,
                'errors' => $errors
            ],
        ]);
    }

    /**
     * Generate payroll for single employee
     */
    private function generateEmployeePayroll($employeeId, $month, $year, $createdBy)
    {
        // Get employee data
        $employee = $this->employeeModel->find($employeeId);
        if (!$employee) {
            throw new \Exception('Employee not found');
        }

        $basicSalary = $employee['basic_salary'] ?? 0;
        $dailySalary = $employee['daily_salary'] ?? 0;
        $salaryType = $employee['salary_type'] ?? 'mixed';

        // Get attendance summary (includes leave_days calculation)
        $attendance = $this->getAttendanceSummary($employeeId, $month, $year);

        // Get employee-specific salary components first (with details from salary_components table)
        $employeeSalaryModel = new \App\Models\EmployeeSalaryComponentModel();
        $employeeComponents = $employeeSalaryModel->getWithDetails($employeeId);

        $totalAllowances = 0;
        $totalDeductions = 0;
        $details = [];

        // If employee has specific components, use those
        // Otherwise, use universal components
        if (!empty($employeeComponents)) {
            // Use employee-specific components only
            foreach ($employeeComponents as $empComp) {
                $amount = $empComp['amount'];
                
                if ($empComp['type'] === 'allowance') {
                    $totalAllowances += $amount;
                    $details[] = [
                        'component_id' => $empComp['component_id'],
                        'component_name' => $empComp['name'],
                        'component_type' => 'allowance',
                        'amount' => $amount
                    ];
                } elseif ($empComp['type'] === 'deduction') {
                    $totalDeductions += $amount;
                    $details[] = [
                        'component_id' => $empComp['component_id'],
                        'component_name' => $empComp['name'],
                        'component_type' => 'deduction',
                        'amount' => $amount
                    ];
                }
            }
        } else {
            // Use universal salary components if no employee-specific components
            $allowances = $this->salaryComponentModel->getByType('allowance');
            $deductions = $this->salaryComponentModel->getByType('deduction');

            // Calculate universal allowances based on total salary
            $totalBaseSalary = $basicSalary + $dailySalary;
            foreach ($allowances as $component) {
                $amount = $this->calculateComponentAmount($component, $totalBaseSalary);
                if ($amount > 0) {
                    $totalAllowances += $amount;
                    $details[] = [
                        'component_id' => $component['id'],
                        'component_name' => $component['name'],
                        'component_type' => 'allowance',
                        'amount' => $amount
                    ];
                }
            }

            // Calculate universal deductions
            foreach ($deductions as $component) {
                $amount = $this->calculateComponentAmount($component, $totalBaseSalary);
                if ($amount > 0) {
                    $totalDeductions += $amount;
                    $details[] = [
                        'component_id' => $component['id'],
                        'component_name' => $component['name'],
                        'component_type' => 'deduction',
                        'amount' => $amount
                    ];
                }
            }
        }

        // Apply attendance-based deduction ONLY to daily_salary
        // Basic salary is fixed and not affected by absence
        if ($attendance['absent_days'] > 0 && $dailySalary > 0) {
            // Calculate absence deduction only from daily salary component
            $dailyRate = $dailySalary / $attendance['working_days'];
            $absenceDeduction = $dailyRate * $attendance['absent_days'];
            
            $totalDeductions += $absenceDeduction;
            $details[] = [
                'component_id' => 0,
                'component_name' => 'Potongan Ketidakhadiran (' . $attendance['absent_days'] . ' hari)',
                'component_type' => 'deduction',
                'amount' => $absenceDeduction
            ];
        }

        // Apply loan/casbon deductions
        $loanModel = new \App\Models\LoanModel();
        $activeLoans = $loanModel->getActiveLoansForEmployee($employeeId);
        foreach ($activeLoans as $loan) {
            $installmentAmount = $loan['installment_amount'];
            $totalDeductions += $installmentAmount;
            $details[] = [
                'component_id' => 0,
                'component_name' => ucfirst($loan['loan_type']) . ' (Cicilan)',
                'component_type' => 'deduction',
                'amount' => $installmentAmount
            ];
        }

        // Calculate tax with new PPh21 calculation
        $grossSalary = $basicSalary + $dailySalary + $totalAllowances;
        $taxAmount = $this->calculateTax($grossSalary, $employee);
        $totalDeductions += $taxAmount;
        
        if ($taxAmount > 0) {
            $details[] = [
                'component_id' => 0,
                'component_name' => 'Pajak PPh21',
                'component_type' => 'deduction',
                'amount' => $taxAmount
            ];
        }

        $netSalary = $grossSalary - $totalDeductions;

        // Insert payroll
        $payrollData = [
            'employee_id' => $employeeId,
            'period_month' => $month,
            'period_year' => $year,
            'basic_salary' => $basicSalary + $dailySalary, // Store combined for backward compatibility
            'total_allowances' => $totalAllowances,
            'total_deductions' => $totalDeductions,
            'gross_salary' => $grossSalary,
            'tax_amount' => $taxAmount,
            'net_salary' => $netSalary,
            'attendance_days' => $attendance['attendance_days'],
            'working_days' => $attendance['working_days'],
            'leave_days' => $attendance['leave_days'],
            'late_days' => $attendance['late_days'],
            'absent_days' => $attendance['absent_days'],
            'overtime_hours' => 0,
            'status' => 'draft',
            'created_by' => $createdBy
        ];

        $payrollId = $this->payrollModel->insert($payrollData);

        if ($payrollId) {
            // Insert details
            foreach ($details as &$detail) {
                $detail['payroll_id'] = $payrollId;
            }
            $this->payrollDetailModel->insertDetailsBatch($details);

            // Record loan payments
            foreach ($activeLoans as $loan) {
                $loanModel->recordPayment($loan['id'], $loan['installment_amount'], $payrollId);
            }
        }

        return $payrollId;
    }

    /**
     * Get attendance summary for employee
     */
    private function getAttendanceSummary($employeeId, $month, $year)
    {
        $employee = $this->employeeModel->find($employeeId);
        $userId = $employee['user_id'];

        $startDate = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
        $endDate = date("Y-m-t", strtotime($startDate));

        $builder = $this->attendanceModel->builder();
        
        $result = $builder->select('COUNT(DISTINCT DATE(check_in)) as attendance_days,
                                    SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as late_days')
                         ->where('user_id', $userId)
                         ->where('DATE(check_in) >=', $startDate)
                         ->where('DATE(check_in) <=', $endDate)
                         ->get()
                         ->getRowArray();

        // Calculate approved leave days in this period
        $leaveModel = new \App\Models\LeaveRequestModel();
        $leaveBuilder = $leaveModel->builder();
        $leaveResult = $leaveBuilder->select('COALESCE(SUM(total_days), 0) as leave_days')
                                    ->where('user_id', $userId)
                                    ->where('status', 'approved')
                                    ->where("((start_date >= '$startDate' AND start_date <= '$endDate') OR (end_date >= '$startDate' AND end_date <= '$endDate') OR (start_date <= '$startDate' AND end_date >= '$endDate'))")
                                    ->get()
                                    ->getRowArray();

        $workingDays = $this->countWorkingDays($startDate, $endDate);
        $attendanceDays = $result['attendance_days'] ?? 0;
        $leaveDays = $leaveResult['leave_days'] ?? 0;
        $absentDays = max(0, $workingDays - $attendanceDays - $leaveDays);

        return [
            'attendance_days' => $attendanceDays,
            'late_days' => $result['late_days'] ?? 0,
            'absent_days' => $absentDays,
            'leave_days' => $leaveDays,
            'working_days' => $workingDays
        ];
    }

    /**
     * Count working days (exclude weekends)
     */
    private function countWorkingDays($startDate, $endDate)
    {
        $start = strtotime($startDate);
        $end = strtotime($endDate);
        $days = 0;

        while ($start <= $end) {
            $dayOfWeek = date('N', $start);
            if ($dayOfWeek < 6) { // Monday = 1, Sunday = 7
                $days++;
            }
            $start = strtotime('+1 day', $start);
        }

        return $days;
    }

    /**
     * Calculate component amount
     */
    private function calculateComponentAmount($component, $basicSalary)
    {
        if ($component['calculation_type'] === 'fixed') {
            return $component['default_amount'];
        } elseif ($component['calculation_type'] === 'percentage') {
            return ($basicSalary * $component['default_amount']) / 100;
        }
        
        return 0;
    }

    /**
     * Calculate tax (simplified PPh21)
     */
    private function calculateTax($grossSalary, $employee)
    {
        // Check if PPh21 is enabled
        $settingsModel = new \App\Models\AppSettingsModel();
        $pph21Enabled = $settingsModel->getSetting('pph21_enabled', '1');
        
        if ($pph21Enabled !== '1') {
            return 0;
        }

        // Get employee PTKP status (default from employee or system default)
        $ptkpStatus = $employee['ptkp_status'] ?? $settingsModel->getSetting('ptkp_status_default', 'TK/0');
        
        // Get PTKP value based on status
        $ptkpKey = 'ptkp_' . strtolower(str_replace('/', '', $ptkpStatus));
        $ptkp = (float) $settingsModel->getSetting($ptkpKey, 54000000);

        // Calculate biaya jabatan (5% of gross, max 500K/month = 6M/year)
        $biayaJabatanRate = (float) $settingsModel->getSetting('biaya_jabatan_rate', 0.05);
        $biayaJabatanMax = (float) $settingsModel->getSetting('biaya_jabatan_max', 500000);
        
        $monthlyBiayaJabatan = min($grossSalary * $biayaJabatanRate, $biayaJabatanMax);
        $yearlyBiayaJabatan = $monthlyBiayaJabatan * 12;

        // Calculate yearly taxable income
        $yearlyGross = $grossSalary * 12;
        $yearlyNetIncome = $yearlyGross - $yearlyBiayaJabatan;
        $taxableIncome = max(0, $yearlyNetIncome - $ptkp);

        if ($taxableIncome <= 0) {
            return 0;
        }

        // Apply progressive tax brackets (Indonesian PPh21 2024)
        $tax = 0;
        
        // Layer 1: 0 - 60 juta (5%)
        if ($taxableIncome > 0) {
            $layer1 = min($taxableIncome, 60000000);
            $tax += $layer1 * 0.05;
        }
        
        // Layer 2: 60 juta - 250 juta (15%)
        if ($taxableIncome > 60000000) {
            $layer2 = min($taxableIncome - 60000000, 190000000);
            $tax += $layer2 * 0.15;
        }
        
        // Layer 3: 250 juta - 500 juta (25%)
        if ($taxableIncome > 250000000) {
            $layer3 = min($taxableIncome - 250000000, 250000000);
            $tax += $layer3 * 0.25;
        }
        
        // Layer 4: 500 juta - 5 milyar (30%)
        if ($taxableIncome > 500000000) {
            $layer4 = min($taxableIncome - 500000000, 4500000000);
            $tax += $layer4 * 0.30;
        }
        
        // Layer 5: > 5 milyar (35%)
        if ($taxableIncome > 5000000000) {
            $layer5 = $taxableIncome - 5000000000;
            $tax += $layer5 * 0.35;
        }

        // Return monthly tax
        return $tax / 12;
    }

    /**
     * Approve payroll
     * PUT /api/payroll/:id/approve
     */
    public function approve($id = null)
    {
        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'ID payroll wajib diisi',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $userId = $this->request->user->sub;
        
        $payroll = $this->payrollModel->find($id);
        if (!$payroll) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Payroll tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if ($payroll['status'] !== 'draft') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Payroll sudah diproses',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $this->payrollModel->update($id, [
            'status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => date('Y-m-d H:i:s')
        ]);

        return $this->respond([
            'status' => 'success',
            'message' => 'Payroll berhasil disetujui',
        ]);
    }

    /**
     * Mark payroll as paid
     * PUT /api/payroll/:id/pay
     */
    public function markAsPaid($id = null)
    {
        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'ID payroll wajib diisi',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        
        $payroll = $this->payrollModel->find($id);
        if (!$payroll) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Payroll tidak ditemukan',
            ], ResponseInterface::HTTP_NOT_FOUND);
        }

        if ($payroll['status'] !== 'approved') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Payroll harus disetujui terlebih dahulu',
            ], ResponseInterface::HTTP_BAD_REQUEST);
        }

        $this->payrollModel->update($id, [
            'status' => 'paid',
            'payment_date' => $data['payment_date'] ?? date('Y-m-d')
        ]);

        return $this->respond([
            'status' => 'success',
            'message' => 'Payroll berhasil ditandai sebagai dibayar',
        ]);
    }

    /**
     * Get period summary
     * GET /api/payroll/summary
     */
    public function getSummary()
    {
        try {
            $month = $this->request->getVar('month') ?? date('n');
            $year = $this->request->getVar('year') ?? date('Y');

            $summary = $this->payrollModel->getPeriodSummary($month, $year);

            $total = [
                'total_employees' => 0,
                'total_gross' => 0,
                'total_deductions' => 0,
                'total_net' => 0,
                'by_status' => []
            ];

            foreach ($summary as $item) {
                $total['total_employees'] += $item['total_employees'];
            $total['total_gross'] += $item['total_gross'];
            $total['total_deductions'] += $item['total_deductions'];
            $total['total_net'] += $item['total_net'];
            $total['by_status'][$item['status']] = $item;
        }

        return $this->respond([
            'status' => 'success',
            'data' => $total,
        ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal mengambil summary: ' . $e->getMessage(),
            ], ResponseInterface::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
