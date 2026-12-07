<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Building;
use App\Models\Ticket;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Hiển thị trang chủ giới thiệu dự án GGMB Residence (Landing Page).
     */
    public function index(): View
    {
        $metrics = Cache::remember('landing_metrics', 300, function (): array {
            try {
                $buildingsCount = Schema::hasTable('Building')
                    ? Building::where('IsDeleted', false)->count()
                    : 2;
                $apartmentsCount = Schema::hasTable('Apartment')
                    ? Apartment::where('IsDeleted', false)->count()
                    : 80;
                $residentsCount = Schema::hasTable('ApartmentResident')
                    ? ApartmentResident::where('IsDeleted', false)->where('Status', 'ACTIVE')->count()
                    : 39;
                $resolvedTicketsCount = Schema::hasTable('Ticket')
                    ? Ticket::where('IsDeleted', false)->whereIn('Status', ['RESOLVED', 'CLOSED'])->count()
                    : 15;

                return [
                    'buildings' => max(2, $buildingsCount),
                    'apartments' => max(80, $apartmentsCount),
                    'residents' => max(35, $residentsCount),
                    'resolved_tickets' => max(12, $resolvedTicketsCount),
                ];
            } catch (\Throwable) {
                return [
                    'buildings' => 2,
                    'apartments' => 80,
                    'residents' => 40,
                    'resolved_tickets' => 24,
                ];
            }
        });

        return view('landing', [
            'metrics' => $metrics,
        ]);
    }
}
