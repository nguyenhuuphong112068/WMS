{{--
| Nút mở "Báo cáo nhập xuất tồn" (Concerns\ImportExportStockReport), đặt trong form Kỳ Báo Cáo:
| gửi chính các ô Từ ngày / Đến ngày đang chọn sang trang báo cáo ở tab mới.
| Biến vào: $reportRoute = tên route report của màn hình.
--}}
<button type="submit" class="btn btn-outline-primary btn-sm inv-period-apply inv-period-report"
    formaction="{{ route($reportRoute) }}" formtarget="_blank"
    title="Báo cáo nhập, xuất, tồn của từng mặt hàng trong khoảng ngày đang chọn">
    <i class="fas fa-file-alt mr-1"></i> Báo cáo nhập xuất tồn
</button>
