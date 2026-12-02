<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routing TIKETIN (PRD bagian 10).
 * - Semua route diberi nama → view memakai url_to().
 * - Aksi yang mengubah data hanya lewat POST (dilindungi CSRF global, kecuali webhook).
 * - Otorisasi di lapisan route: filter `auth` (wajib login) dan `role:...` (RBAC).
 *   Kepemilikan data (organizer hanya acaranya, officer hanya acara yang ditugaskan) dicek di controller.
 *
 * @var RouteCollection $routes
 */

// Publik
$routes->get('/', 'HomeController::index', ['as' => 'home']);
$routes->get('events', 'EventController::index', ['as' => 'events.index']);
$routes->get('events/(:segment)', 'EventController::show/$1', ['as' => 'events.show']);

// Autentikasi
$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('login', 'AuthController::login', ['as' => 'login']);
    $routes->post('auth/login', 'AuthController::attemptLogin', ['as' => 'login.attempt']);
    $routes->get('register', 'AuthController::register', ['as' => 'register']);
    $routes->post('auth/register', 'AuthController::attemptRegister', ['as' => 'register.attempt']);
    $routes->get('forgot-password', 'AuthController::forgot', ['as' => 'forgot']);
    $routes->post('forgot-password', 'AuthController::sendReset', ['as' => 'forgot.send']);
    $routes->get('reset-password/(:segment)', 'AuthController::reset/$1', ['as' => 'reset']);
    $routes->post('reset-password/(:segment)', 'AuthController::doReset/$1', ['as' => 'reset.do']);
});
$routes->post('logout', 'AuthController::logout', ['as' => 'logout']);

// Checkout (wajib login)
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('checkout/(:segment)', 'CheckoutController::index/$1', ['as' => 'checkout']);
    $routes->post('checkout/(:segment)', 'CheckoutController::store/$1', ['as' => 'checkout.store']);
});

// Customer (semua user login boleh melihat tiket/pesanan miliknya sendiri)
$routes->group('customer', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'CustomerController::dashboard', ['as' => 'customer.dashboard']);
    $routes->get('tickets', 'CustomerController::tickets', ['as' => 'customer.tickets']);
    $routes->get('tickets/(:segment)/pdf', 'CustomerController::ticketPdf/$1', ['as' => 'customer.ticket.pdf']);
    $routes->get('tickets/(:segment)', 'CustomerController::ticket/$1', ['as' => 'customer.ticket']);
    $routes->get('bookings', 'CustomerController::bookings', ['as' => 'customer.bookings']);
    $routes->get('bookings/(:segment)/receipt', 'CustomerController::receipt/$1', ['as' => 'customer.booking.receipt']);
    $routes->get('bookings/(:segment)', 'CustomerController::booking/$1', ['as' => 'customer.booking']);
    $routes->post('bookings/(:segment)/cancel', 'CustomerController::cancel/$1', ['as' => 'customer.booking.cancel']);
    $routes->post('payments/(:segment)/simulate', 'CustomerController::simulatePayment/$1', ['as' => 'customer.payment.simulate']);
    $routes->get('profile', 'CustomerController::profile', ['as' => 'customer.profile']);
    $routes->post('profile', 'CustomerController::updateProfile', ['as' => 'customer.profile.update']);
    $routes->post('profile/password', 'CustomerController::updatePassword', ['as' => 'customer.password.update']);
});

// Management portal
$routes->group('admin', ['filter' => 'role:admin,organizer,officer'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Admin\DashboardController::index', ['as' => 'admin.dashboard']);

    // Check-in QR: admin, organizer, officer
    $routes->get('checkin', 'Admin\CheckinController::index', ['as' => 'admin.checkin']);
    $routes->post('checkin/scan', 'Admin\CheckinController::scan', ['as' => 'admin.checkin.scan']);
});

$routes->group('admin', ['filter' => 'role:admin,organizer'], static function (RouteCollection $routes): void {
    $routes->get('events', 'Admin\EventController::index', ['as' => 'admin.events']);
    $routes->get('events/new', 'Admin\EventController::new', ['as' => 'admin.events.new']);
    $routes->post('events', 'Admin\EventController::create', ['as' => 'admin.events.create']);
    $routes->get('events/(:num)/edit', 'Admin\EventController::edit/$1', ['as' => 'admin.events.edit']);
    $routes->post('events/(:num)', 'Admin\EventController::update/$1', ['as' => 'admin.events.update']);
    $routes->post('events/(:num)/archive', 'Admin\EventController::archive/$1', ['as' => 'admin.events.archive']);
    $routes->post('events/(:num)/delete', 'Admin\EventController::delete/$1', ['as' => 'admin.events.delete']);

    $routes->get('events/(:num)/tickets', 'Admin\TicketController::index/$1', ['as' => 'admin.events.tickets']);
    $routes->post('events/(:num)/tickets', 'Admin\TicketController::save/$1', ['as' => 'admin.tickets.save']);
    $routes->post('tickets/(:num)/toggle', 'Admin\TicketController::toggle/$1', ['as' => 'admin.tickets.toggle']);
    $routes->post('tickets/(:num)/delete', 'Admin\TicketController::delete/$1', ['as' => 'admin.tickets.delete']);

    $routes->get('bookings', 'Admin\BookingController::index', ['as' => 'admin.bookings']);
    $routes->post('bookings/(:num)/cancel', 'Admin\BookingController::cancel/$1', ['as' => 'admin.bookings.cancel']);
    $routes->post('bookings/(:num)/refund', 'Admin\BookingController::refund/$1', ['as' => 'admin.bookings.refund']);

    $routes->get('payments', 'Admin\PaymentController::index', ['as' => 'admin.payments']);
    $routes->post('payments/(:num)/verify', 'Admin\PaymentController::verify/$1', ['as' => 'admin.payments.verify']);
    $routes->get('payments/(:num)/logs', 'Admin\PaymentController::logs/$1', ['as' => 'admin.payments.logs']);

    $routes->get('etickets', 'Admin\ETicketController::index', ['as' => 'admin.etickets']);
    $routes->get('etickets/(:num)/pdf', 'Admin\ETicketController::pdf/$1', ['as' => 'admin.etickets.pdf']);

    $routes->get('reports', 'Admin\ReportController::index', ['as' => 'admin.reports']);
    $routes->get('reports/(:segment)/(:segment)', 'Admin\ReportController::export/$1/$2', ['as' => 'admin.reports.export']);
});

$routes->group('admin', ['filter' => 'role:admin'], static function (RouteCollection $routes): void {
    $routes->get('categories', 'Admin\CategoryController::index', ['as' => 'admin.categories']);
    $routes->post('categories', 'Admin\CategoryController::save', ['as' => 'admin.categories.save']);
    $routes->post('categories/(:num)/delete', 'Admin\CategoryController::delete/$1', ['as' => 'admin.categories.delete']);

    $routes->get('users', 'Admin\UserController::index', ['as' => 'admin.users']);
    $routes->post('users', 'Admin\UserController::save', ['as' => 'admin.users.save']);
    $routes->post('users/(:num)/toggle', 'Admin\UserController::toggle/$1', ['as' => 'admin.users.toggle']);

    $routes->get('settings', 'Admin\SettingController::index', ['as' => 'admin.settings']);
    $routes->post('settings', 'Admin\SettingController::save', ['as' => 'admin.settings.save']);
});

// Webhook payment gateway — tanpa sesi & tanpa CSRF, diverifikasi lewat signature (PRD 11.5)
$routes->post('webhooks/payment', 'WebhookController::payment', ['as' => 'webhooks.payment']);
