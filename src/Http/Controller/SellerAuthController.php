<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\Auth\SellerAuthService;
use App\Http\Request;
use App\Http\Response;
use App\Support\Validator;

/**
 * HTTP entry points for seller authentication.
 */
final class SellerAuthController
{
    public function __construct(private readonly SellerAuthService $service)
    {
    }

    public function register(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'store_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|max:255',
            'official_name' => 'string|max:255',
            'tax_number' => 'string|max:50',
            'support_line' => 'string|max:255',
            'description' => 'string',
        ]);
        foreach (['official_name', 'tax_number', 'support_line', 'description'] as $optional) {
            $data[$optional] = $request->input($optional);
        }

        $result = $this->service->register($data);

        return Response::success($result, 'Satıcı kaydı başarılı. Doğrulama kodu e-posta ile gönderildi.', 201);
    }

    public function login(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $result = $this->service->login((string) $data['email'], (string) $data['password']);

        return Response::success($result, 'Giriş başarılı.');
    }

    public function verifyEmail(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'code' => 'required|string',
        ]);

        $this->service->verifyEmail((string) $data['code']);

        return Response::success(null, 'E-posta başarıyla doğrulandı.');
    }

    public function forgotPassword(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'email' => 'required|email',
        ]);

        $this->service->requestPasswordReset((string) $data['email']);

        return Response::success(null, 'Eğer bu e-posta kayıtlıysa, sıfırlama talimatları gönderildi.');
    }

    public function resetPassword(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'token' => 'required|string',
            'password' => 'required|string|min:8|max:255|confirmed',
        ]);

        $this->service->resetPassword((string) $data['token'], (string) $data['password']);

        return Response::success(null, 'Şifreniz başarıyla güncellendi.');
    }
}
