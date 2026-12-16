-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 16/12/2026 (bổ sung)  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- VPP của phòng khai được MỘT HOẶC NHIỀU định khu - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_16_090000_create_vpp_department_category_location_table
--
--   - Bảng mới vpp_department_category_location: các định khu của một dòng VPP của phòng.
--   - Chép định khu đang khai (vpp_department_categories.default_location_id) sang bảng mới.
--   - Tách lô theo vị trí khi Xác nhận kiểm tra VPP KHÔNG cần đổi cấu trúc CSDL.
--
-- Độc lập với update_20261216.sql (chạy trước hay sau đều được).
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB → tab SQL →
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn (bảng / dữ liệu đã có thì bỏ qua).
-- Upload code mới CÙNG LÚC với chạy script này.
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;

-- Giờ hệ thống theo Asia/Ho_Chi_Minh (giống now() của Laravel), không phụ thuộc múi giờ MySQL server
SET @wms_now := CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00');


-- -----------------------------------------------------------------------------
-- BƯỚC 1: Bảng định khu của VPP của phòng
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vpp_department_category_location` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_category_id` bigint(20) unsigned NOT NULL,
  `location_id` bigint(20) unsigned NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vpp_dept_cat_location_unique` (`department_category_id`, `location_id`),
  KEY `vpp_dept_cat_location_location_id_index` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------------
-- BƯỚC 2: Chép định khu đang khai sang bảng mới (dòng nào đã có trong bảng mới thì bỏ qua)
-- -----------------------------------------------------------------------------
INSERT INTO `vpp_department_category_location`
    (`department_category_id`, `location_id`, `sort_order`, `created_by`, `created_at`, `updated_at`)
SELECT dc.id, dc.default_location_id, 0, 'Hệ thống', @wms_now, @wms_now
FROM `vpp_department_categories` dc
WHERE dc.default_location_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM `vpp_department_category_location` l WHERE l.department_category_id = dc.id
  );


-- -----------------------------------------------------------------------------
-- BƯỚC 3: Ghi nhận migration vào bảng migrations (để php artisan migrate không chạy lại)
-- -----------------------------------------------------------------------------
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch
FROM (
    SELECT '2026_12_16_090000_create_vpp_department_category_location_table' AS migration
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);


-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY (kết quả mong đợi ghi bên cạnh)
-- -----------------------------------------------------------------------------
SELECT
    (SELECT COUNT(*) FROM `vpp_department_categories` WHERE default_location_id IS NOT NULL) AS dong_co_dinh_khu,
    (SELECT COUNT(DISTINCT department_category_id) FROM `vpp_department_category_location`) AS dong_trong_bang_moi; -- 2 số bằng nhau
SELECT COUNT(*) AS da_ghi_migration FROM `migrations`
WHERE migration = '2026_12_16_090000_create_vpp_department_category_location_table'; -- 1
