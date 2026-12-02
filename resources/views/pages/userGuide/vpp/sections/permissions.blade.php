<p>Bảng dưới diễn giải mỗi vai trò được làm gì với VPP, đọc trực tiếp từ <b>Phân Quyền › Nhóm Quyền</b> hiện tại.
    Quyền tính theo phòng ban đang chọn; nút nào thiếu quyền sẽ không hiện. Cách thiết lập và bảng đầy đủ xem
    <a href="{{ route('pages.userGuide.show', 'permission') }}">Hướng dẫn Phân Quyền</a>.</p>

@include('pages.userGuide.shared.roleTable')

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div><ul class="mb-0 pl-3">
        <li><b>Sử Dụng VPP</b>: nút <a href="#su-dung-vpp">Sử dụng VPP</a> trên tab Sổ sử dụng VPP (trừ tồn ngay). Vai trò <b>Người Sử Dụng VPP</b> được cấp sẵn quyền này.</li>
        <li>Danh mục VPP công ty <b>không có quyền duyệt</b>: ai có quyền Thêm / Sửa Danh Mục VPP Chung thì lưu là có hiệu lực ngay.</li>
        <li><b>Tạo Đề Nghị VPP Liên Phòng Ban / Đến HC</b>: lập và gửi đề nghị ở 2 tab liên phòng ban.</li>
        <li>Người <b>ký</b> đề nghị liên phòng ban / VPP đến HC xét theo <b>vai trò Quản Lý Bộ Phận</b> của phòng đề nghị và phòng cấp phát,
            không theo quyền. Phiếu mua hàng chỉ phòng Hành Chánh lập; người ký: Quản Lý Bộ Phận Hành Chánh rồi Ban Giám Đốc; kho VPP Hành Chánh tự tiếp nhận.</li>
    </ul></div>
</div>
