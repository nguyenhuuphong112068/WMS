-- =============================================================================
-- NẠP DANH MỤC KHO VPP TRANG PHỤC VÀO DM VPP NHÀ MÁY 1 - 18/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\DM VPP\DANH MUC KHO VPP TRANG PHUC - NM1.xlsx (55 mục)
--
-- CHỈ CHẠY TRÊN CSDL wms_nm1 (công ty 1). Chạy nhầm CSDL khác thì script không ghi gì.
-- NÊN CHẠY SAU update_20261216_vpp_catalog_nm1.sql (223 mã HOC MON) để mã P nối tiếp sau P00223.
--   0. Đơn vị tính: thêm cái / xấp / kg nếu CSDL chưa có.
--   1. Tên VPP: thêm 55 tên theo file (tên đã có thì dùng lại). KHÔNG xoá tên VPP nào.
--   2. Danh mục VPP công ty: mỗi tên 1 mã, sinh mã P tiếp theo số lớn nhất đang có theo thứ tự file;
--      tên đã có mã thì giữ nguyên mã cũ; nhóm theo cột PHÂN NHÓM (Nhóm 5), bộ phận mua hàng = Hành Chánh, đã duyệt.
--   3. VPP của phòng: bù dòng (phòng, mã) còn thiếu cho MỌI phòng ban.
-- Không nạp tồn, không khai định khu (file không có).
-- Chạy lại nhiều lần vẫn an toàn. NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- phpMyAdmin: bấm chọn DB wms_nm1 ở cột trái (KIỂM TRA tên DB trên tiêu đề) -> tab Nhập chọn file này.
-- =============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @wms_now := CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00');
SET @actor := 'Import Trang Phuc NM1 (system)';

-- Chốt an toàn: chỉ ghi khi CSDL chỉ có công ty id = 1 (wms_nm1)
SET @ok := ((SELECT COUNT(*) FROM companies WHERE id = 1) = 1
        AND (SELECT COUNT(*) FROM companies WHERE id <> 1) = 0);
SELECT IF(@ok, 'OK - CSDL nhà máy 1, bắt đầu cập nhật', 'DỪNG - đây KHÔNG phải CSDL wms_nm1 (nhà máy 1), script không ghi gì') AS kiem_tra_csdl;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_dp;
CREATE TEMPORARY TABLE tmp_vpp_dp (
  stt int NOT NULL,
  src varchar(150) NOT NULL,
  name varchar(255) NOT NULL,
  unit_short varchar(100) NOT NULL,
  grp varchar(5) NOT NULL,
  name_id bigint unsigned NULL,
  unit_id bigint unsigned NULL,
  cat_id bigint unsigned NULL,
  is_new tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (stt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_vpp_dp (stt, src, name, unit_short, grp) VALUES
(1, 'file TRANG PHUC NM1 dòng 2', 'Bẫy keo chuột', 'cái', '5'),
(2, 'file TRANG PHUC NM1 dòng 3', 'Bẫy bả chuột', 'kg', '5'),
(3, 'file TRANG PHUC NM1 dòng 4', 'Bẫy lồng chuột', 'cái', '5'),
(4, 'file TRANG PHUC NM1 dòng 5', 'Vải xanh - 1m1', 'xấp', '5'),
(5, 'file TRANG PHUC NM1 dòng 6', 'Vải xanh - 1m2', 'xấp', '5'),
(6, 'file TRANG PHUC NM1 dòng 7', 'Áo sơ mi trắng nữ - XS', 'cái', '5'),
(7, 'file TRANG PHUC NM1 dòng 8', 'Áo sơ mi trắng nữ - S', 'cái', '5'),
(8, 'file TRANG PHUC NM1 dòng 9', 'Áo sơ mi trắng nữ - M', 'cái', '5'),
(9, 'file TRANG PHUC NM1 dòng 10', 'Áo sơ mi trắng nữ - L', 'cái', '5'),
(10, 'file TRANG PHUC NM1 dòng 11', 'Áo sơ mi trắng nữ - XL', 'cái', '5'),
(11, 'file TRANG PHUC NM1 dòng 12', 'Áo sơ mi trắng nữ - 2XL', 'cái', '5'),
(12, 'file TRANG PHUC NM1 dòng 13', 'Áo sơ mi trắng nữ - 3XL', 'cái', '5'),
(13, 'file TRANG PHUC NM1 dòng 14', 'Áo sơ mi trắng nữ - 4XL', 'cái', '5'),
(14, 'file TRANG PHUC NM1 dòng 15', 'Áo sơ mi trắng nữ - 5XL', 'cái', '5'),
(15, 'file TRANG PHUC NM1 dòng 16', 'Áo sơ mi trắng nam - XS', 'cái', '5'),
(16, 'file TRANG PHUC NM1 dòng 17', 'Áo sơ mi trắng nam - S', 'cái', '5'),
(17, 'file TRANG PHUC NM1 dòng 18', 'Áo sơ mi trắng nam - M', 'cái', '5'),
(18, 'file TRANG PHUC NM1 dòng 19', 'Áo sơ mi trắng nam - L', 'cái', '5'),
(19, 'file TRANG PHUC NM1 dòng 20', 'Áo sơ mi trắng nam - XL', 'cái', '5'),
(20, 'file TRANG PHUC NM1 dòng 21', 'Áo sơ mi trắng nam - 2XL', 'cái', '5'),
(21, 'file TRANG PHUC NM1 dòng 22', 'Áo sơ mi trắng nam - 3XL', 'cái', '5'),
(22, 'file TRANG PHUC NM1 dòng 23', 'Áo sơ mi trắng nam - 4XL', 'cái', '5'),
(23, 'file TRANG PHUC NM1 dòng 24', 'Áo sơ mi trắng nam - 5XL', 'cái', '5'),
(24, 'file TRANG PHUC NM1 dòng 25', 'Áo thun xanh nam - S', 'cái', '5'),
(25, 'file TRANG PHUC NM1 dòng 26', 'Áo thun xanh nam - M', 'cái', '5'),
(26, 'file TRANG PHUC NM1 dòng 27', 'Áo thun xanh nam - L', 'cái', '5'),
(27, 'file TRANG PHUC NM1 dòng 28', 'Áo thun xanh nam - XL', 'cái', '5'),
(28, 'file TRANG PHUC NM1 dòng 29', 'Áo thun xanh nam - 2XL', 'cái', '5'),
(29, 'file TRANG PHUC NM1 dòng 30', 'Áo thun xanh nam - 3XL', 'cái', '5'),
(30, 'file TRANG PHUC NM1 dòng 31', 'Áo thun xanh nam - 4XL', 'cái', '5'),
(31, 'file TRANG PHUC NM1 dòng 32', 'Áo thun xanh nam - 5XL', 'cái', '5'),
(32, 'file TRANG PHUC NM1 dòng 33', 'Áo thun xanh nữ - S', 'cái', '5'),
(33, 'file TRANG PHUC NM1 dòng 34', 'Áo thun xanh nữ - M', 'cái', '5'),
(34, 'file TRANG PHUC NM1 dòng 35', 'Áo thun xanh nữ - L', 'cái', '5'),
(35, 'file TRANG PHUC NM1 dòng 36', 'Áo thun xanh nữ - XL', 'cái', '5'),
(36, 'file TRANG PHUC NM1 dòng 37', 'Áo thun xanh nữ - 2XL', 'cái', '5'),
(37, 'file TRANG PHUC NM1 dòng 38', 'Áo thun xanh nữ - 3XL', 'cái', '5'),
(38, 'file TRANG PHUC NM1 dòng 39', 'Áo thun xanh nữ - 4XL', 'cái', '5'),
(39, 'file TRANG PHUC NM1 dòng 40', 'Áo thun xanh nữ - 5XL', 'cái', '5'),
(40, 'file TRANG PHUC NM1 dòng 41', 'Áo thun vàng nam - S', 'cái', '5'),
(41, 'file TRANG PHUC NM1 dòng 42', 'Áo thun vàng nam - M', 'cái', '5'),
(42, 'file TRANG PHUC NM1 dòng 43', 'Áo thun vàng nam - L', 'cái', '5'),
(43, 'file TRANG PHUC NM1 dòng 44', 'Áo thun vàng nam - XL', 'cái', '5'),
(44, 'file TRANG PHUC NM1 dòng 45', 'Áo thun vàng nam - 2XL', 'cái', '5'),
(45, 'file TRANG PHUC NM1 dòng 46', 'Áo thun vàng nam - 3XL', 'cái', '5'),
(46, 'file TRANG PHUC NM1 dòng 47', 'Áo thun vàng nam - 4XL', 'cái', '5'),
(47, 'file TRANG PHUC NM1 dòng 48', 'Áo thun vàng nam - 5XL', 'cái', '5'),
(48, 'file TRANG PHUC NM1 dòng 49', 'Áo thun vàng nữ - S', 'cái', '5'),
(49, 'file TRANG PHUC NM1 dòng 50', 'Áo thun vàng nữ - M', 'cái', '5'),
(50, 'file TRANG PHUC NM1 dòng 51', 'Áo thun vàng nữ - L', 'cái', '5'),
(51, 'file TRANG PHUC NM1 dòng 52', 'Áo thun vàng nữ - XL', 'cái', '5'),
(52, 'file TRANG PHUC NM1 dòng 53', 'Áo thun vàng nữ - 2XL', 'cái', '5'),
(53, 'file TRANG PHUC NM1 dòng 54', 'Áo thun vàng nữ - 3XL', 'cái', '5'),
(54, 'file TRANG PHUC NM1 dòng 55', 'Áo thun vàng nữ - 4XL', 'cái', '5'),
(55, 'file TRANG PHUC NM1 dòng 56', 'Áo thun vàng nữ - 5XL', 'cái', '5');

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
('kg', 'Kilogram', 'mass', 1000);

INSERT INTO units (short_name, name, unit_group, factor_to_base, app_status, status_id,
                   created_by, approved_by, approved_at, created_at, updated_at)
SELECT u.short_name, u.name, u.unit_group, u.factor, 'approved', 1, @actor, @actor, @wms_now, @wms_now, @wms_now
FROM tmp_vpp_dp_unit u
WHERE @ok
  AND NOT EXISTS (SELECT 1 FROM units x WHERE BINARY x.short_name = BINARY u.short_name OR x.name = u.name);

INSERT INTO datamaster_histories (table_name, record_id, action, snapshot, change_note, created_by, created_at)
SELECT 'units', x.id, 'Thêm mới',
       CONCAT('{"Ký hiệu":"', x.short_name, '","Tên đơn vị tính":"', x.name,
              '","Nhóm đơn vị":"', IF(x.unit_group = 'mass', 'Khối lượng', 'Đếm \\/ Bao bì'), '","Hệ số quy đổi":"', x.factor_to_base,
              '","Trạng thái duyệt":"Đã duyệt","Trạng thái sử dụng":"Hoạt động"}'),
       CONCAT('Khai báo mới đơn vị tính: ', x.short_name, ' (nạp DM VPP trang phục NM1).'), @actor, @wms_now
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
       CONCAT('Khai báo mới tên VPP: ', n.name, ' (nạp DM VPP trang phục NM1).'),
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
       @actor, @actor, @actor, @wms_now, @wms_now, @wms_now, CONCAT('{"group":"', t.grp, '"}'), 'admin'
FROM tmp_vpp_dp t JOIN tmp_vpp_dp_rank r ON r.stt = t.stt
WHERE @ok AND t.name_id IS NOT NULL AND t.unit_id IS NOT NULL
ORDER BY t.stt;

UPDATE tmp_vpp_dp t JOIN vpp_categories c ON c.vpp_names_id = t.name_id SET t.cat_id = c.id;

INSERT INTO vpp_category_histories (vpp_category_id, action, code, vpp_names_id, unit_id, classification,
       purchasing_department, app_status, status_id, change_note, created_by, created_at)
SELECT c.id, 'Thêm mới', c.code, c.vpp_names_id, c.unit_id, c.classification, c.purchasing_department,
       c.app_status, c.status_id,
       CONCAT('Khai báo mới danh mục VPP công ty, mã ', c.code, ' (nạp DM VPP trang phục NM1, ', t.src, ').'),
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
