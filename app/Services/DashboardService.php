<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Lấy dữ liệu thống kê tổng quan vận hành thực tế từ cơ sở dữ liệu (cache 60s).
     *
     * @return array<string, mixed>
     */
    public function getOverviewStats(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget('dashboard_stats');
        }

        return Cache::remember('dashboard_stats', 60, function (): array {
            $totalApartments = Apartment::where('IsDeleted', false)->count();
            $occupiedApartments = Apartment::where('IsDeleted', false)->where('Status', 'OCCUPIED')->count();
            $vacantApartments = Apartment::where('IsDeleted', false)->whereIn('Status', ['VACANT', 'AVAILABLE'])->count();
            $otherApartments = Apartment::where('IsDeleted', false)->whereNotIn('Status', ['OCCUPIED', 'VACANT', 'AVAILABLE'])->count();

            $totalResidents = ApartmentResident::where('IsDeleted', false)->where('Status', 'ACTIVE')->count();

            $totalVehicles = Vehicle::where('IsDeleted', false)->count();
            $motorbikes = Vehicle::where('IsDeleted', false)->where('VehicleType', 'MOTORBIKE')->count();
            $cars = Vehicle::where('IsDeleted', false)->where('VehicleType', 'CAR')->count();

            $totalTickets = Ticket::where('IsDeleted', false)->count();
            $waitingTickets = Ticket::where('IsDeleted', false)->where('Status', 'WAITING')->count();
            $processingTickets = Ticket::where('IsDeleted', false)->whereIn('Status', ['ASSIGNED', 'PROCESSING'])->count();
            $completedTickets = Ticket::where('IsDeleted', false)->whereIn('Status', ['RESOLVED', 'CLOSED'])->count();
            $completedTicketsThisMonth = Ticket::where('IsDeleted', false)
                ->whereIn('Status', ['RESOLVED', 'CLOSED'])
                ->whereMonth('ResolvedAt', now()->month)
                ->whereYear('ResolvedAt', now()->year)
                ->count();
            $pendingTickets = Ticket::where('IsDeleted', false)->whereNotIn('Status', ['RESOLVED', 'CLOSED', 'CANCELLED'])->count();

            $debtQuery = Invoice::whereIn('Status', ['UNPAID', 'OVERDUE']);
            $debtCount = $debtQuery->count();
            $debtTotal = (float) $debtQuery->sum('TotalAmount');

            $overdueQuery = Invoice::with('apartment')
                ->where('Status', 'OVERDUE')
                ->orderBy('InvoiceId');
            $overdueCount = $overdueQuery->count();
            $overdueTotal = (float) $overdueQuery->sum('TotalAmount');

            $invoicesData = $overdueQuery->take(5)->get()->map(function (Invoice $inv): array {
                return [
                    'id' => $inv->InvoiceId,
                    'apartment' => $inv->apartment?->ApartmentNumber ?? '—',
                    'period' => $inv->BillingPeriod,
                    'amount' => number_format((float) $inv->TotalAmount, 0, ',', '.').' đ',
                ];
            })->toArray();

            $totalPaidRevenue = (float) Invoice::where('Status', 'PAID')->sum('TotalAmount');
            $latestBillingPeriod = Invoice::where('Status', '!=', 'CANCELLED')
                ->orderByDesc('BillingPeriod')
                ->value('BillingPeriod') ?? '—';

            $periodRevenues = Invoice::select(
                'BillingPeriod',
                DB::raw("SUM(CASE WHEN Status = 'PAID' THEN TotalAmount ELSE 0 END) as paid_total"),
                DB::raw("SUM(CASE WHEN Status != 'CANCELLED' THEN TotalAmount ELSE 0 END) as planned_total")
            )
                ->groupBy('BillingPeriod')
                ->orderBy('BillingPeriod')
                ->take(6)
                ->get();

            $maxAmount = max(
                (float) ($periodRevenues->max('paid_total') ?? 0),
                (float) ($periodRevenues->max('planned_total') ?? 0),
                1.0
            );

            $monthlyRevenue = $periodRevenues->map(function ($item) use ($maxAmount): array {
                $paid = (float) $item->paid_total;
                $planned = (float) $item->planned_total;
                $height = $paid > 0 ? min(170, max(24, (int) round(($paid / $maxAmount) * 170))) : 8;
                $plannedHeight = $planned > 0 ? min(170, max(24, (int) round(($planned / $maxAmount) * 170))) : 8;

                return [
                    'month' => 'Kỳ '.$item->BillingPeriod,
                    'height' => $height,
                    'plannedHeight' => $plannedHeight,
                    'amount' => number_format($paid, 0, ',', '.').' đ',
                    'plannedAmount' => number_format($planned, 0, ',', '.').' đ',
                    'pct' => (int) round(($paid / $maxAmount) * 100),
                ];
            })->toArray();

            return [
                'totalApartments' => $totalApartments,
                'occupiedApartments' => $occupiedApartments,
                'vacantApartments' => $vacantApartments,
                'otherApartments' => $otherApartments,
                'totalResidents' => $totalResidents,
                'totalVehicles' => $totalVehicles,
                'motorbikes' => $motorbikes,
                'cars' => $cars,
                'totalTickets' => $totalTickets,
                'waitingTickets' => $waitingTickets,
                'processingTickets' => $processingTickets,
                'completedTickets' => $completedTickets,
                'completedTicketsThisMonth' => $completedTicketsThisMonth,
                'pendingTickets' => $pendingTickets,
                'debtCount' => $debtCount,
                'debtTotal' => number_format($debtTotal, 0, ',', '.').' đ',
                'overdueCount' => $overdueCount,
                'overdueTotal' => number_format($overdueTotal, 0, ',', '.').' đ',
                'totalPaidRevenue' => number_format($totalPaidRevenue, 0, ',', '.').' đ',
                'latestBillingPeriod' => $latestBillingPeriod,
                'invoicesData' => $invoicesData,
                'monthlyRevenue' => $monthlyRevenue,
            ];
        });
    }
}
