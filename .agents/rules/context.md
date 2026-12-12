---
trigger: always_on
glob:
description:
---


- Khi sửa bất kỳ tính năng, giao diện hoặc nghiệp vụ nào, luôn rà soát toàn bộ các màn hình/module có nghiệp vụ tương tự, hoặc có liên quan / bị ảnh hưởng. trong dự án để sửa đồng bộ, tránh sót chỗ dùng mẫu cũ.
- Sau khi merge nhánh (`quyet` -> `main`), luôn chạy `php -l` kiểm tra cú pháp các file PHP vừa merge trên `main` trước khi `git push origin main` để tránh lỗi auto-merge làm trùng hàm/class (như `Cannot redeclare ...`).
- Trước khi bắt đầu làm bất kỳ thay đổi mới nào, luôn:
  1. Kiểm tra `origin/main` trên GitHub (`git fetch origin main`); nếu có commit mới thì pull/merge về nhánh `quyet` trước.
  2. Đọc `.agents/rules/context.md` và các skill liên quan trong `.agents/skills/*/SKILL.md`.
  3. Sau đó mới bắt đầu thực hiện yêu cầu của prompt.
- Sau khi làm xong, luôn chạy `php -l` và `php artisan test --compact` kiểm tra sạch sẽ trên `quyet`, commit & push `origin/quyet`, rồi merge thủ công sang `main`, chạy lại `php -l` trên `main` trước khi `git push origin main` (sau đó chuyển lại về nhánh `quyet`).
- Khi merge từ `quyet` sang `main`, luôn merge và kiểm tra/test thủ công cẩn thận (kiểm tra `git diff` các file thay đổi và chạy `php -l` / test), không phụ thuộc vào auto-merge mù quáng.
- Sau mỗi lần hoàn thành yêu cầu, luôn kiểm tra/test lại thực tế (test tự động, `php -l`, hoặc kiểm tra luồng hoạt động) xem đã chạy đúng chưa; nếu có lỗi thì sửa ngay trước khi báo xong.
