@include('pages.userGuide.shared.flowMapLink', ['lane' => 'du-tru', 'no' => 1, 'label' => 'Mua hàng'])

<p>Tab <b>Nhập VPP</b> (trước đây là "Chờ kiểm tra", nay đứng trước tab Sổ nhập VPP) liệt kê các lô vừa nhập, đang nằm trong khu Biệt Trữ chờ kiểm tra; dưới mỗi mã xuất nhập có <b>mã VPP</b>. Nút <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus mr-1"></i> Nhập VPP</span> để <a href="#nhap-vat-tu">tạo phiếu nhập</a> nằm ở tab này. Kiểm tra xong, lô mới được vào tồn và được đề
    nghị, cấp phát.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/cho-kiem-tra.png', 'caption' => 'Màn hình Nhập › VPP › tab Nhập VPP'])

<h3>Xác nhận kiểm tra</h3>
<ol class="ug-steps">
    <li>Bấm <span class="btn btn-sm btn-success ug-ui"><i class="fas fa-clipboard-check mr-1"></i> Kiểm tra</span> trên dòng. Cửa sổ hiện mã xuất nhập, VPP, số lượng, ngày nhập và vị trí biệt trữ.</li>
    <li>Chọn <b>Kết quả kiểm tra</b>: <b>Đạt</b> hoặc <b>Không đạt</b>.</li>
    <li><b>Đạt</b>: bắt buộc chọn <b>Định khu vị trí lưu trữ thật</b>; dòng đầu điền sẵn định khu đầu tiên khai ở
        <a href="#vat-tu-cua-phong">VPP Của Phòng</a>. Có thể bổ sung số lô, số hoá đơn, ngày ký hoá đơn, hạn sử dụng, mục đích sử dụng.</li>
    <li>Lô cất ở <b>nhiều vị trí</b>: bấm <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-plus mr-1"></i> Thêm vị trí</span>
        (điền sẵn định khu tiếp theo chưa dùng), chọn <b>Vị trí</b> và nhập <b>Số lượng</b> cất ở đó. Mỗi vị trí thêm thành một
        <b>mã xuất nhập mới</b> (tách lô); <b>mã gốc</b> tự giữ phần còn lại, ô số lượng của nó không sửa. Dòng dưới khối ghi
        <i>"Mã gốc giữ ... · tách thêm N mã mới"</i>; tổng tách hết số lượng lô thì báo đỏ vì mã gốc phải còn giữ hàng. Tối đa
        {{ \App\Http\Controllers\Pages\Import\VppImportController::SPLIT_MAX }} vị trí. Nút
        <span class="btn btn-sm btn-outline-danger ug-ui"><i class="fas fa-times"></i></span> bỏ một vị trí.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/cho-kiem-tra-form.png', 'caption' => 'Hộp thoại Xác nhận kiểm tra lô VPP: tách lô 100 cây thành mã gốc 60 + một mã mới 40'])</li>
    <li><b>Không đạt</b>: bắt buộc ghi <b>Kết luận kiểm tra</b> (lý do).</li>
    <li>Bấm xác nhận. Dòng được cập nhật ngay trên sổ nhập mà không cần tải lại trang; mã mới tách ra được chèn vào
        <a href="#nhap-vat-tu">Sổ nhập VPP</a> (lịch sử ghi <i>"Tách từ mã xuất nhập ..."</i>) để in nhãn cho từng mã.</li>
</ol>

<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 160px">Kết quả</th>
                <th>Điều gì xảy ra</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><span class="badge badge-success">Kiểm tra Đạt</span></td>
                <td style="font-weight: 400">Lô được nhập kho, <b>cộng vào tồn</b>, chuyển về vị trí thật và sẵn sàng để đề nghị, cấp phát.</td>
            </tr>
            <tr>
                <td><span class="badge badge-danger">Không đạt</span></td>
                <td style="font-weight: 400"><b>Trả hàng</b>: lô không bao giờ vào tồn, mọi thông tin của lô giữ nguyên để tra cứu.</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="ug-callout is-danger">
    <i class="fas fa-exclamation-circle"></i>
    <div>Kết quả kiểm tra là <b>quyết định cuối</b>: lô đã Đạt hoặc Không đạt thì không kiểm tra lại được. Lô đang bị khoá
        phải mở khoá trước khi kiểm tra. VPP nhận từ phòng khác (liên phòng ban) không đi qua tab này mà kiểm tra ngay ở
        bước <a href="#lien-phong-ban">Nhận hàng</a>.</div>
</div>
