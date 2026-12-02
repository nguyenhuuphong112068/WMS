<p>Trang tra cứu kỹ thuật dành riêng cho <b>Admin</b> và người lập trình: hệ thống có những bảng dữ liệu nào, mỗi bảng có trường gì, nối với
    bảng nào và được dùng ở đâu trong mã nguồn. Trang <b>chỉ để xem</b>, không sửa được dữ liệu; mọi thông tin dựng lại từ dữ liệu
    thật và mã nguồn mỗi lần mở trang.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/general/co-so-du-lieu.png', 'caption' => 'Trang Cơ Sở Dữ Liệu, tab Bảng'])

<h3>Đầu trang</h3>
<ul>
    <li>Tên và phiên bản cơ sở dữ liệu, giờ cập nhật, số file mã nguồn đã quét; các ô đếm số <b>Bảng</b>, <b>Trường</b>, <b>Quan hệ</b>,
        <b>Dung lượng</b> và <b>Migration</b> (còn migration chờ chạy thì ô ghi <i>n chờ chạy</i>).</li>
    <li><b>Đang theo dõi thay đổi</b>: cấu trúc dữ liệu hoặc mã nguồn vừa đổi thì hiện dải báo kèm nút <b>Tải lại</b>.</li>
    <li>Nút <b><i class="fas fa-sync-alt"></i> Quét lại</b>: quét lại toàn bộ mã nguồn, bỏ qua bộ nhớ đệm.</li>
</ul>

<h3>Năm tab</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 190px">Tab</th>
                <th>Nội dung</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Bảng</td><td style="font-weight: 400">Tìm theo tên bảng hoặc tên trường, lọc theo nhóm. Chọn một bảng ở cột trái để xem trường dữ
                liệu, chỉ mục, quan hệ và vị trí sử dụng trong mã nguồn.</td></tr>
            <tr><td>Sơ đồ quan hệ</td><td style="font-weight: 400"><b>Toàn cảnh</b> hoặc <b>Theo bảng</b> (chọn bảng, xem 1 cấp hoặc 2 cấp quanh nó). Tick để
                bật / tắt từng nguồn quan hệ: Join trong code, Model, Theo tên trường, Join ngang. Nút thu nhỏ, vừa khung, phóng to.</td></tr>
            <tr><td>Danh sách quan hệ</td><td style="font-weight: 400">Từng cặp bảng giữ khoá → bảng được tham chiếu, nguồn xác định quan hệ và số chỗ dùng.</td></tr>
            <tr><td>Migration</td><td style="font-weight: 400">Lịch sử thay đổi cấu trúc, trạng thái <b>Đã chạy</b> / <b>Chờ chạy</b>. Số đỏ trên tab là số migration chờ
                chạy: cần chạy trên máy chủ sau khi cập nhật phần mềm.</td></tr>
            <tr><td>Kiểm tra</td><td style="font-weight: 400">Các vấn đề phát hiện được về cấu trúc: số đỏ là lỗi cần sửa, số vàng là cảnh báo.</td></tr>
        </tbody>
    </table>
</div>

<div class="ug-callout">
    <i class="fas fa-info-circle"></i>
    <div>Tài khoản không phải Admin không thấy mục <b>CSDL</b> trên menu và không mở được trang này.</div>
</div>
