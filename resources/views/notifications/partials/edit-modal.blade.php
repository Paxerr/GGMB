<!-- Modal Popup: Chỉnh sửa thông báo -->
<div
    id="editNotificationModal"
    class="fixed inset-0 z-50 overflow-y-auto hidden"
    aria-labelledby="edit-notif-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        id="editNotifBackdrop"
        onclick="closeEditNotificationModal()"
        class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] transition-opacity duration-200 opacity-0"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            id="editNotifPanel"
            class="relative transform overflow-hidden bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-[620px] border border-[#E5E7EB] rounded-[16px] opacity-0 scale-95 duration-200"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-[#F2F6F4] border-b border-[#E5E7EB] rounded-t-[16px]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-[#0E4D3C] tracking-wider uppercase select-none">
                        THÔNG TIN
                    </span>
                    <button
                        type="button"
                        onclick="closeEditNotificationModal()"
                        class="text-[#6B7280] hover:text-[#111827] text-2xl leading-none cursor-pointer p-1"
                        aria-label="Đóng"
                    >
                        &times;
                    </button>
                </div>
                <h3 class="text-[18px] sm:text-[20px] font-bold text-[#111827] tracking-tight mt-1" id="edit-notif-title">
                    Chỉnh sửa thông báo
                </h3>
                <p class="text-[13px] text-[#6B7280] mt-0.5">
                    Các trường có dấu * là bắt buộc
                </p>
            </div>

            <!-- Modal Form -->
            <form id="editNotificationForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="p-6 space-y-4">
                    <!-- Tiêu đề * -->
                    <div>
                        <label for="edit_notif_title" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Tiêu đề *
                        </label>
                        <input
                            type="text"
                            id="edit_notif_title"
                            name="title"
                            required
                            value=""
                            class="w-full h-[40px] px-3 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        />
                    </div>

                    <!-- Nội dung * -->
                    <div>
                        <label for="edit_notif_body" class="block text-[12px] font-semibold text-[#374151] mb-1.5">
                            Nội dung *
                        </label>
                        <textarea
                            id="edit_notif_body"
                            name="body"
                            rows="4"
                            required
                            class="w-full px-3 py-2.5 bg-white border border-[#E5E7EB] rounded-[8px] text-[13.5px] text-[#111827] focus:outline-none focus:border-[#0E4D3C] focus:ring-1 focus:ring-[#0E4D3C]"
                        ></textarea>
                    </div>

                    <!-- Phạm vi & Đối tượng nhận (chỉ đọc) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[10px]">
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">Phạm vi nhận</div>
                            <div id="edit_notif_scope_text" class="text-[13.5px] font-semibold text-[#111827] mt-0.5">—</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">Đối tượng nhận</div>
                            <div id="edit_notif_scope_detail" class="text-[13.5px] font-medium text-[#374151] mt-0.5 truncate">—</div>
                        </div>
                    </div>

                    <!-- Notice Box -->
                    <div class="p-3 bg-[#F8FAF8] border border-[#E5E7EB] rounded-[8px] text-[12px] text-[#6B7280]">
                        Chỉ có thể chỉnh sửa tiêu đề và nội dung; phạm vi và danh sách người nhận được giữ nguyên sau khi gửi.
                    </div>

                    <!-- Meta info -->
                    <div class="text-[12px] text-[#6B7280] space-y-0.5">
                        <p>Người tạo: <span id="edit_notif_creator" class="text-[#111827] font-medium">—</span></p>
                        <p>Ngày tạo: <span id="edit_notif_created_at" class="text-[#111827] font-medium">—</span></p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-[#F8FAF8] border-t border-[#E5E7EB] rounded-b-[16px] flex items-center justify-between">
                    <button
                        type="button"
                        onclick="closeEditNotificationModal()"
                        class="h-[40px] px-5 bg-white border border-[#E5E7EB] hover:bg-[#F9FBFA] text-[#374151] text-[13px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none"
                    >
                        Đóng
                    </button>
                    <button
                        type="submit"
                        class="h-[40px] px-5 bg-[#0E4D3C] hover:bg-[#0A3D2F] text-white text-[13.5px] font-semibold rounded-[8px] transition-colors cursor-pointer select-none shadow-sm"
                    >
                        Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditNotificationModal(idOrData) {
        const data = (typeof idOrData === 'object' && idOrData !== null) ? idOrData : (window.notificationsMap?.[idOrData] || {});
        const modal = document.getElementById('editNotificationModal');
        const backdrop = document.getElementById('editNotifBackdrop');
        const panel = document.getElementById('editNotifPanel');

        if (!modal || !backdrop || !panel) return;

        const notifId = data.id || idOrData;
        const form = document.getElementById('editNotificationForm');
        if (form && notifId) {
            form.setAttribute('action', `/notifications/${notifId}`);
        }

        document.getElementById('edit_notif_title').value = data.title ?? '';
        document.getElementById('edit_notif_body').value = data.body ?? '';
        document.getElementById('edit_notif_scope_text').textContent = data.scope || '—';
        document.getElementById('edit_notif_scope_detail').textContent = data.scope_detail || data.scope || '—';
        document.getElementById('edit_notif_creator').textContent = data.creator || '—';
        document.getElementById('edit_notif_created_at').textContent = data.created_at || '—';

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
        });
    }

    function closeEditNotificationModal() {
        const modal = document.getElementById('editNotificationModal');
        const backdrop = document.getElementById('editNotifBackdrop');
        const panel = document.getElementById('editNotifPanel');

        if (!modal || !backdrop || !panel) return;

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }
</script>
