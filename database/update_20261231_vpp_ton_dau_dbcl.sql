-- =====================================================================
-- Tồn đầu kỳ VPP - NM2 (DB wms) - bộ phận ĐBCL (Đảm Bảo Chất Lượng)
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\Ton Dau\DATA\VPP_NM2_TonDau_DBCL.xlsx (sheet ĐBCL)
--   10 mã có tồn, tổng SL 205, KHÔNG ghi ngày chốt -> lấy 31/12/2026 (ngày nhận file)
-- Độc lập với các file tồn đầu VPP khác (KT/XNK, KH) (chạy trước / sau đều được).
-- Mỗi dòng = 1 lô (mã xuất nhập P-<phòng>-xxxxxxxxxx), đã KIỂM TRA ĐẠT, không định khu (location_id NULL),
-- kèm 1 dòng lịch sử "Thêm mới" ở vpp_import_histories.
-- Chạy lại nhiều lần được: mã xuất nhập cố định, dòng đã có thì bỏ qua.
-- Phòng / danh mục tìm theo tên tắt phòng + mã DM VPP (không dùng id).
-- Gỡ: DELETE h FROM vpp_import_histories h JOIN vpp_imports i ON i.id = h.vpp_import_id
--        WHERE i.created_by = 'Import TonDau VPP DBCL 20261231 (system)';
--     DELETE FROM vpp_imports WHERE created_by = 'Import TonDau VPP DBCL 20261231 (system)';
-- Chạy: mysql --default-character-set=utf8mb4 -u<user> -p wms < update_20261231_vpp_ton_dau_dbcl.sql
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @by := 'Import TonDau VPP DBCL 20261231 (system)';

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
('P-06-BHMQ4CPQP9', 'ĐBCL', 'P00093', 2, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa đóng sổ cứng A3 màu hồng (xấp)
('P-06-DK011HH51J', 'ĐBCL', 'P00095', 9, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa kiếng bao sổ khổ A4, dẻo, tốt (xấp)
('P-06-3KYHCZNP1M', 'ĐBCL', 'P00104', 18, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa nút trắng A4 (khổ A), trơn (xấp)
('P-06-SX434QKWYP', 'ĐBCL', 'P00106', 90, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa nút trắng A4 (khổ F), trơn (xấp)
('P-06-NKNG342WWH', 'ĐBCL', 'P00278', 2, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A3 (80) (g)
('P-06-RNMFPXMPT1', 'ĐBCL', 'P00281', 65, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A4 (70) (5g/thùng) (g)
('P-06-VSBVF8PJ8S', 'ĐBCL', 'P00282', 5, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A4 (80) (g)
('P-06-HBZS0S3SN0', 'ĐBCL', 'P00285', 3, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A4 (vàng dày) (xấp)
('P-06-GQTBTDGZSG', 'ĐBCL', 'P00286', 4, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A4 (xanh dương loại dày) (g)
('P-06-VS854FV45W', 'ĐBCL', 'P00288', 7, '2026-12-31', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_DBCL.xlsx, tồn tính đến hết 31/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)');  -- Giấy A4 (xanh lá dày) (xấp)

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

-- Kết quả: ĐBCL 10 lô / tổng SL 205
SELECT d.shortName AS phong, COUNT(*) AS so_lo, SUM(i.amount) AS tong_sl, MIN(i.imported_date) AS ngay_nhap
FROM vpp_imports i JOIN deparments d ON d.id = i.department_id
WHERE i.created_by = @by
GROUP BY d.shortName;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_ton_dau;
