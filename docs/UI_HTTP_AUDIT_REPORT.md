# BÁO CÁO RÀ SOÁT & TỐI ƯU UI/UX, DROPDOWN, MODAL, HTTP/AJAX – GGMB

Ngày thực hiện: 2026-12-15  
Nhánh làm việc: `quyet` -> `main`  

---

## 1. Tóm tắt điều hành (Executive Summary)

Đợt rà soát toàn diện tập trung vào các thành phần giao diện dùng chung (`layouts/app.blade.php`, `layouts/portal.blade.php`), module **Xe & đăng ký**, các modal/drawer quản trị và cổng **Kỹ thuật** nhằm đảm bảo:
- Dropdown không bị cắt bởi container/modal, tự thích ứng kích thước viewport và hỗ trợ điều hướng bàn phím đầy đủ.
- Toàn bộ modal quản trị giới hạn chiều cao theo viewport (`max-h-[calc(100dvh-2rem)]`) với phần thân cuộn độc lập.
- Khóa cuộn nền đồng bộ trên `html`, `body` và `#adminMainScroll`.
- Loại bỏ dữ liệu giả hiển thị khi thiếu quan hệ/metadata trong module Xe & đăng ký.
- Ngăn chặn XSS tại các vùng render động bằng `innerHTML` và chuẩn hóa luồng filter GET / autosave kỹ thuật.

---

## 2. Bản đồ thành phần dùng chung đã nâng cấp

| Thành phần | File | Vấn đề trước đây | Giải pháp đã áp dụng |
|---|---|---|---|
| Scroll Lock dùng chung | `resources/views/layouts/app.blade.php` | Chỉ khóa `document.body`, không khóa `#adminMainScroll` và `html` | Bổ sung `window.ggmbSyncScrollLock()` kiểm tra các overlay `[id$="Modal"]:not(.hidden), [id$="Drawer"]:not(.hidden)` và đồng bộ `html`, `body`, `#adminMainScroll` |
| GET Filter Navigation | `resources/views/layouts/app.blade.php` | Đặt tên `submitFilterFormAjax` dù thực tế điều hướng `window.location.assign`, còn biến `liveFilterController` thừa và chưa hủy `liveFilterTimer` khi submit | Đổi tên sang `window.navigateWithFilterForm` (giữ alias tương thích `submitFilterFormAjax`), xóa `AbortController` thừa, hủy `liveFilterTimer` khi đổi `select` hoặc `submit` |
| Custom Select (Admin) | `resources/views/layouts/app.blade.php` | Menu `position: absolute` dễ bị `overflow-hidden` của modal/card cắt; thiếu `ArrowUp`/`ArrowDown`/`Enter`/`Tab` và `aria-controls` | Portal menu ra `document.body` với `position: fixed`, tính toán `left`/`width`/`maxHeight` theo viewport & `visualViewport`, thêm `overscroll-contain` và hỗ trợ bàn phím đầy đủ |
| Custom Select (Portal) | `resources/views/layouts/portal.blade.php` | Menu `position: absolute` không tính khoảng trống viewport và thiếu điều hướng bàn phím | Nâng cấp `initPortalDropdowns()` tương tự Admin: portal ra `document.body`, `position: fixed`, tự mở lên trên nếu thiếu chỗ phía dưới, hỗ trợ bàn phím và `aria-*` |

---

## 3. Dropdown – Kiểm tra & Cải tiến chi tiết

### 3.1. Dropdown loại phương tiện (`resources/views/vehicles/index.blade.php`)
- **Giới hạn chiều cao:** Bỏ sàn `Math.max(120, ...)` trong `positionMenu()` (có thể ép menu tràn màn hình thấp), thay bằng `Math.min(280, Math.max(64, available))` theo khoảng trống thực tế phía trên/dưới trigger.
- **Giới hạn chiều ngang:** Ràng buộc `width` và `left` trong khoảng `[8px, vpW - 8px]` để không tràn mép phải/trái trên màn hình hẹp.
- **Theo dõi viewport & vị trí:** Tự đóng menu nếu trigger cuộn ra ngoài vùng nhìn thấy; lắng nghe thêm `window.visualViewport` (`resize`, `scroll`).
- **Accessibility:** Gán `aria-controls="vehicleTypeDropdownMenu"`, `aria-activedescendant` khi di chuyển bằng phím mũi tên, và đóng menu khi nhấn `Tab`.

### 3.2. Custom Select dùng chung (`app.blade.php` & `portal.blade.php`)
- Portal sang `document.body` khi mở (`z-[95]`) và trả về `wrapper` khi đóng.
- Đóng các menu khác khi mở menu mới, tự định vị lại khi cuộn/resize, tự đóng khi click ngoài, `Escape` hoặc `Tab`.

---

## 4. Modal & Drawer – Chiều cao Viewport và Cấu trúc 3 vùng

Các modal nhiều trường đã được chuyển sang bố cục Flex 3 vùng (`flex flex-col max-h-[calc(100dvh-2rem)]`, Header `shrink-0`, Body/Form `flex-1 min-h-0 overflow-y-auto overscroll-contain`):
- `resources/views/vehicles/partials/create-modal.blade.php`
- `resources/views/vehicles/partials/edit-modal.blade.php`
- `resources/views/vehicles/partials/detail-modal.blade.php`
- `resources/views/vehicles/partials/cancel-modal.blade.php`
- `resources/views/apartments/partials/create-modal.blade.php`
- `resources/views/residents/partials/create-modal.blade.php`
- `resources/views/invoices/partials/create-modal.blade.php`
- `resources/views/accounts/partials/create-modal.blade.php`
- `resources/views/accounts/partials/edit-modal.blade.php`

---

## 5. Loại bỏ dữ liệu giả (Fake Fallbacks)

- `app/Services/VehicleService.php`: Bỏ fallback `'Tòa A'`, `'010'.$id`, `'1'` -> thay bằng `'—'` khi thiếu quan hệ căn hộ/tầng/tòa.
- `resources/views/vehicles/index.blade.php`: Bỏ fallback `'010'.$id`, `'Tòa A'`, `'1'`, `'01/01/2026'` -> thay bằng `'—'`.
- `resources/views/vehicles/partials/detail-drawer.blade.php`: Bỏ fallback `'Tòa A · Tầng 1'` và `'01/01/2026'` -> thay bằng `'—'`.

---

## 6. Bảo mật XSS & An toàn DOM

- `resources/views/apartments/index.blade.php`: Thay thế việc ghép chuỗi HTML (`resContainer.innerHTML`, `vehContainer.innerHTML`) bằng tạo DOM node (`document.createElement`) và gán nội dung qua `textContent`.
- Đã kiểm tra `resources/views/apartments/edit.blade.php` (`openStandaloneDetachConfirm`): sử dụng cấu trúc HTML tĩnh và gán `textContent` cho thông điệp động.
- Đã kiểm tra `showToast()` tại `layouts/app.blade.php` và `layouts/portal.blade.php`, cùng `notifications/partials/detail-drawer.blade.php`: đã được bảo vệ bằng `textContent`.

---

## 7. HTTP / AJAX & Autosave Cổng kỹ thuật

- `resources/views/tech/utilities/index.blade.php`:
  - Thêm `scheduleAutoSaveMeterInput()` debounce `350ms` khi gõ (`input`) và lưu ngay khi `change`.
  - Bổ sung cờ `_saving` và `_queued`: nếu người dùng tiếp tục sửa giá trị trong lúc request đang gửi (`in-flight`), hệ thống tự động xếp hàng lưu lại giá trị mới nhất trong `finally` thay vì bỏ sót thay đổi.
  - Bổ sung header `X-Requested-With: XMLHttpRequest` và khôi phục màu trạng thái chuẩn khi lưu thành công sau lỗi.

---

## 8. Danh sách file đã sửa trong đợt này

1. `resources/views/layouts/app.blade.php`
2. `resources/views/layouts/portal.blade.php`
3. `resources/views/vehicles/index.blade.php`
4. `resources/views/vehicles/partials/create-modal.blade.php`
5. `resources/views/vehicles/partials/edit-modal.blade.php`
6. `resources/views/vehicles/partials/detail-modal.blade.php`
7. `resources/views/vehicles/partials/cancel-modal.blade.php`
8. `resources/views/vehicles/partials/detail-drawer.blade.php`
9. `app/Services/VehicleService.php`
10. `resources/views/apartments/index.blade.php`
11. `resources/views/apartments/partials/create-modal.blade.php`
12. `resources/views/residents/partials/create-modal.blade.php`
13. `resources/views/invoices/partials/create-modal.blade.php`
14. `resources/views/accounts/partials/create-modal.blade.php`
15. `resources/views/accounts/partials/edit-modal.blade.php`
16. `resources/views/tech/utilities/index.blade.php`

---

## 9. Kết quả kiểm thử & Linting

- `php -l app/Services/VehicleService.php`: `No syntax errors detected`
- `php vendor/bin/pint --dirty --format agent`: `passed`
- `php artisan test --compact`: `73 passed` (`73 tests`, `395 assertions`, `3908ms`, môi trường SQLite `:memory:` theo `phpunit.xml`)

---

## 10. Hạn chế môi trường cục bộ

- Máy Windows cục bộ chưa cài `node_modules` / `vite`, nên `npm run build` được kiểm tra thông qua GitHub Actions CI khi push code.

