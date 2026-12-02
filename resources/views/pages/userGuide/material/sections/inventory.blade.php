<p>Tồn được <b>tính tự động</b> từ phiếu nhập, cân đối và các lần xuất. Không có chỗ nhập tồn bằng tay. Chọn
    <b>Từ ngày - Đến ngày</b> (mặc định trọn tháng hiện tại) để xem theo kỳ.</p>
@include('pages.userGuide.shared.shot', ['src' => 'img/userGuide/material/ton-kho.png', 'caption' => 'Màn hình Tồn Kho › Vật Tư › tab Theo mã xuất nhập / Tồn theo mã vật tư / Tồn kho theo vị trí / Cận hạn dùng'])

<h3>Bốn tab xem tồn</h3>
<div class="table-responsive">
    <table class="table table-bordered ug-table">
        <thead>
            <tr>
                <th style="width: 190px">Tab</th>
                <th>Nội dung</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Theo mã xuất nhập</td>
                <td style="font-weight: 400">Từng lô: <b>Tồn Đầu Kỳ</b>, <b>Nhập Trong Kỳ</b>, <b>Sử Dụng</b>, <b>Cách Ly/Huỷ</b>,
                    <b>Tồn Cuối Kỳ</b>, hạn dùng, vị trí. Chỉ hiện lô còn tồn hoặc có phát sinh trong kỳ. Có nút Cân đối và Biểu đồ.</td>
            </tr>
            <tr>
                <td>Tồn theo mã vật tư</td>
                <td style="font-weight: 400">Gộp các lô theo vật tư: <b>Tổng Tồn Vật Tư</b>, hạn gần nhất, nhà sản xuất. Lọc được theo
                    phân loại vật tư.</td>
            </tr>
            <tr>
                <td>Tồn kho theo vị trí</td>
                <td style="font-weight: 400">Sơ đồ lưới giống Tồn Kho Hoá Chất / Chất Chuẩn: ô vị trí tô màu theo tình trạng, khối <b>Chưa xếp vị trí</b> thu gọn được, bấm vào ô để mở hộp chi tiết vị trí. Hàng cách ly hiện ở khu Cách ly (vàng), hàng chờ huỷ ở khu Chờ huỷ (đỏ). Tìm
                    nhanh theo vị trí, kệ/tủ hoặc tên vật tư.
                    <b>Vị trí chia sẻ</b> (khai ở <b>Dữ Liệu Gốc › Định Khu › Cấu trúc kho</b>, ô <i>Chia sẻ cho</i>): ô đã giao cho bộ phận khác có <b>tam giác màu ở góc</b>. Phòng chủ kho vẫn thấy hàng bộ phận kia cất ở đó, có nhãn tên bộ phận, chỉ xem; bộ phận được chia sẻ thấy thêm kho dạng <i>"Tên kho · kho &lt;phòng chủ&gt;"</i> và cất hàng vào các ô được giao. Ở chế độ <b>3D</b> và <b>Mặt bằng</b>, ô chia sẻ cũng có tam giác ở góc (ô trống viền nét đứt), tiêu đề kệ ghi <i>N vị trí chia sẻ</i>, chú thích có thêm <i>Vị trí chia sẻ</i>; rê chuột lên ô thấy <i>"Đã giao cho … (chỉ xem)"</i> hoặc <i>"Vị trí mượn của kho …"</i>. Nút <b>Thẻ | 3D | Mặt bằng</b> ở góc phải đổi kiểu xem. Chế độ <b>3D</b>: chọn kệ/tủ ở danh sách bên trái, kệ hiện 3D bên phải đúng lưới đã khai ở <b>Định Khu</b>; vị trí đang có hàng là <b>thùng hàng nổi lên</b>, tô màu theo <i>Tình trạng</i> (xanh: có hàng, vàng: cần chú ý, đỏ: hết hạn / âm kho) hoặc theo <i>Loại định khu</i>; vị trí trống là ô phẳng. Trên nóc mỗi cột có tên kèm <b>mã cột</b>, trên mặt ô / nắp thùng in <b>mã vị trí</b> (đoạn cuối của mã, ví dụ <span class="ug-key">01.1</span>). Kéo chuột để xoay; các nút <b>Nghiêng</b>, <b>Chính diện</b>, <b>Từ trên</b> đổi góc nhìn. Bộ lọc tình trạng, loại định khu và ô tìm kiếm làm mờ các vị trí không khớp, danh sách kệ hiện số vị trí khớp và tự chuyển sang kệ có kết quả (ví dụ gõ tên vật tư để thấy ngay nó nằm ở kệ, tầng, ô nào). Bấm thùng hàng để xem các mã xuất nhập đang nằm ở đó. Nút <b>Mặt bằng</b>: xem cả kho/phòng theo mặt bằng đã khai ở <b>Dữ Liệu Gốc › Định Khu</b> (kho chưa khai mặt bằng thì các kệ được xếp tạm thành một hàng). Bên trái là danh sách kho/phòng và sơ đồ mặt bằng thu nhỏ (tủ xếp chồng là một khối ghi <span class="ug-key">×N</span>, rê chuột xem mã các tủ từ dưới lên; trên 3D vẽ đúng độ cao, nhãn xếp dọc trên đỉnh), bên phải là 3D cả phòng, chỉ vẽ thùng hàng ở các vị trí đang có hàng; nút <b><i class="fas fa-tags"></i> Nhãn vị trí</b> (mặc định bật, máy nhớ lựa chọn) vẽ đủ mọi ô của tủ, kể cả ô trống, và in <b>mã vị trí</b> (01.1, 02.1, 03.2…) trên từng ô / nắp thùng như 3D ở Định Khu - nhìn toàn cảnh chữ nhỏ, phóng to hoặc bấm Di chuyển vào kho đi lại gần để đọc. Khi lọc hoặc tìm kiếm, thùng khớp tô <b>xanh ngọc</b>, kệ chứa nó sáng viền và ghi số vị trí khớp, kho / kệ không khớp mờ đi, tự chuyển sang kho có kết quả. <b>Nhấp đúp</b> một kệ trên sơ đồ thu nhỏ hoặc trên 3D (ngoài thùng hàng) để xem 3D riêng kệ đó (nhấp một lần không chuyển, để lúc xoay hay đi Di chuyển vào kho lỡ bấm trúng tủ không bị đổi khung). Khi <b>tìm kiếm</b>, các thùng khớp <b>nhấp nháy</b>; ở chế độ 3D khung tự <b>phóng tới</b> chỗ đó (xoá từ khoá thì trở về toàn cảnh), ở chế độ Mặt bằng khung giữ nguyên toàn cảnh và trên đầu mỗi kệ có hàng khớp hiện <b>thẻ chi tiết</b>: tên, mã xuất nhập, tồn, vị trí (tối đa 4 dòng, còn lại ghi "+ N hàng hoá khớp khác"). Nhãn tên kệ và thẻ chi tiết luôn <b>quay mặt về phía người xem</b> khi xoay khung, chữ giữ nguyên cỡ khi phóng to / thu nhỏ. Nút <b><i class="fas fa-walking"></i> Di chuyển vào kho</b> (chỉ ở Mặt bằng) cho <b>đi bộ trong kho như game 3D</b>: bắt đầu đứng ngoài cửa phòng, mắt cao 1,6 m, không phóng to. Cạnh nút có <b>80° / 100° / 120°</b> để chọn độ rộng góc nhìn như camera góc rộng (mặc định 100°; số càng lớn càng thấy rộng, phòng nhỏ đỡ cảm giác chật; máy nhớ lựa chọn). <span class="ug-key">W</span> <span class="ug-key">A</span> <span class="ug-key">S</span> <span class="ug-key">D</span> (hoặc phím mũi tên) để đi tới / lùi / sang trái / sang phải, <span class="ug-key">Space</span> / <span class="ug-key">E</span> bay lên, <span class="ug-key">C</span> / <span class="ug-key">Q</span> hạ xuống (tầm mắt từ 0,3 m tới trên nóc tủ cao nhất 1 m), giữ <span class="ug-key">Shift</span> để chạy, lăn chuột để bước tới / lùi; <b>bấm vào khung</b> để khoá chuột rồi rê chuột để nhìn quanh (hoặc kéo chuột), <span class="ug-key">Esc</span> thả chuột. Đi xuyên qua được các tủ (tủ đã đi qua ra sau lưng nên không che), tâm ngắm <b>+</b> ở giữa đổi màu khi nhắm trúng thùng hàng, lúc đang khoá chuột bấm sẽ mở chi tiết thùng đó. Phím chỉ có tác dụng khi chuột đang ở trên khung (hoặc khung đang mở to); bấm lại nút <b>Di chuyển vào kho</b> hoặc một nút góc nhìn để quay ra toàn cảnh. Giữ <span class="ug-key">Shift</span> + <b>lăn chuột</b> trên khung để phóng to / thu nhỏ quanh con trỏ (lăn chuột không giữ Shift vẫn cuộn trang). Khung 3D <b>đổi cỡ được</b>: kéo thanh nhỏ ở mép dưới khung để đổi chiều cao, kéo thanh dọc giữa danh sách kệ/tủ và khung để đổi bề ngang danh sách (kéo hết sang trái thì ẩn danh sách); máy nhớ cỡ đã kéo, nhấp đúp thanh kéo để trả về mặc định. Phòng có hình dạng đa giác (khai ở Định Khu) được vẽ đúng hình. Có thể gõ, dùng máy quét cầm tay, hoặc bấm nút <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-camera"></i></span> cạnh ô tìm để <b>quét mã QR / mã vạch trên nhãn bằng camera</b> (điện thoại, máy tính bảng, webcam). Camera chỉ mở được khi trang chạy qua HTTPS hoặc mở ngay trên máy chủ; nếu không, nút camera bị khoá. Khung 3D và Mặt bằng cao tới gần đáy cửa sổ. Nút <i class="fas fa-expand"></i> ở góc phải khung 3D <b>mở to toàn màn hình</b>: lăn chuột (khung thường: <span class="ug-key">Shift</span> + lăn chuột) để phóng to / thu nhỏ, <span class="ug-key">Shift</span> + kéo (hoặc kéo chuột phải) để dời khung nhìn, <span class="ug-key">Esc</span> hoặc nút <i class="fas fa-compress"></i> để thu về.</td>
            </tr>
            <tr>
                <td>Cận hạn dùng</td>
                <td style="font-weight: 400">Các lô còn tồn có hạn dùng dưới 6 tháng (kể cả đã quá hạn). Chip lọc nhanh <b>≤ 3 tháng</b>,
                    <b>1 tháng</b>, <b>2 tuần</b>, <b>1 tuần</b>; lọc thêm theo phân loại vật tư.</td>
            </tr>
        </tbody>
    </table>
</div>

<h3>Cân đối số lượng</h3>
<p>Dùng khi tồn sổ sách của một lô lệch so với thực tế (sai số cân, hao hụt, đếm nhầm lúc nhập).</p>
<ol class="ug-steps">
    <li>Ở tab Theo mã xuất nhập, bấm nút <b>Cân đối</b> trên dòng.</li>
    <li>Nhập <b>Số Lượng Cân Đối</b> là <b>số điều chỉnh</b> (+ hoặc −), ví dụ <span class="ug-key">0.5</span> hay
        <span class="ug-key">-0.5</span>, không phải số tồn mới. Chọn <b>Thời Điểm Cân Đối</b> (mặc định là lúc mở form), ghi chú.</li>
    <li>Lưu. Bấm nút lịch sử trên dòng để xem các lần cân đối trước.</li>
</ol>
<div class="ug-callout is-warn">
    <i class="fas fa-exclamation-triangle"></i>
    <div>Hạn mức cân đối theo <b>Mức Độ Quan Trọng</b> của vật tư (ô <b>Hạn Mức Cân Đối</b> trong hộp thoại):
        <ul class="mb-0 pl-3">
            <li>Quan trọng <b>Cao</b>: <b>không được cân đối</b> (hạn mức ±0, ô nhập và nút Lưu bị khoá; gửi vẫn bị chặn với lỗi
                <i>"Vật tư có mức độ quan trọng Cao, không được cân đối..."</i>).</li>
            <li>Quan trọng <b>Thấp</b> (hoặc chưa phân loại): tổng mọi lần cân đối của một lô <b>không vượt quá 2% lượng nhập đầu</b>.</li>
            <li>Cân đối xong tồn <b>không được âm</b>. Lệch nhiều hơn hạn mức thì cần làm rõ nguyên nhân, không xử lý bằng cân đối.</li>
        </ul></div>
</div>

<p class="mb-0"><b>Biểu đồ</b>: xem diễn biến nhập - xuất - tồn của một vật tư theo thời gian.</p>
