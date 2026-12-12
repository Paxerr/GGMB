<?php

namespace App\Console\Commands;

use App\Services\TicketService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:auto-close {--days=3 : Số ngày sau khi đã xử lý không có phản hồi mới để tự động đóng}')]
#[Description('Tự động chuyển sang Đã đóng với các ticket đã xử lý quá hạn mà không có phản hồi mới')]
class AutoCloseResolvedTickets extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(TicketService $ticketService): int
    {
        $days = max(1, (int) $this->option('days'));
        $closedCount = $ticketService->autoCloseStaleResolvedTickets($days);

        $this->info("Đã tự động đóng {$closedCount} yêu cầu hỗ trợ (ngưỡng {$days} ngày).");

        return self::SUCCESS;
    }
}
