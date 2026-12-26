-- =====================================================================
-- Tồn đầu kỳ VẬT TƯ - NM2 (DB wms) - bộ phận ĐBCL (Đảm Bảo Chất Lượng / QA)
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\Ton Dau\DATA\VatTu_NM2_TonDau_QA.xlsx (sheet ĐBCL)
--   94 mã (đủ 94/94 mã DM phòng), tổng SL 1,360,667, KHÔNG ghi ngày chốt -> lấy 25/12/2026 (ngày nhận file)
--   File chỉ điền Số lượng tồn (không Số lô / HSD / Số HĐ / Ngày HĐ / Ghi chú).
-- Mỗi dòng = 1 lô (mã M-<phòng>-xxxxxxxxxx), đã KIỂM TRA ĐẠT, không định khu (location_id NULL),
-- kèm 1 dòng lịch sử "Thêm mới" ở material_import_histories.
-- Chạy lại nhiều lần được: mã lô cố định, dòng đã có thì bỏ qua.
-- Phòng / danh mục tìm theo tên tắt phòng + mã DM vật tư (không dùng id).
-- Gỡ: DELETE h FROM material_import_histories h JOIN material_imports i ON i.id = h.material_import_id
--        WHERE i.created_by = 'Import TonDau VT QA 20261225 (system)';
--     DELETE FROM material_imports WHERE created_by = 'Import TonDau VT QA 20261225 (system)';
-- Chạy: mysql --default-character-set=utf8mb4 -u<user> -p wms < update_20261225_vattu_ton_dau_qa.sql
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @by := 'Import TonDau VT QA 20261225 (system)';

DROP TEMPORARY TABLE IF EXISTS tmp_vt_ton_dau;
CREATE TEMPORARY TABLE tmp_vt_ton_dau (
    code_xn       VARCHAR(50)  NOT NULL PRIMARY KEY,
    dept          VARCHAR(255) NOT NULL,
    cat_code      VARCHAR(50)  NOT NULL,
    amount        DECIMAL(15,4) NOT NULL,
    imported_date DATE NOT NULL,
    note          VARCHAR(500) NOT NULL
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO tmp_vt_ton_dau (code_xn, dept, cat_code, amount, imported_date, note) VALUES
('M-06-DHJHT1HPZY', 'ĐBCL', 'M04924', 23085, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/358_Nhãn phế phẩm (cái)
('M-06-5WCSX46P9Z', 'ĐBCL', 'M04925', 18090, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/082_Nhãn thùng lẻ (cái)
('M-06-P38WVXHZTV', 'ĐBCL', 'M04926', 7738, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/164_Nhãn tình trạng thiết bị (cái)
('M-06-JM713QMQ75', 'ĐBCL', 'M04927', 10200, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- WH/F/021_Nhãn nang rỗng trả về (cái)
('M-06-2CKX7J43CR', 'ĐBCL', 'M04928', 60900, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- WH/F/022_Nhãn bao bì loại bỏ (cái)
('M-06-9GTQX6VFGJ', 'ĐBCL', 'M04929', 55310, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/706_Nhãn mẫu gửi QC (cái)
('M-06-20GK4TD6X2', 'ĐBCL', 'M04930', 96894, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-073_Nhãn gây nghiện vuông 2.5×2.5 cm (cái)
('M-06-4BMN7RXK48', 'ĐBCL', 'M04931', 740, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-073_Nhãn gây nghiện tròn đường kính 3.5 cm (cái)
('M-06-N5ZRQMTJD1', 'ĐBCL', 'M04932', 101150, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-073_Nhãn gây nghiện tròn đường kính 2 cm (cái)
('M-06-858YBHQT1Y', 'ĐBCL', 'M04933', 20470, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-073_Nhãn độc tế bào/kìm tế bào (cái)
('M-06-Y14XMNN4MR', 'ĐBCL', 'M04934', 68514, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-073_Nhãn Hormone (cái)
('M-06-TTDNQFQ8MD', 'ĐBCL', 'M04935', 3800, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại (cái)
('M-06-SH0MFVRRVZ', 'ĐBCL', 'M04936', 11380, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Chất dễ cháy (cái)
('M-06-96WNYDB69M', 'ĐBCL', 'M04937', 6560, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Ô nhiễm môi trường (cái)
('M-06-S7X0H0BT6C', 'ĐBCL', 'M04938', 3775, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Ăn mòn (cái)
('M-06-3937Q9RBJ7', 'ĐBCL', 'M04939', 5880, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Oxi hóa (cái)
('M-06-JCGT8DMFDF', 'ĐBCL', 'M04940', 4725, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Dễ nổ (cái)
('M-06-CQN6XH24K2', 'ĐBCL', 'M04941', 2100, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Chất độc (cái)
('M-06-ZX1Q797KGQ', 'ĐBCL', 'M04942', 1600, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-027_Nhãn chất thải nguy hại−Chất độc sinh học (cái)
('M-06-6851FFSPFD', 'ĐBCL', 'M04943', 36720, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- SM/F/005_Khuôn nang sạch (cái)
('M-06-2P0B63JHN8', 'ĐBCL', 'M04944', 29000, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- PG/F/012_Khuôn mẫu sạch (cái)
('M-06-C21MRQ1SND', 'ĐBCL', 'M04945', 30400, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- SM/F/023_Chày cối sạch (cái)
('M-06-YWKN4VB001', 'ĐBCL', 'M04946', 29440, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/028_Nhãn túi tay áo, ống tay áo, lọc Piab đã vệ sinh (cái)
('M-06-J9WKXQDV0C', 'ĐBCL', 'M04947', 10300, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/083_Nhãn bán thành phẩm – Đạt tiêu chuẩn (cái)
('M-06-64BK0WPDS7', 'ĐBCL', 'M04948', 13590, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/084_Nhãn bán thành phẩm – Chờ xử lý (cái)
('M-06-9DH6NQC8W1', 'ĐBCL', 'M04949', 143, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/015_Thông báo vệ sinh lọc AHU (quyển)
('M-06-3TWP95PPX9', 'ĐBCL', 'M04950', 20700, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/034_Nhãn phế liệu (cái)
('M-06-S8F4KQK23F', 'ĐBCL', 'M04951', 11100, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/629_Nhãn cần vệ sinh (cái)
('M-06-4G749TSFBR', 'ĐBCL', 'M04952', 30945, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/630_Nhãn đã vệ sinh (cái)
('M-06-DM1TM579SV', 'ĐBCL', 'M04953', 54950, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/031_Nhãn phòng/Nhãn thiết bị (cái)
('M-06-GBS2ZFH50T', 'ĐBCL', 'M04954', 1740, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- WH-SOP-008_Nhãn DATALOGGER INSIDE−Nhỏ (cái)
('M-06-3X0W1NM6C2', 'ĐBCL', 'M04955', 15000, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- WH-SOP-008_Nhãn DATALOGGER INSIDE−Lớn (cái)
('M-06-RF5QQPDBW2', 'ĐBCL', 'M04956', 23200, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- EN/F/010_Nhãn lọc đã vệ sinh (cái)
('M-06-V5KNXQZ9SX', 'ĐBCL', 'M04957', 8300, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/087_Nhãn đang bảo trì- đang thẩm định-đang nghiệm thu khuôn mẫu (cái)
('M-06-41TWT1854B', 'ĐBCL', 'M04958', 2585, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/024_Nhãn sản phẩm/ nguyên vật liệu chờ xử lý (cái)
('M-06-6H6050PBD1', 'ĐBCL', 'M04959', 13768, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/118_Nhãn sản phẩm trung gian vượt thời gian lưu trữ-chờ quyết định tiếp theo (cái)
('M-06-ZC22B72K4M', 'ĐBCL', 'M04960', 8000, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- EN/F/151_Mẫu nhãn thùng-hộp chày cối rỗng sạch (cái)
('M-06-1WJNY6Q6NH', 'ĐBCL', 'M04961', 13100, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/178_Nhãn trang phục loại bỏ (cái)
('M-06-J9965H7592', 'ĐBCL', 'M04962', 2640, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- EN/F/195_Nhãn vật tư hủy (cái)
('M-06-3YP23D5NJB', 'ĐBCL', 'M04963', 5200, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- EN/F/268_Nhãn vật tư tiếp xúc sản phẩm chờ kiểm tra (cái)
('M-06-4H3C7F95BP', 'ĐBCL', 'M04964', 4950, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- EN/F/276_Nhãn vật tư tiếp xúc sản phẩm đã kiểm tra (cái)
('M-06-97616VQ9KK', 'ĐBCL', 'M04965', 1465, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/119_Nhãn tình trạng thùng nhựa (cái)
('M-06-57KX5NXF1T', 'ĐBCL', 'M04966', 3175, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-058_Đạt tiêu chuẩn (cái)
('M-06-8KYBTCQSMW', 'ĐBCL', 'M04967', 770, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP-SOP-058_Tem niêm phong (cái)
('M-06-ZNPSB374RS', 'ĐBCL', 'M04968', 155, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/879_Dụng Cụ không đạt (cái)
('M-06-4DZ8HM81K7', 'ĐBCL', 'M04969', 60, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/880_Dụng cụ cần đánh bóng lại (cái)
('M-06-T29805068G', 'ĐBCL', 'M04970', 1844, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/122_Ethanol 70% (cái)
('M-06-N45XP89NNP', 'ĐBCL', 'M04971', 6415, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/123_Ethanol 70% (cái)
('M-06-7HN4RM87BX', 'ĐBCL', 'M04972', 736, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/124_Ethanol 70% (cái)
('M-06-ZYM0DPW8HJ', 'ĐBCL', 'M04973', 2310, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/137_Ethanol 96% (cái)
('M-06-5XZ2NC9G0M', 'ĐBCL', 'M04974', 491, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/184_Nước tinh khiết (cái)
('M-06-56WTXM5D1W', 'ĐBCL', 'M04975', 560, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/134_Dung dịch xanh methylene 1% (cái)
('M-06-1GNRN3R0PC', 'ĐBCL', 'M04976', 570, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/217_Nhãn chiết rót dung dịch xanh methylene 1% (cái)
('M-06-X4TKNDKNDV', 'ĐBCL', 'M04977', 25, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/888_Dư phẩm thu hồi cho mỗi lô (cái)
('M-06-98ZQVTDQN8', 'ĐBCL', 'M04978', 740, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- LP/F/008_Dung dịch nước rửa inprinta (cái)
('M-06-VGJKNTY08T', 'ĐBCL', 'M04979', 15490, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/003_Mẫu gộp (cái)
('M-06-GZ11Z0GCMX', 'ĐBCL', 'M04980', 6370, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/004_Mẫu lưu (cái)
('M-06-JCNZP89H1H', 'ĐBCL', 'M04981', 27000, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/040_Mẫu lưu độ ổn định điều kiện 40/75 (cái)
('M-06-WQ74SNR47D', 'ĐBCL', 'M04982', 8350, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/041_Mẫu lưu độ ổn định điều kiện 30/75 (cái)
('M-06-FPFVP6XK98', 'ĐBCL', 'M04983', 52600, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/042_Mẫu lưu độ ổn định điều kiện 25/60 (cái)
('M-06-WYVW8XGYCB', 'ĐBCL', 'M04984', 43900, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/043_Mẫu thử độ ổn định điều kiện 40/75 (cái)
('M-06-CDKMSP26Q7', 'ĐBCL', 'M04985', 61200, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/044_Mẫu thử độ ổn định điều kiện 30/75 (cái)
('M-06-RY51H2PTRY', 'ĐBCL', 'M04986', 82300, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/045_Mẫu thử độ ổn định điều kiện 25/60 (cái)
('M-06-39KC93MYKH', 'ĐBCL', 'M04987', 9440, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC-SOP-038_Nhãn phụ kiện bảo quản (cái)
('M-06-CF1Q55Y61C', 'ĐBCL', 'M04988', 18100, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/124_Mẫu lưu độ ổn định điều kiện 30/65 (cái)
('M-06-DTYVZXSX59', 'ĐBCL', 'M04989', 26000, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/125_Mẫu thử độ ổn định điều kiện 30/65 (cái)
('M-06-SPD6CR6BSS', 'ĐBCL', 'M04990', 25400, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/183_Mẫu định tính (cái)
('M-06-WR28BP9741', 'ĐBCL', 'M04991', 14700, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/219_Dụng cụ sạch (cái)
('M-06-RB11ZRX85J', 'ĐBCL', 'M04992', 9650, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/282_Dụng cụ dơ (cái)
('M-06-FY0NMV7DXQ', 'ĐBCL', 'M04993', 11700, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/283_Dụng cụ cần rửa (cái)
('M-06-NXGT5HNPWQ', 'ĐBCL', 'M04994', 19050, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/371_Nhãn trong quá trình sản xuất (cái)
('M-06-CX8R681428', 'ĐBCL', 'M04995', 29550, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/372_Nhãn chia mẫu nguyên liệu bao bì (cái)
('M-06-W74T8XX88K', 'ĐBCL', 'M04996', 1370, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QC/F/394_Mẫu gửi ngoài (cái)
('M-06-W4Z0VD33W1', 'ĐBCL', 'M04997', 115, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/207_Vải lau trần- tường – lau nền- móp lau- khăn cần giặt (cái)
('M-06-3CS0FWTT53', 'ĐBCL', 'M04998', 90, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/208_Vải lau trần- tường – lau nền- móp lau- khăn đã giặt và sấy (cái)
('M-06-0SPQ0DB91Z', 'ĐBCL', 'M04999', 130, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/209_Vải lau trần- tường – lau nền- móp lau- khăn đã giặt (cái)
('M-06-GCFTKJ8C21', 'ĐBCL', 'M05000', 1200, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/261_Nhãn chiết rót dung dịch SLS 10% (cái)
('M-06-STR06SW0DZ', 'ĐBCL', 'M05001', 30, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP-SOP-001_Ngồi lên vị trí này (cái)
('M-06-XYQBPDNTR7', 'ĐBCL', 'M05002', 70, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP-SOP-001_Đặt giày lên vùng này (cái)
('M-06-RRRJBCTFZZ', 'ĐBCL', 'M05003', 55, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP-SOP-001_Đặt bao giày và khẩu trang lên vùng này (cái)
('M-06-PD0KXHBGJX', 'ĐBCL', 'M05004', 746, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP-SOP-002_Nhãn dán lọc hồi (cái)
('M-06-WT8GRTDSWF', 'ĐBCL', 'M05005', 100, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- LP/F/025_Nhãn chứa thẻ nền đen (cái)
('M-06-Z20VVQC9G0', 'ĐBCL', 'M05006', 155, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/248_Nhãn bao bì cấp phát (cái)
('M-06-T4ZMR383ST', 'ĐBCL', 'M05007', 56, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- GP/F/249_Thông tin vô thùng (cái)
('M-06-DD4V5Y9BGJ', 'ĐBCL', 'M05008', 2400, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-043_Decal màu đỏ (cái)
('M-06-2HXTF8W04S', 'ĐBCL', 'M05009', 227, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA/F/006_Sổ theo dõi phân phối và kiểm soát tài liệu (cái)
('M-06-0PC04RSY17', 'ĐBCL', 'M05010', 4900, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- QA-SOP-071_Decal màu vàng A4 (cái)
('M-06-CR00SZ5NYC', 'ĐBCL', 'M05011', 200, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- TEMPTALE ULTRA 16K AMB SU (Data logger) (cái)
('M-06-Y7T8Z9KG67', 'ĐBCL', 'M05012', 4, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Mực in C13T673500 (Light Cyan) (chai)
('M-06-VPC8WQQYDB', 'ĐBCL', 'M05013', 2, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Mực in C13T673400 (Yellow) (chai)
('M-06-HMKTHP6TP1', 'ĐBCL', 'M05014', 4, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Mực in C13T673100 (Black) (chai)
('M-06-C091FQ4HJM', 'ĐBCL', 'M05015', 5, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Mực in C13T673300 (Magenta) (chai)
('M-06-BHNKFQN6BP', 'ĐBCL', 'M05016', 4, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)'),  -- Mực in C13T673200 (Cyan) (chai)
('M-06-9FPVQ7PZHM', 'ĐBCL', 'M05017', 6, '2026-12-25', '[TỒN ĐẦU KỲ] File VatTu_NM2_TonDau_QA.xlsx, tồn tính đến hết 25/12/2026 (bộ phận không ghi ngày chốt - lấy ngày nhận file)');  -- Mực in C13T673600 (Light Magenta) (chai)

-- Kiểm tra trước: mọi dòng phải tìm được phòng + mã DM vật tư có trong danh mục phòng (kết quả phải RỖNG)
SELECT t.dept, t.cat_code, 'Không tìm thấy phòng / mã DM / không có trong DM vật tư của phòng' AS loi
FROM tmp_vt_ton_dau t
LEFT JOIN deparments d ON d.shortName = t.dept
LEFT JOIN material_categories c ON c.code = t.cat_code
LEFT JOIN material_department_categories dc ON dc.department_id = d.id AND dc.category_id = c.id
WHERE dc.id IS NULL;

START TRANSACTION;

INSERT INTO material_imports
    (code, department_id, category_id, source_export_id, transfer_item_id, amount, batch_no,
     invoice_number, invoice_date, imported_date, imported_by, expired_date, location_id, note, purpose,
     status_id, is_checked, check_result, checked_by, checked_at, check_note,
     created_by, updated_by, created_at, updated_at)
SELECT t.code_xn, d.id, c.id, NULL, NULL, t.amount, NULL,
       NULL, NULL, t.imported_date, @by, NULL, NULL, t.note, NULL,
       1, 1, 'passed', @by, NOW(), 'Tồn đầu kỳ khi khởi tạo hệ thống.',
       @by, NULL, NOW(), NOW()
FROM tmp_vt_ton_dau t
JOIN deparments d ON d.shortName = t.dept
JOIN material_categories c ON c.code = t.cat_code
JOIN material_department_categories dc ON dc.department_id = d.id AND dc.category_id = c.id
WHERE NOT EXISTS (SELECT 1 FROM material_imports i WHERE i.code = t.code_xn);

INSERT INTO material_import_histories
    (material_import_id, action, code, category_id, amount, batch_no, invoice_number, invoice_date,
     imported_date, imported_by, expired_date, location_id, note, purpose, status_id, is_checked,
     check_result, checked_by, checked_at, check_note, change_note, reason, created_by, created_at)
SELECT i.id, 'Thêm mới', i.code, i.category_id, i.amount, NULL, NULL, NULL,
       i.imported_date, i.imported_by, NULL, NULL, i.note, NULL, i.status_id, i.is_checked,
       i.check_result, i.checked_by, i.checked_at, i.check_note,
       CONCAT('Nạp tồn đầu kỳ khi khởi tạo hệ thống, mã ', i.code, '.'), NULL, @by, NOW()
FROM material_imports i
JOIN tmp_vt_ton_dau t ON t.code_xn = i.code
WHERE NOT EXISTS (SELECT 1 FROM material_import_histories h WHERE h.material_import_id = i.id AND h.action = 'Thêm mới');

COMMIT;

-- Kết quả: ĐBCL 94 lô / tổng SL 1360667
SELECT d.shortName AS phong, COUNT(*) AS so_lo, SUM(i.amount) AS tong_sl, MIN(i.imported_date) AS ngay_nhap
FROM material_imports i JOIN deparments d ON d.id = i.department_id
WHERE i.created_by = @by
GROUP BY d.shortName;

DROP TEMPORARY TABLE IF EXISTS tmp_vt_ton_dau;
