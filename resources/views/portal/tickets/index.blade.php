@extends('layouts.portal')

@section('title', 'Yêu cầu hỗ trợ - GGMB')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-[12px] text-[#6B7280] mb-1">
                <span>Cổng cư dân</span>
                <span>/</span>
                <span class="text-[#111827] font-medium">{{ $apartment?->floor?->building?->BuildingName ?? 'Tòa A' }}</span>
            </div>
            <h1 class="text-[24px] font-bold text-[#111827] tracking-tight">Yêu cầu hỗ trợ</h1>
            <p class="text-[13.5px] text-[#6B7280] mt-0.5">
                Theo dõi tình trạng xử lý và trao đổi trực tiếp với ban quản lý.
            </p>
        </div>

        <button
            type="button"
            onclick="openCreateTicketModal()"
            class="inline-flex items-center justify-center gap-2 h-[40px] px-5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white rounded-[10px] font-semibold text-[13.5px] transition-colors shadow-sm shrink-0 cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Gửi yêu cầu mới</span>
        </button>
    </div>

    <!-- Danh sách yêu cầu đã gửi -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-[16px] font-bold text-[#111827]">Danh sách yêu cầu của tôi</h2>
            <span class="text-[12.5px] text-[#6B7280] font-medium">{{ $myTickets->count() }} yêu cầu</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 ggmb-stagger">
            @forelse ($myTickets as $ticket)
                @php
                    $statusMap = [
                        'OPEN' => ['label' => 'Chờ xử lý', 'class' => 'bg-[#E4EFE9] text-[#0E4D3C]'],
                        'IN_PROGRESS' => ['label' => 'Đang xử lý', 'class' => 'bg-amber-50 text-amber-700'],
                        'RESOLVED' => ['label' => 'Đã xử lý', 'class' => 'bg-emerald-50 text-emerald-700'],
                        'CLOSED' => ['label' => 'Đã đóng', 'class' => 'bg-gray-100 text-gray-600'],
                    ];
                    $st = $statusMap[$ticket->Status] ?? ['label' => $ticket->Status, 'class' => 'bg-gray-100 text-gray-600'];
                @endphp
                <a href="{{ route('portal.tickets.show', $ticket->TicketId) }}" class="ggmb-card-hover p-5 rounded-[14px] bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] group flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-[12px] mb-2.5">
                            <span class="font-mono font-bold text-[#0E4D3C]">#{{ $ticket->TicketId }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $st['class'] }}">{{ $st['label'] }}</span>
                        </div>
                        <h3 class="font-bold text-[13.5px] text-[#111827] group-hover:text-[#0E4D3C] transition-colors line-clamp-2">
                            {{ $ticket->Title }}
                        </h3>
                        <p class="text-[12px] text-[#6B7280] mt-1.5">
                            Căn {{ $apartment?->ApartmentNumber ?? '—' }} · {{ $ticket->Category ?? 'Hỗ trợ' }}
                        </p>
                    </div>
                    <div class="mt-5 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between text-[11.5px] text-[#6B7280]">
                        <span>{{ $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y') : '—' }}</span>
                        <span class="font-medium text-[#0E4D3C] group-hover:underline">Chi tiết →</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-10 text-center text-[13.5px] text-[#6B7280]">
                    Bạn chưa gửi yêu cầu hỗ trợ nào.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal Tạo yêu cầu hỗ trợ mới -->
<div
    id="createTicketModal"
    onclick="if (event.target === this) closeCreateTicketModal()"
    class="hidden fixed inset-0 z-50 items-center justify-center bg-black/40 backdrop-blur-xs p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div class="relative w-full max-w-[640px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden my-8" onclick="event.stopPropagation()">
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">BIỂU MẪU / YÊU CẦU HỖ TRỢ</span>
                <h2 class="text-[18px] font-bold text-[#111827] mt-0.5">Gửi yêu cầu hỗ trợ mới</h2>
            </div>
            <button type="button" onclick="closeCreateTicketModal()" class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] cursor-pointer p-1">&times;</button>
        </div>

        <form action="{{ route('portal.tickets.store') }}" method="POST" enctype="multipart/form-data" data-ajax="true">
            @csrf
            <div class="p-6 space-y-4 max-h-[calc(85vh-150px)] overflow-y-auto">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="modal_ticket_title" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tiêu đề yêu cầu <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="modal_ticket_title"
                            name="title"
                            required
                            maxlength="200"
                            placeholder="Ví dụ: Đèn hành lang bị hỏng"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                    <div>
                        <label for="modal_ticket_category" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Nhóm nghiệp vụ <span class="text-rose-600">*</span>
                        </label>
                        <select
                            id="modal_ticket_category"
                            name="category"
                            required
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        >
                            <option value="Kỹ thuật & Sửa chữa">Kỹ thuật &amp; Sửa chữa</option>
                            <option value="Vệ sinh & Môi trường">Vệ sinh &amp; Môi trường</option>
                            <option value="An ninh & Trật tự">An ninh &amp; Trật tự</option>
                            <option value="Hóa đơn & Phí">Hóa đơn &amp; Phí</option>
                            <option value="Tài khoản & Cư dân">Tài khoản &amp; Cư dân</option>
                            <option value="Khác">Khác</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Căn hộ phát sinh sự cố</label>
                    <div class="h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] flex items-center justify-between">
                        <span>Căn {{ $apartment?->ApartmentNumber ?? '—' }} · {{ $apartment?->floor?->building?->BuildingName ?? 'GGMB Residence' }}</span>
                        <span class="text-[12px] font-semibold text-[#0E4D3C]">✓ Đã xác thực</span>
                    </div>
                </div>

                <div>
                    <label for="modal_ticket_description" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Mô tả chi tiết sự cố <span class="text-rose-600">*</span>
                    </label>
                    <textarea
                        id="modal_ticket_description"
                        name="description"
                        rows="4"
                        required
                        placeholder="Nhập vị trí và hiện tượng cần kiểm tra..."
                        class="w-full p-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    ></textarea>
                </div>
            </div>

            <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between">
                <button type="button" onclick="closeCreateTicketModal()" class="h-[38px] px-5 border border-[#E5E7EB] bg-white hover:bg-[#F9FBFA] text-[#374151] rounded-[8px] font-semibold text-[13px] cursor-pointer">
                    Hủy
                </button>
                <button type="submit" class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white rounded-[8px] font-semibold text-[13px] cursor-pointer shadow-sm">
                    Gửi yêu cầu
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    window.openCreateTicketModal = function() {
        const modal = document.getElementById('createTicketModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };
    window.closeCreateTicketModal = function() {
        const modal = document.getElementById('createTicketModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };
</script>
@endsection
