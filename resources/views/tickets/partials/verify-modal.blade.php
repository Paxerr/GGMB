<!-- Modal Popup: Nghiệm thu & đóng phiếu (Dành cho Quản lý - SCR-TCK-05) -->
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
            <!-- Modal Header -->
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
                <input type="hidden" name="verify_action" id="verifyAction" value="CLOSE">
                <input type="hidden" name="require_confirm" id="verifyRequireConfirm" value="1">
                <div class="px-6 py-5 space-y-4">
                    <!-- Ticket Info Summary Box -->
                    <div class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-[14px] font-bold text-[#111827]" id="verifyTicketBoxTitle">
                                —
                            </h4>
                            <span id="verifyTicketStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 shrink-0">
                                —
                            </span>
                        </div>
                        <p class="text-[12.5px] text-[#6B7280]" id="verifyTicketBoxSub">
                            —
                        </p>
                        <p class="text-[11.5px] text-[#9CA3AF]" id="verifyTicketBoxDate">
                            —
                        </p>
                    </div>

                    <!-- Tóm tắt báo cáo gần nhất của nhân sự phụ trách -->
                    <div id="verifyLatestReportBox" class="hidden bg-white border border-[#E5E7EB] rounded-[8px] p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-2 text-[11.5px]">
                            <span class="font-bold text-[#0E4D3C] uppercase tracking-wider">Báo cáo xử lý gần nhất</span>
                            <span class="text-[#9CA3AF]" id="verifyLatestReportMeta">—</span>
                        </div>
                        <p class="text-[13px] text-[#374151] leading-relaxed whitespace-pre-line" id="verifyLatestReportContent"></p>
                    </div>

                    <!-- Kết quả kiểm tra / lý do trả lại -->
                    <div>
                        <label for="verify_result" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Kết quả kiểm tra / ghi chú nghiệm thu <span class="font-normal text-[#9CA3AF]">(bắt buộc nếu trả lại xử lý)</span>
                        </label>
                        <textarea
                            id="verify_result"
                            name="notes"
                            rows="3"
                            placeholder="Nhập kết quả kiểm tra nghiệm thu hoặc lý do yêu cầu xử lý lại..."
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
                            <input type="file" id="verify_after_image" name="after_image" accept="image/*" class="sr-only" onchange="window.previewTicketImage && window.previewTicketImage(this, 'verifyTicketImgPreviewBox', 'verifyTicketFileLabel')">
                        </label>
                    </div>

                    <!-- Notice Box -->
                    <div class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[12px] text-[#374151] space-y-1">
                        <p class="font-semibold text-[#111827]">Chỉ đóng phiếu khi đã kiểm tra kết quả và nội dung phản hồi.</p>
                        <p class="text-[11.5px] text-[#6B7280]">Chưa đạt: nhập lý do và chọn "Trả lại xử lý" để người phụ trách tiếp tục khắc phục.</p>
                    </div>

                    <!-- Checkbox xác nhận -->
                    <label class="flex items-start gap-2.5 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            id="verifyConfirmedCheckbox"
                            name="confirmed"
                            value="1"
                            checked
                            class="mt-0.5 rounded-[4px] border-[#E5E7EB] text-[#0E4D3C] focus:ring-[#0E4D3C]"
                        />
                        <div class="text-[12.5px]">
                            <span class="font-bold text-[#111827]">Xác nhận đã kiểm tra và đồng ý đóng phiếu</span>
                            <p class="text-[11.5px] text-[#6B7280]">Xác nhận hoàn tất, lưu biên bản nghiệm thu vào lịch sử và gửi thông báo kết quả cho người gửi.</p>
                        </div>
                    </label>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between rounded-b-[16px]">
                    <button
                        type="button"
                        onclick="returnTicketToProcessing()"
                        class="h-[38px] px-5 bg-white border border-amber-300 hover:bg-amber-50 text-amber-800 text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Trả lại xử lý
                    </button>
                    <button
                        type="button"
                        onclick="confirmCloseTicket()"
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
        const statusLabel = data.status_label || data.status || '—';
        const assigneeText = data.assignee ? `Phụ trách: ${data.assignee}` : 'Chưa phân công';
        const timeText = data.resolved_at ? `Đã xử lý lúc ${data.resolved_at}` : `Tạo lúc ${data.created_at || '—'}`;
        const attCount = Number(data.attachments_count || (Array.isArray(data.attachments) ? data.attachments.length : 0));

        const form = document.getElementById('verifyTicketForm');
        if (form) {
            form.setAttribute('action', `/tickets/${id}/verify`);
            form.reset();
        }
        const actionInput = document.getElementById('verifyAction');
        if (actionInput) {
            actionInput.value = 'CLOSE';
        }
        const requireConfirmInput = document.getElementById('verifyRequireConfirm');
        if (requireConfirmInput) {
            requireConfirmInput.value = '1';
        }
        const confirmedBox = document.getElementById('verifyConfirmedCheckbox');
        if (confirmedBox) {
            confirmedBox.checked = true;
        }

        document.getElementById('verifyTicketBoxTitle').textContent = `#${id} · ${title}`;
        document.getElementById('verifyTicketStatusBadge').textContent = statusLabel;
        document.getElementById('verifyTicketBoxSub').textContent = `${category} · Căn ${apt} · Người tạo ${creator}`;
        document.getElementById('verifyTicketBoxDate').textContent = `${timeText} · ${assigneeText}${attCount > 0 ? ` · ${attCount} tệp đính kèm` : ''}`;

        // Hiển thị báo cáo gần nhất của nhân sự xử lý nếu có
        const latestBox = document.getElementById('verifyLatestReportBox');
        const latestMeta = document.getElementById('verifyLatestReportMeta');
        const latestContent = document.getElementById('verifyLatestReportContent');
        const responses = Array.isArray(data.responses) ? data.responses : [];
        if (latestBox && latestMeta && latestContent) {
            if (responses.length > 0) {
                const lastRes = responses[responses.length - 1];
                latestMeta.textContent = `${lastRes.author || 'Nhân sự'} · ${lastRes.created_at || ''}`;
                latestContent.textContent = lastRes.content || '';
                latestBox.classList.remove('hidden');
            } else {
                latestBox.classList.add('hidden');
            }
        }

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

    function confirmCloseTicket() {
        const form = document.getElementById('verifyTicketForm');
        const actionInput = document.getElementById('verifyAction');
        const requireConfirmInput = document.getElementById('verifyRequireConfirm');
        const confirmedBox = document.getElementById('verifyConfirmedCheckbox');

        if (!form || !actionInput) return;

        if (confirmedBox && !confirmedBox.checked) {
            if (window.showToast) {
                window.showToast('Vui lòng tích xác nhận đã kiểm tra trước khi đóng phiếu.', 'error');
            }
            return;
        }

        actionInput.value = 'CLOSE';
        if (requireConfirmInput) requireConfirmInput.value = '1';
        form.requestSubmit();
    }

    function returnTicketToProcessing() {
        const form = document.getElementById('verifyTicketForm');
        const actionInput = document.getElementById('verifyAction');
        const requireConfirmInput = document.getElementById('verifyRequireConfirm');
        const notesInput = document.getElementById('verify_result');

        if (!form || !actionInput) return;

        if (notesInput && notesInput.value.trim() === '') {
            if (window.showToast) {
                window.showToast('Vui lòng nhập lý do trả lại xử lý trước khi gửi.', 'error');
            }
            notesInput.focus();
            return;
        }

        actionInput.value = 'REOPEN';
        if (requireConfirmInput) requireConfirmInput.value = '0';
        form.requestSubmit();
    }
</script>
