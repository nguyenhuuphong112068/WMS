@php
    $bag = $errors->getBag('dcUpdateErrors');

    // Xem chú thích ở create.blade.php: old() dùng chung cho cả 4 form của trang 2 tab.
    $old = fn ($key, $default = null) => $bag->any() ? old($key, $default) : $default;
@endphp

<div class="modal fade md-modal" id="dcUpdateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="{{ $mdIcon }}"></i> Sửa Cấu Hình Hoá Chất Của Phòng</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <form action="{{ route($mdRoute . 'update') }}" method="POST">
                @csrf
                <input type="hidden" name="id" value="{{ $old('id') }}">
                {{-- Chỉ phục vụ khung cảnh báo tương kỵ ở client; controller đọc lại từ dòng đang sửa --}}
                <input type="hidden" name="category_id" value="{{ $old('category_id') }}">
                <input type="hidden" name="original_location_ids" value="{{ $old('original_location_ids') }}">

                <div class="modal-body">

                    {{-- Hoá chất là khoá của dòng nên chỉ đọc: khai nhầm thì khoá dòng cũ, khai dòng mới --}}
                    <div class="form-group">
                        <label>Hoá Chất</label>
                        <input type="text" class="form-control md-readonly dc-chem-view" readonly>
                        <small class="md-sub">Không đổi được hoá chất của một dòng đã khai. Nếu khai nhầm, hãy
                            <b>khoá</b> dòng này rồi khai dòng mới để giữ lại vết.</small>
                    </div>

                    {{-- Đơn vị tính là của RIÊNG PHÒNG: danh mục chung không còn khai đơn vị --}}
                    <div class="form-group">
                        <label>Đơn Vị Tính <span class="text-danger">*</span></label>
                        <select name="unit_id"
                            class="form-control cat-select dc-unit {{ $bag->has('unit_id') ? 'is-invalid' : '' }}"
                            required>
                            <option value="">-- Chọn đơn vị tính --</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" data-short="{{ $unit->short_name }}"
                                    data-group="{{ $unit->unit_group }}"
                                    {{ $old('unit_id') == $unit->id ? 'selected' : '' }}>
                                    {{ $unit->short_name }} - {{ $unit->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($bag->has('unit_id'))
                            <span class="md-error">{{ $bag->first('unit_id') }}</span>
                        @endif
                        <small class="md-sub">Đổi đơn vị chỉ đổi cách khai từ nay về sau, số liệu các phiếu đã
                            lưu giữ nguyên.</small>
                    </div>

                    {{-- Chỉ hiện khi đơn vị của phòng thuộc nhóm đếm / bao bì: cần con số này để
                         quy tồn ra kg lúc đối chiếu Ngưỡng Tồn Trữ PL IV. --}}
                    <div class="form-group dc-packweight" style="display: none">
                        <label>Khối Lượng Quy Đổi</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">1 <b class="dc-unit-hint mx-1">đơn vị</b> =</span>
                            </div>
                            <input type="text" inputmode="decimal" name="pack_weight_kg" min="0"
                                class="form-control js-decimal {{ $bag->has('pack_weight_kg') ? 'is-invalid' : '' }}"
                                value="{{ $old('pack_weight_kg') }}" placeholder="Ví dụ: 25">
                            <div class="input-group-append">
                                <span class="input-group-text">kg</span>
                            </div>
                        </div>
                        @if ($bag->has('pack_weight_kg'))
                            <span class="md-error">{{ $bag->first('pack_weight_kg') }}</span>
                        @endif
                        <small class="md-sub">Khối lượng hoá chất (kg) chứa trong 1 đơn vị đếm. Để trống nếu chưa
                            cần đối chiếu Ngưỡng Tồn Trữ PL IV.</small>
                    </div>

                    @include('pages.category.shared.unitConversion', [
                        'prefix' => 'dc',
                        'bag' => $bag,
                        'unitsInUse' => $unitsInUse,
                        'conversions' => $conversions,
                        'label' => 'hoá chất',
                    ])

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Hạn Dùng Nội Bộ (tháng)</label>
                            <input type="number" name="shelf_life_months" min="1" max="1200" step="1"
                                class="form-control {{ $bag->has('shelf_life_months') ? 'is-invalid' : '' }}"
                                value="{{ $old('shelf_life_months') }}" placeholder="Để trống = theo danh mục">
                            @if ($bag->has('shelf_life_months'))
                                <span class="md-error">{{ $bag->first('shelf_life_months') }}</span>
                            @endif
                            <small class="md-sub dc-shelf-hint">Để trống thì lấy hạn dùng mặc định của danh mục.</small>
                        </div>

                        <div class="form-group col-md-6">
                            <label>Ngưỡng Tồn Tối Thiểu</label>
                            <input type="text" inputmode="decimal" name="min_stock" min="0"
                                class="form-control js-decimal {{ $bag->has('min_stock') ? 'is-invalid' : '' }}"
                                value="{{ $old('min_stock') }}" placeholder="Để trống = cảnh báo theo tỉ lệ 20%">
                            @if ($bag->has('min_stock'))
                                <span class="md-error">{{ $bag->first('min_stock') }}</span>
                            @endif
                            <small class="md-sub">Theo <b class="dc-unit-hint">đơn vị</b> đã chọn ở trên.</small>
                        </div>

                        <div class="form-group col-md-6">
                            <label>Ngưỡng Tồn Tối Đa</label>
                            <input type="text" inputmode="decimal" name="max_stock" min="0"
                                class="form-control js-decimal {{ $bag->has('max_stock') ? 'is-invalid' : '' }}"
                                value="{{ $old('max_stock') }}" placeholder="Để trống nếu không đặt trần tồn">
                            @if ($bag->has('max_stock'))
                                <span class="md-error">{{ $bag->first('max_stock') }}</span>
                            @endif
                            <small class="md-sub">Tồn vượt mức này thì màn Nhập và Mua Hàng cảnh báo trữ quá nhiều.
                                Theo <b class="dc-unit-hint">đơn vị</b> đã chọn ở trên.</small>
                        </div>

                        <div class="form-group col-md-6">
                            <label>Điều Kiện Bảo Quản</label>
                            <select name="storage_condition_id"
                                class="form-control cat-select {{ $bag->has('storage_condition_id') ? 'is-invalid' : '' }}">
                                <option value="">-- Theo danh mục --</option>
                                @foreach ($storageConditions as $condition)
                                    <option value="{{ $condition->id }}"
                                        {{ $old('storage_condition_id') == $condition->id ? 'selected' : '' }}>
                                        {{ $condition->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($bag->has('storage_condition_id'))
                                <span class="md-error">{{ $bag->first('storage_condition_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-12">
                            <div class="d-flex align-items-center justify-content-between">
                                <label>Định Khu</label>
                                <button type="button" class="btn btn-sm btn-outline-primary mb-2" data-toggle="modal"
                                    data-target="#storageChartModal">
                                    <i class="fas fa-th mr-1"></i> Sơ đồ tương kỵ
                                </button>
                            </div>
                            {{-- Một hoặc nhiều định khu (thứ tự chọn = thứ tự điền sẵn lúc kiểm tra lô) --}}
                            @php
                                $dcOldLocations = array_map('strval', (array) $old('default_location_ids', []));
                                $dcLocationErrors = collect($bag->getMessages())
                                    ->filter(fn ($m, $key) => str_starts_with($key, 'default_location_ids'))
                                    ->flatten();
                            @endphp
                            <select name="default_location_ids[]" multiple data-zone-filter data-loc3d
                                data-lookup-url="{{ route('pages.category.lookup.locations', ['type' => 'chemical']) }}"
                                class="form-control cat-select {{ $dcLocationErrors->isNotEmpty() ? 'is-invalid' : '' }}">
                                <option value="">-- Bấm để chọn một hoặc nhiều định khu --</option>
                                @foreach ($dcOldLocations as $locationId)
                                    @php $location = $locations->firstWhere('id', (int) $locationId); @endphp
                                    @if ($location)
                                        <option value="{{ $location->id }}" data-zone="{{ $location->zone_type ?? '' }}" selected>
                                            {{ \App\Support\CategoryLookup::locationLabel($location) }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @if ($dcLocationErrors->isNotEmpty())
                                <span class="md-error">{{ $dcLocationErrors->first() }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Kết quả đối chiếu tương kỵ (Sơ đồ lưu trữ GHS), JS đổ vào khi chọn định khu --}}
                    <div class="dc-compat mb-3" hidden></div>

                    <div class="form-group">
                        <label>Ghi Chú</label>
                        <textarea name="note" rows="2"
                            class="form-control {{ $bag->has('note') ? 'is-invalid' : '' }}">{{ $old('note') }}</textarea>
                        @if ($bag->has('note'))
                            <span class="md-error">{{ $bag->first('note') }}</span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label>Lý Do Điều Chỉnh <span class="text-danger">*</span></label>
                        <textarea name="change_reason" rows="2" maxlength="500" required
                            class="form-control {{ $bag->has('change_reason') ? 'is-invalid' : '' }}"
                            placeholder="Nêu rõ lý do sửa bản ghi này">{{ old('change_reason') }}</textarea>
                        @if ($bag->has('change_reason'))
                            <span class="md-error">{{ $bag->first('change_reason') }}</span>
                        @endif
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Huỷ</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        /* ---------- Ô chỉ đọc + dòng nhắc mặc định, đổ theo dòng đang sửa ---------- */
        $(document).on('click', '.btn-md-edit[data-modal="#dcUpdateModal"]', function() {
            var row = $(this).data('row') || {};
            var $form = $('#dcUpdateModal').find('form');

            $form.find('.dc-chem-view').val(
                (row.category_code || '') + ' - ' + (row.chem_name || ''));

            // Hoá chất + các định khu đang lưu (id cách nhau dấu phẩy): khung cảnh báo tương kỵ phân biệt "chỗ cũ" với "đặt mới"
            $form.find('[name="category_id"]').val(row.category_id || '');
            $form.find('[name="original_location_ids"]').val((row.default_location_ids || []).join(','));

            $form.find('.dc-shelf-hint').text(row.category_shelf_life_months ?
                'Để trống thì lấy mặc định của danh mục: ' + row.category_shelf_life_months + ' tháng.' :
                'Danh mục cũng chưa khai hạn dùng, để trống thì mã nhập sẽ không xác định được hạn nội bộ.');

            $form.find('[name="pack_weight_kg"]').val(
                row.pack_weight_kg === undefined || row.pack_weight_kg === null ? '' : row.pack_weight_kg);

            // Select2 chỉ vẽ lại khi có sự kiện change, .val() thôi là chưa đủ
            $form.find('.cat-select').each(function() {
                catSetSelectValue($(this), row);
            });

            // Lý do điều chỉnh phải nhập lại mỗi lần sửa
            $form.find('[name="change_reason"]').val('');
        });

        /* ---------- Ô "Khối lượng quy đổi" chỉ dùng cho đơn vị nhóm đếm / bao bì ---------- */
        function dcTogglePackWeight($unitSelect) {
            var isCount = $unitSelect.find('option:selected').data('group') === 'count';
            var $box = $unitSelect.closest('form').find('.dc-packweight');

            $box.toggle(isCount);

            if (!isCount) {
                $box.find('[name="pack_weight_kg"]').val('');
            }
        }

        /* ---------- Modal Thêm mới: nhắc mặc định theo hoá chất đang chọn ---------- */
        $(document).on('change', '.dc-category', function() {
            var defaults = $(this).data('defaults') || {};
            var picked = defaults[$(this).val()];
            var $form = $(this).closest('form');

            $form.find('.dc-shelf-hint').text(!picked ? 'Để trống thì lấy hạn dùng mặc định của danh mục.' :
                picked.shelf_life_months ?
                'Để trống thì lấy mặc định của danh mục: ' + picked.shelf_life_months + ' tháng.' :
                'Danh mục cũng chưa khai hạn dùng, để trống thì mã nhập sẽ không xác định được hạn nội bộ.');
        });

        /* ---------- Dòng nhắc "ngưỡng tồn theo đơn vị nào" chạy theo ô Đơn Vị Tính ---------- */
        $(document).on('change', '.dc-unit', function() {
            var short = $(this).find('option:selected').data('short');

            $(this).closest('form').find('.dc-unit-hint').text(short || 'đơn vị');
            dcTogglePackWeight($(this));
        });

        // Form mở sẵn sau khi báo lỗi validate: dựng lại đúng trạng thái ẩn / hiện
        $('.dc-unit').each(function() {
            dcTogglePackWeight($(this));
        });
    });
</script>

@if ($bag->any())
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $('#dcUpdateModal').modal('show');
        });
    </script>
@endif
