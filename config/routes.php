<?php

declare(strict_types=1);

use App\Http\Controller\AdminAuthController;
use App\Http\Controller\CatalogController;
use App\Http\Controller\HealthController;
use App\Http\Controller\HomeController;
use App\Http\Controller\ProductController;
use App\Http\Controller\SellerAuthController;
use App\Http\Controller\SellerProductController;
use App\Http\Controller\UserAuthController;
use App\Http\Middleware\AdminAuthMiddleware;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RateLimitMiddleware;
use App\Http\Router;

/**
 * Application route table. Sensitive endpoints are protected by the rate
 * limiter. Auth-protected resource routes (added in later phases) will attach
 * AuthMiddleware per route.
 */
return static function (Router $router): void {
    // Root entry for local browser usage
    $router->get('/', [HomeController::class, 'index']);

    // Health / readiness
    $router->get('/health', [HealthController::class, 'check']);

    // ── User authentication ──────────────────────────────────────────────
    $router->post('/api/user/register', [UserAuthController::class, 'register'], [RateLimitMiddleware::class]);
    $router->post('/api/user/login', [UserAuthController::class, 'login'], [RateLimitMiddleware::class]);
    $router->post('/api/user/verify-email', [UserAuthController::class, 'verifyEmail']);
    $router->post('/api/user/forgot-password', [UserAuthController::class, 'forgotPassword'], [RateLimitMiddleware::class]);
    $router->post('/api/user/reset-password', [UserAuthController::class, 'resetPassword'], [RateLimitMiddleware::class]);

    // ── Admin authentication ─────────────────────────────────────────────
    $router->post('/api/admin/auth/login', [AdminAuthController::class, 'login'], [RateLimitMiddleware::class]);
    $router->get(
        '/api/admin/auth/me',
        [AdminAuthController::class, 'me'],
        [AdminAuthMiddleware::class, PermissionMiddleware::class],
        'admin.dashboard.view',
    );

    // ── Seller authentication ────────────────────────────────────────────
    $router->post('/api/seller/register', [SellerAuthController::class, 'register'], [RateLimitMiddleware::class]);
    $router->post('/api/seller/login', [SellerAuthController::class, 'login'], [RateLimitMiddleware::class]);
    $router->post('/api/seller/verify-email', [SellerAuthController::class, 'verifyEmail']);
    $router->post('/api/seller/forgot-password', [SellerAuthController::class, 'forgotPassword'], [RateLimitMiddleware::class]);
    $router->post('/api/seller/reset-password', [SellerAuthController::class, 'resetPassword'], [RateLimitMiddleware::class]);

    // ── Catalog discovery ────────────────────────────────────────────────
    $router->get('/api/categories', [CatalogController::class, 'listCategories']);
    $router->get('/api/categories/{category_id}', [CatalogController::class, 'showCategory']);
    $router->get('/api/categories/{category_id}/attributes', [CatalogController::class, 'categoryAttributes']);

    // ── Public product browsing ──────────────────────────────────────────
    $router->get('/api/products', [ProductController::class, 'list']);
    $router->get('/api/products/{product_id}', [ProductController::class, 'show']);

    // ── Seller product operations ────────────────────────────────────────
    $router->get('/api/seller/products', [SellerProductController::class, 'list'], [AuthMiddleware::class]);
    $router->post('/api/seller/products', [SellerProductController::class, 'create'], [AuthMiddleware::class]);
    $router->get('/api/seller/products/{product_id}', [SellerProductController::class, 'show'], [AuthMiddleware::class]);
    $router->put('/api/seller/products/{product_id}', [SellerProductController::class, 'update'], [AuthMiddleware::class]);
    $router->delete('/api/seller/products/{product_id}', [SellerProductController::class, 'delete'], [AuthMiddleware::class]);
    $router->put('/api/seller/products/{product_id}/attributes', [SellerProductController::class, 'replaceAttributes'], [AuthMiddleware::class]);
    $router->post('/api/seller/products/{product_id}/images', [SellerProductController::class, 'addImages'], [AuthMiddleware::class]);
};
