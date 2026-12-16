{{--
| Modal XÁC NHẬN KIỂM TRA một lô VPP đang "Chờ kiểm tra".
|
| Mở bằng nút .btn-imp-check ở tab "Chờ kiểm tra" (dataTable.blade.php), dữ liệu dòng
| truyền qua data-row. Đây là bước duy nhất đưa lô ra khỏi khu Biệt Trữ: bổ sung thông
| tin lần nhập đầu còn thiếu + định khu vị trí lưu trữ thật, sau đó lô mới được cộng
| vào tồn kho và mới được đề nghị / sử dụng.
|
| Vị trí lưu trữ thật nhập theo DÒNG (splits[i][location_id] + splits[i][amount]): một dòng = lô ở
| một chỗ như trước; thêm dòng = TÁCH LÔ - dòng đầu là mã gốc, tự giữ phần còn lại (ô số lượng chỉ
| đọc), mỗi dòng sau thành một mã xuất nhập mới khi lưu (VppImportController::confirmCheck).
| Dòng điền sẵn theo định khu đã khai ở Danh Mục > VPP Của Phòng (data-row.default_location_ids).
--}}

@php $bag = $errors->getBag('checkErrors'); @endphp

<style>
    .imp-split-rows { display: flex; flex-direction: column; gap: 8px; }

    .imp-split-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 170px 34px;
        gap: 8px;
        align-items: start;
        margin-bottom: 0;
        padding: 8px 10px;
        border: 1px solid var(--primary-lighter);
        border-radius: var(--border-radius-md, 8px);
        background: var(--bg-neutral);
        transition: border-color 0.2s ease, background 0.2s ease;
    }

    .imp-split-row.is-origin { background: var(--primary-soft); }
    .imp-split-row .loc3d-btn { margin-top: 4px; }

    .imp-split-tag {
        display: inline-block;
        margin-bottom: 4px;
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--primary-dark);
    }

    .imp-split-row:not(.is-origin) .imp-split-tag { color: #15803D; }

    .imp-split-qty .input-group-text { font-size: 0.8rem; }
    .imp-split-qty input[readonly] { background: #fff; font-weight: 700; }

    .imp-split-row .js-split-remove { margin-top: 22px; }

    .imp-split-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }

    .imp-split-sum { font-size: 0.82rem; color: var(--text-main); }
    .imp-split-sum.is-error { color: #DC2626; font-weight: 600; }

    @media (max-width: 575px) {
        .imp-split-row { grid-template-columns: minmax(0, 1fr) 34px; }
        .imp-split-qty { grid-column: 1 / 2; }
    }
</style>

{{-- Option vị trí dựng MỘT lần, mỗi dòng vị trí chép lại khi thêm --}}
<template id="checkLocationOptions">
    @foreach ($locations as $loc)
        <option value="{{ $loc->id }}" data-zone="{{ $loc->zone_type ?? '' }}" data-shelf="{{ \App\Support\CategoryLookup::shelfKey($loc) }}">
            {{ $loc->code }} — {{ $loc->warehouse_name }} /
            {{ $loc->shelf_name }} / {{ $loc->column_name }} / {{ $loc->tier_name }}
        </option>
    @endforeach
</template>

<div class="modal fade md-modal" id="checkModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 860px;">
        <div class="modal-content">
            <form method="POST" action="{{ route($impRoute . 'confirmCheck') }}">
                @csrf
                <input type="hidden" name="id" value="{{ old('id') }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-clipboard-check mr-2"></i>Xác nhận kiểm tra lô VPP</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">

                    <div class="imp-receive-info">
                        <div>
                            <label>Mã xuất nhập</label>
                            <div class="val mc-code">—</div>
                        </div>
                        <div>
                            <label>VPP</label>
                            <div class="val mc-material">—</div>
                        </div>
                        <div>
                            <label>Số lượng</label>
                            <div class="val mc-amount">—</div>
                        </div>
                        <div>
                            <label>Ngày nhập</label>
                            <div class="val mc-imported-date">—</div>
                        </div>
                        <div>
                            <label>Vị trí biệt trữ</label>
                            <div class="val mc-location">—</div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-12">
                            <label>Kết quả kiểm tra <span class="text-danger">*</span></label>
                            <div class="imp-check-result">
                                @foreach (['passed' => 'Kiểm tra Đạt', 'failed' => 'Không đạt'] as $crValue => $crLabel)
                                    <label
                                        class="imp-check-opt is-{{ $crValue }} {{ old('check_result', 'passed') === $crValue ? 'is-active' : '' }}">
                                        <input type="radio" name="check_result" value="{{ $crValue }}"
                                            {{ old('check_result', 'passed') === $crValue ? 'checked' : '' }}>
                                        <i class="{{ \App\Support\CheckStatus::icon($crValue) }} mr-1"></i>{{ $crLabel }}
                                    </label>
                                @endforeach
                            </div>
                            @if ($bag->has('check_result'))
                                <div class="md-error text-danger small">{{ $bag->first('check_result') }}</div>
                            @endif
                            <small class="text-muted js-check-hint-failed d-none text-danger">
                                <i class="fas fa-triangle-exclamation mr-1"></i>
                                Không đạt = <b>trả hàng</b>: lô không bao giờ được nhập kho, không cộng tồn và
                                không kiểm tra lại được.
                            </small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Kết luận kiểm tra <span class="text-danger js-check-note-star d-none">*</span></label>
                        <textarea name="check_note" rows="2" maxlength="500"
                            class="form-control {{ $bag->has('check_note') ? 'is-invalid' : '' }}"
                            placeholder="Kết luận / lý do (bắt buộc khi Không đạt)...">{{ old('check_note') }}</textarea>
                        @if ($bag->has('check_note'))
                            <div class="md-error text-danger small">{{ $bag->first('check_note') }}</div>
                        @endif
                    </div>

                    <div class="js-check-passed-only">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label>Số lô</label>
                            <input type="text" name="batch_no" maxlength="100"
                                class="form-control {{ $bag->has('batch_no') ? 'is-invalid' : '' }}"
                                value="{{ old('batch_no') }}">
                            @if ($bag->has('batch_no'))
                                <div class="md-error text-danger small">{{ $bag->first('batch_no') }}</div>
                            @endif
                        </div>
                        <div class="form-group col-md-3">
                            <label>Số hoá đơn</label>
                            <input type="text" name="invoice_number" maxlength="100"
                                class="form-control {{ $bag->has('invoice_number') ? 'is-invalid' : '' }}"
                                value="{{ old('invoice_number') }}">
                            @if ($bag->has('invoice_number'))
                                <div class="md-error text-danger small">{{ $bag->first('invoice_number') }}</div>
                            @endif
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày ký hoá đơn</label>
                            <input type="date" name="invoice_date"
                                class="form-control {{ $bag->has('invoice_date') ? 'is-invalid' : '' }}"
                                value="{{ old('invoice_date') }}">
                            @if ($bag->has('invoice_date'))
                                <div class="md-error text-danger small">{{ $bag->first('invoice_date') }}</div>
                            @endif
                        </div>
                        <div class="form-group col-md-3">
                            <label>Hạn sử dụng</label>
                            <input type="date" name="expired_date"
                                class="form-control {{ $bag->has('expired_date') ? 'is-invalid' : '' }}"
                                value="{{ old('expired_date') }}">
                            @if ($bag->has('expired_date'))
                                <div class="md-error text-danger small">{{ $bag->first('expired_date') }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="imp-split mb-3">
                        <label>Định khu vị trí lưu trữ thật <span class="text-danger">*</span></label>
                        <div class="imp-split-rows"></div>
                        <div class="imp-split-foot">
                            <button type="button" class="btn btn-sm btn-outline-primary js-split-add"
                                title="Cất lô ở thêm một vị trí khác - mỗi vị trí thêm thành một mã xuất nhập mới">
                                <i class="fas fa-plus mr-1"></i> Thêm vị trí
                            </button>
                            <span class="imp-split-sum"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Mục đích sử dụng</label>
                        <div class="d-flex align-items-start">
                            <button type="button" class="btn btn-outline-info mr-2 mi-open-purpose-objects" style="flex-shrink: 0;"
                                title="Chọn đối tượng để điền vào mục đích">
                                <i class="fas fa-crosshairs"></i>
                            </button>
                            <textarea name="purpose" rows="2" maxlength="500"
                                class="form-control {{ $bag->has('purpose') ? 'is-invalid' : '' }}"
                                placeholder="Mục đích sử dụng...">{{ old('purpose') }}</textarea>
                        </div>
                        @if ($bag->has('purpose'))
                            <div class="md-error text-danger small">{{ $bag->first('purpose') }}</div>
                        @endif
                    </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-success js-check-submit">
                        <i class="fas fa-clipboard-check mr-1"></i> Xác nhận Kiểm tra Đạt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        /* Ngày dạng 'Y-m-d ...' của MySQL -> đúng dạng input type=date cần (Y-m-d) */
        function dateValue(value) {
            return String(value || '').substring(0, 10);
        }

        /*
        | TÁCH LÔ THEO VỊ TRÍ - mỗi dòng: Vị trí + Số lượng. Dòng 0 là mã gốc, ô số lượng chỉ đọc và tự
        | bằng số lượng lô trừ tổng các dòng sau. Mỗi dòng sau thành một mã xuất nhập mới khi lưu.
        */
        var split = { code: '', total: 0, unit: '', defaults: [] };
        var LOCATION_OPTIONS = document.getElementById('checkLocationOptions').innerHTML;

        function fmtNum(value) {
            var n = Math.round((parseFloat(value) || 0) * 10000) / 10000;
            return n.toLocaleString('en-US', { maximumFractionDigits: 4 });
        }

        function isFailed() {
            return $('#checkModal [name="check_result"]:checked').val() === 'failed';
        }

        function addSplitRow(locationId, amount) {
            var $rows = $('#checkModal .imp-split-rows');
            var $row = $(
                '<div class="form-group imp-split-row">' +
                    '<div class="imp-split-loc"><span class="imp-split-tag"></span>' +
                        '<select class="form-control js-split-location"><option value="">-- Chọn vị trí lưu trữ --</option>' + LOCATION_OPTIONS + '</select>' +
                    '</div>' +
                    '<div class="imp-split-qty"><span class="imp-split-tag">Số lượng</span>' +
                        '<div class="input-group input-group-sm">' +
                            '<input type="text" inputmode="decimal" class="form-control js-decimal js-split-amount" autocomplete="off">' +
                            '<div class="input-group-append"><span class="input-group-text js-split-unit"></span></div>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger js-split-remove" title="Bỏ vị trí này">' +
                        '<i class="fas fa-times"></i></button>' +
                '</div>'
            );

            $rows.append($row);

            var $select = $row.find('.js-split-location');
            $select.select2({
                theme: 'bootstrap4',
                dropdownParent: $('#checkModal'),
                width: '100%',
                placeholder: '-- Chọn vị trí lưu trữ --'
            });
            if (locationId) $select.val(String(locationId));
            $select.trigger('change');

            $row.find('.js-split-amount').val(amount || '');
            renumberSplitRows();

            return $row;
        }

        /* Đặt lại name theo thứ tự dòng (server báo lỗi theo splits.<i>), nhãn mã gốc / mã mới, ô chỉ đọc */
        function renumberSplitRows() {
            var failed = isFailed();
            var $rows = $('#checkModal .imp-split-row');
            var many = $rows.length > 1;

            $rows.each(function(i) {
                var $row = $(this);
                $row.toggleClass('is-origin', i === 0);
                $row.find('.js-split-location').attr('name', 'splits[' + i + '][location_id]').prop('required', !failed);
                $row.find('.js-split-amount').attr('name', 'splits[' + i + '][amount]')
                    .prop('readonly', i === 0)
                    .attr('tabindex', i === 0 ? -1 : null)
                    .attr('placeholder', i === 0 ? '' : 'Số lượng');
                $row.find('.imp-split-loc .imp-split-tag').text(i === 0
                    ? (many ? 'Mã gốc ' + split.code + ' - vị trí' : 'Vị trí')
                    : 'Mã mới (tách lô) - vị trí ' + (i + 1));
                $row.find('.js-split-remove').toggleClass('invisible', i === 0);
                $row.find('.js-split-unit').text(split.unit || '—');
            });

            $('#checkModal .js-split-add').prop('disabled', $rows.length >= {{ \App\Http\Controllers\Pages\Import\VppImportController::SPLIT_MAX }});
            syncSplitAmounts();
        }

        function syncSplitAmounts() {
            var $rows = $('#checkModal .imp-split-row');
            var moved = 0;

            $rows.slice(1).each(function() {
                moved += parseFloat($(this).find('.js-split-amount').val()) || 0;
            });

            var keep = Math.round((split.total - moved) * 10000) / 10000;
            var $origin = $rows.first().find('.js-split-amount');
            $origin.val(fmtNum(keep).replace(/,/g, '')).toggleClass('is-invalid', $rows.length > 1 && keep <= 0);

            var $sum = $('#checkModal .imp-split-sum');
            if ($rows.length <= 1) {
                $sum.removeClass('is-error').text('');
            } else if (keep <= 0) {
                $sum.addClass('is-error').text('Tổng tách ' + fmtNum(moved) + ' / ' + fmtNum(split.total) + ' ' + split.unit +
                    ' - mã gốc phải còn giữ lại hàng.');
            } else {
                $sum.removeClass('is-error').text('Mã gốc giữ ' + fmtNum(keep) + ' ' + split.unit + ' · tách thêm ' +
                    ($rows.length - 1) + ' mã mới (' + fmtNum(moved) + ' ' + split.unit + ')');
            }
        }

        $(document).on('click', '#checkModal .js-split-add', function() {
            // Điền sẵn định khu đã khai ở danh mục mà chưa dùng ở dòng nào
            var used = $('#checkModal .js-split-location').map(function() { return String($(this).val() || ''); }).get();
            var next = split.defaults.filter(function(id) { return used.indexOf(id) === -1; })[0] || '';
            var $row = addSplitRow(next, '');

            $row.find(next ? '.js-split-amount' : '.js-split-location').first().trigger('focus');
        });

        $(document).on('click', '#checkModal .js-split-remove', function() {
            var $row = $(this).closest('.imp-split-row');
            $row.find('.js-split-location').select2('destroy');
            $row.remove();
            renumberSplitRows();
        });

        $(document).on('input change', '#checkModal .js-split-amount', syncSplitAmounts);

        $(document).on('click', '.btn-imp-check', function() {
            var row = $(this).data('row') || {};
            var $form = $('#checkModal form');

            $form.find('.md-error').remove();
            $form.find('.is-invalid').removeClass('is-invalid');

            $form.find('[name="id"]').val(row.id || '');
            $form.find('[name="batch_no"]').val(row.batch_no || '');
            $form.find('[name="invoice_number"]').val(row.invoice_number || '');
            $form.find('[name="invoice_date"]').val(dateValue(row.invoice_date));
            $form.find('[name="expired_date"]').val(dateValue(row.expired_date));
            $form.find('[name="purpose"]').val(row.purpose || '');
            // Form kiểm tra không có ô VPP - modal Đối Tượng lấy VPP từ đây
            $form.data('categoryId', row.category_id || '');

            // Vị trí lưu trữ thật: dòng đầu = định khu đầu tiên đã khai ở danh mục, chưa khai thì vị trí hiện tại
            var defaults = (Array.isArray(row.default_location_ids) ? row.default_location_ids : []).map(String);
            split = {
                code: row.code || '',
                total: parseFloat(row.amount) || 0,
                unit: row.unit || '',
                defaults: defaults
            };
            $form.find('.imp-split-rows .js-split-location').each(function() {
                if ($(this).data('select2')) $(this).select2('destroy');
            });
            $form.find('.imp-split-rows').empty();
            addSplitRow(defaults[0] || (row.location_id ? String(row.location_id) : ''), '');

            $('#checkModal .mc-code').text(row.code || '—');
            $('#checkModal .mc-material').text(row.material_name || '—');
            $('#checkModal .mc-amount').text(row.amount_label || '—');
            $('#checkModal .mc-imported-date').text(row.imported_date_label || '—');
            $('#checkModal .mc-location').text(row.location_label || '—');

            syncCheckResult();

            $('#checkModal').modal('show');
        });
        /* Đạt hay Không đạt quyết định: bắt buộc định khu hay bắt buộc kết luận */
        function syncCheckResult() {
            var $modal = $('#checkModal');
            var failed = $modal.find('[name="check_result"]:checked').val() === 'failed';

            $modal.find('.imp-check-opt').removeClass('is-active');
            $modal.find('[name="check_result"]:checked').closest('.imp-check-opt').addClass('is-active');

            // Hàng trả lại thì không định khu, cũng không cần bổ sung thông tin lô
            $modal.find('.js-check-passed-only').toggleClass('d-none', failed);
            $modal.find('.js-split-location').prop('required', ! failed);
            $modal.find('.js-check-hint-failed').toggleClass('d-none', ! failed);
            $modal.find('.js-check-note-star').toggleClass('d-none', ! failed);
            $modal.find('[name="check_note"]').prop('required', failed);

            $modal.find('.js-check-submit')
                .toggleClass('btn-success', ! failed)
                .toggleClass('btn-danger', failed)
                .html(failed
                    ? '<i class="fas fa-ban mr-1"></i> Ghi nhận Không đạt (trả hàng)'
                    : '<i class="fas fa-clipboard-check mr-1"></i> Xác nhận Kiểm tra Đạt');
        }

        $(document).on('change', '#checkModal [name="check_result"]', syncCheckResult);

        /*
        | GỬI NGẦM (AJAX) - không tải lại trang. confirmCheck() trả JSON:
        |   - lỗi validate (422): hiện ngay dưới từng ô, modal vẫn mở để sửa
        |   - thành công: gỡ dòng khỏi tab Chờ kiểm tra + giảm số đếm, thay dòng ở Sổ nhập
        |     bằng bản server vừa render (data.book_row) nếu dòng đó đang hiện ở trang này
        */
        function checkFieldError($form, name, message) {
            // Lỗi của mảng (splits.1.amount) -> đúng ô name="splits[1][amount]"
            var field = String(name).replace(/\.([^.]+)/g, '[$1]');
            var $field = $form.find('[name="' + field + '"]');
            var $host = $field.first().closest('.form-group');

            // Lỗi chung của khối vị trí (splits) hiện dưới khối
            if (!$field.length && String(name).indexOf('splits') === 0) {
                $host = $form.find('.imp-split');
            }
            if (!$host.length) return false;

            $field.addClass('is-invalid');
            $('<div class="md-error text-danger small" style="grid-column: 1 / -1"></div>').text(message)
                .appendTo($host);

            return true;
        }

        function checkAlert(message) {
            Swal.fire({
                title: 'Không thực hiện được',
                text: message || 'Có lỗi xảy ra, vui lòng thử lại.',
                icon: 'error',
                confirmButtonColor: '#2E7BC4',
                confirmButtonText: 'Đã hiểu'
            });
        }

        function applyCheckResult(data) {
            var id = String(data.id || '');

            // Tab Chờ kiểm tra: lô đã có kết quả thì rời khỏi danh sách
            var $pendingTable = $('#mdTableCheck');
            var $pendingRow = $pendingTable.find('tr[data-import-id="' + id + '"]');

            $pendingRow.fadeOut(250, function() {
                if ($.fn.dataTable.isDataTable($pendingTable)) {
                    var dt = $pendingTable.DataTable();

                    dt.row($pendingRow).remove().draw(false);
                    dt.column(0, { search: 'applied', order: 'applied' }).nodes().each(function(cell, i) {
                        cell.innerHTML = i + 1;
                    });
                } else {
                    $pendingRow.remove();
                }
            });

            var $count = $('.imp-tab[data-pane="impPaneCheck"] .imp-tab-count');
            var left = (parseInt($count.text(), 10) || 0) - 1;
            left > 0 ? $count.text(left) : $count.remove();

            // Sổ nhập: thay nội dung đúng dòng đó, giữ nguyên STT đang hiển thị
            var $bookTable = $('#mdTable');
            var $bookRow = $bookTable.find('tr[data-import-id="' + id + '"]');

            if ($bookRow.length && data.book_row) {
                var $fresh = $($.parseHTML($.trim(data.book_row))).filter('tr');

                $fresh.children('td').first().text($bookRow.children('td').first().text());
                $bookRow.html($fresh.html());

                if ($.fn.dataTable.isDataTable($bookTable)) {
                    $bookTable.DataTable().row($bookRow).invalidate('dom');
                }

                $bookRow.removeClass('imp-row-flash');
                void $bookRow[0].offsetWidth; // chạy lại hiệu ứng nếu dòng vừa nháy
                $bookRow.addClass('imp-row-flash');
            }

            // Mã mới tách theo vị trí: chèn ngay dưới dòng mã gốc (hoặc đầu bảng nếu mã gốc không ở trang này)
            var $anchor = $bookRow;
            $.each(data.new_rows || [], function(_, lot) {
                var $tr = $($.parseHTML($.trim(lot.book_row || ''))).filter('tr');
                if (!$tr.length) return;

                if ($.fn.dataTable.isDataTable($bookTable)) {
                    $bookTable.DataTable().row.add($tr[0]).draw(false);
                }
                if ($anchor.length) {
                    $anchor.after($tr);
                } else {
                    $bookTable.children('tbody').prepend($tr);
                }
                $anchor = $tr;
                $tr.addClass('imp-row-flash');
            });
        }

        $(document).on('submit', '#checkModal form', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('.js-check-submit');
            if ($btn.prop('disabled')) return;

            $form.find('.md-error').remove();
            $form.find('.is-invalid').removeClass('is-invalid');

            var btnHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Đang lưu...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json'
            }).done(function(res) {
                if (!res || !res.success) {
                    checkAlert(res && res.message);
                    return;
                }

                $('#checkModal').modal('hide');
                applyCheckResult(res.data || {});

                Swal.fire({
                    title: 'Thành công!',
                    text: res.message,
                    icon: 'success',
                    timer: 1800,
                    showConfirmButton: false
                });
            }).fail(function(xhr) {
                var res = xhr.responseJSON || {};

                if (xhr.status === 422 && res.errors) {
                    var unplaced = [];

                    $.each(res.errors, function(name, messages) {
                        if (!checkFieldError($form, name, messages[0])) unplaced.push(messages[0]);
                    });

                    if (unplaced.length) checkAlert(unplaced.join('\n'));
                    $form.find('.is-invalid').first().trigger('focus');
                    return;
                }

                checkAlert(xhr.status === 419
                    ? 'Phiên làm việc đã hết hạn, vui lòng tải lại trang rồi thao tác lại.'
                    : res.message);
            }).always(function() {
                $btn.prop('disabled', false).html(btnHtml);
            });
        });


        @if ($bag->any())
            $(function() {
                $('#checkModal').modal('show');
            });
        @endif
    });
</script>
