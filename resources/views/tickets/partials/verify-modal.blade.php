<!-- Modal Popup: Nghiệm thu & đóng phiếu (Bám sát Ảnh 7) -->
<div
    id="verifyTicketModal"
    class="fixed inset-0 z-[100] overflow-y-auto hidden"
    aria-labelledby="verify-ticket-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        id="verifyTicketBackdrop"
        onclick="closeVerifyTicketModal()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="verifyTicketPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[620px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <!-- Modal Header (Bám sát Ảnh 7) -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        NGHIỆM THU
                    </span>
                    <button
                        type="button"
                        onclick="closeVerifyTicketModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                        aria-label="Đóng"
                    >
                        &times;
                    </button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="verify-ticket-title">
                    Nghiệm thu & đóng phiếu
                </h3>
            </div>

            <!-- Modal Form -->
            <form id="verifyTicketForm" method="POST" action="" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="action" id="verifyAction" value="CLOSE">
                <div class="px-6 py-5 space-y-4">
                    <!-- Ticket Info Summary Box (Bám sát Ảnh 7) -->
                    <div class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3.5 space-y-1">
                        <h4 class="text-[14px] font-bold text-[#111827]" id="verifyTicketBoxTitle">
                            Đối chiếu tiền điện kỳ 02/2026
                        </h4>
                        <p class="text-[12.5px] text-[#6B7280]" id="verifyTicketBoxSub">
                            Hóa đơn · Căn 0202 · Người tạo 19 / Phan Nam
                        </p>
                        <p class="text-[11.5px] text-[#9CA3AF]" id="verifyTicketBoxDate">
                            Đã xử lý lúc 11/02/2026 16:00
                        </p>
                    </div>

                    <!-- Kết quả kiểm tra / lý do trả lại * (Bám sát Ảnh 7) -->
                    <div>
                        <label for="verify_result" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Kết quả kiểm tra / ghi chú nghiệm thu
                        </label>
                        <textarea
                            id="verify_result"
                            name="notes"
                            rows="3"
                            placeholder="Nhập kết quả kiểm tra hoặc ghi chú nghiệm thu..."
                            class="w-full px-3 py-2.5 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        ></textarea>
                    </div>

                    <!-- Ảnh sau xử lý (tùy chọn) -->
                    <div>
                        <span class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Ảnh sau xử lý (tùy chọn)
                        </span>
                        <label class="bg-white border border-[#E5E7EB] hover:border-[#0E4D3C] rounded-[10px] p-3 flex items-center gap-3 cursor-pointer transition-colors">
                            <div class="w-16 h-10 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[6px] flex items-center justify-center shrink-0 overflow-hidden" id="verifyTicketImgPreviewBox">
                                <span class="text-[10px] font-bold text-[#6B7280] uppercase">ẢNH SAU</span>
                            </div>
                            <div class="text-[12px] min-w-0 flex-1">
                                <span class="text-[#0E4D3C] font-semibold hover:underline">
                                    ＋ Chọn ảnh minh chứng
                                </span>
                                <p class="text-[11px] text-[#9CA3AF] truncate" id="verifyTicketFileLabel">Chưa có ảnh minh chứng được chọn.</p>
                            </div>
                            <input type="file" name="after_image" accept="image/*" class="sr-only" onchange="window.previewTicketImage && window.previewTicketImage(this, 'verifyTicketImgPreviewBox', 'verifyTicketFileLabel')">
                        </label>
                    </div>

                    <!-- Notice Box (Bám sát Ảnh 7) -->
                    <div class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[12px] text-[#374151] space-y-1">
                        <p class="font-semibold text-[#111827]">Chỉ đóng phiếu khi đã kiểm tra kết quả và nội dung phản hồi.</p>
                        <p class="text-[11.5px] text-[#6B7280]">Chưa đạt: chọn "Trả lại xử lý" để người phụ trách tiếp tục xử lý.</p>
                    </div>

                    <!-- Checkbox xác nhận (Bám sát Ảnh 7) -->
                    <label class="flex items-start gap-2.5 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="confirmed"
                            value="1"
                            checked
                            class="mt-0.5 rounded-[4px] border-[#E5E7EB] text-[#0E4D3C] focus:ring-[#0E4D3C]"
                        />
                        <div class="text-[12.5px]">
                            <span class="font-bold text-[#111827]">Xác nhận đã kiểm tra và đồng ý đóng phiếu</span>
                            <p class="text-[11.5px] text-[#6B7280]">Xác nhận hoàn tất và thông báo kết quả cho người gửi; giữ lịch sử xử lý.</p>
                        </div>
                    </label>
                </div>

                <!-- Modal Footer (Trả lại xử lý bên trái, Xác nhận đóng bên phải - Bám sát Ảnh 7) -->
                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="returnTicketToProcessing()"
                        class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Trả lại xử lý
                    </button>
                    <button
                        type="submit"
                        class="h-[38px] px-6 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none shadow-sm"
                    >
                        Xác nhận đóng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openVerifyTicketModal(idOrData) {
        const data = (typeof idOrData === 'object' && idOrData !== null) ? idOrData : (window.ticketsMap?.[idOrData] || {});
        const modal = document.getElementById('verifyTicketModal');
        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        const backdrop = document.getElementById('verifyTicketBackdrop');
        const panel = document.getElementById('verifyTicketPanel');

        if (!modal || !backdrop || !panel) return;

        const id = data.id || (typeof idOrData === 'number' ? idOrData : 1);
        const title = data.title || '—';
        const category = data.category_label || data.category || 'Khác';
        const apt = data.apartment || '—';
        const creator = data.creator || data.creator_name || 'Cư dân';
        const resolvedText = data.resolved_at ? `Đã xử lý lúc ${data.resolved_at}` : `Tạo lúc ${data.created_at || '—'}`;

        const form = document.getElementById('verifyTicketForm');
        if (form) {
            form.action = `/tickets/${id}/verify`;
        }
        const actionInput = document.getElementById('verifyAction');
        if (actionInput) {
            actionInput.value = 'CLOSE';
        }

        document.getElementById('verifyTicketBoxTitle').textContent = title;
        document.getElementById('verifyTicketBoxSub').textContent = `${category} · Căn ${apt} · Người tạo ${creator}`;
        document.getElementById('verifyTicketBoxDate').textContent = resolvedText;

        const imgBox = document.getElementById('verifyTicketImgPreviewBox');
        const fileLabel = document.getElementById('verifyTicketFileLabel');
        if (imgBox) imgBox.innerHTML = '<span class="text-[10px] font-bold text-[#6B7280] uppercase">ẢNH SAU</span>';
        if (fileLabel) fileLabel.textContent = 'Chưa có ảnh minh chứng được chọn.';

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
        });
    }

    function closeVerifyTicketModal() {
        const modal = document.getElementById('verifyTicketModal');
        const backdrop = document.getElementById('verifyTicketBackdrop');
        const panel = document.getElementById('verifyTicketPanel');

        if (!modal || !backdrop || !panel) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    function simulateVerifyTicket() {
        closeVerifyTicketModal();
        if (window.showToast) {
            window.showToast('Đã nghiệm thu và đóng phiếu yêu cầu thành công!');
        }
    }

    function returnTicketToProcessing() {
        const actionInput = document.getElementById('verifyAction');
        const form = document.getElementById('verifyTicketForm');
        if (actionInput && form) {
            actionInput.value = 'REOPEN';
            form.submit();
        }
    }
</script>
