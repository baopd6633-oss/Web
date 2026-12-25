# Khai báo custom Sign: Thành viên 3 (điều phối và hoàn tất hồ sơ)

- FR/MF/AC: SIG-FR-04, SIG-FR-05 / SIG-MF-04, SIG-MF-05 / SIG-AC-04, SIG-AC-05; SIG-RQ-CORE-04, 05.
- Tham khảo: Odoo 18 Sign, https://www.odoo.com/documentation/18.0/applications/productivity/sign.html (theo REQUIREMENTS mục 11; cần nhóm đối chiếu lại từng hành vi).
- Phạm vi: chuyển lượt tuần tự/song song, hoàn tất, từ chối, hết hạn, thu hồi, chứng cứ, lịch sử.
- Chưa làm: đóng dấu chữ ký lên PDF, chữ ký số có chứng thư, đồng bộ module Documents (documents_sync = pending), tự quét hồ sơ quá hạn theo lịch, giao diện.
- Cần chốt (G0): ai được thu hồi (đang tạm: người tạo); thu hồi có cần duyệt không (đang tạm: không).
- Route (JSON, tiền tố /modules/sign/documents/{id}): GET workflow, POST workflow/advance, complete, expire, revoke (body: reason), GET evidence, result.
- Quyền: `access Sign`; người tạo thao tác, người ký chỉ xem, người khác 404.
- Dữ liệu mới: sign_evidences, sign_status_histories. Phục hồi: sao lưu trước khi chạy down() vì sẽ mất chứng cứ.
- Job: CompleteSignDocument, queue default, 3 lần thử, timeout 120s, chạy lặp an toàn.
- Job thất bại: hồ sơ giữ nguyên trạng thái, API workflow trả `last_error` và ghi vào history. Khắc phục rồi gọi POST complete.
- Kiểm tra: `php Modules/Sign/Tests/verify_workflow.php` (bảng TV1/TV2 là giả lập; chưa kiểm thử tích hợp, MySQL hay HTTP phân quyền).
- AI: phần này không có chức năng AI (AI-01 thuộc TV4, AI-02 thuộc TV5); không gọi API bên ngoài.

## Hợp đồng dữ liệu cần TV1 và TV2 thống nhất

| Bảng (chủ) | Cột phần TV3 dùng |
| --- | --- |
| sign_documents (TV1) | id, owner_id, status (draft, pending, in_progress, completed, rejected, expired, revoked), file_path (disk local), checksum (SHA-256), expires_at, version |
| sign_signers (TV1) | id, document_id, user_id |
| sign_routes (TV1) | id, document_id, signer_id, step_order (cùng số = song song), status (waiting, ready, signed, rejected, cancelled) |
| sign_decisions (TV2) | id, document_id, signer_id, decision (signed, rejected), reason, checksum, decided_at |

- TV1: mỗi người ký chỉ xuất hiện một lần trong tuyến của một hồ sơ (sign_decisions chưa phân biệt lượt).
- TV1: khi phát hành, đặt status = pending rồi gọi `app(WorkflowService::class)->advance($id)`.
- TV2: khi ghi quyết định, khóa dòng sign_documents (lockForUpdate), chỉ nhận khi status là pending/in_progress và route là ready; commit xong rồi gọi `advance($id)`.
