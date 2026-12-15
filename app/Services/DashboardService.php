<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\ApartmentResident;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\Vehicle;
use App\Support\BillingPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        private readonly TicketService $ticketService
    ) {}

    /**
     * Lấy dữ liệu thống kê tổng quan vận hành thực tế từ cơ sở dữ liệu (cache 60s).
     *
     * @return array<string, mixed>
     */
    public function getOverviewStats(bool $forceRefresh = false): array
    {
        $this->ticketService->autoCloseStaleResolvedTicketsIfDue();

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
            $otherVehicles = max(0, $totalVehicles - $motorbikes - $cars);

            $totalTickets = Ticket::where('IsDeleted', false)->count();
            $waitingTickets = Ticket::where('IsDeleted', false)->where('Status', 'WAITING')->count();
            $processingTickets = Ticket::where('IsDeleted', false)->whereIn('Status', ['ASSIGNED', 'PROCESSING'])->count();
            $resolvedTickets = Ticket::where('IsDeleted', false)->where('Status', 'RESOLVED')->count();
            $closedTickets = Ticket::where('IsDeleted', false)->where('Status', 'CLOSED')->count();
            $closedTicketsThisMonth = Ticket::where('IsDeleted', false)
                ->where('Status', 'CLOSED')
                ->whereMonth('ResolvedAt', now()->month)
                ->whereYear('ResolvedAt', now()->year)
                ->count();
            $completedTickets = $resolvedTickets + $closedTickets;
            $completedTicketsThisMonth = Ticket::where('IsDeleted', false)
                ->whereIn('Status', ['RESOLVED', 'CLOSED'])
                ->whereMonth('ResolvedAt', now()->month)
                ->whereYear('ResolvedAt', now()->year)
                ->count();
            $cancelledTickets = Ticket::where('IsDeleted', false)->where('Status', 'CANCELLED')->count();
            $pendingTickets = Ticket::where('IsDeleted', false)->whereNotIn('Status', ['RESOLVED', 'CLOSED', 'CANCELLED'])->count();

            $debtQuery = Invoice::whereIn('Status', ['PENDING', 'UNPAID', 'OVERDUE', 'RECONCILING']);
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
                    'period' => BillingPeriod::normalize((string) $inv->BillingPeriod),
                    'amount' => number_format((float) $inv->TotalAmount, 0, ',', '.').' đ',
                ];
            })->toArray();

            $totalPaidRevenue = (float) Invoice::where('Status', 'PAID')->sum('TotalAmount');

            $allPeriodRevenues = Invoice::select(
                'BillingPeriod',
                DB::raw("SUM(CASE WHEN Status = 'PAID' THEN TotalAmount ELSE 0 END) as paid_total")
            )
                ->where('Status', '!=', 'CANCELLED')
                ->groupBy('BillingPeriod')
                ->get()
                ->groupBy(fn ($item): string => BillingPeriod::normalize((string) $item->BillingPeriod))
                ->map(fn ($rows, string $normalizedPeriod): object => (object) [
                    'BillingPeriod' => $normalizedPeriod,
                    'paid_total' => (float) $rows->sum('paid_total'),
                ])
                ->sortBy(fn ($item): int => BillingPeriod::toSortKey($item->BillingPeriod))
                ->values();

            $latestBillingPeriod = $allPeriodRevenues->last()?->BillingPeriod ?? '—';
            $periodRevenues = $allPeriodRevenues->slice(-6)->values();

            $maxPaid = (float) ($periodRevenues->max('paid_total') ?? 0);
            $chartMax = $this->niceChartCeiling($maxPaid);
            $step = $chartMax / 4;

            $revenueTicks = [];
            for ($i = 4; $i >= 0; $i--) {
                $revenueTicks[] = $this->formatCompactVnd($step * $i);
            }

            $monthlyRevenue = $periodRevenues->map(function ($item) use ($chartMax): array {
                $paid = (float) $item->paid_total;
                $height = $paid > 0 ? min(180, max(6, (int) round(($paid / $chartMax) * 180))) : 0;

                return [
                    'month' => 'Kỳ '.$item->BillingPeriod,
                    'height' => $height,
                    'amount' => number_format($paid, 0, ',', '.').' đ',
                    'pct' => (int) round(($paid / $chartMax) * 100),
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
                'otherVehicles' => $otherVehicles,
                'totalTickets' => $totalTickets,
                'waitingTickets' => $waitingTickets,
                'processingTickets' => $processingTickets,
                'resolvedTickets' => $resolvedTickets,
                'closedTickets' => $closedTickets,
                'closedTicketsThisMonth' => $closedTicketsThisMonth,
                'completedTickets' => $completedTickets,
                'completedTicketsThisMonth' => $completedTicketsThisMonth,
                'cancelledTickets' => $cancelledTickets,
                'pendingTickets' => $pendingTickets,
                'debtCount' => $debtCount,
                'debtTotal' => number_format($debtTotal, 0, ',', '.').' đ',
                'overdueCount' => $overdueCount,
                'overdueTotal' => number_format($overdueTotal, 0, ',', '.').' đ',
                'totalPaidRevenue' => number_format($totalPaidRevenue, 0, ',', '.').' đ',
                'latestBillingPeriod' => $latestBillingPeriod,
                'invoicesData' => $invoicesData,
                'monthlyRevenue' => $monthlyRevenue,
                'revenueTicks' => $revenueTicks,
            ];
        });
    }

    /**
     * Làm tròn mốc tối đa trục tung theo bước đẹp (4 khoảng đều nhau).
     */
    private function niceChartCeiling(float $maxValue): float
    {
        if ($maxValue <= 0) {
            return 1_000_000.0;
        }

        $rawStep = $maxValue / 4;
        $magnitude = 10 ** floor(log10($rawStep));
        $fraction = $rawStep / $magnitude;

        $nice = match (true) {
            $fraction <= 1 => 1.0,
            $fraction <= 2 => 2.0,
            $fraction <= 2.5 => 2.5,
            $fraction <= 5 => 5.0,
            default => 10.0,
        };

        return $nice * $magnitude * 4;
    }

    /**
     * Định dạng nhãn mốc tiền gọn trên trục tung (vd: 2 tr, 500k, 0 đ).
     */
    private function formatCompactVnd(float $amount): string
    {
        if ($amount <= 0) {
            return '0 đ';
        }

        if ($amount >= 1_000_000) {
            $millions = rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',');

            return $millions.' tr';
        }

        if ($amount >= 1_000) {
            return number_format($amount / 1_000, 0, ',', '.').'k';
        }

        return number_format($amount, 0, ',', '.').' đ';
    }

    /**
     * Chuyển kỳ hóa đơn dạng MM/YYYY (hoặc YYYY-MM) sang khóa số YYYYMM để sắp xếp đúng thời gian.
     */
    private function billingPeriodSortKey(?string $period): int
    {
        $raw = trim((string) $period);
        if (preg_match('/^(\d{1,2})\/(\d{4})$/', $raw, $m) === 1) {
            return ((int) $m[2] * 100) + (int) $m[1];
        }
        if (preg_match('/^(\d{4})-(\d{1,2})$/', $raw, $m) === 1) {
            return ((int) $m[1] * 100) + (int) $m[2];
        }

        return 0;
    }
}
