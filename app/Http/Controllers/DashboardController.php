<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // All metrics are loaded dynamically via /api/* endpoints from the frontend.
        // Only the authenticated user is passed to the view (needed for sidebar/settings).
        return view('dashboard');
    }
}
