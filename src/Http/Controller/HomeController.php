<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\Request;
use App\Http\Response;

/**
 * Friendly root endpoint for local development. This project is an API
 * backend, so the browser entrypoint explains the available local URLs.
 */
final class HomeController
{
    public function index(Request $request): Response
    {
        return Response::success([
            'project' => 'E-Commerce Backend',
            'type' => 'api-backend',
            'status_url' => '/health',
            'public_examples' => [
                '/api/categories',
                '/api/products',
            ],
            'admin_auth' => [
                'login_url' => '/api/admin/auth/login',
                'me_url' => '/api/admin/auth/me',
                'local_admin_email' => 'admin@example.com',
            ],
            'note' => 'This repository is a backend API. Open the listed URLs or use an API client for POST endpoints.',
        ], 'Local API is running.');
    }
}
