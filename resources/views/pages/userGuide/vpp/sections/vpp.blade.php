@include('pages.userGuide.shared.flowMapLink', ['lane' => 'vpp', 'no' => 2, 'label' => 'Đề nghị VPP đến HC'])

<p>Xin <b>văn phòng phẩm</b> từ <b>kho VPP</b> (phòng <b>HC-Kho VPP</b>, phòng có cờ <i>Giữ kho VPP</i> ở Dữ Liệu Gốc ›
    Phòng Ban). Mọi phòng cần VPP để dùng đều xin ở đây, <b>kể cả phòng Hành Chính</b>: kho VPP chỉ nhập và cấp phát, không
    ghi sử dụng trực tiếp. Thực chất đây là một <a href="#lien-phong-ban">đề nghị liên phòng ban</a> gửi tới kho VPP, nên
    các bước ký, cấp phát và nhận hàng giống hệt (ký 2 bước: Quản Lý Bộ Phận phòng đề nghị → Quản Lý Bộ Phận kho VPP).</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/de-nghi-vpp.png', 'caption' => 'Màn hình Đề Nghị - Sử Dụng › VPP › tab Đề nghị liên phòng ban - VPP đến HC'])

<h3>Hai tab con</h3>
<ul>
    <li><b>Đề nghị cấp phát VPP đến HC</b>: các đề nghị đã lập. Bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus mr-1"></i> Tạo đề nghị cấp phát VPP đến HC</span>
        để lập tay. Phòng nhận do hệ thống tự xác định là kho VPP. Mỗi mã VPP chỉ một dòng trong phiếu. Hộp thoại chỉ có
        Tiêu đề, danh sách VPP và Ghi chú chung, không có Ngày mong muốn (kho cấp theo kỳ hàng tháng).</li>
    <li><b>Danh sách VPP cần đề nghị Hành Chính</b>: VPP của phòng đang dưới ngưỡng tồn tối thiểu, hoặc đã được
        ghi nhớ. Tick chọn các dòng rồi lập đề nghị thẳng từ đây. Số trên tab là số VPP đang chờ.</li>
</ul>

<h3>Kỳ gửi đề nghị: ngày 20 - 25 hàng tháng</h3>
<p>Kho VPP gom đề nghị vào cuối tháng để mua hàng và cấp phát cho tháng sau, nên nút
    <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-paper-plane mr-1"></i> Gửi đề nghị</span> chỉ bật
    <b>từ ngày 20 đến ngày 25</b> hàng tháng. Ngoài kỳ, nút bị khoá và bên cạnh ghi <i>"Chỉ gửi được từ ngày 20 đến ngày 25
    hàng tháng"</i>; nút gửi phiếu Lưu tạm trên danh sách cũng khoá.</p>
<ul>
    <li><b>Lưu tạm</b> luôn được: soạn trước rồi gửi khi tới kỳ.</li>
    <li>Người có quyền <b>Gửi Đề Nghị VPP Đột Xuất</b> gửi được bất kỳ ngày nào; Audit Trail ghi thêm <i>"gửi đột xuất ngoài kỳ
        ngày 20-25"</i>.</li>
    <li>Nếu bấm Gửi đúng lúc vừa hết kỳ, phiếu được <b>giữ ở trạng thái Lưu tạm</b> (không mất dữ liệu) và hệ thống báo mã
        phiếu để gửi lại khi tới kỳ.</li>
    <li>Giới hạn này chỉ áp cho đề nghị gửi kho VPP; <a href="#lien-phong-ban">đề nghị liên phòng ban</a> tới phòng khác gửi
        lúc nào cũng được.</li>
</ul>

<h3>Lập đề nghị từ danh sách cần đề nghị</h3>
<ol class="ug-steps">
    <li>Ở tab con <b>Danh sách VPP cần đề nghị Hành Chính</b>, tick các VPP cần xin. Dòng có ổ khoá là VPP đã nằm trong một đề nghị đang xử lý
        (kể cả phiếu nháp) nên không chọn lại được.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/de-nghi-vpp-can.png', 'caption' => 'Tab con Danh sách VPP cần đề nghị Hành Chính'])</li>
    <li>Chọn cách lập bằng nút trên thanh công cụ (đổi lại được ngay trong hộp thoại):
        <ul>
            <li><b>Tạo đề nghị mới</b>: nhập Tiêu đề, Ghi chú; kiểm tra số lượng từng dòng rồi bấm
                <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-save mr-1"></i> Lưu tạm</span> hoặc
                <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-paper-plane mr-1"></i> Gửi đề nghị</span>.</li>
            <li><span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-folder-plus mr-1"></i> Thêm vào đề nghị nháp</span>: nút chỉ hiện khi
                phòng đang có đề nghị <b>Lưu tạm</b> gửi kho VPP. Chọn phiếu ở ô <b>Đề Nghị Nháp</b> (mã - tiêu đề · số mục · ngày) rồi bấm
                <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-folder-plus mr-1"></i> Thêm vào nháp</span>. Phiếu vẫn là Nháp, bạn mở ra kiểm tra
                và tự gửi khi sẵn sàng.
                @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/de-nghi-vpp-nhap.png', 'caption' => 'Hộp thoại lập đề nghị: cách Thêm vào đề nghị nháp'])</li>
        </ul></li>
</ol>

<h3>Phía kho VPP: cấp phát và tổng hợp đề nghị</h3>
<p>Ở phòng kho VPP, tab này hiện card <b>Đề nghị cấp phát VPP các phòng gửi đến</b> với 3 tab con: <b>Chờ xử lý</b>,
    <b>Đã hoàn thành</b> và <b>Tổng hợp đề nghị</b>. Cấp phát từng phiếu làm như
    <a href="#lien-phong-ban">đề nghị liên phòng ban</a>. Tab <b>Tổng hợp đề nghị</b> gộp đề nghị của mọi phòng trong
    <b>một tháng cấp phát</b> theo từng VPP, so với tồn kho để ra số cần mua.</p>
<ul>
    <li><b>Tháng cấp phát</b>: chọn ở ô tháng, nút <i class="fas fa-chevron-left"></i> / <i class="fas fa-chevron-right"></i>
        hoặc các nút nhanh <i>Tháng trước</i>, <i>Tháng cấp phát kỳ này</i>, <i>Tháng sau</i>. Tháng M gồm các phiếu
        <b>gửi từ ngày 20 tháng M-1 đến ngày 19 tháng M</b> (khoảng ngày gửi ghi cạnh ô lọc). Mặc định: từ ngày 20 trở đi là
        tháng sau, trước ngày 20 là tháng này.</li>
    <li>Tính các phiếu đang chờ ký, chờ cấp, cấp một phần và đã hoàn thành; mục bị từ chối không tính.</li>
    <li>Cột: Tổng Đề Nghị, Đã Cấp, Còn Phải Cấp, Tồn Khả Dụng (lô còn hạn của kho, trừ phần đang giữ), Tồn Tối Thiểu (khai ở
        VPP Của Phòng của kho) và <b>Cần Mua = Còn Phải Cấp + Tồn Tối Thiểu - Tồn Khả Dụng</b> (không âm; đủ hàng hiện
        dấu <i class="fas fa-check text-success"></i>).</li>
    <li><b>Chi Tiết Phòng Ban</b>: mỗi phòng một chip ghi số đề nghị; chip <b>viền vàng</b> là phòng có phiếu đang chờ ký.
        Rê chuột lên chip để xem mã phiếu và số còn phải cấp.</li>
    <li><span class="btn btn-sm btn-success ug-ui"><i class="fas fa-file-excel mr-1"></i> Xuất Excel</span> xuất bảng tổng hợp
        của tháng đang xem, mỗi phòng một cột, dùng để lập <a href="#du-tru">phiếu mua hàng</a>.</li>
</ul>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Mọi VPP trong danh mục đều do kho VPP mua nên đều đề nghị được. VPP <b>ngoài danh mục</b> không
        đề nghị kho được - nhờ người quản lý thêm mã vào <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a> hoặc báo kho VPP lập
        <a href="#du-tru">phiếu mua hàng</a>.</div>
</div>
