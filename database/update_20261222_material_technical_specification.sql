-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 22/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Thông tin kỹ thuật Danh Mục Vật Tư Công Ty tối đa 255 ký tự - DÙNG CHUNG cho cả 2 nhà máy.
-- Gộp 1 migration: 2026_12_22_090000_widen_material_technical_specification
--
--   - material_categories.technical_specification          -> varchar(255) (NM2 server đã là 255)
--   - material_category_histories.technical_specification  -> varchar(255)
--
-- Chạy trên TỪNG CSDL công ty: chọn đúng database trước khi chạy (phpMyAdmin: chọn DB -> tab SQL ->
-- dán toàn bộ file này, hoặc tab Nhập chọn file này).
-- Script chạy lại nhiều lần vẫn an toàn (chỉ nới cột, không mất dữ liệu).
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;

ALTER TABLE `material_categories`
    MODIFY `technical_specification` varchar(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL;

ALTER TABLE `material_category_histories`
    MODIFY `technical_specification` varchar(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_22_090000_widen_material_technical_specification',
       (SELECT IFNULL(MAX(m.batch), 0) + 1 FROM (SELECT batch FROM `migrations`) m)
WHERE NOT EXISTS (
    SELECT 1 FROM (SELECT migration FROM `migrations`) x
    WHERE x.migration = '2026_12_22_090000_widen_material_technical_specification'
);
