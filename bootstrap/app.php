<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
 * Az alkalmazás felépítése a Laravel 11+ szerkezetében (Tech Stack 1.5): az útvonalak, a middleware-ek és a
 * hibakezelés itt, egy helyen vannak, a korábbi Kernel- és alap-middleware-osztályok helyett. Csak az tér el a
 * keretrendszer alapbeállításától, ami a Mesegenerátorhoz kell.
 *
 * The application set up in the Laravel 11+ structure (Tech Stack 1.5): routes, middleware and exception handling
 * live here in one place instead of the former Kernel and default middleware classes. Only what the Mesegenerátor
 * needs differs from the framework defaults.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Az admin felület védelme (Backend Schema 10.). / Protects the admin area (Backend Schema 10.).
        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);

        // A belépett felhasználó a belépés/regisztráció oldaláról a főoldalra kerül (App Flow S-02, S-03).
        // A logged-in user is sent from the login/registration page to the home page (App Flow S-02, S-03).
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A hibaoldalak a resources/views/errors nézetei (App Flow E-403…E-500). / Error pages are the errors views.
    })->create();
