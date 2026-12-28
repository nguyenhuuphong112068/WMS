{{--
| Modal XÁC NHẬN KIỂM TRA một lô hoá chất đang "Chờ kiểm tra".
|
| Mở bằng nút .btn-imp-check ở tab "Chờ kiểm tra" (dataTable.blade.php), dữ liệu dòng
| truyền qua data-row. Đây là bước duy nhất đưa lô ra khỏi khu Biệt Trữ: bổ sung thông
| tin lần nhập đầu còn thiếu + định khu vị trí lưu trữ thật, sau đó lô mới được cộng
| vào tồn kho và mới được đề nghị / sử dụng.
|
| Vị trí lưu trữ thật nhập theo dòng, nhiều dòng = TÁCH LÔ - xem pages.import.shared.lotSplit.
--}}

@php $bag = $errors->getBag('checkErrors'); @endphp

<div class="modal fade md-modal" id="checkModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document" style="max-width: 900px;">
        <div class="modal-content">
            <form method="POST" action="{{ route($impRoute . 'confirmCheck') }}">
                @csrf
                <input type="hidden" name="id" value="{{ old('id') }}">
                {{-- Chỉ để danh sách vị trí / mô hình 3D cảnh báo chỗ cùng tầng với hoá chất tương kỵ --}}
                <input type="hidden" name="category_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-clipboard-check mr-2"></i>Xác nhận kiểm tra lô hoá chất</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">

                    <div class="imp-receive-info">
                        <div>
                            <label>Mã xuất nhập</label>
                            <div class="val cc-code">—</div>
                        </div>
                        <div>
                            <label>Hoá chất</label>
                            <div class="val cc-chem">—</div>
                        </div>
                        <div>
                            <label>Số lượng</label>
                            <div class="val cc-amount">—</div>
                        </div>
                        <div>
                            <label>Ngày nhập</label>
                            <div class="val cc-imported-date">—</div>
                        </div>
                        <div>
                            <label>Vị trí biệt trữ</label>
                            <div class="val cc-location">—</div>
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
                        <div class="form-group col-md-4">
                            <label>Số Lô</label>
                            <input type="text" name="batch_no" maxlength="100"
                                class="form-control {{ $bag->has('batch_no') ? 'is-invalid' : '' }}"
                                value="{{ old('batch_no') }}">
                            @if ($bag->has('batch_no'))
                                <span class="md-error">{{ $bag->first('batch_no') }}</span>
                            @endif
                        </div>
                        <div class="form-group col-md-4">
                            <label>Số Hoá Đơn</label>
                            <input type="text" name="invoice_number" maxlength="100"
                                class="form-control {{ $bag->has('invoice_number') ? 'is-invalid' : '' }}"
                                value="{{ old('invoice_number') }}">
                            @if ($bag->has('invoice_number'))
                                <span class="md-error">{{ $bag->first('invoice_number') }}</span>
                            @endif
                        </div>
                        <div class="form-group col-md-4">
                            <label>Ngày Hoá Đơn</label>
                            <input type="date" name="invoice_date"
                                class="form-control {{ $bag->has('invoice_date') ? 'is-invalid' : '' }}"
                                value="{{ old('invoice_date') }}">
                            @if ($bag->has('invoice_date'))
                                <span class="md-error">{{ $bag->first('invoice_date') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Hạn Sử Dụng</label>
                            <input type="date" name="expired_date"
                                class="form-control {{ $bag->has('expired_date') ? 'is-invalid' : '' }}"
                                value="{{ old('expired_date') }}">
                            @if ($bag->has('expired_date'))
                                <span class="md-error">{{ $bag->first('expired_date') }}</span>
                            @endif
                        </div>
                        <div class="form-group col-md-8">
                            <label>Nhà Cung Cấp</label>
                            <select name="supplier_id"
                                class="form-control imp-select {{ $bag->has('supplier_id') ? 'is-invalid' : '' }}">
                                <option value="">-- Chọn nhà cung cấp --</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}"
                                        {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                        {{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            @if ($bag->has('supplier_id'))
                                <span class="md-error">{{ $bag->first('supplier_id') }}</span>
                            @endif
                        </div>
                    </div>

                    @include('pages.import.shared.lotSplit', ['lookupUrl' => route('pages.category.lookup.locations', ['type' => 'all'])])
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Huỷ</button>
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
            // Select2 chỉ vẽ lại khi có sự kiện change, .val() thôi là chưa đủ
            $form.find('[name="supplier_id"]').val(row.supplier_id || '').trigger('change');
            $form.find('[name="category_id"]').val(row.category_id || '');
            impSplit.reset({
                code: row.code,
                total: row.amount,
                unit: row.unit,
                defaults: row.default_locations,
                current: row.location
            });

            $('#checkModal .cc-code').text(row.code || '—');
            $('#checkModal .cc-chem').text(row.chem_name || '—');
            $('#checkModal .cc-amount').text(row.amount_label || '—');
            $('#checkModal .cc-imported-date').text(row.imported_date_label || '—');
            $('#checkModal .cc-location').text(row.location_label || '—');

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

        /* Gửi ngầm (AJAX): lỗi 422 hiện ngay dưới từng ô, modal vẫn mở để sửa; lưu xong thì tải lại trang */
        function checkAlert(message) {
            Swal.fire({
                title: 'Không thực hiện được',
                text: message || 'Có lỗi xảy ra, vui lòng thử lại.',
                icon: 'error',
                confirmButtonColor: '#2E7BC4',
                confirmButtonText: 'Đã hiểu'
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
            var saved = false;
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

                // Trang tự tải lại (câu báo thành công nằm trong flash của server); giữ nút khoá tới khi tải xong
                saved = true;
                window.location.reload();
            }).fail(function(xhr) {
                var res = xhr.responseJSON || {};

                if (xhr.status === 422 && res.errors) {
                    var unplaced = [];

                    $.each(res.errors, function(name, messages) {
                        if (!impSplit.fieldError($form, name, messages[0])) unplaced.push(messages[0]);
                    });

                    if (unplaced.length) checkAlert(unplaced.join('\n'));
                    $form.find('.is-invalid').first().trigger('focus');
                    return;
                }

                checkAlert(xhr.status === 419
                    ? 'Phiên làm việc đã hết hạn, vui lòng tải lại trang rồi thao tác lại.'
                    : res.message);
            }).always(function() {
                if (!saved) $btn.prop('disabled', false).html(btnHtml);
            });
        });

        @if ($bag->any())
            $(function() {
                $('#checkModal').modal('show');
            });
        @endif
    });
</script>
