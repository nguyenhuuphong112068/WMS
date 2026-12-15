@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p><b>Chỉ phòng giữ kho VPP</b> (phòng <b>HC-Kho VPP</b>, có cờ <i>Giữ kho VPP</i> ở Dữ Liệu Gốc › Phòng Ban) lập
    <b>phiếu mua hàng</b> để mua VPP cho một hoặc nhiều tháng. Các phòng khác, kể cả phòng Hành Chính, không lập phiếu mua VPP
    mà lấy VPP từ kho qua <a href="#de-nghi-vpp">Đề nghị VPP đến HC</a>; bảng <b>Tổng hợp đề nghị</b> ở đó cho biết tháng
    tới cần mua bao nhiêu. Phiếu phải được ký đủ 2 bước rồi kho VPP tự tiếp nhận.</p>
<div class="ug-callout">
    <i class="fas fa-lock"></i>
    <div>Đang chọn phòng không giữ kho VPP thì nút <b>Lập phiếu mua hàng</b> bị khoá, bên cạnh ghi <i>"Chỉ phòng giữ kho
        VPP lập mua hàng VPP"</i>, và không có tab <a href="#can-du-tru">Danh sách VPP cần mua hàng</a>.</div>
</div>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/du-tru.png', 'caption' => 'Màn hình Mua Hàng › VPP › tab Danh sách phiếu'])

<h3>Lập phiếu</h3>
<ol class="ug-steps">
    <li>Ở tab <b>Danh sách phiếu</b>, bấm tạo phiếu. Chọn <b>Tháng Mua Hàng</b>, <b>Năm</b> và ghi chú. Mã phiếu tự sinh dạng
        <span class="ug-key">[Bộ phận]yymmdd.xx</span>.</li>
    <li>Mở chi tiết phiếu, thêm VPP: chọn từ danh mục của phòng (hiện sẵn đơn vị, tồn hiện tại, tồn tối thiểu / tối đa) hoặc gõ tên
        VPP <b>chưa có trong danh mục</b>. VPP không có Quy Cách / P/N và không có thời gian đặt hàng
        nên không có cảnh báo "Không kịp đặt hàng".</li>
    <li>Chọn <b>Đơn vị</b> và nhập <b>Số Lượng Mua Hàng</b>. Hộp thoại mặc định <b>1 cột tháng</b> (tháng của phiếu); bấm
        <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-calendar-plus mr-1"></i> Thêm tháng</span> nếu mua
        cho nhiều tháng, nút <i class="fas fa-times text-danger"></i> trên cột để bỏ tháng. Hộp thoại VPP không có Thông tin kỹ
        thuật, Mục đích sử dụng, File đính kèm và ngày mong muốn giao.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/du-tru-them-vpp.png', 'caption' => 'Hộp thoại Thêm VPP Mua Hàng: chọn từ danh mục phòng, mặc định 1 cột tháng'])</li>
    <li>Bấm <b>Trình ký</b>, chọn đích danh người <b>Ban Giám Đốc</b> ký bước 2, nhập lại mật khẩu.</li>
</ol>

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
                <td style="font-weight: 400"><b>Quản Lý Bộ Phận</b> của phòng kho VPP. Không chỉ định đích danh: bất kỳ ai có vai trò này trong phòng đều ký được.</td>
            </tr>
            <tr>
                <td>Bước 2</td>
                <td style="font-weight: 400"><b>Ban Giám Đốc</b>, người được chọn lúc trình ký.</td>
            </tr>
        </tbody>
    </table>
</div>
<p>Ký và từ chối đều nhập lại mật khẩu. Ký xong bước 2 thì phiếu <b>Đã phê duyệt</b> và chờ kho VPP
    <a href="#theo-doi-du-tru">tiếp nhận</a>. Trạng thái phiếu:
    @foreach (config('estimate.app_statuses') as $label)
        <span class="ug-chip">{{ $label }}</span>
    @endforeach
</p>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Phiếu chưa có VPP hoặc đang bị khoá thì không trình ký được. Bị từ chối ở bước nào cũng quay về <b>Bị từ chối</b>,
        sửa lại rồi trình ký lại từ đầu.</div>
</div>
