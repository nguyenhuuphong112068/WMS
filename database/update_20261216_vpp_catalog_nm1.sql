-- =============================================================================
-- CẬP NHẬT DANH MỤC VPP NHÀ MÁY 1 - 16/12/2026  (MySQL 5.7+ / MySQL 8 / MariaDB 10.2+)
-- Nguồn: Z:\16. Phần Mềm\10. CMS\02. Data\DM VPP\DANH MUC KHO VPP- HOC MON.xlsx (223 mã)
--
-- CHỈ CHẠY TRÊN CSDL wms_nm1 (công ty 1). Chạy nhầm CSDL khác thì script không ghi gì.
--   1. Đơn vị tính: thêm ký hiệu còn thiếu (file có "tép"; ĐVT file đổi: hộp nhỏ -> hộp,
--      gsm -> ram, cuốn -> quyển).
--   2. Tên VPP: thêm 223 tên theo file (tên đã có thì dùng lại). XOÁ các tên VPP cũ
--      KHÔNG có trong file và CHƯA dùng ở danh mục VPP (kèm lịch sử dữ liệu gốc của chúng).
--   3. Danh mục VPP công ty: mỗi tên 1 mã, sinh mã P tiếp theo số lớn nhất đang có theo thứ tự
--      file; nhóm mua hàng theo cột PHÂN NHÓM, bộ phận mua hàng = Hành Chánh, đã duyệt.
--      Mã hàng gốc (100xxxx) ghi ở ghi chú lịch sử. Mã đã có (cùng tên) thì cập nhật ĐVT + nhóm.
--   4. VPP của phòng: bù dòng (phòng, mã) còn thiếu cho MỌI phòng ban.
-- File không có định khu -> không khai định khu.
-- Chạy lại nhiều lần vẫn an toàn. NÊN BACKUP CSDL TRƯỚC KHI CHẠY.
-- phpMyAdmin: chọn DB wms_nm1 -> tab Nhập chọn file này (hoặc tab SQL dán toàn bộ).
-- =============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @wms_now := CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00');
SET @actor := 'Import DM VPP NM1 (system)';

-- Chốt an toàn: chỉ ghi khi CSDL chỉ có công ty id = 1 (wms_nm1)
SET @ok := ((SELECT COUNT(*) FROM companies WHERE id = 1) = 1
        AND (SELECT COUNT(*) FROM companies WHERE id <> 1) = 0);
SELECT IF(@ok, 'OK - CSDL nhà máy 1, bắt đầu cập nhật', 'DỪNG - đây KHÔNG phải CSDL wms_nm1, script không ghi gì') AS kiem_tra_csdl;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_nm1;
CREATE TEMPORARY TABLE tmp_vpp_nm1 (
  stt int NOT NULL,
  src_code varchar(50) NOT NULL,
  name varchar(255) NOT NULL,
  unit_short varchar(100) NOT NULL,
  grp varchar(5) NOT NULL,
  name_id bigint unsigned NULL,
  unit_id bigint unsigned NULL,
  cat_id bigint unsigned NULL,
  is_new tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (stt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_vpp_nm1 (stt, src_code, name, unit_short, grp) VALUES
(1, '1003468', 'Bấm kim - Số 10', 'cái', '5'),
(2, '1002607', 'Bấm kim số 3', 'cái', '5'),
(3, '1002608', 'Bấm lổ giấy A4', 'cái', '5'),
(4, '1002609', 'Bàn chải chà dép', 'cái', '5'),
(5, '1002610', 'Bàn chải chà Toilet', 'cái', '5'),
(6, '1002611', 'Bàn chải đánh răng', 'cái', '5'),
(7, '1002612', 'Băng cá nhân URGO', 'hộp', '5'),
(8, '1002613', 'Băng keo 2 mặt 1.2F', 'cuộn', '5'),
(9, '1002614', 'Băng keo 2 mặt 2.4F', 'cuộn', '5'),
(10, '1002615', 'Băng keo 2 mặt 4.8F', 'cuộn', '5'),
(11, '1002616', 'Băng keo giấy 2.5F', 'cuộn', '5'),
(12, '1002617', 'Băng keo giấy 4.8F', 'cuộn', '5'),
(13, '1002619', 'Băng keo Simili (đóng gáy) 4.8F', 'cuộn', '5'),
(14, '1003455', 'Băng keo trắng sữa 5P - Cosmos', 'cuộn', '5'),
(15, '1002622', 'Băng keo trong 1.5F', 'cuộn', '5'),
(16, '1002623', 'Băng keo trong 4.8F', 'cuộn', '5'),
(17, '1002972', 'Băng keo trong 7 phân', 'cuộn', '5'),
(18, '1002624', 'Băng keo vàng 4.8F', 'cuộn', '5'),
(19, '1002626', 'Bao kiếng dán 30*40 (nhà giặt)', 'kg', '5'),
(20, '1002634', 'Bao nhựa trắng có quai xách loại 2kg', 'kg', '5'),
(21, '1002641', 'Bao rác (3 cuộn/kg) LỚN', 'cuộn', '5'),
(22, '1002642', 'Bao rác (3 cuộn/kg) NHỎ', 'cuộn', '5'),
(23, '1002643', 'Bao rác (3 cuộn/kg) TRUNG', 'cuộn', '5'),
(24, '1002644', 'Bao rác cam', 'kg', '5'),
(25, '1002651', 'Bìa còng KingJim 5F Xám', 'cái', '5'),
(26, '1002652', 'Bìa còng KingJim 5F Xanh lá', 'cái', '5'),
(27, '1002653', 'Bìa còng KingJim 7F xám 2795 GVS', 'cái', '5'),
(28, '1002654', 'Bìa còng KingJim 7F Xanh lá 2795 GVS', 'cái', '5'),
(29, '1002655', 'Bìa cột 3 dây 10F', 'cái', '5'),
(30, '1002656', 'Bìa cột 3 dây 5F', 'cái', '5'),
(31, '1002657', 'Bìa cột 3 dây 7F', 'cái', '5'),
(32, '1002658', 'Bìa kiếng nhựa (dùng đóng sổ) Khổ A4', 'xấp', '5'),
(33, '1002659', 'Bìa lá PLUS dày Khổ A4', 'cái', '5'),
(34, '1002662', 'Bìa lổ NT (1 xấp 100 cái)', 'xấp', '5'),
(35, '1002660', 'Bìa lỗ PLUS (30 lỗ)(xấp 100 cái)', 'xấp', '5'),
(36, '1002664', 'Bìa nhựa chắn màu có chữ ABC', 'xấp', '5'),
(37, '1002663', 'Bìa nhựa phân trang 10 số', 'xấp', '5'),
(38, '1002665', 'Bìa nhựa phân trang 12 số', 'xấp', '5'),
(39, '1002666', 'Bìa nhựa phân trang 24 số', 'xấp', '5'),
(40, '1002670', 'Bìa nút Khổ A4', 'cái', '5'),
(41, '1002672', 'Bìa nút Khổ F', 'cái', '5'),
(42, '1002674', 'Bình mực máy photo', 'bình', '5'),
(43, '1002676', 'Bình xịt côn trùng Raid', 'chai', '5'),
(44, '1002677', 'Bộ lau nhà 360 độ', 'cái', '5'),
(45, '1003091', 'Bộ mực máy in màu 4 hộp (Color Laser Jet Pro M154a) CF510A->CF513A', 'bộ', '5'),
(46, '1003473', 'Bột tẩy lồng máy giặt Hando', 'hộp', '5'),
(47, '1002688', 'Cắt keo để bàn (nhỏ)', 'cái', '5'),
(48, '1002690', 'Cây đẩy nước', 'cây', '5'),
(49, '1002691', 'Cây hốt rác lớn', 'cây', '5'),
(50, '1002692', 'Cây hốt rác nhỏ', 'cây', '5'),
(51, '1002693', 'Cây lau bản inox 40cm', 'cây', '5'),
(52, '1002695', 'Cây lau kiếng', 'cây', '5'),
(53, '1002696', 'Cây lau mút', 'cây', '5'),
(54, '1002697', 'Cây lau nhà 360', 'cây', '5'),
(55, '1002698', 'Cây lau vải TRẦN THỨC', 'cây', '5'),
(56, '1002700', 'Cây thông cầu', 'cây', '5'),
(57, '1002702', 'Chiếu nằm', 'tấm', '5'),
(58, '1002703', 'Chổi cỏ dày', 'cây', '5'),
(59, '1002704', 'Chổi cọng dừa', 'cây', '5'),
(60, '1002707', 'Chuốt viết chì nhỏ', 'cái', '5'),
(61, '1002711', 'Con dấu đóng số lô hạn dùng N-38/ 5mm', 'cái', '5'),
(62, '1002712', 'Con dấu đóng số lô hạn dùng N48/ 4mm', 'cái', '5'),
(63, '1002713', 'Con dấu ISSUED BY QA', 'cái', '5'),
(64, '1002718', 'Cước chùi xoong', 'miếng', '5'),
(65, '1002719', 'Cước muốt', 'miếng', '5'),
(66, '1002720', 'Cước xanh SAMRAN', 'miếng', '5'),
(67, '1002723', 'Dao rọc giấy Lớn', 'cây', '5'),
(68, '1002724', 'Dao rọc giấy Nhỏ', 'cây', '5'),
(69, '1003102', 'Dầu mù u ( chai nhỏ y tế )', 'chai', '5'),
(70, '1002726', 'Decal A4', 'xấp', '5'),
(71, '1002727', 'Dép mang trong toilet', 'đôi', '5'),
(72, '1002731', 'Đồng hồ treo tường', 'cái', '5'),
(73, '1002732', 'Dù che mưa', 'cái', '5'),
(74, '1002733', 'Đường tinh luyện', 'kg', '5'),
(75, '1002734', 'Film phân trang PROTONI 5 màu', 'xấp', '5'),
(76, '1002735', 'Găng tay cao su HQ SIZE: M', 'đôi', '5'),
(77, '1002739', 'Găng tay y tế Size M', 'hộp', '5'),
(78, '1002740', 'Găng tay y tế Size S', 'hộp', '5'),
(79, '1002747', 'Giấy bìa cứng màu A4 DL 180 màu Vàng', 'xấp', '5'),
(80, '1002748', 'Giấy bìa cứng màu A4 DL 180 màu Cam', 'xấp', '5'),
(81, '1002749', 'Giấy bìa cứng màu A4 DL 180 màu Đỏ', 'xấp', '5'),
(82, '1003095', 'Giấy bìa cứng màu A4 DL 180 màu Hồng', 'xấp', '5'),
(83, '1002750', 'Giấy bìa cứng màu A4 DL 180 màu Xanh dương', 'xấp', '5'),
(84, '1002753', 'Giấy cộng 30 x 57 mm', 'cuộn', '5'),
(85, '1002755', 'Giấy in hình Epson', 'xấp', '5'),
(86, '1002757', 'Giấy in/photo EXCEL A5 - 70 gsm', 'ram', '5'),
(87, '1002759', 'Giấy in/photo PAPER ONE A3 - 80 gsm', 'ram', '5'),
(88, '1002760', 'Giấy in/photo PLUS A4 - 70 gsm', 'ram', '5'),
(89, '1002761', 'Giấy in/photo PLUS A4 - 80 gsm', 'ram', '5'),
(90, '1003100', 'Giày không gót', 'đôi', '5'),
(91, '1002762', 'Giày không gót đế có gai', 'đôi', '5'),
(92, '1002763', 'Giấy lau miệng', 'thùng', '5'),
(93, '1002764', 'Giấy lau tay', 'bành', '5'),
(94, '1002765', 'Giấy lụa hộp Pulppy', 'hộp', '5'),
(95, '1002767', 'Giấy NOTE 1.5 " x 2 "', 'xấp', '5'),
(96, '1002768', 'Giấy NOTE 3" x 2"', 'xấp', '5'),
(97, '1002769', 'Giấy NOTE 3" x 3"', 'xấp', '5'),
(98, '1002770', 'Giấy PULPPY', 'cuộn', '5'),
(99, '1002756', 'Giấy vệ sinh An An', 'bành', '5'),
(100, '1002773', 'Gở kim', 'cái', '5'),
(101, '1002774', 'Gôm PENTEL EH03 ; Steadler nhỏ', 'viên', '5'),
(102, '1003467', 'Hồ nước Queen', 'chai', '5'),
(103, '1003501', 'Hộp dấu SP-1- ĐỎ', 'cái', '5'),
(104, '1002784', 'Hộp đựng nước rửa tay', 'cái', '5'),
(105, '1002785', 'Hộp đựng xà bông cục', 'cái', '5'),
(106, '1002787', 'Hộp quẹt gas', 'cái', '5'),
(107, '1003099', 'Kệ mica trong dày 3mm', 'cái', '5'),
(108, '1002788', 'Kéo cán nhựa LỚN - S100', 'cây', '5'),
(109, '1002789', 'Kéo cán nhựa TRUNG - S180', 'cây', '5'),
(110, '1002792', 'Kẹp bướm ECHO 15 mm', 'hộp', '5'),
(111, '1002794', 'Kẹp bướm ECHO 19 mm', 'hộp', '5'),
(112, '1002795', 'Kẹp bướm ECHO 25 mm', 'hộp', '5'),
(113, '1002796', 'Kẹp bướm ECHO 32 mm', 'hộp', '5'),
(114, '1002797', 'Kẹp bướm ECHO 41 mm', 'hộp', '5'),
(115, '1002798', 'Kẹp bướm ECHO 51 mm', 'hộp', '5'),
(116, '1002799', 'Kẹp giấy (kim kẹp) TAM GIÁC C62', 'hộp', '5'),
(117, '1002800', 'Khăn 30 x 32 cm - Trắng', 'cái', '5'),
(118, '1002801', 'Khăn 30 x 50 cm - Xanh', 'cái', '5'),
(119, '1002804', 'Khăn 35 x 78 cm - Xanh', 'cái', '5'),
(120, '1002805', 'Khăn không xơ (khăn 3M trắng)', 'cái', '5'),
(121, '1002809', 'Khẩu trang Carbon', 'hộp', '5'),
(122, '1002813', 'Kim bấm Plus Số 10', 'hộp', '5'),
(123, '1002814', 'Kim bấm Plus Số 23/10', 'hộp', '5'),
(124, '1002815', 'Kim bấm Plus Số 23/13', 'hộp', '5'),
(125, '1002816', 'Kim bấm Plus Số 23/15', 'hộp', '5'),
(126, '1002817', 'Kim bấm Plus Số 23/20', 'hộp', '5'),
(127, '1002818', 'Kim bấm Plus Số 23/23', 'hộp', '5'),
(128, '1002819', 'Kim bấm Plus Số 23/8', 'hộp', '5'),
(129, '1002821', 'Kim bấm Số No.3', 'hộp', '5'),
(130, '1002822', 'Lọ cắm bút', 'cái', '5'),
(131, '1002823', 'Lưỡi dao rọc giấy UNC lớn', 'tép', '5'),
(132, '1002824', 'Lưỡi dao rọc giấy UNC nhỏ', 'tép', '5'),
(133, '1002825', 'Ly nhựa uống nước', 'cái', '5'),
(134, '1003110', 'Màng Ép Plastic A3', 'xấp', '5'),
(135, '1002878', 'Màng Ép Plastic A4', 'xấp', '5'),
(136, '1002830', 'Mì gói', 'gói', '5'),
(137, '1002831', 'Miếng mút đẩy nước (Homeplus)', 'cái', '5'),
(138, '1002832', 'Móc dán tường 2F', 'cái', '5'),
(139, '1002833', 'Móc dán tường 4F', 'cái', '5'),
(140, '1002834', 'Mực dấu SHINY "Premium Ink" SI - 61 -Đen', 'hộp', '5'),
(141, '1002835', 'Mực dấu SHINY "Premium Ink" SI - 62 -Đỏ', 'hộp', '5'),
(142, '1002836', 'Mực dấu SHINY "Premium Ink" SI - 63 - xanh', 'hộp', '5'),
(143, '1002839', 'Mực dấu SHINY "Stam Ink" - S62 - Đỏ - 28ml', 'hộp', '5'),
(144, '1002840', 'Mực dấu SHINY "Stam Ink" - S63 - Xanh - 28ml', 'hộp', '5'),
(145, '1002841', 'Mực in cân (Ruy Băng LQ 300 EpSon)', 'hộp', '5'),
(146, '1002842', 'Mực in cân (Ruy Băng LQ 310 EpSon)', 'cái', '5'),
(147, '1002843', 'Mực in cân /Ruybang ERC 05 - Màu đen', 'cái', '5'),
(148, '1002844', 'Mực in cân /Ruybang ERC 05 - Màu tím', 'cái', '5'),
(149, '1002845', 'Mực in cân /Ruybang ERC 09 - Màu đen', 'cái', '5'),
(150, '1002846', 'Mực in cân /Ruybang ERC 09 - Màu tím', 'cái', '5'),
(151, '1002850', 'Mút lau kính', 'cục', '5'),
(152, '1003090', 'Natriclorid 0,9%', 'chai', '5'),
(153, '1002855', 'Nước giặt OMO 2.3 kg', 'bình', '5'),
(154, '1002856', 'Nước lau kính', 'chai', '5'),
(155, '1002857', 'Nước lau sàn Gift (hồng)', 'chai', '5'),
(156, '1002858', 'Nước lau sàn Gift (xanh)', 'chai', '5'),
(157, '1002859', 'Nước lau sàn Sunlight (hồng)', 'chai', '5'),
(158, '1002861', 'Nước rửa chén Sunlight 4 lít', 'bình', '5'),
(159, '1002862', 'Nước rửa chén Sunlight 800 gr', 'chai', '5'),
(160, '1002863', 'Nước rửa tay Dr.Clean', 'bình', '5'),
(161, '1002864', 'Nước rửa tay SP.Ca (5 lít/bình)', 'bình', '5'),
(162, '1002865', 'Nước suối Aquafina 355ml (thùng 24 chai)', 'chai', '5'),
(163, '1002866', 'Nước tẩy Javel Chai 1L', 'chai', '5'),
(164, '1002867', 'Nước tẩy GIFT', 'chai', '5'),
(165, '1002868', 'Nước xả COMFORT 4 lít', 'bình', '5'),
(166, '1002871', 'Pin 9V MAXELL /SANYO /EVERADY', 'cục', '5'),
(167, '1002872', 'Pin AA MAXELL', 'vỉ', '5'),
(168, '1002873', 'Pin AAA MAXELL', 'vỉ', '5'),
(169, '1002875', 'Pin nút áo AG10/389A', 'vỉ', '5'),
(170, '1002876', 'Pin nút áo AG13/357A', 'viên', '5'),
(171, '1003074', 'Pin nút áo CR2032', 'viên', '5'),
(172, '1002879', 'Rổ nhựa (Kèm mẫu)', 'cái', '5'),
(173, '1003097', 'Rổ nhựa chữ nhật Chấn Thuận Thành 380', 'cái', '5'),
(174, '1003036', 'Sổ A4 lemonde xanh dương (100 trang)', 'quyển', '5'),
(175, '1003030', 'Sổ A4 lemonde xanh dương (200 trang )', 'quyển', '5'),
(176, '1002885', 'Sổ bìa CARO khổ A3', 'quyển', '5'),
(177, '1002886', 'Sổ bìa da A4 - 100 trang - đen', 'quyển', '5'),
(178, '1002889', 'Sữa cô gái Hà Lan', 'hộp', '5'),
(179, '1002890', 'Sữa đặc', 'hộp', '5'),
(180, '1002891', 'Surf 400g (thùng 36 gói)', 'bịch', '5'),
(181, '1003158', 'Tăm bông', 'bịch', '5'),
(182, '1002994', 'Tấm lau cây lau inox 40cm màu xám', 'cái', '5'),
(183, '1002995', 'Tấm lau cây lau inox 40cm màu xanh', 'cái', '5'),
(184, '1002906', 'Tập Sinh viên Khổ A4 - 100 Trang', 'quyển', '5'),
(185, '1002907', 'Tập Sinh viên Khổ A4 - 200 Trang', 'quyển', '5'),
(186, '1002908', 'Tập STARBOOK 200 Trang', 'quyển', '5'),
(187, '1002909', 'Tập STARBOOK 96 Trang', 'quyển', '5'),
(188, '1002910', 'Tẩy đa năng Denkmit', 'chai', '5'),
(189, '1002911', 'Tẩy đa năng SUMO', 'chai', '5'),
(190, '1002912', 'Thảm xanh 35 x 40 cm mềm', 'tấm', '5'),
(191, '1002913', 'Thảm xanh 70 x 50 cm mềm', 'tấm', '5'),
(192, '1002903', 'Thẻ mực S- 826D- 7 ( ISSUED BY QA )', 'cái', '5'),
(193, '1002928', 'Thun xanh', 'kg', '5'),
(194, '1003092', 'Thùng 2 quai bít 443 (Nhựa Hiệp Thành)', 'cái', '5'),
(195, '1002929', 'Thùng lấy mẫu có quai (Kèm mẫu)', 'cái', '5'),
(196, '1002933', 'Thùng rác đại có nắp', 'cái', '5'),
(197, '1002934', 'Thùng rác trung có nắp', 'cái', '5'),
(198, '1002939', 'Thước cứng 30cm', 'cây', '5'),
(199, '1003101', 'Thuốc sát trùng Povidine 10%', 'chai', '5'),
(200, '1002945', 'Viết bi TL0.27 đen', 'cây', '5'),
(201, '1002944', 'Viết bi TL0.27 đỏ', 'cây', '5'),
(202, '1002947', 'Viết bi TL0.27 tím', 'cây', '5'),
(203, '1002948', 'Viết bi TL0.27 xanh', 'cây', '5'),
(204, '1002950', 'Viết chì gỗ Steadler', 'cây', '5'),
(205, '1002951', 'Viết dạ quang G-STAR Cam', 'cây', '5'),
(206, '1002952', 'Viết dạ quang G-STAR Vàng', 'cây', '5'),
(207, '1002953', 'Viết dạ quang G-STAR Xanh lá', 'cây', '5'),
(208, '1002954', 'Viết dạ quang SP28 Xanh dương', 'cây', '5'),
(209, '1002955', 'Viết lông bảng Xanh Dương', 'cây', '5'),
(210, '1002956', 'Viết lông dầu Bến Nghé M04 (Xanh Dương)', 'cây', '5'),
(211, '1002958', 'Viết lông dầu Bến Nghé M04 Đỏ', 'cây', '5'),
(212, '1003459', 'Viết lông dầu Ceedee PM04 đen', 'cây', '5'),
(213, '1003460', 'Viết lông dầu Ceedee PM04 đỏ', 'cây', '5'),
(214, '1003457', 'Viết lông dầu Ceedee PM04 xanh', 'cây', '5'),
(215, '1003471', 'Viết lông kim CAM', 'cây', '5'),
(216, '1002961', 'Viết lông kim ĐÔNG Á XANH', 'cây', '5'),
(217, '1002963', 'Viết xóa CP02', 'cây', '5'),
(218, '1003094', 'Vớ đen', 'đôi', '5'),
(219, '1003093', 'Vớ trắng', 'đôi', '5'),
(220, '1002965', 'Xà bông LIFEBOUY', 'cục', '5'),
(221, '1002966', 'Xịt phòng SPRING', 'chai', '5'),
(222, '1002967', 'Xịt phòng Sumo', 'chai', '5'),
(223, '1002969', 'Xô nhựa (kèm mẫu)', 'cái', '5');

-- -----------------------------------------------------------------------------
-- BƯỚC 1: Đơn vị tính còn thiếu
-- -----------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS tmp_vpp_nm1_unit;
CREATE TEMPORARY TABLE tmp_vpp_nm1_unit (
  short_name varchar(100) NOT NULL, name varchar(255) NOT NULL,
  unit_group varchar(20) NOT NULL, factor decimal(18,6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO tmp_vpp_nm1_unit VALUES
('cái', 'Cái/Chiếc', 'count', 1),
('cây', 'Cây', 'count', 1),
('xấp', 'Xấp', 'count', 1),
('chai', 'Chai', 'count', 1),
('cuộn', 'Cuộn', 'count', 1),
('hộp', 'Hộp', 'count', 1),
('bình', 'Bình', 'count', 1),
('đôi', 'Đôi', 'count', 1),
('quyển', 'Quyển', 'count', 1),
('kg', 'Kilogram', 'mass', 1000),
('ram', 'Ram giấy (500 tờ)', 'count', 1),
('tấm', 'Tấm', 'count', 1),
('miếng', 'Miếng', 'count', 1),
('viên', 'Viên', 'count', 1),
('cục', 'Cục', 'count', 1),
('vỉ', 'Vỉ', 'count', 1),
('bành', 'Bành', 'count', 1),
('tép', 'Tép', 'count', 1),
('bịch', 'Bịch', 'count', 1),
('bộ', 'Bộ', 'count', 1),
('thùng', 'Thùng', 'count', 1),
('gói', 'Gói', 'count', 1);

INSERT INTO units (short_name, name, unit_group, factor_to_base, app_status, status_id,
                   created_by, approved_by, approved_at, created_at, updated_at)
SELECT u.short_name, u.name, u.unit_group, u.factor, 'approved', 1, @actor, @actor, @wms_now, @wms_now, @wms_now
FROM tmp_vpp_nm1_unit u
WHERE @ok
  AND u.short_name IN (SELECT unit_short FROM tmp_vpp_nm1)
  AND NOT EXISTS (SELECT 1 FROM units x WHERE x.short_name = u.short_name OR x.name = u.name);

INSERT INTO datamaster_histories (table_name, record_id, action, snapshot, change_note, created_by, created_at)
SELECT 'units', x.id, 'Thêm mới',
       CONCAT('{"Ký hiệu":"', x.short_name, '","Tên đơn vị tính":"', x.name,
              '","Nhóm đơn vị":"Đếm \\/ Bao bì","Hệ số quy đổi":"', x.factor_to_base,
              '","Trạng thái duyệt":"Đã duyệt","Trạng thái sử dụng":"Hoạt động"}'),
       CONCAT('Khai báo mới đơn vị tính: ', x.short_name, ' (nạp DM VPP NM1).'), @actor, @wms_now
FROM units x
WHERE @ok AND x.created_by = @actor
  AND NOT EXISTS (SELECT 1 FROM datamaster_histories h WHERE h.table_name = 'units' AND h.record_id = x.id);

UPDATE tmp_vpp_nm1 t JOIN units x ON x.short_name = t.unit_short SET t.unit_id = x.id;

-- -----------------------------------------------------------------------------
-- BƯỚC 2: Tên VPP
-- -----------------------------------------------------------------------------
INSERT INTO vpp_names (name, app_status, status_id, created_by, approved_by, approved_at, created_at, updated_at)
SELECT t.name, 'approved', 1, @actor, @actor, @wms_now, @wms_now, @wms_now
FROM tmp_vpp_nm1 t
WHERE @ok AND NOT EXISTS (SELECT 1 FROM vpp_names n WHERE n.name = t.name)
ORDER BY t.stt;

UPDATE tmp_vpp_nm1 t JOIN vpp_names n ON n.name = t.name SET t.name_id = n.id;

INSERT INTO datamaster_histories (table_name, record_id, action, snapshot, change_note, created_by, created_at)
SELECT 'vpp_names', n.id, 'Thêm mới',
       CONCAT('{"Tên VPP":"', REPLACE(REPLACE(n.name, '\\', '\\\\'), '"', '\\"'), '"}'),
       CONCAT('Khai báo mới tên VPP: ', n.name, ' (nạp DM VPP NM1, mã hàng ', t.src_code, ').'),
       @actor, @wms_now
FROM vpp_names n JOIN tmp_vpp_nm1 t ON t.name_id = n.id
WHERE @ok AND n.created_by = @actor
  AND NOT EXISTS (SELECT 1 FROM datamaster_histories h WHERE h.table_name = 'vpp_names' AND h.record_id = n.id);

-- Tên VPP cũ không có trong file và chưa dùng ở danh mục VPP -> xoá (kèm lịch sử dữ liệu gốc)
DROP TEMPORARY TABLE IF EXISTS tmp_vpp_nm1_old;
CREATE TEMPORARY TABLE tmp_vpp_nm1_old (id bigint unsigned NOT NULL PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO tmp_vpp_nm1_old (id)
SELECT n.id FROM vpp_names n
WHERE @ok
  AND n.id NOT IN (SELECT name_id FROM tmp_vpp_nm1 WHERE name_id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM vpp_categories c WHERE c.vpp_names_id = n.id)
  AND NOT EXISTS (SELECT 1 FROM vpp_category_histories c WHERE c.vpp_names_id = n.id);
SELECT COUNT(*) AS so_ten_vpp_cu_se_xoa FROM tmp_vpp_nm1_old;
DELETE h FROM datamaster_histories h JOIN tmp_vpp_nm1_old o ON o.id = h.record_id WHERE h.table_name = 'vpp_names';
DELETE n FROM vpp_names n JOIN tmp_vpp_nm1_old o ON o.id = n.id;

-- -----------------------------------------------------------------------------
-- BƯỚC 3: Danh mục VPP công ty
-- -----------------------------------------------------------------------------
UPDATE tmp_vpp_nm1 t JOIN vpp_categories c ON c.vpp_names_id = t.name_id SET t.cat_id = c.id;
UPDATE tmp_vpp_nm1 SET is_new = IF(cat_id IS NULL, 1, 0);

-- 3a. Mã đã có cùng tên: cập nhật ĐVT + nhóm nếu khác file
DROP TEMPORARY TABLE IF EXISTS tmp_vpp_nm1_upd;
CREATE TEMPORARY TABLE tmp_vpp_nm1_upd (
  cat_id bigint unsigned NOT NULL PRIMARY KEY, note text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO tmp_vpp_nm1_upd (cat_id, note)
SELECT c.id,
       CONCAT_WS(' | ',
         IF(c.unit_id <=> t.unit_id, NULL,
            CONCAT('Đơn vị tính: ', IFNULL((SELECT name FROM units WHERE id = c.unit_id), '—'), ' -> ',
                   (SELECT name FROM units WHERE id = t.unit_id))),
         IF(c.classification <=> CONCAT('{"group":"', t.grp, '"}'), NULL,
            CONCAT('Nhóm mua hàng: ', IFNULL(c.classification, 'Chưa phân loại'), ' -> ',
                   CASE t.grp WHEN '1' THEN 'Nhóm 1' WHEN '2' THEN 'Nhóm 2' WHEN '3' THEN 'Nhóm 3'
                              WHEN '4' THEN 'Nhóm 4' ELSE 'Nhóm 5 - Mua hàng khi có nhu cầu' END)))
FROM vpp_categories c JOIN tmp_vpp_nm1 t ON t.cat_id = c.id
WHERE @ok AND t.is_new = 0
  AND (NOT (c.unit_id <=> t.unit_id) OR NOT (c.classification <=> CONCAT('{"group":"', t.grp, '"}')));

UPDATE vpp_categories c JOIN tmp_vpp_nm1 t ON t.cat_id = c.id JOIN tmp_vpp_nm1_upd u ON u.cat_id = c.id
SET c.unit_id = t.unit_id, c.classification = CONCAT('{"group":"', t.grp, '"}'),
    c.updated_by = @actor, c.updated_at = @wms_now;

INSERT INTO vpp_category_histories (vpp_category_id, action, code, vpp_names_id, unit_id, classification,
       purchasing_department, app_status, status_id, change_note, created_by, created_at)
SELECT c.id, 'Sửa', c.code, c.vpp_names_id, c.unit_id, c.classification, c.purchasing_department,
       c.app_status, c.status_id, CONCAT(u.note, ' (nạp DM VPP NM1)'), @actor, @wms_now
FROM vpp_categories c JOIN tmp_vpp_nm1_upd u ON u.cat_id = c.id;

-- 3b. Mã mới: P + 5 số, nối tiếp số lớn nhất đang có, theo thứ tự file
SET @base := (SELECT IFNULL(MAX(CAST(SUBSTRING(code, 2) AS UNSIGNED)), 0) FROM vpp_categories WHERE code LIKE 'P%');

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_nm1_rank;
CREATE TEMPORARY TABLE tmp_vpp_nm1_rank (stt int NOT NULL PRIMARY KEY, rn int NOT NULL) ENGINE=InnoDB;
SET @rn := 0;
INSERT INTO tmp_vpp_nm1_rank (stt, rn)
SELECT s.stt, (@rn := @rn + 1) FROM (SELECT stt FROM tmp_vpp_nm1 WHERE is_new = 1 ORDER BY stt) s ORDER BY s.stt;

INSERT INTO vpp_categories (code, vpp_names_id, manufacturers_id, unit_id, app_status, status_id,
       created_by, updated_by, approved_by, approved_at, created_at, updated_at, classification, purchasing_department)
SELECT CONCAT('P', LPAD(CAST(@base + r.rn AS UNSIGNED), 5, '0')), t.name_id, NULL, t.unit_id, 'approved', 1,
       @actor, @actor, @actor, @wms_now, @wms_now, @wms_now, CONCAT('{"group":"', t.grp, '"}'), 'admin'
FROM tmp_vpp_nm1 t JOIN tmp_vpp_nm1_rank r ON r.stt = t.stt
WHERE @ok AND t.name_id IS NOT NULL AND t.unit_id IS NOT NULL
ORDER BY t.stt;

UPDATE tmp_vpp_nm1 t JOIN vpp_categories c ON c.vpp_names_id = t.name_id SET t.cat_id = c.id;

INSERT INTO vpp_category_histories (vpp_category_id, action, code, vpp_names_id, unit_id, classification,
       purchasing_department, app_status, status_id, change_note, created_by, created_at)
SELECT c.id, 'Thêm mới', c.code, c.vpp_names_id, c.unit_id, c.classification, c.purchasing_department,
       c.app_status, c.status_id,
       CONCAT('Khai báo mới danh mục VPP công ty, mã ', c.code, ' (nạp DM VPP NM1, mã hàng gốc ', t.src_code, ').'),
       @actor, @wms_now
FROM vpp_categories c JOIN tmp_vpp_nm1 t ON t.cat_id = c.id
WHERE @ok AND c.created_by = @actor
  AND NOT EXISTS (SELECT 1 FROM vpp_category_histories h WHERE h.vpp_category_id = c.id AND h.action = 'Thêm mới');

-- -----------------------------------------------------------------------------
-- BƯỚC 4: VPP của phòng - mọi phòng ban đủ mọi mã (giống DepartmentVpp::syncRows)
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO vpp_department_categories (department_id, category_id, status_id, created_by, created_at, updated_at)
SELECT d.id, c.id, 1, @actor, @wms_now, @wms_now
FROM deparments d CROSS JOIN vpp_categories c
WHERE @ok
  AND NOT EXISTS (SELECT 1 FROM vpp_department_categories x WHERE x.department_id = d.id AND x.category_id = c.id);

-- -----------------------------------------------------------------------------
-- KẾT QUẢ
-- -----------------------------------------------------------------------------
-- (MySQL không cho dùng 1 bảng tạm 2 lần trong 1 câu lệnh -> đếm riêng từng câu)
SET @r_file := (SELECT COUNT(*) FROM tmp_vpp_nm1);
SET @r_cat := (SELECT COUNT(*) FROM tmp_vpp_nm1 WHERE cat_id IS NOT NULL);
SET @r_nounit := (SELECT COUNT(*) FROM tmp_vpp_nm1 WHERE unit_id IS NULL);
SELECT
  @r_file AS dong_trong_file,
  @r_cat AS da_co_ma_vpp,
  @r_nounit AS thieu_dvt_phai_0,
  (SELECT COUNT(*) FROM tmp_vpp_nm1_upd) AS ma_cu_cap_nhat,
  (SELECT COUNT(*) FROM vpp_names) AS tong_ten_vpp,
  (SELECT COUNT(*) FROM vpp_categories) AS tong_ma_vpp,
  (SELECT COUNT(*) FROM vpp_department_categories) AS tong_vpp_cua_phong;

DROP TEMPORARY TABLE IF EXISTS tmp_vpp_nm1, tmp_vpp_nm1_unit, tmp_vpp_nm1_old, tmp_vpp_nm1_upd, tmp_vpp_nm1_rank;
