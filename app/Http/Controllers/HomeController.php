<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route(auth()->check() ? 'panel.dashboard' : 'login');
    }

    /** The reference of the admin API, drawn from public/openapi.json. */
    public function apiDocs(): Response
    {
        $spec = json_decode((string) file_get_contents(public_path('openapi.json')), true) ?: [];

        return Inertia::render('api-docs', ['spec' => $spec]);
    }
}
