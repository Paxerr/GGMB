@extends('layouts.portal', [
    'title' => 'Yêu cầu hỗ trợ · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'tickets'
])

@section('content')
@php
    $categoryLabelMap = [
        'TECHNICAL' => 'Kỹ thuật & Sửa chữa',
        'Kỹ thuật' => 'Kỹ thuật & Sửa chữa',
        'Kỹ thuật & Sửa chữa' => 'Kỹ thuật & Sửa chữa',
        'VEHICLE' => 'Phương tiện & Thẻ xe',
        'Phương tiện' => 'Phương tiện & Thẻ xe',
        'Xe' => 'Phương tiện & Thẻ xe',
        'BILLING' => 'Hóa đơn & Phí',
        'Hóa đơn' => 'Hóa đơn & Phí',
        'Hóa đơn & Phí' => 'Hóa đơn & Phí',
        'ACCOUNT' => 'Tài khoản & Hồ sơ',
        'Tài khoản' => 'Tài khoản & Hồ sơ',
        'Tài khoản & Cư dân' => 'Tài khoản & Hồ sơ',
        'COMPLAINT' => 'Phản ánh & Nội quy',
        'Phản ánh' => 'Phản ánh & Nội quy',
        'OTHER' => 'Tiện ích & Khác',
        'GENERAL' => 'Tiện ích & Khác',
        'Khác' => 'Tiện ích & Khác',
    ];

    $statusMap = [
        'WAITING' => ['label' => 'Chờ xử lý', 'class' => 'bg-[#E4EFE9] text-[#0E4D3C]'],
        'OPEN' => ['label' => 'Chờ xử lý', 'class' => 'bg-[#E4EFE9] text-[#0E4D3C]'],
        'ASSIGNED' => ['label' => 'Đã tiếp nhận', 'class' => 'bg-sky-50 text-sky-700'],
        'PROCESSING' => ['label' => 'Đang xử lý', 'class' => 'bg-amber-50 text-amber-700'],
        'IN_PROGRESS' => ['label' => 'Đang xử lý', 'class' => 'bg-amber-50 text-amber-700'],
        'RESOLVED' => ['label' => 'Đã xử lý', 'class' => 'bg-emerald-50 text-emerald-700'],
        'CLOSED' => ['label' => 'Đã đóng', 'class' => 'bg-gray-100 text-gray-600'],
        'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'bg-rose-50 text-rose-700'],
    ];
@endphp

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">Yêu cầu hỗ trợ</h1>
            <p class="text-[13.5px] text-[#6B7280] mt-1">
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

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('portal.tickets') }}" class="bg-white border border-[#E5E7EB] rounded-[14px] p-3.5 shadow-2xs flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[200px]">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Tìm theo mã phiếu (#93) hoặc tiêu đề..."
                class="w-full h-[38px] px-3.5 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[9px] text-[13px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:bg-white focus:border-[#0E4D3C]"
            />
        </div>
        @if(isset($apartments) && $apartments->count() > 1)
        <div class="w-full sm:w-auto min-w-[150px]">
            <select name="apartment_id" onchange="this.form.submit()" class="w-full h-[38px] px-3 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[9px] text-[13px] text-[#374151] focus:outline-none focus:border-[#0E4D3C]">
                <option value="">Tất cả căn hộ</option>
                @foreach($apartments as $apt)
                    <option value="{{ $apt->ApartmentId }}" {{ (int) request('apartment_id') === (int) $apt->ApartmentId ? 'selected' : '' }}>
                        Căn {{ $apt->ApartmentNumber }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="w-full sm:w-auto min-w-[175px]">
            <select name="category" onchange="this.form.submit()" class="w-full h-[38px] px-3 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[9px] text-[13px] text-[#374151] focus:outline-none focus:border-[#0E4D3C]">
                <option value="">Tất cả nhóm</option>
                <option value="TECHNICAL" {{ strtoupper((string) request('category')) === 'TECHNICAL' ? 'selected' : '' }}>Kỹ thuật & Sửa chữa</option>
                <option value="BILLING" {{ strtoupper((string) request('category')) === 'BILLING' ? 'selected' : '' }}>Hóa đơn & Phí</option>
                <option value="PARKING" {{ strtoupper((string) request('category')) === 'PARKING' ? 'selected' : '' }}>Phương tiện & Thẻ xe</option>
                <option value="ACCOUNT" {{ strtoupper((string) request('category')) === 'ACCOUNT' ? 'selected' : '' }}>Tài khoản & Hồ sơ</option>
            </select>
        </div>
        <div class="w-full sm:w-auto min-w-[155px]">
            <select name="status" onchange="this.form.submit()" class="w-full h-[38px] px-3 bg-[#F9FAFB] border border-[#E5E7EB] rounded-[9px] text-[13px] text-[#374151] focus:outline-none focus:border-[#0E4D3C]">
                <option value="">Tất cả trạng thái</option>
                <option value="WAITING" {{ strtoupper((string) request('status')) === 'WAITING' ? 'selected' : '' }}>Chờ xử lý</option>
                <option value="PROCESSING" {{ strtoupper((string) request('status')) === 'PROCESSING' ? 'selected' : '' }}>Đang xử lý</option>
                <option value="RESOLVED" {{ strtoupper((string) request('status')) === 'RESOLVED' ? 'selected' : '' }}>Đã xử lý</option>
                <option value="CANCELLED" {{ strtoupper((string) request('status')) === 'CANCELLED' ? 'selected' : '' }}>Đã hủy</option>
            </select>
        </div>
        <button type="submit" class="h-[38px] px-4 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[9px] transition-colors cursor-pointer">
            Lọc
        </button>
        @if(request()->filled('q') || request()->filled('apartment_id') || request()->filled('category') || request()->filled('status'))
            <a href="{{ route('portal.tickets') }}" class="h-[38px] px-3.5 inline-flex items-center justify-center border border-[#E5E7EB] hover:bg-[#F3F4F6] text-[#374151] text-[13px] font-medium rounded-[9px] transition-colors">
                Đặt lại
            </a>
        @endif
    </form>

    <!-- Danh sách yêu cầu đã gửi -->
    <div class="bg-white border border-[#E5E7EB] rounded-[16px] p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-[16px] font-bold text-[#111827]">Danh sách yêu cầu của tôi</h2>
            <span class="text-[12.5px] text-[#6B7280] font-medium">{{ $myTickets->count() }} yêu cầu</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 ggmb-stagger">
            @forelse ($myTickets as $ticket)
                @php
                    $st = $statusMap[$ticket->Status] ?? ['label' => $ticket->Status, 'class' => 'bg-gray-100 text-gray-600'];
                    $catLabel = $categoryLabelMap[$ticket->Category] ?? ($ticket->Category ?? 'Hỗ trợ');
                @endphp
                <a href="{{ route('portal.tickets.show', $ticket->TicketId) }}" class="ggmb-card-hover p-5 rounded-[14px] bg-[#F8FAF8] hover:bg-white border border-[#E5E7EB] group flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-[12px] mb-2.5">
                            <span class="font-mono font-bold text-[#0E4D3C]">#{{ $ticket->TicketId }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $st['class'] }}">{{ $st['label'] }}</span>
                        </div>
                        <h3 class="font-bold text-[13.5px] text-[#111827] group-hover:text-[#0E4D3C] transition-colors line-clamp-2">
                            {{ $ticket->Subject }}
                        </h3>
                        <p class="text-[12px] text-[#6B7280] mt-1.5">
                            Căn {{ $ticket->apartment?->ApartmentNumber ?? $apartment?->ApartmentNumber ?? '—' }} · {{ $catLabel }}
                        </p>
                    </div>
                    <div class="mt-5 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between text-[11.5px] text-[#6B7280]">
                        <span>{{ $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y') : '—' }}</span>
                        <span class="font-medium text-[#0E4D3C] group-hover:underline">Chi tiết →</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-10 text-center text-[13.5px] text-[#6B7280]">
                    Bạn chưa gửi yêu cầu hỗ trợ nào. Hãy bấm <strong>Gửi yêu cầu mới</strong> để tạo phiếu.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('modals')
<!-- Modal Tạo yêu cầu hỗ trợ mới (Overlay phủ mờ vùng content bên dưới header, form động theo loại ticket) -->
<div
    id="createTicketModal"
    onclick="if (event.target === this) closeCreateTicketModal()"
    class="hidden fixed inset-x-0 top-[64px] bottom-0 z-[90] items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div class="relative w-full max-w-[680px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden my-auto" onclick="event.stopPropagation()">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">BIỂU MẪU / YÊU CẦU HỖ TRỢ</span>
                <h2 class="text-[18px] font-bold text-[#111827] mt-0.5">Gửi yêu cầu hỗ trợ mới</h2>
            </div>
            <button type="button" onclick="closeCreateTicketModal()" class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] cursor-pointer p-1" aria-label="Đóng">&times;</button>
        </div>

        <form id="portalCreateTicketForm" action="{{ route('portal.tickets.store') }}" method="POST" enctype="multipart/form-data" data-ajax="true" onsubmit="preparePortalTicketDescription()">
            @csrf
            <input type="hidden" name="description" id="modal_ticket_description" value="" />

            <div class="p-6 space-y-4 max-h-[calc(100vh-220px)] overflow-y-auto">
                @if(isset($apartments) && $apartments->count() > 1)
                <div>
                    <label for="modal_ticket_apartment" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Căn hộ liên quan <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="modal_ticket_apartment"
                        name="apartment_id"
                        required
                        class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    >
                        @foreach($apartments as $apt)
                            <option value="{{ $apt->ApartmentId }}" {{ (int) ($apartmentId ?? 0) === (int) $apt->ApartmentId ? 'selected' : '' }}>
                                Căn {{ $apt->ApartmentNumber }}{{ $apt->floor?->building?->BuildingName ? ' · ' . $apt->floor->building->BuildingName : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <!-- Bước 1: Chọn loại yêu cầu -->
                <div>
                    <label for="modal_ticket_category" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Chọn loại yêu cầu bạn cần hỗ trợ <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="modal_ticket_category"
                        name="category"
                        required
                        onchange="onPortalTicketTypeChange()"
                        class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    >
                        <option value="TECHNICAL">Kỹ thuật &amp; Sửa chữa (Điện, nước, thiết bị, thang máy)</option>
                        <option value="VEHICLE">Phương tiện &amp; Thẻ gửi xe (Đăng ký xe, mất thẻ, đổi biển số)</option>
                        <option value="BILLING">Hóa đơn, Điện nước &amp; Thanh toán (Đối chiếu chỉ số, gạch nợ)</option>
                        <option value="ACCOUNT">Tài khoản &amp; Hồ sơ cư trú (Cập nhật CCCD, SĐT, nhân khẩu)</option>
                        <option value="COMPLAINT">Phản ánh nội quy, An ninh &amp; Vệ sinh (Tiếng ồn, rác thải)</option>
                        <option value="OTHER">Đăng ký thi công, Tiện ích &amp; Hỗ trợ khác</option>
                    </select>
                    <p id="modalTicketTypeHint" class="text-[12px] text-[#6B7280] mt-1.5">
                        Bộ phận Kỹ thuật tòa nhà sẽ tiếp nhận và kiểm tra trực tiếp tại căn hộ hoặc khu vực chung.
                    </p>
                </div>

                <!-- Bước 2: Tiêu đề & Căn hộ -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="modal_ticket_title" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tiêu đề ngắn gọn <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="modal_ticket_title"
                            name="title"
                            required
                            maxlength="200"
                            placeholder="Ví dụ: Vòi nước bồn rửa bếp bị rò rỉ"
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Căn hộ xác thực</label>
                        <div class="h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] flex items-center justify-between gap-2">
                            <span class="truncate">Căn {{ $apartment?->ApartmentNumber ?? '—' }} · {{ $apartment?->floor?->building?->BuildingName ?? 'GGMB' }}</span>
                            <span class="text-[11.5px] font-semibold text-[#0E4D3C] shrink-0">✓ Đã xác thực</span>
                        </div>
                    </div>
                </div>

                <!-- Bước 3: Trường chuyên biệt theo từng loại yêu cầu -->
                <!-- 1. TECHNICAL -->
                <div id="ticketFields_TECHNICAL" class="ticket-type-fields grid grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px]">
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Hạng mục kỹ thuật</label>
                        <select data-extra-label="Hạng mục" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Hệ thống điện / Chiếu sáng">Hệ thống điện / Chiếu sáng</option>
                            <option value="Cấp thoát nước / Vòi ống">Cấp thoát nước / Vòi ống</option>
                            <option value="Cửa, Khóa & Nội thất gắn tường">Cửa, Khóa &amp; Nội thất</option>
                            <option value="Thang máy / Hạ tầng tòa nhà">Thang máy / Hạ tầng chung</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Vị trí phát sinh</label>
                        <select data-extra-label="Vị trí" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Trong căn hộ (Phòng khách / Ngủ)">Trong căn hộ (Phòng khách/Ngủ)</option>
                            <option value="Khu vực Bếp / Nhà vệ sinh">Khu vực Bếp / Nhà vệ sinh</option>
                            <option value="Ban công / Lô gia">Ban công / Lô gia</option>
                            <option value="Hành lang / Thang máy / Sảnh">Hành lang / Thang máy / Sảnh</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Mức độ ưu tiên</label>
                        <select data-extra-label="Mức độ" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Bình thường (xử lý trong giờ hành chính)">Bình thường</option>
                            <option value="Khẩn cấp (mất điện / vỡ ống nước)">Khẩn cấp (mất điện / rò nước)</option>
                        </select>
                    </div>
                </div>

                <!-- 2. VEHICLE -->
                <div id="ticketFields_VEHICLE" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px]">
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Nghiệp vụ thẻ xe</label>
                        <select id="vehActionSelect" data-extra-label="Nghiệp vụ xe" onchange="syncVehicleSubFields()" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Đăng ký gửi xe mới">Đăng ký gửi xe mới</option>
                            <option value="Báo mất thẻ từ / Xin cấp lại">Báo mất thẻ / Xin cấp lại</option>
                            <option value="Đổi biển số / Đổi phương tiện">Đổi biển số / Đổi xe</option>
                            <option value="Hủy đăng ký gửi xe">Hủy đăng ký gửi xe</option>
                            <option value="Phản ánh chỗ đỗ xe hầm">Phản ánh chỗ đỗ xe</option>
                        </select>
                    </div>
                    <div id="vehExistingWrap" class="hidden">
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Chọn xe đang gửi</label>
                        <select id="vehExistingSelect" data-extra-label="Xe đang gửi" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            @forelse ($apartmentVehicles ?? [] as $veh)
                                @php
                                    $vTypeLabel = match ($veh->VehicleType) {
                                        'CAR' => 'Ô tô',
                                        'MOTORBIKE' => 'Xe máy',
                                        'ELECTRIC_BIKE' => 'Xe máy điện',
                                        'BICYCLE' => 'Xe đạp',
                                        default => $veh->VehicleType,
                                    };
                                @endphp
                                <option value="{{ $vTypeLabel }} · {{ $veh->LicensePlate }}">
                                    {{ $vTypeLabel }} · {{ $veh->LicensePlate }}
                                </option>
                            @empty
                                <option value="">Căn hộ chưa có xe đang gửi</option>
                            @endforelse
                        </select>
                    </div>
                    <div id="vehTypeWrap">
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Loại phương tiện</label>
                        <select data-extra-label="Loại xe" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            @foreach ($vehicleTypes ?? ['MOTORBIKE' => 'Xe máy', 'CAR' => 'Ô tô'] as $vKey => $vLabel)
                                <option value="{{ $vLabel }}">{{ $vLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="vehPlateWrap" class="sm:col-span-2">
                        <label id="vehPlateLabel" class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Biển kiểm soát</label>
                        <input type="text" data-extra-label="Biển số xe" placeholder="VD: 30H-888.68" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- 3. BILLING -->
                <div id="ticketFields_BILLING" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px]">
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Vấn đề cần tra soát</label>
                        <select data-extra-label="Vấn đề hóa đơn" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Đối chiếu chỉ số Điện / Nước">Đối chiếu chỉ số Điện / Nước</option>
                            <option value="Đã chuyển khoản chưa gạch nợ">Đã thanh toán chưa gạch nợ</option>
                            <option value="Thắc mắc phí quản lý / phí gửi xe">Thắc mắc phí quản lý / gửi xe</option>
                            <option value="Yêu cầu xuất hóa đơn VAT">Yêu cầu xuất hóa đơn VAT</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Hóa đơn / Kỳ liên quan</label>
                        <select data-extra-label="Hóa đơn / Kỳ" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            @forelse ($apartmentInvoices ?? [] as $inv)
                                <option value="#{{ $inv->InvoiceId }} · Kỳ {{ $inv->BillingPeriod }} ({{ number_format((float) $inv->TotalAmount, 0, ',', '.') }} đ)">
                                    #{{ $inv->InvoiceId }} · Kỳ {{ $inv->BillingPeriod }} · {{ number_format((float) $inv->TotalAmount, 0, ',', '.') }} đ
                                </option>
                            @empty
                                <option value="Chưa có hóa đơn">Chưa có hóa đơn</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Mã GD / Chỉ số thực tế</label>
                        <input type="text" data-extra-label="Số tham chiếu" placeholder="VD: FT26045... hoặc 142 kWh" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- 4. ACCOUNT -->
                <div id="ticketFields_ACCOUNT" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-3.5 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px]">
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Nội dung hồ sơ / tài khoản</label>
                        <select data-extra-label="Yêu cầu hồ sơ" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Cập nhật Số điện thoại / Email">Cập nhật Số điện thoại / Email</option>
                            <option value="Đính chính Họ tên / Số CCCD">Đính chính Họ tên / Số CCCD</option>
                            <option value="Khai báo thêm / giảm nhân khẩu cư trú">Khai báo biến động nhân khẩu</option>
                            <option value="Hỗ trợ quyền truy cập Cổng cư dân">Hỗ trợ truy cập Cổng cư dân</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Thông tin mới đề xuất</label>
                        <input type="text" data-extra-label="Thông tin cập nhật" placeholder="Nhập SĐT, Email hoặc thông tin mới..." class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- 5. COMPLAINT -->
                <div id="ticketFields_COMPLAINT" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px]">
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Nhóm phản ánh</label>
                        <select data-extra-label="Nhóm phản ánh" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Tiếng ồn / Sinh hoạt quá giờ">Tiếng ồn / Sinh hoạt quá giờ</option>
                            <option value="Vệ sinh hành lang / Rác thải">Vệ sinh hành lang / Rác thải</option>
                            <option value="An ninh / Người lạ / Thú cưng">An ninh / Thú cưng</option>
                            <option value="Thi công khoan đục sai quy định">Khoan đục sai giờ quy định</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Vị trí / Căn hộ phản ánh</label>
                        <input type="text" data-extra-label="Khu vực phản ánh" placeholder="VD: Hành lang tầng 2, gần căn 0204" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Thời điểm ghi nhận</label>
                        <input type="text" data-extra-label="Thời điểm" placeholder="VD: 22:45 tối qua" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- 6. OTHER -->
                <div id="ticketFields_OTHER" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-3.5 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[12px]">
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Loại đề nghị</label>
                        <select data-extra-label="Loại đề nghị" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Đăng ký thi công / sửa chữa nội thất">Đăng ký thi công / sửa chữa nhỏ</option>
                            <option value="Đăng ký chuyển đồ qua thang hàng">Đăng ký vận chuyển đồ đạc lớn</option>
                            <option value="Mượn phòng sinh hoạt cộng đồng">Mượn phòng sinh hoạt cộng đồng</option>
                            <option value="Góp ý / Yêu cầu hỗ trợ khác">Góp ý / Yêu cầu khác</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#374151] mb-1.5">Khung thời gian dự kiến</label>
                        <input type="text" data-extra-label="Thời gian dự kiến" placeholder="VD: Sáng 15/12/2026 (08:30 - 11:30)" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- Bước 4: Mô tả chi tiết -->
                <div>
                    <label for="modal_ticket_raw_description" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Mô tả chi tiết (tùy chọn)
                    </label>
                    <textarea
                        id="modal_ticket_raw_description"
                        rows="3"
                        oninput="preparePortalTicketDescription()"
                        placeholder="Mô tả cụ thể hiện tượng hoặc khung giờ thuận tiện để kỹ thuật viên liên hệ..."
                        class="w-full p-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    ></textarea>
                </div>

                <!-- Bước 5: Tệp minh chứng (tùy chọn) -->
                <div>
                    <label for="modal_ticket_attachment" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Ảnh / tệp minh chứng (tùy chọn)
                    </label>
                    <input
                        type="file"
                        id="modal_ticket_attachment"
                        name="attachment"
                        accept="image/*,.pdf,.doc,.docx"
                        class="w-full text-[12.5px] text-[#6B7280] file:mr-3 file:py-1.5 file:px-3.5 file:rounded-[8px] file:border file:border-[#E5E7EB] file:text-[12.5px] file:font-semibold file:bg-[#F8FAF8] file:text-[#0E4D3C] hover:file:bg-[#E4EFE9] file:cursor-pointer"
                    />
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
    (function() {
        const ticketTypeMeta = {
            TECHNICAL: {
                hint: 'Bộ phận Kỹ thuật tòa nhà sẽ tiếp nhận và kiểm tra trực tiếp tại căn hộ hoặc khu vực chung.',
                titlePlaceholder: 'Ví dụ: Vòi nước bồn rửa bếp bị rò rỉ',
                descPlaceholder: 'Mô tả cụ thể hiện tượng sự cố và khung giờ thuận tiện để kỹ thuật viên kiểm tra...'
            },
            VEHICLE: {
                hint: 'Ban quản lý & Tổ bảo vệ hầm xe sẽ kiểm tra định mức phương tiện của căn hộ và phản hồi.',
                titlePlaceholder: 'Ví dụ: Đăng ký thẻ xe máy mới cho thành viên căn hộ',
                descPlaceholder: 'Ghi rõ nhãn hiệu xe, màu sơn, chủ xe hoặc lý do cấp đổi thẻ...'
            },
            BILLING: {
                hint: 'Bộ phận Kế toán BQL sẽ đối chiếu biên lai, chỉ số công tơ và cập nhật trạng thái hóa đơn.',
                titlePlaceholder: 'Ví dụ: Đối chiếu chỉ số điện kỳ 02/2026',
                descPlaceholder: 'Cung cấp chi tiết số tiền đã chuyển khoản, thời gian giao dịch hoặc thắc mắc về biểu phí...'
            },
            ACCOUNT: {
                hint: 'Thông tin cư trú và tài khoản sẽ được Ban quản lý xác minh và cập nhật vào hồ sơ gốc.',
                titlePlaceholder: 'Ví dụ: Đề nghị cập nhật số điện thoại nhận thông báo',
                descPlaceholder: 'Nhập lý do thay đổi hoặc thông tin nhân khẩu cần bổ sung...'
            },
            COMPLAINT: {
                hint: 'Tổ An ninh & Trực ban 24/7 sẽ tiếp nhận bảo mật danh tính và kiểm tra nhắc nhở kịp thời.',
                titlePlaceholder: 'Ví dụ: Phản ánh tiếng ồn sau 22 giờ tại tầng 3',
                descPlaceholder: 'Mô tả chi tiết sự việc để Ban quản lý hỗ trợ xử lý nhanh chóng...'
            },
            OTHER: {
                hint: 'Ban quản lý sẽ hướng dẫn thủ tục hoặc xác nhận lịch đăng ký tiện ích cho căn hộ.',
                titlePlaceholder: 'Ví dụ: Xin cấp phép lắp đặt tủ bếp căn hộ',
                descPlaceholder: 'Nêu rõ nội dung công việc, đơn vị thi công hoặc yêu cầu hỗ trợ cụ thể...'
            }
        };

        window.onPortalTicketTypeChange = function() {
            const type = document.getElementById('modal_ticket_category')?.value || 'TECHNICAL';
            document.querySelectorAll('.ticket-type-fields').forEach(el => {
                el.classList.add('hidden');
                el.classList.remove('grid');
            });
            const activeBlock = document.getElementById('ticketFields_' + type);
            if (activeBlock) {
                activeBlock.classList.remove('hidden');
                activeBlock.classList.add('grid');
            }

            const meta = ticketTypeMeta[type] || ticketTypeMeta.TECHNICAL;
            const hintEl = document.getElementById('modalTicketTypeHint');
            const titleEl = document.getElementById('modal_ticket_title');
            const rawDescEl = document.getElementById('modal_ticket_raw_description');

            if (hintEl) hintEl.textContent = meta.hint;
            if (titleEl) titleEl.placeholder = meta.titlePlaceholder;
            if (rawDescEl) rawDescEl.placeholder = meta.descPlaceholder;

            window.preparePortalTicketDescription();
        };

        window.preparePortalTicketDescription = function() {
            const type = document.getElementById('modal_ticket_category')?.value || 'TECHNICAL';
            const activeBlock = document.getElementById('ticketFields_' + type);
            const rawDescEl = document.getElementById('modal_ticket_raw_description');
            const hiddenDescEl = document.getElementById('modal_ticket_description');
            if (!rawDescEl || !hiddenDescEl) return;

            const rawText = (rawDescEl.value || '').trim();
            const extras = [];

            if (activeBlock) {
                activeBlock.querySelectorAll('.ticket-extra-input').forEach(input => {
                    const label = input.dataset.extraLabel;
                    const val = (input.value || '').trim();
                    if (label && val) {
                        extras.push(`• ${label}: ${val}`);
                    }
                });
            }

            if (extras.length > 0 && rawText.length > 0) {
                hiddenDescEl.value = extras.join('\n') + '\n\nChi tiết: ' + rawText;
            } else if (extras.length > 0) {
                hiddenDescEl.value = extras.join('\n');
            } else {
                hiddenDescEl.value = rawText;
            }
        };

        window.syncCustomDropdownLabels = function(root) {
            if (!root) return;
            root.querySelectorAll('select[data-customized]').forEach(select => {
                const wrapper = select.closest('.custom-select-wrapper');
                const labelSpan = wrapper?.querySelector('button > span');
                const opt = select.options[select.selectedIndex] || select.options[0];
                if (labelSpan && opt) {
                    labelSpan.textContent = opt.textContent.replace(/▾/g, '').trim();
                }
            });
        };

        window.openCreateTicketModal = function() {
            const modal = document.getElementById('createTicketModal');
            if (!modal) return;
            window.syncCustomDropdownLabels(modal);
            window.onPortalTicketTypeChange();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeCreateTicketModal = function() {
            const modal = document.getElementById('createTicketModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        window.syncVehicleSubFields = function() {
            const actionEl = document.getElementById('vehActionSelect');
            const existingWrap = document.getElementById('vehExistingWrap');
            const typeWrap = document.getElementById('vehTypeWrap');
            const plateWrap = document.getElementById('vehPlateWrap');
            const plateLabel = document.getElementById('vehPlateLabel');
            if (!actionEl || !existingWrap || !typeWrap || !plateWrap) return;

            const action = actionEl.value;
            const isNew = action === 'Đăng ký gửi xe mới';
            const isChangePlate = action === 'Đổi biển số / Đổi phương tiện';
            const isExistingOnly = action === 'Báo mất thẻ từ / Xin cấp lại' || action === 'Hủy đăng ký gửi xe';

            const setVisible = (wrap, visible) => {
                wrap.classList.toggle('hidden', !visible);
                wrap.querySelectorAll('input, select').forEach(el => {
                    el.disabled = !visible;
                });
            };

            setVisible(existingWrap, isExistingOnly || isChangePlate);
            setVisible(typeWrap, isNew);
            setVisible(plateWrap, isNew || isChangePlate);

            if (plateLabel) {
                plateLabel.textContent = isChangePlate ? 'Biển kiểm soát mới' : 'Biển kiểm soát';
            }
        };

        document.addEventListener('change', function(e) {
            if (e.target && e.target.closest('#portalCreateTicketForm')) {
                window.preparePortalTicketDescription();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.closeCreateTicketModal();
            }
        });
    })();
</script>
@endpush
