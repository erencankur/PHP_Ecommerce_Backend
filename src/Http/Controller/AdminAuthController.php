<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\Auth\AdminAuthService;
use App\Domain\Entity\Admin;
use App\Domain\Exception\AuthenticationException;
use App\Http\Request;
use App\Http\Response;
use App\Support\Validator;

final class AdminAuthController
{
    public function __construct(private readonly AdminAuthService $service)
    {
    }

    public function login(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $result = $this->service->login((string) $data['email'], (string) $data['password']);

        return Response::success($result, 'Admin login successful.');
    }

    public function me(Request $request): Response
    {
        $admin = $request->attribute('admin');
        if (!$admin instanceof Admin) {
            throw new AuthenticationException('Admin authentication is required.');
        }

        return Response::success(['admin' => $admin->toPublicArray()], 'Authenticated admin retrieved.');
    }
}
