<?php

namespace App\Http\Controllers;

use App\Support\Tenancy;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Tenancy $tenancy)
    {
        return view('dashboard', [
            'user' => $request->user(),
            'tenant' => $tenancy->current(),
        ]);
    }
}
