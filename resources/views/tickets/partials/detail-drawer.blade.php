<!-- Slide-over Drawer: Chi tiết yêu cầu hỗ trợ (Bám sát Ảnh 3) -->
<div
    id="ticketDetailDrawer"
    class="fixed inset-0 z-50 overflow-hidden hidden"
    aria-labelledby="ticket-drawer-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        id="ticketDrawerBackdrop"
        onclick="closeTicketDetailDrawer()"
        class="fixed inset-0 bg-black/40 backdrop-blur-[1px] transition-opacity duration-300 opacity-0"
    ></div>

    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
        <div
            id="ticketDrawerPanel"
            class="w-screen max-w-[620px] bg-white border-l border-[#E5E7EB] shadow-2xl flex flex-col transform transition-transform duration-300 ease-in-out translate-x-full"
        >
            <!-- Drawer Header (Bám sát Ảnh 3) -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] shrink-0">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase select-none">
                        CHI TIẾT
                    </span>
                    <button
                        type="button"
                        onclick="closeTicketDetailDrawer()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                        aria-label="Đóng"
                    >
                        &times;
                    </button>
                </div>
                <h3 class="text-[18px] font-bold text-[#111827] mt-1" id="ticketDrawerTitle">
                    —
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-0.5" id="ticketDrawerSubtitle">
                    —
                </p>
            </div>

            <!-- Drawer Body (Bám sát Ảnh 3) -->
            <div class="flex-1 overflow-y-auto overscroll-contain p-6 space-y-5">
                <!-- Section 1: Người tạo, Thời gian & Phân công (3 cột) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pb-4 border-b border-[#E5E7EB] text-[13px]">
                    <div>
                        <span class="block text-[11px] font-bold text-[#6B7280] uppercase tracking-wider mb-1">
                            NGƯỜI TẠO / CĂN HỘ
                        </span>
                        <span class="font-semibold text-[#111827] block" id="ticketDrawerCreator">
                            —
                        </span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold text-[#6B7280] uppercase tracking-wider mb-1">
                            TẠO / ĐÃ XỬ LÝ
                        </span>
                        <span class="text-[#6B7280] block" id="ticketDrawerDates">
                            —
                        </span>
                    </div>
                    <div id="ticketDrawerAssigneeInfo">
                        <span class="block text-[11px] font-bold text-[#6B7280] uppercase tracking-wider mb-1">
                            PHÂN CÔNG
                        </span>
                        <span class="font-semibold text-[#111827] block" id="ticketDrawerAssigneeText">
                            Chưa phân công
                        </span>
                        <span id="ticketDrawerAssignedDateWrap" class="hidden text-[11.5px] text-[#6B7280] block mt-0.5">
                            Giao lúc: <span id="ticketDrawerAssignedDate"></span>
                        </span>
                    </div>
                </div>

                <!-- Phân công nhanh trực tiếp trong Chi tiết -->
                <div id="ticketDrawerAssignBox" class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px] p-3.5">
                    <form id="drawerAssignTicketForm" method="POST" action="" class="space-y-2">
                        @csrf
                        <label for="drawer_assign_staff_select" class="block text-[11px] font-bold text-[#6B7280] uppercase tracking-wider">
                            PHÂN CÔNG / ĐỔI NGƯỜI PHỤ TRÁCH
                        </label>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <div class="relative flex-1 min-w-0">
                                <select
                                    id="drawer_assign_staff_select"
                                    name="AssignedToUserId"
                                    required
                                    class="w-full h-[38px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13px] text-[#111827] appearance-none focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C] cursor-pointer"
                                >
                                    <option value="">Chọn người phụ trách...</option>
                                    @foreach ($staff as $s)
                                        <option value="{{ $s->UserId }}">{{ $s->UserId }} · {{ $s->FullName }} ({{ $s->Role }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button
                                type="submit"
                                id="drawerAssignSubmitBtn"
                                class="h-[38px] px-4 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer shrink-0 shadow-2xs"
                            >
                                Phân công
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Section 2: Mô tả -->
                <div>
                    <h4 class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase mb-1.5">
                        MÔ TẢ
                    </h4>
                    <p class="text-[13.5px] text-[#374151] leading-[22px] bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3.5 whitespace-pre-line" id="ticketDrawerDescription">
                        —
                    </p>
                </div>

                <!-- Section 3: Tệp đính kèm -->
                <div>
                    <h4 class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase mb-2" id="ticketDrawerAttachmentsHeading">
                        TỆP ĐÍNH KÈM · 0
                    </h4>
                    <div class="space-y-2.5" id="ticketDrawerAttachments">
                        <div class="text-[12.5px] text-[#9CA3AF] bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[8px] p-3">
                            Chưa có tệp đính kèm.
                        </div>
                    </div>
                </div>

                <!-- Section 4: Lịch sử phản hồi -->
                <div>
                    <h4 class="text-[11px] font-bold text-[#6B7280] tracking-wider uppercase mb-2" id="ticketDrawerRepliesHeading">
                        LỊCH SỬ PHẢN HỒI · 0
                    </h4>
                    <div class="space-y-3" id="ticketDrawerReplyHistory">
                        <div class="text-[12.5px] text-[#9CA3AF] bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[8px] p-3">
                            Chưa có phản hồi nào.
                        </div>
                    </div>
                </div>

                <!-- Section 5: Thêm nội dung phản hồi -->
                <div id="ticketDrawerReplyBox" class="pt-2">
                    <label class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                        Nội dung phản hồi
                    </label>
                    <textarea
                        rows="3"
                        id="ticketReplyTextarea"
                        placeholder="Nhập nội dung phản hồi..."
                        class="w-full px-3 py-2 bg-white border border-[#E5E7EB] text-[13.5px] text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:border-[#0E4D3C] rounded-[8px]"
                    ></textarea>
                    <p class="text-[11.5px] text-[#9CA3AF] mt-1">
                        Người gửi: {{ auth()->user()?->FullName ?? 'Ban quản lý' }}
                    </p>
                </div>
            </div>

            <!-- Drawer Footer (Các nút thao tác theo trạng thái) -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-t border-[#E5E7EB] flex items-center justify-between gap-3 shrink-0">
                <button
                    type="button"
                    onclick="closeTicketDetailDrawer()"
                    class="h-[38px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                >
                    Đóng
                </button>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="drawerCancelBtn"
                        onclick="cancelFromDrawer()"
                        class="h-[38px] px-4 bg-white border border-rose-200 hover:bg-rose-50 text-rose-600 text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Hủy ticket
                    </button>
                    <button
                        type="button"
                        id="drawerVerifyBtn"
                        onclick="verifyFromDrawer()"
                        class="h-[38px] px-4 bg-white border border-[#0E4D3C] hover:bg-[#E4EFE9] text-[#0E4D3C] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Đã xử lý
                    </button>
                    <button
                        type="button"
                        id="drawerCloseTicketBtn"
                        onclick="openCloseFromDrawer()"
                        class="hidden h-[38px] px-4 bg-white border border-[#0E4D3C] hover:bg-[#E4EFE9] text-[#0E4D3C] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Nghiệm thu &amp; đóng
                    </button>
                    <button
                        type="button"
                        id="drawerReplyBtn"
                        onclick="sendDrawerReply()"
                        class="h-[38px] px-5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none shadow-sm"
                    >
                        Gửi phản hồi
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let activeTicketData = null;

    function escapeTicketHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    let currentDetailTicketId = null;

    function openTicketDetailDrawer(idOrData) {
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        const drawerEl = document.getElementById('ticketDetailDrawer');
        if (drawerEl && drawerEl.parentElement !== document.body) {
            document.body.appendChild(drawerEl);
        }
        const data = (typeof idOrData === 'object' && idOrData !== null) ? idOrData : (window.ticketsMap?.[idOrData] || {});
        currentDetailTicketId = data.id || (typeof idOrData !== 'object' ? idOrData : null);
        const currentStatus = data.status || '';
        const isFinalStatus = ['RESOLVED', 'CLOSED', 'CANCELLED'].includes(currentStatus);
        const isClosedOrCancelledStatus = ['CLOSED', 'CANCELLED'].includes(currentStatus);
        const drawerCancelBtn = document.getElementById('drawerCancelBtn');
        const drawerVerifyBtn = document.getElementById('drawerVerifyBtn');
        const drawerCloseTicketBtn = document.getElementById('drawerCloseTicketBtn');
        const drawerReplyBox = document.getElementById('ticketDrawerReplyBox');
        const drawerReplyBtn = document.getElementById('drawerReplyBtn');
        if (drawerCancelBtn) drawerCancelBtn.classList.toggle('hidden', isFinalStatus);
        if (drawerVerifyBtn) drawerVerifyBtn.classList.toggle('hidden', isFinalStatus);
        if (drawerCloseTicketBtn) drawerCloseTicketBtn.classList.toggle('hidden', currentStatus !== 'RESOLVED');
        if (drawerReplyBox) drawerReplyBox.classList.toggle('hidden', isClosedOrCancelledStatus);
        if (drawerReplyBtn) drawerReplyBtn.classList.toggle('hidden', isClosedOrCancelledStatus);
        activeTicketData = data;

        const drawer = document.getElementById('ticketDetailDrawer');
        const backdrop = document.getElementById('ticketDrawerBackdrop');
        const panel = document.getElementById('ticketDrawerPanel');

        if (!drawer || !backdrop || !panel) return;

        const id = data.id || '—';
        const title = data.title || 'Không có tiêu đề';
        const category = data.category_label || data.category || 'Khác';
        const apt = data.apartment || '—';
        const statusLabel = data.status_label || data.status || '—';
        const creatorName = data.creator_name || data.creator || 'Cư dân';
        const created = data.created_at || '—';
        const resolved = data.resolved_at || 'Chưa xử lý xong';
        const assignee = data.assignee || 'Chưa phân công';
        const assignedDate = data.assigned_at || '';
        const desc = data.description || 'Không có mô tả chi tiết.';
        const attachments = Array.isArray(data.attachments) ? data.attachments : [];
        const responses = Array.isArray(data.responses) ? data.responses : [];

        document.getElementById('ticketDrawerTitle').textContent = `#${id} · ${title}`;
        document.getElementById('ticketDrawerSubtitle').textContent = `${statusLabel} · ${category} · Căn hộ ${apt}`;
        document.getElementById('ticketDrawerCreator').textContent = `${creatorName} / Căn ${apt}`;
        document.getElementById('ticketDrawerDates').textContent = `${created} / ${resolved}`;
        document.getElementById('ticketDrawerAssigneeText').textContent = assignee;

        const assignedDateWrap = document.getElementById('ticketDrawerAssignedDateWrap');
        const assignedDateEl = document.getElementById('ticketDrawerAssignedDate');
        if (assignedDateWrap && assignedDateEl) {
            if (assignedDate) {
                assignedDateEl.textContent = assignedDate;
                assignedDateWrap.classList.remove('hidden');
            } else {
                assignedDateEl.textContent = '';
                assignedDateWrap.classList.add('hidden');
            }
        }

        // Cập nhật form phân công trực tiếp trong Drawer
        const assignBox = document.getElementById('ticketDrawerAssignBox');
        const assignForm = document.getElementById('drawerAssignTicketForm');
        const assignSelect = document.getElementById('drawer_assign_staff_select');
        const assignBtn = document.getElementById('drawerAssignSubmitBtn');
        const isClosedOrCancelled = ['CLOSED', 'CANCELLED'].includes(data.status);

        if (assignBox) {
            assignBox.classList.toggle('hidden', isClosedOrCancelled);
        }
        if (assignForm && id !== '—') {
            assignForm.action = `/tickets/${id}/assign`;
        }
        if (assignSelect) {
            assignSelect.value = data.assignee_id ? String(data.assignee_id) : '';
            assignSelect.dispatchEvent(new Event('change'));
        }
        if (assignBtn) {
            assignBtn.textContent = data.assignee_id ? 'Đổi người' : 'Phân công';
        }

        document.getElementById('ticketDrawerDescription').textContent = desc;

        // Render tệp đính kèm thật từ DB
        const attHeading = document.getElementById('ticketDrawerAttachmentsHeading');
        const attContainer = document.getElementById('ticketDrawerAttachments');
        if (attHeading) {
            attHeading.textContent = `TỆP ĐÍNH KÈM · ${attachments.length}`;
        }
        if (attContainer) {
            if (attachments.length === 0) {
                attContainer.innerHTML = `
                    <div class="text-[12.5px] text-[#9CA3AF] bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[8px] p-3">
                        Chưa có tệp đính kèm.
                    </div>
                `;
            } else {
                attContainer.innerHTML = attachments.map(att => {
                    const thumbHtml = att.is_image
                        ? `<img src="${escapeTicketHtml(att.url)}" alt="${escapeTicketHtml(att.name)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" />`
                        : `<span class="text-[11px] font-bold text-[#0E4D3C] uppercase">${att.is_video ? 'VIDEO' : 'TỆP'}</span>`;
                    const typeLabel = att.is_image ? 'Tệp ảnh' : (att.is_video ? 'Tệp video' : 'Tệp đính kèm');
                    return `
                        <a href="${escapeTicketHtml(att.url)}" target="_blank" rel="noopener" class="bg-white border border-[#E5E7EB] hover:border-[#0E4D3C]/50 rounded-[10px] p-3 flex items-center gap-3.5 hover:bg-[#F9FBFA] transition-all cursor-pointer group">
                            <div class="w-14 h-14 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] overflow-hidden shrink-0 flex items-center justify-center">
                                ${thumbHtml}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[13px] font-semibold text-[#111827] group-hover:text-[#0E4D3C] truncate">${escapeTicketHtml(att.name)}</p>
                                <p class="text-[11.5px] text-[#6B7280] mt-0.5">${typeLabel} · ${escapeTicketHtml(att.size_label)} · Người gửi: ${escapeTicketHtml(att.uploaded_by)}</p>
                                <p class="text-[11px] text-[#0E4D3C] font-medium mt-0.5">Bấm để mở tệp →</p>
                            </div>
                        </a>
                    `;
                }).join('');
            }
        }

        // Render lịch sử phản hồi thật từ DB
        const replyHeading = document.getElementById('ticketDrawerRepliesHeading');
        const replyContainer = document.getElementById('ticketDrawerReplyHistory');
        if (replyHeading) {
            replyHeading.textContent = `LỊCH SỬ PHẢN HỒI · ${responses.length}`;
        }
        if (replyContainer) {
            if (responses.length === 0) {
                replyContainer.innerHTML = `
                    <div class="text-[12.5px] text-[#9CA3AF] bg-[#F8FAF8] border border-dashed border-[#E5E7EB] rounded-[8px] p-3">
                        Chưa có phản hồi nào.
                    </div>
                `;
            } else {
                replyContainer.innerHTML = responses.map(res => `
                    <div class="bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-[12px]">
                            <span class="font-bold text-[#111827]">${escapeTicketHtml(res.author)}${res.role_label ? ` <span class="font-normal text-[#6B7280]">· ${escapeTicketHtml(res.role_label)}</span>` : ''}</span>
                            <span class="text-[#9CA3AF] shrink-0">${escapeTicketHtml(res.created_at)}</span>
                        </div>
                        <p class="text-[13px] text-[#374151] leading-[20px] whitespace-pre-line">${escapeTicketHtml(res.content)}</p>
                    </div>
                `).join('');
            }
        }

        drawer.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('translate-x-full');
            panel.classList.add('translate-x-0');
        });
    }

    function closeTicketDetailDrawer() {
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        const drawer = document.getElementById('ticketDetailDrawer');
        const backdrop = document.getElementById('ticketDrawerBackdrop');
        const panel = document.getElementById('ticketDrawerPanel');

        if (!drawer || !backdrop || !panel) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('translate-x-0');
        panel.classList.add('translate-x-full');

        setTimeout(() => {
            drawer.classList.add('hidden');
        }, 300);
    }

    function openCloseFromDrawer() {
        const ticketData = activeTicketData;
        if (!ticketData) return;
        closeTicketDetailDrawer();
        setTimeout(() => {
            if (typeof openVerifyTicketModal === 'function') {
                openVerifyTicketModal(ticketData);
            }
        }, 220);
    }

    async function verifyFromDrawer() {
        if (!currentDetailTicketId) return;

        try {
            const res = await fetch(`/tickets/${currentDetailTicketId}/verify`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ action: 'RESOLVE' }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Không thể cập nhật trạng thái.');
            }

            closeTicketDetailDrawer();
            if (window.showToast) window.showToast(data.message || 'Đã xử lý yêu cầu thành công!');
            setTimeout(() => window.location.reload(), 400);
        } catch (err) {
            if (window.showToast) window.showToast(err.message || 'Có lỗi xảy ra.', 'error');
        }
    }

    async function cancelFromDrawer() {
        if (!currentDetailTicketId) return;

        const textarea = document.getElementById('ticketReplyTextarea');
        const reason = textarea ? textarea.value.trim() : '';

        try {
            const res = await fetch(`/tickets/${currentDetailTicketId}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    reason: reason || 'Hủy yêu cầu hỗ trợ',
                    CancelReason: reason || 'Hủy yêu cầu hỗ trợ',
                }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Không thể hủy yêu cầu.');
            }

            closeTicketDetailDrawer();
            if (window.showToast) window.showToast(data.message || 'Đã hủy yêu cầu thành công!');
            setTimeout(() => window.location.reload(), 400);
        } catch (err) {
            if (window.showToast) window.showToast(err.message || 'Có lỗi xảy ra.', 'error');
        }
    }

    async function sendDrawerReply() {
        const textarea = document.getElementById('ticketReplyTextarea');
        const text = textarea ? textarea.value.trim() : '';
        if (!text) {
            if (window.showToast) {
                window.showToast('Vui lòng nhập nội dung phản hồi.', 'error');
            }
            return;
        }
        if (!currentDetailTicketId) return;

        try {
            const res = await fetch(`/tickets/${currentDetailTicketId}/reply`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ Content: text }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Không thể gửi phản hồi.');
            }

            textarea.value = '';
            if (data.response && window.ticketsMap && window.ticketsMap[currentDetailTicketId]) {
                const t = window.ticketsMap[currentDetailTicketId];
                t.responses = Array.isArray(t.responses) ? [...t.responses, data.response] : [data.response];
                openTicketDetailDrawer(t);
            }

            if (window.showToast) {
                window.showToast(data.message || 'Đã gửi phản hồi thành công!');
            }
        } catch (err) {
            if (window.showToast) {
                window.showToast(err.message || 'Có lỗi xảy ra khi gửi phản hồi.', 'error');
            }
        }
    }
</script>
