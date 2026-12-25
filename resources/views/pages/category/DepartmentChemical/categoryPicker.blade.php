{{--
| DANH MỤC - HOÁ CHẤT | Bảng chọn "Hoá Chất" từ Danh Mục Hoá Chất Công Ty
|
| Mở từ nút ".dcc-pick-category" trong modal "Khai Hoá Chất Cho Phòng" (data-target-form="#dcCreateModal").
| Lọc rồi TICK CHỌN NHIỀU, bấm "Thêm vào bảng" là gửi sự kiện cbt:add [{id, name, meta, unit, shelf}] về
| modal đó - mỗi hoá chất một dòng (xem category/shared/deptBatch). Mã đã có trong bảng thì khoá ô tick.
|
| $categories: DepartmentChemical::categoryOptions() - hoá chất đã duyệt mà phòng CHƯA khai, khớp với ô
| tìm nhanh. $unitsInUse: đơn vị phòng khác đang dùng (đơn vị gợi ý). $classificationCodes /
| $classificationLabels: nhóm NĐ 24/2026 theo mã danh mục. Khung lọc cnp-* dùng CSS của chemNamePicker.
| Cùng khuôn với DepartmentMaterial/categoryPicker.
--}}

@php
    $dccManufacturers = collect($categories)
        ->map(fn($c) => $c->manufacturer_short_name ?: $c->manufacturer_name)
        ->filter()->unique()->sort()->values();
@endphp

<div class="modal fade md-modal" id="dcCategoryPickerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-flask mr-2"></i> Chọn Hoá Chất Từ Danh Mục Công Ty
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <p class="md-hint">
                    <i class="fas fa-info-circle mr-1"></i>
                    Chỉ hiện hoá chất đã duyệt trong danh mục chung và <b>phòng chưa khai</b>. Tick chọn
                    nhiều hoá chất rồi bấm <b>Thêm vào bảng</b>, mỗi hoá chất thành một dòng.
                </p>

                <div class="cnp-filters">
                    <div class="cnp-field cnp-field-search">
                        <label><i class="fas fa-search mr-1 text-primary"></i> Tìm kiếm</label>
                        <input type="text" class="form-control" id="dccSearch"
                            placeholder="Mã, tên hoá chất, số CAS, nhà sản xuất...">
                    </div>
                    <div class="cnp-field cnp-field-mfr">
                        <label><i class="fas fa-industry mr-1 text-primary"></i> Nhà sản xuất</label>
                        <select class="form-control" id="dccManufacturer">
                            <option value="">Tất cả</option>
                            @foreach ($dccManufacturers as $manufacturer)
                                <option value="{{ $manufacturer }}">{{ $manufacturer }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="cnp-field cnp-field-class">
                        <label><i class="fas fa-filter mr-1 text-primary"></i> Nhóm NĐ 24/2026</label>
                        <select class="form-control" id="dccClassFilter" multiple data-placeholder="Tất cả">
                            <option value="none">Chưa phân loại</option>
                            @foreach ($classificationLabels as $code => $name)
                                <option value="{{ $code }}">{{ $code }} — {{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    {{-- Dòng chỉ lấy ở lần mở đầu (data-deferred="lazy") - pages/shared/deferredRows --}}
                    <table id="dcCategoryPickerTable" class="table table-bordered table-hover w-100" data-deferred="lazy">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 44px">
                                    <input type="checkbox" class="dcc-pick-all" title="Chọn tất cả dòng đang hiện">
                                </th>
                                <th class="text-center" style="width: 52px">STT</th>
                                <th style="width: 100px">Mã Hoá Chất</th>
                                <th>Tên Hoá Chất</th>
                                <th style="width: 150px">Nhà Sản Xuất</th>
                                <th style="width: 130px">Số CAS</th>
                                <th style="width: 180px">Điều Kiện Bảo Quản</th>
                                <th style="width: 170px">Phân Loại</th>
                            </tr>
                        </thead>
                        <tbody>
                            @deferredRows('dcCategoryPickerTable')
                            @forelse ($categories as $category)
                                @php
                                    $dccCodes = $classificationCodes[$category->id] ?? [];
                                    $dccManufacturer = $category->manufacturer_short_name ?: $category->manufacturer_name;
                                @endphp
                                <tr class="dcc-row" data-classification="{{ implode(' ', $dccCodes) }}"
                                    data-manufacturer="{{ $dccManufacturer }}" data-id="{{ $category->id }}"
                                    data-name="{{ $category->chem_name }}"
                                    data-meta="{{ implode(' · ', array_filter([$category->code, $dccManufacturer])) }}"
                                    data-unit="{{ collect($unitsInUse[$category->id] ?? [])->first()->unit_id ?? '' }}"
                                    data-shelf="{{ $category->shelf_life_months ?: '' }}">
                                    <td class="text-center"><input type="checkbox" class="dcc-pick"></td>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="text-nowrap">{{ $category->code ?: '—' }}</td>
                                    <td class="font-weight-bold">
                                        {{ $category->chem_name ?: '—' }}
                                        <span class="badge badge-secondary dcc-added" style="display: none">Đã có trong bảng</span>
                                    </td>
                                    <td class="md-sub">
                                        <span title="{{ $category->manufacturer_name }}">{{ $dccManufacturer ?: '—' }}</span>
                                    </td>
                                    <td class="md-sub">{{ $category->cas_no ?: '—' }}</td>
                                    <td class="md-sub">{{ $category->storage_condition_name ?: '—' }}</td>
                                    <td>
                                        @if ($dccCodes)
                                            <div class="cat-chips">
                                                @foreach ($dccCodes as $code)
                                                    <span class="cat-chip {{ \App\Support\ChemicalClassification::toneOfCode($code) }}"
                                                        title="{{ $classificationLabels[$code] ?? $code }}">{{ $code }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="md-empty">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center md-empty py-3">
                                        Phòng đã khai hết hoá chất trong danh mục chung.
                                    </td>
                                </tr>
                            @endforelse
                            @enddeferredRows
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer">
                <span class="dcc-pick-count mr-auto">Đã chọn 0 hoá chất</span>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary dcc-pick-apply" disabled>
                    <i class="fas fa-arrow-down mr-1"></i> Thêm vào bảng
                </button>
            </div>
        </div>
    </div>
</div>

@once
    <style>
        #dcCategoryPickerModal .modal-dialog {
            max-width: 90vw;
            width: 90vw;
        }

        #dcCategoryPickerModal .modal-content {
            height: 90vh;
        }

        .cnp-field-mfr {
            flex: 0 1 220px;
        }

        .cnp-field-class {
            flex: 1 1 360px;
        }

        .cnp-field-class .select2-container {
            width: 100% !important;
        }

        #dcCategoryPickerTable tbody td {
            font-size: 0.86rem;
            vertical-align: middle;
        }

        #dcCategoryPickerTable tbody tr.dcc-row {
            cursor: pointer;
        }

        #dcCategoryPickerModal .dcc-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var pickerTargetForm = null; // form (#dcCreateModal) đang chờ nhận hoá chất
            var dccTable = null;

            $('#dccClassFilter').select2({
                theme: 'bootstrap4',
                placeholder: 'Tất cả',
                closeOnSelect: false,
                allowClear: true,
                width: '100%',
                dropdownParent: $('#dcCategoryPickerModal')
            });

            /* Lọc theo Nhà sản xuất VÀ nhóm phân loại (chọn nhiều nhóm = HOẶC) */
            $.fn.dataTable.ext.search.push(function(settings, data, index) {
                if (settings.nTable.id !== 'dcCategoryPickerTable') return true;

                var $tr = $(settings.aoData[index].nTr);
                var manufacturer = $('#dccManufacturer').val();
                if (manufacturer && $tr.attr('data-manufacturer') !== manufacturer) return false;

                var want = $('#dccClassFilter').val() || [];
                if (!want.length) return true;

                var codes = ($tr.attr('data-classification') || '').split(' ').filter(Boolean);

                return want.some(function(value) {
                    return value === 'none' ? !codes.length : codes.indexOf(value) !== -1;
                });
            });

            function initDccTable() {
                if (dccTable) {
                    dccTable.columns.adjust();
                    return;
                }

                if (!$.fn.dataTable.isDataTable('#dcCategoryPickerTable')) {
                    dccTable = $('#dcCategoryPickerTable').DataTable({
                        paging: true,
                        pageLength: 10,
                        lengthChange: false,
                        info: true,
                        autoWidth: false,
                        ordering: false,
                        dom: 'rt<"dcc-foot"ip>',
                        language: {
                            info: 'Hiển thị _START_–_END_ / _TOTAL_ hoá chất',
                            infoEmpty: 'Không có hoá chất',
                            infoFiltered: '(lọc từ _MAX_)',
                            zeroRecords: 'Không tìm thấy hoá chất phù hợp',
                            paginate: {
                                previous: 'Trước',
                                next: 'Sau'
                            }
                        }
                    });
                }

                $('#dccSearch').off('keyup').on('keyup', function() {
                    dccTable.search(this.value).draw();
                });

                $('#dccManufacturer, #dccClassFilter').off('change').on('change', function() {
                    dccTable.draw();
                });
            }

            // Bảng nằm trong modal ẩn -> khởi tạo khi modal hiện ra để cột không bị tính sai.
            // Dòng chưa về (lần mở đầu) thì chờ fillLazy() khởi tạo sau.
            $('#dcCategoryPickerModal').on('shown.bs.modal', function() {
                if (mdDeferred.loaded('#dcCategoryPickerTable')) initDccTable();
            });

            /* Mọi dòng của bảng chọn, kể cả dòng ở trang DataTables đang ẩn */
            function allRows() {
                return dccTable ? $(dccTable.rows().nodes()) : $('#dcCategoryPickerTable tbody tr.dcc-row');
            }

            function refreshCount() {
                var count = allRows().find('.dcc-pick:checked').length;

                $('#dcCategoryPickerModal .dcc-pick-count').text('Đã chọn ' + count + ' hoá chất');
                $('#dcCategoryPickerModal .dcc-pick-apply').prop('disabled', count === 0);
            }

            /* ---------- Mở bảng chọn từ nút trong modal Khai Hoá Chất Cho Phòng ---------- */
            $(document).on('click', '.dcc-pick-category', function() {
                pickerTargetForm = $($(this).data('target-form') || '#dcCreateModal');

                // Hoá chất đã có dòng trong bảng của modal đích thì khoá ô tick
                var added = {};
                pickerTargetForm.find('.cbt-category').each(function() {
                    added[this.value] = true;
                });

                $('#dcCategoryPickerModal .dcc-pick-all').prop('checked', false);
                refreshCount();
                $('#dcCategoryPickerModal').modal('show');

                // Danh mục chung (hàng nghìn dòng) chỉ lấy ở lần mở đầu - pages/shared/deferredRows
                mdDeferred.fillLazy('#dcCategoryPickerTable', function() {
                    initDccTable();

                    allRows().each(function() {
                        var isAdded = !!added[String($(this).data('id'))];

                        $(this).find('.dcc-pick').prop({
                            checked: false,
                            disabled: isAdded
                        });
                        $(this).find('.dcc-added').toggle(isAdded);
                    });

                    refreshCount();
                }, 'Đang tải danh mục hoá chất...');
            });

            /* ---------- Tick chọn: bấm vào dòng cũng tick ---------- */
            $(document).on('click', '#dcCategoryPickerTable tbody tr.dcc-row', function(event) {
                if ($(event.target).is('input, a, button')) return;

                var $check = $(this).find('.dcc-pick');
                if (!$check.prop('disabled')) $check.prop('checked', !$check.prop('checked'));
                refreshCount();
            });

            $(document).on('change', '#dcCategoryPickerTable .dcc-pick', refreshCount);

            /* Tick đầu cột: chọn / bỏ mọi dòng đang hiện theo bộ lọc (mọi trang) */
            $(document).on('change', '#dcCategoryPickerModal .dcc-pick-all', function() {
                var rows = dccTable ? $(dccTable.rows({
                    search: 'applied'
                }).nodes()) : allRows();

                rows.find('.dcc-pick:not(:disabled)').prop('checked', this.checked);
                refreshCount();
            });

            /* ---------- Thêm các hoá chất đã tick vào bảng của modal đích ---------- */
            $(document).on('click', '#dcCategoryPickerModal .dcc-pick-apply', function() {
                if (!pickerTargetForm || !pickerTargetForm.length) return;

                var list = allRows().filter(function() {
                    return $(this).find('.dcc-pick').is(':checked');
                }).map(function() {
                    return {
                        id: String($(this).data('id')),
                        name: String($(this).attr('data-name') || ''),
                        meta: String($(this).attr('data-meta') || ''),
                        unit: String($(this).attr('data-unit') || ''),
                        shelf: String($(this).attr('data-shelf') || '')
                    };
                }).get();

                pickerTargetForm.trigger('cbt:add', [list]);
                $('#dcCategoryPickerModal').modal('hide');
            });

            /* ---------- Modal chọn xếp chồng lên modal Khai Hoá Chất Cho Phòng ---------- */
            $('#dcCategoryPickerModal').on('show.bs.modal', function() {
                $(this).css('z-index', 1075);
                setTimeout(function() {
                    $('.modal-backdrop').last().css('z-index', 1070);
                }, 0);
            });

            $('#dcCategoryPickerModal').on('hidden.bs.modal', function() {
                // Bootstrap gỡ .modal-open khi đóng modal con -> trả lại cho modal cha còn mở
                if ($('.modal:visible').length) $(document.body).addClass('modal-open');
            });
        });
    </script>
@endonce
