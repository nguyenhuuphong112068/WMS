{{--
| KHỐI "ĐỊNH KHU VỊ TRÍ LƯU TRỮ THẬT" của modal Xác nhận kiểm tra (#checkModal) - dùng chung cho
| Hoá Chất / Vật Tư / VPP, xử lý ở server: App\Support\LotSplit.
|
| Nhập theo DÒNG (splits[i][location_id] + splits[i][amount]): một dòng = lô ở một chỗ; thêm dòng = TÁCH LÔ -
| dòng đầu là mã gốc, tự giữ phần còn lại (ô số lượng chỉ đọc), mỗi dòng sau thành một mã xuất nhập mới khi lưu.
| Dòng điền sẵn theo định khu đã khai ở danh mục của phòng.
|
| Tham số:
|   $lookupUrl : có = gõ tìm vị trí qua AJAX (CategoryLookup, phòng nhiều định khu); không có = dựng sẵn option
|                từ $locations (VPP)
|
| JS cho modal:
|   impSplit.reset({code, total, unit, defaults, current}) - đổ lại khối khi mở modal cho một lô. defaults /
|     current: id hoặc {id, text, zone} (ô AJAX cần nhãn để dựng option)
|   impSplit.fieldError($form, name, message)              - gắn câu lỗi 422 vào đúng ô (splits.1.amount ->
|     splits[1][amount]), false nếu form không có ô đó
--}}
@php $lookupUrl = $lookupUrl ?? null; @endphp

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

    /* Định khu cùng tầng với hoá chất tương kỵ: vẫn chọn được, lý do hiện dưới tên vị trí */
    .imp-split-warn small { display: block; color: #DC2626; }
    .select2-results__option--highlighted .imp-split-warn small { color: #FECACA; }

    @media (max-width: 575px) {
        .imp-split-row { grid-template-columns: minmax(0, 1fr) 34px; }
        .imp-split-qty { grid-column: 1 / 2; }
    }
</style>

@if (! $lookupUrl)
    {{-- Option vị trí dựng MỘT lần, mỗi dòng vị trí chép lại khi thêm --}}
    <template id="checkLocationOptions">
        @foreach ($locations as $loc)
            <option value="{{ $loc->id }}" data-zone="{{ $loc->zone_type ?? '' }}" data-shelf="{{ \App\Support\CategoryLookup::shelfKey($loc) }}">
                {{ $loc->code }} — {{ $loc->warehouse_name }} /
                {{ $loc->shelf_name }} / {{ $loc->column_name }} / {{ $loc->tier_name }}
            </option>
        @endforeach
    </template>
@endif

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

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var LOOKUP_URL = @json($lookupUrl);
        var LOCATION_OPTIONS = LOOKUP_URL ? '' : document.getElementById('checkLocationOptions').innerHTML;
        var split = { code: '', total: 0, unit: '', defaults: [] };

        function fmtNum(value) {
            var n = Math.round((parseFloat(value) || 0) * 10000) / 10000;
            return n.toLocaleString('en-US', { maximumFractionDigits: 4 });
        }

        function isFailed() {
            return $('#checkModal [name="check_result"]:checked').val() === 'failed';
        }

        /* Vị trí dạng id hoặc {id, text, zone} -> {id, text, zone}, rỗng thì null */
        function choice(value) {
            if (value === null || value === undefined || value === '') return null;
            if (typeof value !== 'object') return { id: String(value) };

            return value.id ? { id: String(value.id), text: value.text, zone: value.zone } : null;
        }

        function addSplitRow(location) {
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
            var $select = $row.find('.js-split-location');
            var options = {
                theme: 'bootstrap4',
                dropdownParent: $('#checkModal'),
                width: '100%',
                placeholder: '-- Chọn vị trí lưu trữ --'
            };

            if (LOOKUP_URL) {
                $select.attr({ 'data-lookup-url': LOOKUP_URL, 'data-zone-filter': '' });
            }

            $('#checkModal .imp-split-rows').append($row);

            if (LOOKUP_URL) {
                // Form có ô ẩn category_id (hoá chất) thì server gắn cảnh báo ở vị trí cùng tầng với hoá chất tương kỵ
                $select.data('lookupParams', function() {
                    var category = $('#checkModal [name="category_id"]').val();
                    return category ? { category_id: category } : {};
                });
                options.ajax = wmsLookupAjax($select);
                options.templateResult = function(item) {
                    if (!item.id || !item.warning) return window.wmsZoneTemplate(item);

                    return $('<div class="imp-split-warn">').append(
                        $('<div>').append(window.wmsZoneTemplate(item)),
                        $('<small>').text(item.warning)
                    );
                };
            }

            $select.select2(options);

            if (location) {
                // Ô dựng sẵn option: vị trí không có trong danh sách thì để trống cho người dùng chọn
                if (LOOKUP_URL) wmsEnsureOption($select, location.id, location.text, { zone: location.zone });
                $select.val(location.id);
            }
            $select.trigger('change');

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

            $('#checkModal .js-split-add').prop('disabled', $rows.length >= {{ \App\Support\LotSplit::MAX }});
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
            var next = split.defaults.filter(function(item) { return used.indexOf(item.id) === -1; })[0] || null;
            var $row = addSplitRow(next);

            $row.find(next ? '.js-split-amount' : '.js-split-location').first().trigger('focus');
        });

        $(document).on('click', '#checkModal .js-split-remove', function() {
            var $row = $(this).closest('.imp-split-row');
            $row.find('.js-split-location').select2('destroy');
            $row.remove();
            renumberSplitRows();
        });

        $(document).on('input change', '#checkModal .js-split-amount', syncSplitAmounts);

        // Không đạt = trả hàng: không bắt buộc định khu
        $(document).on('change', '#checkModal [name="check_result"]', renumberSplitRows);

        window.impSplit = {
            reset: function(lot) {
                split = {
                    code: lot.code || '',
                    total: parseFloat(lot.total) || 0,
                    unit: lot.unit || '',
                    defaults: (Array.isArray(lot.defaults) ? lot.defaults : []).map(choice).filter(Boolean)
                };

                $('#checkModal .imp-split-rows .js-split-location').each(function() {
                    if ($(this).data('select2')) $(this).select2('destroy');
                });
                $('#checkModal .imp-split-rows').empty();

                // Dòng đầu = định khu đầu tiên đã khai ở danh mục, chưa khai thì vị trí hiện tại của lô
                addSplitRow(split.defaults[0] || choice(lot.current));
            },

            fieldError: function($form, name, message) {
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
        };
    });
</script>
