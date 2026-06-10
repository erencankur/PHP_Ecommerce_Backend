<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\Auth\UserAuthService;
use App\Http\Request;
use App\Http\Response;
use App\Support\Validator;

/**
 * HTTP entry points for user authentication. Controllers stay thin: validate
 * input, delegate to the application service, shape the response.
 */
final class UserAuthController
{
    public function __construct(private readonly UserAuthService $service)
    {
    }

    public function register(Request $request): Response
    {
        $data = Validator::validate($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|max:255',
            'phone' => 'string|max:15',
            'gender' => 'in:male,female,other',
        ]);
        $data['phone'] = $request->input('phone');
        $data['gender'] = $request->input('gender');

        $result = $this->service->register($data);

        return Response::success($result, 'Kayıt başarılı. Doğrulama kodu e-posta ile gönderildi.', 201);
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
