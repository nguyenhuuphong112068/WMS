{{--
| Lập phiếu mua hàng VPP từ Tổng hợp đề nghị cấp phát VPP của một tháng (phòng Hành Chính) -
| VppEstimateController::summaryEstimateStore. Mỗi VPP có Cần mua > 0 thành một dòng, số lượng = Cần mua.
--}}
@php $sumBag = $errors->getBag('summaryErrors'); @endphp

<div class="modal fade md-modal" id="summaryEstimateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-layer-group"></i> Lập Phiếu Mua Hàng Từ Tổng Hợp Đề Nghị</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>

            <form action="{{ route($estRoute . 'summaryEstimateStore') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Tháng Cấp Phát <span class="text-danger">*</span></label>
                            <input type="month" name="summary_month" required
                                class="form-control {{ $sumBag->has('summary_month') ? 'is-invalid' : '' }}"
                                value="{{ old('summary_month', $summaryMonth) }}">
                            @if ($sumBag->has('summary_month'))
                                <span class="md-error">{{ $sumBag->first('summary_month') }}</span>
                            @endif
                        </div>

                        <div class="form-group col-md-6">
                            <label>Kho Tổng Hợp</label>
                            <input type="text" class="form-control est-readonly" readonly value="{{ $summaryStoreName ?: '—' }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Ghi Chú</label>
                        <textarea name="note" rows="2" maxlength="500"
                            class="form-control {{ $sumBag->has('note') ? 'is-invalid' : '' }}"
                            placeholder="Để trống: hệ thống ghi tháng, số phòng và số phiếu đề nghị">{{ old('note') }}</textarea>
                        @if ($sumBag->has('note'))
                            <span class="md-error">{{ $sumBag->first('note') }}</span>
                        @endif
                    </div>

                    <div class="md-hint">
                        <i class="fas fa-info-circle mr-1"></i>
                        Lấy đề nghị cấp phát VPP các phòng gửi đến kho từ ngày 20 tháng trước đến hết ngày 19 tháng
                        cấp phát. Mỗi VPP có <b>Cần mua</b> &gt; 0 thành một dòng:
                        Cần mua = Còn phải cấp + Tồn tối thiểu của kho − Tồn khả dụng. Lưu xong mở trang chi tiết để
                        kiểm tra rồi <b>Gửi kho kiểm tra</b>.
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Huỷ</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Lập phiếu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        $(document).on('click', '.btn-est-summary-create', function() {
            $('#summaryEstimateModal').modal('show');
        });

        @if ($sumBag->any())
            $('#summaryEstimateModal').modal('show');
        @endif
    });
</script>
