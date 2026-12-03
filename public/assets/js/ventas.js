// Seri ERP - Módulo Ventas
var saleItems = [];
var curSym = document.querySelector('meta[name="currency-symbol"]')?.content || '$';
var curDec = parseInt(document.querySelector('meta[name="currency-decimals"]')?.content || '0');

function ventasFmtMoney(n) {
    var x = parseFloat(n) || 0;
    if (window.SeriMoney && typeof SeriMoney.format === 'function') {
        return curSym + ' ' + SeriMoney.format(x);
    }
    var parts = x.toFixed(curDec).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return curSym + ' ' + (parts.length > 1 ? parts[0] + ',' + parts[1] : parts[0]);
}

function ventasPayMethodLabel(code) {
    code = String(code || '');
    if (!code) return '';
    var tpl = document.getElementById('editPayMethodOptionsTpl') || document.getElementById('posPayMethodOptionsTpl');
    if (tpl) {
        var box = document.createElement('select');
        box.innerHTML = tpl.innerHTML;
        for (var i = 0; i < box.options.length; i++) {
            if (box.options[i].value.toLowerCase() === code.toLowerCase()) return box.options[i].text;
        }
    }
    var names = { cash: 'Efectivo', card: 'Tarjeta', transfer: 'Transferencia', credit: 'Crédito', mixed: 'Mixto', dataphone: 'Datáfono', nequi: 'Nequi', other: 'Otro' };
    return names[code] || code;
}

function openCancelSaleModal(id, invoice) {
    var modal = document.getElementById('cancelSaleModal');
    var idEl = document.getElementById('cancelSaleId');
    var invEl = document.getElementById('cancelSaleInvoice');
    var sel = document.getElementById('cancelReasonSelect');
    var other = document.getElementById('cancelReasonOther');
    if (!modal || !idEl) {
        if (typeof showAlert === 'function') showAlert('No se pudo abrir el formulario de cancelación', 'error');
        return;
    }
    var saleId = parseInt(id, 10);
    if (!saleId || saleId < 1) {
        if (typeof showAlert === 'function') showAlert('ID de venta inválido', 'error');
        return;
    }
    idEl.value = String(saleId);
    if (invEl) invEl.textContent = invoice || ('#' + saleId);
    if (sel) sel.value = '';
    if (other) other.value = '';
    modal.style.display = 'flex';
    if (window.SoftNovaCustomSelect && sel) SoftNovaCustomSelect.bind(sel);
}

function closeCancelSaleModal() {
    var modal = document.getElementById('cancelSaleModal');
    if (modal) modal.style.display = 'none';
}

function prepareCancelSale() {
    var idEl = document.getElementById('cancelSaleId');
    var saleId = idEl ? parseInt(idEl.value, 10) : 0;
    if (!saleId || saleId < 1) {
        if (typeof showAlert === 'function') showAlert('ID de venta inválido. Vuelva a abrir el modal.', 'error');
        return false;
    }
    var sel = document.getElementById('cancelReasonSelect');
    if (!sel || !sel.value) {
        if (typeof showAlert === 'function') showAlert('Seleccione el motivo de eliminación', 'warning');
        return false;
    }
    if (window.SoftNovaCustomSelect && SoftNovaCustomSelect.isOther(sel.value)) {
        if (typeof showAlert === 'function') showAlert('Use la opción Otro del listado para registrar el motivo', 'warning');
        return false;
    }
    var other = document.getElementById('cancelReasonOther');
    if (other) other.value = '';
    return true;
}

function buildWhatsAppShareLink(waUrl, phone, text) {
    var digits = String(phone || '').replace(/\D+/g, '');
    if (digits.length === 10) digits = '57' + digits;
    var encoded = encodeURIComponent(text || '');
    if (digits !== '') {
        return 'https://wa.me/' + digits + '?text=' + encoded;
    }
    if (waUrl && waUrl.indexOf('text=') >= 0) {
        return waUrl;
    }
    return 'https://wa.me/?text=' + encoded;
}

function updateShareWhatsappLink() {
    var btn = document.getElementById('shareWhatsappBtn');
    var phoneEl = document.getElementById('sharePhone');
    if (!btn) return;
    var phone = phoneEl ? phoneEl.value : '';
    var baseUrl = btn.getAttribute('data-wa-base') || btn.href || '#';
    var text = btn.getAttribute('data-wa-text') || '';
    btn.href = buildWhatsAppShareLink(baseUrl, phone, text);
}

function toggleCredit() {
    var typeEl = document.getElementById('paymentType');
    var s = typeEl && typeEl.value === 'credit';
    var initGroup = document.getElementById('initialPaymentGroup');
    if (initGroup) initGroup.style.display = s ? 'block' : 'none';
    var terms = document.getElementById('paymentTerms');
    if (terms && s && terms.value === 'cash') {
        terms.value = 'net_30';
        onPaymentTermsChange();
    }
    syncCreditPaymentMethodVisibility();
}

/** Crédito sin abono inicial: no pedir medio (aún no se sabe cómo pagará). */
function syncCreditPaymentMethodVisibility() {
    var typeEl = document.getElementById('paymentType');
    var isCredit = typeEl && typeEl.value === 'credit';
    var methodGroup = document.getElementById('paymentMethodGroup');
    var mixedWrap = document.getElementById('paymentMixedGroup') || document.querySelector('[data-credit-hide-method]');
    var initInput = document.querySelector('#initialPaymentGroup input[name="initial_payment"], #initialPaymentGroup input');
    var initial = 0;
    if (initInput && window.parseMoney) {
        initial = parseMoney(initInput.value) || 0;
    } else if (initInput) {
        initial = parseFloat(String(initInput.value || '0').replace(/[^\d.,-]/g, '').replace(',', '.')) || 0;
    }
    var needMethod = !isCredit || initial > 0.009;
    if (methodGroup) methodGroup.style.display = needMethod ? '' : 'none';
    if (mixedWrap && mixedWrap !== methodGroup) {
        mixedWrap.style.display = needMethod ? '' : 'none';
    }
}

function onPaymentTermsChange() {
    var terms = document.getElementById('paymentTerms');
    var saleDate = document.getElementById('saleDate');
    var due = document.getElementById('dueDate');
    if (!terms || !saleDate || !due) return;
    var ymd = window.SeriDate ? SeriDate.localYmd() : (function () {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    })();
    var base = saleDate.value || ymd;
    var days = 0;
    if (terms.value === 'net_15') days = 15;
    else if (terms.value === 'net_30') days = 30;
    else if (terms.value === 'overdue') days = -1;
    if (window.SeriDate) {
        due.value = SeriDate.addDaysYmd(base, days);
    } else {
        var d = new Date(base + 'T12:00:00');
        d.setDate(d.getDate() + days);
        due.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
}

function shareSale(id) {
    fetch(window.invRouteVentasShare + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return showAlert(d.message || 'Error', 'error');
            var shareId = document.getElementById('shareSaleId');
            var shareEmail = document.getElementById('shareEmail');
            var shareModal = document.getElementById('shareModal');
            if (!shareId || !shareEmail || !shareModal) {
                return showAlert('No se pudo abrir el modal de compartir', 'error');
            }
            shareId.value = id;
            shareEmail.value = d.customer_email || '';
            var phoneEl = document.getElementById('sharePhone');
            if (phoneEl) {
                phoneEl.value = d.customer_phone || '';
                phoneEl.oninput = updateShareWhatsappLink;
            }
            var btn = document.getElementById('shareWhatsappBtn');
            if (!btn) {
                shareModal.style.display = 'flex';
                return;
            }
            var ticketUrl = d.ticket_pdf_url || '';
            var waUrl = d.whatsapp_url || '#';
            var shareText = d.text || '';
            btn.setAttribute('data-wa-base', waUrl);
            btn.setAttribute('data-wa-text', shareText);
            updateShareWhatsappLink();
            btn.onclick = function(ev) {
                updateShareWhatsappLink();
                if (typeof sharePdfToWhatsApp === 'function' && ticketUrl) {
                    ev.preventDefault();
                    sharePdfToWhatsApp({
                        pdfUrl: ticketUrl,
                        waLink: btn.href,
                        text: shareText,
                        title: 'Ticket de venta',
                        filename: 'Ticket_' + id + '.pdf'
                    });
                    return false;
                }
            };
            shareModal.style.display = 'flex';
        })
        .catch(function() {
            if (typeof showAlert === 'function') showAlert('No se pudo cargar datos para compartir', 'error');
        });
}

function oversellLabel(code) {
    var map = { cambio: 'Cambio', prestamo: 'Préstamo', venta_pendiente: 'Venta pendiente', otro: 'Otro' };
    return map[code] || code;
}

var oversellPendingCb = null;
function requestOversellReason(productName, available, requested, onOk) {
    var modal = document.getElementById('oversellModal');
    var info = document.getElementById('oversellInfo');
    var sel = document.getElementById('oversellReason');
    var note = document.getElementById('oversellNote');
    var noteGroup = document.getElementById('oversellNoteGroup');
    var btn = document.getElementById('oversellConfirmBtn');
    if (!modal || !sel || !btn) {
        return showAlert('Configure el motivo de venta sin stock', 'error');
    }
    oversellPendingCb = onOk;
    if (info) {
        info.textContent = (productName || 'Producto') + ': disponible ' + available + ', se venden ' + requested
            + '. Indique por qué se entrega sin inventario.';
    }
    sel.value = '';
    if (note) note.value = '';
    if (noteGroup) noteGroup.style.display = 'none';
    modal.style.display = 'flex';
    if (!sel._oversellBound) {
        sel.addEventListener('change', function () {
            if (noteGroup) noteGroup.style.display = sel.value === 'otro' ? '' : 'none';
        });
        btn.addEventListener('click', function () {
            var reason = sel.value;
            var detail = note ? String(note.value || '').trim() : '';
            if (!reason) return showAlert('Seleccione un motivo', 'error');
            if (reason === 'otro' && detail === '') return showAlert('Escriba el detalle del motivo Otro', 'error');
            modal.style.display = 'none';
            var cb = oversellPendingCb;
            oversellPendingCb = null;
            if (typeof cb === 'function') cb(reason, detail);
        });
        sel._oversellBound = true;
    }
}

function addProduct(ev) {
    var sel = document.getElementById('productSelect');
    var qty = parseInt(document.getElementById('productQty').value) || 1;
    if (!sel.value) return;
    var o = sel.options[sel.selectedIndex];
    var id = o.value, name = o.dataset.name, price = parseFloat(o.dataset.price), stock = parseInt(o.dataset.stock, 10);
    var isService = (o.dataset.type || '') === 'service';
    var openItem = o.dataset.openItem === '1' || (typeof isOpenItemProduct === 'function' && isOpenItemProduct({
        code: o.dataset.code || '',
        is_open_item: o.dataset.openItem
    }));
    var isConsignment = o.dataset.consignment === '1' || o.dataset.ownership === 'consignment';
    if (isNaN(stock)) stock = 0;

    if (openItem) {
        if (typeof requestOpenItemDetails !== 'function') {
            showAlert('Actualice app.js para vender el comodín', 'error');
            return;
        }
        requestOpenItemDetails(function (customName, customPrice, hasTax) {
            var taxEnabled = !(window.cajaTaxEnabled === false || window.cajaTaxEnabled === 0 || window.cajaTaxEnabled === '0');
            var globalRate = Number(window.cajaTaxRate || 0);
            if (isNaN(globalRate) || globalRate < 0) globalRate = 0;
            var rate = (taxEnabled && hasTax !== false) ? globalRate : 0;
            saleItems.push({
                product_id: id,
                product_name: customName,
                quantity: qty,
                unit_price: customPrice,
                subtotal: qty * customPrice,
                tax_rate: rate,
                stock: 0,
                product_type: 'service',
                is_open_item: true,
                stock_oversell_reason: '',
                stock_oversell_note: ''
            });
            document.getElementById('productQty').value = 1;
            renderItems();
            updateStockHint();
            showAlert(customName + ' agregado (comodín · ' + (rate > 0 ? 'con IVA' : 'sin IVA') + ' · sin stock)', 'info');
            if (typeof animateAddToCart === 'function') {
                var fromEl = (ev && ev.target) ? ev.target : document.getElementById('addProductBtn');
                animateAddToCart(fromEl && fromEl.closest ? (fromEl.closest('.btn') || fromEl) : fromEl);
            }
        });
        return;
    }

    var ex = saleItems.find(function(i) { return i.product_id == id && !i.is_open_item; });
    var nextQty = (ex ? ex.quantity : 0) + qty;

    function commit(reason, note) {
        if (ex) {
            ex.quantity += qty;
            ex.subtotal = ex.quantity * ex.unit_price;
            ex.stock = stock;
            ex.is_consignment = isConsignment;
            if (reason) {
                ex.stock_oversell_reason = reason;
                ex.stock_oversell_note = note || '';
            }
        } else {
            saleItems.push({
                product_id: id,
                product_name: name,
                quantity: qty,
                unit_price: price,
                subtotal: qty * price,
                stock: stock,
                product_type: o.dataset.type || 'product',
                is_consignment: isConsignment,
                stock_oversell_reason: reason || '',
                stock_oversell_note: note || ''
            });
        }
        document.getElementById('productQty').value = 1;
        renderItems();
        updateStockHint();
        var remaining = stock - (ex ? ex.quantity : qty);
        var level = remaining < 0 ? 'warning' : (remaining <= 0 ? 'error' : (remaining <= 5 ? 'warning' : 'info'));
        showAlert(name + ' agregado. Restante en bodega: ' + remaining, level);
        if (typeof animateAddToCart === 'function') {
            var fromEl = (ev && ev.target) ? ev.target : document.getElementById('addProductBtn');
            animateAddToCart(fromEl && fromEl.closest ? (fromEl.closest('.btn') || fromEl) : fromEl);
        }
    }

    if (!isService && nextQty > Math.max(0, stock)) {
        if (isConsignment) {
            showAlert(name + ': stock consignado insuficiente (disp. ' + stock + '). No se permite sobreventa.', 'error');
            return;
        }
        requestOversellReason(name, stock, nextQty, commit);
        return;
    }
    commit('', '');
}

function updateStockHint() {
    var hint = document.getElementById('productStockHint');
    var sel = document.getElementById('productSelect');
    if (!hint || !sel) return;
    if (!sel.value) { hint.textContent = ''; return; }
    var o = sel.options[sel.selectedIndex];
    var stock = parseInt(o.dataset.stock, 10) || 0;
    var id = o.value;
    var inSale = 0;
    var ex = saleItems.find(function(i) { return String(i.product_id) === String(id); });
    if (ex) inSale = ex.quantity;
    var remaining = stock - inSale;
    hint.innerHTML = 'Stock disponible: <strong>' + stock + '</strong>' +
        (inSale > 0 ? ' · En esta venta: <strong>' + inSale + '</strong> · Restante: <strong style="color:' + (remaining <= 0 ? '#DC2626' : '#059669') + ';">' + remaining + '</strong>' : '');
}

function removeItem(idx) { saleItems.splice(idx, 1); renderItems(); updateStockHint(); }

function setSaleItemPrice(idx, value) {
    var it = saleItems[idx];
    if (!it) return;
    var price = (window.SeriMoney && typeof SeriMoney.parse === 'function')
        ? SeriMoney.parse(value)
        : parseFloat(String(value).replace(/\./g, '').replace(',', '.'));
    if (isNaN(price) || price < 0) price = 0;
    it.unit_price = Math.round(price * 100) / 100;
    it.subtotal = it.quantity * it.unit_price;
    renderItems();
}

function renderItems() {
    var tb = document.querySelector('#itemsTable tbody');
    var tbl = document.getElementById('itemsTable');
    var t = 0;
    tb.innerHTML = '';
    if (saleItems.length === 0) { tbl.style.display = 'none'; return; }
    tbl.style.display = '';
    saleItems.forEach(function(it, i) {
        t += it.subtotal;
        var stock = parseInt(it.stock, 10);
        if (isNaN(stock)) {
            var opt = document.querySelector('#productSelect option[value="' + it.product_id + '"]');
            stock = opt ? (parseInt(opt.dataset.stock, 10) || 0) : 0;
            it.stock = stock;
        }
        var remaining = stock - it.quantity;
        var remColor = remaining < 0 ? '#B45309' : (remaining <= 0 ? '#DC2626' : (remaining <= 5 ? '#B45309' : '#059669'));
        var oversellBadge = it.stock_oversell_reason
            ? ' <span class="badge badge-warning">Sin stock · ' + esc(oversellLabel(it.stock_oversell_reason)) + '</span>'
            : '';
        if (it.is_open_item) {
            oversellBadge += ' <span class="badge badge-info">Comodín</span>';
        }
        if (it.is_consignment) {
            oversellBadge += ' <span class="badge badge-info">Consignación</span>';
        }
        var stockCell = it.is_open_item
            ? '<td style="color:var(--color-text-secondary);">—</td>'
            : '<td style="font-weight:600;color:' + remColor + ';">' + remaining + ' <small style="font-weight:400;color:var(--color-text-secondary);">/ ' + stock + '</small></td>';
        tb.innerHTML += '<tr>' +
            '<td>' + esc(it.product_name) + oversellBadge + '</td>' +
            '<td>' + it.quantity + '</td>' +
            '<td><input type="text" inputmode="decimal" class="form-control money-input" data-money="1" style="width:110px;padding:4px 8px;" value="' + (window.SeriMoney ? SeriMoney.format(it.unit_price) : it.unit_price) + '" onchange="setSaleItemPrice(' + i + ', this.value)" title="Editar precio de venta"></td>' +
            stockCell +
            '<td>' + ventasFmtMoney(it.subtotal) + '</td>' +
            '<td><button type="button" class="btn btn-sm btn-danger" onclick="removeItem(' + i + ')">X</button></td>' +
            '</tr>';
    });
    document.getElementById('saleTotal').textContent = ventasFmtMoney(t);
    document.getElementById('submitSaleBtn').textContent = 'Completar Venta (' + ventasFmtMoney(t) + ')';
}

function prepareSaleItems() {
    if (saleItems.length === 0) { showAlert('Agregue al menos un producto', 'error'); return false; }
    var f = document.querySelector('#saleModal form');
    f.querySelectorAll('.sale-item-input').forEach(function(e) { e.remove(); });
    saleItems.forEach(function(it, i) {
        for (var k in it) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'items[' + i + '][' + k + ']';
            inp.value = it[k];
            inp.className = 'sale-item-input';
            f.appendChild(inp);
        }
    });
    return true;
}

function openSaleModal() {
    saleItems = [];
    var fromCart = window.location.search.indexOf('fromCart=1') > -1;
    if (fromCart) {
        var cartData = JSON.parse(localStorage.getItem('eva_cart') || '[]');
        cartData.forEach(function(it) {
            var opt = document.querySelector('#productSelect option[value="' + it.id + '"]');
            var stock = opt ? (parseInt(opt.dataset.stock, 10) || 0) : 0;
            saleItems.push({ product_id: it.id, product_name: it.name, quantity: it.qty, unit_price: it.price, subtotal: it.price * it.qty, stock: stock });
        });
        localStorage.removeItem('eva_cart');
    }
    renderItems();
    updateStockHint();
    toggleCredit();
    resetCustomerCombobox();
    initCustomerCombobox();
    var sel = document.getElementById('productSelect');
    if (sel && !sel._stockHintBound) {
        sel.addEventListener('change', updateStockHint);
        sel._stockHintBound = true;
    }
    document.getElementById('saleModal').style.display = 'flex';
}

function closeSaleModal() { document.getElementById('saleModal').style.display = 'none'; }

function quickAddCustomer() { document.getElementById('quickCustomerModal').style.display = 'flex'; }

function closeQuickCustomer() { document.getElementById('quickCustomerModal').style.display = 'none'; }

function submitQuickCustomer(form) {
    var fd = new FormData(form);
    fetch(form.action, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) {
            showAlert(d.message, 'success');
            var newId = d.data ? d.data.id : null;
            var firstName = fd.get('first_name') || '';
            var lastName = fd.get('last_name') || '';
            var newName = (d.data && d.data.name) ? d.data.name : ((firstName + ' ' + lastName).trim() || 'Nuevo Cliente');
            if (newId) {
                if (typeof setSelectedCustomer === 'function' && document.getElementById('customerId')) {
                    setSelectedCustomer(String(newId), newName.trim());
                }
                if (typeof setPosCustomer === 'function') {
                    setPosCustomer(String(newId), newName.trim());
                } else {
                    var posSel = document.getElementById('posCustomer');
                    if (posSel && posSel.tagName === 'SELECT') {
                        var opt = document.createElement('option');
                        opt.value = String(newId);
                        opt.textContent = newName.trim();
                        opt.selected = true;
                        posSel.appendChild(opt);
                        posSel.value = String(newId);
                    }
                }
            }
            document.getElementById('quickCustomerModal').style.display = 'none';
            form.reset();
        } else {
            showAlert(d.message, 'error');
        }
    })
    .catch(function() {
        showAlert('Error de conexión', 'error');
    });
    return false;
}

function openPaymentModal(id, total, paid, credited, invoice) {
    try {
        var detailModal = document.getElementById('saleDetailModal');
        if (detailModal) {
            detailModal.style.display = 'none';
            detailModal.setAttribute('aria-hidden', 'true');
        }
        var modal = document.getElementById('paymentModal');
        var idEl = document.getElementById('paySaleId');
        var payEl = document.getElementById('payAmount');
        var infoEl = document.getElementById('payInfo');
        if (!modal || !idEl || !payEl || !infoEl) {
            if (typeof showAlert === 'function') showAlert('No se pudo abrir el modal de abono (recargue la página)', 'error');
            return;
        }
        idEl.value = String(id || '');
        var tot = Number(total) || 0;
        var pay = Number(paid) || 0;
        var nc = Number(credited) || 0;
        var net = Math.max(0, tot - nc);
        var bal = Math.max(0, net - pay);
        var dec = (typeof curDec === 'number') ? curDec : 2;
        try {
            payEl.value = (window.SeriMoney && typeof SeriMoney.format === 'function')
                ? SeriMoney.format(bal)
                : bal.toFixed(dec);
            if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(payEl);
        } catch (moneyErr) {
            payEl.value = String(bal);
        }
        var inv = String(invoice || '').trim();
        var info = (inv ? ('Factura: ' + inv + ' | ') : '') + 'Total: ' + ventasFmtMoney(tot);
        if (nc > 0.009) {
            info += ' | NC: ' + ventasFmtMoney(nc) + ' | Neto: ' + ventasFmtMoney(net);
        }
        info += ' | Pagado: ' + ventasFmtMoney(pay) + ' | Pendiente: ' + ventasFmtMoney(bal);
        infoEl.textContent = info;
        syncPayCardOriginVisibility();
        modal.style.zIndex = '1450';
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(function () {
            try { payEl.focus(); } catch (e) {}
        }, 60);
    } catch (err) {
        if (typeof showAlert === 'function') {
            showAlert('Error al abrir abono: ' + (err && err.message ? err.message : 'desconocido'), 'error');
        }
    }
}
window.openPaymentModal = openPaymentModal;

function syncPayCardOriginVisibility() {
    var wrap = document.getElementById('payCardOriginWrap');
    var sel = document.getElementById('payMethodSelect');
    if (!wrap) return;
    var method = sel ? String(sel.value || '') : '';
    var show = method === 'debit_card' || method === 'credit_card' || method === 'payment_link'
        || method === 'card' || method === 'dataphone';
    wrap.style.display = show ? '' : 'none';
    if (!show) {
        var origin = document.getElementById('payCardOrigin');
        if (origin) origin.value = 'national';
    }
}
document.addEventListener('change', function (e) {
    if (e.target && e.target.id === 'payMethodSelect') {
        syncPayCardOriginVisibility();
    }
});

function openReversePaymentModal(btn) {
    try {
        if (!btn || !btn.getAttribute) {
            btn = (typeof event !== 'undefined' && event && event.currentTarget) ? event.currentTarget : null;
        }
        var modal = document.getElementById('reversePaymentModal');
        var idEl = document.getElementById('reversePayId');
        var infoEl = document.getElementById('reversePayInfo');
        var reasonEl = document.getElementById('reversePayReason');
        if (!modal || !idEl || !btn) {
            if (typeof showAlert === 'function') {
                showAlert('No se pudo abrir la reversión de abono (recargue la página)', 'error');
            }
            return;
        }
        var payId = parseInt(btn.getAttribute('data-pay-id') || '0', 10) || 0;
        var amount = parseFloat(btn.getAttribute('data-pay-amount') || '0') || 0;
        var method = btn.getAttribute('data-pay-method') || '';
        var invoice = btn.getAttribute('data-pay-invoice') || '';
        if (payId <= 0) {
            if (typeof showAlert === 'function') showAlert('Abono no válido', 'error');
            return;
        }
        idEl.value = String(payId);
        if (reasonEl) reasonEl.value = '';
        var amtTxt = (typeof ventasFmtMoney === 'function') ? ventasFmtMoney(amount) : String(amount);
        var escFn = (typeof esc === 'function')
            ? esc
            : function (s) {
                return String(s == null ? '' : s)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            };
        if (infoEl) {
            infoEl.innerHTML = 'Se revertirá el abono de <strong>' + amtTxt + '</strong>'
                + (method ? (' · ' + escFn(method)) : '')
                + (invoice ? (' en <strong>' + escFn(invoice) + '</strong>') : '')
                + '. La venta volverá a mostrar saldo pendiente.';
        }
        var detailModal = document.getElementById('saleDetailModal');
        if (detailModal) detailModal.style.display = 'none';
        modal.style.display = 'flex';
        if (reasonEl && typeof reasonEl.focus === 'function') {
            setTimeout(function () { reasonEl.focus(); }, 50);
        }
    } catch (err) {
        if (typeof showAlert === 'function') {
            showAlert('Error al abrir reversión: ' + (err && err.message ? err.message : 'desconocido'), 'error');
        }
    }
}
window.openReversePaymentModal = openReversePaymentModal;

function openEditPaymentMethodModal(id, invoice, currentMethod) {
    var modal = document.getElementById('editPaymentMethodModal');
    var idEl = document.getElementById('editPaySaleId');
    var invEl = document.getElementById('editPayInvoice');
    var sel = document.getElementById('editPayMethodSelect');
    var mixedToggle = document.getElementById('editPayMixedToggle');
    var isMixedHidden = document.getElementById('editPayIsMixed');
    var singleWrap = document.getElementById('editPaySingleWrap');
    var mixedWrap = document.getElementById('editPayMixedWrap');
    var rowsWrap = document.getElementById('editPayMixedRows');
    var targetEl = document.getElementById('editPayTarget');
    var form = document.getElementById('editPayMethodForm');
    if (!modal || !idEl || !sel) {
        if (typeof showAlert === 'function') showAlert('No se pudo abrir el editor de medio de pago', 'error');
        return;
    }
    idEl.value = String(id);
    if (invEl) invEl.textContent = invoice || ('#' + id);
    var base = (window.invRouteVentasDetail || '').replace('action=detail', 'action=payment_splits');
    if (!base || base.indexOf('payment_splits') < 0) {
        base = (window.location.pathname.indexOf('/app/caja') >= 0
            ? (window.cajaBase || '/app/caja')
            : '/app/ventas') + '?action=payment_splits';
    }
    // Prefer ventas route for payment_splits
    var splitsUrl = (typeof window.invRouteVentasShare === 'string'
        ? window.invRouteVentasShare.replace('action=share', 'action=payment_splits')
        : '') || ((window.cajaBase || '/app/ventas').replace(/\/app\/caja.*/, '/app/ventas') + '?action=payment_splits');
    if (window.invRouteVentasDetail) {
        splitsUrl = window.invRouteVentasDetail.replace('action=detail', 'action=payment_splits');
    }

    function optsHtml(selected) {
        var tpl = document.getElementById('editPayMethodOptionsTpl') || document.getElementById('posPayMethodOptionsTpl');
        var html = tpl ? tpl.innerHTML : sel.innerHTML;
        if (!selected) return html;
        return html.replace(
            new RegExp('value="' + String(selected).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '"', 'i'),
            'value="' + selected + '" selected'
        );
    }

    var editPayTarget = 0;
    var editMixedSyncing = false;

    function parseEditMoney(raw) {
        if (window.SeriMoney && typeof SeriMoney.parse === 'function') return SeriMoney.parse(raw);
        return parseFloat(String(raw == null ? '' : raw).replace(/\./g, '').replace(',', '.')) || 0;
    }
    function formatEditMoney(n) {
        if (window.SeriMoney && typeof SeriMoney.format === 'function') return SeriMoney.format(n);
        return String(Math.round((Number(n) || 0) * 100) / 100);
    }

    function syncEditMixedRemainder(changedInput) {
        if (editMixedSyncing || !rowsWrap) return;
        var inputs = rowsWrap.querySelectorAll('.edit-pay-amount');
        if (inputs.length < 2) {
            updateMixedSummary();
            return;
        }
        var need = editPayTarget;
        editMixedSyncing = true;
        if (inputs.length === 2) {
            var edited = (changedInput === inputs[1]) ? inputs[1] : inputs[0];
            var other = edited === inputs[0] ? inputs[1] : inputs[0];
            var val = parseEditMoney(edited.value);
            if (val < 0) val = 0;
            if (val > need) val = need;
            var rest = Math.round(Math.max(0, need - val) * 100) / 100;
            edited.value = formatEditMoney(Math.round(val * 100) / 100);
            other.value = formatEditMoney(rest);
            if (window.SeriMoney && typeof SeriMoney.enhance === 'function') {
                SeriMoney.enhance(edited);
                SeriMoney.enhance(other);
            }
        } else {
            var last = inputs[inputs.length - 1];
            var sum = 0;
            var i;
            if (changedInput !== last) {
                for (i = 0; i < inputs.length - 1; i++) sum += parseEditMoney(inputs[i].value);
                last.value = formatEditMoney(Math.round(Math.max(0, need - sum) * 100) / 100);
                if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(last);
            } else {
                for (i = 1; i < inputs.length; i++) sum += parseEditMoney(inputs[i].value);
                inputs[0].value = formatEditMoney(Math.round(Math.max(0, need - sum) * 100) / 100);
                if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(inputs[0]);
            }
        }
        editMixedSyncing = false;
        updateMixedSummary();
    }

    function isGatewayPayMethod(method) {
        method = String(method || '').toLowerCase();
        return method === 'debit_card' || method === 'credit_card' || method === 'payment_link'
            || method === 'card' || method === 'dataphone';
    }

    function syncEditCardOriginVisibility() {
        var wrap = document.getElementById('editPayCardOriginWrap');
        if (!wrap) return;
        var mixedOn = !!(mixedToggle && mixedToggle.checked);
        var show = !mixedOn && isGatewayPayMethod(sel ? sel.value : '');
        wrap.style.display = show ? '' : 'none';
        if (rowsWrap) {
            rowsWrap.querySelectorAll('.edit-pay-mixed-row').forEach(function (row) {
                var m = row.querySelector('.edit-pay-method');
                var oWrap = row.querySelector('.edit-pay-origin-wrap');
                if (!oWrap) return;
                var showRow = isGatewayPayMethod(m ? m.value : '');
                oWrap.style.display = showRow ? '' : 'none';
            });
        }
    }

    function addMixedRow(method, amount, cardOrigin) {
        if (!rowsWrap) return;
        cardOrigin = cardOrigin === 'international' ? 'international' : 'national';
        var row = document.createElement('div');
        row.className = 'edit-pay-mixed-row';
        row.style.cssText = 'display:flex;gap:8px;align-items:end;margin-bottom:8px;flex-wrap:wrap;';
        row.innerHTML =
            '<div class="form-group" style="flex:1;min-width:140px;margin:0;">' +
            '<label style="font-size:12px;">Método</label>' +
            '<select class="form-control edit-pay-method" name="payment_splits[' + rowsWrap.children.length + '][method]">' +
            optsHtml(method || 'cash') + '</select></div>' +
            '<div class="form-group edit-pay-origin-wrap" style="width:130px;margin:0;display:none;">' +
            '<label style="font-size:12px;">Origen</label>' +
            '<select class="form-control edit-pay-origin" name="payment_splits[' + rowsWrap.children.length + '][card_origin]">' +
            '<option value="national"' + (cardOrigin === 'national' ? ' selected' : '') + '>Nacional</option>' +
            '<option value="international"' + (cardOrigin === 'international' ? ' selected' : '') + '>Internacional</option>' +
            '</select></div>' +
            '<div class="form-group" style="width:120px;margin:0;">' +
            '<label style="font-size:12px;">Monto</label>' +
            '<input type="text" inputmode="decimal" class="form-control money-input edit-pay-amount" data-money="1" name="payment_splits[' + (rowsWrap.children.length) + '][amount]" value="' + (amount != null ? (window.SeriMoney ? SeriMoney.format(amount) : amount) : '') + '"></div>' +
            '<button type="button" class="btn btn-sm btn-danger edit-pay-remove" title="Quitar">&times;</button>';
        rowsWrap.appendChild(row);
        var methodSel = row.querySelector('.edit-pay-method');
        if (methodSel) {
            methodSel.addEventListener('change', syncEditCardOriginVisibility);
        }
        reindexMixedRows();
        syncEditCardOriginVisibility();
        updateMixedSummary();
    }

    function reindexMixedRows() {
        if (!rowsWrap) return;
        Array.prototype.forEach.call(rowsWrap.children, function (row, i) {
            var m = row.querySelector('.edit-pay-method');
            var a = row.querySelector('.edit-pay-amount');
            var o = row.querySelector('.edit-pay-origin');
            if (m) m.name = 'payment_splits[' + i + '][method]';
            if (a) a.name = 'payment_splits[' + i + '][amount]';
            if (o) o.name = 'payment_splits[' + i + '][card_origin]';
        });
    }

    function updateMixedSummary() {
        var sum = 0;
        if (rowsWrap) {
            rowsWrap.querySelectorAll('.edit-pay-amount').forEach(function (inp) {
                sum += parseEditMoney(inp.value);
            });
        }
        var el = document.getElementById('editPayMixedSummary');
        if (el) {
            var diff = Math.round((editPayTarget - sum) * 100) / 100;
            el.textContent = 'Asignado: ' + ventasFmtMoney(sum) + ' / ' + ventasFmtMoney(editPayTarget)
                + (Math.abs(diff) > 0.02 ? ' (faltan ' + ventasFmtMoney(diff) + ')' : ' ✓');
            el.style.color = Math.abs(diff) > 0.02 ? 'var(--dmc-B45309, #B45309)' : 'var(--dmc-059669, #059669)';
        }
    }

    function setMixedMode(on) {
        if (isMixedHidden) isMixedHidden.value = on ? '1' : '0';
        if (mixedToggle) mixedToggle.checked = !!on;
        if (singleWrap) singleWrap.style.display = on ? 'none' : '';
        if (mixedWrap) mixedWrap.style.display = on ? '' : 'none';
        if (sel) {
            sel.required = !on;
            sel.disabled = !!on;
        }
        if (rowsWrap) {
            rowsWrap.querySelectorAll('select, input').forEach(function (el) {
                el.disabled = !on;
            });
        }
    }

    fetch(splitsUrl + '&id=' + encodeURIComponent(id), {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
        var splits = (d && d.splits) ? d.splits : [];
        if (d && d.paid_target != null) {
            editPayTarget = parseFloat(d.paid_target) || 0;
        } else if (splits.length) {
            editPayTarget = splits.reduce(function (acc, s) { return acc + (parseFloat(s.amount) || 0); }, 0);
        } else {
            editPayTarget = (d && d.payment_status === 'paid' && d.total != null) ? parseFloat(d.total) : 0;
        }
        if (editPayTarget <= 0.009) {
            if (typeof showAlert === 'function') {
                showAlert('No hay pagos registrados para editar en esta venta', 'error');
            }
            return;
        }
        if (targetEl) targetEl.textContent = ventasFmtMoney(editPayTarget);
        var method = (d && d.payment_method) || currentMethod || 'cash';
        var isMixed = method === 'mixed' || splits.length > 1;
        setMixedMode(isMixed);
        if (rowsWrap) rowsWrap.innerHTML = '';
        if (isMixed) {
            if (!splits.length) splits = [{ method: 'cash', amount: editPayTarget }];
            splits.forEach(function (s) { addMixedRow(s.method, s.amount, s.card_origin); });
        } else {
            var m = splits[0] ? splits[0].method : method;
            if (sel.querySelector('option[value="' + String(m).replace(/"/g, '') + '"]')) sel.value = m;
            var originSel = document.getElementById('editPayCardOrigin');
            if (originSel) {
                originSel.value = (splits[0] && splits[0].card_origin === 'international') ? 'international' : 'national';
            }
            if (window.SoftNovaCustomSelect) SoftNovaCustomSelect.bind(sel);
        }
        syncEditCardOriginVisibility();
        modal.style.display = 'flex';
    })
    .catch(function () {
        editPayTarget = 0;
        if (targetEl) targetEl.textContent = '—';
        setMixedMode(String(currentMethod || '') === 'mixed');
        if (sel.querySelector('option[value="' + String(currentMethod || 'cash').replace(/"/g, '') + '"]')) {
            sel.value = currentMethod || 'cash';
        }
        syncEditCardOriginVisibility();
        modal.style.display = 'flex';
    });

    if (sel && !sel._originBound) {
        sel._originBound = true;
        sel.addEventListener('change', syncEditCardOriginVisibility);
    }
    if (mixedToggle && !mixedToggle._bound) {
        mixedToggle._bound = true;
        mixedToggle.addEventListener('change', function () {
            setMixedMode(mixedToggle.checked);
            if (mixedToggle.checked && rowsWrap && !rowsWrap.children.length) {
                addMixedRow('cash', editPayTarget || '');
            }
            syncEditCardOriginVisibility();
        });
    }
    var addBtn = document.getElementById('editPayMixedAdd');
    if (addBtn && !addBtn._bound) {
        addBtn._bound = true;
        addBtn.addEventListener('click', function () {
            var sum = 0;
            if (rowsWrap) {
                rowsWrap.querySelectorAll('.edit-pay-amount').forEach(function (inp) {
                    sum += parseEditMoney(inp.value);
                });
            }
            var left = Math.round((editPayTarget - sum) * 100) / 100;
            addMixedRow('transfer', left > 0 ? left : '');
        });
    }
    if (rowsWrap && !rowsWrap._bound) {
        rowsWrap._bound = true;
        rowsWrap.addEventListener('click', function (e) {
            var btn = e.target.closest('.edit-pay-remove');
            if (!btn) return;
            var row = btn.closest('.edit-pay-mixed-row');
            if (row && rowsWrap.children.length > 1) {
                row.remove();
                reindexMixedRows();
                updateMixedSummary();
            }
        });
        rowsWrap.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('edit-pay-amount')) {
                syncEditMixedRemainder(e.target);
            }
        });
    }
    if (form && !form._boundSubmit) {
        form._boundSubmit = true;
        form.addEventListener('submit', function () {
            if (isMixedHidden) isMixedHidden.value = (mixedToggle && mixedToggle.checked) ? '1' : '0';
            reindexMixedRows();
        });
    }
}

function viewDetail(id) {
    fetch(window.invRouteVentasDetail + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.error) return;
        var s = d.sale;
        function moneyVal(n) {
            return ventasFmtMoney(n);
        }
        var statusNames = { paid: 'Pagado', partial: 'Parcial', pending: 'Pendiente' };
        var statusLabel = (s.status || '') === 'cancelled' ? 'Cancelado' : (statusNames[s.payment_status] || s.payment_status || '');
        var h = '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:15px;">';
        h += '<div><strong>Factura:</strong> ' + esc(s.invoice_number) + '</div>';
        h += '<div><strong>Fecha:</strong> ' + (s.sale_date || '').substr(0, 16) + '</div>';
        h += '<div><strong>Cliente:</strong> ' + esc(s.customer_name || 'General') + '</div>';
        h += '<div><strong>Estado:</strong> ' + esc(statusLabel) + '</div>';
        h += '<div><strong>Subtotal:</strong> ' + moneyVal(s.subtotal) + '</div>';
        if (parseFloat(s.discount || 0) > 0.009) {
            h += '<div><strong>Descuento:</strong> ' + moneyVal(s.discount) + '</div>';
        }
        var pf = d.profit;
        if (pf) {
            var pfProfit = parseFloat(pf.profit) || 0;
            var pfColor = pfProfit < 0 ? '#DC2626' : '#059669';
            var pfGw = parseFloat(pf.gateway_commission || 0) || 0;
            var pfDelCo = parseFloat(pf.delivery_company || 0) || 0;
            var pfLines = Array.isArray(pf.gateway_lines) ? pf.gateway_lines : [];
            h += '<div style="grid-column:1 / -1;padding:8px 10px;border-radius:8px;background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.25);">' +
                '<strong>Utilidad de la venta:</strong> <span style="color:' + pfColor + ';font-weight:700;">' + moneyVal(pfProfit) + '</span>' +
                ' <span style="color:var(--color-text-secondary);">(' + String(pf.margin_pct).replace('.', ',') + '% de margen sobre venta)</span>';
            h += '<div style="margin-top:6px;font-size:12px;color:var(--color-text-secondary);line-height:1.45;">' +
                '<div style="display:flex;justify-content:space-between;gap:12px;"><span>Venta de productos</span><span>' + moneyVal(pf.revenue) + '</span></div>' +
                '<div style="display:flex;justify-content:space-between;gap:12px;"><span>− Costo</span><span>' + moneyVal(pf.cost) + '</span></div>';
            if (pfLines.length) {
                pfLines.forEach(function (line) {
                    var amt = parseFloat(line.expense != null ? line.expense : line.commission) || 0;
                    if (amt <= 0.009) return;
                    var label = '− Comisión ' + (line.label || line.method || 'pasarela');
                    if (line.detail) {
                        label += ' <span style="opacity:.85;">(' + esc(String(line.detail)) + ')</span>';
                    }
                    h += '<div style="display:flex;justify-content:space-between;gap:12px;"><span>' + label + '</span><span>' + moneyVal(amt) + '</span></div>';
                });
            } else if (pfGw > 0.009) {
                h += '<div style="display:flex;justify-content:space-between;gap:12px;"><span>− Comisiones pasarela</span><span>' + moneyVal(pfGw) + '</span></div>';
            }
            if (pfDelCo > 0.009) {
                h += '<div style="display:flex;justify-content:space-between;gap:12px;"><span>− Domicilio empresa</span><span>' + moneyVal(pfDelCo) + '</span></div>';
            }
            h += '<div style="display:flex;justify-content:space-between;gap:12px;margin-top:2px;padding-top:4px;border-top:1px solid rgba(16,185,129,0.25);font-weight:600;color:' + pfColor + ';"><span>Utilidad</span><span>' + moneyVal(pfProfit) + '</span></div>';
            h += '</div>';
            if (parseInt(pf.items_without_cost, 10) > 0) {
                h += '<div style="font-size:12px;color:var(--dmc-B45309, #B45309);margin-top:2px;">' + parseInt(pf.items_without_cost, 10) +
                    ' producto(s) sin costo registrado: la utilidad puede estar sobreestimada.</div>';
            }
            if (d.credit_notes && d.credit_notes.length > 0) {
                h += '<div style="font-size:12px;color:var(--dmc-B45309, #B45309);margin-top:2px;">No descuenta las notas de crédito emitidas.</div>';
            }
            h += '</div>';
        }
        if (parseFloat(s.tax || 0) > 0.009) {
            h += '<div><strong>Impuesto:</strong> ' + moneyVal(s.tax) + '</div>';
        }
        var delivery = parseFloat(s.delivery_fee || 0);
        if (delivery > 0.009) {
            h += '<div><strong>Domicilio (cliente):</strong> ' + moneyVal(delivery) + '</div>';
        }
        var deliveryCo = parseFloat(s.delivery_company_fee || 0);
        if (deliveryCo > 0.009) {
            h += '<div><strong>Domicilio (empresa):</strong> ' + moneyVal(deliveryCo) + '</div>';
        }
        h += '<div><strong>Total:</strong> <span style="color:#10B981;font-size:18px;">' + moneyVal(s.total) + '</span></div>';
        var bal = d.balances || {};
        var paidAmt = parseFloat(bal.paid != null ? bal.paid : 0) || 0;
        var creditAmt = parseFloat(bal.credited != null ? bal.credited : 0) || 0;
        var netAmt = parseFloat(bal.net_total != null ? bal.net_total : s.total) || 0;
        var dueAmt = parseFloat(bal.balance != null ? bal.balance : 0) || 0;
        h += '<div><strong>Pagado:</strong> ' + moneyVal(paidAmt) + '</div>';
        if (creditAmt > 0.009) {
            h += '<div><strong>NC:</strong> ' + moneyVal(creditAmt) + ' · <strong>Neto:</strong> ' + moneyVal(netAmt) + '</div>';
        }
        h += '<div><strong>Saldo pendiente:</strong> <span style="color:' + (dueAmt > 0.009 ? '#B45309' : '#059669') + ';font-weight:700;">' + moneyVal(dueAmt) + '</span></div>';
        var cashRecv = parseFloat(s.cash_received || 0);
        var cashChange = parseFloat(s.cash_change || 0);
        if (cashRecv > 0.009) {
            h += '<div><strong>Billete / recibido:</strong> ' + moneyVal(cashRecv) + '</div>';
            h += '<div><strong>Vueltas / cambio:</strong> ' + moneyVal(cashChange) + '</div>';
        }
        var saleNotes = String(s.notes || '').trim();
        if (saleNotes) {
            // Quitar metadatos de cobro/caja para mostrar solo la observación útil.
            var noteParts = saleNotes.split(/\s*[·|]\s*/).map(function (p) { return p.trim(); }).filter(Boolean);
            var noteKeep = noteParts.filter(function (p) {
                return !/^(venta\s*r[aá]pida\s*desde\s*caja|offline|combo\s*:|mixto\s*:|recibido(?:\s+efectivo)?\s*:|cambio\s*:|vueltas\s*:|pago\s*mixto|domicilio\s*:|venta\s+al\s+por\s+mayor|descuento|recargo\s+cr[eé]dito|abono\s+inicial)/i.test(p)
                    && !/^(medio|efectivo|transferencia|dat[aá]fono|tarjeta|nequi)\b/i.test(p)
                    && !/^\d+[\d.,]*\s*$/.test(p);
            });
            var noteShow = noteKeep.join(' · ') || saleNotes;
            h += '<div style="grid-column:1 / -1;"><strong>Observación:</strong> ' + esc(noteShow) + '</div>';
        }
        h += '</div>';
        if (d.items) {
            h += '<h4>Productos</h4><table><thead><tr><th>Producto</th><th>Cant</th><th>P.Unit</th><th>Subtotal</th></tr></thead><tbody>';
            d.items.forEach(function(i) {
                if (parseInt(i.document_hidden, 10) === 1) return;
                var name = i.product_name || '';
                if (parseInt(i.is_combo, 10) === 1 && name.toLowerCase().indexOf('combo') !== 0) {
                    name = 'Combo: ' + name;
                }
                h += '<tr><td>' + esc(name) + (parseInt(i.is_combo, 10) === 1 ? ' <span class="badge badge-info">Combo</span>' : '') + '</td><td>' + i.quantity + '</td><td>' + moneyVal(i.unit_price) + '</td><td>' + moneyVal(i.subtotal) + '</td></tr>';
            });
            h += '</tbody></table>';
        }
        if (d.payments && d.payments.length > 0) {
            var canReverse = !!d.can_reverse_payments;
            var invAttr = esc(String(s.invoice_number || ''));
            h += '<h4>Pagos / abonos</h4><table><thead><tr><th>Fecha</th><th>Monto</th><th>Método</th><th>Notas</th>';
            if (canReverse) h += '<th></th>';
            h += '</tr></thead><tbody>';
            d.payments.forEach(function(p) {
                var methodLabel = ventasPayMethodLabel(p.payment_method);
                var isReversed = String(p.status || 'active').toLowerCase() === 'reversed';
                var rowStyle = isReversed ? ' style="opacity:.65;text-decoration:line-through;"' : '';
                var notesTxt = p.notes || '';
                if (isReversed && p.reversed_reason) {
                    notesTxt = (notesTxt ? notesTxt + ' · ' : '') + 'Revertido: ' + p.reversed_reason;
                }
                h += '<tr' + rowStyle + '><td>' + (p.payment_date || '').substr(0, 16) + '</td><td>' + moneyVal(p.amount) + '</td><td>'
                    + esc(methodLabel) + (isReversed ? ' <span class="badge badge-secondary">Revertido</span>' : '')
                    + '</td><td>' + esc(notesTxt) + '</td>';
                if (canReverse) {
                    if (isReversed) {
                        h += '<td><span style="font-size:11px;color:var(--color-text-secondary);">—</span></td>';
                    } else {
                        h += '<td><button type="button" class="btn btn-sm btn-danger" title="Revertir este abono"'
                            + ' data-pay-id="' + (parseInt(p.id, 10) || 0) + '"'
                            + ' data-pay-amount="' + (parseFloat(p.amount) || 0) + '"'
                            + ' data-pay-method="' + esc(methodLabel) + '"'
                            + ' data-pay-invoice="' + invAttr + '"'
                            + ' onclick="openReversePaymentModal(this)">Revertir</button></td>';
                    }
                }
                h += '</tr>';
            });
            h += '</tbody></table>';
        } else if (dueAmt > 0.009) {
            h += '<p style="margin:8px 0;font-size:13px;color:var(--color-text-secondary);">Aún no hay abonos registrados.</p>';
        }
        if (d.can_abonar || dueAmt > 0.009) {
            h += '<div style="margin-top:10px;">' +
                '<button type="button" class="btn btn-sm btn-success" data-action="abonar-venta"'
                + ' data-sale-id="' + (parseInt(s.id, 10) || 0) + '"'
                + ' data-total="' + (parseFloat(s.total) || 0) + '"'
                + ' data-paid="' + paidAmt + '"'
                + ' data-credited="' + creditAmt + '"'
                + ' data-invoice="' + esc(String(s.invoice_number || '')) + '"'
                + '>Registrar abono</button></div>';
        }
        var changes = d.payment_changes || [];
        if (changes.length > 0) {
            h += '<div style="margin-top:8px;padding:8px 10px;border-radius:8px;background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.25);">';
            h += '<strong>Cambio de medio de pago</strong> <span class="badge badge-info">' + changes.length + '</span>';
            changes.forEach(function(ch) {
                var delta = ch.delta_cash != null ? parseFloat(ch.delta_cash) : 0;
                var when = (ch.at || '').substr(0, 16);
                h += '<div style="font-size:13px;margin-top:4px;">Antes: <strong>' + esc(ch.from || '—') + '</strong> → Ahora: <strong>' + esc(ch.to || '—') + '</strong>';
                if (when || ch.user) {
                    h += ' <span style="color:var(--color-text-secondary);">(' + esc(when) + (ch.user ? ' · ' + esc(ch.user) : '') + ')</span>';
                }
                if (Math.abs(delta) > 0.009) {
                    h += ' <span style="color:var(--color-text-secondary);">· ' + (delta < 0 ? 'sale del cajón ' : 'entra al cajón ') + moneyVal(Math.abs(delta)) + '</span>';
                }
                h += '</div>';
            });
            h += '</div>';
        } else if (d.payments && d.payments.length > 0) {
            h += '<div style="margin-top:6px;font-size:12px;color:var(--color-text-secondary);">Sin cambios de medio de pago.</div>';
        }
        if (d.credit_notes && d.credit_notes.length > 0) {
            h += '<h4>Notas de crédito</h4><table><thead><tr><th>Número</th><th>Fecha</th><th>Motivo</th><th>Stock</th><th>Total</th><th></th></tr></thead><tbody>';
            d.credit_notes.forEach(function(n) {
                h += '<tr><td>' + esc(n.credit_number || '') + '</td>';
                h += '<td>' + esc((n.credit_date || '').toString().substr(0, 10)) + '</td>';
                h += '<td>' + esc(n.reason || '—') + '</td>';
                h += '<td>' + (parseInt(n.affects_stock, 10) === 1 ? 'Reingreso' : 'No') + '</td>';
                h += '<td>' + moneyVal(n.total) + '</td>';
                h += '<td><a class="btn btn-sm btn-primary" href="' + (window.ventasBase || '/app/ventas') +
                    '?action=credit_note_pdf&id=' + n.id + '" target="_blank" rel="noopener">PDF</a></td></tr>';
            });
            h += '</tbody></table>';
        }
        if ((s.status || '') !== 'cancelled') {
            h += '<div style="margin-top:12px;"><button type="button" class="btn btn-sm btn-warning" onclick="document.getElementById(\'saleDetailModal\').style.display=\'none\';openSaleCreditNoteModal(' + s.id + ')">Emitir nota de crédito</button></div>';
        }
        document.getElementById('saleDetailContent').innerHTML = h;
        document.getElementById('saleDetailModal').style.display = 'flex';
    });
}

// Delegación: Abonar / Revertir desde el detalle (evita onclick inline roto / cache).
(function bindSaleDetailActions() {
    var root = document.getElementById('saleDetailContent');
    if (!root || root.dataset.abonarBound === '1') return;
    root.dataset.abonarBound = '1';
    root.addEventListener('click', function (ev) {
        var t = ev.target;
        if (!t || !t.closest) return;
        var abonarBtn = t.closest('[data-action="abonar-venta"]');
        if (abonarBtn) {
            ev.preventDefault();
            ev.stopPropagation();
            openPaymentModal(
                parseInt(abonarBtn.getAttribute('data-sale-id'), 10) || 0,
                parseFloat(abonarBtn.getAttribute('data-total')) || 0,
                parseFloat(abonarBtn.getAttribute('data-paid')) || 0,
                parseFloat(abonarBtn.getAttribute('data-credited')) || 0,
                abonarBtn.getAttribute('data-invoice') || ''
            );
            return;
        }
        var revBtn = t.closest('[data-pay-id]');
        if (revBtn && revBtn.classList.contains('btn-danger') && /revertir/i.test(revBtn.textContent || '')) {
            ev.preventDefault();
            ev.stopPropagation();
            openReversePaymentModal(revBtn);
        }
    });
})();

function onScnReasonChange() {
    var code = document.getElementById('scnReasonCode');
    var reason = document.getElementById('scnReason');
    var stock = document.getElementById('scnAffectsStock');
    if (!code || !reason || !stock) return;
    var map = {
        expired: 'Producto vencido',
        broken: 'Producto roto / dañado',
        wrong: 'Producto equivocado',
        other: ''
    };
    var label = map[code.value] || '';
    if (label && !reason.value) reason.value = label;
    // Vencido/roto: no reingresar por defecto.
    stock.checked = !(code.value === 'expired' || code.value === 'broken');
}

function openSaleCreditNoteModal(id) {
    fetch(window.invRouteVentasDetail + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.error || !d.sale) {
                return showAlert(d.error || 'Venta no encontrada', 'error');
            }
            var s = d.sale;
            var items = d.items || [];
            if ((s.status || '') === 'cancelled') {
                return showAlert('No se puede emitir NC sobre una venta cancelada', 'warning');
            }
            document.getElementById('scnSaleId').value = s.id;
            document.getElementById('scnSaleLabel').textContent =
                'Venta ' + (s.invoice_number || ('#' + s.id)) + (s.customer_name ? ' — ' + s.customer_name : '');
            var today = new Date();
            document.getElementById('scnDate').value =
                today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
            document.getElementById('scnReasonCode').value = '';
            document.getElementById('scnReason').value = '';
            document.getElementById('scnRefundMethod').value = 'auto';
            document.getElementById('scnAffectsStock').checked = true;

            var body = document.getElementById('scnItemsBody');
            body.innerHTML = '';
            var hasAvail = false;
            items.forEach(function(it) {
                var sold = parseInt(it.quantity, 10) || 0;
                var credited = parseInt(it.credited_qty || 0, 10) || 0;
                var avail = Math.max(0, sold - credited);
                if (avail > 0) hasAvail = true;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>' + esc(it.product_name) +
                    '<input type="hidden" name="item_id[]" value="' + it.id + '"></td>' +
                    '<td>' + sold + '</td>' +
                    '<td>' + credited + '</td>' +
                    '<td>' + avail + '</td>' +
                    '<td><input type="number" name="quantity[]" class="form-control" min="0" max="' + avail +
                    '" value="0" ' + (avail <= 0 ? 'disabled' : '') + ' style="width:90px;"></td>';
                body.appendChild(tr);
            });
            if (!hasAvail) {
                return showAlert('No hay cantidades disponibles para acreditar en esta venta', 'warning');
            }
            document.getElementById('saleCreditNoteModal').style.display = 'flex';
        })
        .catch(function() { showAlert('No se pudo cargar la venta', 'error'); });
}

document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('saleCreditNoteForm');
    if (!form || form.dataset.scnBound) return;
    form.dataset.scnBound = '1';
    form.addEventListener('submit', function(e) {
        var code = document.getElementById('scnReasonCode');
        if (code && !code.value) {
            e.preventDefault();
            e.stopPropagation();
            showAlert('Seleccione el motivo de la nota de crédito', 'warning');
            return false;
        }
        var qtyInputs = form.querySelectorAll('input[name="quantity[]"]:not([disabled])');
        var totalQty = 0;
        qtyInputs.forEach(function(inp) {
            totalQty += parseInt(inp.value, 10) || 0;
        });
        if (totalQty <= 0) {
            e.preventDefault();
            e.stopPropagation();
            showAlert('Indique al menos una cantidad a devolver', 'warning');
            return false;
        }
        var stock = document.getElementById('scnAffectsStock');
        if (stock && (code.value === 'expired' || code.value === 'broken')) {
            stock.checked = false;
        }
    }, true);
});

function printInvoice(id) {
    viewDetail(id);
    setTimeout(function() { window.print(); }, 500);
}

document.addEventListener('DOMContentLoaded', function() {
    initCustomerCombobox();
    if (window.location.search.indexOf('fromCart=1') > -1) {
        openSaleModal();
    }
    var scan = document.getElementById('saleBarcodeScan');
    if (scan) {
        scan.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            var code = (scan.value || '').trim();
            if (!code || !window.SoftNovaBarcode) return;
            SoftNovaBarcode.lookup(code).then(function(d) {
                scan.value = '';
                if (!d || !d.success || !d.product) {
                    showAlert('Producto no encontrado: ' + code, 'warning');
                    return;
                }
                var p = d.product;
                var sel = document.getElementById('productSelect');
                if (!sel) return;
                var opt = sel.querySelector('option[value="' + p.id + '"]');
                if (!opt) {
                    opt = document.createElement('option');
                    opt.value = p.id;
                    opt.setAttribute('data-price', p.sale_price);
                    opt.setAttribute('data-name', p.name);
                    opt.setAttribute('data-stock', p.stock);
                    opt.setAttribute('data-code', p.code || code);
                    opt.textContent = (p.code ? p.code + ' — ' : '') + p.name;
                    sel.appendChild(opt);
                }
                sel.value = opt.value;
                var qty = document.getElementById('productQty');
                if (qty) qty.value = '1';
                addProduct({ target: document.getElementById('addProductBtn') || sel });
            });
        });
    }
});
