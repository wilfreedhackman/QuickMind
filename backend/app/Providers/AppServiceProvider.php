<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Limites de débit : docs/04-contrat-api.md §Limites de débit.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip().'|'.mb_strtolower((string) $request->input('email')))
            ->response(fn () => response()->json(['message' => 'Trop de tentatives. Réessaie dans une minute.'], 429)));

        RateLimiter::for('tp-attempts', fn (Request $request) => Limit::perMinute(20)
            ->by((string) ($request->user()->id ?? $request->ip()))
            ->response(fn () => response()->json(['message' => 'Patiente quelques secondes.'], 429)));

        // Import de cours Markdown : analyse d'un fichier jusqu'à 500 Ko.
        RateLimiter::for('imports', fn (Request $request) => Limit::perMinute(20)
            ->by((string) ($request->user()->id ?? $request->ip()))
            ->response(fn () => response()->json(['message' => 'Trop d’imports d’affilée. Patiente une minute.'], 429)));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by((string) ($request->user()->id ?? $request->ip())));

        // Le lien de réinitialisation pointe vers le frontend React, pas vers Laravel.
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim((string) config('app.frontend_url'), '/')
            .'/reinitialisation?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));
    }
}
