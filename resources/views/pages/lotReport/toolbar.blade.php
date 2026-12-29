{{--
| THANH CÔNG CỤ CỦA PHIẾU THEO DÕI (chỉ trên màn hình) - dùng chung cho show và register.
| Biến màu (--primary...) khai ở trang gọi.
--}}
<style>
    .toolbar {
        position: sticky;
        top: 0;
        z-index: 5;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 20px;
        background: #fff;
        box-shadow: 0 2px 10px rgba(46, 123, 196, .12);
        color: var(--text-main);
    }

    .toolbar .tb-title {
        font-weight: 700;
        letter-spacing: 1px;
        color: var(--primary);
        text-transform: uppercase;
        font-size: 14px;
    }

    .toolbar .tb-code {
        font-family: Consolas, monospace;
        background: var(--primary-soft);
        color: var(--primary-dark);
        padding: 3px 10px;
        border-radius: 8px;
        font-size: 13px;
    }

    .toolbar .tb-space {
        flex: 1;
    }

    .toolbar button {
        border: 0;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all .2s;
    }

    .toolbar .btn-print {
        background: var(--primary);
        color: #fff;
    }

    .toolbar .btn-print:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
    }

    .toolbar .btn-close {
        background: #EDF2F7;
        color: var(--text-main);
    }

    .toolbar .btn-close:hover {
        background: #E2E8F0;
    }

    @media print {
        .toolbar {
            display: none;
        }
    }
</style>

<div class="toolbar">
    <i class="fas fa-clipboard-list" style="color: var(--primary)"></i>
    <span class="tb-title">Phiếu theo dõi sử dụng</span>
    <span class="tb-code">{{ $import->code }}</span>
    <span class="tb-space"></span>
    <button type="button" class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> In phiếu</button>
    <button type="button" class="btn-close" onclick="window.close()"><i class="fas fa-times"></i> Đóng</button>
</div>
