{{--
| Ô "Code NSX" (bắt buộc) của modal Nhập / Điều chỉnh phiếu nhập hoá chất.
|
| Chỉ chọn trong các Code nhà sản xuất đã khai báo Cổng TTQG ở Danh Mục Hoá Chất Công Ty
| (App\Support\ChemicalPortalDeclaration) của đúng hoá chất đang chọn - danh sách dựng lại mỗi khi
| đổi hoá chất. Phiếu đang điều chỉnh giữ được Code đang lưu (hidden original_manufacturer_code)
| dù Code đó đã bị sửa ở danh mục. Kiểm tra lại phía server: ChemicalImportController::manufacturerCodeRule().
|
| Biến vào: $bag (error bag của modal), $portalCodes [category_id => [code, ...]].
--}}
<label>Code NSX <span class="text-danger">*</span></label>
<select name="manufacturer_code" class="form-control imp-select imp-portal-code {{ $bag->has('manufacturer_code') ? 'is-invalid' : '' }}" required>
    <option value=""></option>
    @if (old('manufacturer_code'))
        <option value="{{ old('manufacturer_code') }}" selected>{{ old('manufacturer_code') }}</option>
    @endif
</select>
@if ($bag->has('manufacturer_code'))
    <span class="md-error d-block mt-1">{{ $bag->first('manufacturer_code') }}</span>
@endif
<div class="text-danger small mt-1 imp-portal-empty" style="display: none;">
    <i class="fas fa-triangle-exclamation mr-1"></i>
    Hoá chất chưa khai báo Code NSX ở Danh Mục Hoá Chất Công Ty nên chưa lưu được.
</div>

@once
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var portalCodes = {!! json_encode((object) ($portalCodes ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};

            function sameCode(a, b) {
                return String(a || '').trim().toLowerCase() === String(b || '').trim().toLowerCase();
            }

            /* Dựng lại danh sách Code NSX theo hoá chất đang chọn; keep = giá trị muốn giữ (nếu còn hợp lệ) */
            function fillPortalCodes($form, keep) {
                var $code = $form.find('select.imp-portal-code');
                if (!$code.length) return;

                var categoryId = String($form.find('select[name="category_id"]').val() || '');
                var codes = categoryId ? (portalCodes[categoryId] || []) : [];
                var value = keep !== undefined ? keep : ($code.val() || '');

                // Phiếu đang điều chỉnh: Code đang lưu vẫn chọn lại được khi chưa đổi hoá chất
                var originalCategory = String($form.find('[name="original_category_id"]').val() || '');
                var originalCode = String($form.find('[name="original_manufacturer_code"]').val() || '').trim();

                $code.empty().append(new Option('', '', false, false));
                codes.forEach(function(code) {
                    $code.append(new Option(code, code, false, false));
                });

                if (originalCode && originalCategory === categoryId && !codes.some(function(c) { return sameCode(c, originalCode); })) {
                    $code.append(new Option(originalCode + ' (đang lưu)', originalCode, false, false));
                }

                var selected = '';
                $code.find('option').each(function() {
                    if (this.value && sameCode(this.value, value)) selected = this.value;
                });

                // Một Code duy nhất thì chọn sẵn
                if (!selected && codes.length === 1) selected = codes[0];

                $code.val(selected).trigger('change.select2');
                $form.find('.imp-portal-empty').toggle(!!categoryId && $code.find('option').length <= 1);
            }

            $(document).on('change', '.md-modal select[name="category_id"]', function() {
                fillPortalCodes($(this).closest('form'));
            });

            // Mở modal Điều chỉnh: chạy sau phần đổ dữ liệu chung (assets) để giữ đúng Code của phiếu
            $(document).on('click', '.btn-md-edit', function() {
                var row = $(this).data('row') || {};
                var $form = $('#updateModal').find('form');

                $form.find('[name="original_manufacturer_code"]').val(row.manufacturer_code || '');
                setTimeout(function() {
                    fillPortalCodes($form, row.manufacturer_code || '');
                }, 0);
            });

            // Mở lại sau lỗi validate: dựng danh sách theo hoá chất đã chọn, giữ Code đã chọn
            $('.md-modal select.imp-portal-code').each(function() {
                var $form = $(this).closest('form');
                fillPortalCodes($form, $(this).val() || '');
            });
        });
    </script>
@endonce
