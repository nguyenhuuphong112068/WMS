{{--
| Duyệt theo BỘ PHẬN TẠO (App\Support\ReviewDepartment) - Dữ Liệu Gốc và Danh mục công ty HC / CC / VT.
| Biến vào: $ugReviewScope = 'materData' (Dữ Liệu Gốc) | 'category' (Danh mục công ty).
--}}
<div class="ug-callout">
    <i class="fas fa-user-check"></i>
    <div><b>Ai duyệt?</b> Mỗi lần thêm mới hoặc sửa làm bản ghi về <b>Chờ duyệt</b>, hệ thống ghi lại <b>bộ phận đề nghị</b> (phòng đang
        chọn lúc đó). Đề nghị duyệt trên trang chủ và nút <b>Duyệt</b> / <b>Từ chối</b> chỉ dành cho người có quyền duyệt <b>tại chính
        bộ phận đó</b>:
        @if (($ugReviewScope ?? 'materData') === 'category')
            <b>Quản Lý Bộ Phận</b> của bộ phận tạo.
        @else
            <b>Quản Lý Bộ Phận</b> của bộ phận tạo, hoặc <b>Tổ Trưởng</b> phụ trách module đó (Vật Tư, Hoá Chất - Chất Chuẩn, VPP) của
            bộ phận tạo.
        @endif
        Admin luôn duyệt được. Người khác bấm Duyệt sẽ bị báo <i>"Bản ghi do bộ phận X tạo - chỉ Quản lý bộ phận hoặc Tổ trưởng phụ trách
        của bộ phận đó được duyệt."</i> Bản ghi tạo trước 18/12/2026 (chưa ghi bộ phận) thì ai có quyền duyệt ở phòng đang chọn đều duyệt được.</div>
</div>
