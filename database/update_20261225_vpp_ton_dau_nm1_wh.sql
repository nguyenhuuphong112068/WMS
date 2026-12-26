-- =====================================================================
-- Tồn đầu kỳ VPP - NM1 (DB wms_nm1) - bộ phận WH (Kho)
-- CHỈ CHẠY TRÊN DB NHÀ MÁY 1 (wms_nm1) - không chạy trên wms (NM2).
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\Ton Dau\DATA\NM1\VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH)
--   19 mã, KHÔNG ghi ngày chốt -> lấy 25/12/2026 (ngày nhận file)
-- Mỗi dòng = 1 lô (mã xuất nhập P-<phòng>-xxxxxxxxxx), đã KIỂM TRA ĐẠT, không định khu (location_id NULL),
-- kèm 1 dòng lịch sử "Thêm mới" ở vpp_import_histories.
-- Chạy lại nhiều lần được: mã xuất nhập cố định, dòng đã có thì bỏ qua.
-- Phòng / danh mục tìm theo tên tắt phòng + mã DM VPP (không dùng id).
-- Gỡ: DELETE h FROM vpp_import_histories h JOIN vpp_imports i ON i.id = h.vpp_import_id
--        WHERE i.created_by = 'Import TonDau VPP NM1 WH 20261225 (system)';
--     DELETE FROM vpp_imports WHERE created_by = 'Import TonDau VPP NM1 WH 20261225 (system)';
-- Chạy: mysql --default-character-set=utf8mb4 -u<user> -p wms_nm1 < update_20261225_vpp_ton_dau_nm1_wh.sql
--       (thay wms_nm1 bằng tên DB của server NM1 nếu khác)
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @by := 'Import TonDau VPP NM1 WH 20261225 (system)';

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
('P-35-Z4R93VZZXH', 'WH', 'P00008', 2, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Băng keo 2 mặt 1.2F (cuộn)
('P-35-09ZK99MMH0', 'WH', 'P00014', 30, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Băng keo trắng sữa 5P - Cosmos (cuộn)
('P-35-17VB2NW26Z', 'WH', 'P00015', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Băng keo trong 1.5F (cuộn)
('P-35-BBZWCJNST6', 'WH', 'P00016', 25, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Băng keo trong 4.8F (cuộn)
('P-35-K42Q6DCF90', 'WH', 'P00023', 3, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bao rác (3 cuộn/kg) TRUNG (cuộn)
('P-35-6MC0BJ1FJV', 'WH', 'P00034', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Bìa lổ NT (1 xấp 100 cái) (xấp)
('P-35-TM7HT9KN42', 'WH', 'P00089', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy in/photo PLUS A4 - 80 gsm (ram)
('P-35-9R2W6VDR8Q', 'WH', 'P00095', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Giấy NOTE 1.5 " x 2 " (xấp)
('P-35-PK1FTFQ1QF', 'WH', 'P00102', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Hồ nước Queen (chai)
('P-35-TWWJBT59KH', 'WH', 'P00112', 2, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Kẹp bướm ECHO 25 mm (hộp)
('P-35-HP8N36QDZZ', 'WH', 'P00117', 20, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Khăn 30 x 32 cm - Trắng (cái)
('P-35-KQW5YF6HHF', 'WH', 'P00121', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Khẩu trang Carbon (hộp)
('P-35-WPYHN7X2DH', 'WH', 'P00122', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Kim bấm Plus Số 10 (hộp)
('P-35-5K1WPW5J73', 'WH', 'P00131', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Lưỡi dao rọc giấy UNC lớn (tép)
('P-35-HX2QQW7K50', 'WH', 'P00132', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Lưỡi dao rọc giấy UNC nhỏ (tép)
('P-35-WZMFTWTZQG', 'WH', 'P00193', 1, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Thun xanh (kg)
('P-35-BGVWXRYKVJ', 'WH', 'P00203', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Viết bi TL0.27 xanh (cây)
('P-35-8FX4YSY772', 'WH', 'P00210', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Viết lông dầu Bến Nghé M04 (Xanh Dương) (cây)
('P-35-RJGQKFB8WH', 'WH', 'P00224', 30, '2026-12-25', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_ Mã BP .xlsx (sheet WH), tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)');  -- Bẫy keo chuột (cái)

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

-- Kết quả: WH 19 lô / tổng SL 152
SELECT d.shortName AS phong, COUNT(*) AS so_lo, SUM(i.amount) AS tong_sl, MIN(i.imported_date) AS ngay_nhap
FROM vpp_imports i JOIN deparments d ON d.id = i.department_id
WHERE i.created_by = @by
GROUP BY d.shortName;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_ton_dau;
