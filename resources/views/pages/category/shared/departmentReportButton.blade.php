{{--
| Nút mở trang in danh mục của phòng (Concerns\DepartmentCategoryReport), đặt trên thanh công cụ của tab
| "... của phòng". Lúc bấm mới đọc các ô lọc + ô Tìm kiếm của bảng rồi gửi theo sang trang in.
| Biến vào:
|   $reportRoute   = tên route report
|   $reportTable   = id bảng DataTables
|   $reportNoun    = tên loại hàng
|   $reportFilters = [tham số => id ô lọc], tham số: class, maker, zone, stock, status
|   $reportClass   = khoá tiêu chí gắn trước giá trị ô class (ô lọc chỉ có một tiêu chí: HC, CC)
--}}
<a href="{{ route($reportRoute) }}" target="_blank" class="btn btn-outline-primary btn-dept-report"
    data-table="{{ $reportTable }}" data-filters="{{ json_encode($reportFilters) }}" data-class-key="{{ $reportClass ?? '' }}"
    title="Xem, in danh mục {{ $reportNoun }} của phòng theo các ô lọc đang chọn, chia nhóm được theo phân loại">
    <i class="fas fa-print mr-1"></i> Xem / In danh mục
</a>

@once
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $(document).on('click', '.btn-dept-report', function() {
                var $btn = $(this);
                var classKey = $btn.data('class-key');
                var params = { q: $.trim($('#' + $btn.data('table')).DataTable().search()) };

                $.each($btn.data('filters'), function(name, id) {
                    var value = $('#' + id).val();
                    if (name === 'class') {
                        value = [].concat(value || []).filter(function(item) { return item !== 'all'; });
                        if (classKey) value = value.map(function(item) { return classKey + ':' + item; });
                    }
                    params[name] = value;
                });

                this.href = this.href.split('?')[0] + '?' + $.param(params);
            });
        });
    </script>
@endonce
