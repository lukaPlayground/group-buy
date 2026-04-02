<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ===== Front =====
$routes->get('/',         'Front\GroupBuyController::index');
$routes->get('groupbuy',  'Front\GroupBuyController::index');
$routes->get('groupbuy/(:segment)',              'Front\GroupBuyController::detail/$1');
$routes->post('groupbuy/(:segment)/apply',       'Front\GroupBuyController::apply/$1',  ['filter' => 'auth']);
$routes->post('groupbuy/(:segment)/cancel',      'Front\GroupBuyController::cancel/$1', ['filter' => 'auth']);

$routes->get('login',        'Front\AuthController::loginForm');
$routes->post('login',       'Front\AuthController::login');
$routes->post('guest-login', 'Front\AuthController::guestLogin');
$routes->get('logout',       'Front\AuthController::logout');

// ===== Admin =====
$routes->group('admin', ['filter' => 'admin'], function ($routes) {
    $routes->get('groupbuy',                             'Admin\GroupBuyController::index');
    $routes->get('groupbuy/create',                      'Admin\GroupBuyController::create');
    $routes->post('groupbuy/create',                     'Admin\GroupBuyController::store');
    $routes->get('groupbuy/(:segment)',                  'Admin\GroupBuyController::detail/$1');
    $routes->post('groupbuy/(:segment)/progress',        'Admin\GroupBuyController::updateProgress/$1');
    $routes->post('groupbuy/(:segment)/payment',         'Admin\GroupBuyController::processPayment/$1');
    $routes->get('groupbuy/(:segment)/applies',          'Admin\GroupBuyController::applies/$1');
    $routes->get('settings',                             'Admin\GroupBuyController::settings');
    $routes->post('settings',                            'Admin\GroupBuyController::saveSettings');
});
