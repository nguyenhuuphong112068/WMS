@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p>Sau khi phiếu mua hàng được phê duyệt, <b>phòng Hành Chính</b> tiếp nhận và mua về; <b>HC-Kho VPP</b> nhận hàng, nhập kho
    rồi xác nhận <b>Hoàn thành</b> từng VPP. Mọi việc làm ngay trên trang chi tiết phiếu. Khác các loại hàng còn lại, mua hàng VPP
    <b>không có</b> tab Theo dõi mua hàng, ngày mong muốn giao, ngày hẹn đáp ứng và Trao đổi.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/theo-doi-du-tru.png', 'caption' => 'Màn hình Mua Hàng › VPP › tab Đơn mua hàng đã được phê duyệt'])

<h3>Tab "Đơn mua hàng đã được phê duyệt": dành cho phòng Hành Chính</h3>
<p>Chỉ hiện với người đang chọn phòng Hành Chính và có quyền <b>Tiếp Nhận Xử Lý Mua Hàng VPP</b>.</p>
<ol class="ug-steps">
    <li>Phiếu vừa duyệt ở trạng thái <b>Chờ tiếp nhận</b>. Hành Chính bấm <b>Tiếp nhận</b> ngay trên trang chi tiết phiếu (hoặc ở
        Trang chủ); hệ thống ghi người và ngày tiếp nhận.</li>
    <li>Hàng về: HC-Kho VPP lập <a href="#nhap-vat-tu">phiếu nhập</a>, <a href="#cho-kiem-tra">kiểm tra Đạt</a> để VPP vào tồn.
        Phiếu nhập không tự liên kết với phiếu mua hàng.</li>
    <li>HC-Kho VPP mở chi tiết phiếu (tab Danh sách phiếu của kho hiện cả phiếu của Hành Chính), bấm
        <span class="btn btn-sm btn-success ug-ui"><i class="fas fa-check"></i> Hoàn thành</span> trên từng VPP đã nhận
        (quyền <i>Xác Nhận Hoàn Thành Mua Hàng VPP</i>). Hệ thống ghi ngày giao và người xác nhận; bấm nhầm thì
        <span class="btn btn-sm btn-outline-secondary ug-ui"><i class="fas fa-undo"></i> Hoàn tác</span>. Phòng Hành Chính
        không bấm Hoàn thành.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/theo-doi-du-tru-chi-tiet.png', 'caption' => 'Chi tiết phiếu mua hàng VPP đã duyệt: Hoàn thành / Huỷ trên từng mặt hàng'])</li>
    <li>Trạng thái tiếp nhận:
        @foreach (config('estimate.reception_statuses') as $label)
            <span class="ug-chip">{{ $label }}</span>
        @endforeach
    </li>
</ol>

<h4>Xuất Excel đơn mua hàng đã duyệt</h4>
<ol class="ug-steps">
    <li>Xuất <b>một phiếu</b>: bấm nút <span class="ug-key"><i class="fas fa-file-excel"></i></span> ở cột Thao Tác của dòng phiếu.</li>
    <li>Xuất <b>nhiều phiếu vào cùng một file</b>: tick ô chọn đầu mỗi dòng (ô ở tiêu đề chọn tất cả đơn đang lọc theo Bộ phận / Tình trạng),
        rồi bấm <span class="ug-key"><i class="fas fa-file-excel"></i> Xuất Excel</span>; số trên nút là số đơn đã chọn.</li>
    <li>Sheet <b>Chi tiết</b>: mỗi dòng là một VPP x một tháng cần, gồm bộ phận, mã phiếu, kỳ mua hàng, mã và tên VPP, NSX, thông tin
        kỹ thuật, mục đích, tháng cần, số lượng, ĐVT và tình trạng giao. Mặt hàng đã huỷ không xuất.</li>
    <li>Khi xuất nhiều phiếu: các dòng xếp theo Mã VPP, cột <b>Tổng SL Theo Mã</b> cộng số lượng các dòng cùng mã hàng và cùng ĐVT;
        thêm sheet <b>Tổng hợp theo mã</b> (tổng số lượng, số phiếu, bộ phận, mã phiếu). Mặt hàng ngoài danh mục gộp theo tên.</li>
</ol>

<h3>Huỷ một mặt hàng đã duyệt</h3>
<p>Khác mua hàng Vật Tư / Hoá Chất / Chất Chuẩn (cần cả hai bên đồng ý), mua hàng VPP chỉ cần <b>một lần xác nhận</b> của
    phòng Hành Chính: ở trang chi tiết phiếu bấm <span class="btn btn-sm btn-danger ug-ui"><i class="fas fa-times"></i> Huỷ</span> trên mặt hàng, xác nhận
    <i>"Huỷ mặt hàng này?"</i> là mặt hàng bị huỷ ngay, <b>không hoàn tác được</b>.</p>
