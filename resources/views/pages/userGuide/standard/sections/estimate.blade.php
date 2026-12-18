<p>Lập <b>phiếu mua hàng</b> để Cung Ứng mua chất chuẩn. Cách làm giống hệt
    <a href="{{ route('pages.userGuide.show', 'chemical') }}#du-tru">mua hàng hoá chất</a>:</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/standard/du-tru.png', 'caption' => 'Màn hình Mua Hàng › Chất Chuẩn › tab Danh sách phiếu'])
<ol class="ug-steps">
    <li>Ở tab <b>Danh sách phiếu</b>, tạo phiếu, chọn tháng / năm mua hàng.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/standard/du-tru-lap-phieu.png', 'caption' => 'Hộp thoại Lập Phiếu Mua Hàng Chất Chuẩn', 'width' => 420])
    </li>
    <li>Thêm mặt hàng từ danh mục hoặc gõ tên chuẩn chưa có trong danh mục, nhập số lượng từng tháng, ngày mong muốn giao, mục đích.</li>
    <li>Bấm <b>Trình ký</b>, xem lại quy trình ký (hệ thống tự xác định người ký, không cần chọn), nhập lại mật khẩu. Bước có
        nhiều người ký được thì hộp thoại chỉ ghi số người, rê chuột vào để xem tên; chỉ cần 1 người trong số đó ký.</li>
</ol>
<p class="mb-0">Ký 2 bước: <b>Quản Lý Bộ Phận</b> của phòng (ai có vai trò này đều ký được), rồi <b>Ban Giám Đốc</b> có phạm vi bao gồm phòng (một người ký là đủ). Từ chối ở bước nào
    cũng quay về Bị từ chối, sửa rồi trình ký lại từ đầu.</p>
