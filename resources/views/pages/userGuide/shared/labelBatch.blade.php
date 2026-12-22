{{--
| In nhãn gộp nhiều mã xuất nhập ở Sổ nhập (pages.import.shared.labelBatch + labelToolbar $batch).
| Biến vào: $ugBatchButtons (HTML các nút in trên bảng), $ugBatchSwitch (true = có đổi Nhãn lô / Nhãn phụ).
--}}
<p>Nhập nhiều lô một lúc thì in nhãn cho cả loạt trong một lần, không phải mở từng dòng.</p>
<ol class="ug-steps">
    <li>Tick ô ở cột <b>STT</b> của các dòng cần in. Ô trên tiêu đề cột chọn / bỏ chọn mọi dòng đang hiện; nút
        <span class="btn btn-sm btn-light ug-ui"><i class="fas fa-times mr-1"></i> Bỏ chọn</span> xoá hết lựa chọn.</li>
    <li>Bấm {!! $ugBatchButtons !!} phía trên bảng (số trên nút là số mã đã chọn, tối đa
        <b>{{ \App\Support\LabelPrint::MAX_BATCH }} mã</b> mỗi lần). Trang in mở ở tab mới theo đúng thứ tự đã tick.</li>
    <li>Trang in chia mỗi mã một khối: mã xuất nhập, tên, ô <b>số nhãn riêng</b> và nút <span class="ug-key">&times;</span> bỏ mã khỏi lần
        in. Mỗi mã mặc định <b>1 nhãn</b>: nhập <b>Số Lần Nhập</b> = N tạo N lô (N mã), tick cả N lô là đủ N nhãn. Muốn cùng số nhãn cho
        mọi mã thì gõ vào ô <b>Đặt tất cả</b> rồi bấm <span class="ug-key">&#10003;</span>. Dòng tổng cho biết <i>số mã · số nhãn</i>.
        @if (!empty($ugBatchSwitch))
            Nút đổi <b>Nhãn lô</b> / <b>Nhãn phụ</b> ở đầu thanh công cụ chuyển loại nhãn mà giữ nguyên các mã đã chọn.
        @endif
    </li>
    <li>Chọn máy in và bấm <b>In ra máy Zebra</b> như <a href="#in-nhan">Trang in nhãn</a>. Hệ thống gửi lần lượt từng mã và ghi
        Audit Trail cho từng mã ngay trước khi gửi; khối in xong viền xanh, khối lỗi viền đỏ. Máy in lỗi giữa chừng thì dừng lại và
        báo <i>"Đã in x/n mã. Dừng ở mã ... Chưa in: ..."</i>; sửa máy in rồi bấm in lại, hệ thống hỏi chỉ in tiếp các mã chưa in
        (OK) hay in lại tất cả (Cancel).</li>
</ol>
<p class="mb-0">Nút in trên từng dòng vẫn dùng được để in một mã. <b>In bằng trình duyệt</b> thì màn hình chỉ hiện 1 nhãn mỗi mã,
    lúc in mới nhân đủ số nhãn.</p>
