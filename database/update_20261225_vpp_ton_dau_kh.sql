-- =====================================================================
-- Tồn đầu kỳ VPP - NM2 (DB wms) - bộ phận KH (Kế Hoạch)
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\Ton Dau\VPP_NM2_TonDau_KH.xlsx (sheet KH)
--   8 mã, KHÔNG ghi ngày chốt -> lấy 25/12/2026 (ngày nhận file)
-- Độc lập với update_20261225_vpp_ton_dau_kt_xnk.sql (chạy trước / sau đều được).
-- Mỗi dòng = 1 lô (mã xuất nhập P-<phòng>-xxxxxxxxxx), đã KIỂM TRA ĐẠT, không định khu (location_id NULL),
-- kèm 1 dòng lịch sử "Thêm mới" ở vpp_import_histories.
-- Chạy lại nhiều lần được: mã xuất nhập cố định, dòng đã có thì bỏ qua.
-- Phòng / danh mục tìm theo tên tắt phòng + mã DM VPP (không dùng id).
-- Gỡ: DELETE h FROM vpp_import_histories h JOIN vpp_imports i ON i.id = h.vpp_import_id
--        WHERE i.created_by = 'Import TonDau VPP KH 20261225 (system)';
--     DELETE FROM vpp_imports WHERE created_by = 'Import TonDau VPP KH 20261225 (system)';
-- Chạy: mysql --default-character-set=utf8mb4 -u<user> -p wms < update_20261225_vpp_ton_dau_kh.sql
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @by := 'Import TonDau VPP KH 20261225 (system)';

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
('P-36-C1807ZNKBT', 'KH', 'P00021', 18, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Băng keo 2 mặt 5P (cuộn)
('P-36-CRTB1STG2J', 'KH', 'P00035', 4, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file); ghi chú trong file: 12008: H láy 1 cuộn 24/12'),  -- Băng keo trong nhỏ 2P (lốc 10 cuộn) (cuộn)
('P-36-N6CMCM3W0T', 'KH', 'P00119', 2, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa phân trang giấy (10 tờ), xấp nhỏ (xấp)
('P-36-1071PG6BT7', 'KH', 'P00281', 75, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy A4 (70) (5g/thùng) (g)
('P-36-B3SG989Z69', 'KH', 'P00301', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy ghi chú lớn (70x75) (xấp)
('P-36-HV7GBCGFR0', 'KH', 'P00304', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy ghi chú trung (50x75) (xấp)
('P-36-D36DVZ4DPZ', 'KH', 'P00361', 15, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Kẹp bướm 15 mm (hộp nhỏ) (hộp)
('P-36-XN83MQ8T3P', 'KH', 'P00367', 15, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM2_TonDau_KH.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)');  -- Kẹp giấy (hộp nhỏ) (hộp)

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

-- Kết quả: KH 8 lô / tổng SL 139
SELECT d.shortName AS phong, COUNT(*) AS so_lo, SUM(i.amount) AS tong_sl, MIN(i.imported_date) AS ngay_nhap
FROM vpp_imports i JOIN deparments d ON d.id = i.department_id
WHERE i.created_by = @by
GROUP BY d.shortName;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_ton_dau;
