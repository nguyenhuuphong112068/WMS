@include('pages.userGuide.shared.flowMapLink', ['lane' => 'vpp', 'no' => 2, 'label' => 'Đề nghị VPP đến HC'])

<p>Xin <b>văn phòng phẩm</b> từ kho VPP của phòng <b>Hành Chánh</b>. Thực chất đây là một
    <a href="#lien-phong-ban">đề nghị liên phòng ban</a> gửi tới Hành Chánh, nên các bước ký, cấp phát và nhận hàng giống hệt (ký 2 bước: Quản Lý Bộ Phận phòng đề nghị → Quản Lý Bộ Phận
    Hành Chánh, xem <a href="#lien-phong-ban">Đề nghị liên phòng ban</a>).</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/de-nghi-vpp.png', 'caption' => 'Màn hình Đề Nghị - Sử Dụng › VPP › tab Đề nghị liên phòng ban - VPP đến HC'])

<h3>Hai tab con</h3>
<ul>
    <li><b>Đề nghị cấp phát VPP đến HC</b>: các đề nghị đã lập. Bấm <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-plus mr-1"></i> Tạo đề nghị cấp phát VPP đến HC</span>
        để lập tay. Phòng nhận do hệ thống tự xác định là Hành Chánh. Mỗi mã VPP chỉ một dòng trong phiếu.</li>
    <li><b>Danh sách VPP cần đề nghị Hành Chính</b>: VPP Hành Chánh mua đang dưới ngưỡng tồn tối thiểu, hoặc đã được
        ghi nhớ. Tick chọn các dòng rồi lập đề nghị thẳng từ đây. Số trên tab là số VPP đang chờ.</li>
</ul>

<h3>Lập đề nghị từ danh sách cần đề nghị</h3>
<ol class="ug-steps">
    <li>Ở tab con <b>Danh sách VPP cần đề nghị Hành Chính</b>, tick các VPP cần xin. Dòng có ổ khoá là VPP đã nằm trong một đề nghị đang xử lý
        (kể cả phiếu nháp) nên không chọn lại được.
        @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/de-nghi-vpp-can.png', 'caption' => 'Tab con Danh sách VPP cần đề nghị Hành Chính'])</li>
    <li>Chọn cách lập bằng nút trên thanh công cụ (đổi lại được ngay trong hộp thoại):
        <ul>
            <li><b>Tạo đề nghị mới</b>: nhập Tiêu đề, Ngày cần dùng, Ghi chú; kiểm tra số lượng từng dòng rồi bấm
                <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-save mr-1"></i> Lưu tạm</span> hoặc
                <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-paper-plane mr-1"></i> Gửi đề nghị</span>.</li>
            <li><span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-folder-plus mr-1"></i> Thêm vào đề nghị nháp</span>: nút chỉ hiện khi
                phòng đang có đề nghị <b>Lưu tạm</b> gửi Hành Chánh. Chọn phiếu ở ô <b>Đề Nghị Nháp</b> (mã - tiêu đề · số mục · ngày) rồi bấm
                <span class="btn btn-sm btn-primary ug-ui"><i class="fas fa-folder-plus mr-1"></i> Thêm vào nháp</span>. Phiếu vẫn là Nháp, bạn mở ra kiểm tra
                và tự gửi khi sẵn sàng.
                @include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/vpp/de-nghi-vpp-nhap.png', 'caption' => 'Hộp thoại lập đề nghị: cách Thêm vào đề nghị nháp'])</li>
        </ul></li>
</ol>

<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Mọi VPP trong danh mục đều do Hành Chánh mua nên đều đề nghị được từ kho VPP. VPP <b>ngoài danh mục</b> không
        đề nghị kho được - nhờ người quản lý thêm mã vào <a href="#danh-muc-cong-ty">Danh mục VPP công ty</a> hoặc báo Hành Chánh lập
        <a href="#du-tru">phiếu mua hàng</a>. Bộ phận mua và giữ kho VPP là
        phòng Hành Chánh của nhà máy.</div>
</div>
