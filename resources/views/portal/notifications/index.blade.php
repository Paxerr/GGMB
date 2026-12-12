@extends('layouts.portal', ['activeTab' => 'notifications'])

@section('title', 'Thông báo - GGMB')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">Thông báo</h1>
            <p class="text-[13.5px] text-[#6B7280] mt-1">
                Thông báo chung toàn khu, theo tòa/tầng và thông báo riêng từng căn hộ của bạn.
            </p>
        </div>

        <div class="inline-flex items-center bg-white border border-[#E5E7EB] rounded-[10px] p-1 gap-1 self-start">
            <a href="{{ route('portal.notifications', ['filter' => 'all']) }}"
               class="px-3.5 py-1.5 rounded-[7px] text-[13px] font-medium transition-colors {{ ($filter ?? 'all') === 'all' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#6B7280] hover:text-[#111827]' }}">
                Tất cả
            </a>
            <a href="{{ route('portal.notifications', ['filter' => 'unread']) }}"
               class="px-3.5 py-1.5 rounded-[7px] text-[13px] font-medium transition-colors {{ ($filter ?? 'all') === 'unread' ? 'bg-[#E4EFE9] text-[#0E4D3C] font-semibold' : 'text-[#6B7280] hover:text-[#111827]' }}">
                Chưa đọc
            </a>
        </div>
    </div>

    <!-- List -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] overflow-hidden shadow-2xs">
        @if($recipients->isEmpty())
            <div class="p-12 text-center">
                <div class="text-[15px] font-semibold text-[#111827]">Không có thông báo nào</div>
                <p class="mt-1 text-[13px] text-[#6B7280]">Các thông báo mới từ Ban quản lý sẽ hiển thị tại đây.</p>
            </div>
        @else
            <div class="divide-y divide-[#F3F4F6]">
                @foreach($recipients as $rcp)
                    @php
                        $ntf = $rcp->notification;
                        $target = $ntf?->targets?->first();
                        $scopeBadge = match ($ntf?->TargetType) {
                            'APARTMENT' => [
                                'Căn ' . ($target?->apartment?->ApartmentNumber ?? '—'),
                                'bg-[#E4EFE9] text-[#0E4D3C]',
                            ],
                            'FLOOR' => [
                                'Tầng ' . ($target?->floor?->FloorNumber ?? '—'),
                                'bg-sky-50 text-sky-700',
                            ],
                            'BUILDING' => [
                                $target?->building?->BuildingName ?? 'Theo tòa',
                                'bg-indigo-50 text-indigo-700',
                            ],
                            default => ['Toàn khu', 'bg-gray-100 text-[#374151]'],
                        };
                    @endphp
                    <a href="{{ route('portal.notifications.show', $rcp->NotificationId) }}"
                       class="block px-5 sm:px-6 py-4 hover:bg-[#F9FAFB] transition-colors group">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if(! $rcp->IsRead)
                                    <span class="w-2 h-2 rounded-full bg-[#0E4D3C] shrink-0" title="Chưa đọc"></span>
                                @else
                                    <span class="w-2 h-2 rounded-full bg-transparent shrink-0"></span>
                                @endif
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[11.5px] font-semibold shrink-0 {{ $scopeBadge[1] }}">
                                    {{ $scopeBadge[0] }}
                                </span>
                                <span class="text-[14px] {{ $rcp->IsRead ? 'font-medium text-[#374151]' : 'font-bold text-[#111827]' }} group-hover:text-[#0E4D3C] truncate">
                                    {{ $ntf?->Title ?? 'Thông báo' }}
                                </span>
                            </div>
                            <div class="text-[12px] text-[#6B7280] font-mono shrink-0 pl-4 sm:pl-0">
                                {{ $ntf?->CreatedAt ? \Carbon\Carbon::parse($ntf->CreatedAt)->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>
                        @if($ntf?->Content)
                            <p class="mt-1.5 pl-4 text-[13px] text-[#6B7280] line-clamp-2">
                                {{ $ntf->Content }}
                            </p>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
