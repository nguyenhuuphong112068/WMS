-- =====================================================================
-- Tồn đầu kỳ VPP - NM2 (DB wms) - bộ phận KT, XNK
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\Ton Dau\DATA
--   VPP_NM2_TonDau_KT.xlsx  (sheet KT)  : 24 mã, tồn tính đến hết 23/12/2026
--   VPP_NM2_TonDau_XNK.xlsx (sheet XNK) :  9 mã, KHÔNG ghi ngày chốt -> lấy 25/12/2026 (ngày nhận file)
-- Mỗi dòng = 1 lô (mã xuất nhập P-<phòng>-xxxxxxxxxx), đã KIỂM TRA ĐẠT, không định khu (location_id NULL),
-- kèm 1 dòng lịch sử "Thêm mới" ở vpp_import_histories.
-- Chạy lại nhiều lần được: mã xuất nhập cố định, dòng đã có thì bỏ qua.
-- Phòng / danh mục tìm theo tên tắt phòng + mã DM VPP (không dùng id).
-- Gỡ: DELETE h FROM vpp_import_histories h JOIN vpp_imports i ON i.id = h.vpp_import_id
--        WHERE i.created_by = 'Import TonDau VPP 20261225 (system)';
--     DELETE FROM vpp_imports WHERE created_by = 'Import TonDau VPP 20261225 (system)';
-- Chạy: mysql --default-character-set=utf8mb4 -u<user> -p wms < update_20261225_vpp_ton_dau_kt_xnk.sql
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @by := 'Import TonDau VPP 20261225 (system)';

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_ton_dau;
CREATE TEMPORARY TABLE tmp_vpp_ton_dau (
    code_xn       VARCHAR(50)  NOT NULL PRIMARY KEY,
    dept          VARCHAR(255) NOT NULL,
    cat_code      VARCHAR(50)  NOT NULL,
    amount        DECIMAL(15,4) NOT NULL,
    imported_date DATE NOT NULL,
    note          VARCHAR(500) NOT NULL
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO tmp_vpp_ton_dau (code_xn, dept, cat_code, amount, imported_date, note) VALUES
('P-31-XBZHX0VQXV', 'KT', 'P00035', 9, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Băng keo trong nhỏ 2P (lốc 10 cuộn) (cuộn)
('P-31-WR3K4R3JTN', 'KT', 'P00088', 29, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bìa còng 7P màu xám KING JIM (2795 GSV) (cái)
('P-31-S89J14CYH8', 'KT', 'P00091', 20, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bìa cột dây 15P (cái)
('P-31-5FQ9H72NYS', 'KT', 'P00100', 2, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bìa lá trắng Plus (xấp 10 cái) (xấp)
('P-31-XPFX1JR2ZV', 'KT', 'P00101', 3, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bìa lỗ A4 (size F) (100c) (xấp)
('P-31-R4NNG9SZMK', 'KT', 'P00106', 4, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bìa nút trắng A4 (khổ F), trơn (xấp)
('P-31-R7YPRVDDV8', 'KT', 'P00133', 16, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bút bi đỏ FO-03 (cây)
('P-31-5PMDDQD5P0', 'KT', 'P00138', 5, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Bút bi xanh Stella (cây)
('P-31-CMVJHXHCGX', 'KT', 'P00281', 20, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Giấy A4 (70) (5g/thùng) (g)
('P-31-CCQ6FGMQ7J', 'KT', 'P00291', 6, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Giấy A5-80 (g)
('P-31-VYVJXB53PK', 'KT', 'P00304', 2, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Giấy ghi chú trung (50x75) (xấp)
('P-31-1JJRT9852D', 'KT', 'P00313', 9, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Giấy note trình ký (5 màu giấy) (xấp)
('P-31-T1SYYC8N0Z', 'KT', 'P00360', 1, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Keo nước nhỏ (lốc 12 chai) (chai)
('P-31-5FGGDVQWN0', 'KT', 'P00361', 48, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kẹp bướm 15 mm (hộp nhỏ) (hộp)
('P-31-2Y6D5519G4', 'KT', 'P00362', 11, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kẹp bướm 19 mm (hộp nhỏ) (hộp)
('P-31-H88P7TH6BT', 'KT', 'P00363', 10, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kẹp bướm 25 mm (hộp nhỏ) (hộp)
('P-31-898PSXTNSG', 'KT', 'P00364', 29, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kẹp bướm 32 mm (hộp nhỏ) (hộp)
('P-31-YN0FZY72QQ', 'KT', 'P00365', 4, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kẹp bướm 41 mm (hộp nhỏ) (hộp)
('P-31-Q0HSM6TZK1', 'KT', 'P00366', 20, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kẹp bướm 51 mm (hộp nhỏ) (hộp)
('P-31-GKCX6028BT', 'KT', 'P00391', 16, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kim bấm số 10 (hộp nhỏ) (hộp)
('P-31-BGTBMGJ9CB', 'KT', 'P00394', 4, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Kim bấm số 23/15 (hộp nhỏ) (hộp)
('P-31-J9G6YVN392', 'KT', 'P00425', 1, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Mực dấu đỏ Shiny 28ml (chai)
('P-31-TN9BBJ016J', 'KT', 'P00478', 2, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Ruột bút chì bấm 0,7mm (hộp)
('P-31-RF88M1421C', 'KT', 'P00497', 3, '2026-12-23', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KT.xlsx, tồn tính đến hết 23/12/2026'),  -- Tập 96 trang hiệu starbook (quyển)
('P-32-753QH3FK6C', 'XNK', 'P00088', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa còng 7P màu xám KING JIM (2795 GSV) (cái)
('P-32-8P542QB3B0', 'XNK', 'P00101', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa lỗ A4 (size F) (100c) (xấp)
('P-32-Y55KWSTB0T', 'XNK', 'P00136', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bút bi xanh FO-03 (20c/hộp) (cây)
('P-32-DTDJSM4T3P', 'XNK', 'P00281', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A4 (70) (5g/thùng) (g)
('P-32-7Q7TFRZ48T', 'XNK', 'P00314', 2, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy note trình ký (5 màu nhựa) (xấp)
('P-32-W6H0QXVK40', 'XNK', 'P00362', 2, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Kẹp bướm 19 mm (hộp nhỏ) (hộp)
('P-32-JM42ZS9CHH', 'XNK', 'P00363', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Kẹp bướm 25 mm (hộp nhỏ) (hộp)
('P-32-NM46YDCF8Y', 'XNK', 'P00496', 3, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Tập 200 trang hiệu starbook (quyển)
('P-32-71PQP2GHMH', 'XNK', 'P00497', 3, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_XNK.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)');  -- Tập 96 trang hiệu starbook (quyển)

-- Kiểm tra trước: mọi dòng phải tìm được phòng + mã DM VPP có trong danh mục phòng (kết quả phải RỖNG)
SELECT t.dept, t.cat_code, 'Không tìm thấy phòng / mã DM / không có trong DM VPP của phòng' AS loi
FROM tmp_vpp_ton_dau t
LEFT JOIN deparments d ON d.shortName = t.dept
LEFT JOIN vpp_categories c ON c.code = t.cat_code
LEFT JOIN vpp_department_categories dc ON dc.department_id = d.id AND dc.category_id = c.id
WHERE dc.id IS NULL;

START TRANSACTION;

INSERT INTO vpp_imports
    (code, department_id, category_id, source_export_id, transfer_item_id, amount, batch_no,
     invoice_number, invoice_date, imported_date, imported_by, expired_date, location_id, note, purpose,
     status_id, is_checked, check_result, checked_by, checked_at, check_note,
     created_by, updated_by, created_at, updated_at)
SELECT t.code_xn, d.id, c.id, NULL, NULL, t.amount, NULL,
       NULL, NULL, t.imported_date, @by, NULL, NULL, t.note, NULL,
       1, 1, 'passed', @by, NOW(), 'Tồn đầu kỳ khi khởi tạo hệ thống.',
       @by, NULL, NOW(), NOW()
FROM tmp_vpp_ton_dau t
JOIN deparments d ON d.shortName = t.dept
JOIN vpp_categories c ON c.code = t.cat_code
JOIN vpp_department_categories dc ON dc.department_id = d.id AND dc.category_id = c.id
WHERE NOT EXISTS (SELECT 1 FROM vpp_imports i WHERE i.code = t.code_xn);

INSERT INTO vpp_import_histories
    (vpp_import_id, action, code, category_id, amount, batch_no, invoice_number, invoice_date,
     imported_date, imported_by, expired_date, location_id, note, purpose, status_id, is_checked,
     check_result, checked_by, checked_at, check_note, change_note, reason, created_by, created_at)
SELECT i.id, 'Thêm mới', i.code, i.category_id, i.amount, NULL, NULL, NULL,
       i.imported_date, i.imported_by, NULL, NULL, i.note, NULL, i.status_id, i.is_checked,
       i.check_result, i.checked_by, i.checked_at, i.check_note,
       CONCAT('Nạp tồn đầu kỳ khi khởi tạo hệ thống, mã ', i.code, '.'), NULL, @by, NOW()
FROM vpp_imports i
JOIN tmp_vpp_ton_dau t ON t.code_xn = i.code
WHERE NOT EXISTS (SELECT 1 FROM vpp_import_histories h WHERE h.vpp_import_id = i.id AND h.action = 'Thêm mới');

COMMIT;

-- Kết quả: KT 24 lô / tổng SL 274 ; XNK 9 lô / tổng SL 23
SELECT d.shortName AS phong, COUNT(*) AS so_lo, SUM(i.amount) AS tong_sl, MIN(i.imported_date) AS ngay_nhap
FROM vpp_imports i JOIN deparments d ON d.id = i.department_id
WHERE i.created_by = @by
GROUP BY d.shortName;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_ton_dau;
