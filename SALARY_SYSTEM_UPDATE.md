# Salary System Update - Dual Salary Structure & PPh21

## Overview
This document describes the major update to the payroll system implementing:
1. **Dual Salary Structure**: Fixed salary + Daily salary with separate deduction logic
2. **Leave-Aware Absence Deduction**: Considers approved leave when calculating absence deductions
3. **Proper PPh21 Calculation**: Indonesian tax calculation with PTKP and progressive brackets
4. **Configurable Tax Settings**: Enable/disable PPh21 with proper settings management

## Database Changes

### 1. New Fields in `employees` Table
- `daily_salary` (DECIMAL 15,2, default 0.00) - Daily salary subject to absence deductions
- `salary_type` (ENUM: 'fixed', 'daily', 'mixed', default 'mixed') - Salary structure type
- `ptkp_status` (VARCHAR 10, default 'TK/0') - Tax status (PTKP)

### 2. New Settings in `app_settings` Table
- `pph21_enabled` - Enable/disable PPh21 tax calculation
- `ptkp_status_default` - Default PTKP status for new employees
- `ptkp_tk0` through `ptkp_k3` - PTKP values for different statuses
- `biaya_jabatan_rate` - Professional expense rate (5%)
- `biaya_jabatan_max` - Max professional expense per month (Rp 500,000)

## Salary Structure

### Fixed Salary (basic_salary)
- **NOT deducted** for absences
- Represents guaranteed monthly income
- Example: Rp 1,000,000 base salary

### Daily Salary (daily_salary)
- **Deducted** for absences (considering leave quota)
- Calculated per working day
- Example: Rp 4,000,000 daily salary

### Total Salary
- Total = basic_salary + daily_salary
- Example: Rp 1,000,000 (fixed) + Rp 4,000,000 (daily) = Rp 5,000,000

## Absence Deduction Logic

### Previous Logic (Incorrect)
```
Absence deduction = (basic_salary / working_days) × absent_days
```
**Problem**: Deducted all salary for absences, didn't consider leave quota

### New Logic (Correct)
```
1. Calculate approved leave days in the period
2. Calculate actual absence = absent_days - leave_days
3. Daily rate = daily_salary / working_days
4. Absence deduction = daily_rate × actual_absence
5. Fixed salary (basic_salary) is NOT deducted
```

### Example Calculation
- Working days: 20
- Attendance: 17 days
- Absent: 3 days
- Approved leave: 1 day
- Basic salary: Rp 1,000,000
- Daily salary: Rp 4,000,000

**Calculation:**
- Actual absence = 3 - 1 = 2 days (3 absent minus 1 covered by leave)
- Daily rate = Rp 4,000,000 / 20 = Rp 200,000
- Absence deduction = Rp 200,000 × 2 = Rp 400,000
- Final salary = Rp 1,000,000 + Rp 4,000,000 - Rp 400,000 = Rp 4,600,000

## PPh21 Tax Calculation

### Previous Logic (Incorrect)
```
if (yearly_gross > 60M) {
    tax = gross_salary × 5%
}
```
**Problem**: Oversimplified, didn't use PTKP, used flat rate

### New Logic (Correct)
```
1. Calculate yearly gross = (monthly_gross × 12)
2. Calculate biaya jabatan (5% of gross, max Rp 500K/month = Rp 6M/year)
3. Calculate net income = yearly_gross - biaya_jabatan
4. Get PTKP based on employee status (TK/0, K/0, K/1, etc.)
5. Calculate taxable income = net_income - PTKP
6. Apply progressive tax brackets:
   - Layer 1: 0 - 60M (5%)
   - Layer 2: 60M - 250M (15%)
   - Layer 3: 250M - 500M (25%)
   - Layer 4: 500M - 5B (30%)
   - Layer 5: > 5B (35%)
7. Return monthly tax = yearly_tax / 12
```

### PTKP Values (2024)
- **TK/0**: Rp 54,000,000 (Single, no dependents)
- **K/0**: Rp 58,500,000 (Married, no dependents)
- **K/1**: Rp 63,000,000 (Married, 1 dependent)
- **K/2**: Rp 67,500,000 (Married, 2 dependents)
- **K/3**: Rp 72,000,000 (Married, 3 dependents)

### Example Tax Calculation
**Employee**: K/1 status, Monthly gross Rp 10,000,000

1. Yearly gross = Rp 10M × 12 = Rp 120M
2. Biaya jabatan = min(Rp 10M × 5%, Rp 500K) × 12 = Rp 6M
3. Net income = Rp 120M - Rp 6M = Rp 114M
4. PTKP (K/1) = Rp 63M
5. Taxable income = Rp 114M - Rp 63M = Rp 51M
6. Tax calculation:
   - Layer 1: Rp 51M × 5% = Rp 2,550,000
   - (Only first layer applies as Rp 51M < Rp 60M)
7. Monthly tax = Rp 2,550,000 / 12 = Rp 212,500

## Code Changes

### Backend Files Modified

#### 1. Migration: `2026-02-07-095047_AddDailySalaryToEmployees.php`
- Added `daily_salary`, `salary_type` fields to employees table
- Inserted PPh21 settings into app_settings table

#### 2. Migration: `2026-02-07-095618_AddPtkpStatusToEmployees.php`
- Added `ptkp_status` field to employees table

#### 3. Model: `EmployeeModel.php`
- Updated `allowedFields` to include: `daily_salary`, `salary_type`, `ptkp_status`

#### 4. Controller: `PayrollController.php`

**Modified Methods:**

**a) `getAttendanceSummary($employeeId, $month, $year)`**
- Added leave days calculation from approved leave_requests
- Returns: `attendance_days`, `late_days`, `absent_days`, `leave_days`, `working_days`
- Absence formula: `working_days - attendance_days - leave_days`

**b) `generateEmployeePayroll($employeeId, $month, $year, $createdBy)`**
- Reads both `basic_salary` and `daily_salary` from employee
- Universal components calculated based on total salary (basic + daily)
- Absence deduction only applied to `daily_salary`
- Absence deduction formula: `(daily_salary / working_days) × absent_days`
- Fixed salary (basic_salary) not affected by absences
- Passes employee data to `calculateTax()` for proper tax calculation

**c) `calculateTax($grossSalary, $employee)` (replaced old calculateTax)**
- Checks if PPh21 is enabled via settings
- Retrieves employee PTKP status
- Calculates biaya jabatan (5% of gross, max Rp 500K/month)
- Applies proper Indonesian progressive tax brackets
- Returns monthly tax amount

### Frontend Files Modified

#### 1. View: `EmployeeListView.vue`

**Financial Tab Updates:**
- Split "Gaji Pokok" into two fields:
  - **Gaji Tetap (Fixed)**: `basic_salary` with hint "Gaji yang tidak terpotong absensi"
  - **Gaji Harian (Daily)**: `daily_salary` with hint "Gaji yang terpotong absensi"
- Added **Tipe Gaji** select: fixed, daily, mixed
- Added **Status PTKP** select: TK/0 through K/3

**Data Structure:**
- Updated `formData` reactive object to include:
  - `daily_salary: 0`
  - `salary_type: 'mixed'`
  - `ptkp_status: 'TK/0'`
- Added arrays:
  - `salaryTypes`: Options for salary structure
  - `ptkpStatuses`: Indonesian PTKP status options

#### 2. View: `EmployeeDetailView.vue`

**Employee Info Cards:**
- Split salary display into:
  - **Gaji Tetap (Fixed)**: Shows basic_salary in green
  - **Gaji Harian (Daily)**: Shows daily_salary in blue
  - **Status PTKP**: Shows employee's tax status

## Usage Guide

### For HR/Admin

#### Setting Up Employee Salary
1. Navigate to Employees → Add/Edit Employee
2. Go to "Financial" tab
3. Set salary structure:
   - **Fixed salary only**: Set basic_salary, leave daily_salary = 0, choose "Gaji Tetap Saja"
   - **Daily salary only**: Set daily_salary, leave basic_salary = 0, choose "Gaji Harian Saja"
   - **Mixed (recommended)**: Set both fields, choose "Gaji Tetap + Harian"
4. Select PTKP status based on marital status and dependents
5. Save employee

#### Generating Payroll
1. Navigate to Payroll → Generate Payroll
2. Select period (month/year)
3. System will:
   - Calculate attendance (present days)
   - Query approved leave days
   - Calculate actual absence (absent - leave)
   - Apply deduction only to daily_salary
   - Calculate PPh21 based on PTKP status
4. Review calculated payroll
5. Approve payroll

### For Developers

#### Disabling PPh21 Tax
```sql
UPDATE app_settings 
SET setting_value = '0' 
WHERE setting_key = 'pph21_enabled';
```

#### Updating PTKP Values
```sql
UPDATE app_settings 
SET setting_value = '60000000' 
WHERE setting_key = 'ptkp_tk0';
```

#### Changing Professional Expense Rate
```sql
UPDATE app_settings 
SET setting_value = '0.05',  -- 5%
WHERE setting_key = 'biaya_jabatan_rate';
```

## Testing Checklist

- [x] Database migrations run successfully
- [x] Employee model includes new fields
- [x] Frontend displays dual salary inputs
- [ ] Create employee with mixed salary structure
- [ ] Submit attendance with absences
- [ ] Submit leave request and approve
- [ ] Generate payroll and verify calculations:
  - [ ] Fixed salary not deducted
  - [ ] Daily salary deducted only for unexcused absences
  - [ ] Leave days properly subtracted from absent days
  - [ ] PPh21 calculated with correct brackets
  - [ ] PTKP properly applied
- [ ] Test with different PTKP statuses
- [ ] Test with PPh21 disabled
- [ ] Verify payroll detail view shows correct amounts

## API Changes

### Employee Endpoints (Unchanged)
- POST/PUT `/api/employees` - Now accepts `daily_salary`, `salary_type`, `ptkp_status`

### Response Changes
- Employee objects now include: `daily_salary`, `salary_type`, `ptkp_status`
- Payroll detail now shows absence days with leave consideration

## Migration Guide

### For Existing Data
All existing employees will have:
- `daily_salary = 0` (default)
- `salary_type = 'mixed'` (default)
- `ptkp_status = 'TK/0'` (default)

**Recommended Actions:**
1. Review all active employees
2. Update salary structure for each:
   - Move portion of basic_salary to daily_salary if appropriate
   - Set correct PTKP status based on employee marital status
3. Generate test payroll for validation

### For New Installations
- Set up app_settings for PPh21 (automatically done by migration)
- Configure company-specific PTKP values if different from defaults
- Train HR staff on dual salary structure concept

## Notes & Limitations

### Current Implementation
- Leave calculation uses approved leave_requests in the payroll period
- Absence deduction applies to entire daily_salary (no partial day calculation)
- PPh21 calculation is per-employee (no family/spouse combination)

### Future Enhancements
- Partial day deduction (e.g., half-day absence)
- Overtime calculation integration
- Tax treaty support for foreign employees
- Multiple PTKP configurations per company
- Historical tax rate tracking

## Support

For questions or issues:
1. Check this documentation first
2. Review API_DOCS.md for endpoint details
3. Check DEVELOPER_GUIDE.md for architecture overview
4. Contact development team

---
**Last Updated**: 2026-02-07  
**Version**: 2.0  
**Author**: Development Team
