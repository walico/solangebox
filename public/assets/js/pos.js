(function () {
    var root = document.getElementById('pos-app');
    if (!root) return;

    var products = [];
    var discounts = [];
    try { products = JSON.parse(root.getAttribute('data-products') || '[]'); } catch (e) { products = []; }
    try { discounts = JSON.parse(root.getAttribute('data-discounts') || '[]'); } catch (e) { discounts = []; }
    var members = [];
    try { members = JSON.parse(root.getAttribute('data-members') || '[]'); } catch (e) { members = []; }

    var currency = root.getAttribute('data-currency') || 'MK';
    var saleUrl = root.getAttribute('data-sale-url') || '';
    var emailBase = root.getAttribute('data-email-url') || '';
    var ticketNo = root.getAttribute('data-ticket') || 'R-0001';
    var lastOrder = null;
    var parkedUrl = root.getAttribute('data-parked-url') || '';
    var parkedRows = [];
    try { parkedRows = JSON.parse(root.getAttribute('data-parked') || '[]'); } catch (e) { parkedRows = []; }
    var resumeTicket = null;
    try { resumeTicket = JSON.parse(root.getAttribute('data-resume') || 'null'); } catch (e) { resumeTicket = null; }
    function csrfToken() {
        var field = document.querySelector('#pos-form [name="_csrf"]');
        return field ? field.value : '';
    }
    var grid = document.getElementById('pos-grid');
    var linesEl = document.getElementById('pos-lines');
    var itemsInput = document.getElementById('pos-items');
    var scanEl = document.getElementById('pos-scan');
    var sortEl = document.getElementById('pos-sort');
    var cat = '';
    var cart = [];
    var appliedDiscount = null;
    var selectedMemberId = 0;
    var cashDigits = '';
    var method = 'cash';

    function money(n) {
        return currency + ' ' + Number(n || 0).toLocaleString('en');
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function parked() {
        return parkedRows;
    }

    function ticketPayload(row) {
        if (!row) return {};
        if (row.payload_json) {
            try { return JSON.parse(row.payload_json); } catch (e) { return {}; }
        }
        return row;
    }

    function saveParked(rows) {
        parkedRows = rows;
        var count = rows.length;
        document.getElementById('pos-parked-count').textContent = String(count);
        var nav = document.querySelector('.admin-side a[href*="tab=parked"]');
        if (nav) {
            var badge = nav.querySelector('.nav-badge');
            if (count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'nav-badge';
                    nav.appendChild(badge);
                }
                badge.textContent = String(count);
            } else if (badge) {
                badge.remove();
            }
        }
    }

    function findProduct(id) {
        return products.find(function (p) { return Number(p.id) === Number(id); });
    }

    function cartQty(productId) {
        return cart.reduce(function (sum, line) {
            return sum + (Number(line.product_id) === Number(productId) ? line.qty : 0);
        }, 0);
    }

    function subtotal() {
        return cart.reduce(function (sum, line) { return sum + line.price * line.qty; }, 0);
    }

    function discountAmount() {
        if (!appliedDiscount) return 0;
        var total = subtotal();
        if (appliedDiscount.type === 'fixed') return Math.min(total, Math.max(0, appliedDiscount.value));
        return Math.round(total * Math.max(0, Math.min(100, appliedDiscount.value)) / 100);
    }

    function totalDue() {
        return Math.max(0, subtotal() - discountAmount());
    }

    function visible() {
        var q = (scanEl.value || '').toLowerCase();
        var rows = products.filter(function (p) {
            if (cat && String(p.category_id) !== String(cat)) return false;
            if (!q) return true;
            return (p.name + ' ' + p.sku + ' ' + p.barcode + ' ' + p.category_name).toLowerCase().indexOf(q) !== -1;
        });
        var sort = sortEl.value;
        rows.sort(function (a, b) {
            if (sort === 'price') return a.price - b.price;
            if (sort === 'name') return a.name.localeCompare(b.name);
            return (b.sold - a.sold) || a.name.localeCompare(b.name);
        });
        return rows;
    }

    function renderGrid() {
        var rows = visible();
        if (!rows.length) {
            grid.innerHTML = '<p class="muted">No products match.</p>';
            return;
        }
        var icons = {};
        try { icons = JSON.parse(root.getAttribute('data-category-icons') || '{}'); } catch (e) {}
        grid.innerHTML = rows.map(function (p) {
            var qty = cartQty(p.id);
            var img = p.image ? '<img src="' + escapeHtml(p.image) + '" alt="">' : '<span>' + (icons[p.icon] || '') + '</span>';
            var action = qty > 0
                ? '<div class="tile-step"><button type="button" aria-label="Remove one ' + escapeHtml(p.name) + '" data-tile-dec="' + p.id + '">−</button><b>' + qty + '</b><button type="button" aria-label="Add one ' + escapeHtml(p.name) + '" data-tile-inc="' + p.id + '">+</button></div>'
                : '<button type="button" class="tile-add" aria-label="Add ' + escapeHtml(p.name) + '" data-id="' + p.id + '"' + (p.stock < 1 ? ' disabled' : '') + '>+</button>';
            var badge = p.stock < 1 ? '<em class="is-out">Sold out</em>' : (p.low ? '<em class="is-low">' + p.stock + ' left</em>' : '');
            var left = p.show_margin
                ? (p.margin === null || p.margin === undefined ? '—' : (p.margin + '% margin'))
                : (p.stock + ' in stock');
            return '<article class="catalogue-card register-tile' + (p.stock < 1 ? ' is-out' : '') + (qty ? ' is-in' : '') + '">' +
                '<div class="catalogue-photo">' +
                '<button type="button" class="tile-media" data-id="' + p.id + '" aria-label="Add ' + escapeHtml(p.name) + '">' + img + '</button>' +
                badge +
                (p.sku ? '<i>' + escapeHtml(p.sku) + '</i>' : '') +
                (qty ? '<i class="tile-count">' + qty + '</i>' : '') +
                '<div class="register-card-controls">' + action + '</div>' +
                '</div>' +
                '<div class="catalogue-card-body" data-id="' + p.id + '"><div><strong>' + escapeHtml(p.name) + '</strong><small>' + escapeHtml(p.blurb || 'On the shelf') + '</small></div><b>' + money(p.price) + '</b></div>' +
                '<div class="catalogue-card-foot"><span>' + escapeHtml(left) + '</span><span>' + (p.sold_14 || 0) + ' sold, 14 days</span></div>' +
                '</article>';
        }).join('');
    }

    function addProduct(product, variant) {
        if (!product) return;
        var variantId = variant ? variant.id : 0;
        var stock = variant ? variant.stock : product.stock;
        var price = variant ? variant.price : product.price;
        var key = product.id + ':' + variantId;
        var line = cart.find(function (row) { return row.key === key; });
        if (line) {
            if (line.qty + 1 > stock) return;
            line.qty += 1;
        } else {
            if (stock < 1) return;
            cart.push({
                key: key,
                product_id: product.id,
                variant_id: variantId || null,
                name: product.name,
                label: variant ? variant.label : (product.blurb || ''),
                image: product.image,
                price: price,
                qty: 1,
                stock: stock
            });
        }
        renderCart();
        renderGrid();
    }

    function changeQty(productId, delta) {
        var product = findProduct(productId);
        if (!product) return;
        var line = cart.find(function (row) { return Number(row.product_id) === Number(productId); });
        if (!line && delta > 0) {
            addProduct(product, product.variants && product.variants[0] ? product.variants[0] : null);
            return;
        }
        if (!line) return;
        line.qty += delta;
        if (line.qty < 1) cart = cart.filter(function (row) { return row !== line; });
        if (line.qty > line.stock) line.qty = line.stock;
        renderCart();
        renderGrid();
    }

    function renderCart() {
        var count = cart.reduce(function (sum, line) { return sum + line.qty; }, 0);
        document.getElementById('pos-ticket-meta').textContent = ticketNo + ' · ' + count + ' item' + (count === 1 ? '' : 's');
        if (!cart.length) {
            linesEl.innerHTML = '<div class="ticket-empty"><span></span><strong>Tap a product to start</strong><small>Or scan its barcode. Parked tickets wait under Parked.</small></div>';
        } else {
            linesEl.innerHTML = cart.map(function (line, i) {
                var img = line.image ? '<img src="' + line.image + '" alt="">' : '<span class="pos-ph"></span>';
                return '<div class="ticket-line">' + img +
                    '<div class="ticket-line-info"><strong>' + escapeHtml(line.name) + '</strong><small>' + money(line.price) + '</small></div>' +
                    '<div class="ticket-line-right"><div class="ticket-line-side"><b>' + money(line.price * line.qty) + '</b><button type="button" data-remove="' + i + '" aria-label="Remove">×</button></div>' +
                    '<div class="tile-step"><button type="button" data-dec="' + i + '">−</button><b>' + line.qty + '</b><button type="button" data-inc="' + i + '">+</button></div></div></div>';
            }).join('');
        }
        var sub = subtotal();
        var off = discountAmount();
        var total = totalDue();
        document.getElementById('pos-subtotal').textContent = money(sub);
        document.getElementById('pos-discount-amount').textContent = money(off);
        document.getElementById('pos-total').textContent = money(total);
        document.getElementById('pos-charge').innerHTML = '<span>Charge ' + money(total) + '</span><i>→</i>';
        document.getElementById('pos-charge').disabled = !cart.length;
        itemsInput.value = JSON.stringify(cart.map(function (line) {
            return { product_id: line.product_id, variant_id: line.variant_id, qty: line.qty };
        }));
        document.getElementById('pos-customer-id-field').value = selectedMemberId ? String(selectedMemberId) : '';
        document.getElementById('pos-customer-name-field').value = document.getElementById('pos-customer-name').value;
        document.getElementById('pos-customer-phone-field').value = document.getElementById('pos-customer-phone').value;
        document.getElementById('pos-customer-email-field').value = document.getElementById('pos-customer-email').value;
        document.getElementById('pos-discount-field').value = appliedDiscount ? appliedDiscount.name : '';
    }

    function openPay() {
        if (!cart.length) return;
        method = 'card';
        cashDigits = '';
        document.getElementById('pay-due').textContent = money(totalDue());
        document.getElementById('pay-reader-amount').textContent = money(totalDue());
        document.getElementById('pay-mobile-amount').textContent = money(totalDue());
        document.getElementById('pay-card-confirm').textContent = 'Send ' + money(totalDue()) + ' to reader';
        var member = (document.getElementById('pos-customer-name').value || '').trim();
        document.getElementById('pay-meta').textContent = cart.reduce(function (s, l) { return s + l.qty; }, 0) + ' items' + (member ? ' · ' + member : ' · Walk-in');
        document.getElementById('pay-lines').innerHTML = cart.map(function (line) {
            return '<li><span>' + line.qty + ' × ' + escapeHtml(line.name) + '</span><b>' + money(line.price * line.qty) + '</b></li>';
        }).join('');
        setMethod('card');
        renderCash();
        document.getElementById('pay-error').hidden = true;
        document.getElementById('pos-pay-modal').hidden = false;
    }

    function setMethod(next) {
        method = next;
        document.getElementById('pos-method').value = next;
        document.querySelectorAll('.pay-methods button').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-method') === next);
        });
        document.getElementById('pay-cash-pane').hidden = next !== 'cash';
        document.getElementById('pay-card-pane').hidden = next !== 'card';
        document.getElementById('pay-mobile-pane').hidden = next !== 'mobile';
    }

    function cashValue() {
        return Number(cashDigits || 0);
    }

    function renderCash() {
        var due = totalDue();
        var tendered = cashValue();
        var change = Math.max(0, tendered - due);
        document.getElementById('cash-tendered').textContent = money(tendered);
        document.getElementById('cash-change').textContent = money(change);
        document.getElementById('cash-change').parentElement.classList.toggle('is-ready', tendered >= due && due > 0);
        var exact = due;
        var rounded = [exact];
        [1000, 5000, 10000].forEach(function (step) {
            var up = Math.ceil(exact / step) * step;
            if (up > exact && rounded.indexOf(up) === -1) rounded.push(up);
        });
        document.getElementById('cash-quick').innerHTML = rounded.slice(0, 4).map(function (amount, i) {
            return '<button type="button" data-cash="' + amount + '"' + (i === 0 ? ' class="is-exact"' : '') + '>' + (i === 0 ? 'Exact' : money(amount)) + '</button>';
        }).join('');
        var btn = document.getElementById('pay-cash-confirm');
        btn.textContent = tendered >= due && due > 0
            ? 'Take ' + money(tendered) + (change ? ' · give ' + money(change) + ' back' : '')
            : 'Take cash · ' + money(due);
        btn.disabled = tendered < due;
    }

    function submitSale(tendered) {
        renderCart();
        document.getElementById('pos-tendered').value = String(tendered);
        var form = document.getElementById('pos-form');
        var data = new FormData(form);
        document.getElementById('pay-error').hidden = true;
        fetch(saleUrl, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (payload) {
            if (!payload.ok) throw new Error(payload.error || 'Could not take payment.');
            showDone(payload);
        }).catch(function (err) {
            var box = document.getElementById('pay-error');
            box.hidden = false;
            box.textContent = err.message || 'Could not take payment.';
        });
    }

    function showDone(payload) {
        var order = payload.order || {};
        lastOrder = order;
        document.getElementById('pos-pay-modal').hidden = true;
        var items = (order.items || []).map(function (item) {
            return '<div><span>' + (item.qty || 1) + ' × ' + escapeHtml(item.name || '') + '</span><b>' + money(item.line_total || 0) + '</b></div>';
        }).join('');
        var methodLabel = order.payment_method === 'card' ? 'card' : (order.payment_method === 'mobile' ? 'mobile money' : 'cash');
        document.getElementById('done-receipt').innerHTML =
            '<div class="done-shop">' + (document.querySelector('.admin-logo')?.dataset.receiptLogo === '0' ? '' :
            '<i>' + (document.querySelector('.admin-logo .admin-shop-logo')
                ? '<img src="' + escapeHtml(document.querySelector('.admin-logo .admin-shop-logo').getAttribute('src')) + '" alt="" style="width:100%;height:100%;object-fit:contain">'
                : escapeHtml((document.querySelector('.admin-logo strong')?.textContent || 'S').slice(0, 1))) + '</i>') + '<div><strong>' +
            escapeHtml(document.querySelector('.admin-logo strong')?.textContent || 'Shop') + '</strong><small>Receipt #' + order.id +
            '<br>' + escapeHtml(order.created_at || '') + '</small></div></div>' +
            items +
            (order.discount_amount ? '<div><span>Discount</span><b>' + money(order.discount_amount) + '</b></div>' : '') +
            '<div class="is-total"><span>Total</span><b>' + money(order.total) + '</b></div>' +
            '<div><span>' + (order.payment_method === 'cash' ? 'Cash' : 'Paid') + '</span><b>' + money(order.tendered) + '</b></div>' +
            (order.change ? '<div><span>Change</span><b>' + money(order.change) + '</b></div>' : '') +
            '<p class="done-thanks">Thank you for shopping with us.</p>' +
            '<p class="done-paid">PAID</p>';
        document.getElementById('done-meta').textContent = 'Receipt #' + order.id + ' · ' + money(order.total) + ' by ' + methodLabel +
            (order.change ? ' · change ' + money(order.change) : '');
        document.getElementById('done-print').href = payload.receipt_url || '#';
        document.getElementById('done-error').hidden = true;
        document.getElementById('pos-done-modal').hidden = false;
        cart = [];
        appliedDiscount = null;
        selectedMemberId = 0;
        document.getElementById('pos-discount').value = '';
        document.getElementById('pos-customer-name').value = '';
        document.getElementById('pos-customer-phone').value = '';
        document.getElementById('pos-customer-email').value = '';
        document.getElementById('pos-customer-name').dispatchEvent(new Event('input'));
        renderCart();
        renderGrid();
    }

    function parkTicket() {
        if (!cart.length) return;
        var payload = {
            cart: cart,
            discount: appliedDiscount,
            customer_id: selectedMemberId,
            name: document.getElementById('pos-customer-name').value,
            phone: document.getElementById('pos-customer-phone').value,
            email: document.getElementById('pos-customer-email').value
        };
        var data = new FormData();
        data.append('_csrf', csrfToken());
        data.append('ticket_no', ticketNo);
        data.append('note', payload.name || 'Walk-in');
        data.append('payload', JSON.stringify(payload));
        fetch(parkedUrl, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (result) {
            if (!result.ok) throw new Error(result.error || 'Could not park the ticket.');
            parkedRows.unshift(result.ticket);
            saveParked(parkedRows);
            cart = [];
            appliedDiscount = null;
            selectedMemberId = 0;
            document.getElementById('pos-customer-name').value = '';
            document.getElementById('pos-customer-phone').value = '';
            document.getElementById('pos-customer-email').value = '';
            document.getElementById('pos-customer-name').dispatchEvent(new Event('input'));
            renderCart();
            renderGrid();
        }).catch(function (err) {
            alert(err.message || 'Could not park the ticket.');
        });
    }

    function renderParked() {
        var rows = parked();
        var list = document.getElementById('parked-list');
        if (!rows.length) {
            list.innerHTML = '<p class="muted">No parked tickets.</p>';
            return;
        }
        list.innerHTML = rows.map(function (row) {
            var payload = ticketPayload(row);
            var count = (payload.cart || []).reduce(function (s, l) { return s + l.qty; }, 0);
            return '<button type="button" data-restore="' + row.id + '"><strong>' + count + ' items</strong><small>' +
                escapeHtml(payload.name || row.note || 'Walk-in customer') + '</small></button>';
        }).join('');
    }

    grid.addEventListener('click', function (event) {
        var add = event.target.closest('[data-id]');
        var inc = event.target.closest('[data-tile-inc]');
        var dec = event.target.closest('[data-tile-dec]');
        if (inc) { changeQty(inc.getAttribute('data-tile-inc'), 1); return; }
        if (dec) { changeQty(dec.getAttribute('data-tile-dec'), -1); return; }
        if (!add) return;
        var product = findProduct(add.getAttribute('data-id'));
        if (!product) return;
        addProduct(product, product.variants && product.variants.length ? product.variants[0] : null);
    });

    linesEl.addEventListener('click', function (event) {
        var inc = event.target.getAttribute('data-inc');
        var dec = event.target.getAttribute('data-dec');
        var remove = event.target.getAttribute('data-remove');
        if (inc !== null) {
            var line = cart[Number(inc)];
            if (line && line.qty < line.stock) line.qty += 1;
        }
        if (dec !== null) {
            var row = cart[Number(dec)];
            if (row) {
                row.qty -= 1;
                if (row.qty < 1) cart.splice(Number(dec), 1);
            }
        }
        if (remove !== null) cart.splice(Number(remove), 1);
        renderCart();
        renderGrid();
    });

    document.querySelector('.register-cats').addEventListener('click', function (event) {
        var btn = event.target.closest('[data-cat]');
        if (!btn) return;
        cat = btn.getAttribute('data-cat') || '';
        Array.prototype.forEach.call(this.querySelectorAll('[data-cat]'), function (el) {
            el.classList.toggle('is-active', el === btn);
            el.setAttribute('aria-pressed', el === btn ? 'true' : 'false');
        });
        renderGrid();
    });

    scanEl.addEventListener('input', renderGrid);
    scanEl.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        var code = (scanEl.value || '').trim().toLowerCase();
        if (!code) return;
        var match = null;
        var variant = null;
        products.forEach(function (p) {
            if ((p.sku || '').toLowerCase() === code || (p.barcode || '').toLowerCase() === code) match = p;
            (p.variants || []).forEach(function (v) {
                if ((v.sku || '').toLowerCase() === code || (v.barcode || '').toLowerCase() === code) {
                    match = p;
                    variant = v;
                }
            });
        });
        if (match) addProduct(match, variant);
        scanEl.value = '';
        renderGrid();
    });

    sortEl.addEventListener('change', renderGrid);
    document.getElementById('pos-charge').addEventListener('click', openPay);
    function memberInitials(name) {
        return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2).map(function (part) {
            return part.charAt(0).toUpperCase();
        }).join('') || '+';
    }

    function setMember(member) {
        selectedMemberId = Number(member.id || 0);
        document.getElementById('pos-customer-name').value = member.name || '';
        document.getElementById('pos-customer-phone').value = member.phone || '';
        document.getElementById('pos-customer-email').value = member.email || '';
        document.getElementById('pos-customer-name').dispatchEvent(new Event('input'));
        document.getElementById('pos-member-form').hidden = true;
    }

    function renderMembers() {
        var q = (document.getElementById('pos-member-search').value || '').toLowerCase();
        var rows = members.filter(function (member) {
            if (String(member.name || '').toLowerCase() === 'walk-in customer') return false;
            if (!q) return true;
            return (member.name + ' ' + member.phone + ' ' + member.email).toLowerCase().indexOf(q) !== -1;
        }).slice(0, 8);
        var list = document.getElementById('pos-member-list');
        if (!rows.length) {
            list.innerHTML = '<p class="muted">No customers match.</p>';
            return;
        }
        list.innerHTML = rows.map(function (member, idx) {
            var meta = [member.phone, member.orders ? member.orders + (member.orders === 1 ? ' order' : ' orders') : ''].filter(Boolean).join(' · ');
            return '<button type="button" class="ticket-member-row" data-member="' + member.id + '">' +
                '<span class="receipt-avatar avatar-tone-' + (idx % 6) + '">' + escapeHtml(memberInitials(member.name)) + '</span>' +
                '<span><strong>' + escapeHtml(member.name) + '</strong><small>' + escapeHtml(meta || member.email || 'Customer') + '</small></span>' +
                '</button>';
        }).join('');
    }

    var memberModal = document.getElementById('pos-new-member-modal');
    document.getElementById('pos-member-toggle').addEventListener('click', function (event) {
        event.stopPropagation();
        var form = document.getElementById('pos-member-form');
        form.hidden = !form.hidden;
        if (!form.hidden) {
            renderMembers();
            document.getElementById('pos-member-search').focus();
        }
    });
    document.getElementById('pos-member-form').addEventListener('click', function (event) {
        event.stopPropagation();
    });
    document.addEventListener('click', function () {
        document.getElementById('pos-member-form').hidden = true;
    });
    document.getElementById('pos-member-search').addEventListener('input', renderMembers);
    document.getElementById('pos-member-list').addEventListener('click', function (event) {
        var btn = event.target.closest('[data-member]');
        if (!btn) return;
        var member = members.find(function (row) { return Number(row.id) === Number(btn.getAttribute('data-member')); });
        if (member) setMember(member);
    });
    document.getElementById('pos-member-new').addEventListener('click', function () {
        document.getElementById('pos-member-form').hidden = true;
        if (memberModal) {
            memberModal.hidden = false;
            document.getElementById('pos-customer-name').focus();
        }
    });
    document.querySelectorAll('[data-new-member-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (memberModal) memberModal.hidden = true;
        });
    });
    document.getElementById('pos-new-member-form').addEventListener('submit', function (event) {
        event.preventDefault();
        var name = document.getElementById('pos-customer-name').value.trim();
        if (!name) return;
        document.getElementById('pos-customer-name').dispatchEvent(new Event('input'));
        if (memberModal) memberModal.hidden = true;
    });
    document.getElementById('pos-customer-name').addEventListener('input', function () {
        var name = this.value.trim();
        document.getElementById('pos-member-name').textContent = name || 'Add a customer';
        document.getElementById('pos-member-note').textContent = name ? 'Customer on this ticket' : 'Walk-in · attach a customer to this sale';
        document.getElementById('pos-member-avatar').textContent = name ? memberInitials(name) : '+';
        renderCart();
    });
    document.getElementById('pos-apply-discount').addEventListener('click', function () {
        var code = (document.getElementById('pos-discount').value || '').trim().toLowerCase();
        appliedDiscount = discounts.find(function (row) { return String(row.name).toLowerCase() === code; }) || null;
        if (code && !appliedDiscount) alert('That discount code is not active.');
        renderCart();
    });
    document.getElementById('pos-park').addEventListener('click', parkTicket);
    document.getElementById('pos-park-charge').addEventListener('click', parkTicket);
    document.getElementById('pos-parked').addEventListener('click', function () {
        renderParked();
        document.getElementById('pos-parked-modal').hidden = false;
    });
    document.getElementById('parked-list').addEventListener('click', function (event) {
        var btn = event.target.closest('[data-restore]');
        if (!btn) return;
        var id = Number(btn.getAttribute('data-restore'));
        var data = new FormData();
        data.append('_csrf', csrfToken());
        fetch(parkedUrl.replace(/\/$/, '') + '/' + id + '/resume', {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (result) {
            if (!result.ok) throw new Error(result.error || 'Could not resume that ticket.');
            var payload = ticketPayload(result.ticket);
            cart = payload.cart || [];
            appliedDiscount = payload.discount || null;
            selectedMemberId = Number(payload.customer_id || 0);
            document.getElementById('pos-customer-name').value = payload.name || '';
            document.getElementById('pos-customer-phone').value = payload.phone || '';
            document.getElementById('pos-customer-email').value = payload.email || '';
            document.getElementById('pos-customer-name').dispatchEvent(new Event('input'));
            saveParked(parkedRows.filter(function (item) { return Number(item.id) !== id; }));
            document.getElementById('pos-parked-modal').hidden = true;
            renderCart();
            renderGrid();
        }).catch(function (err) {
            alert(err.message || 'Could not resume that ticket.');
        });
    });

    document.querySelector('.pay-methods').addEventListener('click', function (event) {
        var btn = event.target.closest('[data-method]');
        if (btn) setMethod(btn.getAttribute('data-method'));
    });
    document.getElementById('cash-quick').addEventListener('click', function (event) {
        var btn = event.target.closest('[data-cash]');
        if (!btn) return;
        cashDigits = String(btn.getAttribute('data-cash'));
        renderCash();
    });
    document.getElementById('cash-pad').addEventListener('click', function (event) {
        var key = event.target.getAttribute('data-key');
        if (!key) return;
        if (key === 'back') cashDigits = cashDigits.slice(0, -1);
        else cashDigits = (cashDigits + key).replace(/^0+(?=\d)/, '');
        renderCash();
    });
    document.getElementById('pay-cash-confirm').addEventListener('click', function () {
        if (cashValue() < totalDue()) return;
        submitSale(cashValue());
    });
    document.getElementById('pay-card-confirm').addEventListener('click', function () { submitSale(totalDue()); });
    document.getElementById('pay-mobile-confirm').addEventListener('click', function () { submitSale(totalDue()); });
    document.querySelector('[data-pay-close]').addEventListener('click', function () {
        document.getElementById('pos-pay-modal').hidden = true;
    });
    document.querySelector('[data-done-close]').addEventListener('click', function () {
        document.getElementById('pos-done-modal').hidden = true;
    });
    document.getElementById('done-next').addEventListener('click', function () {
        document.getElementById('pos-done-modal').hidden = true;
    });
    document.getElementById('done-email').addEventListener('click', function () {
        if (!lastOrder || !lastOrder.id) return;
        var email = (document.getElementById('pos-customer-email').value || '').trim();
        if (!email) email = (window.prompt('Email this receipt to') || '').trim();
        if (!email) return;
        var data = new FormData();
        data.append('_csrf', document.querySelector('#pos-form [name="_csrf"]').value);
        data.append('email', email);
        data.append('ajax', '1');
        fetch(emailBase.replace(/\/$/, '') + '/' + lastOrder.id + '/email', {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (payload) {
            var box = document.getElementById('done-error');
            if (!payload.ok) throw new Error(payload.error || 'Could not email the receipt.');
            box.hidden = false;
            box.style.color = '#2f8f62';
            box.textContent = 'Receipt sent to ' + email + '.';
        }).catch(function (err) {
            var box = document.getElementById('done-error');
            box.hidden = false;
            box.style.color = '';
            box.textContent = err.message || 'Could not email the receipt.';
        });
    });
    document.querySelector('[data-parked-close]').addEventListener('click', function () {
        document.getElementById('pos-parked-modal').hidden = true;
    });

    window.shoppaneOpenMemberPicker = function () {
        var form = document.getElementById('pos-member-form');
        if (!form) return;
        form.hidden = false;
        renderMembers();
        document.getElementById('pos-member-search').focus();
    };
    saveParked(parked());
    var draftKey = 'shoppane-discount-ticket-' + location.pathname + '-' + ticketNo;
    document.querySelectorAll('[data-register-discounts]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            try {
                sessionStorage.setItem(draftKey, JSON.stringify({
                    cart: cart,
                    discount: appliedDiscount,
                    customer_id: selectedMemberId,
                    name: document.getElementById('pos-customer-name').value,
                    phone: document.getElementById('pos-customer-phone').value,
                    email: document.getElementById('pos-customer-email').value
                }));
            } catch (e) {}
        });
    });
    if (!resumeTicket) {
        try {
            var savedDraft = sessionStorage.getItem(draftKey);
            if (savedDraft) {
                var draft = JSON.parse(savedDraft);
                (draft.cart || []).forEach(function (line) {
                    var product = findProduct(line.product_id);
                    if (!product) return;
                    var variant = line.variant_id ? (product.variants || []).find(function (v) { return Number(v.id) === Number(line.variant_id); }) : null;
                    line.price = variant ? variant.price : product.price;
                    line.stock = variant ? variant.stock : product.stock;
                });
                if (draft.discount) {
                    draft.discount = discounts.find(function (d) { return String(d.name).toLowerCase() === String(draft.discount.name).toLowerCase(); }) || null;
                }
                resumeTicket = draft;
                document.getElementById('pos-discount').value = draft.discount ? draft.discount.name : '';
            }
            sessionStorage.removeItem(draftKey);
        } catch (e) {}
    } else {
        try { sessionStorage.removeItem(draftKey); } catch (e) {}
    }
    if (resumeTicket) {
        var resumed = ticketPayload(resumeTicket);
        cart = resumed.cart || [];
        appliedDiscount = resumed.discount || null;
        selectedMemberId = Number(resumed.customer_id || 0);
        document.getElementById('pos-customer-name').value = resumed.name || '';
        document.getElementById('pos-customer-phone').value = resumed.phone || '';
        document.getElementById('pos-customer-email').value = resumed.email || '';
        document.getElementById('pos-customer-name').dispatchEvent(new Event('input'));
    }
    renderGrid();
    renderCart();
    renderMembers();
})();
