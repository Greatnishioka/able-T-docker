<?php

use App\Application\Auth\Exception\UnauthenticatedException;
use App\Domain\CustomTables\Exception\CustomColumnNotFoundException;
use App\Domain\CustomTables\Exception\CustomRowNotFoundException;
use App\Domain\CustomTables\Exception\CustomTableNotFoundException;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\Dashboards\Exception\DashboardNotFoundException;
use App\Domain\Dashboards\Exception\DashboardValidationException;
use App\Domain\Dashboards\Exception\WidgetNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if (env('CONTRACT_TEST_DISABLE_CSRF', false)) {
            $middleware->preventRequestForgery(except: ['api/*']);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $renderNotFound = static function (Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return new JsonResponse(['message' => 'Resource not found.'], Response::HTTP_NOT_FOUND);
        };

        $exceptions->render(static fn (CustomTableNotFoundException $e, Request $request) => $renderNotFound($request));
        $exceptions->render(static fn (CustomColumnNotFoundException $e, Request $request) => $renderNotFound($request));
        $exceptions->render(static fn (CustomRowNotFoundException $e, Request $request) => $renderNotFound($request));
        $exceptions->render(static fn (DashboardNotFoundException $e, Request $request) => $renderNotFound($request));
        $exceptions->render(static fn (WidgetNotFoundException $e, Request $request) => $renderNotFound($request));

        $exceptions->render(static function (DashboardValidationException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return new JsonResponse([
                'message' => 'The given data was invalid.',
                'errors' => [
                    $e->field => [$e->getMessage()],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        });

        $exceptions->render(static function (UnauthenticatedException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return new JsonResponse(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        });

        $exceptions->render(static function (CustomTableValidationException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return new JsonResponse([
                'message' => 'The given data was invalid.',
                'errors' => [
                    $e->field => [$e->getMessage()],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        });
    })->create();
