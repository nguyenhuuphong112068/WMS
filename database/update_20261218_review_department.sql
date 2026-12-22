-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 18/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Duyệt Dữ Liệu Gốc / Danh mục theo BỘ PHẬN TẠO - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_18_140000_add_request_department_id_to_reviewable_tables
--
--   - Cột mới request_department_id (bộ phận tạo / sửa gần nhất) ở 10 bảng Dữ Liệu Gốc
--     + 3 bảng Danh mục công ty (hoá chất, chất chuẩn, vật tư).
--   - Đề nghị duyệt (trang chủ, Thông báo) và nút Duyệt chỉ dành cho Quản Lý Bộ Phận (DLG + DM)
--     hoặc Tổ Trưởng phụ trách module (DLG) của bộ phận đó.
--   - Danh mục đang chờ duyệt lấy lại bộ phận từ lịch sử gần nhất (có từ 14/12). Dữ liệu gốc cũ
--     để trống: ai có quyền duyệt cũng duyệt được như trước.
--
-- Chạy trên TỪNG CSDL công ty (phpMyAdmin: chọn DB → tab SQL → dán toàn bộ file này).
-- Script chạy lại nhiều lần vẫn an toàn (cột đã có thì bỏ qua).
-- Upload code mới CÙNG LÚC với chạy script này (code mới đọc cột request_department_id).
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- BƯỚC 1: Thêm cột request_department_id (chỉ khi chưa có)
-- -----------------------------------------------------------------------------
SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chem_names' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `chem_names` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `chem_names_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'active_ingredients' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `active_ingredients` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `active_ingredients_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'standard_names' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `standard_names` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `standard_names_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'material_names' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `material_names` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `material_names_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vpp_names' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `vpp_names` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `vpp_names_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'manufacturers' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `manufacturers` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `manufacturers_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'suppliers' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `suppliers` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `suppliers_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'packaging_specifications' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `packaging_specifications` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `packaging_specifications_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'units' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `units` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `units_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'storage_conditions' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `storage_conditions` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `storage_conditions_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chemical_categories' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `chemical_categories` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `chemical_categories_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'standard_categories' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `standard_categories` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `standard_categories_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

SET @wms_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'material_categories' AND COLUMN_NAME = 'request_department_id') = 0,
    'ALTER TABLE `material_categories` ADD COLUMN `request_department_id` bigint unsigned NULL AFTER `app_status`, ADD INDEX `material_categories_request_department_id_index` (`request_department_id`)',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql; EXECUTE wms_stmt; DEALLOCATE PREPARE wms_stmt;

-- -----------------------------------------------------------------------------
-- BƯỚC 2: Danh mục đang chờ duyệt - lấy bộ phận từ dòng lịch sử gần nhất (chỉ dòng còn trống)
-- -----------------------------------------------------------------------------
UPDATE `chemical_categories` c SET c.request_department_id = (
    SELECT h.department_id FROM `chemical_category_histories` h
    WHERE h.chemical_category_id = c.id AND h.department_id IS NOT NULL ORDER BY h.id DESC LIMIT 1
) WHERE c.app_status = 'pending' AND c.request_department_id IS NULL;

UPDATE `standard_categories` c SET c.request_department_id = (
    SELECT h.department_id FROM `standard_category_histories` h
    WHERE h.standard_category_id = c.id AND h.department_id IS NOT NULL ORDER BY h.id DESC LIMIT 1
) WHERE c.app_status = 'pending' AND c.request_department_id IS NULL;

UPDATE `material_categories` c SET c.request_department_id = (
    SELECT h.department_id FROM `material_category_histories` h
    WHERE h.material_category_id = c.id AND h.department_id IS NOT NULL ORDER BY h.id DESC LIMIT 1
) WHERE c.app_status = 'pending' AND c.request_department_id IS NULL;

-- -----------------------------------------------------------------------------
-- BƯỚC 3: Ghi nhận migration vào bảng migrations (để php artisan migrate không chạy lại)
-- -----------------------------------------------------------------------------
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch
FROM (
    SELECT '2026_12_18_140000_add_request_department_id_to_reviewable_tables' AS migration
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);

-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY: so_bang_co_cot = 13, da_ghi_migration = 1
-- -----------------------------------------------------------------------------
-- (Gộp 1 câu SELECT: phpMyAdmin sau câu SELECT FROM information_schema tự chuyển DB sang
--  information_schema, câu kế tiếp sẽ báo #1109 Unknown table 'MIGRATIONS'.)
SELECT
    (SELECT COUNT(*) FROM `migrations` WHERE `migration` = '2026_12_18_140000_add_request_department_id_to_reviewable_tables') AS da_ghi_migration,
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'request_department_id') AS so_bang_co_cot;
