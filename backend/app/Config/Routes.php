<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

/*
 * --------------------------------------------------------------------
 * API Routes
 * --------------------------------------------------------------------
 */
$routes->group('api', function ($routes) {
    
    // Handle OPTIONS preflight untuk CORS
    $routes->options('(:any)', function() {
        $response = service('response');
        $response->setHeader('Access-Control-Allow-Origin', '*');
        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
        $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin');
        $response->setStatusCode(200);
        return $response;
    });
    
    // Authentication Routes (Public)
    $routes->group('auth', function ($routes) {
        $routes->post('login', 'AuthController::login');
        $routes->post('register', 'AuthController::register');
        
        // Protected auth routes (require authentication)
        $routes->group('', ['filter' => 'auth'], function ($routes) {
            $routes->get('me', 'AuthController::me');
            $routes->post('logout', 'AuthController::logout');
            $routes->post('refresh', 'AuthController::refresh');
            $routes->post('change-password', 'AuthController::changePassword');
            $routes->post('update-face-data', 'AuthController::updateFaceData');
            $routes->post('verify-face', 'AuthController::verifyFaceData');
        });
    });
    
    // Protected API Routes (require authentication)
    $routes->group('', ['filter' => 'auth'], function ($routes) {
        
        // Attendance Routes
        $routes->group('attendance', function ($routes) {
            // Public attendance routes (all authenticated users)
            $routes->post('checkin', 'AttendanceController::checkin');
            $routes->post('checkout', 'AttendanceController::checkout');
            $routes->get('today', 'AttendanceController::today');
            $routes->get('history', 'AttendanceController::history');
            $routes->get('monthly-summary', 'AttendanceController::monthlySummary');
            $routes->get('stats', 'AttendanceController::stats');
            $routes->get('records', 'AttendanceController::records');
            $routes->get('locations', 'AttendanceController::locations');
            $routes->post('nearest-location', 'AttendanceController::nearestLocation');
            
            // Admin only routes
            $routes->group('', ['filter' => 'role:owner,admin'], function ($routes) {
                $routes->get('/', 'AttendanceController::index');
                $routes->post('locations', 'LocationController::create');
                $routes->put('locations/(:num)', 'LocationController::update/$1');
                $routes->delete('locations/(:num)', 'LocationController::delete/$1');
                $routes->get('locations/(:num)', 'LocationController::show/$1');
            });
        });
        
        // Employee Routes
        $routes->group('employees', function ($routes) {
            $routes->get('/', 'EmployeeController::index');
            $routes->get('statistics', 'EmployeeController::statistics');
            $routes->get('generate-id', 'EmployeeController::generateId');
            $routes->get('user/(:num)', 'EmployeeController::getByUserId/$1');
            $routes->get('(:num)', 'EmployeeController::show/$1');
            $routes->post('/', 'EmployeeController::create', ['filter' => 'role:owner,admin,manager']);
            $routes->put('(:num)', 'EmployeeController::update/$1', ['filter' => 'role:owner,admin,manager']);
            $routes->delete('(:num)', 'EmployeeController::delete/$1', ['filter' => 'role:owner,admin']);
            
            // Employee salary components
            $routes->get('(:num)/salary-components', 'EmployeeSalaryComponentController::index/$1');
            $routes->get('(:num)/available-components', 'EmployeeSalaryComponentController::availableComponents/$1');
            $routes->post('(:num)/salary-components', 'EmployeeSalaryComponentController::create/$1', ['filter' => 'role:owner,admin,manager']);
            $routes->put('(:num)/salary-components/(:num)', 'EmployeeSalaryComponentController::update/$1/$2', ['filter' => 'role:owner,admin,manager']);
            $routes->delete('(:num)/salary-components/(:num)', 'EmployeeSalaryComponentController::delete/$1/$2', ['filter' => 'role:owner,admin,manager']);
        });

        // Department Routes
        $routes->group('departments', function ($routes) {
            $routes->get('/', 'DepartmentController::index');
            $routes->get('(:num)', 'DepartmentController::show/$1');
            $routes->post('/', 'DepartmentController::create', ['filter' => 'role:owner,admin']);
            $routes->put('(:num)', 'DepartmentController::update/$1', ['filter' => 'role:owner,admin']);
            $routes->delete('(:num)', 'DepartmentController::delete/$1', ['filter' => 'role:owner,admin']);
        });

        // Position Routes
        $routes->group('positions', function ($routes) {
            $routes->get('/', 'PositionController::index');
            $routes->get('(:num)', 'PositionController::show/$1');
            $routes->post('/', 'PositionController::create', ['filter' => 'role:owner,admin']);
            $routes->put('(:num)', 'PositionController::update/$1', ['filter' => 'role:owner,admin']);
            $routes->delete('(:num)', 'PositionController::delete/$1', ['filter' => 'role:owner,admin']);
        });

        // User Routes (for admin to manage users)
        $routes->group('users', function ($routes) {
            $routes->get('/', 'UserController::index', ['filter' => 'role:owner,admin']);
            $routes->get('generate-nip', 'UserController::generateNip', ['filter' => 'role:owner,admin']);
            $routes->get('(:num)', 'UserController::show/$1');
            $routes->post('/', 'UserController::create', ['filter' => 'role:owner,admin']);
            $routes->put('(:num)', 'UserController::update/$1', ['filter' => 'role:owner,admin']);
            $routes->delete('(:num)', 'UserController::delete/$1', ['filter' => 'role:owner,admin']);
        });
        
        // Leave Management Routes
        $routes->group('leave', function ($routes) {
            // Leave Types (Public for all authenticated users)
            $routes->get('types', 'LeaveController::getTypes');
            $routes->get('types/active', 'LeaveController::getActiveTypes');
            
            // Leave Requests (Employee)
            $routes->get('requests', 'LeaveController::getRequests');
            $routes->post('requests', 'LeaveController::createRequest');
            $routes->put('requests/(:num)/cancel', 'LeaveController::cancelRequest/$1');
            
            // Leave Balance
            $routes->get('balance', 'LeaveController::getBalance');
            $routes->get('statistics', 'LeaveController::getStatistics');
            
            // Leave Approval (Manager/Admin)
            $routes->group('', ['filter' => 'role:owner,admin,manager'], function ($routes) {
                $routes->get('pending', 'LeaveController::getPendingRequests');
                $routes->get('requests/all', 'LeaveController::getAllRequests');
                $routes->put('requests/(:num)/status', 'LeaveController::updateRequestStatus/$1');
            });
            
            // Leave Types Management (Admin only)
            $routes->group('', ['filter' => 'role:owner,admin'], function ($routes) {
                $routes->post('types', 'LeaveController::createType');
                $routes->put('types/(:num)', 'LeaveController::updateType/$1');
                $routes->delete('types/(:num)', 'LeaveController::deleteType/$1');
            });
        });
        
        // Payroll Routes
        $routes->group('payroll', function ($routes) {
            // Salary Components (Admin)
            $routes->group('components', ['filter' => 'role:owner,admin'], function ($routes) {
                $routes->get('/', 'PayrollController::getComponents');
                $routes->post('/', 'PayrollController::createComponent');
                $routes->put('(:num)', 'PayrollController::updateComponent/$1');
                $routes->delete('(:num)', 'PayrollController::deleteComponent/$1');
            });
            
            // Payroll Management (Admin/Manager)
            $routes->group('', ['filter' => 'role:owner,admin,manager'], function ($routes) {
                $routes->get('/', 'PayrollController::index');
                $routes->post('generate', 'PayrollController::generate');
                $routes->get('summary', 'PayrollController::getSummary');
                $routes->get('(:num)', 'PayrollController::show/$1');
                $routes->put('(:num)/approve', 'PayrollController::approve/$1');
                $routes->put('(:num)/pay', 'PayrollController::markAsPaid/$1');
            });
            
            // Employee Payslips
            $routes->get('my-payslips', 'PayrollController::getMyPayslips');
        });

        // Loan/Casbon Routes
        $routes->group('loans', function ($routes) {
            // Employee routes
            $routes->get('my', 'LoanController::myLoans');
            $routes->post('/', 'LoanController::create');
            
            // Admin/Manager routes
            $routes->get('/', 'LoanController::index', ['filter' => 'role:owner,admin,manager']);
            $routes->get('(:num)', 'LoanController::show/$1');
            $routes->put('(:num)', 'LoanController::update/$1', ['filter' => 'role:owner,admin,manager']);
            $routes->delete('(:num)', 'LoanController::delete/$1', ['filter' => 'role:owner,admin']);
            $routes->put('(:num)/approve', 'LoanController::approve/$1', ['filter' => 'role:owner,admin,manager']);
            $routes->put('(:num)/reject', 'LoanController::reject/$1', ['filter' => 'role:owner,admin,manager']);
            $routes->post('(:num)/payment', 'LoanController::recordPayment/$1', ['filter' => 'role:owner,admin']);
        });
        
        // Reports Routes (akan dibuat next)
        $routes->group('reports', function ($routes) {
            // Routes akan ditambahkan nanti
        });
    });
    
    // Public Company Profile (no auth required)
    $routes->get('company/profile', 'SettingsController::getCompanyProfile');
    
    // Protected routes with auth
    $routes->group('', ['filter' => 'auth'], function ($routes) {
        // Company Settings Routes (Protected)
        $routes->group('company', function ($routes) {
            $routes->post('profile', 'SettingsController::updateCompanyProfile', ['filter' => 'role:owner,admin']);
        });
        
        // Application Settings Routes
        $routes->group('settings', function ($routes) {
            $routes->get('app', 'SettingsController::getAppSettings');
            $routes->post('app', 'SettingsController::updateAppSettings', ['filter' => 'role:owner,admin']);
            $routes->get('attendance', 'SettingsController::getAttendanceSettings');
            $routes->post('attendance', 'SettingsController::updateAttendanceSettings', ['filter' => 'role:owner,admin']);
            $routes->post('notifications', 'SettingsController::updateNotificationSettings');
        });
        
        // Permission Routes
        $routes->group('permissions', function ($routes) {
            $routes->get('/', 'PermissionController::index');
            $routes->get('roles', 'PermissionController::getRoles');
            $routes->get('me', 'PermissionController::getMyPermissions');
            $routes->get('check/(:segment)', 'PermissionController::checkPermission/$1');
            $routes->get('role/(:segment)', 'PermissionController::getByRole/$1');
            $routes->post('role/(:segment)', 'PermissionController::updateRolePermissions/$1', ['filter' => 'permission:manage_permissions']);
        });
    });
});
