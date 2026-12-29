<h3>Mã xuất nhập</h3>
<p>Mỗi lô nhập được cấp một mã riêng dạng <span class="ug-key">C-07-7KPMR9J4WD</span> (C + mã phòng + chuỗi ngẫu nhiên), in thành mã
    QR trên nhãn. Khi sử dụng, chỉ cần quét mã này. Phiếu sử dụng dùng lại đúng mã của lô, không sinh mã mới.</p>
<p>Bấm vào mã ở bất kỳ trang nào để mở <b>Phiếu theo dõi sử dụng</b> của lô đó (nhập, cân đối, xuất, huỷ, chuyển phòng ban theo thời
    gian, in được), xem <a href="{{ route('pages.userGuide.show', 'general') }}#phieu-theo-doi">Hướng dẫn chung › Phiếu theo dõi sử dụng</a>.</p>

<h3>Phân loại theo Nghị định 24/2026</h3>
<p>Phân loại <b>không khai tay</b> ở danh mục mà hệ thống <b>tự suy</b> từ <b>Dữ Liệu Gốc › Đơn Chất</b> và
    <b>Dữ Liệu Gốc › Hoá Chất</b>. Nhãn <span class="ug-chip"><i class="fas fa-shield-alt"></i> Kiểm soát đặc biệt</span> đánh dấu
    hoá chất thuộc Phụ lục III. Hoá chất thuộc <b>nhóm 11 - Hoá chất cấm (Luật Đầu tư 2025)</b> bắt buộc có người kiểm tra mỗi lần
    sử dụng và có <a href="#hoa-chat-cam">sổ theo dõi riêng</a>.</p>

<h3>Ba loại hạn dùng</h3>
<ul>
    <li><b>Hạn sử dụng</b> (hạn nhà sản xuất): ghi trên bao bì, nhập lúc nhập kho.</li>
    <li><b>Hạn dùng nội bộ</b>: tính từ ngày mở nắp + số tháng hạn dùng mặc định, không bao giờ dài hơn hạn nhà sản xuất.
        Hoá chất có hạn dùng mặc định thì <b>phải xác định hạn nội bộ trước khi dùng</b>.</li>
    <li><b>Hạn áp dụng</b>: hạn thực tế đang có hiệu lực, là hạn nội bộ nếu đã xác định, ngược lại là hạn nhà sản xuất.</li>
</ul>

<h3>Xuất vượt và âm kho</h3>
<p>Mỗi lần dùng được <b>vượt tồn còn lại tối đa 5%</b> để bù sai số cân đong. Phần vượt làm tồn bị <b>âm</b>, xử lý bằng
    <a href="#ton-kho">Cân đối</a>. Riêng lô nhận lẻ từ phòng khác thì không được vượt.</p>

<h3>Tương kỵ khi lưu trữ</h3>
<p>Dựa vào <b>Cảnh Báo An Toàn</b> (hình đồ GHS) khai ở danh mục, hệ thống <b>cảnh báo</b> khi hai hoá chất tương kỵ (ví dụ chất
    lỏng dễ cháy với chất oxy hoá) nằm <b>cùng một tầng</b> của kệ/tủ. Hệ thống <b>không chặn</b> việc xếp: chọn vị trí trên tầng đã có
    hoá chất tương kỵ vẫn lưu được, nhưng ô chọn vị trí hiện lý do màu đỏ và sau khi lưu có thông báo cảnh báo. Ở tab
    <a href="#ton-kho">Theo định khu</a> của Tồn Kho Hoá Chất, các vị trí đang có lô tương kỵ cùng tầng được đánh dấu đỏ trên sơ đồ
    Thẻ, 3D và Mặt bằng. Chỉ xét hoá chất (vật tư, chất chuẩn không xét). Hoá chất chưa khai cảnh báo an toàn thì không xét được.
    Nhóm <b>Ăn mòn (chung)</b> (không có trên sơ đồ giấy) được coi là tương kỵ với cả ăn mòn axit lẫn ăn mòn bazơ. Hoá chất khai
    <b>nhiều định khu</b> thì xét từng tầng đã khai.</p>

<h3>Chọn định khu (vị trí lưu trữ)</h3>
<p>Mọi ô chọn định khu đều gõ tìm được theo tên hoặc mã của kho, kệ/tủ, cột, tầng, vị trí. Trong khung tìm có hai hàng chip lọc
    nhanh: <b>phân loại</b> (Dự Phòng, Sử Dụng, Biệt Trữ...) và <b><i class="fas fa-layer-group"></i> Kệ/Tủ</b> - bấm đúng kệ/tủ
    cần cất hàng để chỉ còn vị trí của kệ/tủ đó (số bên cạnh là số vị trí). Hai hàng chip dùng cùng nhau được; đóng ô chọn thì
    chip trở về <b>Tất cả</b>. Phòng chỉ có một kệ/tủ thì không hiện hàng chip Kệ/Tủ.</p>

@include('pages.userGuide.shared.locationPicker3d', ['ugCompat' => true])

<h3>Ký điện tử bằng mật khẩu</h3>
<p>Các thao tác <span class="ug-chip is-warn">Ký bằng mật khẩu</span> (duyệt danh mục, xác nhận khai báo cổng quốc gia,
    quyết định loại bỏ, huỷ, ký mua hàng) bắt buộc nhập lại mật khẩu đăng nhập (21 CFR Part 11).</p>

<h3>Sửa, duyệt, khoá ở Danh Mục không tải lại trang</h3>
<p class="mb-0">Ở Danh Mục Hoá Chất (tab Công Ty và Hoá Chất Của Phòng), <b>Sửa</b>, <b>Duyệt</b>, <b>Khai báo
    Cổng TT quốc gia</b> và <b>Khoá / Mở khoá</b> lưu ngay tại chỗ: bảng tự cập nhật dòng vừa đổi, giữ nguyên tab, ô tìm kiếm, bộ lọc,
    trang đang xem và vị trí cuộn. Sai mật khẩu ký hoặc nhập sai thì hệ thống báo lỗi, trang vẫn giữ nguyên.
    <b>Thêm mới</b> vẫn tải lại trang.</p>
