{{--
| HC-Kho VPP sửa số lượng MỘT VPP của phiếu mua hàng đang chờ kho kiểm tra - VppEstimateController::storeAdjust.
| Mỗi tháng một ô (amounts[id dòng số lượng]). Dữ liệu dòng đổ từ data-row của nút .btn-store-adjust.
--}}
@php $adjBag = $errors->getBag('storeAdjustErrors'); @endphp

<div class="modal fade md-modal" id="storeAdjustModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-warehouse"></i> Kho Sửa Số Lượng Theo Tồn</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <form action="{{ route($estRoute . 'storeAdjust') }}" method="POST">
                @csrf
                <input type="hidden" name="id" value="{{ old('id') }}">

                <div class="modal-body">
                    <div class="form-group">
                        <label>VPP</label>
                        <input type="text" class="form-control est-readonly sa-name" readonly>
                    </div>

                    <div class="form-group">
                        <label>Tồn Kho</label>
                        <input type="text" class="form-control est-readonly sa-stock" readonly>
                    </div>

                    <table class="table table-bordered table-sm mb-3">
                        <thead>
                            <tr>
                                <th style="width: 90px">Tháng</th>
                                <th class="text-right" style="width: 120px">HC Đề Xuất</th>
                                <th>Số Lượng Mua <span class="text-danger">*</span></th>
                                <th style="width: 80px">Đơn Vị</th>
                            </tr>
                        </thead>
                        <tbody class="sa-rows"></tbody>
                    </table>
                    @if ($adjBag->any())
                        <span class="md-error d-block mb-2">{{ $adjBag->first() }}</span>
                    @endif

                    <div class="form-group mb-0">
                        <label>Lý Do</label>
                        <input type="text" name="note" maxlength="255" class="form-control"
                            placeholder="Ví dụ: Kho còn 20, chỉ cần mua thêm 10" value="{{ old('note') }}">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Huỷ</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu số lượng</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var $modal = $('#storeAdjustModal');

        function esc(value) {
            return $('<div>').text(value == null ? '' : String(value)).html();
        }

        $(document).on('click', '.btn-store-adjust', function() {
            var row = $(this).data('row') || {};
            var html = '';

            (row.amounts || []).forEach(function(amount) {
                html += '<tr>'
                    + '<td class="align-middle">' + esc(amount.month) + '</td>'
                    + '<td class="align-middle text-right text-muted">' + esc(amount.proposed !== null ? amount.proposed : amount.amount) + '</td>'
                    + '<td><input type="number" step="any" min="0" required class="form-control form-control-sm text-right"'
                    + ' name="amounts[' + amount.id + ']" value="' + esc(amount.amount) + '"></td>'
                    + '<td class="align-middle">' + esc(amount.unit) + '</td>'
                    + '</tr>';
            });

            $modal.find('[name="id"]').val(row.id);
            $modal.find('.sa-name').val(row.name || '');
            $modal.find('.sa-stock').val(row.stock !== null && row.stock !== undefined ? row.stock : '—');
            $modal.find('.sa-rows').html(html);
            $modal.find('[name="note"]').val('');
            $modal.find('.md-error').remove();
            $modal.modal('show');
        });

        @if ($adjBag->any())
            // Lỗi validate: mở lại đúng dòng vừa sửa
            var $btn = $('.btn-store-adjust').filter(function() {
                return String(($(this).data('row') || {}).id) === @json((string) old('id'));
            });
            if ($btn.length) {
                $btn.first().trigger('click');
            }
        @endif
    });
</script>
