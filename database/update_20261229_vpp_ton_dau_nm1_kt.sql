-- =====================================================================
-- Tồn đầu kỳ VPP - NM1 (DB wms_nm1) - bộ phận KT (Kế Toán)
-- CHỈ CHẠY TRÊN DB NHÀ MÁY 1 (wms_nm1) - không chạy trên wms (NM2).
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\Ton Dau\DATA\NM1\VPP_NM1_TonDau_KT.xlsx (sheet KT)
--   24 mã có tồn (SL > 0), tổng SL 163, tồn tính đến hết 29/12/2026 (ngày chốt trong file)
--   254 mã còn lại ghi 0 -> không tạo lô.
-- Độc lập với update_20261225_vpp_ton_dau_nm1_wh.sql (chạy trước / sau đều được).
-- Mỗi dòng = 1 lô (mã xuất nhập P-<phòng>-xxxxxxxxxx), đã KIỂM TRA ĐẠT, không định khu (location_id NULL),
-- kèm 1 dòng lịch sử "Thêm mới" ở vpp_import_histories.
-- Chạy lại nhiều lần được: mã xuất nhập cố định, dòng đã có thì bỏ qua.
-- Phòng / danh mục tìm theo tên tắt phòng + mã DM VPP (không dùng id).
-- Gỡ: DELETE h FROM vpp_import_histories h JOIN vpp_imports i ON i.id = h.vpp_import_id
--        WHERE i.created_by = 'Import TonDau VPP NM1 KT 20261229 (system)';
--     DELETE FROM vpp_imports WHERE created_by = 'Import TonDau VPP NM1 KT 20261229 (system)';
-- Chạy: mysql --default-character-set=utf8mb4 -u<user> -p wms_nm1 < update_20261229_vpp_ton_dau_nm1_kt.sql
--       (thay wms_nm1 bằng tên DB của server NM1 nếu khác)
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @by := 'Import TonDau VPP NM1 KT 20261229 (system)';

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
('P-39-X65MH7DBRP', 'KT', 'P00015', 10, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Băng keo trong 1.5F (cuộn)
('P-39-CV9DK02WR5', 'KT', 'P00016', 3, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Băng keo trong 4.8F (cuộn)
('P-39-0R4MXYPFNV', 'KT', 'P00022', 3, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Bao rác (3 cuộn/kg) NHỎ (cuộn)
('P-39-2PVR8RSP0F', 'KT', 'P00033', 40, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Bìa lá PLUS dày Khổ A4 (cái)
('P-39-PQ57MW2B5T', 'KT', 'P00034', 1, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Bìa lổ NT (1 xấp 100 cái) (xấp)
('P-39-HVMBQ0BR5R', 'KT', 'P00040', 20, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Bìa nút Khổ A4 (cái)
('P-39-VTFDKMMYPF', 'KT', 'P00041', 20, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Bìa nút Khổ F (cái)
('P-39-FSQ7XV37R4', 'KT', 'P00075', 2, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Film phân trang PROTONI 5 màu (xấp)
('P-39-JRTM5P1R09', 'KT', 'P00086', 10, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Giấy in/photo EXCEL A5 - 70 gsm (ram)
('P-39-F523VMP0CV', 'KT', 'P00088', 5, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Giấy in/photo PLUS A4 - 70 gsm (ram)
('P-39-914YTRMB9R', 'KT', 'P00095', 2, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Giấy NOTE 1.5 " x 2 " (xấp)
('P-39-QZH03SJHKP', 'KT', 'P00101', 1, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Gôm PENTEL EH03 ; Steadler nhỏ (viên)
('P-39-TT4MY6XHWK', 'KT', 'P00102', 5, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Hồ nước Queen (chai)
('P-39-6FVG3SVBFN', 'KT', 'P00111', 5, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Kẹp bướm ECHO 19 mm (hộp)
('P-39-3RZK8MNP0V', 'KT', 'P00112', 1, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Kẹp bướm ECHO 25 mm (hộp)
('P-39-DB0J3CD5N5', 'KT', 'P00114', 1, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Kẹp bướm ECHO 41 mm (hộp)
('P-39-G1V09K5VQP', 'KT', 'P00115', 1, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Kẹp bướm ECHO 51 mm (hộp)
('P-39-FJNQFJJSQR', 'KT', 'P00116', 10, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Kẹp giấy (kim kẹp) TAM GIÁC C62 (hộp)
('P-39-F6PPFDQPBQ', 'KT', 'P00122', 10, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Kim bấm Plus Số 10 (hộp)
('P-39-NDJYZWFXBV', 'KT', 'P00156', 1, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Nước lau sàn Gift (xanh) (chai)
('P-39-6TXNCDHFPP', 'KT', 'P00186', 3, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Tập STARBOOK 200 Trang (quyển)
('P-39-DJ4RZX6069', 'KT', 'P00187', 3, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Tập STARBOOK 96 Trang (quyển)
('P-39-242TV26G92', 'KT', 'P00203', 4, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026'),  -- Viết bi TL0.27 xanh (cây)
('P-39-VYZSHQB37G', 'KT', 'P00204', 2, '2026-12-29', '[TỒN ĐẦU KỲ] File VPP_NM1_TonDau_KT.xlsx, tồn tính đến hết 29/12/2026');  -- Viết chì gỗ Steadler (cây)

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

-- Kết quả: KT 24 lô / tổng SL 163
SELECT d.shortName AS phong, COUNT(*) AS so_lo, SUM(i.amount) AS tong_sl, MIN(i.imported_date) AS ngay_nhap
FROM vpp_imports i JOIN deparments d ON d.id = i.department_id
WHERE i.created_by = @by
GROUP BY d.shortName;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_ton_dau;
