<h3>Mã ống chuẩn</h3>
<p>Mỗi ống được cấp một mã tự sinh: <b>tên viết tắt phòng + mã nhóm chuẩn + năm + tháng + số thứ tự 4 chữ số</b>, ví dụ
    <span class="ug-key">QC1VKN26010036</span>. Phòng tách theo toà nhà bỏ phần <b>-B</b> trong tên viết tắt: QC-B1 ra
    <span class="ug-key">QC1</span>, QC-B2 ra <span class="ug-key">QC2</span>. Mọi thao tác sau (quét mã vạch, sử dụng, cách ly...) đều chỉ định đúng mã này.</p>
<p>Bấm vào mã ở bất kỳ trang nào để mở <b>Phiếu theo dõi sử dụng</b> của ống đó (nhập, cân đối, xuất, huỷ, chuyển phòng ban theo thời
    gian, in được), xem <a href="{{ route('pages.userGuide.show', 'general') }}#phieu-theo-doi">Hướng dẫn chung › Phiếu theo dõi sử dụng</a>.</p>

<h3>Nhóm chuẩn</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 90px" class="text-center">STT</th>
                <th style="width: 120px">Viết tắt</th>
                <th>Tên nhóm</th>
                <th style="width: 130px">Phần mã trong mã ống</th>
            </tr>
        </thead>
        <tbody>
            @foreach (config('standard.groups') as $g)
                <tr>
                    <td class="text-center">{{ $g['no'] }}</td>
                    <td>{{ $g['short'] }}</td>
                    <td style="font-weight: 400">{{ $g['name'] }}</td>
                    <td><span class="ug-key">{{ $g['code'] }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h3>Các loại hạn dùng</h3>
<ul>
    <li><b>Hạn dùng xác định</b>: có hạn sử dụng in trên nhãn nhà sản xuất.</li>
    <li><b>Chưa xác định (Check online)</b>: nhà sản xuất không công bố hạn cố định; phải tra cứu hạn trực tuyến trước khi mở ống.</li>
    <li><b>Cần Retest định kỳ</b>: có hạn kiểm nghiệm lại (retest) do nhà sản xuất công bố, kèm chu kỳ retest.</li>
    <li><b>Cần xác định lại hạn dùng nội bộ</b>: dùng hạn nhà sản xuất kết hợp hạn nội bộ sau khi mở ống.</li>
    <li><b>Hạn dùng nội bộ</b> = ngày mở ống + số tháng hạn dùng mặc định, không bao giờ dài hơn hạn nhà sản xuất. Chuẩn có hạn dùng
        mặc định thì <b>phải xác định hạn nội bộ trước khi cấp phát và dùng</b>.</li>
</ul>

<h3>Xuất vượt và âm kho</h3>
<p>Mỗi lần dùng được vượt tồn còn lại tối đa <b>5%</b> để bù sai số cân. Phần vượt làm tồn bị âm, xử lý bằng
    <a href="#ton-kho">Cân đối</a>. Chỉ chọn được ống còn hạn, còn tồn và đã kiểm tra Đạt.</p>

<h3>Chọn định khu (vị trí lưu trữ)</h3>
<p>Mọi ô chọn định khu đều gõ tìm được theo tên hoặc mã của kho, kệ/tủ, cột, tầng, vị trí. Trong khung tìm có hai hàng chip lọc
    nhanh: <b>phân loại</b> (Dự Phòng, Sử Dụng, Biệt Trữ...) và <b><i class="fas fa-layer-group"></i> Kệ/Tủ</b> - bấm đúng kệ/tủ
    cần cất hàng để chỉ còn vị trí của kệ/tủ đó (số bên cạnh là số vị trí). Hai hàng chip dùng cùng nhau được; đóng ô chọn thì
    chip trở về <b>Tất cả</b>. Phòng chỉ có một kệ/tủ thì không hiện hàng chip Kệ/Tủ.</p>

@include('pages.userGuide.shared.locationPicker3d')

<h3>Sửa, duyệt, khoá ở Danh Mục không tải lại trang</h3>
<p class="mb-0">Ở Danh Mục Chất Chuẩn (tab Công Ty và Chất Chuẩn Của Phòng), <b>Sửa</b>, <b>Duyệt</b> và
    <b>Khoá / Mở khoá</b> lưu ngay tại chỗ: bảng tự cập nhật dòng vừa đổi, giữ nguyên tab, ô tìm kiếm, bộ lọc, trang
    đang xem và vị trí cuộn. Lỗi nhập hiện ngay dưới ô trong cửa sổ Sửa. <b>Thêm mới</b> vẫn tải lại trang.</p>
