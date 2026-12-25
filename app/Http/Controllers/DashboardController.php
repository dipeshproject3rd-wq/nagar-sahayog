<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * /dashboard sends each role to its own home page.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        $target = $request->user()->isMunicipal() ? 'admin.dashboard' : 'citizen.complaints.index';

        return Route::has($target) ? redirect()->route($target) : view('dashboard');
    }
}
