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

@push('modals')
<!-- Modal Tạo yêu cầu hỗ trợ mới (Riot-style Dynamic Form) -->
<div
    id="createTicketModal"
    onclick="if (event.target === this) closeCreateTicketModal()"
    class="hidden fixed inset-0 z-[100] items-center justify-center bg-black/45 backdrop-blur-xs p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div class="relative w-full max-w-[660px] bg-white border border-[#E5E7EB] shadow-2xl rounded-[16px] overflow-hidden my-8" onclick="event.stopPropagation()">
        <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">BIỂU MẪU / YÊU CẦU HỖ TRỢ</span>
                <h2 class="text-[18px] font-bold text-[#111827] mt-0.5">Gửi yêu cầu hỗ trợ mới</h2>
            </div>
            <button type="button" onclick="closeCreateTicketModal()" class="text-[24px] leading-none text-[#6B7280] hover:text-[#111827] cursor-pointer p-1">&times;</button>
        </div>

        <form id="portalCreateTicketForm" action="{{ route('portal.tickets.store') }}" method="POST" enctype="multipart/form-data" data-ajax="true" onsubmit="preparePortalTicketDescription()">
            @csrf
            <div class="p-6 space-y-4 max-h-[calc(85vh-150px)] overflow-y-auto">
                <!-- Chọn loại yêu cầu -->
                <div>
                    <label for="modal_ticket_category" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Loại yêu cầu hỗ trợ <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="modal_ticket_category"
                        name="category"
                        required
                        onchange="onPortalTicketTypeChange()"
                        class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                    >
                        <option value="TECHNICAL">Kỹ thuật &amp; Sửa chữa (Điện, nước, thiết bị)</option>
                        <option value="VEHICLE">Xe &amp; Thẻ gửi xe (Đăng ký, đổi biển số, mất thẻ)</option>
                        <option value="BILLING">Hóa đơn &amp; Phí dịch vụ (Điện nước, thanh toán)</option>
                        <option value="ACCOUNT">Tài khoản &amp; Hồ sơ cư dân (CCCD, SĐT, nhân khẩu)</option>
                        <option value="GENERAL">Góp ý &amp; Hỗ trợ khác (Vệ sinh, an ninh, nội quy)</option>
                    </select>
                </div>

                <!-- Tiêu đề & Căn hộ -->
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
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Căn hộ liên quan</label>
                        <div class="h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] flex items-center justify-between">
                            <span class="truncate">Căn {{ $apartment?->ApartmentNumber ?? '—' }} · {{ $apartment?->floor?->building?->BuildingName ?? 'GGMB' }}</span>
                            <span class="text-[11.5px] font-semibold text-[#0E4D3C] shrink-0">✓ Đã xác thực</span>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Fields: TECHNICAL -->
                <div id="ticketFields_TECHNICAL" class="ticket-type-fields grid grid-cols-1 sm:grid-cols-2 gap-4 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px]">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Vị trí sự cố</label>
                        <select data-extra-label="Vị trí" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Phòng khách">Phòng khách</option>
                            <option value="Phòng ngủ">Phòng ngủ</option>
                            <option value="Nhà vệ sinh">Nhà vệ sinh</option>
                            <option value="Khu vực bếp / Ban công">Khu vực bếp / Ban công</option>
                            <option value="Hành lang / Khu vực chung">Hành lang / Khu vực chung</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Mức độ ưu tiên</label>
                        <select data-extra-label="Mức độ" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Bình thường">Bình thường</option>
                            <option value="Khẩn cấp (mất điện / rò rỉ nước)">Khẩn cấp (mất điện / rò rỉ nước)</option>
                        </select>
                    </div>
                </div>

                <!-- Dynamic Fields: VEHICLE -->
                <div id="ticketFields_VEHICLE" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px]">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Nghiệp vụ xe</label>
                        <select data-extra-label="Nghiệp vụ" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Đăng ký xe mới">Đăng ký xe mới</option>
                            <option value="Đổi biển số / xe">Đổi biển số / xe</option>
                            <option value="Báo mất thẻ xe">Báo mất thẻ xe</option>
                            <option value="Hủy gửi xe">Hủy gửi xe</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Loại xe</label>
                        <select data-extra-label="Loại xe" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Xe máy">Xe máy</option>
                            <option value="Ô tô">Ô tô</option>
                            <option value="Xe đạp điện">Xe đạp điện</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Biển số xe</label>
                        <input type="text" data-extra-label="Biển số" placeholder="VD: 29A-12345" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- Dynamic Fields: BILLING -->
                <div id="ticketFields_BILLING" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-4 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px]">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Vấn đề hóa đơn</label>
                        <select data-extra-label="Vấn đề" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Sai chỉ số điện / nước">Sai chỉ số điện / nước</option>
                            <option value="Đã thanh toán nhưng chưa gạch nợ">Đã thanh toán nhưng chưa gạch nợ</option>
                            <option value="Thắc mắc phí quản lý / gửi xe">Thắc mắc phí quản lý / gửi xe</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Kỳ hóa đơn (Tháng/Năm)</label>
                        <input type="text" data-extra-label="Kỳ hóa đơn" placeholder="VD: 12/2026" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- Dynamic Fields: ACCOUNT -->
                <div id="ticketFields_ACCOUNT" class="ticket-type-fields hidden grid-cols-1 sm:grid-cols-2 gap-4 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px]">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Thông tin cần cập nhật</label>
                        <select data-extra-label="Mục cập nhật" class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]">
                            <option value="Số điện thoại / Email">Số điện thoại / Email</option>
                            <option value="Số CCCD / Họ tên">Số CCCD / Họ tên</option>
                            <option value="Thêm / bớt nhân khẩu">Thêm / bớt nhân khẩu</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Giá trị mới đề xuất</label>
                        <input type="text" data-extra-label="Giá trị mới" placeholder="Nhập thông tin mới..." class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- Dynamic Fields: GENERAL -->
                <div id="ticketFields_GENERAL" class="ticket-type-fields hidden grid-cols-1 gap-4 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px]">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">Khu vực / Chủ đề liên quan</label>
                        <input type="text" data-extra-label="Khu vực" placeholder="VD: Sảnh tầng 1, Thang máy B, Vệ sinh..." class="ticket-extra-input w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827]" />
                    </div>
                </div>

                <!-- Mô tả chi tiết -->
                <div>
                    <label for="modal_ticket_description" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Mô tả chi tiết <span class="text-rose-600">*</span>
                    </label>
                    <textarea
                        id="modal_ticket_description"
                        name="description"
                        rows="3"
                        required
                        placeholder="Nhập nội dung chi tiết cần ban quản lý hỗ trợ..."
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
    };

    window.preparePortalTicketDescription = function() {
        const type = document.getElementById('modal_ticket_category')?.value || 'TECHNICAL';
        const activeBlock = document.getElementById('ticketFields_' + type);
        const descEl = document.getElementById('modal_ticket_description');
        if (!activeBlock || !descEl) return;

        const extras = [];
        activeBlock.querySelectorAll('.ticket-extra-input').forEach(input => {
            const label = input.dataset.extraLabel;
            const val = (input.value || '').trim();
            if (label && val) {
                extras.push(`${label}: ${val}`);
            }
        });

        if (extras.length > 0 && !descEl.value.includes('--- Thông tin bổ sung ---')) {
            descEl.value = descEl.value.trim() + '\n\n--- Thông tin bổ sung ---\n' + extras.join('\n');
        }
    };

    window.openCreateTicketModal = function() {
        const modal = document.getElementById('createTicketModal');
        if (!modal) return;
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
</script>
@endpush
