<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Send each user to the right workspace. */
    public function __invoke(Request $request)
    {
        return redirect()->route(match (true) {
            ! $request->user() => 'login',
            $request->user()->is_super_admin => 'admin.dashboard',
            default => 'app.dashboard',
        });
    }
}
