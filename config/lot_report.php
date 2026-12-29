<?php

/*
|--------------------------------------------------------------------------
| PHIẾU THEO DÕI SỬ DỤNG THEO MÃ XUẤT NHẬP / MÃ ỐNG CHUẨN
|--------------------------------------------------------------------------
| Trang in App\Http\Controllers\General\LotReportController (route lotReport), mở khi bấm
| vào một mã xuất nhập (C-/M-/P-…) hoặc mã ống chuẩn ở bất kỳ trang nào (layout.lotLink).
|
| Mỗi loại hàng một khối:
| - title / title_en : 2 dòng tiêu đề phiếu (tiếng Việt in hoa + tiếng Anh).
| - ref_sop / format : "Số SOP tham khảo" + "Số biểu mẫu" ở góc trên phải, CHỈ phiếu chất chuẩn.
|                      Hoá chất, vật tư, VPP không in hai số này (người dùng chốt 29/12/2026).
*/

return [
    'standard' => [
        'title' => 'PHIẾU SỬ DỤNG CHẤT CHUẨN',
        'title_en' => 'ANALYTICAL STANDARD USAGE REGISTER',
        'ref_sop' => 'QC-SOP-013',
        'format' => 'QC/F/051-05',
    ],
    'chemical' => [
        'title' => 'PHIẾU SỬ DỤNG HOÁ CHẤT',
        'title_en' => 'CHEMICAL USAGE REGISTER',
    ],
    'material' => [
        'title' => 'PHIẾU SỬ DỤNG VẬT TƯ',
        'title_en' => 'MATERIAL USAGE REGISTER',
    ],
    'vpp' => [
        'title' => 'PHIẾU SỬ DỤNG VĂN PHÒNG PHẨM',
        'title_en' => 'STATIONERY USAGE REGISTER',
    ],
];
