<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    /**
     * Hiển thị trang Tổng quan vận hành (SCR-DASH-01).
     */
    public function index(Request $request): View
    {
        $stats = $this->dashboardService->getOverviewStats($request->boolean('refresh'));

        return view('dashboard', $stats);
    }
}
