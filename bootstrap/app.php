<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'role'               => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'         => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'active.school.year' => \App\Http\Middleware\EnsureActiveSchoolYear::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // ── Render Inertia error pages for HTTP exceptions ────────────────────
        //
        // On a full-page load, we return a proper 403/404/500 Inertia response
        // that renders Error.vue inside the app shell (sidebar, nav, dark-mode…).
        // On partial (XHR) Inertia navigations the page component swaps in-place.

        $inertiaRender = static function (int $status, string $message, ?string $details = null) use (&$inertiaRender): \Inertia\Response {
            return Inertia::render('Error', compact('status', 'message', 'details'));
        };

        // 403 – Authorization failures
        $exceptions->render(function (AuthorizationException $e, Request $request) use ($inertiaRender) {
            if ($request->inertia() || $request->wantsJson()) {
                $msg = ($e->getMessage() && $e->getMessage() !== 'This action is unauthorized.')
                    ? $e->getMessage()
                    : 'Vous ne disposez pas des permissions nécessaires pour effectuer cette action.';

                return $inertiaRender(403, $msg)
                    ->toResponse($request)
                    ->setStatusCode(403);
            }
        });

        // 404 – Model not found (route-model binding)
        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($inertiaRender) {
            if ($request->inertia() || $request->wantsJson()) {
                return $inertiaRender(404, 'La ressource demandée est introuvable.')
                    ->toResponse($request)
                    ->setStatusCode(404);
            }
        });

        // Generic HTTP exceptions (404, 405, 419, 500 …)
        $exceptions->render(function (HttpException $e, Request $request) use ($inertiaRender) {
            if ($request->inertia() || $request->wantsJson()) {
                $status  = $e->getStatusCode();
                $message = $e->getMessage() ?: match ($status) {
                    401 => 'Vous devez être authentifié pour accéder à cette page.',
                    403 => 'Vous ne disposez pas des permissions nécessaires.',
                    404 => 'La page demandée est introuvable.',
                    419 => 'Votre session a expiré. Rechargez la page et réessayez.',
                    500 => 'Une erreur interne est survenue. Contactez l\'administrateur.',
                    default => 'Une erreur est survenue (code ' . $status . ').',
                };

                return $inertiaRender($status, $message)
                    ->toResponse($request)
                    ->setStatusCode($status);
            }
        });

    })->create();
