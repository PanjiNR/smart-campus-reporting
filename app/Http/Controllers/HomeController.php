<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function __invoke()
    {
        if (Auth::check()) {
            $route = Auth::user()->roleEnum()?->dashboardRoute();

            return $route ? redirect()->route($route) : redirect()->route('login');
        }

        return view('home');
    }
}
