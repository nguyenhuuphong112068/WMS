<p>Mọi <b>mã xuất nhập</b> (Hoá chất <span class="ug-key">C-…</span>, Vật tư <span class="ug-key">M-…</span>, VPP
    <span class="ug-key">P-…</span>) và <b>mã ống chuẩn</b> (ví dụ <span class="ug-key">QC1VKN26010005</span>, <span class="ug-key">…005.1</span>)
    hiện trên bất kỳ trang nào đều <b>bấm được</b>: chữ mã có gạch chân chấm, rê chuột vào thì đổi màu. Bấm vào mã mở
    <b>Phiếu theo dõi sử dụng</b> của đúng lô đó ở tab mới, theo mẫu phiếu giấy của công ty, in được ngay.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/general/phieu-theo-doi.png', 'caption' => 'Phiếu theo dõi sử dụng của một ống chuẩn'])

<h3>Nội dung phiếu</h3>
<ul>
    <li><b>Đầu phiếu</b>: logo, tiêu đề tiếng Việt / tiếng Anh theo loại hàng
        (@foreach (config('lot_report') as $ugLotForm){{ $loop->first ? '' : ', ' }}<i>{{ $ugLotForm['title'] }}</i>@endforeach),
        kèm <b>Số SOP tham khảo</b> và <b>Số biểu mẫu</b> ở góc phải nếu loại hàng đó đã có số.</li>
    <li><b>Thông tin lô</b>: tên, mã, số lô, nhà sản xuất, hạn dùng... cùng <b>Tổng lượng nhập</b>, <b>Tổng lượng xuất</b> và <b>Tồn</b> tính
        giống màn Tồn Kho. Ô không có dữ liệu ghi <i>NA</i>.</li>
    <li><b>Bảng theo dõi</b> (STT, Ngày, Hoạt động, Số lượng, Mục đích sử dụng, Người thực hiện, Ghi chú): dòng đầu là phiếu
        <b>Nhập</b>, các dòng sau theo thứ tự thời gian là <i>Cân đối</i>, <i>Xuất</i> (sử dụng / cấp phát), <i>Huỷ</i>, <i>Chuyển PB</i>, <i>Trả về kho</i>.</li>
    <li>Cuối phiếu ghi <b>người in</b> và <b>ngày in</b>.</li>
</ul>

<h3>Thao tác</h3>
<ol class="ug-steps">
    <li>Bấm vào mã ở bảng nhập, tồn kho, sổ sử dụng, chi tiết phiếu... Mã nằm trong nút, ô nhập hoặc ô chọn thì không biến thành liên kết
        (để không đè lên thao tác sẵn có của nút đó).</li>
    <li>Ở trang phiếu, bấm <b><i class="fas fa-print"></i> In phiếu</b> để in (khổ A4 ngang) hoặc <b><i class="fas fa-times"></i> Đóng</b>
        để đóng tab.</li>
</ol>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Mọi tài khoản đã đăng nhập đều mở được phiếu. Phiếu chỉ tìm trong dữ liệu của nhà máy đang dùng: mã không có thì trang báo
        <i>"Không tìm thấy mã"</i>.</div>
</div>
