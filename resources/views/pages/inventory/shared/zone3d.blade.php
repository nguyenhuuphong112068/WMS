{{--
|--------------------------------------------------------------------------
| TỒN THEO ĐỊNH KHU - SƠ ĐỒ 3D TỪNG KỆ/TỦ
|--------------------------------------------------------------------------
| Thêm nút "Thẻ | 3D | Mặt bằng" vào sơ đồ thẻ của tab Theo định khu (Tồn Kho Vật Tư / Hoá Chất / Chất Chuẩn).
| Chế độ 3D: chọn kệ/tủ ở danh sách bên trái, kệ dựng 3D bên phải theo đúng lưới Định Khu
| (cột → tầng → ô Ngang × Sâu). Vị trí đang có hàng là thùng hàng nổi lên, tô màu theo tình trạng
| (hoặc loại định khu); vị trí trống là ô phẳng. Bộ lọc tình trạng / loại định khu / ô tìm kiếm có
| sẵn của sơ đồ thẻ làm mờ các vị trí không khớp. Bấm thùng hàng = bấm thẻ vị trí (mở chi tiết).
| Có từ khoá tìm (gõ, máy quét cầm tay hoặc nút camera cạnh ô tìm) thì thùng khớp nhấp nháy và khung 3D bay tới
| chỗ đó (WmsShelf3d.focus). Khung 3D / Mặt bằng cao tới gần đáy cửa sổ (fitHeight).
|
|   window.invZone3d.init(rootEl, { zones, nodes, item })
|
| Tuỳ chọn thêm (trang tra cứu công khai public/stockLookup): open(key) tự mở chi tiết khi bấm thùng hàng,
| zoneLabels {type: nhãn}, modeKey (khoá localStorage nhớ kiểu xem), defaultMode. Thuộc tính data-z3d-keyword
| trên rootEl = từ khoá đã lọc ở máy chủ: vị trí có node.match = true sáng lên / nhấp nháy như khi tìm kiếm.
|
| zones: warehouses/shelves/columns/tiers/locations (mảng hoặc map theo id) - cột position/depth/layer/
|        tier_order lấy từ zoneOptions() của controller.
| nodes: { 'L<id vị trí>': { code, state, zoneType, badge {bg}, lots, alerts, search, preview|items, conflicts } }
| compat (chỉ Tồn Kho Hoá Chất): có thì node.conflicts (zoneGrid đối chiếu tương kỵ GHS cùng tầng) được vẽ: thùng hàng
| viền đỏ + dấu "!", kệ có tương kỵ tô đỏ trong Mặt bằng / sơ đồ thu nhỏ, đếm ở danh sách và dòng tiêu đề; chip lọc
| "Tương kỵ" (data-state="compat") làm mờ các vị trí khác.
--}}
@include('pages.shared.shelf3d')

@once
<style>
    .mz-view {
        display: inline-flex;
        border: 1px solid #dbe5f0;
        border-radius: var(--border-radius-md);
        overflow: hidden;
        background: #fff;
    }

    .mz-view button {
        border: none;
        background: none;
        padding: 4px 12px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: background 0.2s, color 0.2s;
    }

    .mz-view button + button {
        border-left: 1px solid #dbe5f0;
    }

    .mz-view button:hover {
        background: var(--primary-soft);
        color: var(--primary);
    }

    .mz-view button.is-active {
        background: var(--primary);
        color: #fff;
    }

    /* cột danh sách | tay kéo đổi bề ngang | khung 3D; bề ngang danh sách do người dùng kéo (--mz3d-side) */
    .mz-3d {
        display: none;
        grid-template-columns: var(--mz3d-side, 260px) 12px minmax(0, 1fr);
        column-gap: 2px;
        row-gap: 14px;
        margin-top: 4px;
    }

    .mz-3d.is-side-off .mz-3d-list {
        visibility: hidden;
        padding: 0;
        border: 0;
        overflow: hidden;
    }

    /* tay kéo: dọc = đổi bề ngang danh sách, ngang (dưới khung 3D) = đổi chiều cao khung */
    .mz-3d-split,
    .mz-3d-grip {
        position: relative;
        touch-action: none;
        border-radius: 6px;
        transition: background 0.2s;
    }

    .mz-3d-split {
        cursor: ew-resize;
    }

    .mz-3d-grip {
        height: 12px;
        margin-top: -6px;
        cursor: ns-resize;
    }

    .mz-3d-split::before,
    .mz-3d-grip::before {
        content: '';
        position: absolute;
        left: 50%;
        top: 50%;
        border-radius: 999px;
        background: #CBD5E1;
        transform: translate(-50%, -50%);
        transition: background 0.2s;
    }

    .mz-3d-split::before {
        width: 4px;
        height: 56px;
        top: min(50%, 220px);
    }

    .mz-3d-grip::before {
        width: 56px;
        height: 4px;
    }

    .mz-3d-split:hover,
    .mz-3d-grip:hover,
    .mz-3d-split.is-active,
    .mz-3d-grip.is-active {
        background: var(--primary-soft);
    }

    .mz-3d-split:hover::before,
    .mz-3d-grip:hover::before,
    .mz-3d-split.is-active::before,
    .mz-3d-grip.is-active::before {
        background: var(--primary);
    }

    body.mz-resizing,
    body.mz-resizing * {
        user-select: none !important;
    }

    .mz-mode-3d .mz-3d {
        display: grid;
    }

    .mz-mode-3d .mz-body,
    .mz-mode-3d > .mz-wh,
    .mz-mode-3d > .mz-unzoned,
    .mz-mode-3d .mz-noresult,
    .mz-mode-3d .mz-toggle-all,
    .mz-mode-3d #mzToggleAll {
        display: none !important;
    }

    /* chiều cao do JS tính (fitHeight): khung 3D kéo tới gần đáy cửa sổ, danh sách bên trái cao bằng */
    .mz-3d-list {
        max-height: var(--mz3d-list, 560px);
        overflow-y: auto;
        border: 1px solid #e2e8f0;
        border-radius: var(--border-radius-lg);
        background: #fff;
        padding: 8px;
    }

    .mz-3d-wh {
        font-size: 0.74rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 8px 6px 4px;
    }

    .mz-3d-wh i {
        color: var(--primary-light);
        margin-right: 4px;
    }

    .mz-3d-shelf {
        display: block;
        width: 100%;
        text-align: left;
        border: 1px solid transparent;
        border-radius: var(--border-radius-md);
        background: none;
        padding: 7px 10px;
        margin-bottom: 2px;
        cursor: pointer;
        transition: background 0.2s, border-color 0.2s, opacity 0.2s;
    }

    .mz-3d-shelf:hover {
        background: var(--primary-soft);
    }

    .mz-3d-shelf.is-active {
        background: var(--primary-soft);
        border-color: var(--primary);
    }

    .mz-3d-shelf.is-miss {
        opacity: 0.45;
    }

    .mz-3d-shelf .nm {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--text-main);
    }

    .mz-3d-shelf .nm .hit {
        margin-left: auto;
        background: var(--accent);
        color: #fff;
        border-radius: 999px;
        padding: 0 7px;
        font-size: 0.7rem;
    }

    .mz-3d-shelf .sub {
        display: block;
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 1px;
    }

    .mz-3d-shelf .sub .alert {
        color: #B45309;
        font-weight: 700;
    }

    .mz-3d-shelf .sub .compat,
    .mz-3d-room .sub .compat {
        color: #B91C1C;
        font-weight: 700;
    }

    .mz-3d-title .tag.is-compat {
        background: #FEE2E2;
        color: #991B1B;
    }

    .mz-plan-shelf.is-compat {
        background: rgba(220, 38, 38, 0.25);
        border-color: #DC2626;
    }

    /* Kệ có ô chia sẻ giữa 2 bộ phận (App\Support\LocationShare): tam giác màu nhấn ở góc như ô ở sơ đồ Thẻ */
    .mz-3d-title .tag.is-share {
        background: rgba(23, 184, 212, 0.14);
        color: #0E7490;
    }

    .mz-plan-shelf.is-share::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        border-style: solid;
        border-width: 9px 9px 0 0;
        border-color: var(--accent) transparent transparent transparent;
        pointer-events: none;
    }

    .w3d-legend i.is-share-swatch {
        background: linear-gradient(135deg, var(--accent) 0 45%, #EEF2F6 45% 100%);
        border: 1px dashed var(--accent);
    }

    .mz-3d-bar {
        height: 4px;
        border-radius: 999px;
        background: #EEF2F6;
        margin-top: 5px;
        overflow: hidden;
    }

    .mz-3d-bar span {
        display: block;
        height: 100%;
        background: #16A34A;
    }

    .mz-3d-main {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .mz-3d-title {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 10px;
        font-weight: 700;
        color: var(--primary);
    }

    .mz-3d-title .tag {
        font-size: 0.74rem;
        font-weight: 600;
        color: #475569;
        background: var(--primary-soft);
        border-radius: 999px;
        padding: 2px 10px;
    }

    .mz-3d-title .tag.is-alert {
        background: #FEF3C7;
        color: #92400E;
    }

    .mz-3d-title .mz-3d-unzoned {
        border: 1px solid #FCD34D;
        cursor: pointer;
        transition: all 0.2s;
    }

    .mz-3d-title .mz-3d-unzoned:hover {
        background: #FDE68A;
        transform: translateY(-1px);
    }

    .mz-3d-title .mz-3d-unzoned i {
        font-size: 0.68rem;
        margin-left: 3px;
    }

    /* nút Nhãn vị trí chỉ có ở chế độ Mặt bằng */
    .mz-codes-group {
        display: none !important;
    }

    .mz-mode-room .mz-codes-group {
        display: inline-flex !important;
    }

    .mz-3d-main .w3d {
        height: var(--mz3d-h, 560px);
        min-height: 320px;
    }

    .mz-plan-svg {
        position: absolute;
        inset: 0;
        overflow: visible;
        pointer-events: none;
    }

    .mz-plan.is-poly {
        background: none !important;
        border: none !important;
    }

    .mz-3d-none {
        padding: 30px 12px;
        text-align: center;
        color: #94a3b8;
        font-size: 0.84rem;
    }

    /* ---------- chế độ Mặt bằng: danh sách kho/phòng + sơ đồ thu nhỏ ---------- */
    .mz-3d-room {
        display: block;
        width: 100%;
        text-align: left;
        border: 1px solid transparent;
        border-radius: var(--border-radius-md);
        background: none;
        padding: 7px 10px;
        margin-bottom: 2px;
        cursor: pointer;
        transition: background 0.2s, border-color 0.2s, opacity 0.2s;
    }

    .mz-3d-room:hover,
    .mz-3d-room.is-active {
        background: var(--primary-soft);
    }

    .mz-3d-room.is-active {
        border-color: var(--primary);
    }

    .mz-3d-room.is-miss {
        opacity: 0.45;
    }

    .mz-3d-room .nm {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--text-main);
    }

    .mz-3d-room .nm .hit {
        margin-left: auto;
        background: var(--accent);
        color: #fff;
        border-radius: 999px;
        padding: 0 7px;
        font-size: 0.7rem;
    }

    .mz-3d-room .sub {
        display: block;
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 1px;
    }

    .mz-plan-box {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
    }

    .mz-plan-head {
        font-size: 0.74rem;
        font-weight: 700;
        color: #64748b;
        margin-bottom: 6px;
    }

    .mz-plan {
        position: relative;
        margin: 4px auto 6px;
        background-color: #fff;
        background-image:
            linear-gradient(90deg, rgba(var(--primary-rgb), 0.1) 1px, transparent 1px),
            linear-gradient(rgba(var(--primary-rgb), 0.1) 1px, transparent 1px);
        border: 2px solid var(--primary);
        box-sizing: content-box;
    }

    .mz-plan-door {
        position: absolute;
        background: #fff;
        border: 2px dashed var(--accent);
    }

    .mz-plan-shelf {
        position: absolute;
        border: 1px solid var(--primary);
        background: rgba(var(--primary-rgb), 0.1);
        border-bottom-width: 3px;
        cursor: pointer;
        padding: 0;
        transition: background 0.2s, box-shadow 0.2s;
    }

    .mz-plan-shelf:hover {
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.35);
    }

    .mz-plan-shelf.is-stocked {
        background: rgba(22, 163, 74, 0.18);
    }

    .mz-plan-shelf.is-alert {
        background: rgba(245, 158, 11, 0.25);
    }

    .mz-plan-shelf.is-hit {
        background: rgba(23, 184, 212, 0.35);
        border-color: var(--accent);
        box-shadow: 0 0 0 2px rgba(23, 184, 212, 0.35);
    }

    /* kệ của module khác: mờ xám, không bấm được */
    .mz-plan-shelf.is-ghost {
        border-color: #94A3B8;
        background: repeating-linear-gradient(45deg, rgba(148, 163, 184, 0.28) 0 4px, rgba(148, 163, 184, 0.1) 4px 8px);
        cursor: default;
    }

    .mz-plan-shelf.is-ghost:hover {
        box-shadow: none;
    }

    .mz-plan-shelf.is-ghost > span {
        color: #64748B;
        text-align: center;
        line-height: 1.1;
    }

    .mz-plan-shelf.is-miss {
        opacity: 0.4;
    }

    /* đang tìm kiếm: kệ có vị trí khớp nhấp nháy trên sơ đồ thu nhỏ */
    @keyframes mz-plan-seek {
        50% {
            background: rgba(23, 184, 212, 0.75);
            box-shadow: 0 0 0 3px #fff, 0 0 10px 4px rgba(23, 184, 212, 0.8);
        }
    }

    .mz-plan.is-seek .mz-plan-shelf.is-hit {
        animation: mz-plan-seek 1s ease-in-out infinite;
    }

    @media (prefers-reduced-motion: reduce) {
        .mz-plan.is-seek .mz-plan-shelf.is-hit {
            animation: none;
        }
    }

    .mz-plan-shelf span {
        position: absolute;
        left: 50%;
        top: 50%;
        font-size: 9px;
        font-weight: 700;
        color: var(--primary-dark);
        white-space: nowrap;
        pointer-events: none;
    }

    /* số tủ xếp chồng tại một chỗ */
    .mz-plan-many {
        position: absolute;
        left: 50%;
        top: 50%;
        margin: 5px 0 0 -9px;
        padding: 0 4px;
        border-radius: 999px;
        background: var(--primary-dark);
        color: #fff;
        font-size: 9px;
        font-style: normal;
        font-weight: 700;
        line-height: 14px;
        pointer-events: none;
    }

    .mz-plan-note {
        font-size: 0.72rem;
        color: #64748b;
    }

    .mz-plan-note.is-warn {
        color: #B45309;
    }

    @media (max-width: 992px) {
        .mz-3d {
            grid-template-columns: minmax(0, 1fr);
        }

        .mz-3d-split {
            display: none;
        }

        .mz-3d.is-side-off .mz-3d-list {
            visibility: visible;
            padding: 8px;
            border: 1px solid #e2e8f0;
            overflow-y: auto;
        }

        .mz-3d-list {
            max-height: 220px;
        }

        .mz-3d-main .w3d {
            min-height: 380px;
        }
    }
</style>

<script>
    (function() {
        'use strict';

        var STATE_COLORS = { ok: '#16A34A', warn: '#F59E0B', danger: '#DC2626' };
        var STATE_LABELS = { ok: 'Đang có hàng', warn: 'Cần chú ý', danger: 'Hết hạn / âm kho' };
        var NONE_COLOR = '#94A3B8';
        var MODE_KEY = 'wms.inv.zoneView';
        var COLOR_KEY = 'wms.inv.zone3dColor';
        var CODES_KEY = 'wms.inv.zoneRoomCodes';
        var HEIGHT_KEY = 'wms.inv.zone3dHeight';
        var SIDE_KEY = 'wms.inv.zone3dSide';
        var MIN_HEIGHT = 320;

        function esc(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        function read(key, fallback) {
            try { return localStorage.getItem(key) || fallback; } catch (err) { return fallback; }
        }

        function write(key, value) {
            try { localStorage.setItem(key, value); } catch (err) { /* bỏ qua */ }
        }

        // Màu nhạt của một mã hex (ô trống theo loại định khu).
        function soften(hex) {
            var n = parseInt(String(hex).replace('#', ''), 16);
            if (isNaN(n)) return '#EEF2F6';
            return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',0.25)';
        }

        function byCode(a, b) {
            return String(a.code || a.name || '').localeCompare(String(b.code || b.name || ''), 'vi', { numeric: true });
        }

        // Theo thứ tự đã khai ở Định Khu (position), mục chưa có thứ tự xếp sau theo mã.
        function byPosition(a, b) {
            var pa = Number(a.position) || 0, pb = Number(b.position) || 0;
            if (pa && pb && pa !== pb) return pa - pb;
            if (!pa !== !pb) return pa ? -1 : 1;
            return byCode(a, b);
        }

        function asMap(list) {
            var map = {};
            if (Array.isArray(list)) {
                list.forEach(function(x) { if (x && x.id != null) map[x.id] = x; });
            } else {
                Object.keys(list || {}).forEach(function(id) { map[id] = $.extend({ id: Number(id) }, list[id]); });
            }
            return map;
        }

        function values(map) {
            return Object.keys(map).map(function(k) { return map[k]; });
        }

        /* ---------- dựng cây kệ → cột → tầng → ô có toạ độ ---------- */
        function buildShelves(zones) {
            var warehouses = asMap(zones.warehouses);
            var shelves = asMap(zones.shelves);
            var columns = asMap(zones.columns);
            var tiers = asMap(zones.tiers);
            var locations = values(asMap(zones.locations));
            var out = {};

            locations.forEach(function(loc) {
                if (!loc.shelf_id || !loc.column_id || !loc.tier_id) return;
                var s = out[loc.shelf_id] = out[loc.shelf_id] || $.extend({ columns: {} }, shelves[loc.shelf_id] || { id: loc.shelf_id });
                s.warehouseKey = String(s.warehouse_id || loc.warehouse_id || 0);
                s.warehouse = warehouses[s.warehouseKey] || { name: 'Chưa gán kho/phòng' };
                var c = s.columns[loc.column_id] = s.columns[loc.column_id] || $.extend({ tiers: {} }, columns[loc.column_id] || { id: loc.column_id });
                var t = c.tiers[loc.tier_id] = c.tiers[loc.tier_id] || $.extend({ locations: [] }, tiers[loc.tier_id] || { id: loc.tier_id });
                t.locations.push(loc);
            });

            // Kệ có vị trí của loại hàng này thì dựng đủ mọi cột/tầng của kệ: tầng chỉ dành cho loại
            // hàng khác vẫn hiện thành mặt kệ trống, để kệ 3D đúng chiều cao và thứ tự như ngoài thực tế.
            values(out).forEach(function(s) {
                values(columns).forEach(function(c) {
                    if (String(c.shelf_id) === String(s.id) && !s.columns[c.id]) s.columns[c.id] = $.extend({ tiers: {} }, c);
                });
                values(s.columns).forEach(function(c) {
                    values(tiers).forEach(function(t) {
                        if (String(t.column_id) === String(c.id) && !c.tiers[t.id]) c.tiers[t.id] = $.extend({ locations: [] }, t);
                    });
                });
            });

            return values(out).map(function(s) {
                var levels = 0;
                s.columnList = values(s.columns).sort(byPosition).map(function(c) {
                    var rank = 0;
                    c.tierList = values(c.tiers).sort(byPosition).map(function(t) {
                        // Hàng của tầng theo thứ tự thật trong cột: tầng chỉ chứa loại hàng khác không có ở đây
                        // nhưng vẫn giữ chỗ, để các tầng còn lại không bị tụt xuống.
                        rank = Number(t.position) > rank ? Number(t.position) : rank + 1;
                        t.rank = rank;
                        // Ô chưa có toạ độ (khai lẻ trước khi có lưới) xếp tiếp sau ô xa nhất theo mã.
                        var placed = t.locations.filter(function(l) { return Number(l.position) > 0; });
                        var next = placed.reduce(function(m, l) { return Math.max(m, Number(l.position)); }, 0);
                        t.locations.filter(function(l) { return !(Number(l.position) > 0); }).sort(byCode).forEach(function(l) {
                            l._p = ++next;
                        });
                        t.cells = t.locations.map(function(l) {
                            return {
                                loc: l, p: Number(l.position) > 0 ? Number(l.position) : l._p,
                                d: Math.max(1, Number(l.depth) || 1), l: Math.max(1, Number(l.layer) || 1)
                            };
                        });
                        t.max = t.cells.reduce(function(m, c) { return Math.max(m, c.p); }, 1);
                        t.depth = t.cells.reduce(function(m, c) { return Math.max(m, c.d); }, 1);
                        // Lớp chồng trong ô (Định Khu - Vị trí cao), 1 = sát mặt tầng
                        t.layers = t.cells.reduce(function(m, c) { return Math.max(m, c.l); }, 1);
                        return t;
                    });
                    levels = Math.max(levels, rank);
                    return c;
                });
                s.levels = levels;
                return s;
            }).sort(function(a, b) {
                return String(a.warehouse.name).localeCompare(String(b.warehouse.name), 'vi') || byCode(a, b);
            });
        }

        // Kệ/tủ chỉ có ô của module khác (zones.foreign = { shelf_id: "Vật tư" }): dựng khung cột/tầng rỗng để vẽ mờ xám
        // trên Mặt bằng / 3D cho khớp Định Khu. Không vào ctx.shelves nên không tính tồn, không bấm được.
        function buildGhosts(zones, taken) {
            var foreign = zones.foreign || {};
            var warehouses = asMap(zones.warehouses);
            var shelves = asMap(zones.shelves);
            var columns = values(asMap(zones.columns));
            var tiers = values(asMap(zones.tiers));

            return Object.keys(foreign).filter(function(id) { return shelves[id] && !taken[id]; }).map(function(id) {
                var s = $.extend({}, shelves[id]);
                s.ghost = String(foreign[id]);
                s.warehouseKey = String(s.warehouse_id || 0);
                s.warehouse = warehouses[s.warehouseKey] || { name: 'Chưa gán kho/phòng' };
                var levels = 0;
                s.columnList = columns.filter(function(c) { return String(c.shelf_id) === String(id); }).sort(byPosition).map(function(col) {
                    var c = $.extend({}, col), rank = 0;
                    c.tierList = tiers.filter(function(t) { return String(t.column_id) === String(c.id); }).sort(byPosition).map(function(tier) {
                        var t = $.extend({}, tier);
                        rank = Number(t.position) > rank ? Number(t.position) : rank + 1;
                        t.rank = rank;
                        t.cells = [];
                        t.max = 1;
                        t.depth = 1;
                        t.layers = 1;
                        return t;
                    });
                    levels = Math.max(levels, rank);
                    return c;
                });
                s.levels = levels;
                return s;
            });
        }

        /* ---------- bộ lọc: đọc thẳng trạng thái nút / ô tìm của sơ đồ thẻ ---------- */
        function filterOf(root) {
            var st = root.querySelector('.mz-filter[data-state].is-active');
            var zt = root.querySelector('.mz-zt-filter.is-active');
            var input = root.querySelector('.mz-search input');
            var f = {
                state: st ? (st.getAttribute('data-state') || '') : '',
                zone: zt ? zt.getAttribute('data-zone-type') : '*',
                q: input ? String(input.value || '').trim().toLowerCase() : '',
                // Từ khoá đã lọc ở máy chủ (trang tra cứu công khai): vị trí khớp mang node.match = true
                k: String(root.getAttribute('data-z3d-keyword') || '')
            };
            f.active = f.state !== '' || f.zone !== '*' || f.q !== '' || f.k !== '';
            return f;
        }

        function matches(f, node) {
            var st = node ? node.state : 'empty';
            var okState = f.state === '' || (f.state === 'empty' && st === 'empty') ||
                (f.state === 'stocked' && st !== 'empty') || (f.state === 'alert' && (st === 'warn' || st === 'danger')) ||
                (f.state === 'compat' && clashOf(node));
            var okZone = f.zone === '*' || ((node && node.zoneType) || '') === f.zone;
            var okText = f.q === '' || (!!node && String(node.search || '').indexOf(f.q) >= 0);
            var okKey = f.k === '' || (!!node && !!node.match);
            return okState && okZone && okText && okKey;
        }

        // Vị trí có hoá chất tương kỵ cùng tầng (node.conflicts do zoneGrid gắn khi trang bật đối chiếu tương kỵ)
        function clashOf(node) {
            return !!(node && node.conflicts && node.conflicts.length);
        }

        // Ô chia sẻ giữa 2 bộ phận (App\Support\LocationShare::extendZones): shared_to = ô phòng mình đã giao cho bộ
        // phận khác (chỉ xem hàng bên mượn), owner = ô phòng khác giao cho phòng mình. Trả về câu mô tả, không chia sẻ = ''.
        function shareOf(loc) {
            if (!loc) return '';
            if (loc.shared_to) return 'Đã giao cho ' + loc.shared_to + ' (chỉ xem)';
            if (loc.owner) return 'Vị trí mượn của kho ' + loc.owner;
            return '';
        }

        function sharedTag(st) {
            return st.shared ? '<span class="tag is-share" title="Vị trí chia sẻ giữa 2 bộ phận - Dữ Liệu Gốc → Định Khu → Cấu trúc kho">' +
                '<i class="fas fa-handshake mr-1"></i>' + st.shared + ' vị trí chia sẻ</span>' : '';
        }

        function names(node) {
            return (node.preview || node.items || []).slice(0, 3).map(function(x) {
                return x.name || x.material_name || x.code;
            }).filter(Boolean);
        }

        function statOf(ctx, shelf, f) {
            var st = { locations: 0, filled: 0, lots: 0, alerts: 0, hits: 0, compat: 0, shared: 0 };
            shelf.columnList.forEach(function(c) {
                c.tierList.forEach(function(t) {
                    t.cells.forEach(function(cell) {
                        var node = ctx.nodes['L' + cell.loc.id];
                        st.locations++;
                        if (node && node.state !== 'empty') st.filled++;
                        st.lots += node ? Number(node.lots) || 0 : 0;
                        st.alerts += node ? Number(node.alerts) || 0 : 0;
                        if (clashOf(node)) st.compat++;
                        if (shareOf(cell.loc)) st.shared++;
                        if (f.active && matches(f, node)) st.hits++;
                    });
                });
            });
            return st;
        }

        /* ---------- vẽ ---------- */
        function legend(ctx) {
            return legendBase(ctx) + (ctx.compat ? '<span><i style="background:#fff;border:2px solid #DC2626"></i>Tương kỵ cùng tầng</span>' : '') +
                (ctx.hasShare ? '<span><i class="is-share-swatch"></i>Vị trí chia sẻ</span>' : '');
        }

        function legendBase(ctx) {
            if (ctx.color === 'zone') {
                return Object.keys(ctx.zoneTypes).map(function(type) {
                    return '<span><i style="background:' + esc(ctx.zoneTypes[type].bg) + '"></i>' + esc(ctx.zoneLabels[type] || type) + '</span>';
                }).join('') + '<span><i style="background:' + NONE_COLOR + '"></i>Chưa phân loại</span>';
            }
            return Object.keys(STATE_LABELS).map(function(state) {
                return '<span><i style="background:' + STATE_COLORS[state] + '"></i>' + STATE_LABELS[state] + '</span>';
            }).join('') + '<span><i style="background:#EEF2F6"></i>Trống</span>';
        }

        function cellOf(ctx, cell, f) {
            var node = ctx.nodes['L' + cell.loc.id];
            var state = node ? node.state : 'empty';
            var zoneColor = node && node.zoneType && ctx.zoneTypes[node.zoneType] ? ctx.zoneTypes[node.zoneType].bg : null;
            var stocked = state !== 'empty';
            var color;

            if (ctx.color === 'zone') color = stocked ? (zoneColor || NONE_COLOR) : (zoneColor ? soften(zoneColor) : null);
            else color = stocked ? STATE_COLORS[state] : null;

            var list = node ? names(node) : [];
            var title = (cell.loc.code || '') + ' · ' + (stocked
                ? (node.lots || 0) + ' mã' + (list.length ? ': ' + list.join(', ') : '') + (node.alerts ? ' · ' + node.alerts + ' cần chú ý' : '')
                : 'Đang trống');
            var hit = f.active && matches(f, node);
            var clash = stocked && clashOf(node);
            if (clash) title += '\n⚠ ' + (window.wmsConflictTitle ? window.wmsConflictTitle(node) : 'Tương kỵ cùng tầng');
            var share = shareOf(cell.loc);
            if (share) title += '\n' + share;

            return {
                p: cell.p, d: cell.d, l: cell.l, key: stocked ? 'L' + cell.loc.id : null, title: title, flag: clash, share: !!share,
                label: cell.loc.code ? String(cell.loc.code).split('/').pop() : '',
                color: color, box: stocked, dim: f.active && !hit, hit: hit
            };
        }

        // Mô hình 3D của một kệ. room = đang vẽ trong cả phòng: kệ bị thu nhỏ nên chỉ vẽ ô có hàng, thùng cao
        // hơn, thùng khớp tìm kiếm tô màu nổi bật để nhìn từ xa vẫn thấy.
        var HIT_COLOR = '#17B8D4';

        function shelfModel(ctx, shelf, f, room) {
            var topDown = shelf.tier_order === 'top_down';
            var allCells = !room || ctx.codes;
            // Ô chồng nhiều lớp thì tầng cao thêm cho đủ chỗ xếp thùng từng lớp
            var stack = shelf.columnList.reduce(function(m, c) {
                return c.tierList.reduce(function(n, t) { return Math.max(n, t.layers || 1); }, m);
            }, 1);
            return {
                unit: 22, gap: 4, pad: 8, tierHeight: 54 + (stack - 1) * 20, boxHeight: room ? 34 : 17,
                // Mặt bằng + Nhãn vị trí: in mã ô (A1, B2...) như 3D Định Khu
                codes: room && ctx.codes,
                levels: shelf.levels,
                columns: shelf.columnList.map(function(c) {
                    return {
                        label: c.name || c.code || '',
                        code: c.code || '',
                        tiers: c.tierList.map(function(t) {
                            return {
                                label: t.name || t.code || '',
                                first: t.rank === 1,
                                level: topDown ? shelf.levels - t.rank : t.rank - 1,
                                max: t.max,
                                depth: t.depth,
                                layers: t.layers || 1,
                                title: (c.name || '') + ' · ' + (t.name || ''),
                                cells: t.cells.map(function(cell) { return cellOf(ctx, cell, f); })
                                    .filter(function(cell) { return allCells || cell.box; })
                                    .map(function(cell) {
                                        if (room && cell.hit && cell.box) cell.color = HIT_COLOR;
                                        return cell;
                                    })
                            };
                        })
                    };
                })
            };
        }

        function compatTag(st) {
            return st.compat ? '<span class="tag is-compat"><i class="fas fa-exclamation-triangle mr-1"></i>' + st.compat +
                ' vị trí tương kỵ</span>' : '';
        }

        function unzonedTag(ctx) {
            return ctx.unzoned ? '<button type="button" class="tag is-alert mz-3d-unzoned" title="Chuyển sang chế độ Thẻ, mở khối Chưa xếp vị trí">' +
                ctx.unzoned + ' mã chưa xếp vị trí <i class="fas fa-arrow-right"></i></button>' : '';
        }

        // Khung 3D / Mặt bằng cao tới gần đáy cửa sổ (khi trang ở đầu), tối thiểu 560px (380px trên màn hình hẹp);
        // người dùng đã kéo tay kéo dưới khung thì dùng chiều cao đó. Danh sách bên trái cao bằng khung.
        // Gọi sau khi đã viết dòng tiêu đề (tiêu đề xuống dòng thì khung lùi xuống).
        function fitHeight(ctx) {
            if (ctx.mode === 'cards' || !ctx.panel.getClientRects().length) return;
            var title = ctx.panel.querySelector('.mz-3d-title');
            var list = ctx.panel.querySelector('.mz-3d-list');
            var scrollY = window.pageYOffset || 0;
            var stageTop = title.getBoundingClientRect().bottom + 8 + scrollY;
            var height = ctx.userHeight >= MIN_HEIGHT ? Math.round(ctx.userHeight)
                : Math.max(window.innerWidth <= 992 ? 380 : 560, Math.round(window.innerHeight - stageTop - 16));
            var listHeight = Math.max(220, Math.round(stageTop + height - (list.getBoundingClientRect().top + scrollY)));

            if (ctx.panel.style.getPropertyValue('--mz3d-h') !== height + 'px') ctx.panel.style.setProperty('--mz3d-h', height + 'px');
            if (ctx.panel.style.getPropertyValue('--mz3d-list') !== listHeight + 'px') ctx.panel.style.setProperty('--mz3d-list', listHeight + 'px');
        }

        // Phóng to tối đa khi bay tới ô khớp: cả phòng thì kệ đã bị thu nhỏ nên cho phóng to hơn.
        function seekZoom(ctx) {
            return ctx.mode === 'room' ? 3 : 2.5;
        }

        // Tìm kiếm (gõ hoặc quét mã): ô khớp nhấp nháy và khung bay tới chỗ đó. Chỉ bay lại khi đổi từ khoá hoặc đổi
        // kệ / kho đang xem, để bộ lọc tình trạng hay nút đổi màu không kéo khung nhìn đi; xoá từ khoá thì bay về toàn cảnh.
        function seek(ctx) {
            var f = filterOf(ctx.root);
            var words = f.q + f.k;
            var key = ctx.mode + '|' + (ctx.mode === 'room' ? ctx.room : ctx.current) + '|' + f.q + '|' + f.k;
            ctx.stage.classList.toggle('is-seek', words !== '');
            if (key === ctx.seekKey || !ctx.stage.getClientRects().length) return;
            ctx.seekKey = key;

            // Chế độ Mặt bằng: chỉ nhấp nháy kệ khớp, KHÔNG zoom lại gần (giữ nguyên toàn cảnh kho/phòng)
            if (ctx.mode !== 'room' && words !== '' && WmsShelf3d.focus(ctx.stage, { maxZoom: seekZoom(ctx) })) {
                ctx.zoomed = true;
            } else if (ctx.zoomed) {
                WmsShelf3d.focus(ctx.stage, { reset: true });
                ctx.zoomed = false;
            }
        }

        function renderStage(ctx) {
            var f = filterOf(ctx.root);
            var shelf = ctx.shelves.find(function(s) { return String(s.id) === String(ctx.current); });
            var title = ctx.panel.querySelector('.mz-3d-title');

            if (!shelf) {
                title.innerHTML = '';
                fitHeight(ctx);
                WmsShelf3d.render(ctx.stage, { columns: [], empty: 'Chưa có kệ/tủ nào được khai lưới vị trí ở Dữ Liệu Gốc → Định Khu.' });
                return;
            }

            var st = statOf(ctx, shelf, f);
            title.innerHTML = '<i class="fas fa-layer-group"></i> ' + esc(shelf.name || shelf.code || 'Kệ/Tủ') +
                (shelf.code ? '<span class="tag">' + esc(shelf.code) + '</span>' : '') +
                '<span class="tag">' + shelf.columnList.length + ' cột</span>' +
                '<span class="tag">' + st.filled + '/' + st.locations + ' vị trí có hàng · ' + st.lots + ' mã</span>' +
                (st.alerts ? '<span class="tag is-alert">' + st.alerts + ' cần chú ý</span>' : '') +
                compatTag(st) + sharedTag(st) +
                (f.active ? '<span class="tag">' + st.hits + ' vị trí khớp bộ lọc</span>' : '') +
                unzonedTag(ctx);

            fitHeight(ctx);
            WmsShelf3d.render(ctx.stage, shelfModel(ctx, shelf, f, false));
            ctx.stage.querySelector('.w3d-legend').innerHTML = legend(ctx);
        }

        /* ---------- chế độ Mặt bằng: cả kho/phòng theo mặt bằng đã khai ở Định Khu ---------- */

        // Kích thước gợi ý cho kệ chưa đặt trên mặt bằng (giống Định Khu): 0,25 m mỗi ô ngang, 0,3 m mỗi dãy sâu.
        function defaultSize(shelf) {
            var width = 0, depth = 1;
            shelf.columnList.forEach(function(c) {
                var widest = 1;
                c.tierList.forEach(function(t) {
                    widest = Math.max(widest, t.max);
                    depth = Math.max(depth, t.depth);
                });
                width += widest * 0.25 + 0.1;
            });
            return { width: Math.max(Math.round(width * 10) / 10, 0.6), depth: Math.max(Math.round((depth * 0.3 + 0.1) * 10) / 10, 0.4) };
        }

        // Gom kệ theo kho/phòng. Kho đã khai mặt bằng: kệ đặt đúng vị trí, kệ chưa đặt liệt kê riêng. Kho chưa khai:
        // xếp tạm các kệ thành một hàng để vẫn xem / tìm được trên 3D.
        function buildRooms(ctx) {
            var rooms = {};
            ctx.shelves.forEach(function(shelf) {
                var key = shelf.warehouseKey || '0';
                var room = rooms[key] = rooms[key] || { key: key, wh: shelf.warehouse, shelves: [] };
                room.shelves.push(shelf);
            });
            // Kệ của module khác chỉ vẽ mờ trong kho/phòng đã có kệ của loại này
            (ctx.ghosts || []).forEach(function(shelf) {
                var room = rooms[shelf.warehouseKey || '0'];
                if (room) (room.ghosts = room.ghosts || []).push(shelf);
            });

            return values(rooms).map(function(room) {
                var wh = room.wh;
                // layout_room = App\Support\RoomLayout::payload(): đa giác các góc phòng + cửa trên một cạnh
                var plan = wh.layout_room || null;
                var width = plan ? Number(plan.width) : Number(wh.layout_width) || 0;
                var depth = plan ? Number(plan.depth) : Number(wh.layout_depth) || 0;
                room.items = [];
                room.unplaced = [];

                if (width > 0 && depth > 0) {
                    room.width = width;
                    room.depth = depth;
                    room.polygon = plan ? plan.polygon : [[0, 0], [width, 0], [width, depth], [0, depth]];
                    room.door = plan ? plan.door : (wh.layout_door_wall ? { wall: wh.layout_door_wall, offset: Number(wh.layout_door_offset) || 0, width: 1 } : null);
                    room.shaped = plan ? !plan.is_rectangle : false;
                    room.shelves.concat(room.ghosts || []).forEach(function(shelf) {
                        if (shelf.layout_x == null || shelf.layout_x === '') {
                            if (!shelf.ghost) room.unplaced.push(shelf);
                            return;
                        }
                        room.items.push({
                            ghost: !!shelf.ghost,
                            shelf: shelf, x: Number(shelf.layout_x), y: Number(shelf.layout_y),
                            width: Number(shelf.layout_width) || defaultSize(shelf).width,
                            depth: Number(shelf.layout_depth) || defaultSize(shelf).depth,
                            height: Number(shelf.layout_height) || 0,
                            // Tủ xếp chồng: độ cao đáy so với sàn (App\Support\ShelfStack)
                            base: Number(shelf.layout_base) || 0,
                            rotation: Number(shelf.layout_rotation) || 0
                        });
                    });
                } else {
                    room.virtual = true;
                    var x = 0.5, deepest = 0.4;
                    room.shelves.concat(room.ghosts || []).forEach(function(shelf) {
                        var size = defaultSize(shelf);
                        room.items.push({ ghost: !!shelf.ghost, shelf: shelf, x: x + size.width / 2, y: 0.5 + size.depth / 2, width: size.width, depth: size.depth, rotation: 0 });
                        x += size.width + 0.6;
                        deepest = Math.max(deepest, size.depth);
                    });
                    room.width = Math.max(Math.ceil(x - 0.1), 4);
                    room.depth = Math.max(Math.ceil(deepest + 2), 3);
                    room.polygon = [[0, 0], [room.width, 0], [room.width, room.depth], [0, room.depth]];
                    room.door = null;
                }
                return room;
            }).sort(function(a, b) {
                return String(a.wh.name || '').localeCompare(String(b.wh.name || ''), 'vi');
            });
        }

        function roomStat(ctx, room, f) {
            var acc = { locations: 0, filled: 0, lots: 0, alerts: 0, hits: 0, compat: 0, shared: 0, byShelf: {} };
            room.shelves.forEach(function(shelf) {
                var st = statOf(ctx, shelf, f);
                acc.byShelf[shelf.id] = st;
                ['locations', 'filled', 'lots', 'alerts', 'hits', 'compat', 'shared'].forEach(function(k) { acc[k] += st[k]; });
            });
            return acc;
        }

        function currentRoom(ctx) {
            return ctx.rooms.find(function(room) { return room.key === String(ctx.room); }) || ctx.rooms[0] || null;
        }

        // Hàng hoá khớp từ khoá trên một kệ: tên, mã xuất nhập, tồn, vị trí - để hiện thẻ chi tiết trên đầu kệ ở Mặt bằng.
        // Vị trí khớp theo mã vị trí / tên kệ (không theo tên hàng) thì liệt kê mọi hàng đang nằm ở vị trí đó.
        var CARD_LINES = 4;

        function hitCard(ctx, shelf, f) {
            var lines = [];
            shelf.columnList.forEach(function(c) {
                c.tierList.forEach(function(t) {
                    t.cells.forEach(function(cell) {
                        var node = ctx.nodes['L' + cell.loc.id];
                        if (!node || node.state === 'empty' || !matches(f, node)) return;
                        var items = node.items || node.preview || [];
                        var own = f.q ? items.filter(function(x) {
                            return [x.name, x.material_name, x.code, x.sub].join(' ').toLowerCase().indexOf(f.q) >= 0;
                        }) : items;
                        (own.length ? own : items).forEach(function(x) {
                            lines.push({
                                name: x.name || x.material_name || x.chem_name || '—',
                                code: x.code || '',
                                qty: x.remaining != null && x.remaining !== '' ? (typeof x.remaining === 'number' || /^-?[\d.]+$/.test(String(x.remaining))
                                    ? Number(x.remaining).toLocaleString('en-US', { maximumFractionDigits: 4 }) : String(x.remaining)) + (x.unit ? ' ' + x.unit : '') : '',
                                loc: cell.loc.code || node.code || ''
                            });
                        });
                    });
                });
            });
            if (!lines.length) return null;
            return {
                title: shelf.code || shelf.name || '',
                count: lines.length + ' khớp',
                lines: lines.slice(0, CARD_LINES),
                more: Math.max(0, lines.length - CARD_LINES)
            };
        }

        function renderRoomStage(ctx) {
            var f = filterOf(ctx.root);
            var room = currentRoom(ctx);
            var title = ctx.panel.querySelector('.mz-3d-title');

            if (!room) {
                title.innerHTML = '';
                fitHeight(ctx);
                WmsShelf3d.render(ctx.stage, { columns: [], empty: 'Chưa có kệ/tủ nào được khai lưới vị trí ở Dữ Liệu Gốc → Định Khu.' });
                return;
            }

            var st = roomStat(ctx, room, f);
            title.innerHTML = '<i class="fas fa-vector-square"></i> ' + esc(room.wh.name || 'Kho/Phòng') +
                (room.wh.code ? '<span class="tag">' + esc(room.wh.code) + '</span>' : '') +
                '<span class="tag">' + (room.virtual ? 'Chưa khai mặt bằng' : 'Phòng ' + room.width + ' × ' + room.depth + ' m' +
                    (room.shaped ? ' · ' + room.polygon.length + ' góc' : '')) + '</span>' +
                '<span class="tag">' + room.shelves.length + ' kệ/tủ</span>' +
                (room.items.length > room.shelves.length ? '<span class="tag">' + (room.items.length - room.shelves.length) + ' kệ module khác (mờ)</span>' : '') +
                '<span class="tag">' + st.filled + '/' + st.locations + ' vị trí có hàng · ' + st.lots + ' mã</span>' +
                (st.alerts ? '<span class="tag is-alert">' + st.alerts + ' cần chú ý</span>' : '') +
                compatTag(st) + sharedTag(st) +
                (f.active ? '<span class="tag">' + st.hits + ' vị trí khớp bộ lọc</span>' : '') +
                unzonedTag(ctx);

            fitHeight(ctx);
            var seeking = f.q !== '' || f.k !== '';
            WmsShelf3d.renderRoom(ctx.stage, {
                width: room.width, depth: room.depth, polygon: room.polygon, door: room.door, tierMetre: 0.4,
                empty: 'Kho/phòng này chưa đặt kệ/tủ nào trên mặt bằng.',
                shelves: room.items.map(function(item) {
                    if (item.ghost) {
                        return {
                            ghost: true,
                            label: (item.shelf.code || item.shelf.name || '') + ' · ' + item.shelf.ghost,
                            x: item.x, y: item.y, width: item.width, depth: item.depth, height: item.height, base: item.base, rotation: item.rotation,
                            model: shelfModel(ctx, item.shelf, f, true)
                        };
                    }
                    var hits = st.byShelf[item.shelf.id].hits;
                    var clashes = st.byShelf[item.shelf.id].compat;
                    return {
                        key: String(item.shelf.id),
                        label: (clashes ? '⚠ ' : '') + (item.shelf.code || item.shelf.name || '') + (f.active && hits ? ' · ' + hits + ' khớp' : '') +
                            (clashes ? ' · ' + clashes + ' tương kỵ' : ''),
                        clash: clashes > 0,
                        x: item.x, y: item.y, width: item.width, depth: item.depth, height: item.height, base: item.base, rotation: item.rotation,
                        selected: f.active && hits > 0,
                        // Đang tìm (gõ / quét mã): thẻ chi tiết hàng khớp thay cho nhãn mã kệ
                        card: seeking && hits ? hitCard(ctx, item.shelf, f) : null,
                        model: shelfModel(ctx, item.shelf, f, true)
                    };
                })
            });
            ctx.stage.querySelector('.w3d-legend').innerHTML = legend(ctx) +
                (f.active ? '<span><i style="background:' + HIT_COLOR + '"></i>Khớp bộ lọc / tìm kiếm</span>' : '');
        }

        // Sơ đồ mặt bằng thu nhỏ: kệ khớp bộ lọc sáng lên, bấm vào kệ để xem 3D riêng kệ đó.
        function planMarkup(ctx, room, st, f, width) {
            var sc = Math.min(width / room.width, 200 / room.depth);
            var shaped = room.polygon && !room.virtual;
            var html = '<div class="mz-plan' + (shaped ? ' is-poly' : '') + (f.q || f.k ? ' is-seek' : '') + '" style="width:' + (room.width * sc) +
                'px;height:' + (room.depth * sc) + 'px;background-size:' + sc + 'px ' + sc + 'px">';

            if (shaped) {
                var pts = room.polygon.map(function(p) { return (p[0] * sc).toFixed(1) + ',' + (p[1] * sc).toFixed(1); }).join(' ');
                var id = 'mzg' + Math.random().toString(36).slice(2, 8);
                html += '<svg class="mz-plan-svg" width="' + (room.width * sc) + '" height="' + (room.depth * sc) + '">' +
                    '<defs><pattern id="' + id + '" width="' + sc + '" height="' + sc + '" patternUnits="userSpaceOnUse">' +
                    '<path d="M ' + sc + ' 0 L 0 0 0 ' + sc + '" fill="none" stroke="rgba(46,123,196,0.16)" stroke-width="1"/></pattern></defs>' +
                    '<polygon points="' + pts + '" fill="#fff"/><polygon points="' + pts + '" fill="url(#' + id + ')" stroke="#2E7BC4" stroke-width="2"/>';
                var door = room.door;
                if (door && door.edge != null && room.polygon[door.edge]) {
                    var P = room.polygon[door.edge], Q = room.polygon[(door.edge + 1) % room.polygon.length];
                    var len = Math.hypot(Q[0] - P[0], Q[1] - P[1]) || 1;
                    var a0 = door.offset / len, a1 = (door.offset + door.width) / len;
                    html += '<line x1="' + ((P[0] + (Q[0] - P[0]) * a0) * sc).toFixed(1) + '" y1="' + ((P[1] + (Q[1] - P[1]) * a0) * sc).toFixed(1) +
                        '" x2="' + ((P[0] + (Q[0] - P[0]) * a1) * sc).toFixed(1) + '" y2="' + ((P[1] + (Q[1] - P[1]) * a1) * sc).toFixed(1) +
                        '" stroke="#17B8D4" stroke-width="5" stroke-dasharray="3 2"><title>Cửa ra vào</title></line>';
                }
                html += '</svg>';
            } else if (room.door && room.door.wall) {
                var dw = room.door.width * sc, off = room.door.offset * sc, t = 6, pos;
                if (room.door.wall === 'top') pos = 'left:' + off + 'px;top:-4px;width:' + dw + 'px;height:' + t + 'px';
                if (room.door.wall === 'bottom') pos = 'left:' + off + 'px;bottom:-4px;width:' + dw + 'px;height:' + t + 'px';
                if (room.door.wall === 'left') pos = 'top:' + off + 'px;left:-4px;height:' + dw + 'px;width:' + t + 'px';
                if (room.door.wall === 'right') pos = 'top:' + off + 'px;right:-4px;height:' + dw + 'px;width:' + t + 'px';
                html += '<span class="mz-plan-door" style="' + pos + '" title="Cửa ra vào"></span>';
            }

            // Tủ xếp chồng (cùng tâm) gộp thành một khối trên sơ đồ: trạng thái cộng dồn, nhãn ×N
            var stacks = {};
            room.items.forEach(function(item) {
                var key = item.x.toFixed(2) + '|' + item.y.toFixed(2);
                (stacks[key] = stacks[key] || []).push(item);
            });

            values(stacks).forEach(function(stack) {
                stack.sort(function(a, b) { return (a.ghost ? 1 : 0) - (b.ghost ? 1 : 0) || (a.base || 0) - (b.base || 0); });
                var own = stack.filter(function(i) { return !i.ghost; });
                // Nhấp đúp mở tủ đầu tiên có vị trí khớp, không lọc thì tủ dưới cùng
                var item = (f.active && own.filter(function(i) { return st.byShelf[i.shelf.id].hits; })[0]) || stack[0];
                var many = stack.length > 1 ? '<i class="mz-plan-many" style="transform:rotate(' + (-item.rotation) + 'deg)">×' + stack.length + '</i>' : '';
                var codes = stack.length > 1 ? 'Chồng ' + stack.length + ' tủ (từ dưới lên): ' + stack.slice()
                    .sort(function(a, b) { return (a.base || 0) - (b.base || 0); })
                    .map(function(i) { return i.shelf.code || i.shelf.name || ''; }).join(', ') + ' · ' : '';
                if (item.ghost) {
                    html += '<span class="mz-plan-shelf is-ghost" title="' + esc(codes + (item.shelf.code || '') + ' - ' + (item.shelf.name || '') + ' · kệ của module ' + item.shelf.ghost + ', không thuộc màn hình này') + '"' +
                        ' style="left:' + ((item.x - item.width / 2) * sc) + 'px;top:' + ((item.y - item.depth / 2) * sc) + 'px;width:' +
                        (item.width * sc) + 'px;height:' + (item.depth * sc) + 'px;transform:rotate(' + item.rotation + 'deg)">' +
                        '<span style="transform:translate(-50%,-50%) rotate(' + (-item.rotation) + 'deg)">' + esc(item.shelf.code || '') +
                        '<br>' + esc(item.shelf.ghost) + '</span>' + many + '</span>';
                    return;
                }
                var ss = { hits: 0, compat: 0, alerts: 0, filled: 0, locations: 0, shared: 0 };
                own.forEach(function(i) {
                    Object.keys(ss).forEach(function(k) { ss[k] += st.byShelf[i.shelf.id][k] || 0; });
                });
                var cls = (f.active ? (ss.hits ? ' is-hit' : ' is-miss') : (ss.compat ? ' is-compat' : (ss.alerts ? ' is-alert' : (ss.filled ? ' is-stocked' : '')))) +
                    (ss.shared ? ' is-share' : '');
                html += '<button type="button" class="mz-plan-shelf' + cls + '" data-plan-shelf="' + esc(item.shelf.id) + '"' +
                    ' title="' + esc((codes || (item.shelf.code || '') + ' - ' + (item.shelf.name || '') + ' · ') + ss.filled + '/' + ss.locations +
                    ' vị trí có hàng' + (ss.compat ? ' · ' + ss.compat + ' vị trí tương kỵ' : '') +
                    (ss.shared ? ' · ' + ss.shared + ' vị trí chia sẻ' : '') +
                    (f.active ? ' · ' + ss.hits + ' khớp' : '') + ' · nhấp đúp để xem 3D kệ ' + (codes ? item.shelf.code || '' : 'này')) + '"' +
                    ' style="left:' + ((item.x - item.width / 2) * sc) + 'px;top:' + ((item.y - item.depth / 2) * sc) + 'px;width:' +
                    (item.width * sc) + 'px;height:' + (item.depth * sc) + 'px;transform:rotate(' + item.rotation + 'deg)">' +
                    '<span style="transform:translate(-50%,-50%) rotate(' + (-item.rotation) + 'deg)">' + esc(item.shelf.code || '') + '</span>' + many + '</button>';
            });

            return html + '</div>';
        }

        function renderRoomList(ctx) {
            var f = filterOf(ctx.root);
            var list = ctx.panel.querySelector('.mz-3d-list');

            if (!ctx.rooms.length) {
                list.innerHTML = '<div class="mz-3d-none">Chưa có kho/phòng nào có vị trí.</div>';
                return;
            }

            var stats = {};
            ctx.rooms.forEach(function(room) { stats[room.key] = roomStat(ctx, room, f); });

            // Lọc mà kho đang xem không còn vị trí khớp thì nhảy sang kho đầu tiên có vị trí khớp.
            var room = currentRoom(ctx);
            if (f.active && room && !stats[room.key].hits) {
                var first = ctx.rooms.find(function(r) { return stats[r.key].hits > 0; });
                if (first) ctx.room = first.key;
            }
            room = currentRoom(ctx);
            ctx.room = room.key;

            var html = ctx.rooms.map(function(r) {
                var st = stats[r.key];
                return '<button type="button" class="mz-3d-room' + (r === room ? ' is-active' : '') + (f.active && !st.hits ? ' is-miss' : '') +
                    '" data-z3d-room="' + esc(r.key) + '">' +
                    '<span class="nm"><i class="fas fa-warehouse" style="color: var(--primary-light)"></i>' + esc(r.wh.name || 'Kho/Phòng') +
                    (f.active && st.hits ? '<span class="hit">' + st.hits + '</span>' : '') + '</span>' +
                    '<span class="sub">' + (r.wh.code ? esc(r.wh.code) + ' · ' : '') + r.shelves.length + ' kệ/tủ · ' +
                    st.filled + '/' + st.locations + ' vị trí có hàng' +
                    (st.compat ? ' · <span class="compat">' + st.compat + ' tương kỵ</span>' : '') + '</span>' +
                    '</button>';
            }).join('');

            var width = Math.max(list.clientWidth - 24, 180);
            html += '<div class="mz-plan-box"><div class="mz-plan-head"><i class="fas fa-vector-square mr-1"></i>Mặt bằng ' + esc(room.wh.code || room.wh.name || '') + '</div>' +
                planMarkup(ctx, room, stats[room.key], f, width) +
                (room.virtual ? '<div class="mz-plan-note is-warn">Chưa khai mặt bằng ở Dữ Liệu Gốc → Định Khu: đang xếp tạm các kệ thành một hàng.</div>' : '') +
                (room.unplaced.length ? '<div class="mz-plan-note is-warn">Chưa đặt trên mặt bằng: ' +
                    room.unplaced.map(function(shelf) { return esc(shelf.code || shelf.name); }).join(', ') + '</div>' : '') +
                '</div>';
            list.innerHTML = html;
        }

        function renderMain(ctx) {
            if (ctx.mode === 'room') renderRoomStage(ctx);
            else renderStage(ctx);
        }

        function renderList(ctx) {
            var f = filterOf(ctx.root);
            var list = ctx.panel.querySelector('.mz-3d-list');
            var lastWh = null;
            var html = '';

            if (!ctx.shelves.length) {
                list.innerHTML = '<div class="mz-3d-none">Chưa có kệ/tủ nào có vị trí.</div>';
                return;
            }

            // Lọc mà kệ đang xem không còn vị trí khớp thì nhảy sang kệ đầu tiên có vị trí khớp.
            var stats = {};
            ctx.shelves.forEach(function(s) { stats[s.id] = statOf(ctx, s, f); });
            if (f.active && ctx.current != null && !stats[ctx.current].hits) {
                var first = ctx.shelves.find(function(s) { return stats[s.id].hits > 0; });
                if (first) ctx.current = first.id;
            }

            ctx.shelves.forEach(function(s) {
                var st = stats[s.id];
                if (s.warehouse.name !== lastWh) {
                    lastWh = s.warehouse.name;
                    html += '<div class="mz-3d-wh"><i class="fas fa-warehouse"></i>' + esc(lastWh) + '</div>';
                }
                var pct = st.locations ? Math.round(st.filled / st.locations * 100) : 0;
                html += '<button type="button" class="mz-3d-shelf' + (String(s.id) === String(ctx.current) ? ' is-active' : '') +
                    (f.active && !st.hits ? ' is-miss' : '') + '" data-shelf="' + esc(s.id) + '">' +
                    '<span class="nm"><i class="fas fa-layer-group" style="color: var(--primary-light)"></i>' +
                    esc(s.name || s.code || 'Kệ/Tủ') + (f.active && st.hits ? '<span class="hit">' + st.hits + '</span>' : '') + '</span>' +
                    '<span class="sub">' + (s.code ? esc(s.code) + ' · ' : '') + st.filled + '/' + st.locations + ' vị trí có hàng' +
                    (st.alerts ? ' · <span class="alert">' + st.alerts + ' cần chú ý</span>' : '') +
                    (st.compat ? ' · <span class="compat"><i class="fas fa-exclamation-triangle"></i> ' + st.compat + ' tương kỵ</span>' : '') + '</span>' +
                    '<span class="mz-3d-bar"><span style="width:' + pct + '%"></span></span>' +
                    '</button>';
            });
            list.innerHTML = html;
        }

        function refresh(ctx) {
            if (ctx.mode === '3d') {
                renderList(ctx);
                renderStage(ctx);
                seek(ctx);
            } else if (ctx.mode === 'room') {
                renderRoomList(ctx);
                renderRoomStage(ctx);
                seek(ctx);
            }
        }

        function setMode(ctx, mode) {
            ctx.mode = mode === '3d' || mode === 'room' ? mode : 'cards';
            write(ctx.modeKey, ctx.mode);
            ctx.root.classList.toggle('mz-mode-3d', ctx.mode !== 'cards');
            ctx.root.classList.toggle('mz-mode-room', ctx.mode === 'room');
            ctx.root.querySelectorAll('[data-mz-view]').forEach(function(btn) {
                btn.classList.toggle('is-active', btn.getAttribute('data-mz-view') === ctx.mode);
            });
            refresh(ctx);
        }

        // Bề ngang cột danh sách kệ/tủ: '' = mặc định 260px, 0 = ẩn hẳn (tay kéo vẫn còn để kéo ra lại).
        function applySide(ctx, value) {
            var width = value === '' || value == null ? null : Number(value);
            ctx.panel.classList.toggle('is-side-off', width === 0);
            if (width == null || isNaN(width)) ctx.panel.style.removeProperty('--mz3d-side');
            else ctx.panel.style.setProperty('--mz3d-side', width + 'px');
        }

        // Tay kéo dưới khung 3D (chiều cao) và giữa danh sách / khung (bề ngang danh sách); máy nhớ cỡ đã kéo,
        // nhấp đúp tay kéo trả về tự động.
        function bindResize(ctx) {
            var panel = ctx.panel;
            if (panel._z3dResizeBound) {
                panel._z3dResizeBound.ctx = ctx;
                return;
            }
            var bound = panel._z3dResizeBound = { ctx: ctx };
            var drag = null;

            panel.addEventListener('pointerdown', function(event) {
                var grip = event.target.closest('.mz-3d-grip, .mz-3d-split');
                if (!grip || event.button !== 0) return;
                event.preventDefault();
                var stage = panel.querySelector('.mz-3d-main .w3d');
                var list = panel.querySelector('.mz-3d-list');
                drag = {
                    el: grip,
                    height: grip.classList.contains('mz-3d-grip'),
                    x: event.clientX,
                    y: event.clientY,
                    start: grip.classList.contains('mz-3d-grip') ? stage.getBoundingClientRect().height
                        : (panel.classList.contains('is-side-off') ? 0 : list.getBoundingClientRect().width)
                };
                grip.classList.add('is-active');
                document.body.classList.add('mz-resizing');
                try { grip.setPointerCapture(event.pointerId); } catch (err) { /* sự kiện giả lập không có con trỏ thật */ }
            });

            panel.addEventListener('pointermove', function(event) {
                if (!drag) return;
                var c = bound.ctx;
                if (drag.height) {
                    c.userHeight = Math.max(MIN_HEIGHT, Math.min(3000, Math.round(drag.start + event.clientY - drag.y)));
                    fitHeight(c);
                } else {
                    var max = Math.max(160, panel.getBoundingClientRect().width * 0.5);
                    var width = Math.round(drag.start + event.clientX - drag.x);
                    // kéo gần hết sang trái thì ẩn danh sách, khung 3D chiếm cả bề ngang
                    drag.side = width < 120 ? 0 : Math.min(max, Math.max(160, width));
                    applySide(c, drag.side);
                }
            });

            var end = function() {
                if (!drag) return;
                var c = bound.ctx;
                drag.el.classList.remove('is-active');
                document.body.classList.remove('mz-resizing');
                if (drag.height) write(HEIGHT_KEY, String(c.userHeight));
                else if (drag.side != null) write(SIDE_KEY, String(drag.side));
                drag = null;
            };
            panel.addEventListener('pointerup', end);
            panel.addEventListener('pointercancel', end);

            panel.addEventListener('dblclick', function(event) {
                var grip = event.target.closest('.mz-3d-grip, .mz-3d-split');
                if (!grip) return;
                var c = bound.ctx;
                if (grip.classList.contains('mz-3d-grip')) {
                    c.userHeight = 0;
                    write(HEIGHT_KEY, '0');
                    fitHeight(c);
                } else {
                    write(SIDE_KEY, '');
                    applySide(c, '');
                }
            });
        }

        function init(root, opts) {
            if (!root || !window.WmsShelf3d) return;
            var $root = $(root);
            $root.off('.z3d');

            // Nút Thẻ | 3D đứng đầu nhóm công cụ; khung 3D nằm ngay dưới hàng bộ lọc.
            var tools = root.querySelector('.mz-tools');
            if (tools && !tools.querySelector('.mz-view')) {
                tools.insertAdjacentHTML('afterbegin', '<div class="mz-view" role="group" aria-label="Kiểu sơ đồ">' +
                    '<button type="button" data-mz-view="cards"><i class="fas fa-th-large mr-1"></i>Thẻ</button>' +
                    '<button type="button" data-mz-view="3d" title="Xem 3D từng kệ/tủ"><i class="fas fa-cube mr-1"></i>3D</button>' +
                    '<button type="button" data-mz-view="room" title="Xem cả kho/phòng theo mặt bằng"><i class="fas fa-vector-square mr-1"></i>Mặt bằng</button></div>');
            } else if (tools && !tools.querySelector('[data-mz-view="room"]')) {
                tools.querySelector('.mz-view').insertAdjacentHTML('beforeend',
                    '<button type="button" data-mz-view="room" title="Xem cả kho/phòng theo mặt bằng"><i class="fas fa-vector-square mr-1"></i>Mặt bằng</button>');
            }
            var panel = root.querySelector('.mz-3d');
            if (!panel) {
                // Chip lọc giờ nằm trong .mz-head (chung dòng với công cụ) - khung 3D đặt ngay dưới dòng đó
                var filters = root.querySelector('.mz-head') || root.querySelector('.mz-filters');
                var holder = document.createElement('div');
                holder.className = 'mz-3d';
                holder.innerHTML = '<aside class="mz-3d-list"></aside>' +
                    '<div class="mz-3d-split" title="Kéo để đổi bề ngang danh sách kệ/tủ (kéo hết sang trái để ẩn) · nhấp đúp về mặc định"></div>' +
                    '<div class="mz-3d-main"><div class="mz-3d-title"></div>' +
                    '<div class="w3d" title="Kéo chuột để xoay · bấm thùng hàng để xem chi tiết">' +
                    WmsShelf3d.markup({
                        tools: '<div class="w3d-group" role="group" aria-label="Tô màu theo">' +
                            '<button type="button" data-z3d-color="state">Tình trạng</button>' +
                            '<button type="button" data-z3d-color="zone">Loại định khu</button></div>' +
                            // Nhãn vị trí (mã ô A1, B2...) trên mọi ô của tủ - chỉ có ở chế độ Mặt bằng
                            '<div class="w3d-group mz-codes-group" role="group" aria-label="Nhãn vị trí">' +
                            '<button type="button" data-z3d-codes title="Bật / tắt mã vị trí trên từng ô của tủ (vẽ cả ô trống)">' +
                            '<i class="fas fa-tags mr-1"></i>Nhãn vị trí</button></div>'
                    }) + '</div>' +
                    '<div class="mz-3d-grip" title="Kéo để đổi chiều cao khung · nhấp đúp về chiều cao tự động"></div></div>';
                if (filters) filters.insertAdjacentElement('afterend', holder);
                else root.appendChild(holder);
                panel = holder;
            }

            var zoneTypes = $root.data('zone-types') || {};
            var zoneLabels = $.extend({}, opts.zoneLabels || {});
            root.querySelectorAll('.mz-zt-filter[data-zone-type]').forEach(function(btn) {
                var type = btn.getAttribute('data-zone-type');
                if (type && type !== '*') {
                    zoneLabels[type] = btn.textContent.trim();
                    if (!zoneTypes[type]) zoneTypes[type] = { bg: getComputedStyle(btn).getPropertyValue('--zt').trim() || NONE_COLOR };
                }
            });

            var ctx = {
                root: root,
                panel: panel,
                stage: panel.querySelector('.w3d'),
                nodes: opts.nodes || {},
                // Trang bật đối chiếu tương kỵ (Tồn Kho Hoá Chất): chú thích thêm "Tương kỵ cùng tầng"
                compat: !!opts.compat,
                // Có ô chia sẻ giữa 2 bộ phận (LocationShare) thì chú thích thêm "Vị trí chia sẻ"
                hasShare: values(asMap((opts.zones || {}).locations)).some(function(loc) { return !!shareOf(loc); }),
                zoneTypes: zoneTypes,
                zoneLabels: zoneLabels,
                shelves: buildShelves(opts.zones || {}),
                color: read(COLOR_KEY, 'state') === 'zone' ? 'zone' : 'state',
                codes: read(CODES_KEY, '1') !== '0',
                mode: 'cards',
                // Trang khác (tra cứu công khai) nhớ kiểu xem riêng, không lẫn với màn hình Tồn Kho
                modeKey: opts.modeKey || MODE_KEY,
                current: null,
                // Mã còn tồn chưa xếp vị trí (khối riêng ở chế độ Thẻ) - nhắc ở tiêu đề khung 3D
                unzoned: root.querySelectorAll('.mz-unzoned .mz-cell').length,
                // Chiều cao khung / bề ngang danh sách người dùng đã kéo (0 / rỗng = tự động)
                userHeight: Number(read(HEIGHT_KEY, '0')) || 0
            };
            applySide(ctx, read(SIDE_KEY, ''));
            bindResize(ctx);

            // Mặc định mở kệ đầu tiên đang có hàng, và kho/phòng chứa kệ đó.
            var firstStocked = ctx.shelves.find(function(s) { return statOf(ctx, s, { active: false }).filled > 0; });
            ctx.current = (firstStocked || ctx.shelves[0] || {}).id;
            if (ctx.current === undefined) ctx.current = null;
            var taken = {};
            ctx.shelves.forEach(function(sh) { taken[sh.id] = true; });
            ctx.ghosts = buildGhosts(opts.zones || {}, taken);
            ctx.rooms = buildRooms(ctx);
            ctx.room = firstStocked ? firstStocked.warehouseKey : (ctx.rooms[0] ? ctx.rooms[0].key : null);

            panel.querySelectorAll('[data-z3d-color]').forEach(function(btn) {
                btn.classList.toggle('active', btn.getAttribute('data-z3d-color') === ctx.color);
            });

            $root.on('click.z3d', '[data-mz-view]', function() {
                setMode(ctx, this.getAttribute('data-mz-view'));
            });
            // Nhãn "N mã chưa xếp vị trí" -> về chế độ Thẻ, mở khối đó (bấm đầu khối để zoneGrid nhớ trạng thái mở)
            $root.on('click.z3d', '.mz-3d-unzoned', function() {
                setMode(ctx, 'cards');
                $root.find('.mz-unzoned.is-closed .mz-unzoned-head').trigger('click');
                var block = root.querySelector('.mz-unzoned');
                if (block) block.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
            $root.on('click.z3d', '.mz-3d-shelf', function() {
                ctx.current = this.getAttribute('data-shelf');
                refresh(ctx);
            });
            var syncCodes = function() {
                panel.querySelectorAll('[data-z3d-codes]').forEach(function(btn) { btn.classList.toggle('active', ctx.codes); });
            };
            syncCodes();
            $root.on('click.z3d', '[data-z3d-codes]', function() {
                ctx.codes = !ctx.codes;
                write(CODES_KEY, ctx.codes ? '1' : '0');
                syncCodes();
                renderMain(ctx);
            });
            $root.on('click.z3d', '[data-z3d-color]', function() {
                ctx.color = this.getAttribute('data-z3d-color') === 'zone' ? 'zone' : 'state';
                write(COLOR_KEY, ctx.color);
                panel.querySelectorAll('[data-z3d-color]').forEach(function(btn) {
                    btn.classList.toggle('active', btn.getAttribute('data-z3d-color') === ctx.color);
                });
                renderMain(ctx);
            });
            // Chế độ Mặt bằng: chọn kho/phòng; NHẤP ĐÚP kệ trên sơ đồ thu nhỏ hoặc trên 3D (ngoài thùng hàng) = xem 3D riêng kệ
            // đó (nhấp một lần không chuyển, để đang xoay / đi Di chuyển vào kho lỡ tay bấm trúng tủ không bị đổi khung).
            $root.on('click.z3d', '[data-z3d-room]', function() {
                ctx.room = this.getAttribute('data-z3d-room');
                refresh(ctx);
            });
            $root.on('dblclick.z3d', '[data-plan-shelf]', function() {
                ctx.current = this.getAttribute('data-plan-shelf');
                setMode(ctx, '3d');
            });
            $root.on('dblclick.z3d', '[data-w3d-shelf]', function(event) {
                if ($(event.target).closest('[data-w3d-key]').length) return;
                ctx.current = this.getAttribute('data-w3d-shelf');
                setMode(ctx, '3d');
            });
            // Bộ lọc của sơ đồ thẻ đổi thì vẽ lại sau khi trang đã cập nhật trạng thái nút.
            $root.on('click.z3d', '.mz-filter', function() { setTimeout(function() { refresh(ctx); }, 0); });
            $root.on('input.z3d', '.mz-search input', function() {
                clearTimeout(ctx.timer);
                ctx.timer = setTimeout(function() { refresh(ctx); }, 200);
            });
            // Máy quét cầm tay / nút camera (pages.shared.cameraScan) điền mã rồi bấm Enter: lọc ngay, bôi đen mã để lần
            // quét sau ghi đè lên.
            $root.on('keydown.z3d', '.mz-search input', function(event) {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                $(this).trigger('input');
                this.select();
            });
            // Mở to / thu về khung 3D (bộ vẽ đặt lại khung nhìn) khi đang tìm: bay lại tới các vị trí khớp.
            if (ctx.stage._z3dFull) ctx.stage.removeEventListener('w3d:full', ctx.stage._z3dFull);
            ctx.stage._z3dFull = function() {
                if (ctx.zoomed) WmsShelf3d.focus(ctx.stage, { maxZoom: seekZoom(ctx) });
            };
            ctx.stage.addEventListener('w3d:full', ctx.stage._z3dFull);
            // Đổi cỡ cửa sổ / tab vừa hiện ra thì tính lại chiều cao khung 3D.
            if (root._z3dResize) window.removeEventListener('resize', root._z3dResize);
            root._z3dResize = function() {
                clearTimeout(ctx.resizeTimer);
                ctx.resizeTimer = setTimeout(function() { fitHeight(ctx); }, 150);
            };
            window.addEventListener('resize', root._z3dResize);
            if (window.ResizeObserver) {
                if (root._z3dObserver) root._z3dObserver.disconnect();
                root._z3dObserver = new ResizeObserver(function() {
                    window.requestAnimationFrame(function() { fitHeight(ctx); });
                });
                root._z3dObserver.observe(panel);
            }
            // Bấm thùng hàng = bấm thẻ vị trí tương ứng (mở hộp chi tiết của trang), hoặc gọi opts.open(key) nếu trang tự mở.
            $root.on('click.z3d', '[data-w3d-key]', function() {
                var key = this.getAttribute('data-w3d-key');
                if (typeof opts.open === 'function') {
                    opts.open(key);
                    return;
                }
                var card = root.querySelector('.mz-slot[data-key="' + key + '"]');
                if (card) $(card).trigger('click');
            });

            setMode(ctx, read(ctx.modeKey, opts.defaultMode || 'cards'));
        }

        window.invZone3d = { init: init };
    })();
</script>
@endonce
