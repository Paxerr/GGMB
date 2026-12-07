@extends('layouts.portal', [
    'title' => 'Ghi điện nước · GGMB',
    'portalType' => 'tech',
    'activeTab' => 'utilities'
])

@section('content')
<div class="space-y-7">
    <!-- Subtitle & Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[12.5px] font-semibold text-[#6B7280] mb-1 flex items-center gap-1.5">
                <span>Cổng kỹ thuật</span>
                <span>/</span>
                <span class="text-[#111827]">Tòa A</span>
            </div>
            <h1 class="text-[26px] font-bold text-[#111827] tracking-tight">
                Ghi điện nước
            </h1>
            <p class="mt-1 text-[13.5px] text-[#6B7280]">
                Nhập chỉ số điện/nước cho các căn hộ theo kỳ thanh toán.
            </p>
        </div>

        <!-- Live Counter Pill -->
        <div class="bg-white border border-[#E5E7EB] rounded-[12px] px-4 py-2.5 shadow-2xs flex items-center gap-3 self-start sm:self-auto">
            <div class="text-[12.5px] text-[#6B7280]">
                Tiến độ nhập: <strong id="meterProgressText" class="text-[#0E4D3C] font-mono">0 / {{ count($apartments) }}</strong> căn
            </div>
            <div class="w-24 h-2 bg-gray-100 rounded-full overflow-hidden">
                <div id="meterProgressBar" class="h-full bg-[#0E4D3C] transition-all duration-300 rounded-full" style="width: 0%;"></div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white border border-[#E5E7EB] rounded-[18px] p-5 sm:p-7 shadow-2xs">
        <!-- Card Header Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-6 border-b border-[#F3F4F6]">
            <div class="text-[16px] font-bold text-[#111827] flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#0E4D3C]"></span>
                <span>Tòa A · Tầng 1 · {{ $feeType?->Name ?? 'Điện' }} · Kỳ <span class="font-mono">{{ $currentPeriod ?? now()->format('m/Y') }}</span></span>
            </div>
            <span class="text-[12px] text-[#6B7280]">Nhấn phím <kbd class="px-1.5 py-0.5 text-[11px] font-mono bg-[#F3F4F6] border border-[#E5E7EB] rounded">Tab</kbd> để chuyển nhanh giữa các căn</span>
        </div>
        <span class="sr-only">NHẬP CHỈ SỐ · {{ count($apartments) }} CĂN</span>

        <form action="{{ route('tech.utilities.store') }}" method="POST" id="meterForm">
            @csrf
            <input type="hidden" name="fee_type_id" value="{{ $feeType?->FeeTypeId ?? 1 }}">
            <input type="hidden" name="billing_period" value="{{ $currentPeriod ?? now()->format('m/Y') }}">

            <!-- Responsive Grid of Apartment Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 ggmb-stagger">
                @foreach ($apartments as $apt)
                    <div class="meter-card ggmb-card-hover bg-[#F8FAF8] border border-[#E5E7EB] rounded-[14px] p-5 space-y-3.5 transition-all">
                        <div class="flex items-center justify-between">
                            <span class="font-bold font-mono text-[#111827] text-[15px]">
                                Căn {{ $apt['code'] }}
                            </span>
                            <span class="status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF4DB] text-[#8F5316]">
                                Chưa nhập
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-[12px] text-[#6B7280] bg-white px-3 py-1.5 rounded-[8px] border border-[#E5E7EB]/70">
                            <span>Kỳ trước ({{ $previousPeriod ?? 'Kỳ trước' }})</span>
                            <strong class="text-[#111827] font-mono text-[13px]">{{ $apt['prev'] }}</strong>
                        </div>
                        <input type="hidden" name="prev_meters[{{ $apt['id'] }}]" value="{{ $apt['prev'] }}">

                        <div>
                            <input type="number" 
                                   name="meters[{{ $apt['id'] }}]" 
                                   data-prev="{{ $apt['prev'] }}" 
                                   placeholder="Nhập số ≥ {{ $apt['prev'] }}" 
                                   min="{{ $apt['prev'] }}" 
                                   class="meter-input w-full h-[40px] px-3.5 bg-white border border-[#E5E7EB] rounded-[10px] text-[13.5px] font-mono text-[#111827] focus:outline-none focus:border-[#0E4D3C] shadow-2xs">
                            <div class="meter-error text-[11px] text-rose-600 font-medium hidden mt-1">Số mới phải ≥ {{ $apt['prev'] }}</div>
                        </div>

                        <div class="flex items-center justify-between text-[12px] text-[#6B7280] pt-1 border-t border-[#E5E7EB]/60">
                            <span>Sản lượng tiêu thụ:</span>
                            <span class="consumption-val font-mono font-semibold text-[#9CA3AF]">—</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Bottom Note and Action Buttons -->
            <div class="mt-7 pt-5 border-t border-[#F3F4F6] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-[12.5px] text-[#6B7280]">
                    Nhập ít nhất 1 dòng; số mới phải lớn hơn hoặc bằng số kỳ trước. Sau khi lưu, ban quản lý sẽ đối soát và chốt số.
                </p>

                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('tech.tasks') }}" class="px-5 py-2.5 border border-[#E5E7EB] bg-white text-[#374151] hover:bg-[#F9FBFA] text-[13px] font-semibold rounded-[10px] transition-colors">
                        Hủy
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[10px] shadow-xs transition-all cursor-pointer">
                        Lưu chỉ số
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const inputs = document.querySelectorAll('.meter-input');
        const totalApts = inputs.length;
        const progressText = document.getElementById('meterProgressText');
        const progressBar = document.getElementById('meterProgressBar');

        function updateOverallProgress() {
            let validCount = 0;
            inputs.forEach(inp => {
                const val = inp.value.trim();
                const prev = parseFloat(inp.dataset.prev);
                if (val !== '' && !isNaN(parseFloat(val)) && parseFloat(val) >= prev) {
                    validCount++;
                }
            });
            if (progressText) progressText.innerText = `${validCount} / ${totalApts}`;
            if (progressBar && totalApts > 0) {
                progressBar.style.width = `${Math.round((validCount / totalApts) * 100)}%`;
            }
        }

        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const prev = parseFloat(this.dataset.prev);
                const card = this.closest('.meter-card');
                const consumptionEl = card.querySelector('.consumption-val');
                const badgeEl = card.querySelector('.status-badge');
                const errorEl = card.querySelector('.meter-error');
                const val = this.value.trim();

                if (val !== '') {
                    const current = parseFloat(val);
                    if (!isNaN(current)) {
                        if (current >= prev) {
                            const diff = current - prev;
                            consumptionEl.innerText = '+' + diff + ' kWh';
                            consumptionEl.className = 'consumption-val font-mono font-bold text-[#0E4D3C]';
                            badgeEl.innerText = 'Hợp lệ';
                            badgeEl.className = 'status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E4EFE9] text-[#0E4D3C]';
                            card.classList.add('bg-white', 'border-[#B8D5C7]');
                            card.classList.remove('bg-[#F8FAF8]', 'border-rose-300');
                            this.classList.remove('border-rose-400');
                            errorEl.classList.add('hidden');
                        } else {
                            consumptionEl.innerText = 'Lỗi';
                            consumptionEl.className = 'consumption-val font-mono font-bold text-rose-600';
                            badgeEl.innerText = 'Chưa hợp lệ';
                            badgeEl.className = 'status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700';
                            card.classList.add('border-rose-300');
                            card.classList.remove('border-[#B8D5C7]');
                            this.classList.add('border-rose-400');
                            errorEl.classList.remove('hidden');
                        }
                    }
                } else {
                    consumptionEl.innerText = '—';
                    consumptionEl.className = 'consumption-val font-mono font-semibold text-[#9CA3AF]';
                    badgeEl.innerText = 'Chưa nhập';
                    badgeEl.className = 'status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF4DB] text-[#8F5316]';
                    card.classList.remove('bg-white', 'border-[#B8D5C7]', 'border-rose-300');
                    card.classList.add('bg-[#F8FAF8]');
                    this.classList.remove('border-rose-400');
                    errorEl.classList.add('hidden');
                }
                updateOverallProgress();
            });
        });
    });
</script>
@endsection
