{{--
| Lập phiếu mua hàng VPP từ các VPP tick chọn ở tab "Tổng hợp đề nghị" (summaryTable) -
| VppEstimateController::summaryEstimateStore. Hai lựa chọn:
|   - Lập phiếu mới            : kỳ mua hàng + ghi chú.
|   - Thêm vào phiếu nháp có sẵn: chọn phiếu Nháp / Bị từ chối của phòng ($summaryDrafts), tháng cần theo kỳ của phiếu đó.
| Mỗi VPP chọn thành một dòng; số lượng mặc định = Cần mua (Cần mua = 0 thì để trống cho người lập tự nhập).
| Bảng dòng dựng bằng JS (window.vsumOpenCreate) từ data-row của các dòng đã chọn.
--}}
@php $vsDrafts = $summaryDrafts ?? collect(); @endphp

<div class="modal fade md-modal" id="summaryEstimateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-xl vse-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-cart-plus"></i> Lập Phiếu Mua Hàng Từ Tổng Hợp Đề Nghị</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <form action="{{ route($estRoute . 'summaryEstimateStore') }}" method="POST" id="summaryEstimateForm">
                @csrf
                <input type="hidden" name="summary_from">
                <input type="hidden" name="summary_to">
                <input type="hidden" name="month" value="{{ (int) $summaryMonth->format('m') }}">
                <input type="hidden" name="year" value="{{ (int) $summaryMonth->format('Y') }}">

                <div class="modal-body">
                    {{-- Hai lựa chọn: lập phiếu mới / thêm vào phiếu nháp có sẵn --}}
                    <div class="vse-targets">
                        <label class="vse-target is-active">
                            <input type="radio" name="target" value="new" checked>
                            <span class="vse-target-icon"><i class="fas fa-file-medical"></i></span>
                            <span class="vse-target-text">
                                <b>Lập phiếu mới</b>
                                <small>Tạo một phiếu mua hàng Nháp mới với các VPP đã chọn</small>
                            </span>
                        </label>
                        <label class="vse-target {{ $vsDrafts->isEmpty() ? 'is-disabled' : '' }}"
                            @if ($vsDrafts->isEmpty()) title="Phòng chưa có phiếu Nháp / Bị từ chối nào còn sửa được" @endif>
                            <input type="radio" name="target" value="existing" {{ $vsDrafts->isEmpty() ? 'disabled' : '' }}>
                            <span class="vse-target-icon"><i class="fas fa-file-import"></i></span>
                            <span class="vse-target-text">
                                <b>Thêm vào phiếu nháp có sẵn</b>
                                <small>{{ $vsDrafts->isEmpty() ? 'Chưa có phiếu nháp nào còn sửa được' : $vsDrafts->count() . ' phiếu Nháp / Bị từ chối còn sửa được' }}</small>
                            </span>
                        </label>
                    </div>

                    <div class="vse-fields vse-for-new">
                        <div class="form-group mb-0">
                            <label>Kỳ Mua Hàng <span class="text-danger">*</span></label>
                            <input type="month" class="form-control vsum-period-input" value="{{ $summaryMonth->format('Y-m') }}">
                        </div>
                        <div class="form-group mb-0">
                            <label>Kho Tổng Hợp</label>
                            <input type="text" class="form-control est-readonly" readonly value="{{ $summaryStoreName ?: '—' }}">
                        </div>
                        <div class="form-group mb-0 vse-grow">
                            <label>Ghi Chú</label>
                            <input type="text" name="note" maxlength="500" class="form-control"
                                placeholder="Để trống: hệ thống ghi khoảng ngày duyệt và số VPP">
                        </div>
                    </div>

                    <div class="vse-fields vse-for-existing d-none">
                        <div class="form-group mb-0 vse-grow">
                            <label>Phiếu Nháp <span class="text-danger">*</span></label>
                            <select name="estimate_id" class="form-control">
                                <option value="">-- Chọn phiếu mua hàng --</option>
                                @foreach ($vsDrafts as $draft)
                                    <option value="{{ $draft->id }}">
                                        {{ $draft->code }} · Kỳ {{ str_pad($draft->month, 2, '0', STR_PAD_LEFT) }}/{{ $draft->year }}
                                        · {{ $appStatuses[$draft->app_status] ?? $draft->app_status }}{{ $draft->store_check_status === 'checked' ? ' · Kho đã kiểm tra' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label>Kho Tổng Hợp</label>
                            <input type="text" class="form-control est-readonly" readonly value="{{ $summaryStoreName ?: '—' }}">
                        </div>
                    </div>

                    <div class="vse-table-wrap">
                        <table class="table table-bordered table-sm mb-0 md-no-sticky vse-table" data-no-datatable data-no-fit>
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 44px">STT</th>
                                    <th style="width: 92px">Mã VPP</th>
                                    <th>Tên VPP</th>
                                    <th class="text-right" style="width: 92px">Còn Phải Cấp</th>
                                    <th class="text-right" style="width: 92px">Tồn Khả Dụng</th>
                                    <th class="text-right" style="width: 92px">Tồn Tối Thiểu</th>
                                    <th class="text-right" style="width: 84px">Cần Mua</th>
                                    <th class="text-right" style="width: 120px">SL Mua <span class="text-danger">*</span></th>
                                    <th class="text-center" style="width: 64px">ĐVT</th>
                                    <th style="width: 40px"></th>
                                </tr>
                            </thead>
                            <tbody class="vsum-create-rows"></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <span class="vse-count mr-auto"><i class="fas fa-boxes mr-1"></i><span class="vse-count-num">0</span> VPP</span>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Huỷ</button>
                    <button type="submit" class="btn btn-primary vse-submit">
                        <i class="fas fa-save mr-1"></i> <span>Lập phiếu</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    #summaryEstimateModal .vse-dialog {
        max-width: min(1180px, 94vw) !important;
    }

    .vse-targets {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-bottom: 12px;
    }

    .vse-target {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 10px 12px;
        border: 1.5px solid #cbd5e1;
        border-radius: var(--border-radius-md, 8px);
        background: #ffffff;
        cursor: pointer;
        transition: all 0.2s;
    }

    .vse-target input {
        display: none;
    }

    .vse-target:hover {
        border-color: var(--primary-lighter);
    }

    .vse-target.is-active {
        border-color: var(--primary);
        background: var(--primary-soft);
        box-shadow: 0 0 0 2px rgba(46, 123, 196, 0.12);
    }

    .vse-target.is-disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .vse-target-icon {
        flex: 0 0 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--primary-soft);
        color: var(--primary);
    }

    .vse-target.is-active .vse-target-icon {
        background: var(--primary);
        color: #ffffff;
    }

    .vse-target-text b {
        display: block;
        font-size: 0.92rem;
        color: var(--primary-dark, #1e3a5f);
    }

    .vse-target-text small {
        color: var(--text-muted, #64748b);
    }

    .vse-fields {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .vse-fields > .form-group {
        flex: 0 0 200px;
    }

    .vse-fields > .vse-grow {
        flex: 1 1 280px;
    }

    .vse-table-wrap {
        max-height: 52vh;
        overflow: auto;
        border: 1px solid #dbe4ee;
        border-radius: var(--border-radius-md, 8px);
    }

    .vse-table {
        font-size: 0.86rem;
        border: 0;
    }

    .vse-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: var(--primary-soft);
        white-space: nowrap;
        vertical-align: middle;
        font-size: 0.78rem;
    }

    .vse-table td {
        vertical-align: middle;
    }

    .vse-table td.vse-num {
        text-align: right;
        white-space: nowrap;
    }

    .vse-table .vse-amount {
        height: 32px !important;
        min-height: 32px !important;
        padding: 4px 8px !important;
    }

    .vse-count {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--primary);
        background: var(--primary-soft);
        border-radius: 999px;
        padding: 4px 12px;
    }

    @media (max-width: 767.98px) {
        .vse-targets {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var $modal = $('#summaryEstimateModal');
        var $form = $('#summaryEstimateForm');
        var $body = $modal.find('.vsum-create-rows');

        function esc(value) {
            return $('<div>').text(value == null ? '' : String(value)).html();
        }

        function num(value) {
            var n = parseFloat(value);
            return isNaN(n) || n === 0 ? '—' : n.toLocaleString('en-US', { maximumFractionDigits: 4 });
        }

        function renumber() {
            $body.find('tr').each(function(i) {
                $(this).find('.vsum-stt').text(i + 1);
                $(this).find('input[data-field]').each(function() {
                    this.name = 'items[' + i + '][' + $(this).data('field') + ']';
                });
            });
            $modal.find('.vse-count-num').text($body.find('tr').length);
        }

        function syncTarget() {
            var existing = $form.find('[name="target"]:checked').val() === 'existing';

            $modal.find('.vse-target').removeClass('is-active');
            $form.find('[name="target"]:checked').closest('.vse-target').addClass('is-active');
            $modal.find('.vse-for-new').toggleClass('d-none', existing);
            $modal.find('.vse-for-existing').toggleClass('d-none', !existing);
            $modal.find('.vse-submit span').text(existing ? 'Thêm vào phiếu' : 'Lập phiếu');
        }

        $form.on('change', '[name="target"]', syncTarget);

        window.vsumOpenCreate = function(rows, from, to) {
            $form.find('[name="summary_from"]').val(from);
            $form.find('[name="summary_to"]').val(to);
            $body.empty();

            rows.forEach(function(row) {
                var buy = parseFloat(row.buy) > 0 ? parseFloat(row.buy) : '';
                $body.append(
                    '<tr>' +
                        '<td class="text-center text-muted vsum-stt"></td>' +
                        '<td><span class="est-code">' + esc(row.code) + '</span>' +
                            '<input type="hidden" data-field="category_id" value="' + esc(row.category_id) + '"></td>' +
                        '<td class="font-weight-bold">' + esc(row.name) + '</td>' +
                        '<td class="vse-num">' + num(row.open) + '</td>' +
                        '<td class="vse-num">' + num(row.stock) + '</td>' +
                        '<td class="vse-num text-muted">' + num(row.min_stock) + '</td>' +
                        '<td class="vse-num font-weight-bold" style="color: #c2410c;">' + num(row.buy) + '</td>' +
                        '<td><input type="text" inputmode="decimal" data-field="amount" required ' +
                            'class="form-control text-right font-weight-bold js-decimal vse-amount" value="' + buy + '"></td>' +
                        '<td class="text-center">' + (esc(row.unit) || '—') + '</td>' +
                        '<td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger vsum-remove" title="Bỏ VPP này">' +
                            '<i class="fas fa-times"></i></button></td>' +
                    '</tr>'
                );
            });

            renumber();
            syncTarget();
            $modal.modal('show');
        };

        $body.on('click', '.vsum-remove', function() {
            $(this).closest('tr').remove();
            renumber();

            if (!$body.find('tr').length) {
                $modal.modal('hide');
            }
        });

        $form.on('submit', function(e) {
            var existing = $form.find('[name="target"]:checked').val() === 'existing';

            if (existing) {
                if (!$form.find('[name="estimate_id"]').val()) {
                    e.preventDefault();
                    Swal.fire({ icon: 'warning', title: 'Chưa chọn phiếu nháp', text: 'Vui lòng chọn phiếu mua hàng cần thêm VPP.' });
                    return;
                }
            } else {
                var period = ($modal.find('.vsum-period-input').val() || '').split('-');

                if (period.length !== 2) {
                    e.preventDefault();
                    Swal.fire({ icon: 'warning', title: 'Chưa chọn kỳ mua hàng' });
                    return;
                }

                $form.find('[name="year"]').val(parseInt(period[0], 10));
                $form.find('[name="month"]').val(parseInt(period[1], 10));
            }

            var bad = $body.find('input[data-field="amount"]').filter(function() {
                return !(parseFloat(String(this.value).replace(/,/g, '')) > 0);
            });

            if (bad.length) {
                e.preventDefault();
                bad.first().addClass('is-invalid').trigger('focus');
                Swal.fire({ icon: 'warning', title: 'Thiếu số lượng mua', text: 'Vui lòng nhập SL Mua lớn hơn 0 cho từng VPP.' });
            }
        });

        $body.on('input', 'input[data-field="amount"]', function() {
            $(this).removeClass('is-invalid');
        });
    });
</script>
