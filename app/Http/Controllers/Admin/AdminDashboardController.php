<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\DashboardService;
use Illuminate\Http\Request;

/** Dasbor — full analytics, kept off the ticket queue page (Laporan Masuk). */
class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $days = DashboardService::normalisePeriod($request->query('days', DashboardService::DEFAULT_PERIOD));

        return view('admin.dashboard.index', [
            'd'         => DashboardService::for($days),
            'periods'   => DashboardService::PERIODS,
            'openCount' => Ticket::where('status', 'open')->count(),
        ]);
    }
}
