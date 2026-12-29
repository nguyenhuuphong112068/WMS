<?php

/*
|--------------------------------------------------------------------------
| HƯỚNG DẪN SỬ DỤNG - VPP
|--------------------------------------------------------------------------
| Module VPP trải trên 5 nhóm menu (Danh Mục, Nhập, Đề Nghị - Sử Dụng, Tồn Kho, Mua Hàng). Mỗi mục là một file trong sections/, thường ứng với một tab của màn hình
| (xem App\Support\PageTabs). params['tab'] chỉ truyền cho màn hình đọc ?tab= trên URL.
*/

$sign = ['Ký bằng mật khẩu', 'is-warn'];
$byDept = ['Theo phòng ban đang chọn', ''];

return [
    'Bắt đầu' => [
        ['id' => 'tong-quan', 'file' => 'overview', 'title' => 'Tổng Quan & Vòng Đời VPP', 'icon' => 'fas fa-compass'],
        ['id' => 'so-do-chung', 'file' => 'flowMap', 'title' => 'Sơ Đồ Đường Đi Phiếu VPP', 'icon' => 'fas fa-project-diagram',
            'keywords' => 'ban do bieu do luong quy trinh duong di trang thai phieu du tru de nghi lien phong ban vpp cach ly ton kho tang giam'],
        ['id' => 'khai-niem-chung', 'file' => 'concepts', 'title' => 'Khái Niệm & Thao Tác Chung', 'icon' => 'fas fa-hand-pointer',
            'keywords' => 'ma xuat nhap qr ton kha dung fefo fifo mat khau ky dien tu tab'],
        ['id' => 'phan-quyen', 'file' => 'permissions', 'title' => 'Quyền Truy Cập', 'icon' => 'fas fa-user-shield'],
    ],
    'Danh Mục › VPP' => [
        ['id' => 'danh-muc-cong-ty', 'file' => 'companyCategory', 'title' => 'Danh Mục VPP Công Ty', 'icon' => 'fas fa-cubes',
            'path' => 'Danh Mục › VPP › tab Danh mục VPP công ty',
            'route' => 'pages.category.vppCategory.list', 'pane' => 'tabCompany', 'perm' => 'category_vpp_view',
            'keywords' => 'nhom du tru don vi tinh van phong pham'],
        ['id' => 'vat-tu-cua-phong', 'file' => 'departmentVpp', 'title' => 'VPP Của Phòng', 'icon' => 'fas fa-boxes',
            'path' => 'Danh Mục › VPP › tab VPP của phòng',
            'route' => 'pages.category.vppCategory.list', 'pane' => 'tabDepartment', 'perm' => 'category_vpp_view', 'chips' => [$byDept],
            // Tab không có nút Thêm mới: ảnh hộp thoại là hộp Sửa của dòng đầu
            'shots' => [
                ['name' => 'vat-tu-cua-phong', 'tab' => ['tabDepartment'], 'clip' => '.content-wrapper', 'maxHeight' => 640, 'pad' => 0],
                ['name' => 'vat-tu-cua-phong-form', 'tab' => ['tabDepartment'], 'js' => "__ug.click('#tabDepartment .btn-md-edit')", 'clip' => '.modal.show .modal-content', 'maxHeight' => 1400, 'pad' => 0],
            ],
            'keywords' => 'don vi tinh nguong ton toi thieu toi da dinh khu'],
        ['id' => 'danh-sach-chu-ky', 'file' => 'periodicLists', 'shotDept' => 20, 'title' => 'Danh Sách Theo Chu Kỳ', 'icon' => 'fas fa-sync-alt',
            'path' => 'Danh Mục › VPP › 2 tab DS ... theo chu kỳ',
            'route' => 'pages.category.vppCategory.list', 'pane' => ['tabPeriodicExternal', 'tabPeriodicEstimate'], 'perm' => 'category_vpp_view', 'chips' => [$byDept],
            'keywords' => 'dinh ky tu dong tao de nghi du tru hang thang cal'],
    ],
    'Nhập › VPP' => [
        ['id' => 'cho-kiem-tra', 'file' => 'importCheck', 'title' => 'Tab Nhập VPP (Chờ Kiểm Tra)', 'icon' => 'fas fa-clipboard-check',
            'path' => 'Nhập › VPP › tab Nhập VPP',
            'route' => 'pages.import.vppImport.list', 'pane' => 'impPaneCheck', 'perm' => 'import_vpp_view',
            // Hộp Xác nhận kiểm tra: bấm Kiểm tra dòng đầu, Thêm vị trí (tách lô) và nhập số lượng tách
            'extraShots' => [
                ['name' => 'cho-kiem-tra-form', 'tab' => ['impPaneCheck'], 'clip' => '#checkModal .modal-content', 'pad' => 0, 'maxHeight' => 1400, 'afterJs' => 1200,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms)); __ug.click('#impPaneCheck .btn-imp-check'); await w(1000);"
                        ." __ug.click('#checkModal .js-split-add'); await w(500); $('#checkModal .imp-split-row').eq(1).find('.js-split-amount').val(40).trigger('input'); await w(300); return true; })()"],
            ],
            'keywords' => 'biet tru dat khong dat tra hang tach lo nhieu vi tri them vi tri'],
        ['id' => 'nhap-vat-tu', 'file' => 'importBook', 'title' => 'Nhập VPP & Sổ Nhập', 'icon' => 'fas fa-dolly',
            'path' => 'Nhập › VPP › tab Sổ nhập VPP',
            'route' => 'pages.import.vppImport.list', 'pane' => 'impPaneBook', 'perm' => 'import_vpp_view', 'chips' => [$byDept],
            // Hộp thoại Nhập VPP mở từ tab Nhập VPP (tab Sổ nhập không có nút tạo)
            'shots' => [
                ['name' => 'nhap-vat-tu', 'clip' => '.content-wrapper', 'maxHeight' => 640, 'pad' => 0],
                ['name' => 'nhap-vat-tu-form', 'tab' => ['impPaneCheck'], 'js' => "document.querySelector('#impPaneCheck .btn-md-create').click()", 'clip' => '.modal.show .modal-content', 'maxHeight' => 1400, 'pad' => 0],
            ],
            'keywords' => 'phieu nhap ma xuat nhap in nhan qr han su dung hoa don'],
    ],
    'Đề Nghị - Sử Dụng › VPP' => [
        ['id' => 'su-dung-vpp', 'file' => 'useTab', 'shotDept' => 31, 'title' => 'Sử Dụng VPP (Ghi Sổ)', 'icon' => 'fas fa-hand-holding-medical',
            'path' => 'Đề Nghị - Sử Dụng › VPP › tab Sổ sử dụng VPP',
            'route' => 'pages.export.vppExport.list', 'pane' => 'mePaneBook', 'params' => ['tab' => 'book'], 'perm' => 'export_vpp_view',
            // Nút Sử dụng VPP nằm trên tab Sổ: ảnh màn hình viền đỏ nút, ảnh hộp thoại là hộp Sử Dụng VPP
            'shots' => [
                ['name' => 'su-dung-vpp', 'tab' => ['mePaneBook'], 'clip' => '.content-wrapper', 'highlight' => ['.btn-vpp-use'], 'maxHeight' => 420, 'pad' => 0],
                // Mở bảng Chọn Từ Tồn Kho rồi thêm 2 lô đầu cho thấy cả 2 khối
                ['name' => 'su-dung-vpp-form', 'tab' => ['mePaneBook'], 'clip' => '.modal.show .modal-content', 'maxHeight' => 1400, 'pad' => 0, 'afterJs' => 800,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms)); __ug.click('.btn-vpp-use'); await w(1200);"
                        ." __ug.click('#vppUseModal .vu-btn-picker'); await w(600);"
                        ." [...document.querySelectorAll('#vppUseModal .vu-pick:not(:disabled)')].slice(0, 2).forEach(b => b.click()); await w(400); return true; })()"],
            ],
            'keywords' => 'su dung vpp ghi so chon tu ton kho tru ton muc dich nguoi su dung'],
        ['id' => 'de-nghi-vpp', 'file' => 'vpp', 'shotDept' => 20, 'title' => 'Đề Nghị VPP Đến Hành Chánh', 'icon' => 'fas fa-paperclip',
            // Tab con Danh sách VPP cần đề nghị Hành Chính + hộp thoại cách Thêm vào đề nghị nháp
            'extraShots' => [
                ['name' => 'de-nghi-vpp-can', 'tab' => ['mePaneVpp'], 'js' => "__ug.click('[href=\"#vppSubWatchlist\"]')", 'clip' => '.content-wrapper', 'maxHeight' => 560, 'pad' => 0],
                ['name' => 'de-nghi-vpp-nhap', 'tab' => ['mePaneVpp'], 'clip' => '#vppWatchlistModal .modal-content', 'pad' => 0, 'afterJs' => 1500,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms)); __ug.click('[href=\"#vppSubWatchlist\"]'); await w(800);"
                        ." [...document.querySelectorAll('#vppSubWatchlist tbody input[type=checkbox]:not(:disabled)')].slice(0, 2).forEach(c => c.click()); await w(400);"
                        ." __ug.click('.btn-wl-vpp[data-mode=append]'); await w(800); return true; })()"],
            ],
            'path' => 'Đề Nghị - Sử Dụng › VPP › tab Đề nghị liên phòng ban - VPP đến HC',
            'route' => 'pages.export.vppExport.list', 'pane' => 'mePaneVpp', 'params' => ['tab' => 'vpp'], 'perm' => 'export_vpp_view',
            'keywords' => 'van phong pham hanh chinh hanh chanh kho vpp'],
        ['id' => 'lien-phong-ban', 'file' => 'transfer', 'shotDept' => 20, 'title' => 'Đề Nghị Liên Phòng Ban', 'icon' => 'fas fa-exchange-alt',
            'path' => 'Đề Nghị - Sử Dụng › VPP › tab Đề nghị liên phòng ban - Phòng ban khác',
            'route' => 'pages.export.vppExport.list', 'pane' => 'mePaneTransfer', 'params' => ['tab' => 'transfer'], 'perm' => 'export_vpp_view', 'chips' => [$sign],
            'keywords' => 'chuyen vat tu phong khac nhan hang tu choi nhan'],
        ['id' => 'so-cap-phat', 'file' => 'book', 'title' => 'Sổ Sử Dụng VPP', 'icon' => 'fas fa-book',
            'path' => 'Đề Nghị - Sử Dụng › VPP › tab Sổ sử dụng VPP',
            'route' => 'pages.export.vppExport.list', 'pane' => 'mePaneBook', 'params' => ['tab' => 'book'], 'perm' => 'export_vpp_view',
            'keywords' => 'so cap phat dieu chinh nguoi su dung'],
        ['id' => 'cach-ly', 'file' => 'quarantine', 'title' => 'Cách Ly - Loại Bỏ - Huỷ', 'icon' => 'fas fa-exclamation-triangle',
            'path' => 'Đề Nghị - Sử Dụng › VPP › tab Cách ly - Loại bỏ - Huỷ',
            'route' => 'pages.export.vppExport.list', 'pane' => 'mePaneQuarantine', 'params' => ['tab' => 'quarantine'], 'perm' => 'export_vpp_view', 'chips' => [$sign],
            'keywords' => 'hong het han cho quyet dinh tra ve kho'],
    ],
    'Tồn Kho › VPP' => [
        ['id' => 'ton-kho', 'file' => 'inventory', 'title' => 'Xem Tồn Kho & Cân Đối', 'icon' => 'fas fa-boxes',
            'path' => 'Tồn Kho › VPP › tab Theo mã xuất nhập / Tồn theo mã VPP / Tồn kho theo vị trí',
            'route' => 'pages.inventory.vppInventory.list', 'pane' => ['miPaneCode', 'miPaneMat', 'miPaneZone', 'miPaneExpiring'], 'perm' => 'inventory_vpp_view', 'chips' => [$byDept],
            'keywords' => 'ton dau ky cuoi ky can doi bieu do vi tri'],
        ['id' => 'kiem-ke', 'file' => 'stocktake', 'title' => 'Kiểm Kê Định Kỳ', 'icon' => 'fas fa-tasks',
            'path' => 'Tồn Kho › VPP › tab Kiểm kê định kỳ',
            'route' => 'pages.inventory.vppInventory.list', 'pane' => 'miPaneCheck', 'helpRoutes' => ['pages.inventory.vppStocktake.detail'], 'perm' => 'inventory_vpp_view',
            'keywords' => 'quy dem thuc te chenh lech chot phieu'],
    ],
    'Mua Hàng › VPP' => [
        ['id' => 'du-tru',
            // Hộp thoại Thêm VPP Mua Hàng (mặc định 1 cột tháng) trên chi tiết phiếu nháp HC-VPP id 2 - đổi id nếu phiếu bị xoá
            'extraShots' => [
                ['name' => 'du-tru-them-vpp', 'url' => '/estimate/vppEstimate/detail?id=2', 'clip' => '#itemCreateModal .modal-content', 'pad' => 0, 'maxHeight' => 900, 'afterJs' => 1200,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms)); $('.btn-est-item-create').first().trigger('click'); await w(900); $('#itemCreateModal .emi-pick-row').slice(0, 2).find('.emi-pick').prop('checked', true).trigger('change'); $('#itemCreateModal .btn-emi-pick-apply').trigger('click'); await w(700); return true; })()"],
            ],
            'file' => 'estimate', 'shotDept' => 38, 'title' => 'Lập & Trình Ký Phiếu Mua Hàng', 'icon' => 'fas fa-file-invoice',
            'path' => 'Mua Hàng › VPP › tab Danh sách phiếu',
            'route' => 'pages.estimate.vppEstimate.list', 'pane' => 'list', 'params' => ['tab' => 'list'], 'perm' => 'estimate_vpp_view', 'chips' => [$sign],
            'keywords' => 'quan ly bo phan ban giam doc thang du tru gui kho kiem tra ton sua so luong da kiem tra hanh chinh'],
        ['id' => 'can-du-tru', 'file' => 'watchlist', 'title' => 'Tổng Hợp Đề Nghị', 'icon' => 'fas fa-layer-group', 'shotDept' => 38,
            'path' => 'Mua Hàng › VPP › tab Tổng hợp đề nghị',
            'route' => 'pages.estimate.vppEstimate.list', 'pane' => 'watchlist', 'params' => ['tab' => 'watchlist'], 'perm' => 'estimate_vpp_view',
            'keywords' => 'tong hop de nghi cap phat can mua ngay duyet ky 20 19 lap nhanh phieu mua hang hanh chinh'],
        ['id' => 'theo-doi-du-tru', 'file' => 'estimateFollowUp', 'shotDept' => 38, 'title' => 'Tiếp Nhận & Hoàn Thành Mua Hàng', 'icon' => 'fas fa-truck-loading',
            'path' => 'Mua Hàng › VPP › tab Đơn mua hàng đã được phê duyệt',
            'route' => 'pages.estimate.vppEstimate.list', 'pane' => 'approved', 'params' => ['tab' => 'approved'], 'perm' => 'estimate_vpp_view',
            // Trang chi tiết phiếu đã duyệt: nút Hoàn thành / Huỷ trên từng mặt hàng
            'extraShots' => [
                ['name' => 'theo-doi-du-tru-chi-tiet', 'tab' => ['approved'], 'clip' => '.content-wrapper', 'maxHeight' => 560, 'pad' => 0, 'afterJs' => 4000,
                    'js' => "(async () => { location.href = document.querySelector('#approvedListTable a[href*=\"detail\"]').href; return true; })()"],
            ],
            'keywords' => 'hanh chanh tiep nhan hoan thanh huy muc theo doi xuat excel'],
    ],
    'Thống Kê › VPP' => [
        ['id' => 'thong-ke', 'file' => 'statistic', 'title' => 'Thống Kê Đề Nghị & Sử Dụng', 'icon' => 'fas fa-chart-bar',
            'path' => 'Thống Kê › VPP',
            'route' => 'pages.statistic.vpp.list', 'perm' => 'export_vpp_view', 'shotDept' => 20,
            'shots' => [['name' => 'thong-ke', 'url' => '/statistic/vpp?tab=transfer&from_date=2026-01-01&to_date=2026-12-31', 'clip' => '.content-wrapper', 'maxHeight' => 640, 'pad' => 0]],
            'keywords' => 'thong ke de nghi lien phong ban su dung bo phan ma tran so luong tong ky'],
    ],
    'Hỗ trợ' => [
        ['id' => 'tra-cuu', 'file' => 'publicLookup', 'title' => 'Tra Cứu Không Cần Đăng Nhập', 'icon' => 'fas fa-search-location',
            'keywords' => 'tim vi tri vpp khong dang nhap mat bang 3d quet ma camera'],
        ['id' => 'loi-thuong-gap', 'file' => 'faq', 'title' => 'Lỗi Thường Gặp', 'icon' => 'fas fa-question-circle'],
    ],
];
