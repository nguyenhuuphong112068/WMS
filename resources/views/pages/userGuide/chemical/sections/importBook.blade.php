<p>Toàn bộ các lô đã nhập của phòng (kể cả lô nhận chuyển từ phòng khác), kèm tình trạng kiểm tra:
    <span class="badge badge-warning">Chờ kiểm tra</span> <span class="badge badge-success">Kiểm tra Đạt</span>
    <span class="badge badge-danger">Không đạt</span>.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/chemical/so-nhap.png', 'caption' => 'Màn hình Nhập › Hoá Chất › tab Sổ nhập hoá chất'])

@include('pages.userGuide.shared.importKind', ['ugTransfer' => '#lien-phong-ban'])

<p>Cạnh tên hoá chất có thẻ <span class="md-tag">NSX: X</span> là <b>Code NSX</b> chọn lúc nhập. Phiếu nhập trước khi có ô này
    không có thẻ; khi <b>Điều chỉnh</b> phiếu đó phải chọn Code NSX mới lưu được.</p>

<h3>Các nút trên dòng</h3>
<ul>
    <li><span class="btn btn-sm btn-warning ug-ui"><i class="fas fa-edit"></i></span> <b>Điều chỉnh</b>: sửa thông tin phiếu (kể cả
        <b>Code NSX</b>, chọn như lúc nhập); lô chưa kiểm tra vẫn chỉ đặt được trong khu Biệt Trữ. Số nhỏ ở góc nút là số lần đã điều chỉnh, bấm vào để mở bảng <b>Lịch Sử Điều Chỉnh</b>: mỗi lần thay đổi là một dòng gồm người - thời điểm thay đổi, cột <b>Lý Do Điều Chỉnh</b> và các cột giống bảng danh sách; ô đã đổi so với lần trước được tô vàng, cột chữ nhạt là giá trị hiện tại của mục không lưu trong lịch sử.</li>
    <li><span class="btn btn-sm btn-outline-secondary ug-ui"><i class="fas fa-tag"></i></span> <b>In nhãn</b>: nhãn 60 × 40 mm cho máy
        in Zebra, có mã QR, các cảnh báo an toàn và số biểu mẫu. Mỗi lần in được ghi vào Audit Trail.</li>
    <li><span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-tags"></i></span> <b>In nhãn phụ</b> (ngay dưới nút In nhãn, cùng quyền):
        nhãn 60 × 40 mm gọn, chỉ có <b>tên hoá chất</b> ở trên, <b>mã QR</b> góc dưới trái, <b>mã xuất nhập</b> và <b>định khu</b> góc dưới
        phải. Mã QR giống nhãn lô nên quét nhãn nào cũng ra đúng lô. Audit Trail ghi <i>In nhãn phụ hoá chất</i>.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/chemical/so-nhap-nhan-phu.png', 'caption' => 'Nhãn phụ hoá chất', 'width' => 420])</li>
    <li><i class="fas fa-paperclip"></i> <b>File đính kèm</b>: xem, thêm, hoặc đổi trạng thái hiệu lực của file hồ sơ.</li>
</ul>
@include('pages.userGuide.shared.labelFlag')

<h3 id="in-nhan-gop">In nhãn nhiều mã một lần</h3>
@include('pages.userGuide.shared.labelBatch', ['ugBatchButtons' => '<span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-tag mr-1"></i> In nhãn lô</span> hoặc <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-tags mr-1"></i> In nhãn phụ</span>', 'ugBatchSwitch' => true])
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/chemical/so-nhap-in-nhan-gop.png', 'caption' => 'Trang in nhãn gộp 3 mã xuất nhập: đổi Nhãn lô / Nhãn phụ, Đặt tất cả, số nhãn riêng từng mã'])

<h3 id="in-nhan">Trang in nhãn: chọn máy in</h3>
@include('pages.userGuide.shared.labelPrint')
