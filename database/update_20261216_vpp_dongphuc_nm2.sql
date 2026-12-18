-- =============================================================================
-- NẠP DANH MỤC ĐỒNG PHỤC VÀO DM VPP NHÀ MÁY 2 - 16/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\DM VPP\ĐỒNG PHUC.xlsx (96 mã, mỗi size 1 mã)
--        + 2 mục bổ sung: Bẫy keo chuột, Bẫy keo đèn (ĐVT Tấm)
--
-- CHỈ CHẠY TRÊN CSDL wms (công ty 2). Chạy nhầm CSDL khác thì script không ghi gì.
--   0. Đơn vị tính: thêm cái / xấp / tấm nếu CSDL chưa có.
--   1. Tên VPP: thêm 98 tên (96 đồng phục dạng "MẶT HÀNG - SIZE" (vd ÁO THUN XANH NAM - XL) + 2 mục bổ sung); tên đã có thì dùng lại.
--      KHÔNG xoá tên VPP nào.
--   2. Danh mục VPP công ty: mỗi tên 1 mã, sinh mã P tiếp theo số lớn nhất đang có theo thứ tự file;
--      tên đã có mã thì giữ nguyên mã cũ (vd Bẫy keo chuột P00079, Bẫy keo đèn P00080 ở local);
--      Nhóm 5 - Mua hàng khi có nhu cầu, bộ phận mua hàng = Hành Chánh, đã duyệt, ĐVT Cái / Xấp / Tấm.
--   3. VPP của phòng: bù dòng (phòng, mã) còn thiếu cho MỌI phòng ban.
-- Không nạp tồn, không khai định khu.
-- Chạy lại nhiều lần vẫn an toàn. NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- phpMyAdmin: chọn DB wms -> tab Nhập chọn file này (hoặc tab SQL dán toàn bộ).
-- =============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @wms_now := CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00');
SET @actor := 'Import Dong Phuc NM2 (system)';

-- Chốt an toàn: chỉ ghi khi CSDL chỉ có công ty id = 2 (wms)
SET @ok := ((SELECT COUNT(*) FROM companies WHERE id = 2) = 1
        AND (SELECT COUNT(*) FROM companies WHERE id <> 2) = 0);
SELECT IF(@ok, 'OK - CSDL nhà máy 2, bắt đầu cập nhật', 'DỪNG - đây KHÔNG phải CSDL wms (nhà máy 2), script không ghi gì') AS kiem_tra_csdl;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_dp;
CREATE TEMPORARY TABLE tmp_vpp_dp (
  stt int NOT NULL,
  src varchar(100) NOT NULL,
  name varchar(255) NOT NULL,
  unit_short varchar(100) NOT NULL,
  name_id bigint unsigned NULL,
  unit_id bigint unsigned NULL,
  cat_id bigint unsigned NULL,
  is_new tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (stt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_vpp_dp (stt, src, name, unit_short) VALUES
(1, 'file ĐỒNG PHUC.xlsx dòng 4', 'ÁO THUN XANH NAM - XS', 'cái'),
(2, 'file ĐỒNG PHUC.xlsx dòng 5', 'ÁO THUN XANH NAM - S', 'cái'),
(3, 'file ĐỒNG PHUC.xlsx dòng 6', 'ÁO THUN XANH NAM - M', 'cái'),
(4, 'file ĐỒNG PHUC.xlsx dòng 7', 'ÁO THUN XANH NAM - L', 'cái'),
(5, 'file ĐỒNG PHUC.xlsx dòng 8', 'ÁO THUN XANH NAM - XL', 'cái'),
(6, 'file ĐỒNG PHUC.xlsx dòng 9', 'ÁO THUN XANH NAM - 2XL', 'cái'),
(7, 'file ĐỒNG PHUC.xlsx dòng 10', 'ÁO THUN XANH NAM - 3XL', 'cái'),
(8, 'file ĐỒNG PHUC.xlsx dòng 11', 'ÁO THUN XANH NAM - 4XL', 'cái'),
(9, 'file ĐỒNG PHUC.xlsx dòng 12', 'ÁO THUN XANH NAM - 5XL', 'cái'),
(10, 'file ĐỒNG PHUC.xlsx dòng 13', 'ÁO THUN XANH NỮ - XS', 'cái'),
(11, 'file ĐỒNG PHUC.xlsx dòng 14', 'ÁO THUN XANH NỮ - S', 'cái'),
(12, 'file ĐỒNG PHUC.xlsx dòng 15', 'ÁO THUN XANH NỮ - M', 'cái'),
(13, 'file ĐỒNG PHUC.xlsx dòng 16', 'ÁO THUN XANH NỮ - L', 'cái'),
(14, 'file ĐỒNG PHUC.xlsx dòng 17', 'ÁO THUN XANH NỮ - XL', 'cái'),
(15, 'file ĐỒNG PHUC.xlsx dòng 18', 'ÁO THUN XANH NỮ - 2XL', 'cái'),
(16, 'file ĐỒNG PHUC.xlsx dòng 19', 'ÁO THUN XANH NỮ - 3XL', 'cái'),
(17, 'file ĐỒNG PHUC.xlsx dòng 20', 'ÁO THUN XANH NỮ - 4XL', 'cái'),
(18, 'file ĐỒNG PHUC.xlsx dòng 21', 'ÁO THUN XANH NỮ - 5XL', 'cái'),
(19, 'file ĐỒNG PHUC.xlsx dòng 22', 'ÁO THUN VÀNG NAM - XS', 'cái'),
(20, 'file ĐỒNG PHUC.xlsx dòng 23', 'ÁO THUN VÀNG NAM - S', 'cái'),
(21, 'file ĐỒNG PHUC.xlsx dòng 24', 'ÁO THUN VÀNG NAM - M', 'cái'),
(22, 'file ĐỒNG PHUC.xlsx dòng 25', 'ÁO THUN VÀNG NAM - L', 'cái'),
(23, 'file ĐỒNG PHUC.xlsx dòng 26', 'ÁO THUN VÀNG NAM - XL', 'cái'),
(24, 'file ĐỒNG PHUC.xlsx dòng 27', 'ÁO THUN VÀNG NAM - 2XL', 'cái'),
(25, 'file ĐỒNG PHUC.xlsx dòng 28', 'ÁO THUN VÀNG NAM - 3XL', 'cái'),
(26, 'file ĐỒNG PHUC.xlsx dòng 29', 'ÁO THUN VÀNG NAM - 4XL', 'cái'),
(27, 'file ĐỒNG PHUC.xlsx dòng 30', 'ÁO THUN VÀNG NAM - 5XL', 'cái'),
(28, 'file ĐỒNG PHUC.xlsx dòng 31', 'ÁO THUN VÀNG NAM - 6XL', 'cái'),
(29, 'file ĐỒNG PHUC.xlsx dòng 32', 'ÁO THUN VÀNG NỮ - XS', 'cái'),
(30, 'file ĐỒNG PHUC.xlsx dòng 33', 'ÁO THUN VÀNG NỮ - S', 'cái'),
(31, 'file ĐỒNG PHUC.xlsx dòng 34', 'ÁO THUN VÀNG NỮ - M', 'cái'),
(32, 'file ĐỒNG PHUC.xlsx dòng 35', 'ÁO THUN VÀNG NỮ - L', 'cái'),
(33, 'file ĐỒNG PHUC.xlsx dòng 36', 'ÁO THUN VÀNG NỮ - XL', 'cái'),
(34, 'file ĐỒNG PHUC.xlsx dòng 37', 'ÁO THUN VÀNG NỮ - 2XL', 'cái'),
(35, 'file ĐỒNG PHUC.xlsx dòng 38', 'ÁO THUN VÀNG NỮ - 3XL', 'cái'),
(36, 'file ĐỒNG PHUC.xlsx dòng 39', 'ÁO THUN VÀNG NỮ - 4XL', 'cái'),
(37, 'file ĐỒNG PHUC.xlsx dòng 40', 'ÁO THUN VÀNG NỮ - 5XL', 'cái'),
(38, 'file ĐỒNG PHUC.xlsx dòng 41', 'ÁO SƠ MI NAM - XS', 'cái'),
(39, 'file ĐỒNG PHUC.xlsx dòng 42', 'ÁO SƠ MI NAM - S', 'cái'),
(40, 'file ĐỒNG PHUC.xlsx dòng 43', 'ÁO SƠ MI NAM - M', 'cái'),
(41, 'file ĐỒNG PHUC.xlsx dòng 44', 'ÁO SƠ MI NAM - L', 'cái'),
(42, 'file ĐỒNG PHUC.xlsx dòng 45', 'ÁO SƠ MI NAM - XL', 'cái'),
(43, 'file ĐỒNG PHUC.xlsx dòng 46', 'ÁO SƠ MI NAM - 2XL', 'cái'),
(44, 'file ĐỒNG PHUC.xlsx dòng 47', 'ÁO SƠ MI NAM - 3XL', 'cái'),
(45, 'file ĐỒNG PHUC.xlsx dòng 48', 'ÁO SƠ MI NAM - 4XL', 'cái'),
(46, 'file ĐỒNG PHUC.xlsx dòng 49', 'ÁO SƠ MI NAM - 5XL', 'cái'),
(47, 'file ĐỒNG PHUC.xlsx dòng 50', 'ÁO SƠ MI NỮ - XS', 'cái'),
(48, 'file ĐỒNG PHUC.xlsx dòng 51', 'ÁO SƠ MI NỮ - S', 'cái'),
(49, 'file ĐỒNG PHUC.xlsx dòng 52', 'ÁO SƠ MI NỮ - M', 'cái'),
(50, 'file ĐỒNG PHUC.xlsx dòng 53', 'ÁO SƠ MI NỮ - L', 'cái'),
(51, 'file ĐỒNG PHUC.xlsx dòng 54', 'ÁO SƠ MI NỮ - XL', 'cái'),
(52, 'file ĐỒNG PHUC.xlsx dòng 55', 'ÁO SƠ MI NỮ - 2XL', 'cái'),
(53, 'file ĐỒNG PHUC.xlsx dòng 56', 'ÁO SƠ MI NỮ - 3XL', 'cái'),
(54, 'file ĐỒNG PHUC.xlsx dòng 57', 'ÁO SƠ MI NỮ - 4XL', 'cái'),
(55, 'file ĐỒNG PHUC.xlsx dòng 58', 'ÁO SƠ MI NỮ - 5XL', 'cái'),
(56, 'file ĐỒNG PHUC.xlsx dòng 59', 'ÁO SƠ MI NỮ - 6XL', 'cái'),
(57, 'file ĐỒNG PHUC.xlsx dòng 60', 'ÁO SƠ MI KHÔNG LOGO (NAM) - M', 'cái'),
(58, 'file ĐỒNG PHUC.xlsx dòng 61', 'ÁO SƠ MI KHÔNG LOGO (NAM) - L', 'cái'),
(59, 'file ĐỒNG PHUC.xlsx dòng 62', 'ÁO SƠ MI KHÔNG LOGO (NAM) - XL', 'cái'),
(60, 'file ĐỒNG PHUC.xlsx dòng 63', 'ÁO SƠ MI KHÔNG LOGO (NAM) - 2XL', 'cái'),
(61, 'file ĐỒNG PHUC.xlsx dòng 64', 'ÁO SƠ MI KHÔNG LOGO (NỮ) - M', 'cái'),
(62, 'file ĐỒNG PHUC.xlsx dòng 65', 'ÁO SƠ MI KHÔNG LOGO (NỮ) - L', 'cái'),
(63, 'file ĐỒNG PHUC.xlsx dòng 66', 'ÁO SƠ MI KHÔNG LOGO (NỮ) - XL', 'cái'),
(64, 'file ĐỒNG PHUC.xlsx dòng 67', 'ÁO SƠ MI KHÔNG LOGO (NỮ) - 2XL', 'cái'),
(65, 'file ĐỒNG PHUC.xlsx dòng 68', 'ÁO SƠ MI KHÔNG LOGO (NỮ) - 3XL', 'cái'),
(66, 'file ĐỒNG PHUC.xlsx dòng 69', 'QUẦN NAM - XS', 'cái'),
(67, 'file ĐỒNG PHUC.xlsx dòng 70', 'QUẦN NAM - S', 'cái'),
(68, 'file ĐỒNG PHUC.xlsx dòng 71', 'QUẦN NAM - M', 'cái'),
(69, 'file ĐỒNG PHUC.xlsx dòng 72', 'QUẦN NAM - L', 'cái'),
(70, 'file ĐỒNG PHUC.xlsx dòng 73', 'QUẦN NAM - XL', 'cái'),
(71, 'file ĐỒNG PHUC.xlsx dòng 74', 'QUẦN NAM - 2XL', 'cái'),
(72, 'file ĐỒNG PHUC.xlsx dòng 75', 'QUẦN NAM - 3XL', 'cái'),
(73, 'file ĐỒNG PHUC.xlsx dòng 76', 'QUẦN NAM - 4XL', 'cái'),
(74, 'file ĐỒNG PHUC.xlsx dòng 77', 'QUẦN NỮ - XS', 'cái'),
(75, 'file ĐỒNG PHUC.xlsx dòng 78', 'QUẦN NỮ - S', 'cái'),
(76, 'file ĐỒNG PHUC.xlsx dòng 79', 'QUẦN NỮ - M', 'cái'),
(77, 'file ĐỒNG PHUC.xlsx dòng 80', 'QUẦN NỮ - L', 'cái'),
(78, 'file ĐỒNG PHUC.xlsx dòng 81', 'QUẦN NỮ - XL', 'cái'),
(79, 'file ĐỒNG PHUC.xlsx dòng 82', 'QUẦN NỮ - 2XL', 'cái'),
(80, 'file ĐỒNG PHUC.xlsx dòng 83', 'QUẦN NỮ - 3XL', 'cái'),
(81, 'file ĐỒNG PHUC.xlsx dòng 84', 'QUẦN NỮ - 4XL', 'cái'),
(82, 'file ĐỒNG PHUC.xlsx dòng 85', 'VÁY NỮ - XS', 'cái'),
(83, 'file ĐỒNG PHUC.xlsx dòng 86', 'VÁY NỮ - S', 'cái'),
(84, 'file ĐỒNG PHUC.xlsx dòng 87', 'VÁY NỮ - M', 'cái'),
(85, 'file ĐỒNG PHUC.xlsx dòng 88', 'VÁY NỮ - L', 'cái'),
(86, 'file ĐỒNG PHUC.xlsx dòng 89', 'VÁY NỮ - XL', 'cái'),
(87, 'file ĐỒNG PHUC.xlsx dòng 90', 'VÁY NỮ - 2XL', 'cái'),
(88, 'file ĐỒNG PHUC.xlsx dòng 91', 'VÁY NỮ - 3XL', 'cái'),
(89, 'file ĐỒNG PHUC.xlsx dòng 92', 'VÁY NỮ - 4XL', 'cái'),
(90, 'file ĐỒNG PHUC.xlsx dòng 93', 'VẢI XANH - 1m1', 'xấp'),
(91, 'file ĐỒNG PHUC.xlsx dòng 94', 'VẢI XANH - 1m2', 'xấp'),
(92, 'file ĐỒNG PHUC.xlsx dòng 95', 'VẢI XANH - 1m3', 'xấp'),
(93, 'file ĐỒNG PHUC.xlsx dòng 96', 'VẢI XANH - 1m4', 'xấp'),
(94, 'file ĐỒNG PHUC.xlsx dòng 97', 'VẢI XANH - 2m', 'xấp'),
(95, 'file ĐỒNG PHUC.xlsx dòng 98', 'VẢI XANH - 2m4', 'xấp'),
(96, 'file ĐỒNG PHUC.xlsx dòng 99', 'VẢI XANH - 3m', 'xấp'),
(97, 'bổ sung theo yêu cầu 16/12/2026', 'Bẫy keo chuột', 'tấm'),
(98, 'bổ sung theo yêu cầu 16/12/2026', 'Bẫy keo đèn', 'tấm');

-- -----------------------------------------------------------------------------
-- BƯỚC 0: Đơn vị tính còn thiếu - so khớp đúng ký hiệu có dấu
-- -----------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS tmp_vpp_dp_unit;
CREATE TEMPORARY TABLE tmp_vpp_dp_unit (
  short_name varchar(100) NOT NULL, name varchar(255) NOT NULL,
  unit_group varchar(20) NOT NULL, factor decimal(18,6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO tmp_vpp_dp_unit VALUES
('cái', 'Cái/Chiếc', 'count', 1),
('xấp', 'Xấp', 'count', 1),
('tấm', 'Tấm', 'count', 1);

INSERT INTO units (short_name, name, unit_group, factor_to_base, app_status, status_id,
                   created_by, approved_by, approved_at, created_at, updated_at)
SELECT u.short_name, u.name, u.unit_group, u.factor, 'approved', 1, @actor, @actor, @wms_now, @wms_now, @wms_now
FROM tmp_vpp_dp_unit u
WHERE @ok
  AND NOT EXISTS (SELECT 1 FROM units x WHERE BINARY x.short_name = BINARY u.short_name OR x.name = u.name);

INSERT INTO datamaster_histories (table_name, record_id, action, snapshot, change_note, created_by, created_at)
SELECT 'units', x.id, 'Thêm mới',
       CONCAT('{"Ký hiệu":"', x.short_name, '","Tên đơn vị tính":"', x.name,
              '","Nhóm đơn vị":"Đếm \\/ Bao bì","Hệ số quy đổi":"', x.factor_to_base,
              '","Trạng thái duyệt":"Đã duyệt","Trạng thái sử dụng":"Hoạt động"}'),
       CONCAT('Khai báo mới đơn vị tính: ', x.short_name, ' (nạp danh mục đồng phục NM2).'), @actor, @wms_now
FROM units x
WHERE @ok AND x.created_by = @actor
  AND NOT EXISTS (SELECT 1 FROM datamaster_histories h WHERE h.table_name = 'units' AND h.record_id = x.id);

UPDATE tmp_vpp_dp t JOIN units x ON BINARY x.short_name = BINARY t.unit_short SET t.unit_id = x.id;

-- -----------------------------------------------------------------------------
-- BƯỚC 1: Tên VPP
-- -----------------------------------------------------------------------------
INSERT INTO vpp_names (name, app_status, status_id, created_by, approved_by, approved_at, created_at, updated_at)
SELECT t.name, 'approved', 1, @actor, @actor, @wms_now, @wms_now, @wms_now
FROM tmp_vpp_dp t
WHERE @ok AND NOT EXISTS (SELECT 1 FROM vpp_names n WHERE n.name = t.name)
ORDER BY t.stt;

UPDATE tmp_vpp_dp t JOIN vpp_names n ON n.name = t.name SET t.name_id = n.id;

INSERT INTO datamaster_histories (table_name, record_id, action, snapshot, change_note, created_by, created_at)
SELECT 'vpp_names', n.id, 'Thêm mới',
       CONCAT('{"Tên VPP":"', REPLACE(REPLACE(n.name, '\\', '\\\\'), '"', '\\"'), '"}'),
       CONCAT('Khai báo mới tên VPP: ', n.name, ' (nạp danh mục đồng phục NM2).'),
       @actor, @wms_now
FROM vpp_names n JOIN tmp_vpp_dp t ON t.name_id = n.id
WHERE @ok AND n.created_by = @actor
  AND NOT EXISTS (SELECT 1 FROM datamaster_histories h WHERE h.table_name = 'vpp_names' AND h.record_id = n.id);

-- -----------------------------------------------------------------------------
-- BƯỚC 2: Danh mục VPP công ty
-- -----------------------------------------------------------------------------
UPDATE tmp_vpp_dp t JOIN vpp_categories c ON c.vpp_names_id = t.name_id SET t.cat_id = c.id;
UPDATE tmp_vpp_dp SET is_new = IF(cat_id IS NULL, 1, 0);

SET @base := (SELECT IFNULL(MAX(CAST(SUBSTRING(code, 2) AS UNSIGNED)), 0) FROM vpp_categories WHERE code LIKE 'P%');

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_dp_rank;
CREATE TEMPORARY TABLE tmp_vpp_dp_rank (stt int NOT NULL PRIMARY KEY, rn int NOT NULL) ENGINE=InnoDB;
SET @rn := 0;
INSERT INTO tmp_vpp_dp_rank (stt, rn)
SELECT s.stt, (@rn := @rn + 1) FROM (SELECT stt FROM tmp_vpp_dp WHERE is_new = 1 ORDER BY stt) s ORDER BY s.stt;

INSERT INTO vpp_categories (code, vpp_names_id, manufacturers_id, unit_id, app_status, status_id,
       created_by, updated_by, approved_by, approved_at, created_at, updated_at, classification, purchasing_department)
SELECT CONCAT('P', LPAD(CAST(@base + r.rn AS UNSIGNED), 5, '0')), t.name_id, NULL, t.unit_id, 'approved', 1,
       @actor, @actor, @actor, @wms_now, @wms_now, @wms_now, '{"group":"5"}', 'admin'
FROM tmp_vpp_dp t JOIN tmp_vpp_dp_rank r ON r.stt = t.stt
WHERE @ok AND t.name_id IS NOT NULL AND t.unit_id IS NOT NULL
ORDER BY t.stt;

UPDATE tmp_vpp_dp t JOIN vpp_categories c ON c.vpp_names_id = t.name_id SET t.cat_id = c.id;

INSERT INTO vpp_category_histories (vpp_category_id, action, code, vpp_names_id, unit_id, classification,
       purchasing_department, app_status, status_id, change_note, created_by, created_at)
SELECT c.id, 'Thêm mới', c.code, c.vpp_names_id, c.unit_id, c.classification, c.purchasing_department,
       c.app_status, c.status_id,
       CONCAT('Khai báo mới danh mục VPP công ty, mã ', c.code, ' (nạp danh mục đồng phục NM2, ', t.src, ').'),
       @actor, @wms_now
FROM vpp_categories c JOIN tmp_vpp_dp t ON t.cat_id = c.id
WHERE @ok AND c.created_by = @actor
  AND NOT EXISTS (SELECT 1 FROM vpp_category_histories h WHERE h.vpp_category_id = c.id AND h.action = 'Thêm mới');

-- -----------------------------------------------------------------------------
-- BƯỚC 3: VPP của phòng - mọi phòng ban đủ mọi mã (giống DepartmentVpp::syncRows)
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO vpp_department_categories (department_id, category_id, status_id, created_by, created_at, updated_at)
SELECT d.id, c.id, 1, @actor, @wms_now, @wms_now
FROM deparments d CROSS JOIN vpp_categories c
WHERE @ok
  AND NOT EXISTS (SELECT 1 FROM vpp_department_categories x WHERE x.department_id = d.id AND x.category_id = c.id);

-- -----------------------------------------------------------------------------
-- KẾT QUẢ
-- -----------------------------------------------------------------------------
SET @r_file := (SELECT COUNT(*) FROM tmp_vpp_dp);
SET @r_cat := (SELECT COUNT(*) FROM tmp_vpp_dp WHERE cat_id IS NOT NULL);
SET @r_nounit := (SELECT COUNT(*) FROM tmp_vpp_dp WHERE unit_id IS NULL);
SELECT
  @r_file AS dong_trong_file,
  @r_cat AS da_co_ma_vpp,
  @r_nounit AS thieu_dvt_phai_0,
  (SELECT MIN(code) FROM vpp_categories WHERE created_by = @actor) AS ma_dau,
  (SELECT MAX(code) FROM vpp_categories WHERE created_by = @actor) AS ma_cuoi,
  (SELECT COUNT(*) FROM vpp_names) AS tong_ten_vpp,
  (SELECT COUNT(*) FROM vpp_categories) AS tong_ma_vpp,
  (SELECT COUNT(*) FROM vpp_department_categories) AS tong_vpp_cua_phong;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_dp, tmp_vpp_dp_rank, tmp_vpp_dp_unit;
