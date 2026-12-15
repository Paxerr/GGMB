@extends('layouts.portal', [
    'title' => 'Gửi yêu cầu hỗ trợ · GGMB',
    'portalType' => 'resident',
    'activeTab' => 'tickets'
])

@section('content')
<div class="space-y-8 sm:space-y-10">
    <!-- Header Title & Subtitle -->
    <div>
        <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
            Gửi yêu cầu hỗ trợ
        </h1>
        <p class="mt-1.5 text-[13.5px] text-[#6B7280]">
            Gửi yêu cầu hỗ trợ; theo dõi tình trạng và trao đổi với ban quản lý.
        </p>
    </div>

    <!-- Form Card: Thông tin cần cung cấp -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-6 sm:p-8 shadow-xs">
        <div class="flex items-center justify-between pb-6 border-b border-[#F3F4F6] mb-7">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-[8px] bg-[#E4EFE9] text-[#0E4D3C] flex items-center justify-center font-bold">
                    <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <h2 class="text-[16px] font-bold text-[#111827]">
                    Thông tin cần cung cấp
                </h2>
            </div>
            <span class="text-[12px] text-[#6B7280]">Các mục gắn <span class="text-rose-500 font-bold">*</span> là bắt buộc</span>
        </div>

        <form action="{{ route('portal.tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <!-- Row 1: Tiêu đề & Loại yêu cầu -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-[12.5px] font-semibold text-[#374151] mb-1.5">
                        Tiêu đề yêu cầu <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="Ví dụ: Đèn trong căn hộ bị hỏng" required class="w-full h-[42px] px-3.5 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none transition-colors shadow-2xs">
                    @error('Subject')
                        <p class="mt-1 text-[12px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-[12.5px] font-semibold text-[#374151] mb-1.5">
                        Nhóm nghiệp vụ <span class="text-rose-500">*</span>
                    </label>
                    <select name="category" class="w-full h-[42px] px-3 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] focus:outline-none transition-colors shadow-2xs cursor-pointer">
                        @php $oldCat = old('category', 'TECHNICAL'); @endphp
                        <option value="TECHNICAL" {{ $oldCat === 'TECHNICAL' ? 'selected' : '' }}>Kỹ thuật & Sửa chữa</option>
                        <option value="ACCOUNT" {{ $oldCat === 'ACCOUNT' ? 'selected' : '' }}>Tài khoản & Hồ sơ</option>
                        <option value="VEHICLE" {{ $oldCat === 'VEHICLE' ? 'selected' : '' }}>Phương tiện & Thẻ xe</option>
                        <option value="BILLING" {{ $oldCat === 'BILLING' ? 'selected' : '' }}>Hóa đơn & Biểu phí</option>
                        <option value="COMPLAINT" {{ $oldCat === 'COMPLAINT' ? 'selected' : '' }}>Phản ánh dịch vụ</option>
                        <option value="OTHER" {{ $oldCat === 'OTHER' ? 'selected' : '' }}>Vấn đề khác</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Căn hộ -->
            <div>
                <label class="block text-[12.5px] font-semibold text-[#374151] mb-1.5">
                    Căn hộ phát sinh sự cố <span class="text-rose-500">*</span>
                </label>
                @if (isset($apartments) && $apartments->count() > 1)
                    <select name="ApartmentId" required class="w-full h-[42px] px-3 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] focus:outline-none transition-colors shadow-2xs cursor-pointer">
                        <option value="">-- Chọn căn hộ phát sinh sự cố --</option>
                        @foreach ($apartments as $aptItem)
                            <option value="{{ $aptItem->ApartmentId }}" {{ (string) old('ApartmentId', $apartmentId ?? '') === (string) $aptItem->ApartmentId ? 'selected' : '' }}>
                                Căn {{ $aptItem->ApartmentNumber }} · {{ $aptItem->floor?->building?->BuildingName ?? 'Tòa nhà' }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <div class="relative">
                        @if (isset($apartment) && $apartment)
                            <input type="hidden" name="ApartmentId" value="{{ $apartment->ApartmentId }}">
                        @endif
                        <input type="text" value="{{ isset($apartment) && $apartment ? "Căn {$apartment->ApartmentNumber} · {$apartment->floor?->building?->BuildingName}" : 'Chưa gán căn hộ' }}" readonly class="w-full h-[42px] px-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px] text-[13px] text-[#6B7280] select-none cursor-not-allowed font-medium">
                        <div class="absolute right-3.5 top-2.5 text-[#0E4D3C] text-[12px] font-semibold flex items-center gap-1">
                            <span>{{ isset($apartment) && $apartment ? '✓ Đã xác thực' : '—' }}</span>
                        </div>
                    </div>
                @endif
                @error('ApartmentId')
                    <p class="mt-1 text-[12px] text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Row 3: Mô tả sự cố -->
            <div>
                <label class="block text-[12.5px] font-semibold text-[#374151] mb-1.5">
                    Mô tả chi tiết sự cố <span class="text-rose-500">*</span>
                </label>
                <textarea name="description" rows="4" required placeholder="Nhập vị trí và hiện tượng cần kiểm tra (ví dụ: đèn chùm phòng khách nhấp nháy, vòi sen rò rỉ nước...)" class="w-full p-3.5 bg-white border border-[#E5E7EB] focus:border-[#0E4D3C] rounded-[10px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none transition-colors shadow-2xs">{{ old('description') }}</textarea>
                @error('Description')
                    <p class="mt-1 text-[12px] text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Row 4: Ảnh / video minh chứng -->
            <div>
                <label class="block text-[12.5px] font-semibold text-[#374151] mb-1.5">
                    Ảnh / video minh chứng (tùy chọn)
                </label>
                <div class="bg-[#F8FAF8] border-2 border-dashed border-[#E5E7EB] hover:border-[#0E4D3C] rounded-[12px] p-6 text-center transition-colors">
                    <div class="text-[13px] text-[#6B7280] mb-2.5" id="ticketFileLabel">
                        Kéo thả tệp hoặc bấm nút để chọn ảnh sự cố · Không bắt buộc
                    </div>
                    <label class="inline-flex items-center gap-2 px-4 py-2 border border-[#E5E7EB] bg-white rounded-[8px] text-[13px] font-semibold text-[#374151] hover:text-[#0E4D3C] hover:bg-[#F9FBFA] transition-colors cursor-pointer shadow-2xs">
                        <svg class="w-4 h-4 text-[#0E4D3C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <input type="file" name="attachment" class="sr-only" onchange="document.getElementById('ticketFileLabel').innerText = this.files[0]?.name || 'Chưa chọn tệp · Không bắt buộc'">
                        <span>Chọn tệp từ máy</span>
                    </label>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center space-x-3 pt-5 border-t border-[#F3F4F6]">
                <a href="{{ route('portal.dashboard') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors">
                    Hủy
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-colors cursor-pointer">
                    Gửi yêu cầu
                </button>
            </div>
        </form>
    </div>

    <!-- Bottom Card: Theo dõi yêu cầu của tôi -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-7 sm:p-8 shadow-xs">
        <div class="flex items-center justify-between pb-6 border-b border-[#F3F4F6] mb-6">
            <div>
                <h2 class="text-[17px] font-bold text-[#111827] tracking-tight">
                    Theo dõi yêu cầu của tôi
                </h2>
                <span class="sr-only">THEO DÕI YÊU CẦU CỦA TÔI</span>
                <p class="text-[13px] text-[#6B7280] mt-1">Danh sách các yêu cầu đang được BQL tiếp nhận và xử lý</p>
            </div>
            <span class="text-[12px] font-semibold text-[#0E4D3C] bg-[#E4EFE9] px-3 py-1 rounded-[6px]">
                {{ $myTickets->count() }} yêu cầu
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 ggmb-stagger">
            @forelse ($myTickets as $ticket)
                @php
                    $statusMap = [
                        'WAITING' => ['label' => 'Chờ xử lý', 'class' => 'bg-[#E4EFE9] text-[#0E4D3C]'],
                        'OPEN' => ['label' => 'Chờ xử lý', 'class' => 'bg-[#E4EFE9] text-[#0E4D3C]'],
                        'ASSIGNED' => ['label' => 'Đang xử lý', 'class' => 'bg-sky-50 text-sky-700'],
                        'PROCESSING' => ['label' => 'Đang xử lý', 'class' => 'bg-amber-50 text-amber-700'],
                        'IN_PROGRESS' => ['label' => 'Đang xử lý', 'class' => 'bg-amber-50 text-amber-700'],
                        'RESOLVED' => ['label' => 'Đã xử lý', 'class' => 'bg-emerald-50 text-emerald-700'],
                        'CLOSED' => ['label' => 'Đã đóng', 'class' => 'bg-gray-100 text-gray-600'],
                        'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'bg-rose-50 text-rose-700'],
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
                            {{ $ticket->Subject }}
                        </h3>
                        <p class="text-[12px] text-[#6B7280] mt-1.5">
                            Căn {{ $ticket->apartment?->ApartmentNumber ?? $apartment?->ApartmentNumber ?? '—' }} · {{ $ticket->Category ?? 'Hỗ trợ' }}
                        </p>
                    </div>
                    <div class="mt-5 pt-3.5 border-t border-[#E5E7EB]/70 flex items-center justify-between text-[11.5px] text-[#6B7280]">
                        <span>{{ $ticket->CreatedAt ? \Carbon\Carbon::parse($ticket->CreatedAt)->format('d/m/Y') : '—' }}</span>
                        <span class="font-medium text-[#0E4D3C] group-hover:underline">Chi tiết →</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-8 text-center text-[13.5px] text-[#6B7280]">
                    Bạn chưa gửi yêu cầu hỗ trợ nào.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
