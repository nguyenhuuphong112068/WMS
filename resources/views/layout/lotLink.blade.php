{{--
| MÃ XUẤT NHẬP / MÃ ỐNG CHUẨN BẤM ĐƯỢC Ở MỌI TRANG
| Quét chữ trên trang (cả phần nạp sau: bảng AJAX, modal, DataTables vẽ lại) và bọc mỗi mã
| xuất nhập (C-09-XXXXXXXXXX, M-…, P-…) hoặc mã ống chuẩn (QC1VKN26010005, …005.1, …-AD)
| bằng liên kết mở Phiếu theo dõi sử dụng (route lotReport) ở tab mới.
|
| Bỏ qua chữ nằm trong a / button / ô nhập / select / script... để không đè hành vi sẵn có;
| muốn tắt ở một vùng thì thêm class "no-lot-link" cho phần tử bao ngoài.
| Bấm liên kết chặn sự kiện từ pha capture nên không kích hoạt click của dòng / ô chứa nó.
--}}
<style>
    a.wms-lot-link {
        color: inherit;
        text-decoration: underline dotted rgba(var(--primary-rgb), .7);
        text-underline-offset: 2px;
        cursor: pointer;
        transition: color .2s;
    }

    a.wms-lot-link:hover {
        color: var(--primary);
        text-decoration-style: solid;
    }
</style>
<script>
    (function () {
        var BASE = @json(url('/phieu-theo-doi')) + '/';
        // Mã C-/M-/P- của Hoá chất / Vật tư / VPP; mã ống chuẩn = tiền tố phòng + nhóm + yymm + 4 số (+ .n, -XX)
        var RE = /(^|[^A-Za-z0-9.\-])((?:[CMP]-\d{2}-[A-Z0-9]{10})|(?:[A-Z][A-Z0-9]{1,11}\d{8}(?:\.\d+)?(?:-[A-Z0-9]{1,6})?))(?![A-Za-z0-9\-]|\.\d)/g;
        var QUICK = /[CMP]-\d{2}-|\d{8}/;
        var SKIP = 'a,button,input,textarea,select,option,script,style,code,pre,label,[contenteditable],.no-lot-link,.select2-container,.main-sidebar,.wms-rail,.wms-panel,.dataTables_filter,.dataTables_paginate';

        function wrap(node) {
            var text = node.nodeValue;
            RE.lastIndex = 0;
            var match, last = 0, frag = null;
            while ((match = RE.exec(text))) {
                var start = match.index + match[1].length;
                var code = match[2];
                frag = frag || document.createDocumentFragment();
                if (start > last) {
                    frag.appendChild(document.createTextNode(text.slice(last, start)));
                }
                var a = document.createElement('a');
                a.className = 'wms-lot-link';
                a.href = BASE + encodeURIComponent(code);
                a.target = '_blank';
                a.rel = 'noopener';
                a.title = 'Mở phiếu theo dõi sử dụng của mã ' + code;
                a.textContent = code;
                frag.appendChild(a);
                last = start + code.length;
            }
            if (!frag) {
                return;
            }
            if (last < text.length) {
                frag.appendChild(document.createTextNode(text.slice(last)));
            }
            node.parentNode.replaceChild(frag, node);
        }

        function scan(root) {
            if (!root || root.nodeType !== 1 && root.nodeType !== 9) {
                return;
            }
            if (root.nodeType === 1 && root.closest(SKIP)) {
                return;
            }
            var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
                acceptNode: function (n) {
                    if (!QUICK.test(n.nodeValue)) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    var p = n.parentElement;
                    return p && !p.closest(SKIP) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
                }
            });
            var nodes = [];
            while (walker.nextNode()) {
                nodes.push(walker.currentNode);
            }
            nodes.forEach(wrap);
        }

        // Gom các vùng mới thêm, quét gộp sau 30ms
        var pending = [], queued = false;
        function queue(node) {
            pending.push(node);
            if (!queued) {
                queued = true;
                setTimeout(function () {
                    var list = pending;
                    pending = [];
                    queued = false;
                    list.forEach(function (n) {
                        if (n.isConnected) {
                            scan(n.nodeType === 3 ? n.parentElement : n);
                        }
                    });
                }, 30);
            }
        }

        function start() {
            scan(document.body);
            new MutationObserver(function (records) {
                records.forEach(function (r) {
                    if (r.type === 'characterData') {
                        queue(r.target);
                        return;
                    }
                    r.addedNodes.forEach(function (n) {
                        if ((n.nodeType === 1 && !n.classList.contains('wms-lot-link')) || n.nodeType === 3) {
                            queue(n);
                        }
                    });
                });
            }).observe(document.body, { childList: true, subtree: true, characterData: true });
        }

        // Không để click dòng / ô (mở modal, chọn dòng…) chạy khi bấm vào mã
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('a.wms-lot-link')) {
                e.stopPropagation();
            }
        }, true);

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }
    })();
</script>
