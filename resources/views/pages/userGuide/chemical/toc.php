<?php

/*
|--------------------------------------------------------------------------
| HƯỚNG DẪN SỬ DỤNG - HOÁ CHẤT
|--------------------------------------------------------------------------
| Module hoá chất trải trên Danh Mục, Nhập, Sử Dụng, Tồn Kho (kèm tab Đối chiếu ngưỡng PL IV) và
| Dự Trù. Mỗi mục là một file trong sections/, thường ứng với một tab (App\Support\PageTabs).
| params['tab'] chỉ truyền cho màn hình đọc ?tab= trên URL: Nhập, Sử Dụng, Dự Trù, Tồn Kho.
*/

$approve = ['Có bước duyệt', 'is-warn'];
$sign = ['Ký bằng mật khẩu', 'is-warn'];
$byDept = ['Theo phòng ban đang chọn', ''];
$byCompany = ['Toàn công ty', ''];

return [
    'Bắt đầu' => [
        ['id' => 'tong-quan', 'file' => 'overview', 'title' => 'Tổng Quan & Vòng Đời Hoá Chất', 'icon' => 'fas fa-compass'],
        ['id' => 'khai-niem-chung', 'file' => 'concepts', 'title' => 'Khái Niệm & Thao Tác Chung', 'icon' => 'fas fa-hand-pointer',
            'keywords' => 'ma xuat nhap han dung noi bo nghi dinh 24 tuong ky xuat vuot am kho quy doi kg'],
        ['id' => 'phan-quyen', 'file' => 'permissions', 'title' => 'Quyền Truy Cập', 'icon' => 'fas fa-user-shield'],
    ],
    'Danh Mục › Hoá Chất' => [
        ['id' => 'danh-muc-cong-ty', 'file' => 'companyCategory', 'title' => 'Danh Mục Hoá Chất Công Ty', 'icon' => 'fas fa-flask',
            'path' => 'Danh Mục › Hoá Chất › tab Danh mục hoá chất công ty',
            'route' => 'pages.category.chemicalCategory.list', 'pane' => 'tabCompany', 'perm' => 'category_chemical_view', 'chips' => [$approve],
            'keywords' => 'ti trong canh bao an toan cong thong tin quoc gia phan loai'],
        ['id' => 'hoa-chat-cua-phong', 'file' => 'departmentChemical', 'title' => 'Hoá Chất Của Phòng', 'icon' => 'fas fa-vials',
            'path' => 'Danh Mục › Hoá Chất › tab Hoá chất của phòng',
            'route' => 'pages.category.chemicalCategory.list', 'pane' => 'tabDepartment', 'perm' => 'category_chemical_view', 'chips' => [$byDept],
            'keywords' => 'don vi tinh khoi luong quy doi han dung noi bo dinh khu tuong ky'],
        ['id' => 'theo-san-pham', 'file' => 'productList', 'title' => 'Danh Sách Hoá Chất Theo Sản Phẩm', 'icon' => 'fas fa-box-open',
            'path' => 'Danh Mục › Hoá Chất › tab Danh sách hoá chất theo sản phẩm',
            'route' => 'pages.category.chemicalCategory.list', 'pane' => 'tabProduct', 'perm' => 'category_chemical_view', 'chips' => [$byDept],
            'keywords' => 'goi san pham chi tieu kiem hoa chat can dung goi y su dung'],
    ],
    'Nhập › Hoá Chất' => [
        ['id' => 'nhap-hoa-chat', 'file' => 'importCheck', 'title' => 'Nhập Hoá Chất & Kiểm Tra', 'icon' => 'fas fa-dolly',
            'path' => 'Nhập › Hoá Chất › tab Nhập hoá chất',
            'route' => 'pages.import.chemicalImport.list', 'pane' => 'impPaneCheck', 'perm' => 'import_chemical_view', 'chips' => [$byDept],
            'keywords' => 'phieu nhap cho kiem tra biet tru dat khong dat nha cung cap'],
        ['id' => 'so-nhap', 'file' => 'importBook', 'title' => 'Sổ Nhập Hoá Chất', 'icon' => 'fas fa-book',
            'path' => 'Nhập › Hoá Chất › tab Sổ nhập hoá chất',
            'route' => 'pages.import.chemicalImport.list', 'pane' => 'impPaneBook', 'params' => ['tab' => 'book'], 'perm' => 'import_chemical_view',
            // Trang in nhãn phụ (chỉ nhãn) và thanh công cụ trang in nhãn (ảnh dùng chung ở shared/labelPrint)
            'extraShots' => [
                ['name' => 'so-nhap-nhan-phu', 'tab' => ['impPaneBook'], 'clip' => '#labelStack .label', 'pad' => 10, 'afterJs' => 6000, 'js' => "(async () => { for (let i = 0; i < 30 && !document.querySelector('#impPaneBook a[href*=\"/subLabel?\"]'); i++) await new Promise(r => setTimeout(r, 400)); location.href = document.querySelector('#impPaneBook a[href*=\"/subLabel?\"]').href; return true; })()"],
                ['name' => 'so-nhap-in-nhan', 'tab' => ['impPaneBook'], 'clip' => '.toolbar', 'pad' => 0, 'afterJs' => 8000, 'width' => 1100, 'js' => "(async () => { for (let i = 0; i < 30 && !document.querySelector('#impPaneBook a[href*=\"/label?\"]'); i++) await new Promise(r => setTimeout(r, 400)); location.href = document.querySelector('#impPaneBook a[href*=\"/label?\"]').href; return true; })()"],
            ],
            'keywords' => 'in nhan phu qr dieu chinh khoa may in zebra mang loai nhap'],
        ['id' => 'bao-cao-nhap', 'file' => 'importReport', 'title' => 'Báo Cáo Nhập Hoá Chất', 'icon' => 'fas fa-chart-bar',
            'path' => 'Nhập › Hoá Chất › tab Báo cáo nhập hoá chất',
            'route' => 'pages.import.chemicalImport.list', 'pane' => 'impPaneReport', 'params' => ['tab' => 'report'], 'perm' => 'import_chemical_view',
            'keywords' => 'tong nhap quy doi kg'],
    ],
    'Sử Dụng › Hoá Chất' => [
        ['id' => 'su-dung',
            // Hộp thoại Sử Dụng sau khi chọn gói ở Cách 3 · Theo sản phẩm - chỉ tiêu
            'extraShots' => [
                ['name' => 'su-dung-theo-san-pham', 'url' => '/export/chemicalExport', 'tab' => ['expPaneDraft'], 'clip' => '#createModal .modal-content', 'pad' => 0, 'afterJs' => 1500,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms)); __ug.click('.btn-md-create'); await w(700); $('#createModal .exp-kit-select').select2('open'); await w(900); $('.select2-results__option[aria-selected]').first().trigger('mouseup'); await w(900); return true; })()"],
                // Bấm Đổi lô trên dòng cuối: danh sách mã xuất nhập khác của cùng hoá chất (FEFO rồi FIFO)
                ['name' => 'su-dung-doi-lo', 'url' => '/export/chemicalExport', 'tab' => ['expPaneDraft'], 'clip' => '#createModal .modal-content', 'pad' => 0, 'afterJs' => 1500,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms)); __ug.click('.btn-md-create'); await w(700); $('#createModal .exp-kit-select').select2('open'); await w(900); $('.select2-results__option[aria-selected]').first().trigger('mouseup'); await w(900); $('#expRowsBody .exp-lot-switch').last().trigger('click'); await w(500); return true; })()"],
            ], 'file' => 'use', 'title' => 'Sử Dụng Hoá Chất & Phiếu Tạm', 'icon' => 'fas fa-vials',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Sử Dụng Hoá Chất',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneDraft', 'perm' => 'export_chemical_view', 'chips' => [$byDept],
            'keywords' => 'quet ma luu tam xuat vuot 5% nguoi kiem tra'],
        ['id' => 'so-su-dung',
            // Sổ mặc định lọc Hôm nay: chụp với khoảng 30 ngày để có dữ liệu
            'shots' => [['name' => 'so-su-dung', 'url' => '/export/chemicalExport?tab=book&book_from=2026-10-15&book_to=2026-11-14', 'tab' => ['expPaneBook'], 'clip' => '.content-wrapper', 'maxHeight' => 640, 'pad' => 0]],
            'file' => 'book', 'title' => 'Sổ Sử Dụng Hoá Chất', 'icon' => 'fas fa-book',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Sổ sử dụng hoá chất',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneBook', 'params' => ['tab' => 'book'], 'perm' => 'export_chemical_view',
            'keywords' => 'so phieu kn oos bcsl dieu chinh'],
        ['id' => 'tra-ve-kho', 'file' => 'returnTab', 'title' => 'Trả Acetonitril / Methanol Về Kho', 'icon' => 'fas fa-undo-alt',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Trả hoá chất Acetonitril hoặc Methanol về kho',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneReturn', 'params' => ['tab' => 'return'], 'perm' => 'export_chemical_view',
            'shots' => [['name' => 'tra-ve-kho', 'clip' => '.content-wrapper', 'maxHeight' => 640, 'pad' => 0]],
            'keywords' => 'tra ve kho acetonitril methanol acn meoh pha dong dung moi con du huy phieu tra'],
        ['id' => 'hoa-chat-cam', 'file' => 'banned', 'title' => 'Sổ Hoá Chất Cấm', 'icon' => 'fas fa-ban',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Hoá chất cấm',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneBanned', 'params' => ['tab' => 'banned'], 'perm' => 'export_chemical_view',
            'keywords' => 'luat dau tu 2025 nhom 11 quan ly kho'],
        ['id' => 'lien-phong-ban', 'file' => 'transfer', 'title' => 'Đề Nghị Chuyển Liên Phòng Ban', 'icon' => 'fas fa-people-arrows',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Đề nghị chuyển liên phòng ban',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneRequest', 'params' => ['tab' => 'request'], 'perm' => 'export_chemical_view',
            'keywords' => 'cap phat nhan tu choi nhan phong khac'],
        ['id' => 'cach-ly', 'file' => 'quarantine', 'title' => 'Cách Ly - Loại Bỏ - Huỷ', 'icon' => 'fas fa-biohazard',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Cách ly - Loại bỏ - Huỷ',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneQuarantine', 'params' => ['tab' => 'quarantine'], 'perm' => 'export_chemical_view', 'chips' => [$sign],
            'keywords' => 'hong het han cho quyet dinh'],
        ['id' => 'bao-cao-su-dung', 'file' => 'report', 'title' => 'Báo Cáo Sử Dụng', 'icon' => 'fas fa-chart-bar',
            'path' => 'Đề Nghị - Sử Dụng › Hoá Chất › tab Báo cáo theo khoảng thời gian',
            'route' => 'pages.export.chemicalExport.list', 'pane' => 'expPaneReport', 'params' => ['tab' => 'report'], 'perm' => 'export_chemical_view'],
    ],
    'Tồn Kho › Hoá Chất' => [
        ['id' => 'ton-kho', 'file' => 'inventory', 'title' => 'Xem Tồn Kho & Cân Đối', 'icon' => 'fas fa-boxes',
            'path' => 'Tồn Kho › Hoá Chất › tab Theo mã xuất nhập / Theo hoá chất / Theo định khu',
            'route' => 'pages.inventory.chemicalInventory.list', 'pane' => ['invPaneCode', 'invPaneChem', 'invPaneZone'], 'perm' => 'inventory_chemical_view', 'chips' => [$byDept],
            // Tab Theo định khu ở chế độ 3D - phòng QC2 (9) có kho QC09 đã khai lưới vị trí
            'extraShots' => [
                ['name' => 'ton-kho-3d', 'tab' => ['invPaneZone'], 'dept' => 9, 'clip' => '#invPaneZone', 'maxHeight' => 1000, 'height' => 1000, 'pad' => 0, 'afterJs' => 1500,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms));"
                        ." for (let i = 0; i < 30 && !document.querySelector('#invZoneMap [data-mz-view]'); i++) await w(300);"
                        ." document.querySelector('#invZoneMap [data-mz-view=\"3d\"]').click(); await w(800); return true; })()"],
                // Chế độ Mặt bằng (cả kho/phòng theo mặt bằng Định Khu): tìm tên hoá chất của thùng hàng đầu tiên để khung
                // phóng tới các thùng khớp
                ['name' => 'ton-kho-mat-bang', 'tab' => ['invPaneZone'], 'dept' => 9, 'clip' => '#invPaneZone', 'maxHeight' => 1000, 'height' => 1000, 'pad' => 0, 'afterJs' => 1500,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms));"
                        ." for (let i = 0; i < 30 && !document.querySelector('#invZoneMap [data-mz-view]'); i++) await w(300);"
                        ." document.querySelector('#invZoneMap [data-mz-view=\"room\"]').click(); await w(800);"
                        ." const box = document.querySelector('#invZoneMap .w3d-box'); const t = box ? box.getAttribute('title') : '';"
                        ." const word = ((t.split(': ')[1] || '').split(',')[0] || '').trim().split(' ')[0];"
                        ." $('#invZoneMap .mz-search input').val(word).trigger('input'); await w(1200); return true; })()"],
                // Khối "Chưa xếp vị trí" mở, chọn sẵn 2 thẻ - viền đỏ cụm nút Chọn tất cả / Định khu N mã đã chọn
                ['name' => 'ton-kho-chua-xep', 'tab' => ['invPaneZone'], 'dept' => 9, 'clip' => '#invPaneZone', 'maxHeight' => 760, 'pad' => 0, 'afterJs' => 800,
                    'highlight' => ['#invZoneMap .mz-unzoned-tools'],
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms));"
                        ." for (let i = 0; i < 30 && !document.querySelector('#invZoneMap .mz-ucard'); i++) await w(300);"
                        ." document.querySelector('#invZoneMap [data-mz-view=\"cards\"]')?.click(); await w(300);"
                        ." document.querySelector('#invZoneMap .mz-unzoned').classList.remove('is-closed');"
                        ." document.querySelectorAll('#invZoneMap .mz-ucard').forEach((c, i) => { if (i === 1 || i === 2) c.click(); if (i >= 20) c.style.display = 'none'; });"
                        ." document.querySelectorAll('#invZoneMap .mz-wh').forEach(w => w.classList.add('is-closed'));"
                        ." return true; })()"],
                // Hộp thoại Định Khu Nhanh mở từ nút "Định khu N mã đã chọn", danh sách vị trí mở sẵn
                ['name' => 'ton-kho-dinh-khu-nhanh', 'tab' => ['invPaneZone'], 'dept' => 9, 'clip' => '.modal.show .modal-content, .select2-container--open .select2-dropdown',
                    'maxHeight' => 1200, 'pad' => 0, 'afterJs' => 2500,
                    'js' => "(async () => { const w = ms => new Promise(r => setTimeout(r, ms));"
                        ." for (let i = 0; i < 30 && !document.querySelector('#invZoneMap .mz-ucard'); i++) await w(300);"
                        ." document.querySelector('#invZoneMap [data-mz-view=\"cards\"]')?.click(); await w(300);"
                        ." document.querySelector('#invZoneMap .mz-unzoned').classList.remove('is-closed');"
                        ." document.querySelectorAll('#invZoneMap .mz-ucard').forEach((c, i) => { if (i < 3) c.click(); });"
                        ." document.querySelector('#invZoneMap .mz-assign-picked').click(); return true; })()"],
            ],
            'keywords' => 'ton dau ky cuoi ky am kho sap het can doi bieu do so do 3d dinh khu chua xep vi tri dinh khu nhanh'],
        ['id' => 'han-dung', 'file' => 'expiry', 'title' => 'Cận Hạn & Hạn Dùng Nội Bộ', 'icon' => 'fas fa-hourglass-half',
            'path' => 'Tồn Kho › Hoá Chất › tab Cận hạn dùng / Chưa có hạn nội bộ',
            'route' => 'pages.inventory.chemicalInventory.list', 'pane' => ['invPaneExpiring', 'invPaneInternal'], 'perm' => 'inventory_chemical_view',
            'keywords' => 'mo nap han ap dung het han'],
        ['id' => 'nguong-pl-iv', 'file' => 'threshold', 'title' => 'Ngưỡng Tồn Trữ PL IV', 'icon' => 'fas fa-exclamation-triangle',
            'path' => 'Tồn Kho › Hoá Chất › tab Đối chiếu ngưỡng PL IV',
            'route' => 'pages.inventory.chemicalInventory.list', 'pane' => 'invPaneThreshold', 'params' => ['tab' => 'threshold'], 'perm' => 'inventory_chemical_view', 'chips' => [$byCompany],
            'keywords' => 'phu luc iv bang a bang b nhom 9 nhom 10 ke hoach phong ngua ung pho su co'],
    ],
    'Mua Hàng › Hoá Chất' => [
        ['id' => 'du-tru', 'file' => 'estimate', 'title' => 'Lập & Trình Ký Phiếu Mua Hàng', 'icon' => 'fas fa-file-invoice',
            'path' => 'Mua Hàng › Hoá Chất › tab Danh sách phiếu',
            'route' => 'pages.estimate.chemicalEstimate.list', 'pane' => 'list', 'params' => ['tab' => 'list'], 'perm' => 'estimate_chemical_view', 'chips' => [$sign],
            'extraShots' => [
                ['name' => 'du-tru-them-mat-hang', 'url' => '/estimate/chemicalEstimate/detail?id=6', 'dept' => 9, 'js' => "__ug.click('.btn-est-item-create')", 'clip' => '.modal.show .modal-content', 'maxHeight' => 900, 'pad' => 0],
            ],
            'keywords' => 'quan ly bo phan ban giam doc nguong code nha san xuat cong thong tin quoc gia'],
        ['id' => 'can-du-tru', 'file' => 'watchlist', 'title' => 'Danh Sách Hoá Chất Cần Mua Hàng', 'icon' => 'fas fa-clipboard-list',
            'path' => 'Mua Hàng › Hoá Chất › tab Danh sách hoá chất cần mua hàng',
            'route' => 'pages.estimate.chemicalEstimate.list', 'pane' => 'watchlist', 'params' => ['tab' => 'watchlist'], 'perm' => 'estimate_chemical_view',
            'keywords' => 'duoi nguong toi thieu'],
        ['id' => 'theo-doi-du-tru', 'file' => 'estimateFollowUp', 'title' => 'Theo Dõi & Tiếp Nhận Mua Hàng', 'icon' => 'fas fa-truck-loading',
            'path' => 'Mua Hàng › Hoá Chất › tab Theo dõi mua hàng / Đơn mua hàng đã được phê duyệt',
            'route' => 'pages.estimate.chemicalEstimate.list', 'pane' => ['tracking', 'approved'], 'params' => ['tab' => 'tracking'], 'perm' => 'estimate_chemical_view',
            'keywords' => 'cung ung tiep nhan ngay hen huy muc trao doi'],
    ],
    'Hỗ trợ' => [
        ['id' => 'tra-cuu', 'file' => 'publicLookup', 'title' => 'Tra Cứu Không Cần Đăng Nhập', 'icon' => 'fas fa-search-location',
            'keywords' => 'tim vi tri hoa chat dang nhap mat bang 3d quet ma camera'],
        ['id' => 'loi-thuong-gap', 'file' => 'faq', 'title' => 'Lỗi Thường Gặp', 'icon' => 'fas fa-question-circle'],
    ],
];
