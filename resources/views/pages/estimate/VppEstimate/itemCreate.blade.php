{{--
| Modal "Thêm VPP Dự Trù" dạng bảng: mỗi dòng là một VPP, các tháng cần dùng là cột
| chung ở tiêu đề bảng (mặc định 1 tháng = tháng dự trù của phiếu, bấm "Thêm tháng" để thêm).
| Lưu một lần được nhiều VPP - xem VppEstimateController::storeItem().
| VPP không nhập Thông tin kỹ thuật / Mục đích sử dụng / File đính kèm (bỏ khỏi modal 12/12).
|
| VPP TRONG danh mục chỉ vào bảng qua khung "Chọn từ danh mục phòng" (tên hiện cố định);
| nút "Thêm dòng" tạo dòng VPP NGOÀI danh mục (gõ tên tự do). Không cần chọn nguồn riêng.
--}}
@php
    $bag = $errors->getBag('itemCreateErrors');

    $estStart = \Carbon\Carbon::createFromDate($list->year, $list->month, 1);
    $emiDefaultPeriods = collect(range(0, 0))
        ->map(fn($step) => $estStart->copy()->addMonths($step)->format('Y-m'))
        ->all();

    $emiPeriods = array_values((array) old('periods', $emiDefaultPeriods)) ?: $emiDefaultPeriods;
    $emiRows = array_values((array) old('items', []));

    // Tên hiển thị của dòng danh mục: ưu tiên danh mục phòng, thiếu thì lấy danh mục chung
    $emiLabel = fn($c) => [
        'name' => $c->material_name,
        'meta' => implode(
            ' · ',
            array_filter([
                $c->code ?? null,
                $c->manufacturer_short_name ?? ($c->manufacturer_name ?? null),
            ]),
        ),
    ];
    $catLabels = collect($categories ?? [])
        ->keyBy('id')
        ->map($emiLabel)
        ->replace(
            collect($deptCategories ?? [])
                ->keyBy('id')
                ->map($emiLabel),
        )
        ->mapWithKeys(fn($v, $k) => [(string) $k => $v])
        ->all();

    // Gom lỗi thành danh sách "Dòng N: ..." để người dùng biết dòng nào sai
    $emiErrors = collect($bag->messages())
        ->map(function ($messages, $key) {
            if (preg_match('/^items\.(\d+)\./', $key, $m)) {
                return 'Dòng ' . ($m[1] + 1) . ': ' . $messages[0];
            }
            if (preg_match('/^periods\.(\d+)/', $key, $m)) {
                return 'Cột tháng ' . ($m[1] + 1) . ': ' . $messages[0];
            }
            return $messages[0];
        })
        ->unique()
        ->values();
@endphp

@include('pages.estimate.shared.batchItemStyle')

{{-- Riêng modal VPP (ít cột hơn VT/HC/CC): khung gọn, cột Đơn Vị / Tháng đủ rộng để không che chữ --}}
<style>
    #itemCreateModal.emi-vpp .modal-dialog {
        max-width: 1200px !important;
        width: 96vw;
        margin: 3vh auto;
    }

    #itemCreateModal.emi-vpp .emi-scroll {
        min-height: 240px;
        max-height: 62vh;
    }

    #itemCreateModal.emi-vpp .emi-table td {
        vertical-align: middle;
        padding: 10px 10px;
    }

    #itemCreateModal.emi-vpp .emi-table thead th {
        padding: 10px;
    }

    #itemCreateModal.emi-vpp .emi-no {
        padding-top: 10px !important;
    }

    #itemCreateModal.emi-vpp .emi-col-no {
        width: 48px;
    }

    #itemCreateModal.emi-vpp .emi-col-unit {
        width: 170px;
    }

    #itemCreateModal.emi-vpp .emi-col-period {
        width: 200px;
    }

    #itemCreateModal.emi-vpp .emi-col-act {
        width: 104px;
    }

    #itemCreateModal.emi-vpp .emi-table .form-control-sm {
        height: 38px;
        font-size: 0.9rem;
    }

    #itemCreateModal.emi-vpp .emi-unit {
        width: 100%;
        padding: 4px 28px 4px 10px;
        text-overflow: ellipsis;
    }

    #itemCreateModal.emi-vpp .emi-amount {
        font-weight: 600;
    }

    #itemCreateModal.emi-vpp .emi-period input {
        height: 32px;
        font-size: 0.82rem;
        min-width: 140px;
    }

    #itemCreateModal.emi-vpp .emi-mat-label {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        column-gap: 8px;
        min-height: 44px;
        padding: 5px 12px;
    }

    #itemCreateModal.emi-vpp .emi-mat-label .emi-badge-cat {
        margin-right: 0;
    }

    #itemCreateModal.emi-vpp .emi-mat-name {
        font-size: 0.92rem;
    }

    #itemCreateModal.emi-vpp .emi-mat-meta {
        flex-basis: 100%;
    }

    #itemCreateModal.emi-vpp .emi-act {
        white-space: nowrap;
    }
</style>

<div class="modal fade md-modal emi-vpp" id="itemCreateModal" tabindex="-1" role="dialog"
    data-default-periods="{{ json_encode($emiDefaultPeriods) }}"
    data-max-stock="{{ json_encode($maxStock ?? [], JSON_UNESCAPED_UNICODE) }}">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-box-open"></i> Thêm VPP Mua Hàng</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <form action="{{ route($estRoute . 'storeItem') }}" method="POST" id="emiForm">
                @csrf
                <input type="hidden" name="vpp_estimate_id" value="{{ $list->id }}">

                <div class="modal-body">
                    <div class="alert alert-danger emi-errors"
                        @if ($emiErrors->isEmpty()) style="display:none" @endif>
                        <ul>
                            @foreach ($emiErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="emi-toolbar">
                        <div>
                            <button type="button" class="btn btn-sm btn-primary btn-emi-picker-toggle">
                                <i class="fas fa-th-list mr-1"></i> Chọn từ danh mục phòng
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning btn-emi-add"
                                title="Thêm dòng cho VPP chưa có trong danh mục">
                                <i class="fas fa-plus mr-1"></i> Thêm dòng ngoài danh mục
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-emi-period-add">
                                <i class="fas fa-calendar-plus mr-1"></i> Thêm tháng
                            </button>
                        </div>
                        <span class="emi-count"></span>
                    </div>

                    {{-- Khung chọn nhiều VPP từ Danh Mục VPP của phòng --}}
                    <div class="emi-picker" style="display:none">
                        <div class="emi-picker-head">
                            <div class="emi-picker-title"><i class="fas fa-th-list mr-1"></i> Danh Mục VPP Của Phòng
                            </div>
                            <input type="text" class="form-control form-control-sm emi-picker-search"
                                placeholder="Tìm theo mã, tên, hãng, quy cách...">
                            <label class="emi-picker-low mb-0">
                                <input type="checkbox" class="emi-picker-low-only"> Chỉ VPP dưới tồn tối thiểu
                            </label>
                            <button type="button" class="close btn-emi-picker-toggle" title="Đóng">&times;</button>
                        </div>

                        <div class="emi-picker-scroll">
                            <table class="table table-sm table-hover emi-picker-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width:40px">
                                            <input type="checkbox" class="emi-pick-all"
                                                title="Chọn tất cả dòng đang hiện">
                                        </th>
                                        <th style="width:120px">Mã</th>
                                        <th>Tên VPP</th>
                                        <th style="width:140px">Hãng</th>
                                        <th style="width:80px">Đơn Vị</th>
                                        <th class="text-right" style="width:100px">Tồn Hiện Tại</th>
                                        <th class="text-right" style="width:100px">Tồn Tối Thiểu</th>
                                        <th class="text-right" style="width:100px">Tồn Tối Đa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($deptCategories ?? [] as $deptCategory)
                                        @php
                                            $pickOnHand = (float) ($maxStock[$deptCategory->id]['on_hand'] ?? 0);
                                            $pickLow =
                                                $deptCategory->min_stock !== null &&
                                                $pickOnHand < (float) $deptCategory->min_stock;
                                            $pickSearch = \Illuminate\Support\Str::lower(
                                                \Illuminate\Support\Str::ascii(
                                                    implode(' ', [
                                                        $deptCategory->code,
                                                        $deptCategory->material_name,
                                                        $deptCategory->manufacturer_name,
                                                        $deptCategory->manufacturer_short_name,
                                                    ]),
                                                ),
                                            );
                                            $pickNum = fn($v) => $v === null
                                                ? '—'
                                                : rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ',');
                                        @endphp
                                        <tr class="emi-pick-row {{ $pickLow ? 'is-low' : '' }}"
                                            data-id="{{ $deptCategory->id }}"
                                            data-unit-id="{{ $deptCategory->unit_id }}"
                                            data-low="{{ $pickLow ? 1 : 0 }}" data-search="{{ $pickSearch }}"
                                            data-name="{{ $catLabels[(string) $deptCategory->id]['name'] ?? '' }}"
                                            data-meta="{{ $catLabels[(string) $deptCategory->id]['meta'] ?? '' }}">
                                            <td class="text-center"><input type="checkbox" class="emi-pick"></td>
                                            <td><span class="md-tag">{{ $deptCategory->code }}</span></td>
                                            <td class="font-weight-bold">
                                                {{ $deptCategory->material_name }}
                                                <span class="badge badge-secondary emi-pick-added"
                                                    style="display:none">Đã có trong bảng</span>
                                            </td>
                                            <td>{{ $deptCategory->manufacturer_short_name ?: $deptCategory->manufacturer_name }}
                                            </td>
                                            <td>{{ $deptCategory->unit_short_name ?: $deptCategory->unit_name }}</td>
                                            <td
                                                class="text-right {{ $pickLow ? 'text-danger font-weight-bold' : '' }}">
                                                {{ $pickNum($pickOnHand) }}</td>
                                            <td class="text-right">{{ $pickNum($deptCategory->min_stock) }}</td>
                                            <td class="text-right">{{ $pickNum($deptCategory->max_stock) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-3">Phòng chưa khai vật
                                                tư nào trong danh mục.</td>
                                        </tr>
                                    @endforelse
                                    <tr class="emi-pick-none" style="display:none">
                                        <td colspan="8" class="text-center text-muted py-3">Không tìm thấy VPP phù
                                            hợp.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="emi-picker-foot">
                            <span class="emi-pick-count">Đã chọn 0 VPP</span>
                            <button type="button" class="btn btn-sm btn-primary btn-emi-pick-apply" disabled>
                                <i class="fas fa-arrow-down mr-1"></i> Thêm vào bảng mua hàng
                            </button>
                        </div>
                    </div>

                    <div class="emi-scroll">
                        <table class="table emi-table">
                            <thead>
                                <tr>
                                    <th class="emi-col-no text-center">#</th>
                                    <th class="emi-col-material">VPP <span class="text-danger">*</span></th>
                                    <th class="emi-col-unit">Đơn Vị <span class="text-danger">*</span></th>
                                    @foreach ($emiPeriods as $k => $period)
                                        <th class="emi-col-period">
                                            <div class="emi-period">
                                                <input type="month" name="periods[{{ $k }}]"
                                                    value="{{ $period }}"
                                                    class="form-control {{ $bag->has("periods.$k") ? 'is-invalid' : '' }}"
                                                    title="Tháng cần dùng">
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-emi-period-remove"
                                                    title="Bỏ cột tháng">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th class="emi-col-act text-center">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($emiRows as $index => $row)
                                    @include('pages.estimate.VppEstimate.itemCreateRow', [
                                        'index' => $index,
                                        'row' => (array) $row,
                                        'periodCount' => count($emiPeriods),
                                    ])
                                @endforeach
                                <tr class="emi-empty" @if (count($emiRows)) style="display:none" @endif>
                                    <td colspan="{{ 4 + count($emiPeriods) }}">
                                        <i class="fas fa-box-open"></i>
                                        Chưa có VPP nào. Bấm <b>Chọn từ danh mục phòng</b> hoặc
                                        <b>Thêm dòng ngoài danh mục</b>.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <template id="emiRowTplCategory">
                        @include('pages.estimate.VppEstimate.itemCreateRow', [
                            'index' => '',
                            'row' => ['source' => 'category'],
                            'periodCount' => 0,
                        ])
                    </template>
                    <template id="emiRowTplManual">
                        @include('pages.estimate.VppEstimate.itemCreateRow', [
                            'index' => '',
                            'row' => ['source' => 'manual'],
                            'periodCount' => 0,
                        ])
                    </template>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Huỷ</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu VPP</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var $modal = $('#itemCreateModal');
        var $form = $('#emiForm');
        var $table = $form.find('.emi-table');
        var $thead = $table.find('thead tr');
        var $tbody = $table.find('tbody');
        var $picker = $form.find('.emi-picker');
        var maxStock = $modal.data('max-stock') || {};

        function periodHeader(value) {
            return $(
                '<th class="emi-col-period"><div class="emi-period">' +
                '<input type="month" class="form-control" title="Tháng cần dùng">' +
                '<button type="button" class="btn btn-sm btn-outline-danger btn-emi-period-remove" title="Bỏ cột tháng">' +
                '<i class="fas fa-times"></i></button></div></th>'
            ).find('input').val(value || '').end();
        }

        function amountCell() {
            return $('<td class="emi-amount-cell"><input type="text" inputmode="decimal" ' +
                'class="form-control form-control-sm js-decimal text-right emi-amount" placeholder="0"></td>'
            );
        }

        function periodCount() {
            return $thead.find('.emi-col-period').length;
        }

        /* Đặt lại tên ô theo thứ tự: items[i][field], items[i][amounts][k], periods[k] */
        function reindex() {
            $thead.find('.emi-col-period input').each(function(k) {
                $(this).attr('name', 'periods[' + k + ']');
            });

            $tbody.find('.emi-row').each(function(i) {
                $(this).find('.emi-no').text(i + 1);
                $(this).find('[data-f]').each(function() {
                    $(this).attr('name', 'items[' + i + '][' + $(this).data('f') + ']');
                });
                $(this).find('.emi-amount').each(function(k) {
                    $(this).attr('name', 'items[' + i + '][amounts][' + k + ']');
                });
            });

            var rows = $tbody.find('.emi-row').length;
            $tbody.find('.emi-empty').toggle(rows === 0).find('td').attr('colspan', 4 + periodCount());
            $thead.find('.btn-emi-period-remove').prop('disabled', periodCount() <= 1);
            $table.css('min-width', (700 + periodCount() * 200) + 'px');
            $form.find('.emi-count').text(rows + ' dòng VPP · ' + periodCount() + ' tháng');
        }

        /**
         * Thêm một dòng vào bảng.
         * data.fields: source ('category' | 'manual'), category_id, material_name, unit_id...
         * data.label : { name, meta } - tên hiển thị của dòng danh mục
         */
        function addRow(data, $after) {
            data = data || {
                fields: {
                    source: 'manual'
                },
                amounts: []
            };

            var tpl = data.fields.source === 'category' ? '#emiRowTplCategory' : '#emiRowTplManual';
            var $row = $($(tpl).html().trim());

            for (var k = 0; k < periodCount(); k++) {
                $row.find('.emi-act').before(amountCell());
            }

            Object.keys(data.fields).forEach(function(f) {
                if (f !== 'source') $row.find('[data-f="' + f + '"]').val(data.fields[f]);
            });
            $row.find('.emi-amount').each(function(k) {
                $(this).val((data.amounts || [])[k] || '');
            });

            if (data.label) {
                $row.find('.emi-mat-name').text(data.label.name || '');
                $row.find('.emi-mat-meta').text(data.label.meta || '');
            }

            $after ? $after.after($row) : $tbody.find('.emi-empty').before($row);
            checkMaxStock($row);
            reindex();

            return $row;
        }

        function rowData($row) {
            var fields = {};
            $row.find('[data-f]').each(function() {
                fields[$(this).data('f')] = $(this).val();
            });

            return {
                fields: fields,
                label: {
                    name: $row.find('.emi-mat-name').text(),
                    meta: $row.find('.emi-mat-meta').text()
                },
                amounts: $row.find('.emi-amount').map(function() {
                    return $(this).val();
                }).get()
            };
        }

        /* Cảnh báo vượt ngưỡng tồn tối đa của phòng, tính riêng từng dòng danh mục */
        function checkMaxStock($row) {
            if (typeof wmsMaxStockWarn !== 'function') return;

            var $warn = $row.find('.js-max-stock-warn');
            var info = maxStock[$row.find('.emi-h-category').val()] || null;
            var unitId = $row.find('.emi-unit').val();

            if (!info || (info.unit_id && String(unitId) !== String(info.unit_id))) {
                wmsMaxStockWarn($warn, null, 0);
                return;
            }

            var total = 0;
            $row.find('.emi-amount').each(function() {
                var amount = parseFloat(($(this).val() || '').replace(/,/g, ''));
                if (amount > 0) total += amount;
            });

            wmsMaxStockWarn($warn, info, total);
        }

        /* ---------- Khung chọn từ danh mục phòng ---------- */
        function normalize(text) {
            return (text || '').toLowerCase().normalize('NFD')
                .replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd').trim();
        }

        function tableCategoryIds() {
            return $tbody.find('.emi-row-category .emi-h-category').map(function() {
                return $(this).val();
            }).get().filter(Boolean);
        }

        function refreshPicker() {
            var term = normalize($picker.find('.emi-picker-search').val());
            var lowOnly = $picker.find('.emi-picker-low-only').is(':checked');
            var added = tableCategoryIds();
            var visible = 0;

            $picker.find('.emi-pick-row').each(function() {
                var $r = $(this);
                var isAdded = added.indexOf(String($r.data('id'))) !== -1;
                var show = (!term || String($r.data('search')).indexOf(term) !== -1) &&
                    (!lowOnly || $r.data('low') == 1);

                $r.toggleClass('is-added', isAdded).find('.emi-pick-added').toggle(isAdded);
                if (isAdded) $r.find('.emi-pick').prop('checked', false);
                $r.find('.emi-pick').prop('disabled', isAdded);
                $r.toggleClass('is-checked', $r.find('.emi-pick').is(':checked'));
                $r.toggle(show);
                if (show) visible++;
            });

            $picker.find('.emi-pick-none').toggle(visible === 0 && $picker.find('.emi-pick-row').length > 0);

            var checked = $picker.find('.emi-pick:checked').length;
            $picker.find('.emi-pick-count').text('Đã chọn ' + checked + ' VPP');
            $picker.find('.btn-emi-pick-apply').prop('disabled', checked === 0);
            $picker.find('.emi-pick-all').prop('checked',
                checked > 0 && $picker.find('.emi-pick-row:visible .emi-pick:not(:disabled):not(:checked)')
                .length === 0);
        }

        function openPicker() {
            refreshPicker();
            $picker.slideDown(150, function() {
                $picker.find('.emi-picker-search').trigger('focus');
            });
        }

        function closePicker() {
            $picker.slideUp(150);
            $picker.find('.emi-pick').prop('checked', false);
        }

        $form.on('click', '.btn-emi-picker-toggle', function() {
            $picker.is(':visible') ? closePicker() : openPicker();
        });

        $picker.on('input', '.emi-picker-search', refreshPicker);
        $picker.on('change', '.emi-picker-low-only, .emi-pick', refreshPicker);

        // Bấm cả dòng cũng chọn / bỏ chọn
        $picker.on('click', '.emi-pick-row', function(e) {
            if ($(e.target).is('input')) return;

            var $check = $(this).find('.emi-pick');
            if ($check.prop('disabled')) return;

            $check.prop('checked', !$check.prop('checked'));
            refreshPicker();
        });

        $picker.on('change', '.emi-pick-all', function() {
            $picker.find('.emi-pick-row:visible .emi-pick:not(:disabled)').prop('checked', this
                .checked);
            refreshPicker();
        });

        $picker.on('click', '.btn-emi-pick-apply', function() {
            $picker.find('.emi-pick:checked').closest('.emi-pick-row').each(function() {
                addRow({
                    fields: {
                        source: 'category',
                        category_id: String($(this).data('id')),
                        unit_id: String($(this).data('unit-id') || '')
                    },
                    label: {
                        name: $(this).data('name'),
                        meta: $(this).data('meta')
                    },
                    amounts: []
                });
            });

            closePicker();
            $form.find('.emi-scroll').scrollTop($form.find('.emi-scroll')[0].scrollHeight);
        });

        /* ---------- Bảng dự trù ---------- */
        function resetTable() {
            var periods = $modal.data('default-periods') || [];

            $form.find('.emi-errors').hide().find('ul').empty();
            $picker.hide().find('.emi-pick, .emi-picker-low-only').prop('checked', false);
            $picker.find('.emi-picker-search').val('');
            $tbody.find('.emi-row').remove();
            $thead.find('.emi-col-period').remove();

            periods.forEach(function(period) {
                $thead.find('.emi-col-act').before(periodHeader(period));
            });

            reindex();
        }

        $(document).on('click', '.btn-est-item-create', function() {
            resetTable();
            // Đường chính là chọn trong danh mục phòng nên mở sẵn khung chọn
            if ($picker.find('.emi-pick-row').length) openPicker();
        });

        // "Thêm dòng" = VPP NGOÀI danh mục
        $form.on('click', '.btn-emi-add', function() {
            var $row = addRow();

            $form.find('.emi-scroll').scrollTop($form.find('.emi-scroll')[0].scrollHeight);
            $row.find('.emi-h-name').trigger('focus');
        });

        $form.on('click', '.btn-emi-copy', function() {
            var $row = $(this).closest('.emi-row');
            addRow(rowData($row), $row);
        });

        $form.on('click', '.btn-emi-remove', function() {
            $(this).closest('.emi-row').remove();
            reindex();
            if ($picker.is(':visible')) refreshPicker();
        });

        $form.on('click', '.btn-emi-period-add', function() {
            // Tháng kế tiếp của cột cuối cùng
            var last = $thead.find('.emi-col-period input').last().val();
            var next = '';

            if (last) {
                var parts = last.split('-');
                var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10), 1);
                next = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            }

            $thead.find('.emi-col-act').before(periodHeader(next));
            $tbody.find('.emi-row').each(function() {
                $(this).find('.emi-act').before(amountCell());
            });
            reindex();
        });

        $form.on('click', '.btn-emi-period-remove', function() {
            if (periodCount() <= 1) return;

            var k = $thead.find('.emi-col-period').index($(this).closest('.emi-col-period'));

            $(this).closest('.emi-col-period').remove();
            $tbody.find('.emi-row').each(function() {
                $(this).find('.emi-amount-cell').eq(k).remove();
                checkMaxStock($(this));
            });
            reindex();
        });

        $form.on('input change', '.emi-amount, .emi-unit', function() {
            checkMaxStock($(this).closest('.emi-row'));
        });

        $form.on('input change', '[data-f], .emi-amount, .emi-period input', function() {
            $(this).removeClass('is-invalid');
        });

        // Chưa có dòng nào thì không cho lưu
        $form.on('submit', function(e) {
            if (!$tbody.find('.emi-row').length) {
                e.preventDefault();
                $form.find('.emi-errors').show().find('ul')
                    .html('<li>Vui lòng thêm ít nhất một VPP vào bảng.</li>');
            }
        });

        // Dòng in sẵn từ server (khi validate lỗi)
        $tbody.find('.emi-row').each(function() {
            checkMaxStock($(this));
        });
        reindex();

        @if ($bag->any())
            $modal.modal('show');
        @endif
    });
</script>
