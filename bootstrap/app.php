<?php

use App\Http\Middleware\VerificarAccesoCuenta;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Validation\ValidationException;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
        $middleware->trimStrings(except: ['codigo_verificacion']);
        $middleware->web(append: VerificarAccesoCuenta::class);
        $middleware->appendToPriorityList(ShareErrorsFromSession::class, VerificarAccesoCuenta::class);
        $middleware->appendToPriorityList(AuthenticatesRequests::class, ValidateCsrfToken::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash('codigo_verificacion');
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $mensaje = 'La carga supera el tamaño permitido. Adjunta una evidencia de hasta 10 MB.';
            return $request->expectsJson()
                ? response()->json(['message' => $mensaje], 413)
                : response($mensaje, 413, ['Content-Type' => 'text/plain; charset=UTF-8']);
        });
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->isMethod('GET') || ! $request->routeIs('economia.*', 'maqueta.*', 'alternativas.index')) {
                return null;
            }
            if ($request->expectsJson() || $request->boolean('json')) {
                return response()->json(['message' => 'Revisa los parámetros.', 'errors' => $e->errors()], 422);
            }
            return response()->view('economia.sin-oferta', ['titulo' => 'Parámetros de consulta',
                'mensaje' => implode(' ', $e->validator->errors()->all())], 422);
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Se requiere una sesión.'], 401);
            }

            // Solo una página GET debe convertirse en destino después del acceso.
            return $request->isMethod('GET')
                ? redirect()->guest(route('login'))
                : redirect()->route('login');
        });
    })->create();
