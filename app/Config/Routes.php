<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('api/public/home-stats', 'Home::publicStats');
$routes->get('api/auth/session', 'Auth::sessionState');
$routes->post('api/auth/login', 'Auth::login');
$routes->post('api/auth/password-reset/request', 'Auth::requestPasswordReset');
$routes->post('api/auth/password-reset/verify', 'Auth::verifyPasswordResetCode');
$routes->post('api/auth/password-reset/complete', 'Auth::resetPassword');
$routes->post('api/auth/setup-password', 'Auth::completePasswordSetup');
$routes->post('api/auth/logout', 'Auth::logout');
$routes->get('api/products', 'Products::index');
$routes->post('api/products', 'Products::create');
$routes->post('api/products/(:num)', 'Products::update/$1');
$routes->put('api/products/(:num)', 'Products::update/$1');
$routes->post('api/admin/products/(:num)/archive', 'Products::archive/$1');
$routes->post('api/admin/products/(:num)/restore', 'Products::restore/$1');
$routes->post('api/admin/employees/(:num)/archive', 'EmployeeArchives::archive/$1');
$routes->post('api/admin/employees/(:num)/restore', 'EmployeeArchives::restore/$1');
$routes->post('api/admin/employees/(:num)/permanent-delete', 'EmployeeArchives::permanentDelete/$1');
$routes->post('api/admin/products/(:num)/permanent-delete', 'Products::permanentDelete/$1');
$routes->post('api/applicants', 'Applicants::create');
$routes->post('api/admin/applicants/(:num)/status', 'Applicants::updateStatus/$1');
$routes->post('api/admin/applicants/(:num)/archive', 'Applicants::archive/$1');
$routes->post('api/admin/applicants/(:num)/restore', 'Applicants::restore/$1');
$routes->post('api/admin/applicants/(:num)/permanent-delete', 'Applicants::permanentDelete/$1');
$routes->post('api/admin/employees/(:num)/attendance', 'Attendance::adminAction/$1');
$routes->post('api/staff/salary-advances', 'SalaryAdvances::create');
$routes->post('api/staff/salary-claims', 'SalaryAdvances::claimSalary');
$routes->post('api/admin/salary-requests/(:num)/status', 'SalaryAdvances::updateStatus/$1');
$routes->post('api/admin/salary-requests/(:num)/repay', 'SalaryAdvances::recordRepayment/$1');
$routes->post('api/admin/salary-repayments/(:num)/email', 'SalaryAdvances::emailRepaymentReceipt/$1');
$routes->get('admin/views/products', 'Products::adminView');
$routes->get('admin/views/applicants', 'Applicants::adminView');
$routes->get('admin/views/(:segment)', 'Home::adminView/$1');
$routes->get('staff/views/(:segment)', 'Home::staffView/$1');
