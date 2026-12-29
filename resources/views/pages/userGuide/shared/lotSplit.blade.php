{{--
| Bước "Thêm vị trí" (TÁCH LÔ) của hộp Xác nhận kiểm tra - pages.import.shared.lotSplit / App\Support\LotSplit.
| Dùng chung cho Vật Tư / Hoá Chất / VPP. In ra MỘT thẻ <li> trong danh sách các bước.
| Biến vào: $ugSplitDept (HTML liên kết tới mục "X Của Phòng"), $ugSplitBook (HTML liên kết tới Sổ nhập),
|           $ugSplitCompat (true = hoá chất, có cảnh báo tương kỵ), $ugSplitShot (tuỳ chọn ['src' => ..., 'caption' => ...]).
--}}
<li>Dòng vị trí đầu tiên điền sẵn <b>định khu đầu tiên</b> đã khai ở {!! $ugSplitDept !!}. Lô cất ở <b>nhiều vị trí</b>: bấm
    <span class="btn btn-sm btn-outline-primary ug-ui"><i class="fas fa-plus mr-1"></i> Thêm vị trí</span> (điền sẵn định khu tiếp
    theo chưa dùng), chọn <b>Vị trí</b> (gõ để tìm hoặc chọn trên 3D) và nhập <b>Số lượng</b> cất ở đó. Mỗi vị trí thêm thành một
    <b>mã xuất nhập mới</b> (tách lô); <b>mã gốc</b> tự giữ phần còn lại, ô số lượng của nó không sửa. Dòng dưới khối ghi
    <i>"Mã gốc giữ ... · tách thêm N mã mới"</i>; tổng tách hết số lượng lô thì báo <i>"... phải nhỏ hơn số lượng lô ... - mã gốc phải
    còn giữ lại hàng."</i> Tối đa {{ \App\Support\LotSplit::MAX }} vị trí; nút
    <span class="btn btn-sm btn-outline-danger ug-ui"><i class="fas fa-times"></i></span> bỏ một vị trí.
    @if (!empty($ugSplitCompat))
        Vị trí cùng tầng với hoá chất tương kỵ có lý do màu đỏ (cả trong danh sách lẫn trên 3D) nhưng vẫn chọn được.
    @endif
    Khi lưu, mã mới được chèn vào {!! $ugSplitBook !!} (lịch sử ghi <i>"Tách từ mã xuất nhập ..."</i>) để in nhãn cho từng mã; các mã
    tách cùng lô dùng chung file đính kèm, xoá file ở một mã thì file thật chỉ mất khi không còn mã nào dùng.
    @if (!empty($ugSplitShot))
        @include('pages.userGuide.shared.shot', $ugSplitShot)
    @endif
</li>
