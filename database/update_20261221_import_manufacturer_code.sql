-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 21/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Code NSX bắt buộc khi Nhập Hoá Chất - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_21_090000_add_manufacturer_code_to_chemical_imports
--
--   - Cột mới chemical_imports.manufacturer_code + chemical_import_histories.manufacturer_code.
--   - Modal Nhập / Điều chỉnh phiếu nhập hoá chất bắt buộc chọn Code NSX trong các Code đã khai
--     báo Cổng TTQG ở Danh Mục Hoá Chất Công Ty. Phiếu cũ để trống (NULL).
--
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB → tab SQL →
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn (cột đã có thì bỏ qua).
-- Upload code mới CÙNG LÚC với chạy script này (code mới đọc cột manufacturer_code, thiếu cột sẽ lỗi).
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;


-- -----------------------------------------------------------------------------
-- BƯỚC 1: Cột chemical_imports.manufacturer_code
-- -----------------------------------------------------------------------------
SET @wms_has_col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chemical_imports' AND COLUMN_NAME = 'manufacturer_code'
);

SET @wms_sql := IF(@wms_has_col = 0,
    'ALTER TABLE `chemical_imports` ADD COLUMN `manufacturer_code` varchar(100) NULL DEFAULT NULL AFTER `supplier_id`',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql;
EXECUTE wms_stmt;
DEALLOCATE PREPARE wms_stmt;


-- -----------------------------------------------------------------------------
-- BƯỚC 2: Cột chemical_import_histories.manufacturer_code
-- -----------------------------------------------------------------------------
SET @wms_has_col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'chemical_import_histories' AND COLUMN_NAME = 'manufacturer_code'
);

SET @wms_sql := IF(@wms_has_col = 0,
    'ALTER TABLE `chemical_import_histories` ADD COLUMN `manufacturer_code` varchar(100) NULL DEFAULT NULL AFTER `supplier_id`',
    'SELECT 1');
PREPARE wms_stmt FROM @wms_sql;
EXECUTE wms_stmt;
DEALLOCATE PREPARE wms_stmt;


-- -----------------------------------------------------------------------------
-- BƯỚC 3: Ghi nhận migration vào bảng migrations (để php artisan migrate không chạy lại)
-- -----------------------------------------------------------------------------
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch
FROM (
    SELECT '2026_12_21_090000_add_manufacturer_code_to_chemical_imports' AS migration
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);


-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY: so_cot = 2, da_ghi_migration = 1
-- (Gộp 1 câu SELECT: phpMyAdmin sau câu SELECT FROM information_schema tự chuyển DB sang
--  information_schema, câu kế tiếp sẽ báo #1109 Unknown table 'MIGRATIONS'.)
-- -----------------------------------------------------------------------------
SELECT
    (SELECT COUNT(*) FROM `migrations` WHERE `migration` = '2026_12_21_090000_add_manufacturer_code_to_chemical_imports') AS da_ghi_migration,
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('chemical_imports', 'chemical_import_histories')
        AND COLUMN_NAME = 'manufacturer_code') AS so_cot;
