{{-- Giao diện chung các trang nhóm Thống Kê: bộ lọc kỳ, mốc nhanh, tab, nhóm + bảng tổng hợp --}}
<style>
    /* ---------- Bộ lọc ---------- */
    .st-filter {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px 12px;
        padding: 14px 16px;
        margin-bottom: 16px;
        border: 1px solid var(--primary-lighter);
        border-radius: var(--border-radius-lg);
        background: var(--primary-soft);
    }

    .st-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .st-field label {
        margin: 0;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        color: var(--primary-dark);
    }

    .st-field input,
    .st-field select {
        min-width: 150px;
    }

    .st-field-object {
        flex: 1 1 280px;
        max-width: 420px;
    }

    .st-quick {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        width: 100%;
    }

    .st-chip {
        border: 1px solid var(--primary-lighter);
        background: #fff;
        color: var(--primary-dark);
        border-radius: 999px;
        padding: 3px 12px;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }

    .st-chip:hover {
        border-color: var(--primary);
    }

    .st-chip.is-active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }

    /* ---------- Tab ---------- */
    .st-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 14px;
    }

    .st-tab {
        border: 1px solid var(--primary-soft);
        background: #fff;
        color: var(--text-main);
        border-radius: var(--border-radius-md);
        padding: 8px 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }

    .st-tab.is-active {
        background: linear-gradient(135deg, var(--primary-light), var(--primary));
        color: #fff;
    }

    .st-count {
        display: inline-block;
        min-width: 22px;
        margin-left: 6px;
        padding: 0 7px;
        border-radius: 999px;
        background: rgba(var(--primary-rgb), 0.12);
        font-size: 0.74rem;
    }

    .st-tab.is-active .st-count {
        background: rgba(255, 255, 255, 0.25);
    }

    .st-pane {
        display: none;
    }

    .st-pane.is-active {
        display: block;
    }

    /* ---------- Nhóm theo đối tượng ---------- */
    .st-group {
        border: 1px solid #dbe6f2;
        border-radius: var(--border-radius-lg);
        overflow: hidden;
        margin-bottom: 16px;
        box-shadow: var(--shadow-sm);
    }

    .st-group-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        background: var(--primary-soft);
        border-bottom: 1px solid #dbe6f2;
    }

    .st-group-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--primary);
        color: #fff;
        font-size: 0.8rem;
    }

    .st-group-icon.is-none {
        background: #94a3b8;
    }

    .st-group-name {
        font-weight: 700;
        color: var(--primary-dark);
    }

    .st-group-loc {
        font-size: 0.8rem;
        color: #64748b;
    }

    .st-group-meta {
        margin-left: auto;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--primary-dark);
    }

    .st-table th {
        background: #fff;
        color: var(--primary);
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }

    .st-amount {
        color: var(--primary-dark);
    }

    .st-purpose+.st-purpose {
        border-top: 1px dashed #e2e8f0;
        margin-top: 3px;
        padding-top: 3px;
    }

    .st-empty {
        text-align: center;
        padding: 40px 16px;
        color: #64748b;
        border: 1.5px dashed #cbd5e1;
        border-radius: var(--border-radius-lg);
    }

    .st-empty i {
        display: block;
        font-size: 2rem;
        color: var(--primary-lighter);
        margin-bottom: 8px;
    }
</style>
