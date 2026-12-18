@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p><b>Phòng Hành Chính</b> (bộ phận mua hàng VPP) lập <b>phiếu mua hàng</b> VPP, thường lập thẳng từ tab
    <a href="#can-du-tru">Tổng hợp đề nghị</a>. Trước khi trình ký, phiếu được gửi <b>HC-Kho VPP</b> kiểm tra tồn kho và sửa
    số lượng cần mua. Các phòng khác, kể cả HC-Kho VPP, không lập phiếu mua VPP mà lấy VPP từ kho qua
    <a href="#de-nghi-vpp">Đề nghị VPP đến HC</a>.</p>
<div class="ug-callout">
    <i class="fas fa-lock"></i>
    <div>Đang chọn phòng khác phòng Hành Chính thì nút <b>Lập phiếu mua hàng</b> bị khoá, bên cạnh ghi <i>"Chỉ phòng Hành Chính
        lập phiếu mua hàng VPP"</i> (ở HC-Kho VPP: <i>"Phòng Hành Chính lập phiếu mua hàng VPP; kho kiểm tra tồn và xác nhận
        hoàn thành"</i>), và không có tab <a href="#can-du-tru">Tổng hợp đề nghị</a>.</div>
</div>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/du-tru.png', 'caption' => 'Màn hình Mua Hàng › VPP › tab Danh sách phiếu'])

<h3>Các bước</h3>
<ol class="ug-steps">
    <li><b>Hành Chính lập phiếu</b> bằng một trong hai cách:
        <ul>
            <li>Từ tab <a href="#can-du-tru">Tổng hợp đề nghị</a>: tick các VPP cần mua rồi bấm
                <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-cart-plus mr-1"></i> Lập phiếu mua hàng</span>.
                Số lượng điền sẵn bằng cột <b>Cần Mua</b>.</li>
            <li>Lập tay: ở tab <b>Danh sách phiếu</b> bấm
                <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-plus mr-1"></i> Lập phiếu mua hàng</span>, chọn
                <b>Tháng Mua Hàng</b>, <b>Năm</b> và ghi chú. Mã phiếu tự sinh dạng <span class="ug-key">[Bộ phận]yymmdd.xx</span>.</li>
        </ul></li>
    <li>Mở chi tiết phiếu. Bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus mr-1"></i> Thêm VPP</span> để
        thêm: <b>Chọn từ danh mục phòng</b> (hiện sẵn đơn vị, tồn hiện tại, tồn tối thiểu / tối đa) hoặc <b>Thêm dòng ngoài danh
        mục</b> cho VPP chưa có mã. Hộp thoại mặc định <b>1 cột tháng</b> (tháng của phiếu). VPP không có Quy Cách / P/N, thời gian
        đặt hàng, Thông tin kỹ thuật, File đính kèm và ngày mong muốn giao.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/du-tru-them-vpp.png', 'caption' => 'Hộp thoại Thêm VPP Mua Hàng: chọn từ danh mục phòng, mặc định 1 cột tháng'])</li>
    <li>Sửa số lượng <b>ngay trên dòng</b>: gõ vào ô ở cột <b>Số Lượng</b>, rời ô hoặc bấm <span class="ug-key">Enter</span> là
        lưu (không có nút Sửa). Cột <b>Tồn Kho</b> là tồn khả dụng của HC-Kho VPP (lô còn hạn, trừ phần đang giữ) để đối chiếu.</li>
    <li>Bấm <span class="btn btn-sm btn-success ug-ui"><i class="fas fa-warehouse mr-1"></i> Gửi kho kiểm tra</span>. Phiếu
        chuyển sang <span class="ug-chip is-warn">{{ \App\Http\Controllers\Pages\Estimate\VppEstimateController::STORE_CHECK_LABELS['pending'] }}</span>;
        trong lúc chờ kho, Hành Chính <b>không sửa được</b> phiếu.</li>
    <li><b>HC-Kho VPP kiểm tra</b> (quyền <i>Kiểm Tra Tồn Phiếu Mua Hàng VPP</i>): mở phiếu (tab Danh sách phiếu có số phiếu chờ
        kho, hoặc thẻ <i>Mua hàng VPP chờ kho kiểm tra</i> ở Trang chủ), bấm
        <span class="btn btn-sm btn-warning ug-ui"><i class="fas fa-edit mr-1"></i>Sửa SL</span> trên dòng để sửa số lượng
        theo tồn kho (số Hành Chính đề xuất được giữ lại, hiện <s>gạch ngang</s> cạnh số mới), rồi bấm
        <span class="btn btn-sm btn-success ug-ui"><i class="fas fa-clipboard-check mr-1"></i> Đã kiểm tra</span> và nhập lại
        mật khẩu. Phiếu chuyển sang
        <span class="ug-chip">{{ \App\Http\Controllers\Pages\Estimate\VppEstimateController::STORE_CHECK_LABELS['checked'] }}</span>.</li>
    <li><b>Hành Chính trình ký</b>: bấm <span class="btn btn-sm btn-success ug-ui"><i class="fas fa-paper-plane mr-1"></i> Trình ký</span>
        trên trang chi tiết phiếu, nhập lại mật khẩu. Người ký từng bước do hệ thống tự xác định theo vai trò và phạm vi phòng ban; bước có
        nhiều người ký được thì hộp thoại chỉ ghi số người (rê chuột để xem tên), chỉ cần 1 người ký.</li>
</ol>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Phiếu <b>chưa được kho kiểm tra</b> thì không trình ký được (<i>"... chưa được HC-Kho VPP kiểm tra tồn kho. Bấm "Gửi kho
        kiểm tra", kho xác nhận xong mới trình ký được!"</i>). Kho đã kiểm tra mà Hành Chính <b>thêm / sửa VPP</b> thì phiếu
        phải <b>gửi kho kiểm tra lại</b>.</div>
</div>

<h3>Quy trình ký 2 bước</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 120px">Bước</th>
                <th>Ai ký</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Bước 1</td>
                <td style="font-weight: 400"><b>Quản Lý Bộ Phận</b> của phòng Hành Chính. Bất kỳ ai có vai trò này trong phòng đều ký được.</td>
            </tr>
            <tr>
                <td>Bước 2</td>
                <td style="font-weight: 400"><b>Ban Giám Đốc</b> có phạm vi phụ trách phòng Hành Chính.</td>
            </tr>
        </tbody>
    </table>
</div>
<p>Người ký bấm <b>Đồng ý</b> / <b>Từ chối</b> trên trang chi tiết phiếu; cả hai đều nhập lại mật khẩu. Ký xong bước 2 thì phiếu
    <b>Đã phê duyệt</b> và chờ Hành Chính <a href="#theo-doi-du-tru">tiếp nhận</a>. Trạng thái phiếu:
    @foreach (config('estimate.app_statuses') as $label)
        <span class="ug-chip">{{ $label }}</span>
    @endforeach
</p>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Phiếu chưa có VPP hoặc đang bị khoá thì không gửi kho / trình ký được. Bị từ chối ở bước nào cũng quay về <b>Bị từ chối</b>,
        sửa lại rồi trình ký lại từ đầu.</div>
</div>
