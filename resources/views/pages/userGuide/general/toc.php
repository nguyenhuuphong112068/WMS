<?php

/*
|--------------------------------------------------------------------------
| HƯỚNG DẪN SỬ DỤNG - BẮT ĐẦU & BẢO MẬT
|--------------------------------------------------------------------------
| Tài liệu chung cho mọi người dùng: đăng nhập - mật khẩu - hết phiên (LoginController,
| UpdateUserActivity), Trang chủ (HomeController), chữ ký điện tử (VerifiesSignature) và
| các màn hình truy vết theo 21 CFR Part 11 (Lịch Sử Đăng Nhập, Audit Trail).
*/

return [
    'Đăng nhập' => [
        ['id' => 'dang-nhap', 'file' => 'login', 'title' => 'Đăng Nhập & Đăng Xuất', 'icon' => 'fas fa-sign-in-alt',
            'keywords' => 'dang nhap dang xuat tai khoan username mat khau sai bi khoa'],
        ['id' => 'doi-mat-khau', 'file' => 'changePassword', 'title' => 'Đổi Mật Khẩu', 'icon' => 'fas fa-key',
            'keywords' => 'doi mat khau lan dau het han 90 ngay do phuc tap chu hoa ky tu dac biet trung mat khau cu'],
        ['id' => 'khoa-het-phien', 'file' => 'lockTimeout', 'title' => 'Khoá Tài Khoản & Hết Phiên', 'icon' => 'fas fa-user-lock',
            'keywords' => 'khoa tai khoan 5 lan 15 phut tu dang xuat het phien khong thao tac vo hieu hoa'],
        ['id' => 'tra-cuu-cong-khai', 'file' => 'publicLookup', 'title' => 'Tra Cứu Tồn Kho Không Cần Đăng Nhập', 'icon' => 'fas fa-search',
            'path' => 'Trang đăng nhập › Tra cứu tồn kho',
            'route' => 'publicChemicalLookup',
            'helpRoutes' => ['publicStandardLookup', 'publicMaterialLookup', 'publicVppLookup'],
            'keywords' => 'tra cuu cong khai ton kho vi tri hoa chat chat chuan vat tu khong dang nhap mat bang 3d quet ma camera',
            // Trang công khai (không có .content-wrapper): chụp cả trang khi chưa đăng nhập, tra một hoá chất ở chế độ Mặt bằng
            'shots' => [['name' => 'public-lookup', 'url' => '/tra-cuu-hoa-chat?department_id=9&q=Dodecyl', 'user' => '-',
                'clip' => 'body', 'maxHeight' => 1000, 'height' => 1000, 'width' => 1440, 'pad' => 0, 'afterJs' => 1500,
                'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms));"
                    ." const b = document.querySelector('[data-mz-view=\"room\"]'); if (b) b.click(); await w(800); return true; })()"]]],
    ],
    'Trang Chủ' => [
        ['id' => 'trang-chu', 'file' => 'home', 'title' => 'Trang Chủ', 'icon' => 'fas fa-home',
            'path' => 'Trang chủ', 'route' => 'pages.home',
            // Ảnh lời chào đầu trang (thanh trên cùng home-topnav cắt từ ảnh toàn trang)
            'shots' => [['name' => 'home-hero', 'clip' => '.hero3d', 'maxHeight' => 400, 'pad' => 0]],
            'keywords' => 'trang chu dashboard banner thanh tren cung thong bao chuong nut hoi'],
        ['id' => 'ma-tran', 'file' => 'homeMatrix', 'title' => 'Ma Trận Tổng Quan', 'icon' => 'fas fa-th',
            'path' => 'Trang chủ › Ma trận tổng quan',
            'keywords' => 'ma tran tong quan nghiep vu doi tuong vat tu hoa chat chat chuan dung chung nhan gui'],
        ['id' => 'the-de-nghi', 'file' => 'homeCards', 'title' => 'Đề Nghị Chờ Bạn Xem Xét', 'icon' => 'fas fa-file-signature',
            'path' => 'Trang chủ › Đề nghị chờ bạn xem xét',
            'keywords' => 'the de nghi cho ky duyet cho phong ban xu ly da cap cho ban tu chuyen phong'],
        ['id' => 'thong-bao', 'file' => 'homeNotifications', 'title' => 'Thông Báo - Lịch Sử Đề Nghị', 'icon' => 'fas fa-bell',
            'path' => 'Thanh trên cùng › Chuông thông báo',
            'keywords' => 'thong bao chuong lich su de nghi dang cho da xu ly chua doc doc het rightnav'],
    ],
    'Theo dõi theo mã' => [
        // Trang in riêng (route lotReport/{code}), mở bằng cách bấm mã ở mọi trang - không có nút "Mở màn hình"
        ['id' => 'phieu-theo-doi', 'file' => 'lotReport', 'title' => 'Phiếu Theo Dõi Sử Dụng Theo Mã', 'icon' => 'fas fa-receipt',
            'path' => 'Bấm vào mã xuất nhập / mã ống chuẩn ở mọi trang',
            'keywords' => 'phieu theo doi su dung ma xuat nhap ma ong chuan lien ket in phieu lich su lo nhap xuat ton report'],
    ],
    'Bảo mật - 21 CFR Part 11' => [
        ['id' => 'cfr-part-11', 'file' => 'cfr', 'title' => 'Tuân Thủ 21 CFR Part 11', 'icon' => 'fas fa-shield-alt',
            'keywords' => 'cfr part 11 gmp ho so dien tu chu ky dien tu tuan thu truy vet'],
        ['id' => 'lich-su-dang-nhap', 'file' => 'loginHistory', 'title' => 'Lịch Sử Đăng Nhập', 'icon' => 'fas fa-history',
            'path' => 'Lịch Sử Đăng Nhập › Toàn Hệ Thống / Của Tôi',
            'route' => 'pages.loginHistory.list', 'perm' => 'login_history_view',
            'helpRoutes' => ['pages.loginHistory.mine'],
            'keywords' => 'lich su dang nhap phien dang truc tuyen ip trinh duyet cua toi xuat excel'],
        ['id' => 'audit-trail', 'file' => 'auditTrail', 'title' => 'Audit Trail', 'icon' => 'fas fa-fingerprint',
            'path' => 'Lịch Sử Đăng Nhập › Audit Trail',
            'route' => 'pages.auditTrail.list', 'perm' => 'auditTrail_view',
            'keywords' => 'audit trail nhat ky thao tac gia tri cu gia tri moi truy vet'],
        ['id' => 'quan-tri-tai-khoan', 'file' => 'accountAdmin', 'title' => 'Quản Trị Tài Khoản', 'icon' => 'fas fa-users-cog',
            'path' => 'Quản Trị › Phân Quyền › User',
            'keywords' => 'tao tai khoan reset mat khau tam vo hieu hoa mo khoa quan tri'],
    ],
    'Thiết bị' => [
        ['id' => 'cai-dat-tablet', 'file' => 'tabletSetup', 'title' => 'Cài Đặt Tablet Quét Mã', 'icon' => 'fas fa-tablet-alt',
            'path' => 'Cài Đặt Tablet',
            'route' => 'tabletSetup', 'perm' => 'Admin',
            // Trang đứng riêng (không có khung menu): cắt khối nội dung chính
            'shots' => [['name' => 'cai-dat-tablet', 'clip' => '.ts-shell', 'maxHeight' => 1100, 'pad' => 0]],
            'keywords' => 'tablet may tinh bang camera quet ma qr chrome flags http insecure origin knox mdm co trang thu nho phong to zoom'],
    ],
    'Quản trị hệ thống' => [
        ['id' => 'co-so-du-lieu', 'file' => 'database', 'title' => 'Cơ Sở Dữ Liệu', 'icon' => 'fas fa-server',
            'path' => 'Cơ Sở Dữ Liệu',
            'route' => 'pages.database.list', 'perm' => 'Admin', 'chips' => [['Chỉ xem', '']],
            'shots' => [['name' => 'co-so-du-lieu', 'clip' => '.db-page', 'maxHeight' => 760, 'pad' => 0, 'afterJs' => 2500,
                'js' => "(async () => { const b = [...document.querySelectorAll('#db-table-list *')].find(e => e.textContent.trim() === 'chemical_imports'); if (b) b.click(); return true; })()"]],
            'keywords' => 'co so du lieu csdl bang truong quan he so do migration kiem tra cau truc admin'],
    ],
    'Hỗ trợ' => [
        ['id' => 'loi-thuong-gap', 'file' => 'faq', 'title' => 'Lỗi Thường Gặp', 'icon' => 'fas fa-question-circle'],
    ],
];
