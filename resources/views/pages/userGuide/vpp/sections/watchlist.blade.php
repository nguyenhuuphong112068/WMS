@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p>Gộp các <a href="#de-nghi-vpp">đề nghị cấp phát VPP</a> mà các phòng gửi HC-Kho VPP theo từng VPP, so với tồn kho để ra
    <b>số cần mua</b>, rồi lập phiếu mua hàng chỉ bằng vài cú tick. Tab chỉ có khi đang chọn <b>phòng Hành Chính</b> (bộ phận
    mua hàng VPP); quyền xem tab là <i>Tab Tổng Hợp Đề Nghị</i>. Số trên tab là số VPP cần mua trong khoảng ngày đang lọc.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/can-du-tru.png', 'caption' => 'Màn hình Mua Hàng › VPP › tab Tổng hợp đề nghị'])

<h3>Lọc theo ngày duyệt</h3>
<ul>
    <li>Chọn <b>Từ ngày - Đến ngày</b> theo <b>ngày duyệt</b> của phiếu đề nghị (ngày ký duyệt cuối cùng; phiếu không qua ký thì
        lấy ngày gửi). Nút nhanh: <i>Kỳ trước</i>, <i>Kỳ này</i>, <i>Kỳ sau</i>, <i>Tháng này</i>.</li>
    <li>Mỗi kỳ tính <b>từ ngày 20 tháng trước đến ngày 19 tháng này</b>, khớp với kỳ gửi đề nghị ngày 20 - 25. Mặc định là kỳ
        hiện tại: từ ngày 20 trở đi là kỳ của tháng sau.</li>
    <li>Tính các đề nghị đang chờ cấp, cấp một phần và đã hoàn thành; phiếu chưa ký xong và mục bị từ chối không tính.</li>
</ul>

<h3>Các cột</h3>
<ul>
    <li><b>Tổng Đề Nghị</b>, <b>Đã Cấp</b>, <b>Còn Phải Cấp</b> của mọi phòng.</li>
    <li><b>Tồn Khả Dụng</b>: tồn các lô còn hạn của HC-Kho VPP, trừ phần đang giữ.</li>
    <li><b>Cần Mua = Còn Phải Cấp + Tồn Tối Thiểu - Tồn Khả Dụng</b> (không âm); Tồn Tối Thiểu là ngưỡng khai ở
        <a href="#vat-tu-cua-phong">VPP Của Phòng</a> của kho. Kho đủ hàng thì hiện dấu
        <i class="fas fa-check text-success"></i>.</li>
    <li><b>Chi Tiết Phòng Ban</b>: mỗi phòng một chip ghi số đề nghị; rê chuột lên chip để xem mã phiếu và số còn phải cấp.</li>
    <li>VPP đang nằm trong một <b>phiếu mua hàng chưa xong</b> có nhãn mã phiếu cạnh tên (bấm để mở) và ổ khoá
        <i class="fas fa-lock text-muted"></i> ở ô chọn: không lập trùng được.</li>
</ul>

<h3>Lập phiếu mua hàng từ tổng hợp</h3>
<ol class="ug-steps">
    <li>Tick các VPP cần mua (ô ở tiêu đề chọn mọi VPP còn cần mua).</li>
    <li>Bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-cart-plus mr-1"></i> Lập phiếu mua hàng (2)</span>; số
        trong ngoặc là số VPP đã chọn.</li>
    <li>Ở hộp thoại <b>Lập Phiếu Mua Hàng Từ Tổng Hợp Đề Nghị</b>, chọn một trong hai:
        <ul>
            <li><b>Lập phiếu mới</b>: chọn <b>Kỳ Mua Hàng</b>, ghi chú (để trống thì hệ thống ghi khoảng ngày duyệt và số VPP).</li>
            <li><b>Thêm vào phiếu nháp có sẵn</b>: chọn ở ô <b>Phiếu Nháp</b> một phiếu Nháp / Bị từ chối của phòng còn sửa được.
                Phiếu kho đã kiểm tra thì phải gửi kho kiểm tra lại.</li>
        </ul></li>
    <li>Kiểm tra cột <b>SL Mua</b> của từng dòng (điền sẵn bằng Cần Mua; Cần Mua bằng 0 thì để trống để tự nhập), bỏ dòng thừa bằng
        nút <i class="fas fa-times text-danger"></i>, rồi bấm <b>Lập phiếu</b> / <b>Thêm vào phiếu</b>.</li>
    <li>Hệ thống mở trang chi tiết phiếu. Cột Mục đích của mỗi dòng ghi sẵn căn cứ (còn phải cấp từng phòng, tồn khả dụng, tồn tối
        thiểu). Tiếp tục <a href="#du-tru">Gửi kho kiểm tra</a>.</li>
</ol>

<div class="ug-callout">
    <i class="fas fa-file-excel"></i>
    <div><span class="btn btn-sm btn-outline-success ug-ui"><i class="fas fa-file-excel mr-1"></i> Xuất Excel</span> xuất bảng
        tổng hợp của khoảng ngày đang lọc: mỗi phòng một cột số lượng, rồi Tổng Đề Nghị, Cần Mua, Phiếu Mua Hàng Đang Mở.</div>
</div>
