@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p>Ghi nhận từng lô VPP nhập vào kho của phòng đang chọn. Mỗi lô có một <b>mã xuất nhập</b> riêng. Lô mới nhập
    luôn ở trạng thái <span class="badge badge-warning">Chờ kiểm tra</span> và <b>chưa cộng vào tồn</b> cho tới khi
    <a href="#cho-kiem-tra">kiểm tra Đạt</a>.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/nhap-vat-tu.png', 'caption' => 'Màn hình Nhập › VPP › tab Sổ nhập VPP'])

<h3>Tạo phiếu nhập</h3>
<ol class="ug-steps">
    <li>Ở tab <b>Nhập VPP</b>, bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus mr-1"></i> Nhập VPP</span>. Chỉ
        <b>phòng giữ kho VPP</b> (cờ <i>Giữ kho VPP</i> ở Dữ Liệu Gốc › Phòng Ban) tạo được phiếu nhập; ở phòng khác nút bị khoá,
        bên cạnh ghi <i>"Chỉ phòng giữ kho VPP được nhập VPP"</i>. Phòng khác nhận VPP qua đề nghị cấp phát (lô nhận chuyển vẫn
        hiện, kiểm tra và sửa ở đây như thường).</li>
    <li>Bấm vào ô <b>VPP</b> để mở danh sách VPP <b>phòng đang dùng</b>. Có thể lọc theo nhóm mua hàng /
        phân loại của phòng, tình trạng tồn. Mọi mã ở <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a> đều có sẵn ở
        phòng; mã không thấy là mã chưa khai hoặc đã khoá.</li>
    <li>Nhập <b>Số lượng / lô</b> theo đơn vị của danh mục công ty. Nhập nhiều lô cùng thông tin thì tăng <b>Số lần nhập</b> (tối đa 50),
        mỗi lô một mã.</li>
    <li>Điền thông tin chứng từ nếu có, chọn <b>Định Khu Tạm</b> trong khu Biệt Trữ, đính kèm hồ sơ rồi bấm <b>Lưu</b>.</li>
</ol>

@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/nhap-vat-tu-form.png', 'caption' => 'Hộp thoại thêm mới - Nhập VPP & Sổ Nhập'])

@include('pages.userGuide.shared.fields', ['fields' => [
    ['VPP', true, 'Chỉ VPP đang dùng (chưa khoá) ở danh mục công ty.'],
    ['Số lượng / lô', true, 'Lớn hơn 0.'],
    ['Số lần nhập', false, '1 - 50. Tạo nhiều lô giống hệt nhau trong một lần lưu.'],
    ['Hạn sử dụng', false, 'Để trống nếu VPP không có hạn. Lô hết hạn sẽ không sử dụng / cấp phát được.'],
    ['Số lô, Số hoá đơn, Ngày ký hoá đơn', false, 'Thông tin chứng từ; có thể bổ sung lúc kiểm tra.'],
    ['Định Khu Tạm (Biệt Trữ / Chờ Kiểm Tra)', false, 'Chỉ chọn được vị trí có phân loại <b>Biệt Trữ</b>. Vị trí thật chọn ở bước kiểm tra.'],
    ['Tài liệu đính kèm', false, 'Hoá đơn, phiếu giao hàng, CoA... tối đa 10MB mỗi file.'],
    ['Mục đích sử dụng', false, 'Tối đa 500 ký tự. Bấm nút <i class="fas fa-crosshairs"></i> cạnh ô để mở danh sách <b>Đối Tượng</b>, chọn 1 hoặc nhiều đối tượng rồi bấm <b>Điền vào mục đích</b>: hệ thống điền Tên (Mã) của các đối tượng vào ô. Mặc định chỉ hiện đối tượng đã gắn với VPP này (danh sách đề nghị theo chu kỳ, đề nghị cấp phát của phòng); đổi sang <b>Tất cả đối tượng</b> để tìm thêm.'],
    ['Ghi chú', false, 'Tối đa 500 ký tự.'],
]])

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div><b>Ngày nhập</b> là ngày bấm Lưu, hệ thống tự ghi và không sửa được. Mã xuất nhập có dạng
        <span class="ug-key">P-07-7KPMR9J4WD</span> (P + mã phòng + chuỗi ngẫu nhiên).</div>
</div>

<h3>Các nút trên sổ nhập</h3>
<ul>
    <li><span class="btn btn-sm btn-warning ug-ui"><i class="fas fa-edit"></i></span> <b>Điều chỉnh</b>: sửa thông tin phiếu.
        Không đổi gì thì hệ thống không ghi nhận. Lô chưa kiểm tra vẫn chỉ được đặt trong khu Biệt Trữ. Ngày nhập không sửa
        được. Số nhỏ ở góc nút là số lần đã điều chỉnh, bấm vào để mở bảng <b>Lịch Sử Điều Chỉnh</b>: mỗi lần thay đổi là một dòng gồm người - thời điểm thay đổi, cột <b>Lý Do Điều Chỉnh</b> và các cột giống bảng danh sách; ô đã đổi so với lần trước được tô vàng, cột chữ nhạt là giá trị hiện tại của mục không lưu trong lịch sử.</li>
    <li><span class="btn btn-sm btn-outline-secondary ug-ui"><i class="fas fa-qrcode"></i></span> <b>In nhãn</b>: in nhãn dán lô
        có mã QR (tên VPP, vị trí, người nhập, ngày nhập, hạn dùng, mục đích sử dụng), chọn số nhãn cần in (tối đa 100), xem
        <a href="#in-nhan">Trang in nhãn</a>. Mỗi lần in được ghi vào Audit Trail. VPP in từng mã một, không in gộp nhiều mã.</li>
</ul>
@include('pages.userGuide.shared.labelFlag')
@include('pages.userGuide.shared.importKind', ['ugTransfer' => '#lien-phong-ban'])

<p>Cột <b>Tình Trạng</b>: <span class="badge badge-warning">Chờ kiểm tra</span>
    <span class="badge badge-success">Kiểm tra Đạt</span> <span class="badge badge-danger">Không đạt</span>.
    Biểu tượng cảnh báo bên cạnh VPP nghĩa là tồn đang dưới ngưỡng tối thiểu.</p>

<h3 id="in-nhan">Trang in nhãn: chọn máy in</h3>
@include('pages.userGuide.shared.labelPrint')
