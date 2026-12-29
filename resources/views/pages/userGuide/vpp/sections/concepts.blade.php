<h3>Mã xuất nhập (mã lô)</h3>
<p>Mỗi lần nhập, hệ thống cấp cho mỗi lô một <b>mã xuất nhập</b> riêng, ví dụ <span class="ug-key">P-07-7KPMR9J4WD</span>.
    Mọi thao tác sau đó (sử dụng, cấp phát liên phòng ban, cách ly, kiểm kê, cân đối) đều chỉ định đúng mã này. Mã được in thành <b>mã QR</b>
    trên nhãn dán lô; ở các màn hình có ô quét, chỉ cần quét QR là hệ thống nhảy tới đúng lô.</p>
<p>Bấm vào mã ở bất kỳ trang nào để mở <b>Phiếu theo dõi sử dụng</b> của lô đó (nhập, cân đối, xuất, huỷ, chuyển phòng ban theo thời
    gian, in được), xem <a href="{{ route('pages.userGuide.show', 'general') }}#phieu-theo-doi">Hướng dẫn chung › Phiếu theo dõi sử dụng</a>.</p>

<h3>Tồn và tồn khả dụng</h3>
<ul>
    <li><b>Tồn</b> = lượng nhập + cân đối − đã sử dụng − đã loại bỏ − đã chuyển cho phòng khác. Hệ thống tự tính, không
        nhập tay.</li>
    <li><b>Tồn khả dụng</b> (còn hứa được) = tồn trừ đi phần đang <b>giữ chỗ</b>: đề nghị liên phòng ban phòng khác đã gửi tới
        nhưng chưa cấp, hàng đang cách ly. Đây là con số thật sự còn đem dùng / cấp được.</li>
    <li>Lô <b>Chờ kiểm tra</b>, lô <b>Không đạt</b> và lô <b>đã hết hạn</b> không được tính vào phần dùng / cấp phát được.</li>
</ul>

<h3>FEFO / FIFO</h3>
<p>Khi cấp phát liên phòng ban, hệ thống đề xuất lô theo nguyên tắc <b>hết hạn trước - xuất trước</b> (FEFO). Lô không có hạn dùng thì
    theo <b>nhập trước - xuất trước</b> (FIFO). Một dòng đề nghị có thể được cấp từ nhiều lô nếu lô đầu không đủ. Khi bấm
    <a href="#su-dung-vpp">Sử dụng VPP</a>, người dùng tự chọn lô cần dùng từ tồn kho của phòng.</p>

<h3>Ký điện tử bằng mật khẩu</h3>
<p>Các thao tác <span class="ug-chip is-warn">Ký bằng mật khẩu</span> (ký duyệt, từ chối, quyết định loại bỏ, huỷ...) bắt buộc <b>nhập lại mật khẩu đăng nhập</b> ngay trong hộp xác nhận. Đây là chữ ký điện tử theo
    21 CFR Part 11: chỉ đúng người được chỉ định mới ký được, không ký thay được.</p>

<h3>Màn hình nhiều tab</h3>
<p>Mỗi màn hình VPP chia thành nhiều tab. Bạn chỉ thấy những tab được cấp quyền. Số nhỏ bên cạnh tên tab là số việc
    đang chờ xử lý trong tab đó.</p>

<h3>Chọn định khu (vị trí lưu trữ)</h3>
<p>Mọi ô chọn định khu đều gõ tìm được theo tên hoặc mã của kho, kệ/tủ, cột, tầng, vị trí. Trong khung tìm có hai hàng chip lọc
    nhanh: <b>phân loại</b> (Dự Phòng, Sử Dụng, Biệt Trữ...) và <b><i class="fas fa-layer-group"></i> Kệ/Tủ</b> - bấm đúng kệ/tủ
    cần cất hàng để chỉ còn vị trí của kệ/tủ đó (số bên cạnh là số vị trí). Hai hàng chip dùng cùng nhau được; đóng ô chọn thì
    chip trở về <b>Tất cả</b>. Phòng chỉ có một kệ/tủ thì không hiện hàng chip Kệ/Tủ.</p>

@include('pages.userGuide.shared.locationPicker3d')

<h3>Sửa, khoá ở Danh Mục không tải lại trang</h3>
<p>Ở Danh Mục VPP (tab Công Ty, VPP Của Phòng và các danh sách theo chu kỳ), <b>Sửa</b> và
    <b>Khoá / Mở khoá</b> (tab VPP Của Phòng chỉ có Sửa) lưu ngay tại chỗ: bảng tự cập nhật dòng vừa đổi, giữ nguyên tab, ô tìm kiếm, bộ lọc, trang
    đang xem và vị trí cuộn. Lỗi nhập hiện ngay dưới ô trong cửa sổ Sửa. <b>Thêm mới</b> vẫn tải lại trang.</p>

<h3>Ngày thao tác do hệ thống ghi</h3>
<p class="mb-0">Ngày nhập, ngày sử dụng, ngày cấp phát, ngày ký... là thời điểm bạn bấm nút, hệ thống tự ghi và không sửa được. Các
    ngày thuộc chứng từ hoặc kế hoạch như <i>Hạn sử dụng</i>, <i>Ngày ký hoá đơn</i>, <i>Ngày mong muốn</i> thì nhập tay.</p>
