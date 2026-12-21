<?php

use App\Http\Middleware\AuthenticatePatientPortal;
use App\Http\Middleware\EnsureActiveClinic;
use App\Http\Middleware\EnsureClinicPermission;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveClinicTenant;
use App\Http\Middleware\VerifyVoiceToolRequest;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->prependToPriorityList(
            SubstituteBindings::class,
            ResolveClinicTenant::class,
        );

        $middleware->web(append: [
            ResolveClinicTenant::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'clinic.resolve' => ResolveClinicTenant::class,
            'clinic.active' => EnsureActiveClinic::class,
            'clinic.permission' => EnsureClinicPermission::class,
            'super.admin' => EnsureSuperAdmin::class,
            'voice.tool' => VerifyVoiceToolRequest::class,
            'patient.portal' => AuthenticatePatientPortal::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
