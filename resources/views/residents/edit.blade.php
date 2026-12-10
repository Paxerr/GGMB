@extends('layouts.app', [
    'title' => 'Chỉnh sửa cư dân · ' . $resident->FullName . ' · GGMB',
    'active' => 'residents',
    'breadcrumbs' => ['Quản trị', 'Cư dân', 'Chỉnh sửa thông tin cư dân']
])

@section('content')
<div class="space-y-6">
    <span class="sr-only">GGMB</span>
    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-[13.5px] rounded-[8px] flex items-center justify-between">
            <div>
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 font-bold text-lg leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Header Title & Subtitle -->
    <div>
        <nav class="flex items-center text-[12px] text-[#6B7280] space-x-1.5 mb-1.5">
            <span>Quản trị</span>
            <span>/</span>
            <a href="{{ route('residents.index') }}" class="hover:text-[#0E4D3C]">Cư dân</a>
            <span>/</span>
            <span class="text-[#111827] font-medium">Chỉnh sửa</span>
        </nav>
        <h1 class="text-[24px] font-bold text-[#111827] tracking-tight">
            Chỉnh sửa thông tin cư dân
        </h1>
        <p class="mt-0.5 text-[13.5px] text-[#6B7280]">
            {{ $resident->FullName }} · Chỉ cập nhật hồ sơ cá nhân.
        </p>
    </div>

    <!-- Biểu mẫu Thông tin nghiệp vụ -->
    <div class="pt-2">
        <!-- Form Thông tin nghiệp vụ -->
        <div class="w-full max-w-4xl bg-white border border-[#E5E7EB] rounded-[14px] p-6 shadow-none">
            <form action="{{ route('residents.update', $resident->UserId) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <!-- Hàng 1: Họ và tên & Mật khẩu mới -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="full_name" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Họ và tên <span class="text-rose-600">*</span>
                            </label>
                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="{{ old('full_name', $resident->FullName) }}"
                                required
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                        <div>
                            <label for="password" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Mật khẩu mới (bỏ trống nếu giữ nguyên)
                            </label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="••••••••"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                    </div>

                    <!-- Hàng 2: Điện thoại & Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Điện thoại
                            </label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="{{ old('phone', $resident->Phone) }}"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                        <div>
                            <label for="email" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Email
                            </label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $resident->Email) }}"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                    </div>

                    <!-- Hàng 3: Căn cước & Căn hộ -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="citizen_id" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Căn cước
                            </label>
                            <input
                                type="text"
                                id="citizen_id"
                                name="citizen_id"
                                value="{{ old('citizen_id', $resident->CitizenId) }}"
                                class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                            />
                        </div>
                        <div>
                            <label for="apartment_id" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                                Căn hộ
                            </label>
                            @php
                                $curAptId = old('apartment_id', $activeResidency?->ApartmentId);
                                $curApt = $apartments->firstWhere('ApartmentId', $curAptId);
                                $curAptText = $curApt ? ('Căn ' . $curApt->ApartmentNumber . ' · Tầng ' . ($curApt->floor?->FloorNumber ?? '1')) : '-- Giữ nguyên căn hộ hiện tại --';
                            @endphp
                            <input type="hidden" id="apartment_id" name="apartment_id" value="{{ $curAptId ?? '' }}" />
                            <div class="flex items-center gap-2">
                                <div id="res_edit_page_apt_display" class="flex-1 h-[40px] px-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[13.5px] {{ $curApt ? 'font-semibold text-[#111827]' : 'text-[#9CA3AF]' }} flex items-center truncate">
                                    {{ $curAptText }}
                                </div>
                                <button type="button" onclick="openApartmentPickerModal('apartment_id', 'res_edit_page_apt_display', '-- Giữ nguyên căn hộ hiện tại --')" class="h-[40px] px-3.5 bg-[#E4EFE9] hover:bg-[#D1E5DB] text-[#0E4D3C] rounded-[8px] font-semibold text-[13px] transition-colors cursor-pointer shrink-0">
                                    Chọn căn hộ
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Hàng thao tác -->
                    <div class="pt-4 border-t border-[#E5E7EB] flex items-center justify-between gap-4">
                        <a
                            href="{{ route('residents.index') }}"
                            class="px-5 h-[40px] bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13.5px] font-medium rounded-[8px] transition-colors flex items-center justify-center cursor-pointer"
                        >
                            Hủy
                        </a>

                        <button
                            type="submit"
                            class="px-6 h-[40px] bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[8px] transition-colors flex items-center justify-center cursor-pointer shadow-sm"
                        >
                            Lưu thay đổi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@include('residents.partials.apartment-picker-modal')
@endsection
