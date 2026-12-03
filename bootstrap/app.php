<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ضروري خلف بروكسي الاستضافة (Render) حتى تعمل روابط المشاركة الموقعة و https
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
        ]);

        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // انتهاء صلاحية الصفحة (419): بدل صفحة الخطأ نعيده لنفس الصفحة برسالة واضحة
        $expired = function ($request) {
            if ($request->expectsJson()) {
                return null;
            }
            $msg = 'انتهت صلاحية الصفحة. أعد المحاولة من فضلك.';
            $to = $request->is('login') ? redirect()->route('login') : redirect()->back();

            return $to->withInput($request->except(['password', '_token']))->with('error', $msg);
        };

        $exceptions->render(fn (\Illuminate\Session\TokenMismatchException $e, $request) => $expired($request));
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($expired) {
            return $e->getStatusCode() === 419 ? $expired($request) : null;
        });
    })->create();
