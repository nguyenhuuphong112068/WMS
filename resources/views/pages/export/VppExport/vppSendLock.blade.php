{{--
| Dòng lý do đặt cạnh nút "Gửi đề nghị" đang bị khoá: đề nghị cấp phát VPP đến HC chỉ gửi được
| từ ngày 20 đến ngày 25 hàng tháng, trừ người có quyền Gửi Đề Nghị VPP Đột Xuất
| (App\Support\VppStore::canSendNow). Đặt trong .modal-footer - mr-auto đẩy dòng sang trái.
|
| Biến vào: $vslLocked (true thì hiện).
--}}
@if (! empty($vslLocked))
    <span class="vpp-send-lock mr-auto">
        <i class="fas fa-lock mr-1"></i>{{ \App\Support\VppStore::sendWindowLabel() }}
    </span>

    @once
        <style>
            .vpp-send-lock {
                display: inline-flex;
                align-items: center;
                padding: 4px 10px;
                border-radius: var(--border-radius-md, 8px);
                background: rgba(var(--state-warning-rgb), 0.12);
                color: var(--state-warning-dark);
                font-size: 0.85rem;
                font-weight: 600;
            }
        </style>
    @endonce
@endif
