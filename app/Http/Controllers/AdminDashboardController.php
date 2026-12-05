<?php

namespace App\Http\Controllers;

use App\Services\DashboardRingkasan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request, DashboardRingkasan $dashboard): View
    {
        return view('admin.dashboard', $dashboard->susun($request->user(), $request->query('cabang')));
    }
}
