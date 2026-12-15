-- =============================================================================
-- CẬP NHẬT CSDL NGÀY 15/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Đưa CSDL server lên cấu trúc hiện tại - DÙNG CHUNG cho cả 2 nhà máy (dump 15/12/2026):
--   - Nhà máy 2 (wms, mốc migration 2026_12_10_100000): chạy bước 1 → 7, bước 0A-0C tự bỏ qua
--   - Nhà máy 1 (mốc migration 2026_12_01_100000): chạy đủ bước 0A → 7
-- Gộp 9 migration:
--   0A. 2026_12_07_090000_create_role_permission_histories_table
--   0B. 2026_12_10_090000_add_is_vpp_store_to_deparments
--   0C. 2026_12_10_100000_add_vpp_request_urgent_permission
--   1. 2026_12_11_090000_drop_manufacturer_from_vpp_categories
--   2. 2026_12_12_090000_split_hc_department_from_vpp_store
--   3. 2026_12_12_100000_add_sent_at_to_vpp_transfer_requests
--   4. 2026_12_12_110000_drop_chemical_product_list_permissions
--   5. 2026_12_12_120000_update_quarantine_label_permission_descriptions
--   6. 2026_12_14_090000_add_department_id_to_category_histories
--
-- Chạy trên TỪNG CSDL công ty (vd. wms và wms_nm1): chọn đúng database trước khi chạy.
-- Script chạy lại nhiều lần vẫn an toàn (có kiểm tra tồn tại / dữ liệu đã có thì bỏ qua).
-- Upload code mới CÙNG LÚC với chạy script này.
-- NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- =============================================================================

SET NAMES utf8mb4;

-- Giờ hệ thống theo Asia/Ho_Chi_Minh (giống now() của Laravel), không phụ thuộc múi giờ MySQL server
SET @wms_now := CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00');

DELIMITER $$

-- Thủ tục phụ: thêm cột nếu chưa có
DROP PROCEDURE IF EXISTS wms_20261215_add_column $$
CREATE PROCEDURE wms_20261215_add_column(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_definition TEXT)
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
    ) THEN
        SET @wms_sql := CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE wms_stmt FROM @wms_sql;
        EXECUTE wms_stmt;
        DEALLOCATE PREPARE wms_stmt;
    END IF;
END $$

-- Thủ tục phụ: thêm chỉ mục nếu chưa có (p_definition vd. 'INDEX `ten` (`cot`)' hoặc 'UNIQUE `ten` (`cot`)')
DROP PROCEDURE IF EXISTS wms_20261215_add_index $$
CREATE PROCEDURE wms_20261215_add_index(IN p_table VARCHAR(64), IN p_index VARCHAR(64), IN p_definition TEXT)
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
    ) THEN
        SET @wms_sql := CONCAT('ALTER TABLE `', p_table, '` ADD ', p_definition);
        PREPARE wms_stmt FROM @wms_sql;
        EXECUTE wms_stmt;
        DEALLOCATE PREPARE wms_stmt;
    END IF;
END $$


-- -----------------------------------------------------------------------------
-- BƯỚC 0B (migration 2026_12_10_090000): Cờ "Giữ kho VPP" của phòng ban
--   Chỉ khi thêm cột lần đầu: gán sẵn cho phòng đang là bộ phận mua hàng Hành Chánh (purchasing_key = admin).
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS wms_20261215_vpp_store_flag $$
CREATE PROCEDURE wms_20261215_vpp_store_flag()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deparments' AND COLUMN_NAME = 'is_vpp_store'
    ) THEN
        ALTER TABLE `deparments` ADD COLUMN `is_vpp_store` TINYINT(1) NOT NULL DEFAULT 0 AFTER `purchasing_key`;
        UPDATE `deparments` SET `is_vpp_store` = 1 WHERE `purchasing_key` = 'admin';
    END IF;
END $$


-- -----------------------------------------------------------------------------
-- BƯỚC 0C (migration 2026_12_10_100000): Quyền "Gửi Đề Nghị VPP Đột Xuất" (export_vpp_request_urgent)
--   Quyền con của export_vpp_request; chỉ gán sẵn cho vai trò Admin, và chỉ lúc vừa tạo quyền.
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS wms_20261215_vpp_request_urgent $$
CREATE PROCEDURE wms_20261215_vpp_request_urgent(IN p_now DATETIME)
BEGIN
    DECLARE v_id BIGINT UNSIGNED;

    IF EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'export_vpp_request')
       AND NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'export_vpp_request_urgent') THEN

        INSERT INTO `permissions` (`permission_group`, `parent_id`, `name`, `display_name`, `description`, `created_at`, `updated_at`)
        SELECT
            p.`permission_group`,
            p.`id`,
            'export_vpp_request_urgent',
            'Gửi Đề Nghị VPP Đột Xuất',
            CONCAT(
                'Gửi đề nghị cấp phát VPP đến HC vào bất kỳ ngày nào trong tháng: nút Gửi đề nghị ở modal tạo / điều chỉnh đề nghị, nút gửi phiếu Lưu tạm ở tab VPP đến HC và modal lập đề nghị từ Danh sách VPP cần đề nghị Hành Chính.',
                CHAR(10),
                'Lưu ý: không có quyền này thì chỉ gửi được từ ngày 20 đến ngày 25 hàng tháng, ngoài kỳ vẫn Lưu tạm được. Lần gửi ngoài kỳ được ghi "gửi đột xuất" vào Audit Trail. Đề nghị gửi phòng ban khác không giới hạn ngày.'
            ),
            p_now,
            p_now
        FROM `permissions` p
        WHERE p.`name` = 'export_vpp_request'
        ORDER BY p.`id`
        LIMIT 1;
        SET v_id = LAST_INSERT_ID();

        INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`)
        SELECT r.`id`, v_id FROM `roles` r WHERE r.`name` = 'Admin';
    END IF;
END $$


-- -----------------------------------------------------------------------------
-- BƯỚC 1 (migration 1): Danh mục VPP bỏ Nhà sản xuất
--   - vpp_categories.manufacturers_id cho phép NULL (mã cũ giữ nguyên giá trị)
--   - khoá duy nhất (Tên VPP + NSX) -> Tên VPP: mỗi tên một mã
--   Còn tên VPP trùng thì DỪNG script, báo lỗi: gộp / khoá mã trùng trước rồi chạy lại.
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS wms_20261215_vpp_categories $$
CREATE PROCEDURE wms_20261215_vpp_categories()
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vpp_categories'
          AND COLUMN_NAME = 'manufacturers_id' AND IS_NULLABLE = 'NO'
    ) THEN
        ALTER TABLE `vpp_categories` MODIFY `manufacturers_id` BIGINT UNSIGNED NULL;
    END IF;

    IF EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vpp_categories'
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vpp_categories'
          AND INDEX_NAME = 'vpp_categories_vpp_names_id_unique'
    ) THEN
        IF EXISTS (SELECT 1 FROM `vpp_categories` GROUP BY `vpp_names_id` HAVING COUNT(*) > 1) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'vpp_categories con ten VPP trung (cung vpp_names_id) - gop / khoa ma trung truoc khi bo Nha san xuat';
        END IF;

        IF EXISTS (
            SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vpp_categories'
              AND INDEX_NAME = 'material_categories_combo_unique'
        ) THEN
            ALTER TABLE `vpp_categories` DROP INDEX `material_categories_combo_unique`;
        END IF;

        ALTER TABLE `vpp_categories` ADD UNIQUE `vpp_categories_vpp_names_id_unique` (`vpp_names_id`);
    END IF;
END $$


-- -----------------------------------------------------------------------------
-- BƯỚC 2 (migration 2): Tách phòng Hành Chính khỏi kho VPP
--   - phòng đang giữ kho VPP (is_vpp_store = 1) đổi thành "HC-Kho VPP" (HC-VPP, EngshortName thêm "-VPP"),
--     giữ nguyên id, dữ liệu, cờ kho, bộ phận mua hàng
--   - tạo phòng Hành Chính mới mang tên / mã cũ: phòng thường (không cờ kho, không bộ phận mua hàng)
--   - chép phạm vi user_role, tổ (groups) + thành viên, nhóm phân loại "Giá trị cao" sang phòng mới
--   - ghi lịch sử thay đổi ở DL gốc Phòng Ban, bổ sung danh mục VPP của phòng cho phòng mới
--   Chạy lại an toàn: phòng kho đã mang tên "HC-Kho VPP" thì bỏ qua.
-- -----------------------------------------------------------------------------

-- Lịch sử thay đổi DL gốc Phòng Ban (cùng ảnh chụp như DepartmentController / DataMasterHistory)
DROP PROCEDURE IF EXISTS wms_20261215_department_history $$
CREATE PROCEDURE wms_20261215_department_history(IN p_id BIGINT UNSIGNED, IN p_action VARCHAR(30), IN p_note TEXT, IN p_now DATETIME)
BEGIN
    INSERT INTO `datamaster_histories`
        (`table_name`, `record_id`, `action`, `snapshot`, `change_note`, `change_reason`, `created_by`, `created_at`)
    SELECT
        'deparments',
        d.`id`,
        p_action,
        CONCAT(
            '{',
            JSON_QUOTE('Người tạo'), ':', JSON_QUOTE('—'), ',',
            JSON_QUOTE('Ngày tạo'), ':', JSON_QUOTE(IFNULL(DATE_FORMAT(d.`created_at`, '%d/%m/%Y %H:%i'), '—')), ',',
            JSON_QUOTE('Công ty'), ':', JSON_QUOTE(IF(TRIM(IFNULL(c.`name`, '')) = '', '—', c.`name`)), ',',
            JSON_QUOTE('Tên viết tắt'), ':', JSON_QUOTE(IF(TRIM(IFNULL(d.`shortName`, '')) = '', '—', d.`shortName`)), ',',
            JSON_QUOTE('Tên phòng ban'), ':', JSON_QUOTE(IF(TRIM(IFNULL(d.`name`, '')) = '', '—', d.`name`)), ',',
            JSON_QUOTE('Phòng ban chung'), ':', JSON_QUOTE(CASE d.`is_general` WHEN 1 THEN 'Không' WHEN 0 THEN 'Có' ELSE '—' END), ',',
            JSON_QUOTE('Bộ phận mua hàng'), ':', JSON_QUOTE(CASE d.`purchasing_key` WHEN 'supply' THEN 'Cung Ứng' WHEN 'admin' THEN 'Hành Chánh' ELSE '—' END), ',',
            JSON_QUOTE('Giữ kho VPP'), ':', JSON_QUOTE(CASE d.`is_vpp_store` WHEN 0 THEN 'Không' WHEN 1 THEN 'Có' ELSE '—' END), ',',
            JSON_QUOTE('Trạng thái sử dụng'), ':', JSON_QUOTE(IF(d.`isActive`, 'Hoạt động', 'Đã khoá')),
            '}'
        ),
        p_note,
        'Tách phòng Hành Chính khỏi kho VPP',
        'Hệ thống',
        p_now
    FROM `deparments` d
    LEFT JOIN `companies` c ON c.`id` = d.`company_id`
    WHERE d.`id` = p_id;
END $$

DROP PROCEDURE IF EXISTS wms_20261215_split_hc_department $$
CREATE PROCEDURE wms_20261215_split_hc_department(IN p_now DATETIME)
BEGIN
    DECLARE v_store BIGINT UNSIGNED;
    DECLARE v_new BIGINT UNSIGNED;
    DECLARE v_group BIGINT UNSIGNED;
    DECLARE v_next_group BIGINT UNSIGNED;
    DECLARE v_new_group BIGINT UNSIGNED;
    DECLARE v_company BIGINT UNSIGNED;
    DECLARE v_name VARCHAR(255);
    DECLARE v_short VARCHAR(255);
    DECLARE v_eng VARCHAR(50);
    DECLARE v_general TINYINT;
    DECLARE v_split INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    store_loop: LOOP
        SET v_store = NULL;
        SELECT MIN(`id`) INTO v_store FROM `deparments`
        WHERE `is_vpp_store` = 1 AND `name` <> 'HC-Kho VPP';

        IF v_store IS NULL THEN
            LEAVE store_loop;
        END IF;

        SELECT `company_id`, `name`, `shortName`, `EngshortName`, `is_general`
        INTO v_company, v_name, v_short, v_eng, v_general
        FROM `deparments` WHERE `id` = v_store;

        -- Đổi phòng kho trước để mã / tên cũ trả lại cho phòng Hành Chính mới (khoá duy nhất company_id + shortName)
        UPDATE `deparments`
        SET `name` = 'HC-Kho VPP',
            `shortName` = 'HC-VPP',
            `EngshortName` = IF(v_eng IS NULL OR v_eng IN ('', '0'), NULL, CONCAT(v_eng, '-VPP')),
            `updated_at` = p_now
        WHERE `id` = v_store;

        INSERT INTO `deparments`
            (`company_id`, `name`, `shortName`, `EngshortName`, `prepareBy`, `isActive`, `is_general`,
             `purchasing_key`, `is_vpp_store`, `created_at`, `updated_at`)
        VALUES
            (v_company, v_name, v_short, v_eng, 'Hệ thống', 1, v_general, NULL, 0, p_now, p_now);
        SET v_new = LAST_INSERT_ID();

        CALL wms_20261215_department_history(v_store, 'Cập nhật',
            CONCAT('Đổi tên phòng giữ kho VPP: ', v_name, ' (', v_short, ') → HC-Kho VPP (HC-VPP). Kho chính chỉ nhập và cấp phát VPP, không sử dụng trực tiếp.'),
            p_now);
        CALL wms_20261215_department_history(v_new, 'Thêm mới',
            CONCAT('Khai báo mới phòng ban: ', v_name, ' - tách từ phòng giữ kho VPP, đề nghị cấp phát VPP như các phòng khác.'),
            p_now);

        -- Phạm vi làm việc: mọi vai trò gắn phòng kho được gắn thêm cho phòng mới
        INSERT INTO `user_role` (`user_id`, `role_id`, `department_id`, `created_at`, `updated_at`)
        SELECT ur.`user_id`, ur.`role_id`, v_new, p_now, p_now
        FROM `user_role` ur
        WHERE ur.`department_id` = v_store
        GROUP BY ur.`user_id`, ur.`role_id`
        ORDER BY MIN(ur.`id`);

        -- Tổ của phòng (Hành chánh, GMP, Nhà giặt...) + thành viên
        SET v_group = 0;
        group_loop: LOOP
            SET v_next_group = NULL;
            SELECT MIN(`id`) INTO v_next_group FROM `groups`
            WHERE `department_id` = v_store AND `id` > v_group;

            IF v_next_group IS NULL THEN
                LEAVE group_loop;
            END IF;
            SET v_group = v_next_group;

            INSERT INTO `groups` (`name`, `department_id`, `status_id`, `created_by`, `created_at`, `updated_at`)
            SELECT `name`, v_new, `status_id`, 'Hệ thống', p_now, p_now
            FROM `groups` WHERE `id` = v_group;
            SET v_new_group = LAST_INSERT_ID();

            INSERT INTO `user_group` (`user_id`, `group_id`, `created_at`, `updated_at`)
            SELECT `user_id`, v_new_group, p_now, p_now
            FROM `user_group` WHERE `group_id` = v_group
            ORDER BY `id`;
        END LOOP group_loop;

        -- Nhóm phân loại mặc định mọi phòng đều có
        INSERT INTO `department_classification` (`name`, `department_id`, `status_id`, `created_by`, `created_at`, `updated_at`)
        SELECT `name`, v_new, `status_id`, 'Hệ thống', p_now, p_now
        FROM `department_classification`
        WHERE `department_id` = v_store AND `name` = 'Giá trị cao'
        ORDER BY `id`;

        SET v_split = v_split + 1;
    END LOOP store_loop;

    -- Danh mục VPP của phòng luôn đủ bằng danh mục chung (DepartmentVpp::syncRows): bổ sung cặp (phòng, mã) còn thiếu
    IF v_split > 0 THEN
        INSERT IGNORE INTO `vpp_department_categories`
            (`department_id`, `category_id`, `status_id`, `created_by`, `created_at`, `updated_at`)
        SELECT d.`id`, c.`id`, 1, 'Hệ thống', p_now, p_now
        FROM `deparments` d
        CROSS JOIN `vpp_categories` c
        LEFT JOIN `vpp_department_categories` e ON e.`department_id` = d.`id` AND e.`category_id` = c.`id`
        WHERE e.`id` IS NULL;
    END IF;

    COMMIT;
END $$

DELIMITER ;


-- -----------------------------------------------------------------------------
-- BƯỚC 0A (migration 2026_12_07_090000): Lịch sử phân quyền ở trang Danh Sách Nhóm Quyền
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `role_permission_histories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_id` BIGINT UNSIGNED NOT NULL,
    `role_name` VARCHAR(255) NULL DEFAULT NULL,
    `action` VARCHAR(30) NOT NULL,
    `permission_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `permission_name` VARCHAR(255) NULL DEFAULT NULL,
    `note` TEXT NULL,
    `created_by` VARCHAR(255) NULL DEFAULT NULL,
    `created_by_user` VARCHAR(255) NULL DEFAULT NULL,
    `ip_address` VARCHAR(64) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `role_permission_histories_role_id_index` (`role_id`),
    KEY `role_permission_histories_permission_id_index` (`permission_id`),
    KEY `role_permission_histories_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL wms_20261215_vpp_store_flag();

CALL wms_20261215_vpp_request_urgent(@wms_now);

CALL wms_20261215_vpp_categories();

CALL wms_20261215_split_hc_department(@wms_now);


-- -----------------------------------------------------------------------------
-- BƯỚC 3 (migration 3): Thời điểm GỬI đề nghị chuyển VPP liên phòng ban (tab Tổng hợp đề nghị)
--   Phiếu đã gửi trước đây: lấy lúc tạo bước ký đầu tiên, không có thì created_at.
-- -----------------------------------------------------------------------------
CALL wms_20261215_add_column('vpp_transfer_requests', 'sent_at', 'TIMESTAMP NULL DEFAULT NULL AFTER `needed_date`');
CALL wms_20261215_add_index('vpp_transfer_requests', 'vpp_transfer_requests_sent_at_index',
    'INDEX `vpp_transfer_requests_sent_at_index` (`sent_at`)');

UPDATE `vpp_transfer_requests`
SET `sent_at` = COALESCE(
    (SELECT MIN(s.`created_at`) FROM `vpp_transfer_signs` s WHERE s.`transfer_request_id` = `vpp_transfer_requests`.`id`),
    `vpp_transfer_requests`.`created_at`
)
WHERE `sent_at` IS NULL
  AND `status` NOT IN ('draft', 'canceled');


-- -----------------------------------------------------------------------------
-- BƯỚC 4 (migration 4): Bỏ chức năng "Danh sách hoá chất theo sản phẩm"
--   Xoá quyền category_chemical_tab_product, category_chemical_product_manage + mọi gán quyền.
--   Bảng chemical_product_lists / _items GIỮ NGUYÊN (dữ liệu cũ).
-- -----------------------------------------------------------------------------
DELETE rp FROM `role_permission` rp
JOIN `permissions` p ON p.`id` = rp.`permission_id`
WHERE p.`name` IN ('category_chemical_tab_product', 'category_chemical_product_manage');

DELETE up FROM `user_permission` up
JOIN `permissions` p ON p.`id` = up.`permission_id`
WHERE p.`name` IN ('category_chemical_tab_product', 'category_chemical_product_manage');

DELETE FROM `permissions`
WHERE `name` IN ('category_chemical_tab_product', 'category_chemical_product_manage');


-- -----------------------------------------------------------------------------
-- BƯỚC 5 (migration 5): Diễn giải quyền - nhãn "Loại bỏ - Chờ huỷ" in ở tab Đã loại bỏ - chờ huỷ
--   Chỉ sửa diễn giải, không đổi gán quyền.
-- -----------------------------------------------------------------------------
UPDATE `permissions`
SET `description` = CONCAT(
        'Bước 1 và 3 của quy trình vật tư hỏng ở tab Cách ly - Loại bỏ - Huỷ: lập phiếu Cách ly (chọn mã xuất nhập, số lượng, định khu Chờ Quyết Định, lý do; hàng bị trừ tồn ngay) và ghi nhận Huỷ khi đã tiêu huỷ thực tế (ghi phương pháp, nhập lại mật khẩu).',
        CHAR(10),
        'In nhãn Loại bỏ - Chờ huỷ (QR mã xuất nhập) cho phiếu ở tab Đã loại bỏ - chờ huỷ. Mỗi lần in được ghi Audit Trail.'
    ),
    `updated_at` = @wms_now
WHERE `name` = 'export_material_quarantine';

UPDATE `permissions`
SET `description` = CONCAT(
        'Bước 1 và 3 của quy trình hoá chất hỏng: bấm Cách ly trên lô ở Tồn Kho Hoá Chất (số lượng, định khu Chờ Quyết Định, lý do; hàng bị trừ tồn ngay) và ghi nhận Huỷ ở tab Cách ly - Loại bỏ - Huỷ khi đã tiêu huỷ thực tế (nhập lại mật khẩu).',
        CHAR(10),
        'In nhãn Loại bỏ - Chờ huỷ (QR mã xuất nhập) cho phiếu ở tab Đã loại bỏ - chờ huỷ. Mỗi lần in được ghi Audit Trail.'
    ),
    `updated_at` = @wms_now
WHERE `name` = 'export_chemical_quarantine';

UPDATE `permissions`
SET `description` = CONCAT(
        'Bước 1 và 3 của quy trình ống chuẩn hỏng: bấm Cách ly trên ống ở Tồn Kho Chất Chuẩn (số lượng, định khu Chờ Quyết Định, lý do; trừ tồn ngay), sửa phiếu đang chờ quyết định, và ghi nhận Huỷ khi đã tiêu huỷ thực tế (nhập lại mật khẩu).',
        CHAR(10),
        'In nhãn Loại bỏ - Chờ huỷ (QR mã ống chuẩn) cho phiếu ở tab Đã loại bỏ - chờ huỷ. Mỗi lần in được ghi Audit Trail.'
    ),
    `updated_at` = @wms_now
WHERE `name` = 'export_standard_quarantine';

UPDATE `permissions`
SET `description` = CONCAT(
        'In nhãn cấp phát (tên vật tư, ngày cấp, hạn dùng, số lượng, người đề nghị, mục đích, QR mã xuất nhập) cho một dòng ở tab Sổ cấp phát. Mỗi lần in được ghi Audit Trail.',
        CHAR(10),
        'Cũng in được nhãn Cách ly - Chờ quyết định cho dòng sinh từ phiếu cách ly đang chờ quyết định.',
        CHAR(10),
        'Lưu ý: nhãn Loại bỏ - Chờ huỷ in ở tab Cách ly - Loại bỏ - Huỷ › Đã loại bỏ - chờ huỷ (quyền Cách Ly / Huỷ Vật Tư Hỏng). Phiếu cách ly đã huỷ / trả về kho, dòng loại bỏ lập thẳng và cấp phát liên phòng ban không có nhãn.'
    ),
    `updated_at` = @wms_now
WHERE `name` = 'export_material_label';


-- -----------------------------------------------------------------------------
-- BƯỚC 6 (migration 6): Cột "Bộ Phận Tạo" ở Danh mục công ty VT / HC / CC
--   Lịch sử danh mục công ty ghi thêm phòng ban đang chọn lúc thao tác; dòng cũ để NULL.
-- -----------------------------------------------------------------------------
CALL wms_20261215_add_column('material_category_histories', 'department_id', 'BIGINT UNSIGNED NULL DEFAULT NULL AFTER `created_by`');
CALL wms_20261215_add_index('material_category_histories', 'material_category_histories_department_id_index',
    'INDEX `material_category_histories_department_id_index` (`department_id`)');

CALL wms_20261215_add_column('chemical_category_histories', 'department_id', 'BIGINT UNSIGNED NULL DEFAULT NULL AFTER `created_by`');
CALL wms_20261215_add_index('chemical_category_histories', 'chemical_category_histories_department_id_index',
    'INDEX `chemical_category_histories_department_id_index` (`department_id`)');

CALL wms_20261215_add_column('standard_category_histories', 'department_id', 'BIGINT UNSIGNED NULL DEFAULT NULL AFTER `created_by`');
CALL wms_20261215_add_index('standard_category_histories', 'standard_category_histories_department_id_index',
    'INDEX `standard_category_histories_department_id_index` (`department_id`)');


-- -----------------------------------------------------------------------------
-- BƯỚC 7: Ghi nhận 9 migration vào bảng migrations (để php artisan migrate không chạy lại)
-- -----------------------------------------------------------------------------
SET @wms_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.migration, @wms_batch
FROM (
    SELECT '2026_12_07_090000_create_role_permission_histories_table' AS migration
    UNION ALL SELECT '2026_12_10_090000_add_is_vpp_store_to_deparments'
    UNION ALL SELECT '2026_12_10_100000_add_vpp_request_urgent_permission'
    UNION ALL SELECT '2026_12_11_090000_drop_manufacturer_from_vpp_categories'
    UNION ALL SELECT '2026_12_12_090000_split_hc_department_from_vpp_store'
    UNION ALL SELECT '2026_12_12_100000_add_sent_at_to_vpp_transfer_requests'
    UNION ALL SELECT '2026_12_12_110000_drop_chemical_product_list_permissions'
    UNION ALL SELECT '2026_12_12_120000_update_quarantine_label_permission_descriptions'
    UNION ALL SELECT '2026_12_14_090000_add_department_id_to_category_histories'
) m
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.migration = m.migration);


-- Dọn thủ tục phụ
DROP PROCEDURE IF EXISTS wms_20261215_add_column;
DROP PROCEDURE IF EXISTS wms_20261215_add_index;
DROP PROCEDURE IF EXISTS wms_20261215_vpp_store_flag;
DROP PROCEDURE IF EXISTS wms_20261215_vpp_request_urgent;
DROP PROCEDURE IF EXISTS wms_20261215_vpp_categories;
DROP PROCEDURE IF EXISTS wms_20261215_department_history;
DROP PROCEDURE IF EXISTS wms_20261215_split_hc_department;


-- -----------------------------------------------------------------------------
-- KIỂM TRA SAU KHI CHẠY (kết quả mong đợi ghi bên cạnh)
-- -----------------------------------------------------------------------------
SELECT id, name, shortName, EngshortName, purchasing_key, is_vpp_store
FROM `deparments` WHERE is_vpp_store = 1 OR shortName = 'HC';               -- HC-Kho VPP (kho) + phòng HC mới
SELECT COUNT(*) AS so_migration_moi FROM `migrations`
WHERE migration >= '2026_12_07_090000';                                      -- 9
SELECT COUNT(*) AS quyen_hc_theo_san_pham FROM `permissions`
WHERE name IN ('category_chemical_tab_product', 'category_chemical_product_manage'); -- 0
