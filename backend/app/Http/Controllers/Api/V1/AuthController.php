<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\Cohort;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** US-AUTH-01 à 04 : comptes et session (Sanctum SPA, docs/adr/0004-auth-sanctum-spa.md). */
class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => mb_strtolower($request->validated('email')),
            'password' => $request->validated('password'),
            // Les nouveaux comptes rejoignent la promo par défaut (la plus récente).
            'cohort_id' => Cohort::query()->latest('id')->value('id'),
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user->load('cohort')))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request): UserResource
    {
        $credentials = ['email' => mb_strtolower($request->validated('email')), 'password' => $request->validated('password')];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => ['E-mail ou mot de passe incorrect.']]);
        }

        $request->session()->regenerate();
        /** @var User $user */
        $user = Auth::guard('web')->user();

        return new UserResource($user->load('cohort'));
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** Toujours 202, que l'e-mail existe ou non (pas d'énumération des comptes). */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink(['email' => mb_strtolower($request->validated('email'))]);

        return response()->json(['message' => 'Si un compte existe, un lien de réinitialisation vient d’être envoyé.'], 202);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            [
                'email' => mb_strtolower($request->validated('email')),
                'token' => $request->validated('token'),
                'password' => $request->validated('password'),
            ],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => ['Ce lien n’est plus valable. Demande un nouveau lien.']]);
        }

        return response()->json(['message' => 'Mot de passe modifié. Tu peux te connecter.']);
    }
}
