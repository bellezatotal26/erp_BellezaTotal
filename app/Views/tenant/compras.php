<?php
$layout = 'tenant';
$title = 'Compras - ' . ($tenantName ?? 'Sistema');
$pageTitle = 'Compras / Órdenes de compra';
$tenantName = $tenantName ?? 'Mi Empresa';
$userName = $userName ?? 'Usuario';
$orders = $orders ?? [];
$products = $products ?? [];
$suppliers = $suppliers ?? [];
$categories = $categories ?? [];
$defaultTaxRate = $defaultTaxRate ?? 0;
$openTotal = $openTotal ?? 0;
$monthReceived = $monthReceived ?? 0;
$payableTotal = $payableTotal ?? 0;
$payableOrders = $payableOrders ?? [];
$pendingInvoices = $pendingInvoices ?? [];
$aiInvoiceReady = !empty($aiInvoiceReady);
$statusFilter = $statusFilter ?? 'open';
$dueFilter = $dueFilter ?? '';
$paymentFilter = $paymentFilter ?? '';
$qFilter = $qFilter ?? '';
$fromFilter = $fromFilter ?? '';
$toFilter = $toFilter ?? '';
$supplierFilter = (int)($supplierFilter ?? 0);
$paidMonth = $paidMonth ?? 0;
$invoiceQuick = $invoiceQuick ?? [];
$invoiceFiltered = $invoiceFiltered ?? ['count' => 0, 'balance' => 0];
$comprasTab = $comprasTab ?? 'ordenes';
$isFacturasTab = $comprasTab === 'facturas';
$creditNotesPanel = !empty($creditNotesPanel);
$creditNotes = $creditNotes ?? [];
$creditNotesQ = $creditNotesQ ?? '';
$currency = $currency ?? ['symbol' => '$', 'decimals' => 0, 'decimal' => ',', 'thousands' => '.'];
$pagination = $pagination ?? null;
$perPageOptions = $perPageOptions ?? [20, 50, 100, 200];
$listQuery = $listQuery ?? [];
$sortFilters = $sortFilters ?? [
    'sort' => '',
    'dir' => 'desc',
    'query' => $listQuery,
];
$canCreate = \SoftNova\Core\TenantMiddleware::canDo('create', 'compras');
$needBarcode = !$creditNotesPanel;
$canEdit = \SoftNova\Core\TenantMiddleware::canDo('edit', 'compras');
$canDelete = \SoftNova\Core\TenantMiddleware::canDo('delete', 'compras');
$canManageInvoices = \SoftNova\Core\TenantMiddleware::isManagement();
$comprasBase = $viewInstance->route('app/compras');

if (!function_exists('fmtC')) {
    function fmtC(float $a, array $c): string
    {
        return $c['symbol'] . ' ' . number_format($a, $c['decimals'], $c['decimal'] ?? ',', $c['thousands'] ?? '.');
    }
}

$statusLabels = [
    'draft' => 'Borrador',
    'ordered' => 'Ordenada',
    'received' => 'Recibida',
    'cancelled' => 'Cancelada',
];

if ($creditNotesPanel) {
    $pageTitle = 'Notas de crédito (compras)';
} elseif ($isFacturasTab) {
    $pageTitle = 'Compras / Facturas';
} else {
    $pageTitle = 'Compras / Órdenes de compra';
}
?>
<meta name="currency-symbol" content="<?php echo htmlspecialchars($currency['symbol']); ?>">
<meta name="currency-decimals" content="<?php echo (int)$currency['decimals']; ?>">
<meta name="currency-thousands" content="<?php echo htmlspecialchars($currency['thousands'] ?? '.'); ?>">
<meta name="currency-decimal" content="<?php echo htmlspecialchars($currency['decimal'] ?? ','); ?>">
<?php echo flashMessage(); ?>

<?php if ($creditNotesPanel): ?>
<div style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap;align-items:center;">
    <a href="<?php echo $viewInstance->route('app/compras'); ?>?action=facturas" class="btn btn-secondary">← Volver a facturas</a>
    <?php if ($canEdit): ?>
        <span style="font-size:13px;color:var(--color-text-secondary);">
            Para emitir una NC use el botón <strong>NC</strong> en la pestaña Facturas.
        </span>
    <?php endif; ?>
    <?php if (\SoftNova\Core\TenantMiddleware::canDo('export', 'compras')): ?>
        <a href="<?php echo $viewInstance->route('app/compras'); ?>?action=export&amp;panel=notas_credito<?php echo $creditNotesQ !== '' ? '&amp;q=' . rawurlencode($creditNotesQ) : ''; ?>"
           class="btn btn-secondary" title="Exportar NC (respeta búsqueda)">Exportar CSV</a>
    <?php endif; ?>
    <form method="GET" action="<?php echo $viewInstance->route('app/compras'); ?>" style="display:flex;gap:8px;align-items:center;margin-left:auto;">
        <input type="hidden" name="action" value="notas_credito">
        <input type="search" name="q" value="<?php echo htmlspecialchars($creditNotesQ); ?>" class="form-control" placeholder="Buscar NC, OC, proveedor…" style="min-width:220px;">
        <button type="submit" class="btn btn-primary">Buscar</button>
    </form>
</div>

<div class="card neumorphic">
    <div class="card-header"><h3>Notas de crédito emitidas</h3></div>
    <div class="card-body">
        <?php if (empty($creditNotes)): ?>
            <p style="text-align:center;color:var(--color-text-secondary);padding:20px;">
                Aún no hay notas de crédito. Emítalas desde Facturas (botón NC).
            </p>
        <?php else: ?>
            <div class="table-container"><table>
                <thead>
                    <tr>
                        <th>Número</th><th>Fecha</th><th>Proveedor</th><th>OC</th><th>Factura</th>
                        <th>Motivo</th><th>Stock</th><th>Asiento</th><th>Total</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($creditNotes as $n): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars((string)$n['credit_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars(substr((string)($n['credit_date'] ?? ''), 0, 10)); ?></td>
                        <td><?php echo htmlspecialchars((string)($n['supplier_name'] ?? '—')); ?></td>
                        <td>
                            <?php if (!empty($n['purchase_order_id'])): ?>
                                <button type="button" class="btn btn-sm btn-secondary" onclick="viewPurchase(<?php echo (int)$n['purchase_order_id']; ?>)">
                                    <?php echo htmlspecialchars((string)($n['order_number'] ?? '#' . $n['purchase_order_id'])); ?>
                                </button>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars((string)($n['invoice_number'] ?? $n['external_number'] ?? '—')); ?></td>
                        <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars((string)($n['reason'] ?? '')); ?>">
                            <?php echo htmlspecialchars((string)($n['reason'] ?: '—')); ?>
                        </td>
                        <td><?php echo (int)($n['affects_stock'] ?? 0) === 1 ? 'Sí' : 'No'; ?></td>
                        <td><?php echo htmlspecialchars((string)($n['accounting_entry_number'] ?? '—')); ?></td>
                        <td><?php echo fmtC((float)$n['total'], $currency); ?></td>
                        <td class="table-actions" style="white-space:nowrap;">
                            <a class="btn btn-sm btn-primary"
                               href="<?php echo $viewInstance->route('app/compras'); ?>?action=credit_note_pdf&amp;id=<?php echo (int)$n['id']; ?>"
                               target="_blank" rel="noopener">PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php if (!empty($pagination)): ?>
                <?php
                $paginationBaseUrl = $viewInstance->route('app/compras');
                $paginationQuery = $listQuery ?: array_filter([
                    'action' => 'notas_credito',
                    'q' => $creditNotesQ !== '' ? $creditNotesQ : null,
                ]);
                $paginationPerPageOptions = $perPageOptions;
                $viewInstance->partial('pagination', compact('pagination', 'paginationBaseUrl', 'paginationQuery', 'paginationPerPageOptions'));
                ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div id="purchaseDetailModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:720px;max-height:85vh;overflow-y:auto;">
        <div class="modal-header">
            <h3>Detalle de compra</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('purchaseDetailModal').style.display='none'">&times;</button>
        </div>
        <div class="modal-body" id="purchaseDetailContent"></div>
    </div>
</div>
<script>
var comprasBase = <?php echo json_encode($viewInstance->route('app/compras')); ?>;
window.poCurrency = {
    symbol: <?php echo json_encode($currency['symbol'] ?? '$'); ?>,
    decimals: <?php echo (int)($currency['decimals'] ?? 0); ?>,
    decimal: <?php echo json_encode($currency['decimal'] ?? ','); ?>,
    thousands: <?php echo json_encode($currency['thousands'] ?? '.'); ?>
};
function poMoney(v) {
    var c = window.poCurrency || { symbol: '$', decimals: 0, decimal: ',', thousands: '.' };
    var n = parseFloat(v);
    if (!isFinite(n)) n = 0;
    var formatted;
    if (window.SeriMoney && typeof SeriMoney.format === 'function') {
        formatted = SeriMoney.format(n, {
            decimals: c.decimals,
            decimal: c.decimal || ',',
            thousands: c.thousands || '.'
        });
    } else {
        var fixed = Math.abs(n).toFixed(c.decimals);
        var parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.thousands || '.');
        formatted = (n < 0 ? '-' : '') + (c.decimals > 0
            ? parts[0] + (c.decimal || ',') + parts[1]
            : parts[0]);
    }
    return (c.symbol || '$') + ' ' + formatted;
}
function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
        return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
}
function viewPurchase(id) {
    fetch(comprasBase + '?action=detail&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success || !d.order) return showAlert(d.message || 'No se pudo cargar', 'error');
            var o = d.order, items = o.items || [];
            var h = '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">';
            h += '<div><strong>OC:</strong> ' + esc(o.order_number) + '</div>';
            h += '<div><strong>Estado:</strong> ' + esc(o.status) + '</div>';
            h += '<div><strong>Proveedor:</strong> ' + esc(o.supplier_name || '—') + '</div>';
            h += '<div><strong>Factura:</strong> ' + esc(o.invoice_number || '—') + '</div>';
            h += '<div><strong>Total:</strong> ' + poMoney(o.total) + '</div>';
            h += '<div><strong>Notas crédito:</strong> ' + poMoney(o.credit_total) + '</div>';
            h += '<div><strong>Asiento:</strong> ' + esc(o.accounting_entry_number || (o.accounting_entry_id ? ('#'+o.accounting_entry_id) : 'pendiente')) + '</div>';
            h += '</div>';
            if (o.review_notes) {
                h += '<p style="margin:0 0 12px;padding:10px 12px;border-radius:8px;background:rgba(37,99,235,0.06);border:1px solid rgba(37,99,235,0.2);font-size:13px;">'
                    + '<strong>Observación:</strong> ' + esc(o.review_notes) + '</p>';
            }
            if (items.length) {
                h += '<table><thead><tr><th>Producto</th><th>Cant</th><th>Costo</th><th>Total</th></tr></thead><tbody>';
                items.forEach(function(it) {
                    h += '<tr><td>' + esc(it.product_name) + '</td><td>' + it.quantity + '</td>';
                    h += '<td>' + poMoney(it.unit_cost) + '</td>';
                    h += '<td>' + poMoney(it.line_total) + '</td></tr>';
                });
                h += '</tbody></table>';
            }
            var notes = o.credit_notes || [];
            if (notes.length) {
                h += '<h4 style="margin-top:16px;">Notas de crédito</h4>';
                h += '<table><thead><tr><th>Número</th><th>Fecha</th><th>Motivo</th><th>Stock</th><th>Asiento</th><th>Total</th><th></th></tr></thead><tbody>';
                notes.forEach(function(n) {
                    h += '<tr><td>' + esc(n.credit_number || '') + '</td>';
                    h += '<td>' + esc((n.credit_date || '').substr(0,10)) + '</td>';
                    h += '<td>' + esc(n.reason || n.external_number || '—') + '</td>';
                    h += '<td>' + (parseInt(n.affects_stock, 10) === 1 ? 'Sí' : 'No') + '</td>';
                    h += '<td>' + esc(n.accounting_entry_number || '—') + '</td>';
                    h += '<td>' + poMoney(n.total) + '</td>';
                    h += '<td><a class="btn btn-sm btn-primary" href="' + comprasBase + '?action=credit_note_pdf&id=' + n.id + '" target="_blank" rel="noopener">PDF</a></td></tr>';
                });
                h += '</tbody></table>';
            } else {
                h += '<p class="rpt-empty" style="padding:12px;">Sin notas de crédito en esta OC</p>';
            }
            document.getElementById('purchaseDetailContent').innerHTML = h;
            document.getElementById('purchaseDetailModal').style.display = 'flex';
        });
}
</script>
<?php return; endif; ?>

<?php
$comprasBase = $viewInstance->route('app/compras');
$tabBtn = static function (bool $active): string {
    return $active
        ? 'btn btn-primary'
        : 'btn btn-secondary';
};
?>

<?php
$purchaseBudget = $purchaseBudget ?? null;
$canEditBudget = \SoftNova\Core\TenantMiddleware::isManagement();
?>
<div class="po-top-row">
<div class="po-top-row__tabs">
    <a href="<?php echo $comprasBase; ?>" class="<?php echo $tabBtn(!$isFacturasTab); ?>">Órdenes de compra</a>
    <a href="<?php echo $comprasBase; ?>?action=facturas" class="<?php echo $tabBtn($isFacturasTab); ?>">Facturas</a>
    <a href="<?php echo $comprasBase; ?>?action=notas_credito" class="btn btn-secondary">Notas de crédito</a>
    <a href="<?php echo $comprasBase; ?>?action=reposicion" class="btn btn-secondary">Panel de reposición</a>
</div>
<?php // Semáforo de compras: SOLO visible para administrador y gerencia. ?>
<?php if (is_array($purchaseBudget) && $canEditBudget): ?>
<?php
$pb = $purchaseBudget;
$pbLevel = (string)$pb['level'];
$pbBarPct = min(100, max(0, (float)$pb['pct']));
?>
<?php
$pbFrom = (string)($pb['from'] ?? date('Y-m-01'));
$pbTo = (string)($pb['to'] ?? date('Y-m-t'));
$pbPendingCount = (int)($pb['pending_count'] ?? 0);
$pbPendingTotal = (float)($pb['pending_total'] ?? 0);
$pbDiscountsTotal = (float)($pb['discounts_total'] ?? 0);
$pbTip = 'OC pendientes: ' . fmtC((float)$pb['orders_total'], $currency) . ' (' . (int)$pb['orders_count'] . ')'
    . ' · Facturas recibidas: ' . fmtC((float)$pb['invoices_total'], $currency) . ' (' . (int)$pb['invoices_count'] . ', neto de NC)'
    . ' · Facturas leídas por confirmar: ' . fmtC($pbPendingTotal, $currency) . ' (' . $pbPendingCount . ', sin las enlazadas a una OC abierta)'
    . ' · Descuentos comerciales: ' . fmtC($pbDiscountsTotal, $currency);
if ($pbLevel !== 'none') {
    $pbTip .= ' · Alerta amarilla desde ' . (int)$pb['warn_pct'] . '%';
    if (!empty($pb['prorated'])) {
        $pbTip .= ' · Límite proporcional al rango (mensual ' . fmtC((float)$pb['monthly_limit'], $currency) . ')';
    }
}
?>
<div class="card neumorphic po-budget po-budget--<?php echo htmlspecialchars($pbLevel); ?>" title="<?php echo htmlspecialchars($pbTip); ?>">
    <div class="po-budget__head">
        <div class="po-budget__lights" aria-hidden="true">
            <span class="po-budget__light po-budget__light--red<?php echo $pbLevel === 'red' ? ' is-on' : ''; ?>"></span>
            <span class="po-budget__light po-budget__light--yellow<?php echo $pbLevel === 'yellow' ? ' is-on' : ''; ?>"></span>
            <span class="po-budget__light po-budget__light--green<?php echo $pbLevel === 'green' ? ' is-on' : ''; ?>"></span>
        </div>
        <div class="po-budget__title">
            <h4>Semáforo compras · <?php echo htmlspecialchars((string)$pb['month_label']); ?></h4>
            <span class="po-budget__status"><?php echo htmlspecialchars((string)$pb['label']); ?></span>
        </div>
        <?php if ($canEditBudget): ?>
            <button type="button" class="btn btn-sm btn-secondary po-budget__edit" onclick="openPurchaseLimitModal()">
                <?php echo $pbLevel === 'none' ? 'Definir límite' : 'Editar'; ?>
            </button>
        <?php endif; ?>
    </div>
    <form method="GET" action="<?php echo $comprasBase; ?>" class="po-budget__range">
        <?php if ($isFacturasTab): ?><input type="hidden" name="action" value="facturas"><?php endif; ?>
        <label>Desde <input type="date" name="pb_from" class="form-control" value="<?php echo htmlspecialchars($pbFrom); ?>"></label>
        <label>Hasta <input type="date" name="pb_to" class="form-control" value="<?php echo htmlspecialchars($pbTo); ?>"></label>
        <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        <?php if (empty($pb['is_default_range'])): ?>
            <a href="<?php echo $comprasBase; ?><?php echo $isFacturasTab ? '?action=facturas' : ''; ?>" class="po-budget__reset">Mes actual</a>
        <?php endif; ?>
    </form>
    <?php if ($pbLevel === 'none'): ?>
        <div class="po-budget__line">
            <span>Compras del periodo (OC + facturas + leídas por confirmar): <strong><?php echo fmtC((float)$pb['used'], $currency); ?></strong></span>
        </div>
    <?php else: ?>
        <div class="po-budget__bar">
            <div class="po-budget__fill" style="width:<?php echo $pbBarPct; ?>%;"></div>
            <span class="po-budget__mark" style="left:<?php echo (int)$pb['warn_pct']; ?>%;"></span>
        </div>
        <div class="po-budget__line">
            <span><strong><?php echo fmtC((float)$pb['used'], $currency); ?></strong> de <?php echo fmtC((float)$pb['limit'], $currency); ?><?php echo !empty($pb['prorated']) ? ' <small>(proporcional)</small>' : ''; ?> (<?php echo number_format((float)$pb['pct'], 1, ',', '.'); ?>%)</span>
            <?php if ((float)$pb['available'] >= 0): ?>
                <span>Disponible <strong class="po-budget__avail"><?php echo fmtC((float)$pb['available'], $currency); ?></strong></span>
            <?php else: ?>
                <span>Excedido <strong class="po-budget__over"><?php echo fmtC(abs((float)$pb['available']), $currency); ?></strong></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="po-budget__line po-budget__line--sub">
        <span>OC: <?php echo fmtC((float)$pb['orders_total'], $currency); ?> (<?php echo (int)$pb['orders_count']; ?>)</span>
        <span>Facturas: <?php echo fmtC((float)$pb['invoices_total'], $currency); ?> (<?php echo (int)$pb['invoices_count']; ?>)</span>
        <span class="<?php echo $pbPendingCount > 0 ? 'po-budget__pending' : ''; ?>">Leídas por confirmar:
            <?php if ($pbPendingCount > 0): ?>
                <a href="<?php echo $comprasBase; ?>?action=facturas#pendingInvoicesCard"><?php echo fmtC($pbPendingTotal, $currency); ?> (<?php echo $pbPendingCount; ?>)</a>
            <?php else: ?>
                <?php echo fmtC(0, $currency); ?> (0)
            <?php endif; ?>
        </span>
        <span title="Suma de descuentos comerciales de facturas recibidas y leídas por confirmar del periodo">
            Descuentos: <strong style="color:var(--dmc-B45309, #B45309);"><?php echo fmtC($pbDiscountsTotal, $currency); ?></strong>
        </span>
    </div>
</div>
<?php endif; ?>
</div>

<?php if (is_array($purchaseBudget) && $canEditBudget): ?>
<div id="purchaseLimitModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:440px;">
        <div class="modal-header">
            <h3>Límite mensual de compras</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('purchaseLimitModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $comprasBase; ?>?action=purchase_limit">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="return" value="<?php echo $isFacturasTab ? 'facturas' : ''; ?>">
            <?php if (empty($pb['is_default_range'])): ?>
                <input type="hidden" name="pb_from" value="<?php echo htmlspecialchars($pbFrom); ?>">
                <input type="hidden" name="pb_to" value="<?php echo htmlspecialchars($pbTo); ?>">
            <?php endif; ?>
            <div class="modal-body">
                <p style="font-size:13px;color:var(--color-text-secondary);margin:0 0 12px;">
                    Suma las OC pendientes, las facturas recibidas (descontando notas crédito) y las facturas leídas
                    pendientes de confirmar del periodo. Las anuladas o descartadas no cuentan.
                    Con un rango distinto a un mes, el límite se aplica en proporción a los días.
                    Deje el monto en 0 para desactivar el semáforo.
                </p>
                <div class="form-group">
                    <label for="poBudgetLimit">Monto límite mensual</label>
                    <input type="number" name="limit" id="poBudgetLimit" class="form-control" min="0" step="1"
                           value="<?php echo (float)($pb['monthly_limit'] ?? $pb['limit']) > 0 ? htmlspecialchars((string)round((float)($pb['monthly_limit'] ?? $pb['limit']))) : ''; ?>"
                           placeholder="Ej: 15000000">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="poBudgetWarn">Alerta amarilla desde (% del límite)</label>
                    <input type="number" name="warn_pct" id="poBudgetWarn" class="form-control" min="1" max="99" step="1"
                           value="<?php echo (int)$pb['warn_pct']; ?>" required>
                </div>
            </div>
            <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('purchaseLimitModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
<script>
function openPurchaseLimitModal() {
    document.getElementById('purchaseLimitModal').style.display = 'flex';
    var el = document.getElementById('poBudgetLimit');
    if (el) { el.focus(); }
}
</script>
<?php endif; ?>

<style>
.po-budget { flex: 0 0 calc(50% - 6px); padding: 14px 18px; margin: 0; border-left: 5px solid #94A3B8; min-width: 0;
    display: flex; flex-direction: column; justify-content: center; gap: 2px; }
@media (max-width: 900px) { .po-budget { flex-basis: 100%; } }
.po-budget--green { border-left-color: #10B981; }
.po-budget--yellow { border-left-color: #F59E0B; }
.po-budget--red { border-left-color: #DC2626; }
.po-budget__head { display: flex; align-items: center; gap: 12px; }
.po-budget__lights { display: flex; gap: 5px; padding: 5px 7px; border-radius: 14px; background: #1F2937; flex-shrink: 0; }
.po-budget__light { width: 13px; height: 13px; border-radius: 50%; opacity: .22; }
.po-budget__light--red { background: #EF4444; }
.po-budget__light--yellow { background: #FBBF24; }
.po-budget__light--green { background: #10B981; }
.po-budget__light.is-on { opacity: 1; box-shadow: 0 0 6px currentColor; }
.po-budget__light--red.is-on { color: #EF4444; }
.po-budget__light--yellow.is-on { color: #FBBF24; }
.po-budget__light--green.is-on { color: #10B981; }
.po-budget__title { flex: 1; min-width: 0; display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
.po-budget__title h4 { margin: 0; font-size: 14px; white-space: nowrap; }
.po-budget__status { font-size: 12px; font-weight: 600; color: var(--color-text-secondary); }
.po-budget__edit { padding: 3px 10px; font-size: 12px; flex-shrink: 0; }
.po-budget--green .po-budget__status { color: #059669; }
.po-budget--yellow .po-budget__status { color: #B45309; }
.po-budget--red .po-budget__status { color: #DC2626; }
.po-budget__bar { position: relative; height: 9px; border-radius: 5px; background: rgba(148,163,184,.25); margin: 10px 0 4px; overflow: hidden; }
.po-budget__fill { height: 100%; border-radius: 6px; background: #10B981; transition: width .4s; }
.po-budget--yellow .po-budget__fill { background: #F59E0B; }
.po-budget--red .po-budget__fill { background: #DC2626; }
.po-budget__mark { position: absolute; top: 0; bottom: 0; width: 2px; background: rgba(31,41,55,.45); }
.po-top-row { display: flex; align-items: stretch; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
.po-top-row__tabs { flex: 1 1 auto; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; align-content: center; }
.po-budget__line { display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 12px; color: var(--color-text-secondary); margin-top: 4px; }
.po-budget__line strong { font-size: 14px; color: var(--color-text-primary, inherit); }
.po-budget__line--sub { font-size: 11px; margin-top: 2px; opacity: .85; }
.po-budget__line strong.po-budget__avail { color: #059669; }
.po-budget__line strong.po-budget__over { color: #DC2626; }
.po-budget__range { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin: 8px 0 0; font-size: 12px; color: var(--color-text-secondary); }
.po-budget__range label { display: inline-flex; align-items: center; gap: 5px; margin: 0; font-weight: 500; }
.po-budget__range input[type="date"] { width: auto; min-width: 0; padding: 3px 6px; height: 28px; font-size: 12px; }
.po-budget__range .btn { padding: 3px 10px; font-size: 12px; }
.po-budget__reset { font-size: 12px; }
.po-budget__pending, .po-budget__pending a { color: #B45309; font-weight: 600; }
.po-line-total { height: 38px; display: flex; align-items: center; justify-content: flex-end; padding: 0 8px;
    border-radius: 8px; background: rgba(148,163,184,.12); font-weight: 600; font-size: 13px; white-space: nowrap; }
.po-totals { margin: 14px 0 0 auto; max-width: 320px; padding: 10px 14px; border-radius: 10px;
    background: rgba(148,163,184,.10); border: 1px solid rgba(148,163,184,.30); }
.po-totals__row { display: flex; justify-content: space-between; gap: 12px; font-size: 13px; padding: 3px 0; }
.po-totals__row small { color: var(--color-text-secondary); font-weight: normal; }
.po-totals__row--grand { border-top: 1px solid rgba(148,163,184,.35); margin-top: 4px; padding-top: 7px; font-size: 15px; }
.po-totals__row--grand strong { color: var(--color-accent-text, var(--color-primary)); }
.po-pct-wrap { position: relative; display: flex; align-items: center; width: 100%; max-width: 96px; }
.po-pct-wrap .form-control { padding-right: 26px; width: 100%; }
.po-pct-wrap .po-pct-affix { position: absolute; right: 8px; font-size: 13px; font-weight: 600; color: var(--color-text-secondary); pointer-events: none; }
.po-com-disc-fields { display: grid; grid-template-columns: 96px minmax(120px, 1fr); gap: 8px; align-items: center; }
.po-com-adj-row { display: grid; grid-template-columns: minmax(200px, 1fr) 110px 150px; gap: 10px 14px; align-items: end; max-width: 720px; }
.po-com-adj-row__adj .po-net-adj-input,
.po-com-adj-row__target .po-net-target-input { width: 100%; max-width: 150px; }
.po-com-adj-row label { display: block; margin-bottom: 4px; }
.po-com-adj-row__target label { font-size: 12.5px; line-height: 1.25; }
@media (max-width: 720px) {
    .po-com-adj-row { grid-template-columns: 1fr 1fr; max-width: 480px; }
    .po-com-adj-row__disc { grid-column: 1 / -1; }
}
@media (max-width: 480px) {
    .po-com-adj-row { grid-template-columns: 1fr; max-width: 420px; }
}
</style>

<?php if ($isFacturasTab): ?>
<div class="stats-grid">
    <div class="stat-card neumorphic stat-card--stack">
        <h4>Por pagar</h4>
        <div class="stat-value" style="color:<?php echo $payableTotal > 0 ? '#DC2626' : '#10B981'; ?>;"><?php echo fmtC((float)$payableTotal, $currency); ?></div>
        <small><a href="<?php echo $comprasBase; ?>?action=facturas&amp;payment=unpaid">Ver facturas por pagar →</a></small>
    </div>
    <div class="stat-card neumorphic"><h4>Recibido este mes</h4><div class="stat-value" style="color:#10B981;"><?php echo fmtC((float)$monthReceived, $currency); ?></div></div>
    <div class="stat-card neumorphic"><h4>Abonos del mes</h4><div class="stat-value"><?php echo fmtC((float)$paidMonth, $currency); ?></div></div>
    <div class="stat-card neumorphic"><h4>Facturas</h4><div class="stat-value"><?php echo (int)($pagination['total'] ?? count($orders)); ?></div></div>
</div>
<?php else: ?>
<div class="stats-grid compras-stats-grid">
    <div class="stat-card neumorphic stat-card--stack">
        <h4>OC abiertas</h4>
        <div class="stat-value"><?php echo (int)($openCount ?? 0); ?></div>
        <small><?php echo fmtC((float)$openTotal, $currency); ?> en pedidos</small>
    </div>
    <div class="stat-card neumorphic stat-card--stack">
        <h4>Recibido este mes</h4>
        <div class="stat-value" style="color:#10B981;"><?php echo fmtC((float)$monthReceived, $currency); ?></div>
    </div>
    <div class="stat-card neumorphic stat-card--stack">
        <h4>Por pagar</h4>
        <div class="stat-value" style="color:<?php echo $payableTotal > 0 ? '#DC2626' : '#10B981'; ?>;"><?php echo fmtC((float)$payableTotal, $currency); ?></div>
        <small><a href="<?php echo $comprasBase; ?>?action=facturas">Ver en Facturas →</a></small>
    </div>
    <div class="stat-card neumorphic stat-card--stack">
        <h4>Pedidos listados</h4>
        <div class="stat-value"><?php echo (int)($pagination['total'] ?? count($orders)); ?></div>
        <small>Según filtro activo</small>
    </div>
</div>
<?php endif; ?>

<div style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap;align-items:center;">
    <?php if (!$isFacturasTab && $canCreate): ?>
        <button type="button" class="btn btn-primary" onclick="openPurchaseModal()"
                title="Crear una OC solo de pedido (sin inventario ni CxP hasta recibir/cargar factura)">Nueva orden de compra</button>
    <?php endif; ?>
    <?php if ($canCreate): ?>
        <button type="button" class="btn btn-secondary" onclick="openInvoiceUpload()"
                title="Leer foto/PDF/Excel de factura: revise líneas, case con OC y confirme para inventario + CxP">Cargar factura de proveedor</button>
    <?php endif; ?>
    <?php
    $canExportCompras = \SoftNova\Core\TenantMiddleware::canDo('export', 'compras');
    $exportPanel = $isFacturasTab ? 'facturas' : 'ordenes';
    $exportQs = http_build_query(array_merge($listQuery, [
        'action' => 'export',
        'panel' => $exportPanel,
    ]));
    ?>
    <?php if ($canExportCompras): ?>
        <a href="<?php echo $comprasBase . '?' . $exportQs; ?>" class="btn btn-secondary"
           title="Exporta el listado actual. Si hay filtros aplicados, solo exporta lo filtrado; si no, exporta todo.">Exportar CSV</a>
    <?php endif; ?>
</div>

<form method="GET" action="<?php echo $comprasBase; ?>" class="inv-filters-form" style="margin-bottom:16px;">
    <?php if ($isFacturasTab): ?>
        <input type="hidden" name="action" value="facturas">
    <?php endif; ?>
    <?php if (!empty($sortFilters['sort'])): ?>
        <input type="hidden" name="sort" value="<?php echo htmlspecialchars((string)$sortFilters['sort']); ?>">
        <input type="hidden" name="dir" value="<?php echo htmlspecialchars((string)($sortFilters['dir'] ?? 'desc')); ?>">
    <?php endif; ?>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
        <div class="form-group" style="margin:0;flex:1;min-width:200px;">
            <label style="font-size:12px;">Buscar</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($qFilter); ?>" class="form-control"
                   placeholder="<?php echo $isFacturasTab ? 'Nº factura, OC, proveedor…' : 'Nº OC, proveedor…'; ?>">
        </div>
        <div class="form-group" style="margin:0;">
            <label style="font-size:12px;">Proveedor</label>
            <select name="supplier_id" class="form-control" style="width:auto;max-width:220px;">
                <option value="0">Todos</option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="<?php echo (int)$sup['id']; ?>" <?php echo $supplierFilter === (int)$sup['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string)$sup['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label style="font-size:12px;">Desde</label>
            <input type="date" name="from" value="<?php echo htmlspecialchars($fromFilter); ?>" class="form-control">
        </div>
        <div class="form-group" style="margin:0;">
            <label style="font-size:12px;">Hasta</label>
            <input type="date" name="to" value="<?php echo htmlspecialchars($toFilter); ?>" class="form-control">
        </div>
        <?php if ($isFacturasTab): ?>
            <div class="form-group" style="margin:0;">
                <label style="font-size:12px;">Pago</label>
                <select name="payment" class="form-control" style="width:auto;">
                    <option value="">Todas (activas + anuladas)</option>
                    <option value="unpaid" <?php echo $paymentFilter === 'unpaid' ? 'selected' : ''; ?>>Por pagar (con saldo)</option>
                    <option value="partial" <?php echo $paymentFilter === 'partial' ? 'selected' : ''; ?>>Con abono parcial</option>
                    <option value="paid" <?php echo $paymentFilter === 'paid' ? 'selected' : ''; ?>>Pagadas</option>
                    <option value="paid_only" <?php echo $paymentFilter === 'paid_only' ? 'selected' : ''; ?>>Saldadas (saldo en cero, incluye NC)</option>
                    <option value="active" <?php echo $paymentFilter === 'active' ? 'selected' : ''; ?>>Solo activas</option>
                    <option value="voided" <?php echo $paymentFilter === 'voided' ? 'selected' : ''; ?>>Solo anuladas</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-size:12px;">Vencimiento</label>
                <select name="due" class="form-control" style="width:auto;">
                    <option value="">Todos</option>
                    <option value="overdue" <?php echo $dueFilter === 'overdue' ? 'selected' : ''; ?>>Vencidas</option>
                    <option value="due_today" <?php echo $dueFilter === 'due_today' ? 'selected' : ''; ?>>Vencen hoy</option>
                    <option value="due_soon" <?php echo $dueFilter === 'due_soon' ? 'selected' : ''; ?>>Por vencer (7 días)</option>
                    <option value="no_due" <?php echo $dueFilter === 'no_due' ? 'selected' : ''; ?>>Sin fecha</option>
                </select>
            </div>
        <?php else: ?>
            <div class="form-group" style="margin:0;">
                <label style="font-size:12px;">Estado</label>
                <select name="status" class="form-control" style="width:auto;">
                    <option value="open" <?php echo $statusFilter === 'open' ? 'selected' : ''; ?>>Abiertas (borrador + ordenada)</option>
                    <option value="" <?php echo $statusFilter === '' ? 'selected' : ''; ?>>Todas</option>
                    <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>>Borrador</option>
                    <option value="ordered" <?php echo $statusFilter === 'ordered' ? 'selected' : ''; ?>>Ordenada</option>
                    <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelada</option>
                </select>
            </div>
        <?php endif; ?>
        <input type="hidden" name="per_page" value="<?php echo (int)($pagination['perPage'] ?? 20); ?>">
        <div style="display:flex;gap:6px;">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="<?php echo $isFacturasTab ? ($comprasBase . '?action=facturas') : $comprasBase; ?>" class="btn btn-secondary">Limpiar</a>
        </div>
    </div>
</form>

<p style="font-size:13px;color:var(--color-text-secondary);margin:0 0 14px;">
    <?php if ($isFacturasTab): ?>
        <strong>Momento 2–3:</strong> al llegar la mercancía cargue o confirme la factura (inventario + asiento).
        Aquí controla <strong>saldo</strong>, <strong>abonos</strong>, <strong>notas de crédito</strong> y facturas pagadas.
        Las facturas <strong>anuladas</strong> permanecen en la lista (badge rojo) y en el historial de movimientos para trazabilidad.
        Puede casar cada factura con una OC de pedido.
    <?php else: ?>
        <strong>Momento 1:</strong> las OC solo solicitan pedido al proveedor (sin saldo ni abonos).
        Cuando llega la factura y la mercancía, use <a href="<?php echo $comprasBase; ?>?action=facturas">Facturas</a>
        o el botón <strong>Recibir</strong>.
    <?php endif; ?>
</p>

<?php if ($isFacturasTab && !empty($pendingInvoices)): ?>
<div class="card neumorphic" id="pendingInvoicesCard" style="margin-bottom:18px;border-left:4px solid #F59E0B;">
    <div class="card-header"><h3>Facturas leídas pendientes de confirmar</h3></div>
    <div class="card-body">
        <p style="font-size:13px;color:var(--color-text-secondary);margin-top:0;">
            Ya interpretadas pero <strong>aún no afectan el inventario</strong>. Revise líneas (puede agregar productos a mano) y confirme.
        </p>
        <div class="table-container"><table>
            <thead><tr><th>Factura</th><th>Proveedor</th><th>Fecha</th><th>Origen</th><th>Líneas</th><th>Total</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($pendingInvoices as $inv): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string)($inv['invoice_number'] ?? '—')); ?></td>
                    <td><?php echo htmlspecialchars((string)($inv['supplier_name'] ?? 'Sin asignar')); ?></td>
                    <td><?php echo htmlspecialchars((string)($inv['invoice_date'] ?? '—')); ?></td>
                    <td><?php echo htmlspecialchars(strtoupper((string)$inv['source'])); ?></td>
                    <td><?php echo (int)$inv['items_count']; ?></td>
                    <td><?php echo fmtC((float)$inv['total'], $currency); ?></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-sm btn-primary" onclick="openInvoiceReview(<?php echo (int)$inv['id']; ?>, this)">Revisar</button>
                        <?php if ($canCreate): ?>
                            <form method="POST" action="<?php echo $comprasBase; ?>?action=invoice_discard" style="display:inline;">
                                <?php echo \SoftNova\Core\csrf_field(); ?>
                                <input type="hidden" name="import_id" value="<?php echo (int)$inv['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('¿Descartar esta factura leída?')">Descartar</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-secondary"
                           href="<?php echo $comprasBase; ?>?action=invoice_export_xlsx&amp;import_id=<?php echo (int)$inv['id']; ?>"
                           title="Descargar Excel con productos y totales (montos en formato moneda)">Excel</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
<?php elseif (!$isFacturasTab && !empty($pendingInvoices)): ?>
<div class="card neumorphic" style="margin-bottom:18px;border-left:4px solid #F59E0B;">
    <div class="card-body" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <p style="margin:0;flex:1;font-size:13px;">
            Hay <strong><?php echo count($pendingInvoices); ?></strong> factura(s) leída(s) pendientes de confirmar.
        </p>
        <a href="<?php echo $comprasBase; ?>?action=facturas" class="btn btn-primary">Ir a Facturas</a>
    </div>
</div>
<?php endif; ?>

<?php if ($isFacturasTab && !empty($invoiceQuick)): ?>
    <?php
    $quickBaseQs = array_filter([
        'action' => 'facturas',
        'q' => $qFilter !== '' ? $qFilter : null,
        'supplier_id' => $supplierFilter > 0 ? $supplierFilter : null,
        'from' => $fromFilter !== '' ? $fromFilter : null,
        'to' => $toFilter !== '' ? $toFilter : null,
        'per_page' => (int)($pagination['perPage'] ?? 20) !== 20 ? (int)$pagination['perPage'] : null,
    ]);
    $quickChips = [
        'all' => ['label' => 'Todas', 'payment' => '', 'due' => '', 'color' => ''],
        'unpaid' => ['label' => 'Por pagar', 'payment' => 'unpaid', 'due' => '', 'color' => '#DC2626'],
        'overdue' => ['label' => 'Vencidas', 'payment' => '', 'due' => 'overdue', 'color' => '#B91C1C'],
        'due_soon' => ['label' => 'Por vencer (7 días)', 'payment' => '', 'due' => 'due_soon', 'color' => '#B45309'],
        'paid_only' => ['label' => 'Saldadas', 'payment' => 'paid_only', 'due' => '', 'color' => '#059669'],
        'voided' => ['label' => 'Anuladas', 'payment' => 'voided', 'due' => '', 'color' => '#6B7280'],
    ];
    ?>
    <div class="po-quick-filters" style="display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px;">
        <?php foreach ($quickChips as $key => $chip): ?>
            <?php
            $info = $invoiceQuick[$key] ?? ['count' => 0, 'balance' => 0];
            $isActive = $paymentFilter === $chip['payment'] && $dueFilter === $chip['due'];
            $href = $comprasBase . '?' . http_build_query(array_merge($quickBaseQs, array_filter([
                'payment' => $chip['payment'] !== '' ? $chip['payment'] : null,
                'due' => $chip['due'] !== '' ? $chip['due'] : null,
            ])));
            $showBalance = in_array($key, ['unpaid', 'overdue', 'due_soon'], true) && $info['balance'] > 0.009;
            ?>
            <a href="<?php echo htmlspecialchars($href); ?>"
               class="btn btn-sm <?php echo $isActive ? 'btn-primary' : 'btn-secondary'; ?>"
               style="display:inline-flex;gap:6px;align-items:center;">
                <?php if ($chip['color'] !== ''): ?>
                    <span style="width:9px;height:9px;border-radius:50%;background:<?php echo $chip['color']; ?>;box-shadow:0 0 0 2px rgba(255,255,255,.85);"></span>
                <?php endif; ?>
                <span><?php echo htmlspecialchars($chip['label']); ?></span>
                <span style="font-weight:700;">(<?php echo (int)$info['count']; ?>)</span>
                <?php if ($showBalance): ?>
                    <span style="font-size:11px;opacity:.85;">· <?php echo fmtC((float)$info['balance'], $currency); ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card neumorphic" id="comprasList">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <h3><?php
            echo $isFacturasTab ? 'Facturas de proveedor' : 'Órdenes de compra';
            if ($isFacturasTab && $paymentFilter === 'unpaid') {
                echo ' — por pagar';
            }
        ?></h3>
        <?php if ($isFacturasTab && (float)($invoiceFiltered['balance'] ?? 0) > 0.009): ?>
            <span style="font-size:13px;">
                Saldo por pagar del listado:
                <strong style="color:var(--dmc-DC2626, #DC2626);"><?php echo fmtC((float)$invoiceFiltered['balance'], $currency); ?></strong>
            </span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($orders)): ?>
            <?php
            $hasCompraFilters = $qFilter !== '' || $fromFilter !== '' || $toFilter !== '' || $supplierFilter > 0
                || ($isFacturasTab && ($paymentFilter !== '' || $dueFilter !== ''))
                || (!$isFacturasTab && $statusFilter !== '' && $statusFilter !== 'open');
            ?>
            <p style="text-align:center;color:var(--color-text-secondary);padding:20px;">
                <?php
                if ($hasCompraFilters) {
                    echo $isFacturasTab ? 'No hay facturas con esos filtros' : 'No hay órdenes con esos filtros';
                } else {
                    echo $isFacturasTab ? 'Aún no hay facturas recibidas' : 'Aún no hay órdenes de compra';
                }
                ?>
            </p>
        <?php else: ?>
            <div class="table-container"><table>
                <thead>
                    <tr>
                        <?php
                        $sortTh = static function (string $label, string $column) use ($viewInstance, $sortFilters, $comprasBase): void {
                            $viewInstance->partial('sortable_th', [
                                'label' => $label,
                                'column' => $column,
                                'filters' => $sortFilters,
                                'baseUrl' => $comprasBase,
                                'anchor' => 'comprasList',
                            ]);
                        };
                        ?>
                        <?php if ($isFacturasTab): ?>
                            <th><?php $sortTh('Factura', 'invoice'); ?></th>
                            <th><?php $sortTh('OC', 'order'); ?></th>
                            <th><?php $sortTh('Fecha', 'date'); ?></th>
                            <th><?php $sortTh('Vence', 'due'); ?></th>
                            <th><?php $sortTh('Proveedor', 'supplier'); ?></th>
                            <th><?php $sortTh('Total', 'total'); ?></th>
                            <th><?php $sortTh('Dcto.', 'discount'); ?></th>
                            <th><?php $sortTh('NC', 'credit'); ?></th>
                            <th><?php $sortTh('Neto', 'net'); ?></th>
                            <th><?php $sortTh('Abonado', 'paid'); ?></th>
                            <th><?php $sortTh('Saldo', 'balance'); ?></th>
                            <th><?php $sortTh('Pago', 'payment'); ?></th>
                            <th><?php $sortTh('Asiento', 'entry'); ?></th>
                            <th>Acciones</th>
                        <?php else: ?>
                            <th><?php $sortTh('OC', 'order'); ?></th>
                            <th><?php $sortTh('Fecha', 'date'); ?></th>
                            <th><?php $sortTh('Entrega est.', 'expected'); ?></th>
                            <th><?php $sortTh('Proveedor', 'supplier'); ?></th>
                            <th><?php $sortTh('Total est.', 'total'); ?></th>
                            <th><?php $sortTh('Estado', 'status'); ?></th>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <?php
                    $st = $o['status'] ?? '';
                    $badge = match ($st) {
                        'received' => 'badge-success',
                        'cancelled' => 'badge-danger',
                        'ordered' => 'badge-warning',
                        default => 'badge-secondary',
                    };
                    $creditTot = round((float)($o['credit_total'] ?? 0), 2);
                    $orderNet = round((float)$o['total'] - $creditTot, 2);
                    $payDiscTot = round((float)($o['payment_discount_total'] ?? 0), 2);
                    $payBase = !empty($o['supplier_invoice_value'])
                        ? (float)$o['supplier_invoice_value']
                        : (float)$o['total'];
                    $orderBalance = round(
                        $payBase
                        - (float)($o['paid_total'] ?? 0)
                        - $creditTot
                        - $payDiscTot,
                        2
                    );
                    $isVoided = $st === 'cancelled' && (
                        !empty($o['voided_at'])
                        || str_contains((string)($o['notes'] ?? ''), 'ANULADA POST-RECEPCIÓN')
                        || str_contains((string)($o['notes'] ?? ''), '[[NC_FULL')
                        || $creditTot > 0.009
                    );
                    $isPayable = $st === 'received'
                        && ($o['payment_mode'] ?? 'payable') === 'payable'
                        && $orderBalance > 0.009;
                    $fullyCredited = $st === 'received' && $creditTot > 0.009 && $orderNet <= 0.009;
                    $dueDate = $o['due_date'] ?? null;
                    $daysOver = isset($o['days_overdue']) ? (int)$o['days_overdue'] : null;
                    $dueOverdue = $dueDate && $daysOver !== null && $daysOver > 0 && $isPayable;
                    $dueSoon = $dueDate && $daysOver !== null && $daysOver <= 0 && $daysOver >= -7 && $isPayable;
                    $payLabel = match ($o['payment_mode'] ?? 'payable') {
                        'cash' => 'Efectivo',
                        'transfer' => 'Transferencia',
                        'card' => 'Tarjeta',
                        default => 'Crédito',
                    };
                    $comDiscAmt = round((float)($o['commercial_discount_amount'] ?? 0), 2);
                    $comDiscPct = (float)($o['commercial_discount_pct'] ?? 0);
                    if ($comDiscAmt <= 0.009 && $comDiscPct > 0.009) {
                        $comDiscAmt = round((float)($o['subtotal'] ?? 0) * $comDiscPct / 100, 2);
                    }
                    $netAdjList = round((float)($o['net_adjustment'] ?? 0), 2);
                    ?>
                    <tr<?php echo ($fullyCredited || $isVoided) ? ' style="opacity:0.78;"' : ''; ?>>
                        <?php if ($isFacturasTab): ?>
                            <td>
                                <strong><?php echo htmlspecialchars((string)($o['invoice_number'] ?? '—')); ?></strong>
                                <?php if ($isVoided): ?>
                                    <div><span class="badge badge-danger" title="Anulada post-recepción · queda en historial">Anulada</span></div>
                                <?php elseif ($fullyCredited): ?>
                                    <div><span class="badge badge-warning" title="Totalmente acreditada / devolución">Devuelta</span></div>
                                <?php elseif ($creditTot > 0.009): ?>
                                    <div><span class="badge badge-info" title="Tiene nota(s) de crédito">Con NC</span></div>
                                <?php endif; ?>
                                <?php if (abs($netAdjList) > 0.009): ?>
                                    <div style="font-size:11px;color:var(--dmc-1D4ED8, #1D4ED8);font-weight:600;"
                                         title="Ajuste al valor neto vs factura impresa">
                                        Aj. <?php echo ($netAdjList < 0 ? '−' : '+') . fmtC(abs($netAdjList), $currency); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($o['order_number']); ?></td>
                            <td><?php echo !empty($o['invoice_date']) ? date('d/m/Y', strtotime((string)$o['invoice_date'])) : date('d/m/Y', strtotime($o['order_date'])); ?></td>
                            <td<?php
                                if ($dueOverdue) {
                                    echo ' style="color:var(--dmc-DC2626, #DC2626);font-weight:600;"';
                                } elseif ($dueSoon) {
                                    echo ' style="color:var(--dmc-B45309, #B45309);font-weight:600;"';
                                }
                            ?>>
                                <?php if ($dueDate): ?>
                                    <div><?php echo date('d/m/Y', strtotime((string)$dueDate)); ?>
                                    <?php if ($dueOverdue): ?>
                                        <small>(<?php echo $daysOver; ?> d)</small>
                                    <?php elseif ($dueSoon && $daysOver === 0): ?>
                                        <small>(hoy)</small>
                                    <?php elseif ($dueSoon): ?>
                                        <small>(<?php echo abs($daysOver); ?> d)</small>
                                    <?php endif; ?></div>
                                <?php else: ?>
                                    <div>—</div>
                                <?php endif; ?>
                                <?php if (!empty($o['invoice_due_date'])): ?>
                                    <div style="font-size:11px;color:var(--color-text-secondary);font-weight:400;">Fact: <?php echo date('d/m/Y', strtotime((string)$o['invoice_due_date'])); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($o['supplier_name'] ?? '—'); ?></td>
                            <td style="font-weight:600;"><?php echo fmtC((float)$o['total'], $currency); ?></td>
                            <td style="color:<?php echo $comDiscAmt > 0.009 ? 'var(--dmc-B45309, #B45309)' : 'inherit'; ?>;"
                                title="<?php echo $comDiscPct > 0.009 ? htmlspecialchars(rtrim(rtrim(number_format($comDiscPct, 2, '.', ''), '0'), '.') . '% comercial') : 'Descuento comercial'; ?>">
                                <?php
                                if ($comDiscAmt > 0.009) {
                                    echo '−' . fmtC($comDiscAmt, $currency);
                                    if ($comDiscPct > 0.009) {
                                        echo '<div style="font-size:11px;opacity:.8;">' . htmlspecialchars(rtrim(rtrim(number_format($comDiscPct, 2, ',', ''), '0'), ',')) . '%</div>';
                                    }
                                } else {
                                    echo '—';
                                }
                                ?>
                            </td>
                            <td style="color:<?php echo $creditTot > 0.009 ? '#B45309' : 'inherit'; ?>;">
                                <?php echo $creditTot > 0.009 ? ('−' . fmtC($creditTot, $currency)) : '—'; ?>
                            </td>
                            <td style="font-weight:600;"><?php echo fmtC($isVoided ? 0 : max(0, $orderNet), $currency); ?></td>
                            <td style="color:#10B981;"><?php echo fmtC($isVoided ? 0 : (float)($o['paid_total'] ?? 0), $currency); ?></td>
                            <td style="font-weight:600;color:<?php echo $isPayable ? '#DC2626' : '#10B981'; ?>;">
                                <?php echo fmtC($isVoided ? 0 : max(0, $orderBalance), $currency); ?>
                            </td>
                            <td style="font-size:12px;"><?php echo htmlspecialchars($payLabel); ?></td>
                            <td style="font-size:12px;"><?php echo htmlspecialchars($o['accounting_entry_id'] ? ('#' . $o['accounting_entry_id']) : '—'); ?></td>
                            <td class="table-actions" style="white-space:nowrap;">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="viewPurchase(<?php echo (int)$o['id']; ?>)" title="Ver detalle, historial y trazabilidad">Ver</button>
                                <?php if (!$isVoided && $canManageInvoices && $canEdit): ?>
                                    <?php
                                    $editPayload = htmlspecialchars(json_encode([
                                        'id' => (int)$o['id'],
                                        'order' => (string)$o['order_number'],
                                        'invoice' => (string)($o['invoice_number'] ?? ''),
                                        'invoice_date' => !empty($o['invoice_date']) ? substr((string)$o['invoice_date'], 0, 10) : '',
                                        'invoice_due_date' => !empty($o['invoice_due_date']) ? substr((string)$o['invoice_due_date'], 0, 10) : '',
                                        'due_date' => !empty($o['due_date']) ? substr((string)$o['due_date'], 0, 10) : '',
                                        'warehouse_date' => !empty($o['warehouse_date']) ? substr((string)$o['warehouse_date'], 0, 10) : '',
                                        'payment_mode' => (string)($o['payment_mode'] ?? 'payable'),
                                        'cash_from_drawer' => array_key_exists('cash_from_drawer', $o) && $o['cash_from_drawer'] !== null && $o['cash_from_drawer'] !== ''
                                            ? (int)$o['cash_from_drawer']
                                            : null,
                                        'cash_source_note' => (string)($o['cash_source_note'] ?? ''),
                                        'paid_total' => (float)($o['paid_total'] ?? 0),
                                        'credit_total' => (float)($o['credit_total'] ?? 0),
                                        'lock_payment' => (
                                            ((string)($o['payment_mode'] ?? '') === 'payable' && (float)($o['paid_total'] ?? 0) > 0.009)
                                            || (float)($o['credit_total'] ?? 0) > 0.009
                                        ),
                                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP), ENT_QUOTES);
                                    ?>
                                    <button type="button" class="btn btn-sm btn-secondary"
                                            onclick="openEditInvoiceModal(<?php echo $editPayload; ?>)"
                                            title="Editar fechas y forma de pago (solo admin/gerencia)">Editar</button>
                                <?php endif; ?>
                                <?php
                                $hasObs = trim((string)($o['review_notes'] ?? '')) !== '';
                                $obsPayload = htmlspecialchars(json_encode([
                                    'id' => (int)$o['id'],
                                    'order' => (string)$o['order_number'],
                                    'invoice' => (string)($o['invoice_number'] ?? ''),
                                    'notes' => (string)($o['review_notes'] ?? ''),
                                    'canEdit' => (bool)$canEdit,
                                ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP), ENT_QUOTES);
                                ?>
                                <button type="button" class="btn btn-sm <?php echo $hasObs ? 'btn-primary' : 'btn-secondary'; ?>"
                                        onclick="openObservationsModal(<?php echo $obsPayload; ?>)"
                                        title="<?php echo $hasObs ? 'Ver / editar observaciones' : 'Agregar observaciones'; ?>">
                                    Observaciones<?php echo $hasObs ? ' ·' : ''; ?>
                                </button>
                                <?php if (!$isVoided && $canEdit && !$fullyCredited): ?>
                                    <button type="button" class="btn btn-sm btn-secondary"
                                            onclick="openCreditNoteModal(<?php echo (int)$o['id']; ?>)"
                                            title="Nota de crédito / devolución">NC</button>
                                <?php endif; ?>
                                <?php if (!$isVoided && $canEdit && $isPayable): ?>
                                    <?php
                                    $payPayload = htmlspecialchars(json_encode([
                                        'id' => (int)$o['id'],
                                        'number' => (string)$o['order_number'],
                                        'supplier' => (string)($o['supplier_name'] ?? ''),
                                        'total' => (float)$o['total'],
                                        'invoiceValue' => $payBase,
                                        'paid' => (float)($o['paid_total'] ?? 0),
                                        'credited' => $creditTot,
                                        'discounts' => $payDiscTot,
                                        'balance' => max(0, $orderBalance),
                                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP), ENT_QUOTES);
                                    ?>
                                    <button type="button" class="btn btn-sm btn-primary"
                                            onclick="openPayModal(<?php echo $payPayload; ?>)"
                                            title="Registrar abono al proveedor">Abonar</button>
                                <?php endif; ?>
                                <?php if (!$isVoided && ($canEdit || !empty($canDelete)) && !$fullyCredited): ?>
                                    <button type="button" class="btn btn-sm btn-danger"
                                            onclick="voidReceivedOrder(<?php echo (int)$o['id']; ?>, '<?php echo htmlspecialchars($o['order_number'], ENT_QUOTES); ?>')"
                                            title="Anular factura recibida por error (revierte stock, asiento y caja; sin NC)">Anular</button>
                                <?php elseif (!$isVoided && ($canEdit || !empty($canDelete)) && $fullyCredited): ?>
                                    <button type="button" class="btn btn-sm btn-danger"
                                            onclick="voidReceivedOrder(<?php echo (int)$o['id']; ?>, '<?php echo htmlspecialchars($o['order_number'], ENT_QUOTES); ?>')"
                                            title="Marcar como anulada (ya tiene NC total)">Cerrar anulación</button>
                                <?php endif; ?>
                            </td>
                        <?php else: ?>
                            <td><strong><?php echo htmlspecialchars($o['order_number']); ?></strong></td>
                            <td><?php echo date('d/m/Y', strtotime($o['order_date'])); ?></td>
                            <td><?php echo !empty($o['expected_date']) ? date('d/m/Y', strtotime((string)$o['expected_date'])) : '—'; ?></td>
                            <td><?php echo htmlspecialchars($o['supplier_name'] ?? 'Sin proveedor'); ?></td>
                            <td style="font-weight:600;"><?php echo fmtC((float)$o['total'], $currency); ?></td>
                            <td><span class="badge <?php echo $badge; ?>"><?php echo $statusLabels[$st] ?? $st; ?></span></td>
                            <td class="table-actions" style="white-space:nowrap;">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="viewPurchase(<?php echo (int)$o['id']; ?>)" title="Ver detalle de la orden, ítems y EAN">Ver</button>
                                <?php if ($canEdit && in_array($st, ['draft', 'ordered'], true)): ?>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="editPurchase(<?php echo (int)$o['id']; ?>)" title="Editar pedido">Editar</button>
                                <?php endif; ?>
                                <?php if ($canCreate): ?>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="duplicatePurchase(<?php echo (int)$o['id']; ?>)" title="Crear una OC nueva copiando productos y cantidades">Duplicar</button>
                                <?php endif; ?>
                                <?php if (in_array($st, ['draft', 'ordered'], true)): ?>
                                    <a href="<?php echo $comprasBase; ?>?action=order_pdf&id=<?php echo (int)$o['id']; ?>"
                                       class="btn btn-sm btn-secondary" target="_blank" rel="noopener"
                                       title="Descargar PDF de la orden para el proveedor (incluye EAN)">PDF</a>
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-sm btn-success"
                                                onclick="poWhatsapp(<?php echo (int)$o['id']; ?>)"
                                                title="Abrir WhatsApp con el detalle de la OC (productos y EAN)">WhatsApp</button>
                                        <button type="button" class="btn btn-sm btn-info"
                                                onclick="poEmail(<?php echo (int)$o['id']; ?>, '<?php echo htmlspecialchars($o['supplier_name'] ?? '', ENT_QUOTES); ?>')"
                                                title="Enviar la OC por correo con PDF adjunto">Correo</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($canEdit && in_array($st, ['draft', 'ordered'], true)): ?>
                                    <button type="button" class="btn btn-sm btn-success" onclick="openReceiveModal(<?php echo (int)$o['id']; ?>, '<?php echo htmlspecialchars($o['order_number'], ENT_QUOTES); ?>')" title="Registrar llegada a bodega: factura, vencimiento, pago e inventario">Recibir</button>
                                <?php endif; ?>
                                <?php if ($canDelete && in_array($st, ['draft', 'ordered'], true)): ?>
                                    <form method="POST" action="<?php echo $comprasBase; ?>?action=cancel" style="display:inline;" data-ajax="true">
                                        <?php echo \SoftNova\Core\csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int)$o['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('¿Cancelar esta OC?')" title="Cancelar la orden (no se puede si ya fue recibida)">✕</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
            <?php
            $paginationBaseUrl = $comprasBase;
            $paginationQuery = $listQuery ?: ($isFacturasTab
                ? array_filter([
                    'action' => 'facturas',
                    'payment' => $paymentFilter !== '' ? $paymentFilter : null,
                    'due' => $dueFilter !== '' ? $dueFilter : null,
                ])
                : array_filter([
                    'status' => $statusFilter !== '' && $statusFilter !== 'open' ? $statusFilter : null,
                ]));
            $paginationPerPageOptions = $perPageOptions;
            $viewInstance->partial('pagination', compact('pagination', 'paginationBaseUrl', 'paginationQuery', 'paginationPerPageOptions'));
            ?>
    </div>
</div>

<!-- Modal Nueva OC (solo documento de pedido) -->
<div id="purchaseModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:820px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3 id="purchaseModalTitle">Nueva orden de compra</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('purchaseModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=create" data-ajax="true" data-prepare="purchaseItems" id="purchaseForm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="duplicated_from_id" id="poDuplicatedFromId" value="">
            <input type="hidden" name="order_id" id="poEditId" value="">
            <input type="hidden" name="save_as_draft" id="poSaveAsDraft" value="0">
            <div class="modal-body">
                <p id="purchaseModalHint" style="display:none;font-size:13px;color:var(--color-text-secondary);margin:0 0 12px;">
                    Copia editable: ajuste proveedor, fechas e ítems. La factura y recepción se hacen aparte.
                </p>
                <p style="font-size:13px;color:var(--color-text-secondary);margin:0 0 12px;">
                    La OC es solo el pedido para enviar al proveedor.
                    Foto, vencimiento, descuento comercial y recepción van en <strong>Cargar factura</strong> o al <strong>Recibir</strong>.
                </p>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                    <div class="form-group" style="margin:0;">
                        <label>Proveedor <span class="field-tip" data-tip="A quién se solicita el pedido. Puede dejarse vacío y asignarlo después al recibir o cargar la factura." tabindex="0">?</span></label>
                        <select name="supplier_id" id="poSupplierId" class="form-control">
                            <option value="">Sin proveedor</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Fecha OC * <span class="field-tip" data-tip="Fecha del documento de pedido (solicitud al proveedor). No es la fecha de ingreso a bodega." tabindex="0">?</span></label>
                        <input type="date" name="order_date" id="poOrderDate" class="form-control" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Entrega estimada <span class="field-tip" data-tip="Fecha aproximada en que espera que llegue la mercancía. Sirve para seguimiento, no afecta inventario." tabindex="0">?</span></label>
                        <input type="date" name="expected_date" id="poExpectedDate" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Notas <span class="field-tip" data-tip="Observaciones internas o para el proveedor (condiciones, contacto, referencia del pedido)." tabindex="0">?</span></label>
                    <input type="text" name="notes" id="poNotes" class="form-control" placeholder="Observaciones del pedido">
                </div>

                <h4 style="margin:12px 0 8px;">Ítems</h4>
                <div class="form-group" style="margin-bottom:8px;position:relative;">
                    <label>Buscar / escanear producto <span class="field-tip" data-tip="Busque por nombre, SKU o EAN. Con pistola: escanee y pulse Enter para agregar. Solo productos existentes del catálogo." tabindex="0">?</span></label>
                    <input type="search" id="poProductSearch" class="form-control" placeholder="Nombre, SKU o EAN… Enter para agregar"
                           autocomplete="off" data-barcode-input="true" title="Escriba para buscar o use la pistola de códigos">
                    <ul class="combobox-list" id="poProductSuggest" hidden style="z-index:30;"></ul>
                    <small style="color:var(--color-text-secondary);">Escriba el nombre o escanee el código. Enter agrega el producto a la orden.</small>
                </div>
                <div id="poItems"></div>
                <button type="button" class="btn btn-secondary" onclick="addPoItem()" style="margin-top:8px;">+ Agregar línea vacía</button>
                <div class="po-totals" id="poTotals">
                    <div class="po-totals__row"><span>Subtotal <small id="poTotalsCount"></small></span><strong id="poTotalSubtotal">$ 0</strong></div>
                    <div class="po-totals__row"><span>IVA</span><strong id="poTotalTax">$ 0</strong></div>
                    <div class="po-totals__row po-totals__row--grand"><span>Total OC</span><strong id="poTotalGrand">$ 0</strong></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('purchaseModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-secondary" id="poSaveDraftBtn" onclick="document.getElementById('poSaveAsDraft').value='1'">Guardar borrador</button>
                <button type="submit" class="btn btn-primary" id="poSaveOrderBtn" onclick="document.getElementById('poSaveAsDraft').value='0'">Guardar y generar OC</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Recibir -->
<div id="receiveModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:520px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3>Recibir mercancía / factura</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('receiveModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=receive" data-ajax="true" enctype="multipart/form-data">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="id" id="receiveOrderId">
            <p id="receiveOrderLabel" style="font-weight:600;margin-bottom:10px;"></p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;">
                    <label>Fecha ingreso a bodega * <span class="field-tip" data-tip="Fecha real en que la mercancía entra al inventario. Define el movimiento de stock y el asiento contable." tabindex="0">?</span></label>
                    <input type="date" name="warehouse_date" id="receiveWarehouseDate" class="form-control" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Fecha factura <span class="field-tip" data-tip="Fecha impresa en la factura del proveedor. Puede diferir de la fecha de bodega." tabindex="0">?</span></label>
                    <input type="date" name="invoice_date" id="receiveInvoiceDate" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>N° factura proveedor <span class="field-tip" data-tip="Número o consecutivo de la factura del proveedor. Queda en la trazabilidad y en Facturas." tabindex="0">?</span></label>
                    <input type="text" name="invoice_number" class="form-control" placeholder="FV-001">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Vence en factura <span class="field-tip" data-tip="Fecha de vencimiento impresa en la factura del proveedor (referencia). No mueve el semáforo CxP." tabindex="0">?</span></label>
                    <input type="date" name="invoice_due_date" id="receiveInvoiceDueDate" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Días de plazo <span class="field-tip" data-tip="Días desde la recepción en bodega para calcular Vence pago (CxP). Ej: bodega 10/10 + 30 → 09/11. Si está vacío, CxP = Vence en factura." tabindex="0">?</span></label>
                    <input type="number" name="payment_term_days" id="receivePaymentTermDays" class="form-control" min="0" max="3650" step="1" placeholder="Ej: 30" title="Calcula Vence pago = bodega + días">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Vence pago (CxP) <span class="field-tip" data-tip="Fecha operativa: bodega + días de plazo. Sin plazo = igual a Vence en factura. Es la que usan filtros vencidas / por vencer." tabindex="0">?</span></label>
                    <input type="date" name="due_date" id="receiveDueDate" class="form-control">
                </div>
                <input type="hidden" name="early_payment_discount_pct" id="receiveEarlyDiscount" value="0">
                <div class="form-group" style="margin:0;grid-column:1/-1;">
                    <div class="po-com-adj-row">
                        <div class="po-com-adj-row__disc">
                            <label>Desc. comercial <span class="field-tip" data-tip="Descuento general sobre el subtotal (antes de IVA). Indique % con hasta 2 decimales (0–100) o monto $; si hay monto, manda el $." tabindex="0">?</span></label>
                            <div class="po-com-disc-fields">
                                <div class="po-pct-wrap">
                                    <input type="number" step="0.01" min="0" max="100" inputmode="decimal" name="commercial_discount_pct" id="receiveCommercialPct" class="form-control" value="" placeholder="0" title="Porcentaje con hasta 2 decimales" oninput="poClampCommercialPct(this)">
                                    <span class="po-pct-affix">%</span>
                                </div>
                                <input type="text" inputmode="decimal" name="commercial_discount_amount" id="receiveCommercialAmt" class="form-control money-input" data-money="1" value="" placeholder="$ monto" autocomplete="off">
                            </div>
                        </div>
                        <div class="po-com-adj-row__adj">
                            <label>Ajuste neto (±) <span class="field-tip" data-tip="Sume o reste centavos para igualar el valor impreso del proveedor (ej. -2,44). Digite la coma libremente. Afecta CxP y el asiento." tabindex="0">?</span></label>
                            <input type="text" inputmode="decimal" name="net_adjustment" id="receiveNetAdjustment" class="form-control po-net-adj-input" data-money="0" value="" placeholder="-2,44" autocomplete="off" title="Positivo suma; negativo resta. Ejemplo: -2,44" oninput="onReceiveNetAdjInput()">
                        </div>
                        <div class="po-com-adj-row__target">
                            <label>O coloca el neto final <span class="field-tip" data-tip="Escriba el valor neto impreso de la factura. El sistema calcula solo el ajuste (±) necesario." tabindex="0">?</span></label>
                            <input type="text" inputmode="decimal" id="receiveTargetNet" class="form-control po-net-target-input" data-money="0" value="" placeholder="1.400.308" autocomplete="off" title="Valor neto esperado de la factura" oninput="onReceiveTargetNetInput()">
                        </div>
                    </div>
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Pago / contrapartida * <span class="field-tip" data-tip="Crédito = queda por pagar (220505). Efectivo: indique cajón u otro origen. Transferencia/tarjeta = bancos." tabindex="0">?</span></label>
                    <select name="payment_mode" id="receivePaymentMode" class="form-control" required onchange="syncInvoiceCashSourceUi('receive')">
                        <option value="payable">Por pagar (220505) + IVA descontable</option>
                        <option value="cash">Efectivo</option>
                        <option value="transfer">Transferencia</option>
                        <option value="card">Tarjeta</option>
                    </select>
                </div>
            </div>
            <div id="receiveCashSourceWrap" class="form-group" style="display:none;border-radius:10px;">
                <label>Origen del efectivo * <span class="field-tip" data-tip="Caja: descuenta el cajón abierto. Otro: no toca la caja; asiento a bancos." tabindex="0">?</span></label>
                <div style="display:flex;flex-wrap:wrap;gap:14px;margin:6px 0 8px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                        <input type="radio" name="cash_source" id="receiveCashDrawer" value="drawer" onchange="syncInvoiceCashSourceUi('receive')">
                        Caja (descuenta del cajón)
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                        <input type="radio" name="cash_source" id="receiveCashOther" value="other" onchange="syncInvoiceCashSourceUi('receive')">
                        Otro (no descuenta de caja)
                    </label>
                </div>
                <p id="receiveCashOriginWarn" style="display:none;font-size:12.5px;font-weight:600;color:var(--dmc-B45309, #B45309);margin:0 0 8px;">
                    Elija el origen del efectivo: de este dato depende el saldo del cajón.
                </p>
                <div id="receiveCashOtherWrap" style="display:none;">
                    <label for="receiveCashSourceNote">¿De dónde salió el efectivo? *</label>
                    <textarea name="cash_source_note" id="receiveCashSourceNote" class="form-control" rows="2"
                              placeholder="Ej: caja fuerte, retiro bancario, fondos del dueño…" maxlength="255"></textarea>
                </div>
            </div>
            <div class="form-group">
                <label>Foto / PDF factura <span class="field-tip" data-tip="Adjunto de evidencia (foto o PDF). Se consulta después al abrir Facturas → Ver (detalle)." tabindex="0">?</span></label>
                <input type="file" name="invoice_file" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf">
            </div>
            <div class="form-group">
                <label>Notas <span class="field-tip" data-tip="Comentarios de la recepción (faltantes, novedades, calidad)." tabindex="0">?</span></label>
                <input type="text" name="notes" class="form-control">
            </div>
            <p style="font-size:12px;color:var(--color-text-secondary);margin:0 0 8px;">Si elige <strong>Efectivo → Caja</strong>, debe haber una caja abierta: el total se registra como egreso en Caja.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('receiveModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-success">Recibir y contabilizar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Observaciones de factura -->
<div id="observationsModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:520px;">
        <div class="modal-header">
            <h3>Observaciones de factura</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('observationsModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $comprasBase; ?>?action=review_notes" data-ajax="true" id="observationsForm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="id" id="obsOrderId" value="">
            <p id="obsOrderLabel" style="font-weight:600;margin-bottom:12px;"></p>
            <div class="form-group">
                <label for="obsNotes">Observaciones <span class="field-tip" data-tip="Notas internas sobre esta factura (diferencias, acuerdos con el proveedor, pendientes de revisión, etc.). Quedan en la trazabilidad." tabindex="0">?</span></label>
                <textarea name="review_notes" id="obsNotes" class="form-control" rows="5" maxlength="2000"
                          placeholder="Escriba aquí las observaciones de esta factura…"
                          <?php echo $canEdit ? '' : 'readonly'; ?>></textarea>
                <small style="color:var(--color-text-secondary);display:block;margin-top:4px;">Máximo 2000 caracteres. Vaciar el texto y guardar elimina la observación.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('observationsModal').style.display='none'">Cerrar</button>
                <?php if ($canEdit): ?>
                    <button type="submit" class="btn btn-primary" id="obsSaveBtn">Guardar</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($canManageInvoices && $canEdit): ?>
<!-- Modal editar factura recibida (admin / gerencia) -->
<div id="editInvoiceModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:560px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3>Editar factura</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('editInvoiceModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=update_received_invoice" data-ajax="true" id="editInvoiceForm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="id" id="editInvId" value="">
            <p id="editInvLabel" style="font-weight:600;margin-bottom:12px;"></p>
            <p style="font-size:12px;color:var(--color-text-secondary);margin:0 0 12px;">
                Corrige fechas y forma de pago. No modifica productos, costos ni inventario.
                La recepción de bodega no se cambia aquí (define el asiento e inventario).
            </p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="margin:0;grid-column:1/-1;">
                    <label>N° factura proveedor</label>
                    <input type="text" name="invoice_number" id="editInvNumber" class="form-control" maxlength="80">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Fecha de factura</label>
                    <input type="date" name="invoice_date" id="editInvDate" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Vence en factura</label>
                    <input type="date" name="invoice_due_date" id="editInvDuePrinted" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Vence pago (CxP)</label>
                    <input type="date" name="due_date" id="editInvDueCxp" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Forma de pago</label>
                    <select name="payment_mode" id="editInvPaymentMode" class="form-control" onchange="syncInvoiceCashSourceUi('edit')">
                        <option value="payable">Crédito (CxP)</option>
                        <option value="cash">Efectivo</option>
                        <option value="transfer">Transferencia</option>
                        <option value="card">Tarjeta</option>
                    </select>
                    <small id="editInvPaymentLock" style="display:none;color:var(--dmc-B45309, #B45309);">
                        Forma de pago bloqueada: hay abonos o notas de crédito.
                    </small>
                </div>
            </div>
            <div id="editCashSourceWrap" class="form-group" style="display:none;border-radius:10px;margin-top:12px;">
                <label>Origen del efectivo *</label>
                <div style="display:flex;flex-wrap:wrap;gap:14px;margin:6px 0 8px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                        <input type="radio" name="cash_source" id="editCashDrawer" value="drawer" onchange="syncInvoiceCashSourceUi('edit')">
                        Caja (descuenta del cajón)
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                        <input type="radio" name="cash_source" id="editCashOther" value="other" onchange="syncInvoiceCashSourceUi('edit')">
                        Otro (no descuenta de caja)
                    </label>
                </div>
                <p id="editCashOriginWarn" style="display:none;font-size:12.5px;font-weight:600;color:var(--dmc-B45309, #B45309);margin:0 0 8px;">
                    Elija el origen del efectivo.
                </p>
                <div id="editCashOtherWrap" style="display:none;">
                    <label for="editCashSourceNote">¿De dónde salió el efectivo? *</label>
                    <textarea name="cash_source_note" id="editCashSourceNote" class="form-control" rows="2" maxlength="255"
                              placeholder="Ej: caja fuerte, retiro bancario…"></textarea>
                </div>
            </div>
            <p id="editInvWhHint" style="font-size:12px;color:var(--color-text-secondary);margin:10px 0 0;"></p>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('editInvoiceModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="editInvSubmitBtn">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Abono a proveedor -->
<div id="payModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:480px;">
        <div class="modal-header">
            <h3>Registrar abono al proveedor</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('payModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=pay"
              data-ajax="true" enctype="multipart/form-data" id="payForm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="id" id="payOrderId">
            <p id="payOrderLabel" style="font-weight:600;margin-bottom:4px;"></p>
            <p id="payBalanceLabel" style="font-size:13px;color:var(--color-text-secondary);margin-bottom:12px;"></p>
            <div class="form-group">
                <label>Valor de Factura * <span class="field-tip" data-tip="Valor neto que indica la factura entregada por el proveedor. El saldo pendiente se recalcula sobre este valor; si difiere del total del sistema, queda guardado como base de la cuenta por pagar." tabindex="0">?</span></label>
                <input type="text" inputmode="decimal" name="invoice_value" id="payInvoiceValue" class="form-control money-input" data-money="1" required placeholder="0">
                <small id="payInvoiceHint" style="color:var(--color-text-secondary);display:block;margin-top:4px;"></small>
            </div>
            <div class="form-group">
                <label>Dcto. Pronto Pago <span class="field-tip" data-tip="Descuento por pagar antes del vencimiento (ingreso 421040). Puede escribir % o monto: el abono se ajusta solo. Si en cambio escribe el valor del abono (lo transferido), el dcto. se ajusta solo para liquidar la diferencia y dejar restante en $0." tabindex="0">?</span></label>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <div class="po-pct-wrap">
                        <input type="number" step="0.01" min="0" max="100" inputmode="decimal" name="discount_pct" id="payDiscountPct" class="form-control" placeholder="0">
                        <span class="po-pct-affix">%</span>
                    </div>
                    <span style="color:var(--color-text-secondary);font-weight:600;">=</span>
                    <div style="flex:1;min-width:150px;">
                        <input type="text" inputmode="decimal" name="discount_amount" id="payDiscountAmount" class="form-control money-input" data-money="1" placeholder="$ 0">
                    </div>
                </div>
                <small style="color:var(--color-text-secondary);display:block;margin-top:4px;">Escriba el % o el monto del dcto. (ajusta el abono), o el abono (ajusta el dcto. para cerrar en $0).</small>
            </div>
            <div class="form-group">
                <label>Valor del abono * <span class="field-tip" data-tip="Monto real pagado al proveedor (transferencia, efectivo, etc.). Si es menor al saldo, el dcto. pronto pago se completa solo con la diferencia para liquidar la factura. No puede superar Valor de Factura − abonos/NC anteriores." tabindex="0">?</span></label>
                <input type="text" inputmode="decimal" name="amount" id="payAmount" class="form-control money-input" data-money="1" required placeholder="0">
                <small style="color:var(--color-text-secondary);display:block;margin-top:4px;">Si digita lo transferido y es menor al saldo, el dcto. absorbe la diferencia y el restante queda en $0.</small>
            </div>
            <div class="form-group">
                <label>Fecha del pago * <span class="field-tip" data-tip="Fecha real del desembolso. Define la fecha del asiento contable del abono." tabindex="0">?</span></label>
                <input type="date" name="payment_date" id="payDate" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Medio de pago * <span class="field-tip" data-tip="Efectivo: elija si sale del cajón o de otro origen. Transferencia/tarjeta afectan bancos (111005)." tabindex="0">?</span></label>
                <select name="payment_method" id="payMethod" class="form-control" required>
                    <option value="cash">Efectivo</option>
                    <option value="transfer">Transferencia (111005)</option>
                    <option value="card">Tarjeta (111005)</option>
                </select>
            </div>
            <div id="payCashSourceWrap" class="form-group" style="display:none;border-radius:10px;transition:background .2s,border-color .2s;">
                <label>Origen del efectivo * <span class="field-tip" data-tip="Caja: descuenta el cajón de la sesión abierta (110505). Otro: no toca la caja; indique de dónde salió el dinero." tabindex="0">?</span></label>
                <div style="display:flex;flex-wrap:wrap;gap:14px;margin:6px 0 8px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                        <input type="radio" name="cash_source" id="payCashDrawer" value="drawer">
                        Caja (descuenta del cajón)
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                        <input type="radio" name="cash_source" id="payCashOther" value="other">
                        Otro (no descuenta de caja)
                    </label>
                </div>
                <p id="payCashOriginWarn" style="display:none;font-size:12.5px;font-weight:600;color:var(--dmc-B45309, #B45309);margin:0 0 8px;">
                    ⚠ Elija el origen del efectivo para poder guardar: si fue de caja elija «Caja»; si salió de otro fondo elija «Otro». No viene marcado a propósito, porque de este dato depende el saldo del cajón.
                </p>
                <p id="payCashDrawerHint" style="font-size:12px;color:var(--color-text-secondary);margin:0 0 8px;">
                    El abono en efectivo se registra como egreso en la caja abierta.
                </p>
                <div id="payCashOtherWrap" style="display:none;">
                    <label for="payCashSourceNote">¿De dónde salió el efectivo? *</label>
                    <textarea name="cash_source_note" id="payCashSourceNote" class="form-control" rows="2"
                              placeholder="Ej: caja fuerte, retiro bancario, fondos del dueño…" maxlength="255"></textarea>
                    <small style="color:var(--color-text-secondary);display:block;margin-top:4px;">
                        Obligatorio si elige Otro. No se descontará de la caja abierta; el asiento usa bancos (111005).
                    </small>
                </div>
            </div>
            <div class="form-group">
                <label>Referencia / comprobante <span class="field-tip" data-tip="Número de transferencia, voucher o recibo. Útil para conciliar con el extracto bancario." tabindex="0">?</span></label>
                <input type="text" name="reference" class="form-control" placeholder="N° transacción o recibo">
            </div>
            <div class="form-group">
                <label>Foto del comprobante <span class="field-tip" data-tip="Adjunte la foto o PDF del comprobante de consignación, transferencia o pago. Queda guardado con el abono para consulta posterior." tabindex="0">?</span></label>
                <input type="file" name="payment_receipt" id="payReceiptFile" class="form-control"
                       accept="image/jpeg,image/png,image/webp,application/pdf">
                <small style="color:var(--color-text-secondary);display:block;margin-top:4px;">
                    Opcional. JPG, PNG, WEBP o PDF · máx. 5 MB.
                </small>
            </div>
            <div class="form-group">
                <label>Notas <span class="field-tip" data-tip="Observación interna del abono (quién pagó, acuerdo, etc.)." tabindex="0">?</span></label>
                <input type="text" name="notes" class="form-control">
            </div>
            <div class="po-totals" id="payTotals" style="max-width:none;margin:14px 0 6px;">
                <div class="po-totals__row"><span>Valor factura</span><strong id="paySumInvoice">$ 0</strong></div>
                <div class="po-totals__row"><span>Dcto. pronto pago</span><strong id="paySumDiscount">− $ 0</strong></div>
                <div class="po-totals__row"><span>Abonos y NC anteriores</span><strong id="paySumPrevious">− $ 0</strong></div>
                <div class="po-totals__row"><span>Este abono</span><strong id="paySumAmount">− $ 0</strong></div>
                <div class="po-totals__row po-totals__row--grand"><span>Restante</span><strong id="paySumRemaining">$ 0</strong></div>
            </div>
            <p id="payTotalsError" style="display:none;font-size:12px;color:var(--dmc-DC2626, #DC2626);margin:0 0 8px;">
                El abono supera el restante. Ajuste el valor del abono, el dcto. o el Valor de Factura.
            </p>
            <p style="font-size:12px;color:var(--color-text-secondary);">
                Genera el asiento <em>Proveedores (220505) débito / Caja o Bancos crédito</em>
                <span id="payDiscountNote" style="display:none;">y el dcto. pronto pago como <em>ingreso por descuentos (421040)</em></span>.
            </p>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('payModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="paySubmitBtn">Registrar abono</button>
            </div>
        </form>
    </div>
</div>

<?php if ($canEdit): ?>
<!-- Modal corrección: el efectivo del abono no salió del cajón -->
<div id="fixCashModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:480px;">
        <div class="modal-header">
            <h3>Corregir origen del efectivo</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('fixCashModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=fix_payment_cash_source" data-ajax="true">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="payment_id" id="fixCashPaymentId">
            <p id="fixCashLabel" style="font-weight:600;margin-bottom:8px;"></p>
            <p style="font-size:13px;color:var(--color-text-secondary);margin-top:0;">
                Este abono quedó como <strong>efectivo del cajón</strong>, pero el dinero salió de otro origen.
                Al corregir: el cajón recibe un <strong>ingreso de corrección</strong> por el mismo valor,
                el asiento se reversa y se re-emite con crédito a <strong>bancos (111005)</strong>,
                y el abono queda marcado como «efectivo fuera del cajón». Queda registro en auditoría.
            </p>
            <div class="form-group">
                <label for="fixCashSourceNote">¿De dónde salió el efectivo? *</label>
                <textarea name="cash_source_note" id="fixCashSourceNote" class="form-control" rows="2" required minlength="5"
                          placeholder="Ej: caja fuerte, retiro bancario, fondos del dueño…" maxlength="255"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('fixCashModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary">Corregir origen</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal corrección: descuento pronto pago mal registrado en un abono -->
<div id="fixDiscountModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:480px;">
        <div class="modal-header">
            <h3>Corregir dcto. pronto pago</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('fixDiscountModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=fix_payment_discount" data-ajax="true" id="fixDiscountForm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="payment_id" id="fixDiscountPaymentId">
            <p id="fixDiscountLabel" style="font-weight:600;margin-bottom:8px;"></p>
            <p style="font-size:13px;color:var(--color-text-secondary);margin-top:0;">
                Solo cambia el <strong>descuento pronto pago</strong>: el monto pagado y la caja
                <strong>no se tocan</strong>. El asiento del abono se reversa y se re-emite con el
                ingreso por descuentos (421040) corregido, el saldo de la factura se recalcula
                y queda registro en auditoría.
            </p>
            <div class="form-group">
                <label>Valor de Factura (base del descuento)</label>
                <input type="text" id="fixDiscountInvoice" class="form-control" readonly tabindex="-1">
            </div>
            <div class="form-group">
                <label>Nuevo dcto. pronto pago *</label>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <div class="po-pct-wrap">
                        <input type="number" step="0.01" min="0" max="100" inputmode="decimal" name="discount_pct" id="fixDiscountPct" class="form-control" placeholder="0">
                        <span class="po-pct-affix">%</span>
                    </div>
                    <span style="color:var(--color-text-secondary);font-weight:600;">=</span>
                    <div style="flex:1;min-width:150px;">
                        <input type="text" inputmode="decimal" name="discount_amount" id="fixDiscountAmount" class="form-control money-input" data-money="1" placeholder="$ 0">
                    </div>
                </div>
                <small style="color:var(--color-text-secondary);display:block;margin-top:4px;">Escriba el % o el monto; el otro valor se calcula automáticamente. Use $ 0 si el descuento no debió existir.</small>
            </div>
            <p id="fixDiscountPreview" style="font-size:13px;margin:0 0 10px;"></p>
            <div class="form-group">
                <label for="fixDiscountReason">Motivo de la corrección *</label>
                <textarea name="reason" id="fixDiscountReason" class="form-control" rows="2" required minlength="5"
                          placeholder="Ej: se digitó 10% y el proveedor autorizó 5%…" maxlength="255"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('fixDiscountModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="fixDiscountSubmitBtn">Corregir descuento</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="poEmailModal" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:440px;">
        <div class="modal-header">
            <h3>Enviar orden por correo</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('poEmailModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $comprasBase; ?>?action=order_email">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="id" id="poEmailOrderId">
            <p style="margin-top:0;font-weight:600;" id="poEmailSupplier"></p>
            <div class="form-group">
                <label>Correo destino <span class="field-tip" data-tip="Si lo deja vacío se usa el email del proveedor. Se adjunta el PDF de la OC con productos y EAN." tabindex="0">?</span></label>
                <input type="email" name="email" class="form-control" placeholder="Se usa el del proveedor si lo deja vacío">
            </div>
            <p style="font-size:12px;color:var(--color-text-secondary);">
                Se adjunta el PDF de la orden. Si el hosting no tiene correo saliente, descargue el PDF y envíelo manualmente.
            </p>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('poEmailModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary">Enviar</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($isFacturasTab && !empty($payableOrders)): ?>
<div class="card neumorphic" style="margin-top:18px;">
    <div class="card-header"><h3>Cuentas por pagar a proveedores<?php
        echo match ($dueFilter) {
            'overdue' => ' — vencidas',
            'due_today' => ' — vencen hoy',
            'due_soon' => ' — por vencer (7 días)',
            default => '',
        };
    ?></h3></div>
    <div class="card-body">
        <style>
            .pay-sort { background:none;border:0;color:inherit;font:inherit;font-weight:700;cursor:pointer;padding:0;white-space:nowrap; }
            .pay-sort:hover { text-decoration:underline; }
            .pay-sort__arrow { opacity:.35;font-weight:400; }
            .pay-sort.is-active .pay-sort__arrow { opacity:1; }
        </style>
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:12px;">
            <div style="flex:1;min-width:210px;">
                <label for="payablesSearch" style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;">Buscar en cuentas por pagar</label>
                <input type="text" id="payablesSearch" class="form-control" placeholder="OC, proveedor o N° de factura…" autocomplete="off">
            </div>
            <div>
                <label for="payablesDue" style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;">Vencimiento</label>
                <select id="payablesDue" class="form-control">
                    <option value="">Todas</option>
                    <option value="overdue">Vencidas</option>
                    <option value="today">Vencen hoy</option>
                    <option value="soon">Por vencer (7 días)</option>
                    <option value="future">Aún no vencen</option>
                    <option value="none">Sin fecha</option>
                </select>
            </div>
            <span id="payablesSummary" style="font-size:13px;color:var(--color-text-secondary);padding-bottom:8px;"></span>
        </div>
        <div class="table-container"><table id="payablesTable">
            <thead>
                <tr>
                    <th><button type="button" class="pay-sort" data-pay-sort="oc" title="Clic: A→Z · otro clic: Z→A">OC <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="supplier" title="Clic: A→Z · otro clic: Z→A">Proveedor <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="invoice" title="Clic: A→Z · otro clic: Z→A">Factura <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="due" title="Clic: más antigua→reciente · otro clic: inversa. Fecha operativa CxP (bodega + plazo)">Vence pago <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="invoice_due" title="Clic: más antigua→reciente · otro clic: inversa. Fecha impresa en la factura del proveedor">Vence factura <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="total" title="Clic: menor→mayor · otro clic: mayor→menor">Total <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="paid" title="Clic: menor→mayor · otro clic: mayor→menor">Abonado <span class="pay-sort__arrow">↕</span></button></th>
                    <th><button type="button" class="pay-sort" data-pay-sort="balance" title="Clic: menor→mayor · otro clic: mayor→menor">Saldo <span class="pay-sort__arrow">↕</span></button></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($payableOrders as $p): ?>
                <?php
                $pBase = !empty($p['supplier_invoice_value']) ? (float)$p['supplier_invoice_value'] : (float)$p['total'];
                $pDisc = round((float)($p['discount_amount'] ?? 0), 2);
                $saldo = round($pBase - (float)$p['paid_amount'] - (float)($p['credit_amount'] ?? 0) - $pDisc, 2);
                $overdue = $p['due_date'] && (int)($p['days_overdue'] ?? 0) > 0;
                $pPayPayload = htmlspecialchars(json_encode([
                    'id' => (int)$p['id'],
                    'number' => (string)$p['order_number'],
                    'supplier' => (string)($p['supplier_name'] ?? ''),
                    'total' => (float)$p['total'],
                    'invoiceValue' => $pBase,
                    'paid' => (float)$p['paid_amount'],
                    'credited' => (float)($p['credit_amount'] ?? 0),
                    'discounts' => $pDisc,
                    'balance' => max(0, $saldo),
                ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP), ENT_QUOTES);
                ?>
                <?php
                $pDays = $p['due_date'] ? (int)($p['days_overdue'] ?? 0) : null;
                $pDueState = $pDays === null ? 'none' : ($pDays > 0 ? 'overdue' : ($pDays === 0 ? 'today' : ($pDays >= -7 ? 'soon' : 'future')));
                $pSearch = htmlspecialchars($p['order_number'] . ' ' . ($p['supplier_name'] ?? '') . ' ' . ($p['invoice_number'] ?? ''), ENT_QUOTES);
                ?>
                <tr data-search="<?php echo $pSearch; ?>" data-due="<?php echo $pDueState; ?>">
                    <td data-v="<?php echo htmlspecialchars($p['order_number'], ENT_QUOTES); ?>"><strong><?php echo htmlspecialchars($p['order_number']); ?></strong></td>
                    <td data-v="<?php echo htmlspecialchars($p['supplier_name'] ?? '', ENT_QUOTES); ?>"><?php echo htmlspecialchars($p['supplier_name'] ?? '—'); ?></td>
                    <td data-v="<?php echo htmlspecialchars($p['invoice_number'] ?? '', ENT_QUOTES); ?>"><?php echo htmlspecialchars($p['invoice_number'] ?? '—'); ?></td>
                    <td data-v="<?php echo $p['due_date'] ? date('Y-m-d', strtotime($p['due_date'])) : ''; ?>"<?php echo $overdue ? ' style="color:var(--dmc-DC2626, #DC2626);font-weight:600;"' : ''; ?>>
                        <?php echo $p['due_date'] ? date('d/m/Y', strtotime($p['due_date'])) : '—'; ?><?php echo $overdue ? ' (' . (int)$p['days_overdue'] . ' d)' : ''; ?>
                    </td>
                    <td data-v="<?php echo !empty($p['invoice_due_date']) ? date('Y-m-d', strtotime((string)$p['invoice_due_date'])) : ''; ?>"
                        title="Fecha de vencimiento impresa en la factura del proveedor">
                        <?php echo !empty($p['invoice_due_date']) ? date('d/m/Y', strtotime((string)$p['invoice_due_date'])) : '—'; ?>
                    </td>
                    <td data-v="<?php echo (float)$p['total']; ?>"><?php echo fmtC((float)$p['total'], $currency); ?></td>
                    <td data-v="<?php echo (float)$p['paid_amount']; ?>" style="color:#10B981;"><?php echo fmtC((float)$p['paid_amount'], $currency); ?></td>
                    <td data-v="<?php echo $saldo; ?>" style="font-weight:600;color:var(--dmc-DC2626, #DC2626);"><?php echo fmtC($saldo, $currency); ?></td>
                    <td>
                        <?php if ($canEdit): ?>
                            <button type="button" class="btn btn-sm btn-primary"
                                    onclick="openPayModal(<?php echo $pPayPayload; ?>)">Abonar</button>
                            <button type="button" class="btn btn-sm btn-secondary"
                                    onclick="openCreditNoteModal(<?php echo (int)$p['id']; ?>)">NC</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
                <tr id="payablesEmpty" style="display:none;">
                    <td colspan="9" style="text-align:center;color:var(--color-text-secondary);padding:18px;">Sin cuentas por pagar para ese filtro.</td>
                </tr>
            </tbody>
        </table></div>
    </div>
</div>
<script>
(function () {
    var table = document.getElementById('payablesTable');
    if (!table) return;
    var tbody = table.querySelector('tbody');
    var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-search]'));
    var emptyRow = document.getElementById('payablesEmpty');
    var search = document.getElementById('payablesSearch');
    var dueSel = document.getElementById('payablesDue');
    var summary = document.getElementById('payablesSummary');
    var colIdx = { oc: 0, supplier: 1, invoice: 2, due: 3, invoice_due: 4, total: 5, paid: 6, balance: 7 };
    var sortKey = 'due';
    var sortDir = 1;

    function norm(s) {
        return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    function cellVal(row, key) {
        var td = row.children[colIdx[key]];
        if (!td) return '';
        var v = td.getAttribute('data-v');
        return v === null ? td.textContent : v;
    }
    function apply() {
        var q = norm(search ? search.value.trim() : '');
        var f = dueSel ? dueSel.value : '';
        rows.sort(function (a, b) {
            var va = cellVal(a, sortKey), vb = cellVal(b, sortKey), cmp = 0;
            if (sortKey === 'total' || sortKey === 'paid' || sortKey === 'balance') {
                cmp = (parseFloat(va) || 0) - (parseFloat(vb) || 0);
            } else if (sortKey === 'due' || sortKey === 'invoice_due') {
                cmp = String(va || '9999-12-31').localeCompare(String(vb || '9999-12-31'));
            } else {
                cmp = norm(va).localeCompare(norm(vb), 'es');
            }
            return cmp * sortDir;
        });
        var shown = 0, sum = 0;
        rows.forEach(function (r) {
            tbody.appendChild(r);
            var ok = (!q || norm(r.getAttribute('data-search')).indexOf(q) > -1)
                && (!f || r.getAttribute('data-due') === f);
            r.style.display = ok ? '' : 'none';
            if (ok) { shown++; sum += parseFloat(cellVal(r, 'balance')) || 0; }
        });
        if (emptyRow) {
            emptyRow.style.display = shown ? 'none' : '';
            tbody.appendChild(emptyRow);
        }
        if (summary) {
            summary.textContent = shown + (shown === 1 ? ' cuenta' : ' cuentas') + ' · Saldo total: ' + poMoney(sum);
        }
        Array.prototype.forEach.call(table.querySelectorAll('.pay-sort'), function (btn) {
            var active = btn.getAttribute('data-pay-sort') === sortKey;
            btn.classList.toggle('is-active', active);
            var arrow = btn.querySelector('.pay-sort__arrow');
            if (arrow) arrow.textContent = active ? (sortDir === 1 ? '↑' : '↓') : '↕';
        });
    }
    Array.prototype.forEach.call(table.querySelectorAll('.pay-sort'), function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-pay-sort');
            if (sortKey === key) sortDir = sortDir * -1;
            else { sortKey = key; sortDir = 1; }
            apply();
        });
    });
    if (search) search.addEventListener('input', apply);
    if (dueSel) dueSel.addEventListener('change', apply);
    apply();
})();
</script>
<?php endif; ?>

<?php if ($canCreate): ?>
<!-- Modal cargar factura de proveedor -->
<div id="invoiceUploadModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic invoice-shell-modal" style="max-width:620px;">
        <div class="modal-header">
            <h3>Cargar factura de proveedor</h3>
            <button type="button" class="modal-close" onclick="closeInvoiceUpload()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="invoiceUploadForm" class="invoice-shell-form"
              action="<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_import">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <div class="invoice-shell-body">
                <p style="margin-top:0;font-size:13px;color:var(--color-text-secondary);">
                    Primero elija el <strong>tipo de documento</strong> (define el IVA de los productos).
                    Luego puede <strong>cargar un archivo</strong> (foto/PDF/Excel), <strong>pegar texto</strong>
                    o <strong>continuar sin archivo</strong> y agregar productos a mano (buscar / escanear).
                    En la revisión también podrá <strong>cruzar con una OC</strong> abierta.
                    <strong>Nada entra al inventario hasta que confirme.</strong>
                </p>
                <div class="form-group" style="margin-bottom:14px;">
                    <label>Tipo de documento * <span class="field-tip" data-tip="F. Electrónica: IVA (p.ej. 19%) se suma al costo/precio de compra de cada producto. Remisión: sin IVA. F. Normal: se pregunta si llevan IVA y luego puede ajustar por producto." tabindex="0">?</span></label>
                    <div class="invoice-doc-kind" role="radiogroup" aria-label="Tipo de documento" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;">
                        <label class="invoice-doc-kind-opt" style="display:flex;flex-direction:column;gap:4px;padding:10px;border:1px solid var(--color-border,#e5e7eb);border-radius:8px;cursor:pointer;margin:0;">
                            <span style="display:flex;align-items:center;gap:6px;font-weight:600;">
                                <input type="radio" name="document_kind" value="electronic" required style="width:auto;margin:0;"> F. Electrónica
                            </span>
                            <small style="color:var(--color-text-secondary);line-height:1.3;">IVA inventario (<?php echo rtrim(rtrim(number_format((float)($defaultTaxRate ?? 19), 2, '.', ''), '0'), '.') ?: '19'; ?>%)</small>
                        </label>
                        <label class="invoice-doc-kind-opt" style="display:flex;flex-direction:column;gap:4px;padding:10px;border:1px solid var(--color-border,#e5e7eb);border-radius:8px;cursor:pointer;margin:0;">
                            <span style="display:flex;align-items:center;gap:6px;font-weight:600;">
                                <input type="radio" name="document_kind" value="standard" style="width:auto;margin:0;"> F. Normal
                            </span>
                            <small style="color:var(--color-text-secondary);line-height:1.3;">IVA sí / no / monto exacto</small>
                        </label>
                        <label class="invoice-doc-kind-opt" style="display:flex;flex-direction:column;gap:4px;padding:10px;border:1px solid var(--color-border,#e5e7eb);border-radius:8px;cursor:pointer;margin:0;">
                            <span style="display:flex;align-items:center;gap:6px;font-weight:600;">
                                <input type="radio" name="document_kind" value="remission" style="width:auto;margin:0;"> Remisión
                            </span>
                            <small style="color:var(--color-text-secondary);line-height:1.3;">Sin IVA (exentos)</small>
                        </label>
                    </div>
                </div>
                <div id="invoiceStandardVatAsk" class="form-group" style="display:none;margin-bottom:14px;padding:12px;border:1px solid #F59E0B;border-radius:8px;background:rgba(245,158,11,0.08);">
                    <label style="font-weight:600;display:block;margin-bottom:8px;">¿Los productos de esta factura llevan IVA? *</label>
                    <div style="display:flex;flex-wrap:wrap;gap:16px;">
                        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                            <input type="radio" name="apply_product_vat" value="1" style="width:auto;margin:0;"> Sí, aplicar IVA (<?php echo rtrim(rtrim(number_format((float)($defaultTaxRate ?? 19), 2, '.', ''), '0'), '.') ?: '19'; ?>%)
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                            <input type="radio" name="apply_product_vat" value="0" style="width:auto;margin:0;"> No, productos exentos
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                            <input type="radio" name="apply_product_vat" value="2" style="width:auto;margin:0;"> IVA personalizado (monto exacto)
                        </label>
                    </div>
                    <div id="invoiceCustomVatWrap" style="display:none;margin-top:12px;">
                        <label style="font-weight:600;display:block;margin-bottom:6px;">Valor exacto del IVA de la factura *</label>
                        <input type="text" inputmode="decimal" name="tax_override_amount" id="invoiceTaxOverrideAmount"
                               class="form-control money-input" data-money="1" placeholder="0"
                               style="max-width:280px;" autocomplete="off">
                        <small style="display:block;margin-top:6px;color:var(--color-text-secondary);">
                            Use el IVA impreso en la factura (formato moneda). Ese monto se contabiliza en 240802 y se prorratea a las líneas al confirmar.
                        </small>
                    </div>
                    <small id="invoiceStandardVatHint" style="display:block;margin-top:8px;color:var(--color-text-secondary);">
                        En la revisión podrá cambiar el % IVA de cada producto individualmente.
                    </small>
                </div>
                <div id="invoiceElectronicVatAsk" class="form-group" style="display:none;margin-bottom:14px;padding:12px;border:1px solid #3B82F6;border-radius:8px;background:rgba(59,130,246,0.08);">
                    <label style="display:flex;align-items:flex-start;gap:8px;margin:0;cursor:pointer;font-weight:600;">
                        <input type="checkbox" name="vat_already_included" value="1" style="width:auto;margin-top:3px;">
                        <span>Los precios del archivo <strong>ya incluyen IVA</strong>
                            <small style="display:block;font-weight:500;color:var(--color-text-secondary);margin-top:4px;">
                                Márquelo si el Excel/PDF trae costo con IVA. Si no, el sistema sumará el
                                <?php echo rtrim(rtrim(number_format((float)($defaultTaxRate ?? 19), 2, '.', ''), '0'), '.') ?: '19'; ?>% al costo de compra.
                            </small>
                        </span>
                    </label>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Proveedor * <span class="field-tip" data-tip="Obligatorio para casar líneas, precios y CxP. Puede crear uno con + Nuevo sin perder el archivo." tabindex="0">?</span></label>
                        <div class="customer-combobox invoice-supplier-combobox" id="invoiceSupplierCombobox" data-required="1">
                            <input type="hidden" name="supplier_id" id="invoiceSupplierId" value="" required>
                            <div style="display:flex;gap:8px;align-items:stretch;">
                                <input type="search" id="invoiceSupplierSearch" class="form-control" autocomplete="off"
                                       placeholder="Buscar proveedor por nombre, NIT o teléfono…"
                                       aria-expanded="false" aria-controls="invoiceSupplierList" style="flex:1;">
                                <button type="button" class="btn btn-secondary" style="white-space:nowrap;"
                                        onclick="openQuickSupplierModal('upload')" title="Agregar proveedor nuevo">+ Nuevo</button>
                            </div>
                            <ul class="combobox-list" id="invoiceSupplierList" hidden></ul>
                        </div>
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            Escriba para filtrar. Si no está en la lista, use <strong>+ Nuevo</strong> sin salir de aquí.
                        </small>
                    </div>
                    <div class="form-group">
                        <label>Número de factura <span class="field-tip" data-tip="Consecutivo del proveedor. Si viene en el archivo, la lectura lo propone; puede editarlo en la revisión." tabindex="0">?</span></label>
                        <input type="text" name="invoice_number" class="form-control" maxlength="80" placeholder="Se detecta si viene en el archivo">
                    </div>
                    <div style="grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">
                        <div class="form-group" style="margin:0;">
                            <label>Fecha de factura <span class="field-tip" data-tip="Fecha del documento del proveedor. Se puede ajustar al revisar antes de confirmar." tabindex="0">?</span></label>
                            <input type="date" name="invoice_date" id="uploadInvoiceDate" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Vence en factura <span class="field-tip" data-tip="Fecha de vencimiento impresa en la factura del proveedor (referencia)." tabindex="0">?</span></label>
                            <input type="date" name="invoice_due_date" id="uploadInvoiceDueDate" class="form-control">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Días de plazo <span class="field-tip" data-tip="Días desde la recepción en bodega para calcular Vence pago (CxP). Si está vacío, CxP = Vence en factura." tabindex="0">?</span></label>
                            <input type="number" name="payment_term_days" id="uploadPaymentTermDays" class="form-control" min="0" max="3650" step="1" placeholder="Ej: 30">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Vence pago (CxP) <span class="field-tip" data-tip="Fecha operativa: bodega + días de plazo. Sin plazo = igual a Vence en factura. Alimenta filtros vencidas / por vencer." tabindex="0">?</span></label>
                            <input type="date" name="due_date" id="uploadDueDate" class="form-control">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Recepción de bodega * <span class="field-tip" data-tip="Fecha real de ingreso a inventario y del asiento contable. Puede ser posterior a la fecha de factura, pero no anterior." tabindex="0">?</span></label>
                            <input type="date" name="warehouse_date" id="uploadWarehouseDate" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Forma de pago <span class="field-tip" data-tip="Crédito deja saldo por pagar. Efectivo: indique si sale del cajón u otro origen. Transferencia/tarjeta liquidan desde bancos." tabindex="0">?</span></label>
                        <select name="payment_mode" id="uploadPaymentMode" class="form-control" onchange="syncInvoiceCashSourceUi('upload')">
                            <option value="payable">Crédito (cuenta por pagar)</option>
                            <option value="cash">Efectivo</option>
                            <option value="transfer">Transferencia</option>
                            <option value="card">Tarjeta</option>
                        </select>
                    </div>
                    <div id="uploadCashSourceWrap" class="form-group" style="display:none;border-radius:10px;">
                        <label>Origen del efectivo * <span class="field-tip" data-tip="Caja: descuenta el cajón abierto (110505). Otro: no toca la caja; el asiento usa bancos (111005)." tabindex="0">?</span></label>
                        <div style="display:flex;flex-wrap:wrap;gap:14px;margin:6px 0 8px;">
                            <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                                <input type="radio" name="cash_source" id="uploadCashDrawer" value="drawer" onchange="syncInvoiceCashSourceUi('upload')">
                                Caja (descuenta del cajón)
                            </label>
                            <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                                <input type="radio" name="cash_source" id="uploadCashOther" value="other" onchange="syncInvoiceCashSourceUi('upload')">
                                Otro (no descuenta de caja)
                            </label>
                        </div>
                        <p id="uploadCashOriginWarn" style="display:none;font-size:12.5px;font-weight:600;color:var(--dmc-B45309, #B45309);margin:0 0 8px;">
                            Elija el origen del efectivo: de este dato depende el saldo del cajón.
                        </p>
                        <div id="uploadCashOtherWrap" style="display:none;">
                            <label for="uploadCashSourceNote">¿De dónde salió el efectivo? *</label>
                            <textarea name="cash_source_note" id="uploadCashSourceNote" class="form-control" rows="2"
                                      placeholder="Ej: caja fuerte, retiro bancario, fondos del dueño…" maxlength="255"></textarea>
                        </div>
                    </div>
                    <input type="hidden" name="early_payment_discount_pct" value="0">
                    <div class="form-group">
                        <label>Desc. comercial <span class="field-tip" data-tip="Descuento general de la factura sobre el subtotal (antes de IVA). Indique % con hasta 2 decimales (0–100) o monto $; si hay monto, manda el $." tabindex="0">?</span></label>
                        <div class="po-com-disc-fields">
                            <div class="po-pct-wrap">
                                <input type="number" step="0.01" min="0" max="100" inputmode="decimal" name="commercial_discount_pct" class="form-control" value="" placeholder="0" title="Porcentaje con hasta 2 decimales" oninput="poClampCommercialPct(this)">
                                <span class="po-pct-affix">%</span>
                            </div>
                            <input type="text" inputmode="decimal" name="commercial_discount_amount" class="form-control money-input" data-money="1" value="" placeholder="$ monto" autocomplete="off">
                        </div>
                        <small style="color:var(--color-text-secondary);">Siempre aplica. Use % (hasta 2 decimales) o $ (si llena $, prevalece el monto).</small>
                    </div>
                    <div class="form-group">
                        <label>Cruce con OC <span class="field-tip" data-tip="Órdenes de compra abiertas del proveedor elegido. Al seleccionarla se cruza con la factura entrante (cantidades y costos) antes de ingresar al inventario." tabindex="0">?</span></label>
                        <select name="linked_order_id" id="uploadLinkedOrderId" class="form-control" disabled>
                            <option value="">Seleccione proveedor primero…</option>
                        </select>
                        <small style="color:var(--color-text-secondary);" id="uploadLinkedOrderHint">Se listan OC en borrador u ordenadas del proveedor.</small>
                    </div>
                </div>
                    <div class="form-group">
                        <label>Archivo de la factura <span class="field-tip" data-tip="Opcional. Excel, Word, PDF, XML DIAN, CSV o foto. Si no tiene archivo, use «Continuar sin archivo» y agregue productos a mano. Escaneos: active Interpretar con IA." tabindex="0">?</span></label>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">
                            <a class="btn btn-secondary btn-sm"
                               href="<?php echo htmlspecialchars($viewInstance->asset('templates/plantilla_factura_compra_seri.csv'), ENT_QUOTES); ?>"
                               download="plantilla_factura_compra_seri.csv"
                               title="Descargar plantilla CSV con las columnas exactas que lee el sistema">
                                Descargar plantilla CSV
                            </a>
                            <small style="color:var(--color-text-secondary);">
                                Use esta plantilla si el CSV del proveedor falla o viene incompleto.
                            </small>
                        </div>
                        <input type="file" name="invoice_file" class="form-control" style="padding:8px;"
                               accept=".csv,.txt,.pdf,.xml,.zip,.xlsx,.xlsm,.ods,.docx,image/*">
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            Preferible <strong>.xlsx</strong> o <strong>CSV</strong> con la plantilla Seri.
                            Separador <strong>;</strong>. Columnas: Referencia, EAN, Descripcion, Cantidad, Bonif, Costo_factura, IVA, Descuento_pct, Total_linea, Lote, Vencimiento, Costo_inventario, Precio_venta.
                        </small>
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            <strong>Descuento_pct:</strong> porcentaje de descuento de la línea (0–100), ej. <strong>10</strong> o <strong>14,30</strong>.
                            No use formato «%» de Excel (guarda 0,1 en vez de 10). También se acepta el encabezado <em>Descuento</em>.
                            Si deja el % en 0 pero pone un <em>Total_linea</em> menor, el sistema infiere el descuento.
                        </small>
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            <strong>Costo_factura:</strong> costo unitario de la factura (contabilidad y CxP; también acepta el encabezado antiguo Costo_unitario).
                            <strong>Costo_inventario:</strong> opcional, nuevo precio de costo del producto en Inventario; vacío = se calcula desde el costo factura.
                            <strong>Precio_venta:</strong> opcional, actualiza el precio de venta.
                        </small>
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            <strong>EAN:</strong> escríbalo completo (13 dígitos), sin notación científica. En Excel formatee la columna como Texto antes de pegar.
                            El formato antiguo <strong>.xls</strong> no es compatible (guárdelo como .xlsx o CSV).
                        </small>
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            También acepta PDF, XML/ZIP DIAN, fotos/CamScanner (marque «Interpretar con IA»).
                        </small>
                    </div>
                    <div class="form-group">
                        <label>O pegue el texto de la factura <span class="field-tip" data-tip="Opcional. Una línea por producto: nombre, cantidad, $ unitario, $ total (separados por comas). También acepta el texto tal como viene del PDF." tabindex="0">?</span></label>
                        <textarea name="pasted_text" rows="3" class="form-control"
                                  placeholder="Ej: AMPOLLAS VA, 15, $ 1.000,00, $ 15.000,00&#10;IGORA ROYAL 8.0, 1, $ 18.000,00, $ 21.420,00"></textarea>
                        <small style="color:var(--color-text-secondary);display:block;margin-top:6px;">
                            Una línea por producto. Separe con comas: <strong>nombre</strong>, <strong>cantidad</strong>, <strong>$ unitario</strong>, <strong>$ total</strong>.
                        </small>
                    </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;<?php echo $aiInvoiceReady ? '' : 'opacity:.55;'; ?>">
                        <input type="checkbox" name="use_ai" id="invoiceUseAi" value="1" style="width:auto;margin-top:3px;"
                               <?php echo $aiInvoiceReady ? 'checked' : 'disabled'; ?>>
                        <span>
                            Interpretar con IA <span class="field-tip" data-tip="Usa OpenRouter para leer fotos y PDF (texto o escaneado). Si el servidor no puede convertir el PDF a imagen, se envía el PDF completo al modelo. Requiere OPENROUTER_API_KEY." tabindex="0">?</span>
                            <small style="display:block;color:var(--color-text-secondary);font-weight:400;">
                                Necesario para PDF escaneados o fotos. Si falla, revise el mensaje del borrador (créditos ≠ modelo con visión) o suba JPG/PNG / CSV.
                            </small>
                            <?php if (!$aiInvoiceReady): ?>
                                <small style="display:block;color:var(--dmc-B45309, #B45309);">Configure OPENROUTER_API_KEY para habilitarlo.</small>
                            <?php endif; ?>
                        </span>
                    </label>
                </div>
            </div>
            <div class="modal-footer invoice-shell-footer" style="flex-wrap:wrap;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeInvoiceUpload()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="startManualInvoiceDraft()"
                        title="Crea el borrador vacío y abre la revisión para buscar/escanear productos">
                    Continuar sin archivo
                </button>
                <button type="submit" class="btn btn-secondary"
                        title="Interpreta el archivo o el texto pegado">Leer factura</button>
            </div>
        </form>
    </div>
</div>

<!-- Alta rápida de proveedor (por encima de cargar factura / revisión) -->
<div id="quickSupplierModal" class="modal-overlay" style="display:none;z-index:12000;">
    <div class="modal-content neumorphic" style="max-width:520px;max-height:85vh;overflow-y:auto;position:relative;z-index:12001;">
        <div class="modal-header">
            <h3>Nuevo proveedor</h3>
            <button type="button" class="modal-close" onclick="closeQuickSupplierModal()">&times;</button>
        </div>
        <form id="quickSupplierForm" onsubmit="return submitQuickSupplier(event);">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <p style="margin-top:0;font-size:13px;color:var(--color-text-secondary);">
                Se guardará y quedará seleccionado en la factura. No perderá lo que ya cargó.
            </p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Nombre de empresa * <span class="field-tip" data-tip="Razón social o nombre comercial. Quedará seleccionado en la factura al guardar." tabindex="0">?</span></label>
                    <input type="text" name="name" id="qsName" class="form-control" required maxlength="255">
                </div>
                <div class="form-group">
                    <label>Tipo doc. <span class="field-tip" data-tip="Tipo de identificación tributaria o personal del proveedor." tabindex="0">?</span></label>
                    <select name="document_type" id="qsDocType" class="form-control">
                        <option value="NIT">NIT</option>
                        <option value="CC">C.C</option>
                        <option value="CE">C.E</option>
                        <option value="OTROS">OTROS</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>N° documento * <span class="field-tip" data-tip="NIT o documento sin puntos. Debe ser único en el catálogo de proveedores." tabindex="0">?</span></label>
                    <input type="text" name="document_number" id="qsDocNum" class="form-control" required maxlength="60">
                </div>
                <div class="form-group">
                    <label>Contacto <span class="field-tip" data-tip="Persona de contacto habitual para pedidos o reclamos." tabindex="0">?</span></label>
                    <input type="text" name="contact_name" id="qsContact" class="form-control" maxlength="120">
                </div>
                <div class="form-group">
                    <label>Teléfono * <span class="field-tip" data-tip="Usado para WhatsApp al enviar órdenes de compra. Incluya indicativo si aplica." tabindex="0">?</span></label>
                    <input type="text" name="phone" id="qsPhone" class="form-control" required maxlength="60">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Email <span class="field-tip" data-tip="Correo por defecto al enviar la OC. Puede sobrescribirse al momento del envío." tabindex="0">?</span></label>
                    <input type="email" name="email" id="qsEmail" class="form-control" maxlength="180">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Dirección <span class="field-tip" data-tip="Dirección comercial del proveedor (referencia interna)." tabindex="0">?</span></label>
                    <input type="text" name="address" id="qsAddress" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeQuickSupplierModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="qsSubmitBtn">Guardar y seleccionar</button>
            </div>
        </form>
    </div>
</div>

<!-- Alta rápida de producto (desde revisión de factura) -->
<div id="quickProductModal" class="modal-overlay" style="display:none;z-index:11150;">
    <div class="modal-content neumorphic" style="max-width:560px;max-height:90vh;overflow-y:auto;position:relative;z-index:11151;">
        <div class="modal-header">
            <h3>Nuevo producto</h3>
            <button type="button" class="modal-close" onclick="closeQuickProductModal()">&times;</button>
        </div>
        <form id="quickProductForm" onsubmit="return submitQuickProduct(event);">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <p style="margin-top:0;font-size:13px;color:var(--color-text-secondary);">
                Se crea en inventario (stock 0) y se agrega a esta factura. El ingreso físico ocurre al confirmar.
            </p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Nombre *</label>
                    <input type="text" name="name" id="qpName" class="form-control" required maxlength="255" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>SKU / código</label>
                    <input type="text" name="code" id="qpCode" class="form-control" maxlength="255" placeholder="Vacío = automático" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>EAN / barras</label>
                    <input type="text" name="barcode" id="qpBarcode" class="form-control" maxlength="64" placeholder="Opcional" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Categoría</label>
                    <select name="category_id" id="qpCategory" class="form-control">
                        <option value="">Sin categoría</option>
                        <?php foreach (($categories ?? []) as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars((string)$cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Unidad</label>
                    <input type="text" name="unit" id="qpUnit" class="form-control" value="UND" maxlength="20">
                </div>
                <div class="form-group">
                    <label>P. compra</label>
                    <input type="text" inputmode="decimal" name="purchase_price" id="qpPurchase" class="form-control money-input" data-money="1" value="0" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>P. venta *</label>
                    <input type="text" inputmode="decimal" name="sale_price" id="qpSale" class="form-control money-input" data-money="1" required value="" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>IVA %</label>
                    <input type="number" name="tax_rate" id="qpTax" class="form-control" min="0" max="100" step="0.01"
                           value="<?php echo htmlspecialchars((string)($defaultTaxRate ?? 0)); ?>">
                </div>
                <div class="form-group">
                    <label>Stock mín.</label>
                    <input type="number" name="min_stock" id="qpMinStock" class="form-control" min="0" value="5">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Descripción</label>
                    <textarea name="description" id="qpDesc" class="form-control" rows="2" maxlength="500"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeQuickProductModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="qpSubmitBtn">Crear y agregar a la factura</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal confirmación previa al inventario -->
<div id="invoiceReviewModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic invoice-shell-modal invoice-review-shell">
        <div class="modal-header">
            <h3>Confirmar ingreso al inventario</h3>
            <button type="button" class="modal-close" onclick="closeInvoiceReview()">&times;</button>
        </div>
        <form method="POST" id="invoiceReviewForm" class="invoice-shell-form"
              action="<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_confirm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="import_id" id="irImportId">
            <div class="invoice-shell-body" id="invoiceReviewBody"></div>
            <div class="modal-footer invoice-shell-footer">
                <button type="button" class="btn btn-secondary" onclick="closeInvoiceReview()">Cerrar sin aplicar</button>
                <button type="submit" class="btn btn-success" id="invoiceConfirmSubmitBtn"
                        onclick="return confirmInvoiceReceive()">
                    Confirmar e ingresar al inventario
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal detalle -->
<div id="purchaseDetailModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:720px;max-height:85vh;overflow-y:auto;">
        <div class="modal-header">
            <h3>Detalle de compra</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('purchaseDetailModal').style.display='none'">&times;</button>
        </div>
        <div class="modal-body" id="purchaseDetailContent"></div>
    </div>
</div>

<!-- Modal Nota de crédito -->
<div id="creditNoteModal" class="modal-overlay" style="display:none;">
    <div class="modal-content neumorphic" style="max-width:720px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3>Nota de crédito / devolución (compra)</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('creditNoteModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="<?php echo $viewInstance->route('app/compras'); ?>?action=credit_note" data-ajax="true" id="creditNoteForm">
            <?php echo \SoftNova\Core\csrf_field(); ?>
            <input type="hidden" name="id" id="cnOrderId" value="">
            <p id="cnOrderLabel" style="margin-top:0;font-size:13px;color:var(--color-text-secondary);"></p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>Fecha <span class="field-tip" data-tip="Fecha de la nota de crédito. Define el asiento contable inverso." tabindex="0">?</span></label>
                    <input type="date" name="credit_date" id="cnDate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>N° documento proveedor <span class="field-tip" data-tip="Número de la NC emitida por el proveedor (si la tiene). Queda en trazabilidad." tabindex="0">?</span></label>
                    <input type="text" name="external_number" class="form-control" placeholder="Opcional">
                </div>
            </div>
            <div class="form-group">
                <label>Motivo <span class="field-tip" data-tip="Devolución, daño, descuento comercial, error de facturación, etc." tabindex="0">?</span></label>
                <input type="text" name="reason" class="form-control" placeholder="Devolución, mercancía dañada, descuento, etc.">
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="affects_stock" id="cnAffectsStock" value="1" checked style="width:auto;">
                    Devolver mercancía al proveedor (salida de inventario)
                    <span class="field-tip" data-tip="Marcado: sale stock y reduce CxP. Si no hay unidades en bodega, el stock puede quedar negativo (no bloquea la NC). Desmarcado: solo ajuste comercial (baja el saldo, no toca inventario)." tabindex="0">?</span>
                </label>
                <small style="color:var(--color-text-secondary);">Si lo desmarca, solo reduce el saldo por pagar (ajuste comercial sin tocar stock).</small>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr><th>Producto</th><th>Recibido</th><th>Ya NC</th><th>Disponible</th><th>Cant. NC</th></tr>
                    </thead>
                    <tbody id="cnItemsBody"></tbody>
                </table>
            </div>
            <p style="font-size:12px;color:var(--color-text-secondary);margin-top:10px;">
                Reduce el saldo de la OC y genera el asiento contable inverso (CxP / Inventario / IVA).
                Si hay devolución física, queda registrada en trazabilidad.
            </p>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('creditNoteModal').style.display='none'">Cancelar</button>
                <button type="submit" class="btn btn-primary">Emitir nota de crédito</button>
            </div>
        </form>
    </div>
</div>

<script>
window.poProducts = <?php echo json_encode(array_map(static function ($p) {
    return [
        'id' => (int)$p['id'],
        'code' => $p['code'],
        'barcode' => $p['barcode'] ?? '',
        'name' => $p['name'],
        'purchase_price' => (float)$p['purchase_price'],
        'sale_price' => (float)($p['sale_price'] ?? 0),
        'tax_rate' => (float)($p['tax_rate'] ?? 0),
    ];
}, $products), JSON_UNESCAPED_UNICODE); ?>;
window.poMarginWarnPct = 27;
window.poDefaultTaxRate = <?php echo json_encode((float)($defaultTaxRate ?? 0)); ?>;
window.comprasBase = <?php echo json_encode($comprasBase); ?>;
var comprasBase = window.comprasBase;
window.poDetailUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=detail';
window.poCanEdit = <?php echo !empty($canEdit) ? 'true' : 'false'; ?>;
window.poWarehouseKey = 'seri_last_warehouse_date';
window.poInvoicePreviewUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_preview';
window.poInvoiceAddLineUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_add_line';
window.poInvoiceRemoveLineUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_remove_line';
window.poInvoiceLinkOrderUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_link_order';
window.poInvoiceSaveDraftUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=invoice_save_draft';
window.poOpenOrdersMatchUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=open_orders_match';
window.poCsrfToken = <?php echo json_encode(\SoftNova\Core\csrf_token()); ?>;
window.poQuickSupplierUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=quick_supplier';
window.poQuickProductUrl = '<?php echo $viewInstance->route('app/compras'); ?>?action=quick_product';
window.poCategories = <?php echo json_encode(array_map(static fn($c) => [
    'id' => (int)$c['id'],
    'name' => (string)$c['name'],
], $categories ?? []), JSON_UNESCAPED_UNICODE); ?>;
window.poSuppliers = <?php echo json_encode(array_map(static fn($s) => [
    'id' => (int)$s['id'],
    'name' => (string)$s['name'],
    'document_type' => (string)($s['document_type'] ?? ''),
    'document_number' => (string)($s['document_number'] ?? ''),
    'phone' => (string)($s['phone'] ?? ''),
    'contact_name' => (string)($s['contact_name'] ?? ''),
], $suppliers), JSON_UNESCAPED_UNICODE); ?>;
window.poCurrency = {
    symbol: <?php echo json_encode($currency['symbol'] ?? '$'); ?>,
    decimals: <?php echo (int)($currency['decimals'] ?? 0); ?>,
    decimal: <?php echo json_encode($currency['decimal'] ?? ','); ?>,
    thousands: <?php echo json_encode($currency['thousands'] ?? '.'); ?>
};
window._quickSupplierTarget = 'upload';

function supplierSearchText(s) {
    return [s.name, s.document_type, s.document_number, s.phone, s.contact_name]
        .filter(Boolean).join(' ').toLowerCase();
}

function supplierLabel(s) {
    if (!s) return '';
    var extra = s.document_number ? (' · ' + (s.document_type || 'Doc') + ' ' + s.document_number) : '';
    return (s.name || '') + extra;
}

function rebuildSupplierList(listEl) {
    if (!listEl) return;
    var html = '';
    (window.poSuppliers || []).forEach(function(s) {
        html += '<li class="combobox-option" data-id="' + s.id + '" data-label="' + esc(s.name) + '"' +
            ' data-search="' + esc(supplierSearchText(s)) + '">' +
            esc(s.name) +
            (s.document_number ? '<small>' + esc((s.document_type || 'Doc') + ': ' + s.document_number + (s.phone ? ' · ' + s.phone : '')) + '</small>' : '') +
            '</li>';
    });
    listEl.innerHTML = html;
}

function upsertPoSupplier(s) {
    if (!s || !s.id) return;
    window.poSuppliers = window.poSuppliers || [];
    var found = false;
    for (var i = 0; i < window.poSuppliers.length; i++) {
        if (String(window.poSuppliers[i].id) === String(s.id)) {
            window.poSuppliers[i] = Object.assign({}, window.poSuppliers[i], s);
            found = true;
            break;
        }
    }
    if (!found) {
        window.poSuppliers.push(s);
        window.poSuppliers.sort(function(a, b) {
            return String(a.name || '').localeCompare(String(b.name || ''), 'es', { sensitivity: 'base' });
        });
    }
    rebuildSupplierList(document.getElementById('invoiceSupplierList'));
    var reviewList = document.getElementById('reviewSupplierList');
    if (reviewList) rebuildSupplierList(reviewList);
}

function bindSupplierCombobox(wrapId, hiddenId, searchId, listId) {
    var wrap = document.getElementById(wrapId);
    var hidden = document.getElementById(hiddenId);
    var input = document.getElementById(searchId);
    var list = document.getElementById(listId);
    if (!wrap || !hidden || !input || !list || wrap.dataset.ready === '1') return;
    wrap.dataset.ready = '1';
    rebuildSupplierList(list);

    function openList() {
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }
    function closeList() {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }
    function filterList() {
        var q = input.value.toLowerCase().trim();
        var visible = 0;
        list.querySelectorAll('.combobox-option').forEach(function(li) {
            var match = !q || (li.getAttribute('data-search') || '').indexOf(q) !== -1;
            li.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        if (visible > 0) openList(); else closeList();
    }
    function selectOption(li) {
        hidden.value = li.getAttribute('data-id') || '';
        input.value = li.getAttribute('data-label') || li.textContent.trim();
        closeList();
        if (hidden.id === 'invoiceSupplierId') {
            loadUploadOpenOrders(hidden.value);
        }
        if (hidden.id === 'reviewSupplierId') {
            refreshReviewOpenOrders(hidden.value);
        }
    }

    input.addEventListener('focus', function() { filterList(); openList(); });
    input.addEventListener('input', function() {
        hidden.value = '';
        filterList();
        if (hidden.id === 'invoiceSupplierId') {
            loadUploadOpenOrders('');
        }
    });
    list.addEventListener('mousedown', function(e) {
        var li = e.target.closest('.combobox-option');
        if (!li) return;
        e.preventDefault();
        selectOption(li);
    });
    document.addEventListener('click', function(e) {
        if (!wrap.contains(e.target)) closeList();
    });
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeList();
        if (e.key === 'Enter') {
            var first = list.querySelector('.combobox-option:not([style*="display: none"])');
            if (first && !list.hidden) {
                e.preventDefault();
                selectOption(first);
            }
        }
    });
}

function setSupplierCombobox(hiddenId, searchId, supplierId) {
    var hidden = document.getElementById(hiddenId);
    var input = document.getElementById(searchId);
    if (!hidden || !input) return;
    var id = supplierId ? String(supplierId) : '';
    hidden.value = id;
    if (!id) {
        input.value = '';
        return;
    }
    var found = (window.poSuppliers || []).find(function(s) { return String(s.id) === id; });
    input.value = found ? found.name : ('#' + id);
}

/** Desc. comercial %: 0–100 con hasta 2 decimales. */
function poClampCommercialPct(el) {
    if (!el) return;
    if (el.value === '' || el.value === '-') return;
    var n = parseFloat(String(el.value).replace(',', '.'));
    if (!isFinite(n)) return;
    if (n < 0) n = 0;
    if (n > 100) n = 100;
    n = Math.round(n * 100) / 100;
    var out = String(n);
    if (out !== String(el.value)) el.value = out;
}

/** Suma días a una fecha ISO Y-m-d. */
function poAddDaysIso(iso, days) {
    var d = new Date(String(iso) + 'T12:00:00');
    if (isNaN(d.getTime())) return '';
    d.setDate(d.getDate() + (parseInt(days, 10) || 0));
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

/**
 * Vence pago (CxP):
 * - Con días de plazo → recepción bodega + días
 * - Sin días → igual a «Vence en factura»
 */
function poSyncDueDates(whEl, daysEl, dueEl, invDueEl) {
    if (!dueEl) return;
    var daysRaw = daysEl ? String(daysEl.value || '').trim() : '';
    var days = parseInt(daysRaw, 10);
    var hasDays = daysRaw !== '' && isFinite(days) && days >= 0;
    if (hasDays) {
        var wh = whEl ? String(whEl.value || '').trim() : '';
        if (wh && /^\d{4}-\d{2}-\d{2}$/.test(wh)) {
            dueEl.value = poAddDaysIso(wh, days);
        }
        return;
    }
    var invDue = invDueEl ? String(invDueEl.value || '').trim() : '';
    if (invDue && /^\d{4}-\d{2}-\d{2}$/.test(invDue)) {
        dueEl.value = invDue;
    }
}

/** Recepción de bodega no puede ser anterior a la fecha de factura. */
function poEnsureWarehouseNotBeforeInvoice(invDateEl, whEl, opts) {
    opts = opts || {};
    if (!invDateEl || !whEl) return true;
    var inv = String(invDateEl.value || '').trim();
    var wh = String(whEl.value || '').trim();
    if (!inv || !wh || !/^\d{4}-\d{2}-\d{2}$/.test(inv) || !/^\d{4}-\d{2}-\d{2}$/.test(wh)) return true;
    if (wh >= inv) return true;
    whEl.value = inv;
    if (!opts.silent && typeof showAlert === 'function') {
        var nice = inv.split('-').reverse().join('/');
        showAlert('La recepción de bodega no puede ser anterior a la fecha de factura. Se ajustó a ' + nice + '.', 'warning');
    }
    return false;
}

function poBindDueCalc(whId, daysId, dueId, invDueId, invDateId) {
    var wh = document.getElementById(whId);
    var days = document.getElementById(daysId);
    var due = document.getElementById(dueId);
    var invDue = invDueId ? document.getElementById(invDueId) : null;
    var invDate = invDateId ? document.getElementById(invDateId) : null;
    if (!due) return;
    var run = function() {
        poEnsureWarehouseNotBeforeInvoice(invDate, wh, { silent: true });
        poSyncDueDates(wh, days, due, invDue);
    };
    if (days) {
        days.addEventListener('input', run);
        days.addEventListener('change', run);
    }
    if (wh) {
        wh.addEventListener('change', function() {
            poEnsureWarehouseNotBeforeInvoice(invDate, wh);
            poSyncDueDates(wh, days, due, invDue);
        });
    }
    if (invDue) {
        invDue.addEventListener('change', run);
        invDue.addEventListener('input', run);
    }
    if (invDate) {
        invDate.addEventListener('change', function() {
            poEnsureWarehouseNotBeforeInvoice(invDate, wh);
            poSyncDueDates(wh, days, due, invDue);
        });
    }
    run();
}
document.addEventListener('DOMContentLoaded', function() {
    poBindDueCalc('receiveWarehouseDate', 'receivePaymentTermDays', 'receiveDueDate', 'receiveInvoiceDueDate', 'receiveInvoiceDate');
    poBindDueCalc('uploadWarehouseDate', 'uploadPaymentTermDays', 'uploadDueDate', 'uploadInvoiceDueDate', 'uploadInvoiceDate');
});

/** Evita scroll chaining: al llegar al final del modal no sigue el fondo. */
function poLockPageScroll(lock) {
    var b = document.body;
    if (!b) return;
    if (lock) {
        if (b.dataset.poScrollLocked === '1') return;
        b.dataset.poScrollLocked = '1';
        b.dataset.poScrollY = String(window.scrollY || window.pageYOffset || 0);
        b.style.overflow = 'hidden';
        b.style.position = 'fixed';
        b.style.top = '-' + (b.dataset.poScrollY || '0') + 'px';
        b.style.left = '0';
        b.style.right = '0';
        b.style.width = '100%';
        return;
    }
    if (b.dataset.poScrollLocked !== '1') return;
    var y = parseInt(b.dataset.poScrollY || '0', 10) || 0;
    delete b.dataset.poScrollLocked;
    delete b.dataset.poScrollY;
    b.style.overflow = '';
    b.style.position = '';
    b.style.top = '';
    b.style.left = '';
    b.style.right = '';
    b.style.width = '';
    window.scrollTo(0, y);
}
function poSyncInvoiceModalScrollLock() {
    var open = false;
    ['invoiceUploadModal', 'invoiceReviewModal'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el && el.style.display === 'flex') open = true;
    });
    poLockPageScroll(open);
}

function openInvoiceUpload() {
    document.getElementById('invoiceUploadForm').reset();
    setSupplierCombobox('invoiceSupplierId', 'invoiceSupplierSearch', '');
    rebuildSupplierList(document.getElementById('invoiceSupplierList'));
    loadUploadOpenOrders('');
    syncInvoiceDocumentKindUi();
    var inv = document.getElementById('uploadInvoiceDate');
    var wh = document.getElementById('uploadWarehouseDate');
    if (inv) inv.value = poToday();
    if (wh) {
        wh.value = poRememberedDate();
        wh.onchange = function() { poRemember(wh.value); };
    }
    document.getElementById('invoiceUploadModal').style.display = 'flex';
    poSyncInvoiceModalScrollLock();
}
function closeInvoiceUpload() {
    document.getElementById('invoiceUploadModal').style.display = 'none';
    poSyncInvoiceModalScrollLock();
}
/** Normaliza Dcto % a notación con punto antes de enviar (14,30 → 14.30). */
function normalizeInvoiceDiscInputs(form) {
    if (!form) return;
    form.querySelectorAll('input[name$="[discount_pct]"], input[name="commercial_discount_pct"], input[name="early_payment_discount_pct"]').forEach(function(el) {
        var n = Math.max(0, Math.min(100, Math.round(invoiceParseQty(el.value) * 100) / 100));
        el.value = (Math.abs(n - Math.round(n)) < 0.0005) ? String(Math.round(n)) : n.toFixed(2);
    });
}

function setInvoiceLiveSaveStatus(state, detail) {
    var liveNotes = document.querySelector('#invoiceReviewBody #invLiveStatusNotes');
    if (!liveNotes) return;
    if (state === 'saving') {
        liveNotes.innerHTML = '<span style="color:var(--color-text-secondary);">Guardando cambios…</span>';
        return;
    }
    if (state === 'error') {
        liveNotes.innerHTML = '<span style="color:var(--dmc-DC2626, #DC2626);font-weight:600;">' +
            esc(detail || 'No se pudo guardar el borrador') + '</span>';
        return;
    }
    if (state === 'saved') {
        liveNotes.innerHTML = '<span style="color:var(--dmc-047857, #047857);font-weight:600;">Guardado</span>' +
            '<span style="color:var(--color-text-secondary);"> · ' + esc(detail || 'Dcto % y demás campos persistidos') + '</span>';
        return;
    }
}

function scheduleInvoiceReviewAutosave() {
    if (window._irAutosaveTimer) clearTimeout(window._irAutosaveTimer);
    window._irAutosaveTimer = setTimeout(function() {
        if (window._irAutosaveBusy) {
            scheduleInvoiceReviewAutosave();
            return;
        }
        window._irAutosaveBusy = true;
        setInvoiceLiveSaveStatus('saving');
        persistInvoiceReviewDraft()
        .then(function(d) {
            if (d) setInvoiceLiveSaveStatus('saved', 'listo');
        })
        .catch(function(err) {
            setInvoiceLiveSaveStatus('error', err && err.message ? err.message : 'Error al guardar');
        })
        .finally(function() {
            window._irAutosaveBusy = false;
        });
    }, 650);
}

function persistInvoiceReviewDraft() {
    return new Promise(function(resolve, reject) {
        var form = document.getElementById('invoiceReviewForm');
        var importId = window._invoiceReviewImportId
            || parseInt((document.getElementById('irImportId') || {}).value || '0', 10);
        if (!form || !importId || !window.poInvoiceSaveDraftUrl) {
            resolve(null);
            return;
        }
        normalizeInvoiceDiscInputs(form);
        if (window.SeriMoney && typeof SeriMoney.normalizeForm === 'function') {
            SeriMoney.normalizeForm(form);
        }
        var fd = new FormData(form);
        fd.set('import_id', String(importId));
        fetch(window.poInvoiceSaveDraftUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d || !d.success) {
                throw new Error((d && d.message) || 'No se pudo guardar el borrador');
            }
            if (Array.isArray(d.items)) {
                window._invoiceReviewItems = d.items;
                // Reaplicar Dcto % desde BD por si el servidor normalizó el valor.
                d.items.forEach(function(it) {
                    if (!it || !it.id) return;
                    var el = form.querySelector('input[name="items[' + it.id + '][discount_pct]"]');
                    if (el) el.value = formatInvoiceDiscPct(it.discount_pct);
                });
            }
            // Tras reconciliar en servidor, sincroniza ajuste/neto del pie con lo persistido.
            if (d.import) {
                var adjSaved = parseFloat(d.import.net_adjustment);
                var adjElSaved = form.querySelector('input[name="net_adjustment"]');
                if (adjElSaved && isFinite(adjSaved)) {
                    adjElSaved.value = formatNetAdjDisplay(adjSaved);
                }
                var totSaved = parseFloat(d.import.total);
                var tgtSaved = document.getElementById('reviewTargetNet');
                if (tgtSaved && isFinite(totSaved) && Math.abs(totSaved) > 0.009) {
                    tgtSaved.value = formatTargetNetDisplay(totSaved);
                }
            }
            resolve(d);
        })
        .catch(reject)
        .finally(function() {
            if (window.SeriMoney && typeof SeriMoney.restoreForm === 'function') {
                SeriMoney.restoreForm(form);
            }
        });
    });
}

function closeInvoiceReview(opts) {
    opts = opts || {};
    var skipSave = !!opts.skipSave;
    var modal = document.getElementById('invoiceReviewModal');

    if (skipSave) {
        if (modal) modal.style.display = 'none';
        poSyncInvoiceModalScrollLock();
        return;
    }

    var btn = document.querySelector('#invoiceReviewModal .invoice-shell-footer .btn-secondary');
    var prevLabel = btn ? btn.textContent : '';
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Guardando…';
    }

    persistInvoiceReviewDraft()
    .then(function(d) {
        if (modal) modal.style.display = 'none';
        poSyncInvoiceModalScrollLock();
        if (d && typeof showAlert === 'function') {
            showAlert(d.message || 'Borrador guardado', 'success');
        }
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') {
            showAlert(err.message || 'Error al guardar. El modal permanece abierto.', 'error');
        }
    })
    .finally(function() {
        if (btn) {
            btn.disabled = false;
            btn.textContent = prevLabel || 'Cerrar sin aplicar';
        }
    });
}

function syncInvoiceDocumentKindUi() {
    var form = document.getElementById('invoiceUploadForm');
    if (!form) return;
    var kind = (form.querySelector('input[name="document_kind"]:checked') || {}).value || '';
    var ask = document.getElementById('invoiceStandardVatAsk');
    if (ask) ask.style.display = (kind === 'standard') ? '' : 'none';
    var elecAsk = document.getElementById('invoiceElectronicVatAsk');
    if (elecAsk) elecAsk.style.display = (kind === 'electronic') ? '' : 'none';
    form.querySelectorAll('.invoice-doc-kind-opt').forEach(function(lab) {
        var on = lab.querySelector('input[name="document_kind"]');
        lab.style.borderColor = (on && on.checked) ? 'var(--color-primary, #2563eb)' : 'var(--color-border, #e5e7eb)';
        lab.style.boxShadow = (on && on.checked) ? '0 0 0 1px var(--color-primary, #2563eb)' : 'none';
    });
    syncInvoiceCustomVatUi();
}

function syncInvoiceCustomVatUi() {
    var form = document.getElementById('invoiceUploadForm');
    if (!form) return;
    var vatEl = form.querySelector('input[name="apply_product_vat"]:checked');
    var mode = vatEl ? String(vatEl.value) : '';
    var wrap = document.getElementById('invoiceCustomVatWrap');
    var hint = document.getElementById('invoiceStandardVatHint');
    var amt = document.getElementById('invoiceTaxOverrideAmount');
    var isCustom = mode === '2';
    if (wrap) wrap.style.display = isCustom ? '' : 'none';
    if (hint) {
        hint.style.display = isCustom ? 'none' : '';
        hint.textContent = mode === '0'
            ? 'En la revisión puede activar IVA % por producto si hace falta.'
            : 'En la revisión podrá cambiar el % IVA de cada producto individualmente.';
    }
    if (amt) {
        if (isCustom) amt.setAttribute('required', 'required');
        else {
            amt.removeAttribute('required');
            if (mode !== '2') amt.value = '';
        }
        if (isCustom && window.SeriMoney && typeof SeriMoney.enhance === 'function') {
            SeriMoney.enhance(amt);
        }
    }
}

function validateInvoiceUploadMeta() {
    var form = document.getElementById('invoiceUploadForm');
    if (!form) return false;
    var kindEl = form.querySelector('input[name="document_kind"]:checked');
    if (!kindEl) {
        if (typeof showAlert === 'function') showAlert('Seleccione el tipo de documento (F. Electrónica, F. Normal o Remisión)', 'warning');
        return false;
    }
    if (kindEl.value === 'standard') {
        var vatEl = form.querySelector('input[name="apply_product_vat"]:checked');
        if (!vatEl) {
            if (typeof showAlert === 'function') showAlert('En Factura Normal indique si los productos llevan IVA, son exentos o IVA personalizado', 'warning');
            var ask = document.getElementById('invoiceStandardVatAsk');
            if (ask) ask.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return false;
        }
        if (String(vatEl.value) === '2') {
            var amtEl = document.getElementById('invoiceTaxOverrideAmount');
            var amt = amtEl
                ? (window.SeriMoney && typeof SeriMoney.parse === 'function'
                    ? SeriMoney.parse(amtEl.value)
                    : parseFloat(String(amtEl.value || '').replace(/\./g, '').replace(',', '.')))
                : NaN;
            if (!isFinite(amt) || amt < 0.01) {
                if (typeof showAlert === 'function') showAlert('Indique el valor exacto del IVA de la factura (mayor a 0)', 'warning');
                if (amtEl && amtEl.focus) amtEl.focus();
                return false;
            }
        }
    }
    var wh = form.querySelector('input[name="warehouse_date"]');
    if (wh && !String(wh.value || '').trim()) {
        if (typeof showAlert === 'function') showAlert('Indique la fecha de recepción de bodega', 'warning');
        if (wh.focus) wh.focus();
        return false;
    }
    var invDate = form.querySelector('input[name="invoice_date"]');
    if (wh && invDate && !poEnsureWarehouseNotBeforeInvoice(invDate, wh)) {
        return false;
    }
    if (wh && wh.value) poRemember(wh.value);
    return true;
}

(function bindInvoiceDocKind() {
    var form = document.getElementById('invoiceUploadForm');
    if (!form || form.dataset.docKindBound) return;
    form.dataset.docKindBound = '1';
    form.addEventListener('change', function(e) {
        var t = e.target;
        if (!t) return;
        if (t.name === 'document_kind') syncInvoiceDocumentKindUi();
        if (t.name === 'apply_product_vat') syncInvoiceCustomVatUi();
    });
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!validateInvoiceUploadMeta()) {
            return;
        }
        var hid = document.getElementById('invoiceSupplierId');
        if (!hid || !hid.value) {
            if (typeof showAlert === 'function') {
                showAlert('Seleccione un proveedor de la lista (o cree uno con + Nuevo)', 'warning');
            }
            return;
        }
        submitInvoiceUploadAjax(form);
    });
})();

/** Lectura de factura por AJAX (timeout largo para IA/PDF) + abrir revisión. */
function submitInvoiceUploadAjax(form) {
    if (!form || form.dataset.submitting === '1') return;
    form.dataset.submitting = '1';

    var footer = form.querySelector('.invoice-shell-footer');
    var busy = footer ? footer.querySelector('.inv-upload-busy') : null;
    if (footer && !busy) {
        busy = document.createElement('div');
        busy.className = 'inv-upload-busy';
        busy.style.cssText = 'flex:1 1 100%;font-size:13px;color:var(--color-text-secondary);margin:4px 0 0;';
        footer.appendChild(busy);
    }
    if (busy) {
        busy.style.color = 'var(--color-text-secondary)';
        busy.style.fontWeight = '500';
        busy.textContent = 'Leyendo factura… con IA puede tardar 1–2 min. No cierre la ventana.';
    }

    var buttons = form.querySelectorAll('button');
    buttons.forEach(function(b) { b.disabled = true; });
    var submitBtn = form.querySelector('button[type="submit"]');
    var prevLabel = submitBtn ? submitBtn.textContent : '';
    if (submitBtn) submitBtn.textContent = 'Leyendo…';

    if (window.SeriCsrf && typeof SeriCsrf.ensureOnForm === 'function') {
        SeriCsrf.ensureOnForm(form);
    }
    var csrfNow = (window.SeriCsrf && SeriCsrf.get) ? SeriCsrf.get() : '';
    var fd = new FormData(form);
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var timer = ctrl ? setTimeout(function() { try { ctrl.abort(); } catch (e) {} }, 180000) : null;

    fetch(form.action, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        signal: ctrl ? ctrl.signal : undefined,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfNow || ''
        }
    })
    .then(function(r) {
        return r.text().then(function(text) {
            var data = null;
            try { data = JSON.parse(text); } catch (e) { data = null; }
            if (!r.ok) {
                var msg = (data && data.message) ? data.message : ('Error del servidor (HTTP ' + r.status + ')');
                if (!data && text) {
                    var plain = String(text).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 180);
                    if (plain) {
                        msg += ' — ' + plain;
                    } else if (r.status === 500 || r.status === 502 || r.status === 504) {
                        msg += '. Suele ser timeout/memoria del hosting con PDF+IA; pruebe foto JPG/PNG o CSV.';
                    }
                }
                throw new Error(msg);
            }
            if (!data) {
                throw new Error('El servidor no devolvió JSON. Si usa IA, puede ser timeout del hosting; pruebe foto JPG o CSV.');
            }
            return data;
        });
    })
    .then(function(d) {
        if (!d.success) {
            throw new Error(d.message || 'No se pudo leer la factura');
        }
        if (typeof closeInvoiceUpload === 'function') closeInvoiceUpload();
        if (typeof showAlert === 'function') {
            showAlert(d.message || 'Factura leída', d.items_count > 0 ? 'success' : 'warning');
        }
        if (d.import_id) {
            openInvoiceReview(d.import_id);
        }
    })
    .catch(function(err) {
        var msg = (err && err.name === 'AbortError')
            ? 'Tiempo agotado al leer la factura (IA/PDF). Pruebe foto JPG/PNG o CSV/Excel.'
            : ((err && err.message) ? err.message : 'Error de conexión');
        if (typeof showAlert === 'function') showAlert(msg, 'error');
        if (busy) {
            busy.style.color = '#b45309';
            busy.style.fontWeight = '600';
            busy.textContent = msg;
        }
    })
    .finally(function() {
        if (timer) clearTimeout(timer);
        form.dataset.submitting = '0';
        buttons.forEach(function(b) { b.disabled = false; });
        if (submitBtn) submitBtn.textContent = prevLabel || 'Leer factura';
    });
}

/** Crea un borrador de factura vacío (sin PDF/foto) y abre la revisión para agregar productos a mano. */
function startManualInvoiceDraft() {
    var form = document.getElementById('invoiceUploadForm');
    var hid = document.getElementById('invoiceSupplierId');
    if (!form) return;
    if (!hid || !hid.value) {
        if (typeof showAlert === 'function') {
            showAlert('Seleccione un proveedor de la lista (o cree uno con + Nuevo)', 'warning');
        }
        var search = document.getElementById('invoiceSupplierSearch');
        if (search) search.focus();
        return;
    }
    if (!validateInvoiceUploadMeta()) return;
    var fd = new FormData(form);
    fd.delete('invoice_file');
    fd.set('pasted_text', '');
    fd.set('use_ai', '');
    fd.delete('use_ai');

    var btn = form.querySelector('button[onclick="startManualInvoiceDraft()"]');
    if (btn) { btn.disabled = true; btn.textContent = 'Preparando…'; }

    fetch(form.action, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d || !d.success || !d.import_id) {
            throw new Error((d && d.message) || 'No se pudo crear el borrador');
        }
        closeInvoiceUpload();
        if (typeof showAlert === 'function') {
            showAlert(d.message || 'Borrador listo: agregue productos', 'success');
        }
        openInvoiceReview(d.import_id);
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') showAlert(err.message || 'Error', 'error');
    })
    .finally(function() {
        if (btn) { btn.disabled = false; btn.textContent = 'Continuar sin archivo'; }
    });
}

function openQuickSupplierModal(target) {
    window._quickSupplierTarget = target || 'upload';
    var form = document.getElementById('quickSupplierForm');
    if (form) form.reset();
    var modal = document.getElementById('quickSupplierModal');
    if (!modal) return;
    // Por encima de cargar factura y de la revisión (ambos z-index 11000 en CSS).
    if (modal.parentNode !== document.body) {
        document.body.appendChild(modal);
    }
    modal.style.zIndex = '12000';
    modal.style.display = 'flex';
    setTimeout(function() {
        var n = document.getElementById('qsName');
        if (n) n.focus();
    }, 50);
}
function closeQuickSupplierModal() {
    document.getElementById('quickSupplierModal').style.display = 'none';
}

function submitQuickSupplier(e) {
    e.preventDefault();
    var form = document.getElementById('quickSupplierForm');
    var btn = document.getElementById('qsSubmitBtn');
    if (!form) return false;
    var fd = new FormData(form);
    if (btn) { btn.disabled = true; btn.textContent = 'Guardando…'; }
    fetch(window.poQuickSupplierUrl, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d || !d.success || !d.supplier) {
            throw new Error((d && d.message) || 'No se pudo crear el proveedor');
        }
        upsertPoSupplier(d.supplier);
        var target = window._quickSupplierTarget || 'upload';
        if (target === 'review') {
            setSupplierCombobox('reviewSupplierId', 'reviewSupplierSearch', d.supplier.id);
            refreshReviewOpenOrders(d.supplier.id);
        } else {
            setSupplierCombobox('invoiceSupplierId', 'invoiceSupplierSearch', d.supplier.id);
            loadUploadOpenOrders(d.supplier.id);
        }
        closeQuickSupplierModal();
        if (typeof showAlert === 'function') {
            showAlert(d.message || 'Proveedor listo', 'success');
        }
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') showAlert(err.message || 'Error', 'error');
    })
    .finally(function() {
        if (btn) { btn.disabled = false; btn.textContent = 'Guardar y seleccionar'; }
    });
    return false;
}

function poMoney(v) {
    var c = window.poCurrency || { symbol: '$', decimals: 0, decimal: ',', thousands: '.' };
    var n = parseFloat(v);
    if (!isFinite(n)) n = 0;
    var formatted;
    if (window.SeriMoney && typeof SeriMoney.format === 'function') {
        formatted = SeriMoney.format(n, {
            decimals: c.decimals,
            decimal: c.decimal || ',',
            thousands: c.thousands || '.'
        });
    } else {
        var fixed = Math.abs(n).toFixed(c.decimals);
        var parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.thousands || '.');
        formatted = (n < 0 ? '-' : '') + (c.decimals > 0
            ? parts[0] + (c.decimal || ',') + parts[1]
            : parts[0]);
    }
    return (c.symbol || '$') + ' ' + formatted;
}

function supplierOptionsHtml(selected) {
    var h = '<option value="">Seleccione…</option>';
    (window.poSuppliers || []).forEach(function(s) {
        h += '<option value="' + s.id + '"' + (String(selected) === String(s.id) ? ' selected' : '') + '>' + esc(s.name) + '</option>';
    });
    return h;
}

document.addEventListener('DOMContentLoaded', function() {
    bindSupplierCombobox('invoiceSupplierCombobox', 'invoiceSupplierId', 'invoiceSupplierSearch', 'invoiceSupplierList');
    var uploadForm = document.getElementById('invoiceUploadForm');
    if (uploadForm && uploadForm.dataset.supplierValidateBound !== '1') {
        uploadForm.dataset.supplierValidateBound = '1';
        uploadForm.addEventListener('submit', function(ev) {
            var hid = document.getElementById('invoiceSupplierId');
            if (!hid || !hid.value) {
                ev.preventDefault();
                if (typeof showAlert === 'function') {
                    showAlert('Seleccione un proveedor de la lista (o cree uno con + Nuevo)', 'warning');
                }
                var search = document.getElementById('invoiceSupplierSearch');
                if (search) search.focus();
                return false;
            }
        });
    }
});

function openInvoiceReview(importId, triggerBtn) {
    var modal = document.getElementById('invoiceReviewModal');
    var body = document.getElementById('invoiceReviewBody');
    if (modal && body) {
        body.innerHTML = '<div class="inv-review-loading" style="padding:28px 16px;text-align:center;">'
            + '<p style="margin:0 0 8px;font-weight:600;">Cargando factura…</p>'
            + '<p style="margin:0;font-size:13px;color:var(--color-text-secondary);">Un momento, preparando líneas y productos.</p>'
            + '</div>';
        document.getElementById('irImportId').value = String(importId || '');
        modal.style.display = 'flex';
        poSyncInvoiceModalScrollLock();
    }
    if (triggerBtn) {
        triggerBtn.disabled = true;
        triggerBtn.dataset.prevLabel = triggerBtn.textContent;
        triggerBtn.textContent = 'Cargando…';
    }

    fetch(window.poInvoicePreviewUrl + '&id=' + importId, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d.success) {
            if (modal) modal.style.display = 'none';
            poSyncInvoiceModalScrollLock();
            return showAlert(d.message || 'No se pudo cargar la factura', 'error');
        }
        window._invoiceReviewOpenOrders = d.open_orders || [];
        window._invoiceOrderMatch = d.order_match || null;
        // Pintar en el siguiente tick para no congelar el click.
        setTimeout(function() {
            renderInvoiceReview(d.import, d.items || []);
            var search = document.getElementById('irProductSearch');
            if (search && !(d.items || []).length) search.focus();
            if (d.import && d.import.linked_order_id && !(d.items || []).length) {
                linkInvoiceToOrder(d.import.linked_order_id);
            }
        }, 0);
    })
    .catch(function() {
        if (modal) modal.style.display = 'none';
        poSyncInvoiceModalScrollLock();
        showAlert('No se pudo cargar la factura', 'error');
    })
    .finally(function() {
        if (triggerBtn) {
            triggerBtn.disabled = false;
            triggerBtn.textContent = triggerBtn.dataset.prevLabel || 'Revisar';
        }
    });
}

function renderInvoiceReview(imp, items) {
    document.getElementById('irImportId').value = imp.id;
    window._invoiceReviewImportId = imp.id;
    window._invoiceReviewItems = items || [];

    var tip = function(t) {
        return ' <span class="field-tip" data-tip="' + esc(t) + '" tabindex="0">?</span>';
    };
    var docKind = String(imp.document_kind || '');
    var docLabels = { electronic: 'F. Electrónica', standard: 'F. Normal', remission: 'Remisión' };
    var docLabel = docLabels[docKind] || 'Documento';
    var applyVatMode = parseInt(imp.apply_product_vat, 10);
    if (isNaN(applyVatMode)) applyVatMode = 0;
    var isCustomVat = docKind === 'standard' && applyVatMode === 2;
    var taxLocked = docKind === 'remission' || docKind === 'electronic' || isCustomVat;
    var defaultTax = (window.poDefaultTaxRate != null ? parseFloat(window.poDefaultTaxRate) : 0) || 0;
    window._invoiceReviewCustomVat = isCustomVat;
    window._invoiceReviewTaxOverride = isCustomVat
        ? (parseFloat(imp.tax_override_amount) || parseFloat(imp.tax_total) || 0)
        : 0;

    var h = '';
    if (docKind) {
        h += '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 12px;">' +
             '<span class="badge" style="background:var(--dmb-EEF2FF, #EEF2FF);color:var(--dmc-3730A3, #3730A3);padding:4px 10px;border-radius:999px;font-weight:600;">' +
             esc(docLabel) + '</span>';
        if (docKind === 'electronic') {
            h += '<small style="color:var(--color-text-secondary);">IVA (' + defaultTax + '%) incluido en el costo unitario / precio de compra.</small>';
        } else if (docKind === 'remission') {
            h += '<small style="color:var(--color-text-secondary);">Remisión: productos exentos (IVA 0%).</small>';
        } else if (docKind === 'standard' && isCustomVat) {
            /* Barra compacta de IVA $ a la derecha; sin texto largo. */
        } else if (docKind === 'standard') {
            h += '<small style="color:var(--color-text-secondary);">F. Normal: ajuste IVA por producto. ' +
                 (applyVatMode === 1
                    ? 'Preferencia inicial: con IVA.'
                    : 'Preferencia inicial: sin IVA.') +
                 '</small>';
            h += '<span id="reviewVatBulkBtns" style="margin-left:auto;display:flex;gap:6px;flex-wrap:wrap;">' +
                 '<button type="button" class="btn btn-sm btn-secondary" onclick="bulkInvoiceLineTax(' + defaultTax + ')">IVA ' + defaultTax + '% a todos</button>' +
                 '<button type="button" class="btn btn-sm btn-secondary" onclick="enableInvoiceReviewCustomVat()" title="Indicar el IVA exacto impreso en la factura (se prorratea a las líneas)">IVA personalizado ($)</button>' +
                 '<button type="button" class="btn btn-sm btn-secondary" onclick="bulkInvoiceLineTax(0)" title="Dejar todas las líneas sin IVA (%)">Exento 0%</button>' +
                 '</span>';
        }
        h += '<input type="hidden" name="apply_product_vat" id="reviewApplyProductVat" value="' +
             (isCustomVat ? '2' : String(applyVatMode)) + '">';
        h += '<div id="reviewCustomVatPanel" style="margin-left:auto;">';
        if (isCustomVat) {
            var ovFmt = window._invoiceReviewTaxOverride > 0
                ? window._invoiceReviewTaxOverride
                : (parseFloat(imp.tax_override_amount) || 0);
            h += buildInvoiceReviewCustomVatHtml(ovFmt, tip);
        }
        h += '</div>';
        h += '</div>';
    } else {
        h += '<input type="hidden" name="apply_product_vat" id="reviewApplyProductVat" value="' +
             String(applyVatMode) + '">';
        h += '<div id="reviewCustomVatPanel"></div>';
    }

    var metaSummary = [];
    if (imp.supplier_name) metaSummary.push(esc(imp.supplier_name));
    if (imp.invoice_number) metaSummary.push('N.º ' + esc(imp.invoice_number));
    if (imp.linked_order_id) metaSummary.push('con OC');
    var metaOpen = !imp.supplier_id || (window.innerHeight > 900 && window.innerWidth > 1440);
    h += '<details class="inv-review-meta"' + (metaOpen ? ' open' : '') + '>' +
         '<summary><span class="inv-review-meta__title">Datos de la factura y pago</span>' +
         '<span class="inv-review-meta__hint">' +
         (metaSummary.length ? metaSummary.join(' · ') + ' — ' : '') +
         'proveedor, OC, fechas, descuentos, forma de pago y nota</span></summary>';
    h += '<div class="inv-review-meta__grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:14px;">';
    h += '<div class="form-group" style="margin:0;grid-column:1/-1;"><label>Proveedor *' + tip('Proveedor de la factura. Debe coincidir para casar códigos y CxP.') + '</label>' +
         '<div class="customer-combobox invoice-supplier-combobox" id="reviewSupplierCombobox">' +
         '<input type="hidden" name="supplier_id" id="reviewSupplierId" value="' + esc(imp.supplier_id || '') + '" required>' +
         '<div style="display:flex;gap:8px;align-items:stretch;">' +
         '<input type="search" id="reviewSupplierSearch" class="form-control" autocomplete="off" placeholder="Buscar proveedor…" style="flex:1;">' +
         '<button type="button" class="btn btn-secondary" style="white-space:nowrap;" onclick="openQuickSupplierModal(\'review\')">+ Nuevo</button>' +
         '</div><ul class="combobox-list" id="reviewSupplierList" hidden></ul></div></div>';
    h += '<div class="form-group" style="margin:0;grid-column:1/-1;"><label>Cruce con OC' + tip('Al elegir una OC abierta se cruzan cantidades y costos con la factura. Si la factura es parcial, use «Recepción parcial» para dejar la OC abierta con lo pendiente.') + '</label>' +
         '<select name="linked_order_id" id="reviewLinkedOrderId" class="form-control">' +
         openOrdersOptionsHtml(imp.linked_order_id || '') +
         '</select>' +
         '<small style="color:var(--color-text-secondary);display:block;margin-top:4px;">Revise el resumen de cruce abajo antes de ingresar al inventario.</small></div>';
    h += renderOrderMatchPanel(window._invoiceOrderMatch);
    h += renderOcDispositionPanel(imp.linked_order_id || '', window._invoiceOrderMatch);
    h += '<div class="form-group" style="margin:0;"><label>N.º factura' + tip('Consecutivo del proveedor. Identifica el documento en Facturas y PDF.') + '</label>' +
         '<input type="text" name="invoice_number" class="form-control" maxlength="80" value="' + esc(imp.invoice_number || '') + '"></div>';
    // Legado: si no hay invoice_due_date, el impreso estaba en due_date (campo que ahora es CxP).
    var reviewInvDue = poIsoDate(imp.invoice_due_date) || poIsoDate(imp.due_date) || '';
    var reviewCxpDue = reviewInvDue; // sin días de plazo → CxP = vence factura (poBindDueCalc recalcula si hay días)
    h += '<div class="form-group" style="margin:0;"><label>Fecha factura' + tip('Fecha impresa en la factura del proveedor.') + '</label>' +
         '<input type="date" name="invoice_date" id="reviewInvoiceDate" class="form-control" value="' + esc(poIsoDate(imp.invoice_date)) + '"></div>';
    h += '<div class="form-group" style="margin:0;"><label>Vence en factura' + tip('Fecha de vencimiento impresa en la factura del proveedor (referencia). No mueve el semáforo CxP.') + '</label>' +
         '<input type="date" name="invoice_due_date" id="reviewInvoiceDueDate" class="form-control" value="' + esc(reviewInvDue) + '"></div>';
    h += '<div class="form-group" style="margin:0;"><label>Días de plazo' + tip('Días desde la recepción en bodega para calcular Vence pago (CxP). Si está vacío, CxP = Vence en factura.') + '</label>' +
         '<input type="number" name="payment_term_days" id="reviewPaymentTermDays" class="form-control" min="0" max="3650" step="1" placeholder="Ej: 30"></div>';
    h += '<div class="form-group" style="margin:0;"><label>Vence pago (CxP)' + tip('Fecha operativa: bodega + días de plazo. Sin plazo = igual a Vence en factura. Alimenta alertas de vencidas / por vencer.') + '</label>' +
         '<input type="date" name="due_date" id="reviewDueDate" class="form-control" value="' + esc(reviewCxpDue) + '"></div>';
    h += '<div class="form-group" style="margin:0;"><label>Recepción de bodega *' + tip('Fecha real de ingreso a inventario y del asiento contable. No puede ser anterior a la fecha de factura.') + '</label>' +
         '<input type="date" name="warehouse_date" id="reviewWarehouseDate" class="form-control" value="' + esc(poDefaultWarehouseDate(imp)) + '" required></div>';
    h += '<input type="hidden" name="early_payment_discount_pct" value="0">';
    var comPctRaw = parseFloat(String(imp.commercial_discount_pct != null ? imp.commercial_discount_pct : '').toString().replace(',', '.')) || 0;
    var comPctVal = Math.max(0, Math.min(100, Math.round(comPctRaw * 100) / 100));
    var netAdjRaw = parseFloat(imp.net_adjustment != null && imp.net_adjustment !== '' ? imp.net_adjustment : 0) || 0;
    h += '<div class="form-group" style="margin:0;grid-column:1/-1;">' +
         '<div class="po-com-adj-row">' +
         '<div class="po-com-adj-row__disc">' +
         '<label>Desc. comercial' + tip('Descuento general sobre el subtotal (antes de IVA). Indique % con hasta 2 decimales (0–100) o monto $; si hay monto, manda el $.') + '</label>' +
         '<div class="po-com-disc-fields">' +
         '<div class="po-pct-wrap">' +
         '<input type="number" step="0.01" min="0" max="100" inputmode="decimal" name="commercial_discount_pct" class="form-control" value="' +
         comPctVal +
         '" placeholder="0" title="Porcentaje con hasta 2 decimales" oninput="poClampCommercialPct(this);recalcInvoiceReviewTotals()">' +
         '<span class="po-pct-affix">%</span></div>' +
         '<input type="text" inputmode="decimal" name="commercial_discount_amount" class="form-control money-input" data-money="1" value="' +
         esc(window.SeriMoney
            ? SeriMoney.format(imp.commercial_discount_amount != null && imp.commercial_discount_amount !== '' ? imp.commercial_discount_amount : 0)
            : (imp.commercial_discount_amount != null && imp.commercial_discount_amount !== '' ? imp.commercial_discount_amount : '0')) +
         '" placeholder="$ monto" oninput="recalcInvoiceReviewTotals()" autocomplete="off">' +
         '</div></div>' +
         '<div class="po-com-adj-row__adj">' +
         '<label>Ajuste neto (±)' +
         tip('Sume o reste centavos para igualar el valor impreso del proveedor (ej. -2,44). Digite la coma libremente; no se autocompleta. Afecta CxP y el asiento.') +
         '</label>' +
         '<input type="text" inputmode="decimal" name="net_adjustment" id="reviewNetAdjustment" class="form-control po-net-adj-input" data-money="0" value="' +
         esc(formatNetAdjDisplay(netAdjRaw)) +
         '" placeholder="-2,44" oninput="onReviewNetAdjInput()" autocomplete="off" title="Positivo suma; negativo resta">' +
         '</div>' +
         '<div class="po-com-adj-row__target">' +
         '<label>O coloca el neto final' +
         tip('Escriba el valor neto impreso de la factura del proveedor. El sistema calcula solo el ajuste (±) necesario (resta o suma).') +
         '</label>' +
         '<input type="text" inputmode="decimal" id="reviewTargetNet" class="form-control po-net-target-input" data-money="0" value="" placeholder="1400308" autocomplete="off" title="Valor neto esperado de la factura" oninput="onReviewTargetNetInput()">' +
         '</div></div></div>';
    h += '<div class="form-group" style="margin:0;"><label>Forma de pago' + tip('Crédito = CxP. Efectivo: elija cajón u otro origen. Transferencia/tarjeta = bancos.') + '</label><select name="payment_mode" id="reviewPaymentMode" class="form-control" onchange="syncInvoiceCashSourceUi(\'review\')">';
    [['payable','Crédito (CxP)'],['cash','Efectivo'],['transfer','Transferencia'],['card','Tarjeta']].forEach(function(o) {
        h += '<option value="' + o[0] + '"' + (imp.payment_mode === o[0] ? ' selected' : '') + '>' + o[1] + '</option>';
    });
    h += '</select></div>';
    var cashDrawerSel = String(imp.cash_from_drawer) === '0' ? false : (String(imp.cash_from_drawer) === '1');
    var cashOtherSel = String(imp.cash_from_drawer) === '0';
    var cashChosen = cashDrawerSel || cashOtherSel;
    h += '<div id="reviewCashSourceWrap" class="form-group" style="margin:0;grid-column:1/-1;display:' + (imp.payment_mode === 'cash' ? '' : 'none') + ';border-radius:10px;">' +
         '<label>Origen del efectivo *' + tip('Caja: descuenta el cajón. Otro: no toca la caja; asiento a bancos (111005).') + '</label>' +
         '<div style="display:flex;flex-wrap:wrap;gap:14px;margin:6px 0 8px;">' +
         '<label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">' +
         '<input type="radio" name="cash_source" id="reviewCashDrawer" value="drawer"' + (cashDrawerSel ? ' checked' : '') + ' onchange="syncInvoiceCashSourceUi(\'review\')"> Caja (descuenta del cajón)</label>' +
         '<label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">' +
         '<input type="radio" name="cash_source" id="reviewCashOther" value="other"' + (cashOtherSel ? ' checked' : '') + ' onchange="syncInvoiceCashSourceUi(\'review\')"> Otro (no descuenta de caja)</label>' +
         '</div>' +
         '<p id="reviewCashOriginWarn" style="display:' + (imp.payment_mode === 'cash' && !cashChosen ? '' : 'none') + ';font-size:12.5px;font-weight:600;color:var(--dmc-B45309, #B45309);margin:0 0 8px;">Elija el origen del efectivo: de este dato depende el saldo del cajón.</p>' +
         '<div id="reviewCashOtherWrap" style="display:' + (cashOtherSel ? '' : 'none') + ';">' +
         '<label for="reviewCashSourceNote">¿De dónde salió el efectivo? *</label>' +
         '<textarea name="cash_source_note" id="reviewCashSourceNote" class="form-control" rows="2" maxlength="255" placeholder="Ej: caja fuerte, retiro bancario…">' +
         esc(imp.cash_source_note || '') + '</textarea></div></div>';
    h += '<div class="form-group" style="margin:0;grid-column:1/-1;"><label>Nota / observación' +
         tip('Queda guardada en el Detalle de compra y en el historial de movimientos (trazabilidad).') + '</label>' +
         '<textarea name="review_notes" id="reviewNotes" class="form-control" rows="2" maxlength="2000" ' +
         'placeholder="Ej. mercancía incompleta, acuerdo de precio, pendiente de revisión…">' +
         esc(imp.review_notes || '') + '</textarea>' +
         '<small style="color:var(--color-text-secondary);display:block;margin-top:4px;">Opcional. Se verá al abrir «Ver» en Facturas / compras.</small></div>';
    h += '</div></details>';

    if (imp.parse_notes) {
        h += '<p style="font-size:12px;color:var(--color-text-secondary);margin:0 0 10px;">Lectura: ' + esc(imp.parse_notes) + '</p>';
    }

    h += '<div class="card" style="margin:0 0 14px;padding:12px;border:1px solid var(--color-border, #e5e7eb);border-radius:8px;">' +
         '<label style="font-weight:600;display:block;margin-bottom:8px;">Agregar producto del catálogo (nombre / SKU / EAN o escáner)' +
         tip('Busque o escanee productos existentes. Si no existe, cree uno nuevo sin salir de aquí. El mismo SKU puede ir en dos filas: una normal y otra de bonificación ($0).') + '</label>' +
         '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">' +
         '<input type="search" id="irProductSearch" class="form-control" placeholder="Buscar o escanear…" style="flex:1;min-width:220px;" autocomplete="off">' +
         '<input type="number" id="irProductQty" class="form-control" value="1" min="1" step="1" inputmode="numeric" style="width:90px;" title="Cantidad a agregar (enteros)">' +
         '<label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;white-space:nowrap;cursor:pointer;" title="Agrega el mismo producto en fila aparte con costo $0 (no diluye el promedio de inventario)">' +
         '<input type="checkbox" id="irProductAsBonus" value="1"> Bonificación ($0)</label>' +
         '<button type="button" class="btn btn-primary" onclick="addInvoiceManualFromSearch()">Agregar</button>' +
         '<button type="button" class="btn btn-secondary" onclick="openQuickProductModal()" title="Crear producto nuevo en inventario y agregarlo a esta factura">+ Nuevo producto</button>' +
         '</div>' +
         '<ul class="combobox-list" id="irProductList" hidden style="position:relative;max-height:200px;overflow:auto;margin-top:6px;"></ul>' +
         '<small style="color:var(--color-text-secondary);">' +
         ((items && items.length)
            ? 'Además de lo leído del archivo, puede completar líneas a mano. Mismo SKU: use «Bonificación ($0)» o el botón +Bonif. en la fila para separar normal y regalo.'
            : 'Borrador vacío: agregue productos existentes o cree uno nuevo. Para regalo del mismo SKU marque «Bonificación ($0)».') +
         '</small>' +
         '</div>';

    var nuevos = items.filter(function(i) { return !i.matched_product_id && i.row_action !== 'skip'; }).length;
    if (nuevos > 0) {
        h += '<p style="font-size:13px;color:#F59E0B;font-weight:600;margin:0 0 10px;">' +
             nuevos + ' línea(s) sin producto en el catálogo: se crearán como productos nuevos si no las asocia.</p>';
    }
    var sinMonto = items.filter(function(i) {
        return i.row_action !== 'skip' && (!(parseFloat(i.quantity) > 0));
    }).length;
    if (sinMonto > 0) {
        h += '<p style="font-size:13px;color:var(--dmc-DC2626, #DC2626);font-weight:600;margin:0 0 10px;">' +
             sinMonto + ' línea(s) con cantidad en 0. Complete Cant. antes de confirmar (marcadas en rojo).</p>';
    }
    var bonifCount = items.filter(function(i) {
        if (i.row_action === 'skip') return false;
        var q = parseFloat(i.quantity) || 0;
        var c = parseFloat(i.unit_cost) || 0;
        var t = parseFloat(i.line_total) || 0;
        return q > 0 && c <= 0 && t <= 0;
    }).length;
    if (bonifCount > 0) {
        h += '<p style="font-size:13px;color:var(--dmc-047857, #047857);font-weight:600;margin:0 0 10px;">' +
             bonifCount + ' línea(s) de bonificación/regalo: en la factura quedan a $0; en inventario conservan el costo (no diluyen el promedio).</p>';
    }

    h += '<div class="inv-review-toolbar">' +
         '<div class="inv-review-legend">' +
         '<span><i style="background:rgba(16,185,129,0.35);border-color:#10B981;"></i> Factura</span>' +
         '<span><i style="background:rgba(245,158,11,0.4);border-color:#F59E0B;"></i> Desde OC (Omitir = queda pendiente en la OC)</span>' +
         '<span><i style="background:rgba(100,116,139,0.22);border-color:#64748B;"></i> Omitir inventario (se factura, no entra a stock)</span>' +
         '<span><i style="background:rgba(59,130,246,0.2);border-color:#3B82F6;"></i> Bonificación ($0)</span>' +
         '<span><i style="background:rgba(220,38,38,0.15);border-color:#DC2626;"></i> Cant. incompleta</span>' +
         '<span title="Costo factura: total, CxP y asiento. Costo inventario: precio de costo con el que queda el producto; vacío = automático (costo factura con descuento, + IVA en F. Normal).">' +
         '<b>Costo factura</b> = contabilidad · <b style="color:#7C3AED;">Costo inventario</b> = precio de costo del producto (vacío = automático)</span>' +
         '</div>' +
         '</div>';

    var thStyle = 'position:sticky;top:0;z-index:5;background:#1e3a8a!important;background-color:#1e3a8a!important;color:#fff!important;font-weight:600;font-size:13px;white-space:nowrap;';
    h += '<div class="table-container invoice-review-table-wrap"><table class="invoice-review-table"><thead><tr>' +
         '<th style="' + thStyle + '">Origen</th>' +
         '<th style="' + thStyle + '">#</th>' +
         '<th style="' + thStyle + '">Acción</th>' +
         '<th style="' + thStyle + '">Descripción</th>' +
         '<th style="' + thStyle + '" title="SKU / ID arriba · EAN abajo">SKU / EAN</th>' +
         '<th style="' + thStyle + '">Producto en catálogo</th>' +
         '<th style="' + thStyle + '">Cant.</th>' +
         '<th style="' + thStyle + '" title="Valor unitario de la factura del proveedor: define subtotal, IVA, total, CxP y asiento contable">Costo factura</th>' +
         '<th style="' + thStyle + '">IVA %</th>' +
         '<th style="' + thStyle + '">Dcto %</th>' +
         '<th style="' + thStyle + '" title="Lote arriba · Vencimiento abajo">Lote / Vence</th>' +
         '<th style="' + thStyle + '" title="Precio de costo con el que queda el producto en inventario (y valor de la entrada en kardex). Vacío = automático: costo factura con descuento, + IVA en F. Normal">Costo inventario</th>' +
         '<th style="' + thStyle + '" title="Precio de venta del catálogo (se autocompleta al emparejar). Margen % = (P. venta − costo) ÷ P. venta × 100.">P. venta</th>' +
         '<th style="' + thStyle + '">Total</th>' +
         '<th style="' + thStyle + '"></th>' +
         '</tr></thead><tbody>';

    var matchLabels = {
        ean: 'EAN exacto', ean_near: 'EAN casi igual (1 dígito)', supplier_sku: 'SKU proveedor (ayuda)', code: 'Código (ayuda)',
        name: 'Nombre exacto', name_similar: 'Nombre similar',
        manual: 'Manual', purchase_order: 'OC'
    };
    var vatInCost = docKind === 'electronic';

    h += '<tr data-meta-row="1"><td colspan="15" style="padding:8px 10px;background:rgba(148,163,184,.08);border-bottom:1px solid var(--color-border,#e5e7eb);">' +
         '<div id="invMarginSummary" style="font-size:13px;color:var(--color-text-secondary);">Revisando márgenes costo vs P. venta…</div>' +
         '</td></tr>';

    items.forEach(function(it, idx) {
        var base = 'items[' + it.id + ']';
        var qty = Math.max(0, Math.round(parseFloat(it.quantity) || 0));
        var cost = parseFloat(it.unit_cost) || 0;
        var total = parseFloat(it.line_total) || 0;
        var isBonus = qty > 0 && cost <= 0 && total <= 0;
        var bad = it.row_action !== 'skip' && qty <= 0;
        var fromOc = String(it.match_type || '') === 'purchase_order'
            || /^Desde OC\b/i.test(String(it.raw_line || ''));
        var billOnly = it.row_action === 'skip' && !fromOc;
        if (billOnly) { bad = false; isBonus = false; }
        var rowStyle = invoiceRowStyle(bad, isBonus, fromOc, billOnly);
        var lineTax = parseFloat(it.tax_rate) || 0;
        if (docKind === 'remission' || isCustomVat) lineTax = 0;
        if (docKind === 'electronic' && !(lineTax > 0)) lineTax = defaultTax;
        h += '<tr style="' + rowStyle + '" data-vat-in-cost="' + (vatInCost ? '1' : '0') + '" data-from-oc="' + (fromOc ? '1' : '0') + '"' +
             ' data-pid="' + (parseInt(it.matched_product_id, 10) || '') + '"' +
             ' data-match-type="' + esc(String(it.match_type || '')) + '"' +
             ' data-orig-pid="' + (parseInt(it.matched_product_id, 10) || '') + '"' +
             ' data-stock="' + (parseInt(it.matched_stock, 10) || 0) + '"' +
             ' data-cur-cost="' + (parseFloat(it.matched_purchase_price) || 0) + '">';
        h += '<td class="inv-origin" style="white-space:nowrap;font-size:12px;font-weight:600;color:' +
             invoiceOriginColor(bad, isBonus, fromOc, billOnly) + ';">' +
             invoiceOriginLabel(bad, isBonus, fromOc, billOnly) + '</td>';
        h += '<td class="inv-line-no" style="text-align:center;font-weight:700;color:var(--color-text-secondary);white-space:nowrap;">' +
             (idx + 1) + '</td>';
        h += '<td><select name="' + base + '[row_action]" class="form-control" style="min-width:118px;" title="' +
             (fromOc ? 'Omitir: la línea no está en la factura y queda pendiente en la OC'
                     : 'Omitir inventario: la línea se factura (total y CxP) pero no entra a stock ni crea producto') + '">' +
             '<option value="add_stock"' + (it.row_action === 'add_stock' ? ' selected' : '') + '>Ingresar</option>' +
             '<option value="create_product"' + (it.row_action === 'create_product' ? ' selected' : '') + '>Crear producto</option>' +
             '<option value="skip"' + (it.row_action === 'skip' ? ' selected' : '') + '>' +
             (fromOc ? 'Omitir (pendiente OC)' : 'Omitir inventario') + '</option>' +
             '</select>' +
             (!isBonus && it.matched_product_id
                ? '<button type="button" class="btn btn-sm btn-secondary" style="margin-top:4px;font-size:11px;padding:2px 8px;" ' +
                  'onclick="addInvoiceManualProduct(' + parseInt(it.matched_product_id, 10) + ',{asBonus:true})" ' +
                  'title="Agregar otra fila del mismo SKU como bonificación ($0)">+ Bonif.</button>'
                : '') +
             '</td>';
        h += '<td><input type="text" name="' + base + '[description]" class="form-control" style="min-width:190px;" value="' + esc(it.description || '') + '">' +
             (isBonus ? '<div class="inv-bonus-hint" style="font-size:11px;color:var(--dmc-1D4ED8, #1D4ED8);font-weight:600;">Bonificación: factura $0 · inventario conserva costo</div>' : '') +
             '</td>';
        h += '<td class="inv-stack inv-sku-ean">' +
             '<input type="text" name="' + base + '[supplier_sku]" class="form-control inv-sku" value="' + esc(it.supplier_sku || '') + '" placeholder="SKU / ID" title="SKU / ID proveedor">' +
             '<input type="text" name="' + base + '[barcode]" class="form-control inv-ean" value="' + esc(it.barcode || '') + '" placeholder="EAN" title="Código de barras / EAN">' +
             '</td>';
        h += '<td><select name="' + base + '[matched_product_id]" class="form-control" style="min-width:210px;">' + productOptionsHtml(it.matched_product_id || '') + '</select>' +
             (it.match_type && it.match_type !== 'none'
                ? '<div style="font-size:11px;color:var(--color-text-secondary);">Coincidencia: ' + esc(matchLabels[it.match_type] || it.match_type) + ' (' + (parseInt(it.confidence,10) || 0) + '%)</div>'
                : '<div style="font-size:11px;color:var(--color-text-secondary);">Sin coincidencia por EAN ni nombre: elija producto o cree uno nuevo</div>') +
             '</td>';
        h += '<td><input type="number" step="1" min="0" inputmode="numeric" name="' + base + '[quantity]" class="form-control inv-qty" style="min-width:80px;" value="' + qty + '"' + (bad ? ' required' : '') + ' title="Cantidad en enteros"></td>';
        h += '<td><input type="text" inputmode="decimal" name="' + base + '[unit_cost]" class="form-control money-input inv-cost" data-money="1" style="min-width:95px;" value="' + (window.SeriMoney ? SeriMoney.format(cost) : cost) + '"' +
             (vatInCost ? ' title="Costo factura con IVA incluido (total, CxP y contabilidad)"'
                : (isBonus ? ' title="Bonificación: $0 en factura; el inventario usa el costo del producto o de la línea pagada"'
                    : ' title="Costo unitario de la factura (total, CxP y contabilidad)"')) + '></td>';
        if (taxLocked) {
            h += '<td><input type="number" step="0.01" min="0" name="' + base + '[tax_rate]" class="form-control" style="min-width:70px;" value="' +
                 (isCustomVat ? '0' : lineTax) + '" readonly title="' +
                 (isCustomVat ? 'IVA personalizado a nivel factura (no por %)'
                    : (docKind === 'remission' ? 'Remisión: IVA 0%' : 'IVA incluido en el costo unitario')) + '"></td>';
        } else {
            h += '<td><input type="number" step="0.01" min="0" name="' + base + '[tax_rate]" class="form-control" style="min-width:70px;" value="' + lineTax + '" title="IVA del producto (editable)"></td>';
        }
        h += '<td><input type="text" inputmode="decimal" name="' + base + '[discount_pct]" class="form-control inv-disc" style="min-width:78px;" value="' + formatInvoiceDiscPct(it.discount_pct) + '" title="Descuento en % con decimales (ej. 14,30)" autocomplete="off"></td>';
        h += '<td class="inv-stack inv-lot-vence">' +
             '<input type="text" maxlength="60" name="' + base + '[lot_code]" class="form-control inv-lot" value="' + esc(it.lot_code || '') + '" placeholder="Lote" title="Lote">' +
             '<input type="date" name="' + base + '[expiry_date]" class="form-control inv-vence" value="' + (it.expiry_date || '') + '" title="Fecha de vencimiento">' +
             '</td>';
        var invCost = parseFloat(it.inventory_cost) || 0;
        h += '<td><input type="text" inputmode="decimal" name="' + base + '[inventory_cost]" class="form-control money-input inv-inv-cost" data-money="1" style="min-width:95px;" value="' +
             (invCost > 0 ? (window.SeriMoney ? SeriMoney.format(invCost) : invCost) : '') + '"' +
             (it.row_action === 'skip' ? ' disabled' : '') +
             ' title="Precio de costo con el que queda el producto. Vacío = automático: costo factura con descuento' +
             (vatInCost ? ' (IVA incluido)' : ' + IVA') + '. No cambia el total ni la contabilidad de la factura.">' +
             '<div class="inv-invcost-hint" style="font-size:11px;color:var(--color-text-secondary);"></div></td>';
        var saleVal = parseFloat(it.sale_price) || 0;
        if (saleVal <= 0.009) saleVal = parseFloat(it.matched_sale_price) || 0;
        h += '<td><input type="text" inputmode="decimal" name="' + base + '[sale_price]" class="form-control money-input inv-sale" data-money="1" style="min-width:95px;" value="' +
             (saleVal > 0.009 ? (window.SeriMoney ? SeriMoney.format(saleVal) : saleVal) : '') + '"' +
             (saleVal > 0.009 && (it.sale_price_from_catalog || !(parseFloat(it.sale_price) > 0.009)) ? ' data-from-catalog="1"' : '') +
             ' title="Precio de venta. Si hay producto emparejado y el archivo no trae PVP, se toma del catálogo.">' +
             '<div class="inv-margin-hint" style="font-size:11px;margin-top:2px;line-height:1.3;"></div></td>';
        h += '<td class="inv-line-total" style="white-space:nowrap;">' + poMoney(total) + '</td>';
        h += '<td style="white-space:nowrap;text-align:center;">' +
             '<button type="button" class="inv-del-btn" ' +
             'onclick="removeInvoiceReviewLine(' + parseInt(it.id, 10) + ')" ' +
             'title="Eliminar esta línea del borrador" aria-label="Eliminar línea">' +
             '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
             '<path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>' +
             '</svg></button></td>';
        h += '</tr>';
    });

    h += '</tbody></table></div>';
    h += '<p id="invLiveStatusNotes" style="margin:10px 0 0;font-size:12px;color:var(--color-text-secondary);">Cambios aplicados al instante</p>';
    h += '<div class="inv-review-foot" style="display:flex;justify-content:flex-end;gap:20px;margin-top:12px;font-weight:600;flex-wrap:wrap;">' +
         '<span>Total bruto: ' + poMoney(imp.subtotal) + '</span>' +
         '<span>Sub total: ' + poMoney(imp.subtotal) + '</span>' +
         '<span>IVA: ' + poMoney(imp.tax_total) + '</span>' +
         '<span><strong>Valor neto: ' + poMoney(imp.total) + '</strong></span></div>';

    document.getElementById('invoiceReviewBody').innerHTML = h;
    var reviewBody = document.getElementById('invoiceReviewBody');
    if (reviewBody) {
        delete reviewBody.dataset.productSelectsBound;
        delete reviewBody.dataset.totalsBound;
        reviewBody.dataset.docKind = docKind || '';
        reviewBody.dataset.vatInCost = vatInCost ? '1' : '0';
    }
    var reviewWrap = document.getElementById('reviewSupplierCombobox');
    if (reviewWrap) delete reviewWrap.dataset.ready;
    bindSupplierCombobox('reviewSupplierCombobox', 'reviewSupplierId', 'reviewSupplierSearch', 'reviewSupplierList');
    setSupplierCombobox('reviewSupplierId', 'reviewSupplierSearch', imp.supplier_id || '');
    bindInvoiceProductSearch();
    bindLinkedOrderSelect();
    bindInvoiceProductSelectsLazy();
    invPickerClose();
    bindInvoiceProductPicker();
    bindInvoiceLineTotals();
    enableInvoiceReviewColResize();
    bindInvoiceActiveRow();
    bindInvoiceMatchWarnings();
    window._invReviewNetDrive = 'adj';
    recalcInvoiceReviewTotals();
    if (Math.abs(netAdjRaw) > 0.009) {
        var tgtOpen = document.getElementById('reviewTargetNet');
        if (tgtOpen && window._invReviewLastPayable != null) {
            tgtOpen.value = formatTargetNetDisplay(window._invReviewLastPayable);
        }
    }
    if (window.SeriMoney && typeof SeriMoney.enhanceAll === 'function') {
        SeriMoney.enhanceAll(document.getElementById('invoiceReviewBody') || document);
    }
    var reviewWh = document.querySelector('#invoiceReviewForm input[name="warehouse_date"]');
    if (reviewWh) {
        reviewWh.onchange = function() { poRemember(reviewWh.value); };
    }
    poBindDueCalc('reviewWarehouseDate', 'reviewPaymentTermDays', 'reviewDueDate', 'reviewInvoiceDueDate', 'reviewInvoiceDate');
    syncInvoiceCashSourceUi('review');
    document.getElementById('invoiceReviewModal').style.display = 'flex';
    poSyncInvoiceModalScrollLock();
}

function bulkInvoiceLineTax(rate) {
    var body = document.getElementById('invoiceReviewBody');
    if (!body) return;
    if (window._invoiceReviewCustomVat) {
        if (typeof showAlert === 'function') {
            showAlert('Modo IVA personalizado activo: el monto exacto manda sobre el % por línea. Use «Volver a IVA por %» si necesita tasas.', 'info');
        }
        return;
    }
    rate = Math.max(0, parseFloat(rate) || 0);
    body.querySelectorAll('input[name$="[tax_rate]"]').forEach(function(inp) {
        if (inp.readOnly) return;
        inp.value = String(rate);
    });
    if (typeof recalcInvoiceReviewTotals === 'function') recalcInvoiceReviewTotals();
}

/** Barra compacta de IVA personalizado (monto exacto) en el modal de confirmación. */
function buildInvoiceReviewCustomVatHtml(amount, tipFn) {
    tipFn = tipFn || function(t) {
        return ' <span class="field-tip" data-tip="' + esc(t) + '" tabindex="0">?</span>';
    };
    var amt = Math.max(0, parseFloat(amount) || 0);
    return '<div class="inv-review-custom-vat" title="IVA impreso en la factura → 240802 (prorrateo por subtotal al confirmar)">' +
        '<label for="reviewTaxOverrideAmount">IVA $' +
        tipFn('Monto exacto de IVA de la factura. Se contabiliza en 240802 y se prorratea a las líneas al confirmar.') +
        '</label>' +
        '<input type="text" inputmode="decimal" name="tax_override_amount" id="reviewTaxOverrideAmount" class="form-control money-input" data-money="1" value="' +
        esc(window.SeriMoney ? SeriMoney.format(amt) : amt) +
        '" oninput="recalcInvoiceReviewTotals()" required autocomplete="off" placeholder="0,00">' +
        '<button type="button" class="btn btn-sm btn-primary" id="reviewCustomVatSaveBtn" onclick="saveInvoiceReviewCustomVat()">Guardar</button>' +
        '<button type="button" class="btn btn-sm btn-secondary" onclick="disableInvoiceReviewCustomVat()" title="Volver a editar IVA % por línea">Por %</button>' +
        '</div>';
}

/** Guarda el monto de IVA personalizado en el borrador de la importación. */
function saveInvoiceReviewCustomVat() {
    var ovEl = document.getElementById('reviewTaxOverrideAmount');
    var ov = ovEl ? invoiceParseMoneyVal(ovEl.value) : 0;
    if (!(ov >= 0.01)) {
        if (typeof showAlert === 'function') showAlert('Indique el IVA personalizado (monto mayor a 0)', 'warning');
        if (ovEl && ovEl.focus) ovEl.focus();
        return;
    }
    window._invoiceReviewCustomVat = true;
    window._invoiceReviewTaxOverride = ov;
    var modeEl = document.getElementById('reviewApplyProductVat');
    if (modeEl) modeEl.value = '2';

    var btn = document.getElementById('reviewCustomVatSaveBtn');
    var prev = btn ? btn.textContent : '';
    if (btn) {
        btn.disabled = true;
        btn.textContent = '…';
    }
    if (typeof recalcInvoiceReviewTotals === 'function') recalcInvoiceReviewTotals();

    persistInvoiceReviewDraft()
    .then(function(d) {
        if (typeof showAlert === 'function') {
            showAlert((d && d.message) ? d.message : 'IVA personalizado guardado', 'success');
        }
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') {
            showAlert(err.message || 'No se pudo guardar el IVA', 'error');
        }
    })
    .finally(function() {
        if (btn) {
            btn.disabled = false;
            btn.textContent = prev || 'Guardar';
        }
    });
}

/**
 * Activa IVA personalizado (monto exacto) desde el modal de confirmación.
 * Equivale a elegir «IVA personalizado» al cargar la factura.
 */
function enableInvoiceReviewCustomVat(presetAmount) {
    var body = document.getElementById('invoiceReviewBody');
    if (!body) return;

    window._invoiceReviewCustomVat = true;
    var prev = parseFloat(window._invoiceReviewTaxOverride) || 0;
    var amt = presetAmount != null ? Math.max(0, parseFloat(presetAmount) || 0) : prev;
    if (!(amt > 0)) {
        // Si había IVA por % en líneas, sugerir ese total como punto de partida.
        var suggested = 0;
        body.querySelectorAll('tbody tr').forEach(function(tr) {
            var qtyEl = tr.querySelector('input[name$="[quantity]"]');
            var costEl = tr.querySelector('input[name$="[unit_cost]"]');
            var discEl = tr.querySelector('input[name$="[discount_pct]"]');
            var taxEl = tr.querySelector('input[name$="[tax_rate]"]');
            var act = tr.querySelector('select[name$="[row_action]"]');
            if (act && act.value === 'skip' && tr.dataset.fromOc === '1') return;
            var qty = qtyEl ? invoiceParseQty(qtyEl.value) : 0;
            var cost = costEl ? invoiceParseMoneyVal(costEl.value) : 0;
            var disc = discEl ? Math.max(0, Math.min(100, invoiceParseQty(discEl.value))) : 0;
            var tax = taxEl ? invoiceParseQty(taxEl.value) : 0;
            var base = qty * cost * (1 - disc / 100);
            suggested += base * (tax / 100);
        });
        amt = Math.round(suggested * 100) / 100;
    }
    window._invoiceReviewTaxOverride = amt;

    var modeEl = document.getElementById('reviewApplyProductVat');
    if (modeEl) modeEl.value = '2';

    var panel = document.getElementById('reviewCustomVatPanel');
    if (panel) {
        panel.innerHTML = buildInvoiceReviewCustomVatHtml(amt);
        if (window.SeriMoney && typeof SeriMoney.enhanceAll === 'function') {
            SeriMoney.enhanceAll(panel);
        }
    }

    var bulk = document.getElementById('reviewVatBulkBtns');
    if (bulk) bulk.style.display = 'none';

    body.querySelectorAll('input[name$="[tax_rate]"]').forEach(function(inp) {
        inp.value = '0';
        inp.readOnly = true;
        inp.title = 'IVA personalizado a nivel factura (no por %)';
    });

    if (typeof recalcInvoiceReviewTotals === 'function') recalcInvoiceReviewTotals();

    var ovEl = document.getElementById('reviewTaxOverrideAmount');
    if (ovEl && ovEl.focus) {
        try { ovEl.focus(); ovEl.select && ovEl.select(); } catch (e) {}
    }
}

/** Vuelve al modo IVA por % en cada línea (F. Normal). */
function disableInvoiceReviewCustomVat() {
    var body = document.getElementById('invoiceReviewBody');
    if (!body) return;

    window._invoiceReviewCustomVat = false;
    window._invoiceReviewTaxOverride = 0;

    var modeEl = document.getElementById('reviewApplyProductVat');
    if (modeEl) modeEl.value = '1';

    var panel = document.getElementById('reviewCustomVatPanel');
    if (panel) panel.innerHTML = '';

    var bulk = document.getElementById('reviewVatBulkBtns');
    if (bulk) bulk.style.display = 'flex';

    var defaultTax = (window.poDefaultTaxRate != null ? parseFloat(window.poDefaultTaxRate) : 0) || 0;
    body.querySelectorAll('input[name$="[tax_rate]"]').forEach(function(inp) {
        inp.readOnly = false;
        inp.title = 'IVA del producto (editable)';
        if (!(parseFloat(inp.value) > 0) && defaultTax > 0) {
            inp.value = String(defaultTax);
        }
    });

    if (typeof recalcInvoiceReviewTotals === 'function') recalcInvoiceReviewTotals();
}

function openOrdersOptionsHtml(selected) {
    var h = '<option value="">Sin cruce (crear factura/OC nueva)</option>';
    (window._invoiceReviewOpenOrders || []).forEach(function(o) {
        var label = o.order_number + ' · ' + (o.supplier_name || 'Sin proveedor') +
            ' · ' + poMoney(o.total) +
            (o.item_count ? (' · ' + o.item_count + ' ítem(s)') : '') +
            (o.order_date ? (' · ' + o.order_date) : '');
        h += '<option value="' + o.id + '"' + (String(selected) === String(o.id) ? ' selected' : '') + '>' + esc(label) + '</option>';
    });
    return h;
}

function uploadOpenOrdersOptionsHtml(selected, orders) {
    var list = orders || [];
    if (!list.length) {
        return '<option value="">Sin OC abiertas para este proveedor</option>';
    }
    var h = '<option value="">Sin cruce (opcional)</option>';
    list.forEach(function(o) {
        var label = o.order_number + ' · ' + poMoney(o.total) +
            (o.item_count ? (' · ' + o.item_count + ' ítem(s)') : '') +
            (o.order_date ? (' · ' + o.order_date) : '');
        h += '<option value="' + o.id + '"' + (String(selected) === String(o.id) ? ' selected' : '') + '>' + esc(label) + '</option>';
    });
    return h;
}

function loadUploadOpenOrders(supplierId, selectedId) {
    var sel = document.getElementById('uploadLinkedOrderId');
    var hint = document.getElementById('uploadLinkedOrderHint');
    if (!sel) return;
    var sid = parseInt(supplierId || '0', 10) || 0;
    if (sid <= 0) {
        sel.innerHTML = '<option value="">Seleccione proveedor primero…</option>';
        sel.disabled = true;
        sel.value = '';
        if (hint) hint.textContent = 'Se listan OC en borrador u ordenadas del proveedor.';
        return;
    }
    sel.disabled = true;
    sel.innerHTML = '<option value="">Cargando OC…</option>';
    if (!window.poOpenOrdersMatchUrl) {
        sel.innerHTML = '<option value="">No disponible</option>';
        return;
    }
    fetch(window.poOpenOrdersMatchUrl + '&supplier_id=' + sid, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        var orders = (d && d.open_orders) ? d.open_orders : [];
        window._uploadOpenOrders = orders;
        sel.innerHTML = uploadOpenOrdersOptionsHtml(selectedId || '', orders);
        sel.disabled = false;
        if (hint) {
            hint.textContent = orders.length
                ? (orders.length + ' OC abierta(s). Al leer/continuar se cruzará con la factura.')
                : 'Este proveedor no tiene OC en borrador u ordenadas.';
        }
    })
    .catch(function() {
        sel.innerHTML = '<option value="">Error al cargar OC</option>';
        sel.disabled = false;
    });
}

function refreshReviewOpenOrders(supplierId) {
    var sid = parseInt(supplierId || '0', 10) || 0;
    if (!window.poOpenOrdersMatchUrl || sid <= 0) return;
    fetch(window.poOpenOrdersMatchUrl + '&supplier_id=' + sid, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        window._invoiceReviewOpenOrders = (d && d.open_orders) ? d.open_orders : [];
        var sel = document.getElementById('reviewLinkedOrderId');
        if (!sel) return;
        var cur = sel.value;
        sel.innerHTML = openOrdersOptionsHtml(cur);
        if (cur) sel.value = cur;
    })
    .catch(function() {});
}

function renderOrderMatchPanel(match) {
    if (!match || !match.order_id) {
        return '<div id="orderMatchPanel" style="margin:0 0 14px;padding:10px 12px;border:1px dashed var(--color-border,#e5e7eb);border-radius:8px;font-size:13px;color:var(--color-text-secondary);">' +
            'Sin cruce con OC. Puede seleccionar una arriba para comparar cantidades y costos antes de ingresar.</div>';
    }
    var ok = !!match.ok;
    var border = ok ? '#10B981' : '#F59E0B';
    var bg = ok ? 'rgba(16,185,129,.06)' : 'rgba(245,158,11,.08)';
    var h = '<div id="orderMatchPanel" style="margin:0 0 14px;padding:12px;border:1px solid ' + border + ';background:' + bg + ';border-radius:8px;">';
    h += '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:baseline;margin-bottom:8px;">';
    h += '<strong>Cruce con OC ' + esc(match.order_number || '') + '</strong>';
    h += '<span style="font-size:12px;">Factura ' + poMoney(match.invoice_total) +
         ' · OC ' + poMoney(match.order_total) +
         (Math.abs(match.total_delta || 0) > 0.009 ? (' · Δ ' + poMoney(match.total_delta)) : '') +
         '</span></div>';

    if (ok) {
        h += '<p style="margin:0;font-size:13px;color:var(--dmc-047857, #047857);font-weight:600;">Cruce OK: ' +
             (match.matched_count || 0) + ' producto(s) coinciden en cantidad y costo.</p>';
    } else {
        h += '<p style="margin:0 0 8px;font-size:13px;color:var(--dmc-B45309, #B45309);font-weight:600;">Revise diferencias antes de ingresar (' +
             (match.issue_count || 0) + ' hallazgo(s)).</p>';
        h += '<ul style="margin:0;padding-left:18px;font-size:12px;line-height:1.45;">';
        if (match.qty_diff_count > 0) {
            h += '<li><strong>' + match.qty_diff_count + '</strong> diferencia(s) de cantidad';
            (match.qty_diffs || []).slice(0, 6).forEach(function(r) {
                h += '<div style="color:var(--color-text-secondary);">' + esc(r.name) +
                     ': OC ' + r.oc_qty + ' → Factura ' + r.inv_qty +
                     ' (Δ ' + r.qty_delta + ')</div>';
            });
            h += '</li>';
        }
        if (match.price_diff_count > 0) {
            h += '<li><strong>' + match.price_diff_count + '</strong> diferencia(s) de costo';
            (match.price_diffs || []).slice(0, 6).forEach(function(r) {
                h += '<div style="color:var(--color-text-secondary);">' + esc(r.name) +
                     ': OC ' + poMoney(r.oc_cost) + ' → Factura ' + poMoney(r.inv_cost) + '</div>';
            });
            h += '</li>';
        }
        if (match.only_invoice_count > 0) {
            h += '<li style="background:rgba(16,185,129,0.12);padding:4px 6px;border-radius:4px;margin-bottom:4px;"><strong>' + match.only_invoice_count + '</strong> solo en factura (verde)';
            (match.only_invoice || []).slice(0, 5).forEach(function(r) {
                h += '<div style="color:var(--color-text-secondary);">' + esc(r.name) +
                     ' · ' + r.quantity + ' × ' + poMoney(r.unit_cost) + '</div>';
            });
            h += '</li>';
        }
        if (match.only_order_count > 0) {
            h += '<li style="background:rgba(245,158,11,0.18);padding:4px 6px;border-radius:4px;margin-bottom:4px;"><strong>' + match.only_order_count + '</strong> solo en OC (amarillo)';
            (match.only_order || []).slice(0, 5).forEach(function(r) {
                h += '<div style="color:var(--color-text-secondary);">' + esc(r.name) +
                     ' · ' + r.quantity + ' × ' + poMoney(r.unit_cost) + '</div>';
            });
            h += '</li>';
        }
        if (match.unmatched_invoice_count > 0) {
            h += '<li><strong>' + match.unmatched_invoice_count + '</strong> línea(s) de factura sin producto del catálogo</li>';
        }
        h += '</ul>';
    }
    h += '</div>';
    return h;
}

function renderOcDispositionPanel(linkedOrderId, match) {
    var hasLink = !!(linkedOrderId || (match && match.order_id));
    if (!hasLink) {
        return '<div id="ocDispositionPanel" style="display:none;"></div>';
    }
    var preferPartial = !!(match && (match.only_order_count > 0 || match.qty_diff_count > 0));
    var h = '<div id="ocDispositionPanel" class="form-group" style="margin:0 0 14px;grid-column:1/-1;padding:12px;border:1px solid var(--color-border,#e5e7eb);border-radius:8px;background:rgba(37,99,235,.04);">';
    h += '<label style="font-weight:600;display:block;margin-bottom:8px;">Qué hacer con la OC cruzada</label>';
    h += '<label style="display:flex;gap:8px;align-items:flex-start;margin:0 0 8px;font-weight:500;cursor:pointer;">' +
         '<input type="radio" name="oc_disposition" value="keep_open"' + (preferPartial ? ' checked' : '') + ' style="margin-top:3px;">' +
         '<span><strong>Recepción parcial</strong> — ingresar solo lo de esta factura y dejar la OC abierta con productos pendientes (se puede cruzar de nuevo).</span></label>';
    h += '<label style="display:flex;gap:8px;align-items:flex-start;margin:0;font-weight:500;cursor:pointer;">' +
         '<input type="radio" name="oc_disposition" value="close"' + (!preferPartial ? ' checked' : '') + ' style="margin-top:3px;">' +
         '<span><strong>Cerrar OC completa</strong> — esta factura cierra la OC (reemplaza ítems con lo facturado).</span></label>';
    if (preferPartial) {
        h += '<small style="display:block;margin-top:8px;color:var(--dmc-B45309, #B45309);">El cruce detectó productos/cantidades pendientes en la OC. Se recomienda recepción parcial.</small>';
    }
    h += '</div>';
    return h;
}

function confirmInvoiceReceive() {
    var form = document.getElementById('invoiceReviewForm');
    if (form) {
        form.querySelectorAll('details.inv-review-meta').forEach(function(d) { d.open = true; });
    }
    var wh = form ? form.querySelector('input[name="warehouse_date"]') : null;
    if (wh && !String(wh.value || '').trim()) {
        if (typeof showAlert === 'function') showAlert('Indique la fecha de recepción de bodega', 'warning');
        if (wh.focus) wh.focus();
        return false;
    }
    var invDateEl = form ? form.querySelector('input[name="invoice_date"]') : null;
    if (wh && invDateEl && !poEnsureWarehouseNotBeforeInvoice(invDateEl, wh)) {
        return false;
    }
    if (!assertInvoiceCashSource('review')) {
        return false;
    }
    // Recalcular CxP antes de enviar (bodega+días o = vence factura).
    poSyncDueDates(
        document.getElementById('reviewWarehouseDate'),
        document.getElementById('reviewPaymentTermDays'),
        document.getElementById('reviewDueDate'),
        document.getElementById('reviewInvoiceDueDate')
    );
    if (wh && wh.value) poRemember(wh.value);

    if (window._invoiceReviewCustomVat) {
        var ovEl = document.getElementById('reviewTaxOverrideAmount');
        var ov = ovEl ? invoiceParseMoneyVal(ovEl.value) : 0;
        if (!(ov >= 0.01)) {
            if (typeof showAlert === 'function') showAlert('Indique el IVA personalizado de la factura (monto mayor a 0)', 'warning');
            if (ovEl && ovEl.focus) ovEl.focus();
            return false;
        }
    }

    var match = window._invoiceOrderMatch;
    var disp = document.querySelector('input[name="oc_disposition"]:checked');
    var keepOpen = disp && disp.value === 'keep_open';
    var msg = '¿Ingresar estas líneas al inventario? Se creará/actualizará la OC y su asiento contable.';
    if (match && match.order_id) {
        msg = 'Cruce con OC ' + (match.order_number || '') + '.\n';
        if (keepOpen) {
            msg += 'Recepción parcial: se ingresa esta factura y la OC queda abierta con lo pendiente.\n';
        } else {
            msg += 'Se cerrará la OC completa con los datos de esta factura.\n';
        }
        if (match.ok) {
            msg += 'El cruce coincide. ¿Confirmar ingreso al inventario?';
        } else {
            msg += 'Hay ' + (match.issue_count || 0) + ' diferencia(s) (cantidades, costos o ítems).\n' +
                '¿Desea ingresar de todas formas con los datos de la factura?';
        }
    }
    var billOnlyCount = 0;
    document.querySelectorAll('#invoiceReviewBody tbody tr').forEach(function(tr) {
        var act = tr.querySelector('select[name$="[row_action]"]');
        if (act && act.value === 'skip' && tr.dataset.fromOc !== '1') billOnlyCount++;
    });
    if (billOnlyCount > 0) {
        msg += '\n\n' + billOnlyCount + ' línea(s) en «Omitir inventario»: se facturan (suman al total y a la CxP) '
            + 'pero no entran a stock ni crean producto.';
    }
    var invCostCount = 0;
    document.querySelectorAll('#invoiceReviewBody input[name$="[inventory_cost]"]').forEach(function(inp) {
        if (!inp.disabled && invoiceParseMoneyVal(inp.value) > 0.009) invCostCount++;
    });
    if (invCostCount > 0) {
        msg += '\n\n' + invCostCount + ' línea(s) con «Costo inventario» propio: el precio de costo del producto quedará '
            + 'en ese valor; la factura, la CxP y el asiento usan el «Costo factura».';
    }
    var risks = collectInvoiceMatchRisks(true);
    if (risks.length) {
        msg += '\n\n⚠ ' + risks.length + ' línea(s) en rojo: el EAN no coincide con inventario (el stock podría entrar a otro producto):';
        risks.slice(0, 8).forEach(function(r) {
            msg += '\n• Línea ' + r.line + ' «' + String(r.desc || '').substr(0, 40) + '» → ' + (r.product || '—')
                + ' (' + r.reasons[0] + ')';
        });
        if (risks.length > 8) msg += '\n• … y ' + (risks.length - 8) + ' más';
        msg += '\n\nSi continúa, ingresará igual. ¿Confirmar?';
    }
    return confirm(msg);
}

function bindLinkedOrderSelect() {
    var sel = document.getElementById('reviewLinkedOrderId');
    if (!sel || sel.dataset.boundLink === '1') return;
    sel.dataset.boundLink = '1';
    sel.addEventListener('change', function() {
        linkInvoiceToOrder(sel.value || '0');
    });
}

function invoiceParseQty(raw) {
    var s = String(raw == null ? '' : raw).trim().replace(/\s/g, '').replace(/\u2212/g, '-').replace(',', '.');
    var n = parseFloat(s);
    return isNaN(n) ? 0 : n;
}

/** Dcto % de línea: hasta 2 decimales (14,30), nunca entero forzado. */
function formatInvoiceDiscPct(raw) {
    var n = Math.max(0, Math.min(100, Math.round(invoiceParseQty(raw) * 100) / 100));
    var s = (Math.abs(n - Math.round(n)) < 0.0005)
        ? String(Math.round(n))
        : n.toFixed(2);
    return s.replace('.', ',');
}

/** Ajuste neto ±: muestra con coma, sin forzar ,00 ni máscara al digitar. */
function formatNetAdjDisplay(raw) {
    var n = Math.round(invoiceParseQty(raw) * 100) / 100;
    if (Math.abs(n) < 0.0005) return '';
    var abs = Math.abs(n);
    var s = (Math.abs(abs - Math.round(abs)) < 0.0005)
        ? String(Math.round(abs))
        : abs.toFixed(2);
    return (n < 0 ? '-' : '') + s.replace('.', ',');
}

/** Neto final esperado: coma libre, sin autocompletar al digitar. */
function formatTargetNetDisplay(raw) {
    var n = Math.round(invoiceParseMoneyVal(raw) * 100) / 100;
    if (n < 0) n = 0;
    if (Math.abs(n) < 0.0005 && String(raw == null ? '' : raw).trim() === '') return '';
    var s = (Math.abs(n - Math.round(n)) < 0.0005)
        ? String(Math.round(n))
        : n.toFixed(2);
    return s.replace('.', ',');
}

function onReviewTargetNetInput() {
    window._invReviewNetDrive = 'target';
    recalcInvoiceReviewTotals();
}

function onReviewNetAdjInput() {
    window._invReviewNetDrive = 'adj';
    recalcInvoiceReviewTotals();
}

/** Ajuste = neto final − valor neto calculado (antes del ajuste). */
function applyTargetNetToAdjustment(targetEl, adjEl, payableBeforeAdj) {
    if (!targetEl || !adjEl) return 0;
    var raw = String(targetEl.value || '').trim();
    if (raw === '' || raw === '-' || raw === ',' || raw === '.') {
        return Math.round(invoiceParseQty(adjEl.value) * 100) / 100;
    }
    var target = Math.round(invoiceParseMoneyVal(raw) * 100) / 100;
    if (target < 0) target = 0;
    var adj = Math.round((target - payableBeforeAdj) * 100) / 100;
    adjEl.value = formatNetAdjDisplay(adj);
    return adj;
}

function onReceiveTargetNetInput() {
    window._receiveNetDrive = 'target';
    syncReceiveNetAdjustment();
}

function onReceiveNetAdjInput() {
    window._receiveNetDrive = 'adj';
    syncReceiveNetAdjustment();
}

function syncReceiveNetAdjustment() {
    var adjEl = document.getElementById('receiveNetAdjustment');
    var targetEl = document.getElementById('receiveTargetNet');
    var before = parseFloat(window._receivePayableBeforeAdj);
    if (!isFinite(before)) return;
    var drive = window._receiveNetDrive || 'adj';
    if (drive === 'target' && targetEl && String(targetEl.value || '').trim() !== '') {
        applyTargetNetToAdjustment(targetEl, adjEl, before);
        return;
    }
    if (drive === 'adj' && adjEl && targetEl) {
        var adj = Math.round(invoiceParseQty(adjEl.value) * 100) / 100;
        if (String(targetEl.value || '').trim() !== '' || Math.abs(adj) > 0.009) {
            targetEl.value = formatTargetNetDisplay(Math.max(0, Math.round((before + adj) * 100) / 100));
        }
    }
}

/** Cantidades de factura/inventario: siempre enteros. */
function invoiceParseIntQty(raw) {
    return Math.max(0, Math.round(invoiceParseQty(raw)));
}

function invoiceParseMoneyVal(raw) {
    if (window.SeriMoney && typeof SeriMoney.parse === 'function') {
        return SeriMoney.parse(raw);
    }
    return invoiceParseQty(raw);
}

/** Persistencia de anchos de columnas (revisión de factura). */
var INV_REVIEW_COL_WIDTHS_KEY = 'seri_inv_review_col_widths_v3';

function loadInvoiceReviewColWidths(expectedCount) {
    try {
        var raw = localStorage.getItem(INV_REVIEW_COL_WIDTHS_KEY);
        if (!raw) return null;
        var arr = JSON.parse(raw);
        if (!Array.isArray(arr) || arr.length !== expectedCount) return null;
        return arr.map(function(w) {
            var n = parseInt(w, 10);
            return isNaN(n) ? 0 : Math.max(56, n);
        });
    } catch (e) {
        return null;
    }
}

function saveInvoiceReviewColWidths(cols) {
    try {
        var arr = cols.map(function(col) {
            return parseInt(col.dataset.width || col.style.width, 10) || 56;
        });
        localStorage.setItem(INV_REVIEW_COL_WIDTHS_KEY, JSON.stringify(arr));
    } catch (e) { /* ignore quota / private mode */ }
}

/**
 * Revisa cada línea de la factura contra el EAN del producto elegido. El EAN es el criterio principal:
 * si no coincide exactamente, la fila se pinta en rojo para revisar (la IA a veces confunde un 8 con un 6).
 * También avisa si varias líneas pagadas caen sobre el mismo producto.
 * Además muestra bajo el selector el SKU y EAN del producto de inventario (el SKU que se conserva).
 * @return list<{line:number,desc:string,product:string,reasons:string[]}>
 */
function collectInvoiceMatchRisks(paint) {
    var out = [];
    var rows = document.querySelectorAll('#invoiceReviewBody .invoice-review-table tbody tr[data-pid]');
    if (!rows.length) return out;
    var byId = {};
    (window.poProducts || []).forEach(function(p) { byId[String(p.id)] = p; });
    var normEan = function(s) { return String(s || '').replace(/\D+/g, '').replace(/^0+/, ''); };
    var oneDigitOff = function(a, b) {
        if (!a || a.length !== b.length) return false;
        var d = 0;
        for (var i = 0; i < a.length; i++) {
            if (a.charAt(i) !== b.charAt(i)) { d++; if (d > 1) return false; }
        }
        return d === 1;
    };

    var info = [];
    var count = {};
    rows.forEach(function(tr, idx) {
        var act = tr.querySelector('select[name$="[row_action]"]');
        var sel = tr.querySelector('select[name$="[matched_product_id]"]');
        var ean = tr.querySelector('input.inv-ean');
        var cost = tr.querySelector('input.inv-cost');
        var pid = sel ? String(sel.value || '') : '';
        var skip = !act || act.value === 'skip';
        var isBonus = !!(cost && invoiceParseMoneyVal(cost.value) <= 0.009);
        var desc = tr.querySelector('input[name$="[description]"]');
        info.push({ tr: tr, idx: idx, pid: pid, skip: skip, bonus: isBonus, sel: sel,
                    ean: ean ? ean.value : '', desc: desc ? desc.value : '' });
        if (pid && !skip && !isBonus) count[pid] = (count[pid] || 0) + 1;
    });

    info.forEach(function(r) {
        var reasons = [];
        var prod = r.pid ? byId[r.pid] : null;
        var le = normEan(r.ean);
        var pe = prod ? normEan(prod.barcode) : '';
        if (!r.skip && !r.bonus) {
            if (prod) {
                if (pe && le !== pe) {
                    if (le && oneDigitOff(le, pe)) {
                        reasons.push('EAN casi igual (1 dígito distinto, ¿8/6?): factura ' + r.ean + ' vs inventario ' + prod.barcode
                            + '. Verifique cuál es el correcto');
                    } else {
                        reasons.push('EAN de la factura (' + (r.ean || 'vacío') + ') distinto al del producto (' + prod.barcode + ')');
                    }
                }
            } else if (r.tr.dataset.fromOc !== '1') {
                reasons.push(le
                    ? 'El EAN ' + r.ean + ' no existe en inventario: revise los dígitos (¿8/6?), elija el producto o créelo nuevo'
                    : 'La línea no trae EAN: elija el producto o créelo nuevo');
            }
            if (prod && count[r.pid] > 1) {
                reasons.push('hay ' + count[r.pid] + ' líneas pagadas de esta factura sobre este mismo producto');
            }
        }
        if (reasons.length) {
            out.push({ line: r.idx + 1, desc: r.desc, product: prod ? prod.name : '(sin producto)', reasons: reasons });
        }
        if (paint) {
            r.tr.classList.toggle('inv-row-risk', reasons.length > 0);
            var cell = r.sel ? r.sel.closest('td') : null;
            if (cell) {
                var box = cell.querySelector('.inv-match-warn');
                if (reasons.length) {
                    if (!box) {
                        box = document.createElement('div');
                        box.className = 'inv-match-warn';
                        cell.appendChild(box);
                    }
                    box.textContent = '⚠ ' + reasons.join(' · ');
                } else if (box) {
                    box.remove();
                }
                var pinfo = cell.querySelector('.inv-prod-info');
                if (prod) {
                    if (!pinfo) {
                        pinfo = document.createElement('div');
                        pinfo.className = 'inv-prod-info';
                        cell.insertBefore(pinfo, cell.querySelector('.inv-match-warn'));
                    }
                    pinfo.textContent = 'Inventario → SKU: ' + (prod.code || '—') + ' · EAN: ' + (prod.barcode || 'sin EAN (se asignará el de la factura)');
                } else if (pinfo) {
                    pinfo.remove();
                }
            }
        }
    });
    return out;
}

function bindInvoiceMatchWarnings() {
    var body = document.getElementById('invoiceReviewBody');
    if (!body) return;
    if (!body.dataset.matchWarnBound) {
        body.dataset.matchWarnBound = '1';
        var timer = null;
        var run = function() {
            clearTimeout(timer);
            timer = setTimeout(function() { collectInvoiceMatchRisks(true); }, 150);
        };
        body.addEventListener('change', run, true);
        body.addEventListener('input', run, true);
    }
    collectInvoiceMatchRisks(true);
}

/** Resalta la fila (producto) en la que se está trabajando y el encabezado de la columna activa. */
function setInvoiceActiveRow(tr, td) {
    var table = tr ? tr.closest('table') : null;
    if (!table) return;
    table.querySelectorAll('tbody tr.inv-row-active').forEach(function(r) {
        if (r !== tr) r.classList.remove('inv-row-active');
    });
    tr.classList.add('inv-row-active');
    var firstInput = tr.querySelector('[name^="items["]');
    var m = firstInput ? /^items\[([^\]]+)\]/.exec(firstInput.getAttribute('name') || '') : null;
    window._invActiveItemId = m ? m[1] : null;

    var ths = table.querySelectorAll('thead th');
    ths.forEach(function(th) {
        th.style.removeProperty('box-shadow');
        th.classList.remove('inv-col-active');
    });
    if (td && ths[td.cellIndex]) {
        ths[td.cellIndex].classList.add('inv-col-active');
        ths[td.cellIndex].style.setProperty('box-shadow', 'inset 0 -4px 0 #FBBF24');
    }
}

function bindInvoiceActiveRow() {
    var body = document.getElementById('invoiceReviewBody');
    if (!body) return;
    if (!body.dataset.activeRowBound) {
        body.dataset.activeRowBound = '1';
        var handler = function(e) {
            var t = e.target;
            if (!t || !t.closest) return;
            var tr = t.closest('.invoice-review-table tbody tr');
            if (!tr || tr.hasAttribute('data-meta-row')) return;
            setInvoiceActiveRow(tr, t.closest('td'));
        };
        body.addEventListener('focusin', handler, true);
        body.addEventListener('click', handler, true);
    }
    // Tras repintar la tabla, conservar la fila activa.
    if (window._invActiveItemId) {
        var el = body.querySelector('[name^="items[' + window._invActiveItemId + ']"]');
        var tr = el ? el.closest('tr') : null;
        if (tr) setInvoiceActiveRow(tr, null);
    }
}

/** Arrastre en el borde derecho (negro) del encabezado para redimensionar columnas. */
function enableInvoiceReviewColResize() {
    var table = document.querySelector('#invoiceReviewBody .invoice-review-table');
    if (!table) return;
    table.classList.add('invoice-review-table--resizable');
    var ths = Array.prototype.slice.call(table.querySelectorAll('thead th'));
    if (!ths.length) return;

    var saved = loadInvoiceReviewColWidths(ths.length);

    // <colgroup> fija el ancho real de cada columna (evita que inputs anchos se monten).
    var colgroup = table.querySelector('colgroup.inv-colgroup');
    if (!colgroup) {
        colgroup = document.createElement('colgroup');
        colgroup.className = 'inv-colgroup';
        ths.forEach(function(th, i) {
            var col = document.createElement('col');
            var w = (saved && saved[i]) ? saved[i] : Math.max(56, th.offsetWidth || 80);
            col.style.width = w + 'px';
            col.dataset.width = String(w);
            th.style.width = w + 'px';
            colgroup.appendChild(col);
        });
        table.insertBefore(colgroup, table.firstChild);
    }
    var cols = Array.prototype.slice.call(colgroup.querySelectorAll('col'));

    function syncTableMinWidth() {
        var sum = 0;
        cols.forEach(function(col) {
            sum += parseInt(col.dataset.width || col.style.width, 10) || 56;
        });
        table.style.minWidth = sum + 'px';
        table.style.width = sum + 'px';
    }
    syncTableMinWidth();

    ths.forEach(function(th, idx) {
        if (th.querySelector('.inv-col-resizer')) return;
        var grip = document.createElement('span');
        grip.className = 'inv-col-resizer';
        grip.title = 'Arrastre el borde negro para redimensionar (se guarda automáticamente)';
        th.appendChild(grip);
        grip.addEventListener('mousedown', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var col = cols[idx];
            if (!col) return;
            var startX = e.pageX;
            var startW = parseInt(col.dataset.width || col.style.width, 10) || th.offsetWidth || 80;
            function onMove(ev) {
                var w = Math.max(56, startW + (ev.pageX - startX));
                col.style.width = w + 'px';
                col.dataset.width = String(w);
                th.style.width = w + 'px';
                syncTableMinWidth();
            }
            function onUp() {
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
                document.body.classList.remove('inv-col-resizing');
                saveInvoiceReviewColWidths(cols);
            }
            document.body.classList.add('inv-col-resizing');
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });
    });
}

function bindInvoiceLineTotals() {
    var body = document.getElementById('invoiceReviewBody');
    if (!body || body.dataset.totalsBound === '1') return;
    body.dataset.totalsBound = '1';
    var scheduleRecalc = function() {
        if (window._irRecalcTimer) clearTimeout(window._irRecalcTimer);
        window._irRecalcTimer = setTimeout(function() {
            recalcInvoiceReviewTotals();
        }, 0);
    };
    body.addEventListener('input', function(e) {
        var t = e.target;
        if (!t || !t.name) return;
        if (!/\[(quantity|unit_cost|inventory_cost|tax_rate|discount_pct|sale_price)\]$/.test(t.name)
            && t.id !== 'reviewTaxOverrideAmount'
            && t.id !== 'reviewTargetNet'
            && !/early_payment_discount_pct|commercial_discount|net_adjustment/.test(t.name)) {
            return;
        }
        if (/\[quantity\]$/.test(t.name)) {
            var iq = invoiceParseIntQty(t.value);
            if (String(t.value) !== String(iq) && t.value !== '' && t.value !== '-') {
                if (/\./.test(String(t.value)) || /,/.test(String(t.value))) {
                    t.value = String(iq);
                }
            }
        }
        if (/\[sale_price\]$/.test(t.name)) {
            t.dataset.fromCatalog = '0';
        }
        scheduleRecalc();
        if (/\[discount_pct\]$/.test(t.name) || /commercial_discount|net_adjustment/.test(t.name) || t.id === 'reviewTargetNet') {
            scheduleInvoiceReviewAutosave();
        }
    });
    body.addEventListener('change', function(e) {
        var t = e.target;
        if (!t || (!t.name && t.id !== 'reviewTargetNet')) return;
        if (/\[quantity\]$/.test(t.name)) {
            t.value = String(invoiceParseIntQty(t.value));
        }
        if (/\[discount_pct\]$/.test(t.name) || t.name === 'commercial_discount_pct' || t.name === 'early_payment_discount_pct') {
            t.value = formatInvoiceDiscPct(t.value);
        }
        if (/\[matched_product_id\]$/.test(t.name)) {
            var trMatch = t.closest('tr');
            var pid = parseInt(t.value, 10) || 0;
            var product = null;
            if (pid) {
                product = (window.poProducts || []).find(function(x) { return parseInt(x.id, 10) === pid; }) || null;
                if (!product) {
                    var opt = t.options[t.selectedIndex];
                    product = {
                        id: pid,
                        purchase_price: opt ? (parseFloat(opt.getAttribute('data-cost')) || 0) : 0,
                        sale_price: opt ? (parseFloat(opt.getAttribute('data-sale')) || 0) : 0
                    };
                }
            }
            if (trMatch) {
                trMatch.dataset.pid = pid ? String(pid) : '';
                trMatch.dataset.curCost = product ? (parseFloat(product.purchase_price) || 0) : 0;
                applyCatalogSaleToInvoiceRow(trMatch, product);
            }
        }
        if (!/\[(quantity|unit_cost|inventory_cost|tax_rate|discount_pct|sale_price|row_action|matched_product_id)\]$/.test(t.name)
            && t.id !== 'reviewTaxOverrideAmount'
            && t.id !== 'reviewTargetNet'
            && !/early_payment_discount_pct|commercial_discount|net_adjustment/.test(t.name || '')) {
            return;
        }
        scheduleRecalc();
        scheduleInvoiceReviewAutosave();
    });
    body.addEventListener('blur', function(e) {
        var t = e.target;
        if (!t || !t.name) return;
        if (/\[discount_pct\]$/.test(t.name) || t.name === 'commercial_discount_pct' || t.name === 'early_payment_discount_pct') {
            t.value = formatInvoiceDiscPct(t.value);
            scheduleRecalc();
            scheduleInvoiceReviewAutosave();
            return;
        }
        if (t.name === 'net_adjustment') {
            // Solo normaliza al salir; al digitar no autocompleta (coma libre).
            if (String(t.value || '').trim() !== '') {
                t.value = formatNetAdjDisplay(t.value);
            }
            window._invReviewNetDrive = 'adj';
            scheduleRecalc();
            scheduleInvoiceReviewAutosave();
            return;
        }
        if (t.id === 'reviewTargetNet') {
            if (String(t.value || '').trim() !== '') {
                t.value = formatTargetNetDisplay(t.value);
            }
            window._invReviewNetDrive = String(t.value || '').trim() !== '' ? 'target' : 'adj';
            scheduleRecalc();
            scheduleInvoiceReviewAutosave();
            return;
        }
        if (/\[(unit_cost|inventory_cost|sale_price)\]$/.test(t.name) || t.classList.contains('money-input')) {
            scheduleRecalc();
            scheduleInvoiceReviewAutosave();
        }
    }, true);
}

function invoiceRowStyle(bad, isBonus, fromOc, billOnly) {
    if (bad) return 'background:rgba(220,38,38,0.10);';
    if (billOnly) return 'background:rgba(100,116,139,0.14);';
    if (isBonus) return 'background:rgba(59,130,246,0.14);';
    return fromOc ? 'background:rgba(245,158,11,0.22);' : 'background:rgba(16,185,129,0.16);';
}
function invoiceOriginColor(bad, isBonus, fromOc, billOnly) {
    if (bad) return 'var(--dmc-DC2626, #DC2626)';
    if (billOnly) return 'var(--dmc-475569, #475569)';
    if (isBonus) return 'var(--dmc-1D4ED8, #1D4ED8)';
    return fromOc ? 'var(--dmc-B45309, #B45309)' : 'var(--dmc-047857, #047857)';
}
function invoiceOriginLabel(bad, isBonus, fromOc, billOnly) {
    if (bad) return '—';
    if (billOnly) return 'Sin stock';
    if (isBonus) return 'Bonif.';
    return fromOc ? 'OC' : 'Factura';
}
/**
 * Costo inventario = precio de costo con el que queda el producto. Vacío = automático (misma regla del servidor):
 * costo factura con descuento, + IVA de la línea en F. Normal (o IVA personalizado prorrateado);
 * bonificación $0 conserva el costo actual.
 */
function refreshInvoiceInvCostHint(tr, qty, lineBase, action, taxPct, vatInCost, customVat) {
    var inp = tr.querySelector('input[name$="[inventory_cost]"]');
    if (!inp) return 0;
    var hint = inp.parentNode.querySelector('.inv-invcost-hint');
    var skip = action === 'skip';
    inp.disabled = skip;
    if (skip) {
        if (hint) hint.textContent = 'No entra a stock';
        return 0;
    }
    var pidSel = tr.querySelector('select[name$="[matched_product_id]"]');
    var sameProduct = !!(pidSel && pidSel.value && String(pidSel.value) === String(tr.dataset.pid || ''));
    var curCost = sameProduct ? (parseFloat(tr.dataset.curCost) || 0) : 0;
    var unitNet = qty > 0 ? lineBase / qty : 0;
    var autoCost = unitNet;
    if (unitNet > 0 && !vatInCost) {
        if (customVat) {
            var sub = parseFloat(window._invReviewLastSubtotal) || 0;
            var ov = parseFloat(window._invoiceReviewTaxOverride) || 0;
            if (sub > 0 && ov > 0) autoCost = unitNet * (1 + ov / sub);
        } else if (taxPct > 0.009) {
            autoCost = unitNet * (1 + taxPct / 100);
        }
    }
    autoCost = Math.round(autoCost * 100) / 100;
    if (autoCost <= 0.009 && curCost > 0) autoCost = curCost;
    inp.placeholder = autoCost > 0 ? (window.SeriMoney ? SeriMoney.format(autoCost) : String(autoCost)) : 'Auto';

    var manual = invoiceParseMoneyVal(inp.value);
    var effective = manual > 0.009 ? manual : autoCost;
    if (!hint) return effective;
    var th = (window.poCurrency && window.poCurrency.thousands) || '.';
    var shortMoney = function(v) {
        return String(Math.round(v)).replace(/\B(?=(\d{3})+(?!\d))/g, th);
    };
    if (sameProduct && curCost > 0 && effective > 0) {
        hint.textContent = 'Actual ' + shortMoney(curCost) + ' → ' + shortMoney(effective);
        hint.title = 'Precio de costo actual ' + poMoney(curCost) + ' · quedará en ' + poMoney(effective) +
            (manual > 0.009 ? ' (manual)' : ' (automático: costo factura' + (vatInCost ? '' : ' + IVA') + ')');
    } else {
        hint.textContent = manual > 0.009 ? 'Manual' : 'Auto (factura' + (vatInCost ? ')' : ' + IVA)');
        hint.title = '';
    }
    return effective;
}

/** Alerta costo inventario vs P. venta: rojo si costo ≥ venta; ámbar si margen sobre venta < poMarginWarnPct. No bloquea confirmar. */
function refreshInvoiceMarginHint(tr, effectiveCost, action) {
    var hint = tr ? tr.querySelector('.inv-margin-hint') : null;
    if (!hint) return null;
    if (action === 'skip') {
        hint.textContent = '';
        hint.style.color = '';
        hint.style.fontWeight = '';
        hint.title = '';
        return null;
    }
    var saleEl = tr.querySelector('input[name$="[sale_price]"]');
    var sale = saleEl ? invoiceParseMoneyVal(saleEl.value) : 0;
    var cost = parseFloat(effectiveCost) || 0;
    if (!(sale > 0.009)) {
        hint.textContent = 'Sin P. venta';
        hint.style.color = 'var(--color-text-secondary)';
        hint.style.fontWeight = '';
        hint.title = 'Indique P. venta o empareje un producto del catálogo.';
        return null;
    }
    if (!(cost > 0.009)) {
        hint.textContent = '';
        hint.style.color = '';
        hint.style.fontWeight = '';
        hint.title = '';
        return null;
    }
    if (cost >= sale - 0.009) {
        hint.textContent = 'Costo ≥ P. venta';
        hint.style.color = 'var(--dmc-DC2626, #DC2626)';
        hint.style.fontWeight = '600';
        hint.title = 'El costo de inventario es igual o mayor al precio de venta (sin utilidad).';
        return 'loss';
    }
    // Margen % sobre venta = (venta − costo) / venta × 100 (misma lógica que Inventario / Ventas).
    var margin = ((sale - cost) / sale) * 100;
    var warnPct = parseFloat(window.poMarginWarnPct) || 27;
    if (margin < warnPct) {
        hint.textContent = 'Margen ' + margin.toFixed(1) + '%';
        hint.style.color = 'var(--dmc-B45309, #B45309)';
        hint.style.fontWeight = '600';
        hint.title = 'Margen sobre venta menor a ' + warnPct.toFixed(1) + '%. Puede confirmar igual.';
        return 'low';
    }
    hint.textContent = 'Margen ' + margin.toFixed(1) + '%';
    hint.style.color = 'var(--dmc-047857, #047857)';
    hint.style.fontWeight = '500';
    hint.title = 'Margen sobre venta = (P. venta − costo) / P. venta × 100';
    return 'ok';
}

function refreshInvoiceRowVisual(tr, qty, cost, line, action) {
    if (!tr) return;
    var skip = action === 'skip';
    var fromOc = tr.dataset.fromOc === '1';
    var billOnly = skip && !fromOc;
    var isBonus = !skip && qty > 0 && cost <= 0 && line <= 0.009;
    var bad = !skip && qty <= 0;
    tr.setAttribute('style', invoiceRowStyle(bad, isBonus, fromOc, billOnly));
    var originTd = tr.querySelector('td:first-child');
    if (originTd) {
        originTd.style.whiteSpace = 'nowrap';
        originTd.style.fontSize = '12px';
        originTd.style.fontWeight = '600';
        originTd.style.color = invoiceOriginColor(bad, isBonus, fromOc, billOnly);
        originTd.textContent = invoiceOriginLabel(bad, isBonus, fromOc, billOnly);
    }
    var descCell = tr.querySelector('td input[name$="[description]"]');
    if (descCell && descCell.parentNode) {
        var hint = descCell.parentNode.querySelector('.inv-bonus-hint');
        if (isBonus) {
            if (!hint) {
                hint = document.createElement('div');
                hint.className = 'inv-bonus-hint';
                hint.style.cssText = 'font-size:11px;color:var(--dmc-1D4ED8, #1D4ED8);font-weight:600;';
                hint.textContent = 'Bonificación: factura $0 · inventario conserva costo';
                descCell.parentNode.appendChild(hint);
            }
        } else if (hint) {
            hint.remove();
        }
    }
    var qtyEl = tr.querySelector('input[name$="[quantity]"]');
    if (qtyEl) {
        if (bad) qtyEl.setAttribute('required', 'required');
        else qtyEl.removeAttribute('required');
    }
}

function recalcInvoiceReviewTotals() {
    var body = document.getElementById('invoiceReviewBody');
    if (!body) return;
    var vatInCost = body.dataset.vatInCost === '1';
    var customVat = !!window._invoiceReviewCustomVat;
    var rows = body.querySelectorAll('tbody tr');
    var subtotal = 0;
    var taxTotal = 0;
    var grand = 0;
    var productDiscTotal = 0;
    var bonifCount = 0;
    var sinMonto = 0;
    var marginLoss = 0;
    var marginLow = 0;
    var marginOk = 0;
    rows.forEach(function(tr) {
        if (tr.dataset.metaRow === '1') return;
        var qtyEl = tr.querySelector('input[name$="[quantity]"]');
        var costEl = tr.querySelector('input[name$="[unit_cost]"]');
        var taxEl = tr.querySelector('input[name$="[tax_rate]"]');
        var discEl = tr.querySelector('input[name$="[discount_pct]"]');
        var actionEl = tr.querySelector('select[name$="[row_action]"]');
        var totalTd = tr.querySelector('.inv-line-total');
        if (!qtyEl || !costEl || !totalTd) return;
        var qty = invoiceParseIntQty(qtyEl.value);
        var cost = invoiceParseMoneyVal(costEl.value);
        var tax = customVat ? 0 : (taxEl ? invoiceParseQty(taxEl.value) : 0);
        var disc = discEl ? Math.max(0, Math.min(100, Math.round(invoiceParseQty(discEl.value) * 100) / 100)) : 0;
        var action = actionEl ? actionEl.value : 'add_stock';
        var lineGross = qty * cost;
        // Mismo redondeo que PHP refreshTotals: ROUND(qty*cost*(1-dcto/100), 2) por línea.
        var base = Math.round(lineGross * (1 - disc / 100) * 100) / 100;
        var lineDiscAmt = Math.round((lineGross - base) * 100) / 100;
        // Total de línea = neto (sin IVA). El IVA se suma al Sub total en el pie → Valor neto.
        // F. Electrónica: el costo ya trae IVA; la línea es ese bruto.
        var line = base;
        totalTd.textContent = poMoney(line);
        refreshInvoiceRowVisual(tr, qty, cost, line, action);
        var effInvCost = refreshInvoiceInvCostHint(tr, qty, base, action, tax, vatInCost, customVat);
        var mLevel = refreshInvoiceMarginHint(tr, effInvCost, action);
        if (mLevel === 'loss') marginLoss++;
        else if (mLevel === 'low') marginLow++;
        else if (mLevel === 'ok') marginOk++;
        if (action === 'skip') {
            // Omitir en línea solo-OC: pendiente, fuera de la factura. En línea de factura: suma, sin stock.
            if (tr.dataset.fromOc === '1') return;
        } else {
            if (!(qty > 0)) sinMonto++;
            if (qty > 0 && cost <= 0 && line <= 0.009) bonifCount++;
        }
        productDiscTotal += lineDiscAmt;
        if (vatInCost && tax > 0.009) {
            var net = Math.round((line / (1 + tax / 100)) * 100) / 100;
            var embTax = Math.round((line - net) * 100) / 100;
            subtotal += net;
            taxTotal += embTax;
        } else {
            subtotal += base;
            taxTotal += customVat ? 0 : Math.round(base * (tax / 100) * 100) / 100;
        }
        grand += line;
    });
    window._invReviewLastSubtotal = subtotal;

    if (customVat) {
        var ovEl = document.getElementById('reviewTaxOverrideAmount');
        var ov = ovEl ? Math.max(0, invoiceParseMoneyVal(ovEl.value)) : (parseFloat(window._invoiceReviewTaxOverride) || 0);
        window._invoiceReviewTaxOverride = ov;
        taxTotal = ov;
        grand = subtotal + ov;
    }

    var form = body.closest('form') || document.getElementById('invoiceReviewForm');
    var comPctEl = form ? form.querySelector('input[name="commercial_discount_pct"]') : null;
    var comAmtEl = form ? form.querySelector('input[name="commercial_discount_amount"]') : null;
    var netAdjEl = form ? form.querySelector('input[name="net_adjustment"]') : null;
    var targetNetEl = document.getElementById('reviewTargetNet');
    var comPct = comPctEl ? Math.max(0, Math.min(100, Math.round(invoiceParseQty(comPctEl.value)))) : 0;
    var comAmtIn = comAmtEl ? Math.max(0, invoiceParseMoneyVal(comAmtEl.value)) : 0;
    // Orden: Total bruto → dcto. → Sub total → IVA (sobre Sub total) → Valor neto → ajuste ±.
    var totalBruto = Math.round((subtotal + productDiscTotal) * 100) / 100;
    var commercialAmt = comAmtIn > 0.009
        ? Math.min(comAmtIn, subtotal)
        : Math.round(subtotal * comPct / 100 * 100) / 100;
    var subAfterDisc = Math.max(0, Math.round((subtotal - commercialAmt) * 100) / 100);
    // IVA personalizado = monto exacto de la factura. IVA % = prorrateo sobre Sub total (no sobre bruto).
    if (!customVat && subtotal > 0.009 && commercialAmt > 0.009) {
        taxTotal = Math.round(taxTotal * (subAfterDisc / subtotal) * 100) / 100;
    } else if (!customVat && subtotal <= 0.009) {
        taxTotal = 0;
    } else {
        taxTotal = Math.round(taxTotal * 100) / 100;
    }
    var payableBeforeAdj = Math.max(0, Math.round((subAfterDisc + taxTotal) * 100) / 100);
    window._invReviewPayableBeforeAdj = payableBeforeAdj;
    var targetRaw = targetNetEl ? String(targetNetEl.value || '').trim() : '';
    var drive = window._invReviewNetDrive || 'adj';
    var netAdj;
    if (drive === 'target' && targetRaw !== '') {
        // Neto final manda: recalcula el ajuste (±) aunque cambien líneas o desc. comercial.
        netAdj = applyTargetNetToAdjustment(targetNetEl, netAdjEl, payableBeforeAdj);
    } else {
        netAdj = netAdjEl ? Math.round(invoiceParseQty(netAdjEl.value) * 100) / 100 : 0;
    }
    var payable = Math.max(0, Math.round((payableBeforeAdj + netAdj) * 100) / 100);
    var appliedAdj = Math.round((payable - payableBeforeAdj) * 100) / 100;
    window._invReviewLastPayable = payable;
    // Si el usuario edita el ajuste a mano, el neto final refleja el resultado.
    if (drive !== 'target' && targetNetEl && (targetRaw !== '' || Math.abs(netAdj) > 0.009)) {
        targetNetEl.value = formatTargetNetDisplay(payable);
    }
    // Valor neto del pie → servidor (listado/confirmación) para igualar centavos exactos.
    var expectedEl = document.getElementById('reviewExpectedNetTotal');
    if (!expectedEl && form) {
        expectedEl = document.createElement('input');
        expectedEl.type = 'hidden';
        expectedEl.name = 'expected_net_total';
        expectedEl.id = 'reviewExpectedNetTotal';
        form.appendChild(expectedEl);
    }
    if (expectedEl) {
        expectedEl.value = payable > 0.009 ? String(payable.toFixed(2)) : '';
    }

    var foot = body.querySelector('.inv-review-foot');
    if (foot) {
        foot.innerHTML = '<span>Total bruto: ' + poMoney(totalBruto) + '</span>' +
            (productDiscTotal > 0.009
                ? '<span style="color:var(--dmc-B45309, #B45309);">Descuento: -' + poMoney(productDiscTotal) + '</span>'
                : '') +
            (commercialAmt > 0.009
                ? '<span style="color:var(--dmc-B45309, #B45309);">Desc. comercial: -' + poMoney(commercialAmt) + '</span>'
                : '') +
            '<span>Sub total: ' + poMoney(subAfterDisc) + '</span>' +
            '<span>IVA' + (vatInCost ? ' (en costo)' : (customVat ? ' (personalizado)' : '')) + ': ' + poMoney(taxTotal) + '</span>' +
            (Math.abs(appliedAdj) > 0.009
                ? '<span style="color:var(--dmc-1D4ED8, #1D4ED8);">Ajuste: ' + (appliedAdj > 0 ? '+' : '−') + poMoney(Math.abs(appliedAdj)) + '</span>'
                : '') +
            '<span><strong>Valor neto: ' + poMoney(payable) + '</strong></span>';
    }

    var liveNotes = body.querySelector('#invLiveStatusNotes');
    if (liveNotes) {
        var bits = [];
        if (sinMonto > 0) {
            bits.push('<span style="color:var(--dmc-DC2626, #DC2626);font-weight:600;">' + sinMonto + ' línea(s) con cantidad en 0</span>');
        }
        if (bonifCount > 0) {
            bits.push('<span style="color:var(--dmc-047857, #047857);font-weight:600;">' + bonifCount + ' bonificación/regalo ($0 en factura)</span>');
        }
        if (productDiscTotal > 0.009) {
            bits.push('<span style="color:var(--dmc-B45309, #B45309);font-weight:600;">Dcto. en líneas: -' + poMoney(productDiscTotal) + '</span>');
        }
        liveNotes.innerHTML = bits.length ? bits.join(' · ') : '<span style="color:var(--color-text-secondary);">Cambios aplicados al instante</span>';
    }

    var marginSummary = body.querySelector('#invMarginSummary');
    if (marginSummary) {
        var warnPct = parseFloat(window.poMarginWarnPct) || 27;
        var parts = [];
        if (marginLoss > 0) {
            parts.push('<span style="color:var(--dmc-DC2626, #DC2626);font-weight:700;">' + marginLoss + ' con costo ≥ P. venta</span>');
        }
        if (marginLow > 0) {
            parts.push('<span style="color:var(--dmc-B45309, #B45309);font-weight:700;">' + marginLow + ' con margen &lt; ' + warnPct + '%</span>');
        }
        if (parts.length) {
            marginSummary.innerHTML = 'Costo inventario vs P. venta: ' + parts.join(' · ') +
                ' <span style="color:var(--color-text-secondary);font-weight:400;">(aviso; puede confirmar igual)</span>';
        } else if (marginOk > 0) {
            marginSummary.innerHTML = '<span style="color:var(--dmc-047857, #047857);">Márgenes sobre venta en rango (≥ ' + warnPct + '%)</span>';
        } else {
            marginSummary.innerHTML = '<span style="color:var(--color-text-secondary);">Empareje productos o indique P. venta para revisar margen sobre venta</span>';
        }
    }
}

function linkInvoiceToOrder(orderId) {
    var importId = window._invoiceReviewImportId || parseInt((document.getElementById('irImportId') || {}).value || '0', 10);
    if (!importId) return;
    if (!window.poInvoiceLinkOrderUrl) {
        return showAlert('No está disponible la vinculación con OC', 'error');
    }

    persistInvoiceReviewDraft()
    .catch(function() { return null; })
    .then(function() {
        var fd = new FormData();
        fd.append('csrf_token', (window.SeriCsrf && SeriCsrf.get) ? SeriCsrf.get() : (window.poCsrfToken || ''));
        fd.append('import_id', String(importId));
        fd.append('linked_order_id', String(orderId || '0'));

        return fetch(window.poInvoiceLinkOrderUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d || !d.success) throw new Error((d && d.message) || 'No se pudo casar la OC');
        if (d.open_orders) window._invoiceReviewOpenOrders = d.open_orders;
        window._invoiceOrderMatch = d.order_match || null;
        renderInvoiceReview(d.import, d.items || []);
        if (typeof showAlert === 'function') showAlert(d.message || 'OC vinculada', 'success');
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') showAlert(err.message || 'Error al casar OC', 'error');
        openInvoiceReview(importId);
    });
}

function bindInvoiceProductSearch() {
    var input = document.getElementById('irProductSearch');
    var list = document.getElementById('irProductList');
    if (!input || !list || input.dataset.bound === '1') return;
    input.dataset.bound = '1';
    var selectedId = null;

    function renderList(q) {
        var rows = poFilterProducts(q);
        if (!rows.length) {
            list.hidden = true;
            list.innerHTML = '';
            return;
        }
        list.innerHTML = rows.map(function(p) {
            var label = (p.code ? p.code + ' — ' : '') + p.name + (p.barcode ? ' · EAN ' + p.barcode : '');
            return '<li data-id="' + p.id + '" style="padding:8px 10px;cursor:pointer;">' + esc(label) + '</li>';
        }).join('');
        list.hidden = false;
    }

    input.addEventListener('input', function() {
        selectedId = null;
        var q = input.value.trim();
        var exact = poFindExactProduct(q);
        if (exact && q.length >= 6) {
            selectedId = exact.id;
            input.value = (exact.code ? exact.code + ' — ' : '') + exact.name;
            list.hidden = true;
            addInvoiceManualProduct(exact.id);
            input.value = '';
            selectedId = null;
            return;
        }
        renderList(q);
    });
    input.addEventListener('keydown', function(ev) {
        if (ev.key === 'Enter') {
            ev.preventDefault();
            addInvoiceManualFromSearch();
        }
    });
    list.addEventListener('click', function(ev) {
        var li = ev.target.closest('li[data-id]');
        if (!li) return;
        selectedId = parseInt(li.getAttribute('data-id'), 10);
        var p = (window.poProducts || []).find(function(x) { return x.id === selectedId; });
        input.value = p ? ((p.code ? p.code + ' — ' : '') + p.name) : li.textContent;
        list.hidden = true;
        input.dataset.selectedId = String(selectedId);
    });
}

function addInvoiceManualFromSearch() {
    var input = document.getElementById('irProductSearch');
    if (!input) return;
    var id = parseInt(input.dataset.selectedId || '0', 10);
    if (!id) {
        var exact = poFindExactProduct(input.value);
        if (exact) id = exact.id;
    }
    if (!id) {
        var matches = poFilterProducts(input.value);
        if (matches.length === 1) id = matches[0].id;
    }
    if (!id) {
        return showAlert('Seleccione un producto de la lista o escanee un EAN/SKU exacto', 'warning');
    }
    addInvoiceManualProduct(id);
    input.value = '';
    input.dataset.selectedId = '';
    var list = document.getElementById('irProductList');
    if (list) { list.hidden = true; list.innerHTML = ''; }
}

function addInvoiceManualProduct(productId, opts) {
    var importId = window._invoiceReviewImportId || parseInt(document.getElementById('irImportId').value, 10);
    if (!importId || !productId) return;
    opts = opts || {};
    var asBonus = !!opts.asBonus;
    var qtyEl = document.getElementById('irProductQty');
    var bonusEl = document.getElementById('irProductAsBonus');
    if (!asBonus && bonusEl && bonusEl.checked) asBonus = true;
    var qty = opts.qty != null ? invoiceParseIntQty(opts.qty) : (qtyEl ? invoiceParseIntQty(qtyEl.value) : 1);
    if (!(qty > 0)) qty = 1;
    if (qtyEl && opts.qty == null) qtyEl.value = String(qty);

    // Guardar ediciones en pantalla antes de agregar (evita que el re-render restaure valores viejos).
    persistInvoiceReviewDraft()
    .catch(function(err) {
        if (typeof showAlert === 'function') {
            showAlert((err && err.message) || 'No se pudieron guardar las ediciones previas', 'error');
        }
        return Promise.reject(err);
    })
    .then(function() {
        var fd = new FormData();
        fd.append('csrf_token', (window.SeriCsrf && SeriCsrf.get) ? SeriCsrf.get() : (window.poCsrfToken || ''));
        fd.append('import_id', String(importId));
        fd.append('product_id', String(productId));
        fd.append('quantity', String(qty));
        if (asBonus) {
            fd.append('as_bonus', '1');
            fd.append('unit_cost', '0');
            fd.append('force_separate', '1');
        } else if (opts.forceSeparate) {
            fd.append('force_separate', '1');
        }
        return fetch(window.poInvoiceAddLineUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d || !d.success) throw new Error((d && d.message) || 'No se pudo agregar');
        window._invoiceReviewOpenOrders = window._invoiceReviewOpenOrders || [];
        var linked = document.getElementById('reviewLinkedOrderId');
        var linkedVal = linked ? linked.value : '';
        renderInvoiceReview(d.import, d.items || []);
        if (linkedVal) {
            var sel = document.getElementById('reviewLinkedOrderId');
            if (sel) sel.value = linkedVal;
        }
        if (typeof showAlert === 'function') showAlert(d.message || 'Producto agregado', 'success');
    })
    .catch(function(err) {
        if (err && typeof showAlert === 'function' && String(err.message || '').indexOf('ediciones previas') < 0) {
            showAlert(err.message || 'Error', 'error');
        }
    });
}

function removeInvoiceReviewLine(itemId) {
    var importId = window._invoiceReviewImportId || parseInt((document.getElementById('irImportId') || {}).value || '0', 10);
    itemId = parseInt(itemId, 10) || 0;
    if (!importId || !itemId) return;
    if (!window.confirm('¿Eliminar esta línea del borrador?')) return;

    persistInvoiceReviewDraft()
    .catch(function() { return null; })
    .then(function() {
        var fd = new FormData();
        fd.append('csrf_token', (window.SeriCsrf && SeriCsrf.get) ? SeriCsrf.get() : (window.poCsrfToken || ''));
        fd.append('import_id', String(importId));
        fd.append('item_id', String(itemId));
        return fetch(window.poInvoiceRemoveLineUrl || (window.comprasBase + '?action=invoice_remove_line'), {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d || !d.success) throw new Error((d && d.message) || 'No se pudo eliminar');
        var linked = document.getElementById('reviewLinkedOrderId');
        var linkedVal = linked ? linked.value : '';
        renderInvoiceReview(d.import, d.items || []);
        if (linkedVal) {
            var sel = document.getElementById('reviewLinkedOrderId');
            if (sel) sel.value = linkedVal;
        }
        if (typeof showAlert === 'function') showAlert(d.message || 'Línea eliminada', 'success');
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') showAlert(err.message || 'Error', 'error');
    });
}

function upsertPoProduct(p) {
    if (!p || !p.id) return;
    window.poProducts = window.poProducts || [];
    var found = false;
    for (var i = 0; i < window.poProducts.length; i++) {
        if (String(window.poProducts[i].id) === String(p.id)) {
            window.poProducts[i] = Object.assign({}, window.poProducts[i], {
                sale_price: p.sale_price != null ? parseFloat(p.sale_price) || 0 : window.poProducts[i].sale_price,
                purchase_price: p.purchase_price != null ? parseFloat(p.purchase_price) || 0 : window.poProducts[i].purchase_price
            }, p);
            found = true;
            break;
        }
    }
    if (!found) {
        window.poProducts.push({
            id: parseInt(p.id, 10),
            code: p.code || '',
            barcode: p.barcode || '',
            name: p.name || '',
            purchase_price: parseFloat(p.purchase_price) || 0,
            sale_price: parseFloat(p.sale_price) || 0,
            tax_rate: parseFloat(p.tax_rate) || 0
        });
        window.poProducts.sort(function(a, b) {
            return String(a.name || '').localeCompare(String(b.name || ''), 'es', { sensitivity: 'base' });
        });
    }
    window._poProductOptionsBase = null;
    window._invPickerIdx = null;
}

function openQuickProductModal() {
    var modal = document.getElementById('quickProductModal');
    var form = document.getElementById('quickProductForm');
    if (!modal || !form) return;
    form.reset();
    var search = document.getElementById('irProductSearch');
    var nameEl = document.getElementById('qpName');
    if (nameEl && search && search.value && !poFindExactProduct(search.value)) {
        nameEl.value = String(search.value).trim();
    }
    var taxEl = document.getElementById('qpTax');
    if (taxEl) taxEl.value = String(window.poDefaultTaxRate != null ? window.poDefaultTaxRate : 0);
    var unitEl = document.getElementById('qpUnit');
    if (unitEl && !unitEl.value) unitEl.value = 'UND';
    var minEl = document.getElementById('qpMinStock');
    if (minEl && !minEl.value) minEl.value = '5';
    if (window.SeriMoney && typeof SeriMoney.enhanceAll === 'function') {
        SeriMoney.enhanceAll(form);
    }
    modal.style.display = 'flex';
    if (nameEl) setTimeout(function() { nameEl.focus(); }, 50);
}

function closeQuickProductModal() {
    var modal = document.getElementById('quickProductModal');
    if (modal) modal.style.display = 'none';
}

function submitQuickProduct(ev) {
    if (ev && ev.preventDefault) ev.preventDefault();
    var form = document.getElementById('quickProductForm');
    if (!form || !window.poQuickProductUrl) return false;
    if (window.SeriMoney && typeof SeriMoney.normalizeForm === 'function') {
        SeriMoney.normalizeForm(form);
    }
    var btn = document.getElementById('qpSubmitBtn');
    var prev = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Creando…'; }
    var fd = new FormData(form);
    fetch(window.poQuickProductUrl, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d || !d.success || !d.product) {
            throw new Error((d && d.message) || 'No se pudo crear el producto');
        }
        upsertPoProduct(d.product);
        closeQuickProductModal();
        if (typeof showAlert === 'function') {
            showAlert(d.message || 'Producto creado', 'success');
        }
        addInvoiceManualProduct(parseInt(d.product.id, 10));
    })
    .catch(function(err) {
        if (typeof showAlert === 'function') showAlert(err.message || 'Error', 'error');
    })
    .finally(function() {
        if (btn) { btn.disabled = false; btn.textContent = prev || 'Crear y agregar a la factura'; }
        if (window.SeriMoney && typeof SeriMoney.restoreForm === 'function') {
            SeriMoney.restoreForm(form);
        }
    });
    return false;
}

function poToday() {
    var d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
}
/** Normaliza fechas de BD (DATE/DATETIME) a YYYY-MM-DD para <input type="date"> */
function poIsoDate(v) {
    if (v == null || v === '') return '';
    var s = String(v).trim();
    var m = s.match(/^(\d{4}-\d{2}-\d{2})/);
    return m ? m[1] : '';
}
function poRememberedDate() {
    try {
        var v = localStorage.getItem(window.poWarehouseKey);
        if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) return v;
    } catch (e) {}
    return poToday();
}
function poRemember(v) {
    if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
        try { localStorage.setItem(window.poWarehouseKey, v); } catch (e) {}
    }
}
/** Prioridad: guardada en borrador → última usada → fecha factura → hoy. Nunca antes que la factura. */
function poDefaultWarehouseDate(imp) {
    var fromInv = poIsoDate(imp && imp.invoice_date);
    var fromImp = poIsoDate(imp && imp.warehouse_date);
    var remembered = poRememberedDate();
    var candidate = fromImp || remembered || fromInv || poToday();
    if (fromInv && candidate < fromInv) candidate = fromInv;
    return candidate;
}

function productOptionsHtml(selected) {
    // Lazy: solo la opción actual. El catálogo completo se carga al enfocar el select
    // (evita congelar el modal con miles de <option> × N líneas).
    var h = '<option value="">Seleccionar producto</option>';
    var sel = selected ? String(selected) : '';
    if (sel) {
        var p = poFindProductById(sel);
        if (p) {
            var label = (p.code ? p.code + ' — ' : '') + p.name + (p.barcode ? ' · EAN ' + p.barcode : '');
            h += '<option value="' + p.id + '" data-cost="' + p.purchase_price + '" data-sale="' + (p.sale_price || 0) + '" data-code="' + esc(p.code || '') + '" data-barcode="' + esc(p.barcode || '') + '" selected>' +
                esc(label) + '</option>';
        } else {
            h += '<option value="' + esc(sel) + '" selected>#' + esc(sel) + '</option>';
        }
    }
    return h;
}

function poFindProductById(id) {
    var sid = String(id || '');
    if (!sid) return null;
    var found = null;
    (window.poProducts || []).some(function(p) {
        if (String(p.id) === sid) { found = p; return true; }
        return false;
    });
    return found;
}

function poFullProductOptionsHtml(selected) {
    if (!window._poProductOptionsBase) {
        var base = '<option value="">Seleccionar producto</option>';
        (window.poProducts || []).forEach(function(p) {
            var label = (p.code ? p.code + ' — ' : '') + p.name + (p.barcode ? ' · EAN ' + p.barcode : '');
            base += '<option value="' + p.id + '" data-cost="' + p.purchase_price + '" data-sale="' + (p.sale_price || 0) + '" data-code="' + esc(p.code || '') + '" data-barcode="' + esc(p.barcode || '') + '">' +
                esc(label) + '</option>';
        });
        window._poProductOptionsBase = base;
    }
    var h = window._poProductOptionsBase;
    var sel = selected ? String(selected) : '';
    if (sel) {
        h = h.replace('value="' + sel + '"', 'value="' + sel + '" selected');
    }
    return h;
}

function bindInvoiceProductSelectsLazy() {
    var body = document.getElementById('invoiceReviewBody');
    if (!body || body.dataset.productSelectsBound === '1') return;
    body.dataset.productSelectsBound = '1';
    body.addEventListener('focusin', function(e) {
        var t = e.target;
        if (!t || t.tagName !== 'SELECT' || !/\[matched_product_id\]$/.test(t.name || '')) return;
        if (t.dataset.fullOptions === '1') return;
        var selected = t.value;
        var keep = t.value;
        t.innerHTML = poFullProductOptionsHtml(selected);
        t.value = keep;
        t.dataset.fullOptions = '1';
    });
}

/* ---------- Buscador interno de «Producto en catálogo» (revisión de factura) ---------- */
function invPickerNorm(s) {
    s = String(s || '').toLowerCase();
    return s.normalize ? s.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : s;
}
function invPickerLabel(p) {
    return (p.code ? p.code + ' — ' : '') + p.name + (p.barcode ? ' · EAN ' + p.barcode : '');
}
function invPickerIndex() {
    var list = window.poProducts || [];
    if (!window._invPickerIdx || window._invPickerIdx.length !== list.length) {
        window._invPickerIdx = list.map(function(p) {
            return {
                p: p,
                code: invPickerNorm(p.code),
                ean: invPickerNorm(p.barcode),
                name: invPickerNorm(p.name),
                all: invPickerNorm([p.code, p.barcode, p.name].filter(Boolean).join(' '))
            };
        });
    }
    return window._invPickerIdx;
}
/** Búsqueda por SKU, EAN o nombre (todas las palabras). Exactos y prefijos primero. */
function invPickerSearch(q, limit) {
    var nq = invPickerNorm(q).trim();
    var words = nq.split(/\s+/).filter(Boolean);
    if (!words.length) return [];
    var out = [];
    invPickerIndex().forEach(function(r) {
        for (var i = 0; i < words.length; i++) {
            if (r.all.indexOf(words[i]) === -1) return;
        }
        var score = 0;
        if (r.code === nq || r.ean === nq) score = 100;
        else if (r.code.indexOf(nq) === 0 || r.ean.indexOf(nq) === 0) score = 60;
        else if (r.name.indexOf(nq) === 0) score = 40;
        else if (r.name.indexOf(nq) !== -1) score = 20;
        out.push({ p: r.p, s: score });
    });
    out.sort(function(a, b) { return b.s - a.s || String(a.p.name).localeCompare(String(b.p.name)); });
    return out.slice(0, limit || 80).map(function(x) { return x.p; });
}
/** Sin texto: productos cuyo nombre comparte palabras con la descripción / SKU / EAN de la línea. */
function invPickerSuggest(tr) {
    if (!tr) return [];
    var desc = tr.querySelector('input[name$="[description]"]');
    var sku = tr.querySelector('input[name$="[supplier_sku]"]');
    var ean = tr.querySelector('input[name$="[barcode]"]');
    var exact = [];
    [ean && ean.value, sku && sku.value].forEach(function(v) {
        var nv = invPickerNorm(v).trim();
        if (!nv) return;
        invPickerIndex().forEach(function(r) {
            if ((r.ean === nv || r.code === nv) && exact.indexOf(r.p) === -1) exact.push(r.p);
        });
    });
    var tokens = invPickerNorm(desc ? desc.value : '').split(/[^a-z0-9]+/).filter(function(t) { return t.length >= 2; });
    var scored = [];
    if (tokens.length) {
        invPickerIndex().forEach(function(r) {
            if (exact.indexOf(r.p) !== -1) return;
            var hits = 0;
            tokens.forEach(function(t) { if (r.name.indexOf(t) !== -1) hits++; });
            if (hits > 0) scored.push({ p: r.p, s: hits });
        });
        scored.sort(function(a, b) { return b.s - a.s || String(a.p.name).localeCompare(String(b.p.name)); });
    }
    return exact.concat(scored.slice(0, 40).map(function(x) { return x.p; }));
}

function invPickerClose() {
    var pop = document.getElementById('invProdPicker');
    if (pop) pop.remove();
    window._invPickerSelect = null;
}

function invPickerChoose(select, product) {
    if (!select) return;
    var val = product ? String(product.id) : '';
    if (product) {
        var opt = null;
        for (var i = 0; i < select.options.length; i++) {
            if (select.options[i].value === val) { opt = select.options[i]; break; }
        }
        if (!opt) {
            opt = document.createElement('option');
            opt.value = val;
            opt.textContent = invPickerLabel(product);
            opt.setAttribute('data-cost', product.purchase_price);
            opt.setAttribute('data-sale', product.sale_price || 0);
            opt.setAttribute('data-code', product.code || '');
            opt.setAttribute('data-barcode', product.barcode || '');
            select.appendChild(opt);
        }
    }
    select.value = val;
    var tr = select.closest('tr');
    if (tr) {
        tr.dataset.pid = val;
        tr.dataset.curCost = product ? (parseFloat(product.purchase_price) || 0) : 0;
        var act = tr.querySelector('select[name$="[row_action]"]');
        if (act && product && act.value === 'create_product') act.value = 'add_stock';
        applyCatalogSaleToInvoiceRow(tr, product);
    }
    select.dispatchEvent(new Event('input', { bubbles: true }));
    select.dispatchEvent(new Event('change', { bubbles: true }));
    invPickerClose();
}

/** Al emparejar producto: poner P. venta del catálogo en la línea. */
function applyCatalogSaleToInvoiceRow(tr, product) {
    if (!tr) return;
    var saleEl = tr.querySelector('input[name$="[sale_price]"]');
    if (!saleEl) return;
    var sale = product ? (parseFloat(product.sale_price) || 0) : 0;
    if (sale > 0.009) {
        saleEl.value = window.SeriMoney ? SeriMoney.format(sale) : String(sale);
        saleEl.dataset.fromCatalog = '1';
    } else {
        saleEl.value = '';
        saleEl.dataset.fromCatalog = '0';
    }
}

function invPickerOpen(select) {
    invPickerClose();
    window._invPickerSelect = select;
    var tr = select.closest('tr');
    var pop = document.createElement('div');
    pop.id = 'invProdPicker';
    pop.className = 'inv-prod-picker';
    pop.innerHTML =
        '<input type="search" class="form-control inv-prod-picker__q" autocomplete="off" placeholder="Buscar por SKU, EAN o nombre…">' +
        '<div class="inv-prod-picker__hint"></div>' +
        '<ul class="inv-prod-picker__list" role="listbox"></ul>';
    document.body.appendChild(pop);

    var r = select.getBoundingClientRect();
    var width = Math.max(r.width, 440);
    var left = Math.min(r.left, window.innerWidth - width - 8);
    pop.style.width = width + 'px';
    pop.style.left = Math.max(8, left) + 'px';
    var below = window.innerHeight - r.bottom;
    if (below < 300 && r.top > below) {
        pop.style.bottom = (window.innerHeight - r.top + 2) + 'px';
        pop.style.maxHeight = Math.min(420, r.top - 10) + 'px';
    } else {
        pop.style.top = (r.bottom + 2) + 'px';
        pop.style.maxHeight = Math.min(420, below - 10) + 'px';
    }

    var q = pop.querySelector('.inv-prod-picker__q');
    var list = pop.querySelector('.inv-prod-picker__list');
    var hint = pop.querySelector('.inv-prod-picker__hint');
    var items = [];
    var active = -1;

    function setActive(i) {
        var lis = list.querySelectorAll('li[data-idx]');
        if (!lis.length) { active = -1; return; }
        active = Math.max(0, Math.min(lis.length - 1, i));
        lis.forEach(function(li, k) { li.classList.toggle('is-active', k === active); });
        lis[active].scrollIntoView({ block: 'nearest' });
    }
    function render() {
        var term = q.value.trim();
        items = term ? invPickerSearch(term, 80) : invPickerSuggest(tr);
        var current = select.value;
        var h = '<li data-clear="1" class="inv-prod-picker__clear">— Sin producto (crear nuevo / elegir después) —</li>';
        items.forEach(function(p, i) {
            h += '<li data-idx="' + i + '" role="option"' + (String(p.id) === current ? ' class="is-selected"' : '') + '>' +
                '<span class="inv-prod-picker__name">' + esc(p.name) + '</span>' +
                '<span class="inv-prod-picker__meta">' + (p.code ? 'SKU ' + esc(p.code) : '') +
                (p.barcode ? ' · EAN ' + esc(p.barcode) : '') + '</span></li>';
        });
        list.innerHTML = h;
        if (term) {
            hint.textContent = items.length ? (items.length >= 80 ? 'Primeros 80 resultados: afine la búsqueda' : items.length + ' resultado(s)') : 'Sin resultados para «' + term + '»';
        } else {
            hint.textContent = items.length ? 'Sugeridos según la descripción de la línea · escriba para buscar en todo el catálogo' : 'Escriba SKU, EAN o nombre para buscar';
        }
        setActive(items.length ? 0 : -1);
    }

    q.addEventListener('input', render);
    q.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
        else if (e.key === 'Enter') {
            e.preventDefault();
            if (active >= 0 && items[active]) invPickerChoose(select, items[active]);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            invPickerClose();
        }
    });
    list.addEventListener('mousedown', function(e) { e.preventDefault(); });
    list.addEventListener('click', function(e) {
        var li = e.target.closest('li');
        if (!li) return;
        if (li.dataset.clear === '1') { invPickerChoose(select, null); return; }
        var p = items[parseInt(li.dataset.idx, 10)];
        if (p) invPickerChoose(select, p);
    });
    render();
    q.focus();
}

function bindInvoiceProductPicker() {
    if (window._invProdPickerBound) return;
    window._invProdPickerBound = true;
    var isProductSelect = function(t) {
        return t && t.tagName === 'SELECT' && /\[matched_product_id\]$/.test(t.name || '')
            && !!t.closest('#invoiceReviewBody');
    };
    document.addEventListener('mousedown', function(e) {
        var t = e.target;
        if (isProductSelect(t)) {
            e.preventDefault();
            if (window._invPickerSelect === t) { invPickerClose(); return; }
            invPickerOpen(t);
            return;
        }
        var pop = document.getElementById('invProdPicker');
        if (pop && !pop.contains(t)) invPickerClose();
    }, true);
    document.addEventListener('keydown', function(e) {
        var t = e.target;
        if (!isProductSelect(t)) return;
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'F4' || (e.altKey && e.key === 'ArrowDown')) {
            e.preventDefault();
            invPickerOpen(t);
        }
    }, true);
    document.addEventListener('scroll', function(e) {
        var pop = document.getElementById('invProdPicker');
        if (pop && !pop.contains(e.target)) invPickerClose();
    }, true);
    window.addEventListener('resize', invPickerClose);
}

function poProductSearchText(p) {
    return [p.code, p.barcode, p.name].filter(Boolean).join(' ').toLowerCase();
}

function poFindExactProduct(code) {
    var codeLc = String(code || '').trim().toLowerCase();
    if (!codeLc) return null;
    var found = null;
    (window.poProducts || []).some(function(p) {
        if (String(p.code || '').toLowerCase() === codeLc || String(p.barcode || '').toLowerCase() === codeLc) {
            found = p;
            return true;
        }
        return false;
    });
    return found;
}

function poFilterProducts(q) {
    q = String(q || '').trim().toLowerCase();
    if (!q) return [];
    var out = [];
    (window.poProducts || []).forEach(function(p) {
        if (poProductSearchText(p).indexOf(q) !== -1) out.push(p);
    });
    return out.slice(0, 40);
}

function preparePurchaseItems() {
    var rows = document.querySelectorAll('#poItems .po-item-row');
    if (!rows.length) {
        if (typeof showAlert === 'function') showAlert('Agregue al menos un producto a la orden', 'error');
        return false;
    }
    var ok = false;
    rows.forEach(function(row) {
        var pid = row.querySelector('input[name="product_id[]"], select[name="product_id[]"]');
        var qty = row.querySelector('input[name="quantity[]"]');
        var val = pid ? (pid.value || '') : '';
        if (parseInt(val, 10) > 0 && qty && parseFloat(qty.value) > 0) ok = true;
    });
    if (!ok) {
        if (typeof showAlert === 'function') showAlert('Seleccione producto y cantidad válidos', 'error');
        return false;
    }
    return true;
}

function addPoItem(prefill) {
    prefill = prefill || {};
    var wrap = document.createElement('div');
    wrap.className = 'po-item-row';
    wrap.style.cssText = 'display:grid;grid-template-columns:2.2fr 0.6fr 0.9fr 0.6fr 0.9fr auto;gap:8px;margin-bottom:8px;align-items:end;';
    var selectedId = prefill.product_id || '';
    var selectedLabel = '';
    if (selectedId) {
        var found = (window.poProducts || []).find(function(p) { return String(p.id) === String(selectedId); });
        if (found) {
            selectedLabel = (found.code ? found.code + ' — ' : '') + found.name;
        }
    }
    wrap.innerHTML =
        '<div class="form-group" style="margin:0;position:relative;"><label>Producto <span class="field-tip" data-tip="Producto del catálogo a pedir. Use buscar o el escáner EAN/SKU." tabindex="0">?</span></label>' +
        '<input type="hidden" name="product_id[]" class="po-product-id" value="' + esc(selectedId) + '" required>' +
        '<input type="search" class="form-control po-product-search" autocomplete="off" placeholder="Buscar producto…" value="' + esc(selectedLabel) + '">' +
        '<ul class="combobox-list po-row-suggest" hidden></ul></div>' +
        '<div class="form-group" style="margin:0;"><label>Cant. <span class="field-tip" data-tip="Unidades solicitadas al proveedor. Aún no afectan el inventario." tabindex="0">?</span></label>' +
        '<input type="number" name="quantity[]" class="form-control" min="1" value="' + (prefill.quantity || 1) + '" required></div>' +
        '<div class="form-group" style="margin:0;"><label>Costo u. <span class="field-tip" data-tip="Costo unitario estimado de compra. Se ajusta al recibir o cargar la factura real." tabindex="0">?</span></label>' +
        '<input type="text" inputmode="decimal" name="unit_cost[]" class="form-control money-input" data-money="1" value="' + (prefill.unit_cost != null ? (window.SeriMoney ? SeriMoney.format(prefill.unit_cost) : prefill.unit_cost) : '0') + '" required></div>' +
        '<div class="form-group" style="margin:0;"><label>IVA % <span class="field-tip" data-tip="Tarifa de IVA descontable estimada. Hereda del producto o de Configuración; se confirma en la recepción/factura." tabindex="0">?</span></label>' +
        '<input type="number" step="0.01" name="tax_rate[]" class="form-control" min="0" value="' + (prefill.tax_rate != null ? prefill.tax_rate : (window.poDefaultTaxRate != null ? window.poDefaultTaxRate : 0)) + '"></div>' +
        '<div class="form-group" style="margin:0;"><label>Total línea</label><div class="po-line-total">$ 0</div></div>' +
        '<button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove();poRecalcTotals();" title="Quitar línea">✕</button>';
    document.getElementById('poItems').appendChild(wrap);
    bindPoRowSearch(wrap);
    if (window.SeriMoney && typeof SeriMoney.enhanceAll === 'function') {
        SeriMoney.enhanceAll(wrap);
    } else if (window.SeriMoney && typeof SeriMoney.enhance === 'function') {
        var costEl = wrap.querySelector('input[name="unit_cost[]"]');
        if (costEl) SeriMoney.enhance(costEl);
    }
    poRecalcTotals();
}

function poParseMoney(v) {
    if (window.SeriMoney && typeof SeriMoney.parse === 'function') return SeriMoney.parse(v) || 0;
    var s = String(v == null ? '' : v).trim();
    if (s.indexOf(',') !== -1) s = s.replace(/\./g, '').replace(',', '.');
    return parseFloat(s) || 0;
}

function poFormatMoney(n) {
    var r = Math.round(n * 100) / 100;
    return '$ ' + (window.SeriMoney && typeof SeriMoney.format === 'function'
        ? SeriMoney.format(r)
        : r.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
}

function poRecalcTotals() {
    var rows = document.querySelectorAll('#poItems .po-item-row');
    var subtotal = 0, tax = 0, units = 0;
    rows.forEach(function(row) {
        var qtyEl = row.querySelector('input[name="quantity[]"]');
        var costEl = row.querySelector('input[name="unit_cost[]"]');
        var taxEl = row.querySelector('input[name="tax_rate[]"]');
        var qty = qtyEl ? (parseFloat(qtyEl.value) || 0) : 0;
        var cost = costEl ? poParseMoney(costEl.value) : 0;
        var rate = taxEl ? (parseFloat(String(taxEl.value).replace(',', '.')) || 0) : 0;
        var base = Math.round(qty * cost * 100) / 100;
        var lineTax = Math.round(base * rate) / 100;
        subtotal += base;
        tax += lineTax;
        units += qty;
        var out = row.querySelector('.po-line-total');
        if (out) out.textContent = poFormatMoney(base + lineTax);
    });
    var setText = function(id, text) {
        var el = document.getElementById(id);
        if (el) el.textContent = text;
    };
    setText('poTotalSubtotal', poFormatMoney(subtotal));
    setText('poTotalTax', poFormatMoney(tax));
    setText('poTotalGrand', poFormatMoney(subtotal + tax));
    setText('poTotalsCount', rows.length
        ? '(' + rows.length + (rows.length === 1 ? ' línea' : ' líneas') + ' · ' + units + ' und.)'
        : '');
}

(function() {
    var items = document.getElementById('poItems');
    if (!items) return;
    items.addEventListener('input', poRecalcTotals);
    items.addEventListener('change', poRecalcTotals);
})();

function bindPoRowSearch(wrap) {
    var hidden = wrap.querySelector('.po-product-id');
    var input = wrap.querySelector('.po-product-search');
    var list = wrap.querySelector('.po-row-suggest');
    if (!hidden || !input || !list || input.dataset.bound === '1') return;
    input.dataset.bound = '1';

    function closeList() { list.hidden = true; }
    function openList() { list.hidden = false; }
    function render(q) {
        var matches = poFilterProducts(q);
        if (!matches.length) {
            list.innerHTML = '<li class="combobox-option" style="opacity:.7;cursor:default;">Sin coincidencias</li>';
            openList();
            return;
        }
        list.innerHTML = matches.map(function(p) {
            var label = (p.code ? p.code + ' — ' : '') + p.name + (p.barcode ? ' · ' + p.barcode : '');
            return '<li class="combobox-option" data-id="' + p.id + '" data-cost="' + p.purchase_price + '" data-tax="' + (p.tax_rate != null ? p.tax_rate : '') + '" data-label="' + esc(label) + '">' +
                esc(p.name) +
                '<small>' + esc((p.code || '') + (p.barcode ? ' · EAN ' + p.barcode : '')) + '</small></li>';
        }).join('');
        openList();
    }
    function pick(li) {
        if (!li || !li.getAttribute('data-id')) return;
        hidden.value = li.getAttribute('data-id') || '';
        input.value = li.getAttribute('data-label') || '';
        var cost = li.getAttribute('data-cost') || '0';
        var costInput = wrap.querySelector('input[name="unit_cost[]"]');
        if (costInput) {
            costInput.value = window.SeriMoney ? SeriMoney.format(cost) : cost;
        }
        var taxInput = wrap.querySelector('input[name="tax_rate[]"]');
        if (taxInput && li.getAttribute('data-tax') !== null && li.getAttribute('data-tax') !== '') {
            taxInput.value = li.getAttribute('data-tax');
        }
        closeList();
        poRecalcTotals();
    }

    input.addEventListener('focus', function() { render(input.value); });
    input.addEventListener('input', function() {
        hidden.value = '';
        render(input.value);
    });
    list.addEventListener('mousedown', function(e) {
        var li = e.target.closest('.combobox-option');
        if (!li || !li.getAttribute('data-id')) return;
        e.preventDefault();
        pick(li);
    });
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeList(); return; }
        if (e.key === 'Enter') {
            e.preventDefault();
            var exact = poFindExactProduct(input.value);
            if (exact) {
                hidden.value = String(exact.id);
                input.value = (exact.code ? exact.code + ' — ' : '') + exact.name;
                var costInput = wrap.querySelector('input[name="unit_cost[]"]');
                if (costInput) costInput.value = window.SeriMoney ? SeriMoney.format(exact.purchase_price || 0) : (exact.purchase_price || 0);
                var taxInput = wrap.querySelector('input[name="tax_rate[]"]');
                if (taxInput && exact.tax_rate != null) taxInput.value = exact.tax_rate;
                closeList();
                poRecalcTotals();
                return;
            }
            var first = list.querySelector('.combobox-option[data-id]');
            if (first && !list.hidden) pick(first);
        }
    });
    document.addEventListener('click', function(e) {
        if (!wrap.contains(e.target)) closeList();
    });
}

function onPoProductChange(sel) {
    var opt = sel.options[sel.selectedIndex];
    var cost = opt ? opt.getAttribute('data-cost') : '0';
    var row = sel.closest('.po-item-row');
    if (row) {
        var costInput = row.querySelector('input[name="unit_cost[]"]');
        if (costInput) {
            var c = cost || 0;
            costInput.value = window.SeriMoney ? SeriMoney.format(c) : c;
        }
    }
    poRecalcTotals();
}

function setPurchaseModalActions(isEdit, status) {
    var draftBtn = document.getElementById('poSaveDraftBtn');
    var submitBtn = document.getElementById('poSaveOrderBtn');
    var draft = document.getElementById('poSaveAsDraft');
    if (isEdit && status === 'ordered') {
        if (draftBtn) draftBtn.style.display = 'none';
        if (draft) draft.value = '0';
        if (submitBtn) submitBtn.textContent = 'Guardar cambios';
    } else if (isEdit && status === 'draft') {
        if (draftBtn) draftBtn.style.display = '';
        if (draft) draft.value = '1';
        if (submitBtn) submitBtn.textContent = 'Guardar borrador';
    } else {
        if (draftBtn) draftBtn.style.display = '';
        if (draft) draft.value = '0';
        if (submitBtn) submitBtn.textContent = 'Guardar y generar OC';
    }
}

function resetPurchaseModal() {
    var form = document.getElementById('purchaseForm');
    if (form) {
        form.reset();
        form.action = '<?php echo $viewInstance->route('app/compras'); ?>?action=create';
    }
    document.getElementById('poItems').innerHTML = '';
    var from = document.getElementById('poDuplicatedFromId');
    if (from) from.value = '';
    var editId = document.getElementById('poEditId');
    if (editId) editId.value = '';
    var draft = document.getElementById('poSaveAsDraft');
    if (draft) draft.value = '0';
    var title = document.getElementById('purchaseModalTitle');
    if (title) title.textContent = 'Nueva orden de compra';
    var hint = document.getElementById('purchaseModalHint');
    if (hint) hint.style.display = 'none';
    document.getElementById('poOrderDate').value = poToday();
    var exp = document.getElementById('poExpectedDate');
    if (exp) exp.value = '';
    var search = document.getElementById('poProductSearch');
    if (search) search.value = '';
    var suggest = document.getElementById('poProductSuggest');
    if (suggest) { suggest.hidden = true; suggest.innerHTML = ''; }
    setPurchaseModalActions(false, null);
    poRecalcTotals();
}

function editPurchase(id) {
    fetch(window.poDetailUrl + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return showAlert(d.message || 'No encontrada', 'error');
            var o = d.order || {};
            if (!['draft', 'ordered'].includes(String(o.status || ''))) {
                return showAlert('Solo se editan OC en borrador u ordenadas', 'warning');
            }
            var items = o.items || [];
            resetPurchaseModal();
            var form = document.getElementById('purchaseForm');
            if (form) form.action = '<?php echo $viewInstance->route('app/compras'); ?>?action=update';
            var editId = document.getElementById('poEditId');
            if (editId) editId.value = String(o.id || id);
            var title = document.getElementById('purchaseModalTitle');
            if (title) title.textContent = 'Editar orden ' + (o.order_number || ('#' + id));
            var supplier = document.getElementById('poSupplierId');
            if (supplier && o.supplier_id) supplier.value = String(o.supplier_id);
            document.getElementById('poOrderDate').value = (o.order_date || poToday()).toString().substr(0, 10);
            var exp = document.getElementById('poExpectedDate');
            if (exp) exp.value = (o.expected_date || '').toString().substr(0, 10);
            var notes = document.getElementById('poNotes');
            if (notes) notes.value = o.notes || '';
            setPurchaseModalActions(true, String(o.status || 'ordered'));
            if (!items.length) {
                addPoItem();
            } else {
                items.forEach(function(it) {
                    addPoItem({
                        product_id: it.product_id || '',
                        quantity: it.quantity || 1,
                        unit_cost: it.unit_cost || 0,
                        tax_rate: it.tax_rate != null ? it.tax_rate : (window.poDefaultTaxRate != null ? window.poDefaultTaxRate : 0)
                    });
                });
            }
            document.getElementById('purchaseModal').style.display = 'flex';
        })
        .catch(function() { showAlert('No se pudo cargar la OC', 'error'); });
}

function openPurchaseModal() {
    resetPurchaseModal();
    document.getElementById('purchaseModal').style.display = 'flex';
    setTimeout(function() {
        var search = document.getElementById('poProductSearch');
        if (search) search.focus();
    }, 80);
}

function duplicatePurchase(id) {
    fetch(window.poDetailUrl + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return showAlert(d.message || 'No encontrada', 'error');
            var o = d.order || {};
            var items = o.items || [];
            resetPurchaseModal();
            var title = document.getElementById('purchaseModalTitle');
            if (title) title.textContent = 'Duplicar orden de compra';
            var hint = document.getElementById('purchaseModalHint');
            if (hint) hint.style.display = 'block';
            var from = document.getElementById('poDuplicatedFromId');
            if (from) from.value = String(o.id || id);
            var supplier = document.getElementById('poSupplierId');
            if (supplier && o.supplier_id) supplier.value = String(o.supplier_id);
            document.getElementById('poOrderDate').value = poToday();
            var exp = document.getElementById('poExpectedDate');
            if (exp) exp.value = (o.expected_date || '').toString().substr(0, 10);
            var notes = document.getElementById('poNotes');
            if (notes) {
                var base = (o.notes || '').trim();
                var prefix = 'Copia de ' + (o.order_number || ('#' + id));
                notes.value = base ? (prefix + ' · ' + base) : prefix;
            }
            if (!items.length) {
                addPoItem();
            } else {
                items.forEach(function(it) {
                    addPoItem({
                        product_id: it.product_id || '',
                        quantity: it.quantity || 1,
                        unit_cost: it.unit_cost || 0,
                        tax_rate: it.tax_rate != null ? it.tax_rate : (window.poDefaultTaxRate != null ? window.poDefaultTaxRate : 0)
                    });
                });
            }
            document.getElementById('purchaseModal').style.display = 'flex';
        })
        .catch(function() { showAlert('No se pudo cargar la OC para duplicar', 'error'); });
}

function openReceiveModal(id, number) {
    document.getElementById('receiveOrderId').value = id;
    document.getElementById('receiveOrderLabel').textContent = 'OC ' + number;
    var wh = document.getElementById('receiveWarehouseDate');
    wh.value = poRememberedDate();
    wh.onchange = function() { poRemember(wh.value); };
    var invDate = document.getElementById('receiveInvoiceDate');
    if (invDate) invDate.value = poToday();
    var due = document.getElementById('receiveDueDate');
    if (due) due.value = '';
    var disc = document.getElementById('receiveEarlyDiscount');
    if (disc) disc.value = '0';
    var comPct = document.getElementById('receiveCommercialPct');
    if (comPct) comPct.value = '';
    var comAmt = document.getElementById('receiveCommercialAmt');
    if (comAmt) comAmt.value = '';
    var netAdjRecv = document.getElementById('receiveNetAdjustment');
    if (netAdjRecv) netAdjRecv.value = '';
    var tgtRecv = document.getElementById('receiveTargetNet');
    if (tgtRecv) tgtRecv.value = '';
    window._receivePayableBeforeAdj = null;
    window._receiveNetDrive = 'adj';
    syncInvoiceCashSourceUi('receive');
    document.getElementById('receiveModal').style.display = 'flex';
    fetch(window.poDetailUrl + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d || !d.success || !d.order) return;
            var o = d.order;
            var total = parseFloat(o.total) || 0;
            var adj = parseFloat(o.net_adjustment) || 0;
            window._receivePayableBeforeAdj = Math.round((total - adj) * 100) / 100;
            if (netAdjRecv && Math.abs(adj) > 0.009) {
                netAdjRecv.value = formatNetAdjDisplay(adj);
            }
            if (tgtRecv && (Math.abs(adj) > 0.009 || total > 0.009)) {
                tgtRecv.value = formatTargetNetDisplay(total);
            }
        })
        .catch(function() {});
}

/** Origen efectivo en carga/recepción/edición de factura (misma lógica que abonos). */
function syncInvoiceCashSourceUi(scope) {
    var map = {
        upload: {
            mode: 'uploadPaymentMode', wrap: 'uploadCashSourceWrap', other: 'uploadCashOtherWrap',
            warn: 'uploadCashOriginWarn', drawer: 'uploadCashDrawer', otherR: 'uploadCashOther', note: 'uploadCashSourceNote'
        },
        receive: {
            mode: 'receivePaymentMode', wrap: 'receiveCashSourceWrap', other: 'receiveCashOtherWrap',
            warn: 'receiveCashOriginWarn', drawer: 'receiveCashDrawer', otherR: 'receiveCashOther', note: 'receiveCashSourceNote'
        },
        review: {
            mode: 'reviewPaymentMode', wrap: 'reviewCashSourceWrap', other: 'reviewCashOtherWrap',
            warn: 'reviewCashOriginWarn', drawer: 'reviewCashDrawer', otherR: 'reviewCashOther', note: 'reviewCashSourceNote'
        },
        edit: {
            mode: 'editInvPaymentMode', wrap: 'editCashSourceWrap', other: 'editCashOtherWrap',
            warn: 'editCashOriginWarn', drawer: 'editCashDrawer', otherR: 'editCashOther', note: 'editCashSourceNote'
        }
    };
    var ids = map[scope];
    if (!ids) return;
    var modeEl = document.getElementById(ids.mode);
    var wrap = document.getElementById(ids.wrap);
    if (!modeEl || !wrap) return;
    var isCash = String(modeEl.value || '') === 'cash';
    wrap.style.display = isCash ? '' : 'none';
    var drawerRadio = document.getElementById(ids.drawer);
    var otherRadio = document.getElementById(ids.otherR);
    var otherWrap = document.getElementById(ids.other);
    var warn = document.getElementById(ids.warn);
    var note = document.getElementById(ids.note);
    var isOther = isCash && otherRadio && otherRadio.checked;
    var isDrawer = isCash && drawerRadio && drawerRadio.checked;
    var noneChosen = isCash && !isOther && !isDrawer;
    if (otherWrap) otherWrap.style.display = isOther ? '' : 'none';
    if (warn) warn.style.display = noneChosen ? '' : 'none';
    if (noneChosen) {
        wrap.style.background = 'rgba(245, 158, 11, 0.10)';
        wrap.style.border = '1px solid var(--dmc-B45309, #B45309)';
        wrap.style.padding = '10px 12px';
    } else {
        wrap.style.background = '';
        wrap.style.border = '';
        wrap.style.padding = '';
    }
    if (note) {
        if (isOther) note.setAttribute('required', 'required');
        else {
            note.removeAttribute('required');
            if (!isCash) note.value = '';
        }
    }
    if (!isCash) {
        if (drawerRadio) drawerRadio.checked = false;
        if (otherRadio) otherRadio.checked = false;
    }
}

function assertInvoiceCashSource(scope) {
    var modeId = ({ upload: 'uploadPaymentMode', receive: 'receivePaymentMode', review: 'reviewPaymentMode', edit: 'editInvPaymentMode' })[scope];
    var modeEl = document.getElementById(modeId);
    if (!modeEl || String(modeEl.value || '') !== 'cash') return true;
    var prefix = ({ upload: 'upload', receive: 'receive', review: 'review', edit: 'edit' })[scope];
    var drawer = document.getElementById(prefix === 'edit' ? 'editCashDrawer' : (prefix + 'CashDrawer'));
    var other = document.getElementById(prefix === 'edit' ? 'editCashOther' : (prefix + 'CashOther'));
    var note = document.getElementById(prefix === 'edit' ? 'editCashSourceNote' : (prefix + 'CashSourceNote'));
    if (!(drawer && drawer.checked) && !(other && other.checked)) {
        if (typeof showAlert === 'function') showAlert('Indique el origen del efectivo (Caja u Otro).', 'error');
        else alert('Indique el origen del efectivo (Caja u Otro).');
        syncInvoiceCashSourceUi(scope);
        return false;
    }
    if (other && other.checked) {
        var txt = note ? String(note.value || '').trim() : '';
        if (txt.length < 5) {
            if (typeof showAlert === 'function') showAlert('Indique de dónde salió el efectivo (mín. 5 caracteres).', 'error');
            else alert('Indique de dónde salió el efectivo (mín. 5 caracteres).');
            if (note) note.focus();
            return false;
        }
    }
    return true;
}

function openEditInvoiceModal(data) {
    var modal = document.getElementById('editInvoiceModal');
    if (!modal || !data) return;
    document.getElementById('editInvId').value = data.id || 0;
    document.getElementById('editInvLabel').textContent =
        (data.order || '') + (data.invoice ? (' · Factura ' + data.invoice) : '');
    document.getElementById('editInvNumber').value = data.invoice || '';
    document.getElementById('editInvDate').value = data.invoice_date || '';
    document.getElementById('editInvDuePrinted').value = data.invoice_due_date || '';
    document.getElementById('editInvDueCxp').value = data.due_date || '';
    var modeEl = document.getElementById('editInvPaymentMode');
    modeEl.value = data.payment_mode || 'payable';
    var lock = !!data.lock_payment;
    modeEl.disabled = lock;
    var lockHint = document.getElementById('editInvPaymentLock');
    if (lockHint) lockHint.style.display = lock ? '' : 'none';
    var drawer = document.getElementById('editCashDrawer');
    var other = document.getElementById('editCashOther');
    var note = document.getElementById('editCashSourceNote');
    if (drawer) drawer.checked = false;
    if (other) other.checked = false;
    if (note) note.value = data.cash_source_note || '';
    if (String(data.payment_mode || '') === 'cash') {
        if (data.cash_from_drawer === 0) {
            if (other) other.checked = true;
        } else if (data.cash_from_drawer === 1) {
            if (drawer) drawer.checked = true;
        }
    }
    if (lock) {
        // Mantener el valor aunque el select esté disabled: campo hidden.
        var hidden = document.getElementById('editInvPaymentModeHidden');
        if (!hidden) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'payment_mode';
            hidden.id = 'editInvPaymentModeHidden';
            modeEl.parentNode.appendChild(hidden);
        }
        hidden.value = modeEl.value;
        modeEl.removeAttribute('name');
    } else {
        var oldHidden = document.getElementById('editInvPaymentModeHidden');
        if (oldHidden) oldHidden.remove();
        modeEl.setAttribute('name', 'payment_mode');
    }
    var wh = document.getElementById('editInvWhHint');
    if (wh) {
        wh.textContent = data.warehouse_date
            ? ('Recepción de bodega (no editable aquí): ' + data.warehouse_date)
            : '';
    }
    syncInvoiceCashSourceUi('edit');
    modal.style.display = 'flex';
}

function syncPayCashSourceUi() {
    var method = document.getElementById('payMethod');
    var wrap = document.getElementById('payCashSourceWrap');
    var otherWrap = document.getElementById('payCashOtherWrap');
    var drawerHint = document.getElementById('payCashDrawerHint');
    var note = document.getElementById('payCashSourceNote');
    var otherRadio = document.getElementById('payCashOther');
    var drawerRadio = document.getElementById('payCashDrawer');
    var warn = document.getElementById('payCashOriginWarn');
    if (!method || !wrap) return;
    var isCash = String(method.value || '') === 'cash';
    wrap.style.display = isCash ? '' : 'none';
    var isOther = isCash && otherRadio && otherRadio.checked;
    var isDrawer = isCash && drawerRadio && drawerRadio.checked;
    var noneChosen = isCash && !isOther && !isDrawer;
    if (otherWrap) otherWrap.style.display = isOther ? '' : 'none';
    if (drawerHint) drawerHint.style.display = isDrawer ? '' : 'none';
    if (warn) warn.style.display = noneChosen ? '' : 'none';
    // Resaltado: mientras no se elija el origen, la sección se marca en ámbar.
    if (noneChosen) {
        wrap.style.background = 'rgba(245, 158, 11, 0.10)';
        wrap.style.border = '1px solid var(--dmc-B45309, #B45309)';
        wrap.style.padding = '10px 12px';
    } else {
        wrap.style.background = '';
        wrap.style.border = '';
        wrap.style.padding = '';
    }
    if (note) {
        if (isOther) note.setAttribute('required', 'required');
        else {
            note.removeAttribute('required');
            note.value = '';
        }
    }
    syncPaySubmitState();
}

function syncPaySubmitState() {
    var method = document.getElementById('payMethod');
    var submit = document.getElementById('paySubmitBtn');
    if (!method || !submit) return;
    var isCash = String(method.value || '') === 'cash';
    if (!isCash) {
        // Si el bloqueo venía del origen del efectivo, se libera al cambiar de medio.
        if (submit.title) {
            submit.title = '';
            recalcPayTotals(false);
        }
        return;
    }
    var chosen = document.querySelector('input[name="cash_source"]:checked');
    if (!chosen) {
        submit.disabled = true;
        submit.title = 'Primero elija el origen del efectivo (Caja u Otro)';
    } else if (!submit.disabled || submit.title) {
        // Solo rehabilita si el bloqueo era por el origen (recalc manda en el resto).
        submit.title = '';
        recalcPayTotals(false);
    }
}

var payCtx = { total: 0, previous: 0, balance: 0 };

function payMoneyVal(id) {
    var el = document.getElementById(id);
    return el ? (poParseMoney(el.value) || 0) : 0;
}

var payDiscountDriver = 'pct'; // pct | amount | payment

function paySetMoneyField(el, value) {
    if (!el) return;
    el.value = window.SeriMoney ? SeriMoney.format(value) : Number(value).toFixed(2);
    if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(el);
}

function recalcPayTotals(autofillAmount, source) {
    var invoice = payMoneyVal('payInvoiceValue');
    var previous = payCtx.previous || 0;
    var pctEl = document.getElementById('payDiscountPct');
    var amtEl = document.getElementById('payDiscountAmount');
    var amountEl = document.getElementById('payAmount');
    var round2 = function (v) { return Math.round(v * 100) / 100; };
    var maxWithoutDisc = Math.max(0, round2(invoice - previous));
    var pct = pctEl ? parseFloat(String(pctEl.value).replace(',', '.')) || 0 : 0;
    if (pct < 0) pct = 0;
    if (pct > 100) pct = 100;
    var discount = 0;
    var amount = 0;
    var fromPayment = source === 'payment'
        || (source === 'invoice' && payDiscountDriver === 'payment')
        || (!source && payDiscountDriver === 'payment' && !autofillAmount);

    if (fromPayment) {
        // El abono manda: dcto. = lo que falta para liquidar (restante → $0).
        amount = round2(payMoneyVal('payAmount'));
        if (amount < 0) amount = 0;
        if (amount - maxWithoutDisc > 0.009) {
            discount = 0;
            pct = 0;
            if (pctEl) pctEl.value = '';
            if (amtEl) paySetMoneyField(amtEl, 0);
        } else {
            discount = round2(Math.max(0, maxWithoutDisc - amount));
            pct = invoice > 0.009 ? round2(discount / invoice * 100) : 0;
            if (pctEl) pctEl.value = discount > 0.009 ? String(pct) : '';
            if (amtEl) paySetMoneyField(amtEl, discount);
        }
    } else if (source === 'discountAmount'
        || (source === 'invoice' && payDiscountDriver === 'amount')) {
        // El monto de dcto. manda: se deriva el % y se puede autocompletar el abono.
        discount = round2(payMoneyVal('payDiscountAmount'));
        if (discount < 0) discount = 0;
        if (discount - maxWithoutDisc > 0.009) discount = maxWithoutDisc;
        pct = invoice > 0.009 ? round2(discount / invoice * 100) : 0;
        if (pctEl) pctEl.value = discount > 0.009 ? String(pct) : '';
        if (amtEl) paySetMoneyField(amtEl, discount);
    } else {
        // El % manda (default): se deriva el monto de dcto.
        discount = round2(invoice * pct / 100);
        if (discount - maxWithoutDisc > 0.009) {
            discount = maxWithoutDisc;
            pct = invoice > 0.009 ? round2(discount / invoice * 100) : 0;
            if (pctEl) pctEl.value = discount > 0.009 ? String(pct) : '';
        }
        if (amtEl) paySetMoneyField(amtEl, discount);
    }

    var payableNow = Math.max(0, round2(invoice - discount - previous));
    if (autofillAmount && amountEl && !fromPayment) {
        paySetMoneyField(amountEl, payableNow);
    }
    amount = round2(payMoneyVal('payAmount'));
    var remaining = round2(invoice - discount - previous - amount);

    var set = function (id, txt) { var n = document.getElementById(id); if (n) n.textContent = txt; };
    set('payBalanceLabel', 'Saldo pendiente: ' + poMoney(Math.max(0, round2(invoice - discount - previous))));
    set('paySumInvoice', poMoney(invoice));
    set('paySumDiscount', '− ' + poMoney(discount));
    set('paySumPrevious', '− ' + poMoney(previous));
    set('paySumAmount', '− ' + poMoney(amount));
    set('paySumRemaining', poMoney(remaining));
    var remEl = document.getElementById('paySumRemaining');
    if (remEl) remEl.style.color = remaining < -0.009 ? 'var(--dmc-DC2626, #DC2626)' : '';
    var err = document.getElementById('payTotalsError');
    if (err) err.style.display = remaining < -0.009 ? 'block' : 'none';
    var submit = document.getElementById('paySubmitBtn');
    if (submit) submit.disabled = remaining < -0.009 || amount <= 0;
    var discNote = document.getElementById('payDiscountNote');
    if (discNote) discNote.style.display = discount > 0.009 ? 'inline' : 'none';
    if (typeof syncPaySubmitState === 'function') syncPaySubmitState();
    var hint = document.getElementById('payInvoiceHint');
    if (hint) {
        hint.textContent = Math.abs(invoice - (payCtx.total || 0)) > 0.009
            ? 'Total neto en el sistema: ' + poMoney(payCtx.total || 0) + ' · el saldo se calculará sobre el Valor de Factura indicado.'
            : 'Coincide con el total neto registrado en el sistema.';
    }
    return remaining;
}

function openPayModal(payload) {
    if (!payload || !payload.id) return;
    payCtx = {
        total: parseFloat(payload.total || 0) || 0,
        previous: (parseFloat(payload.paid || 0) || 0)
            + (parseFloat(payload.credited || 0) || 0)
            + (parseFloat(payload.discounts || 0) || 0),
        balance: parseFloat(payload.balance || 0) || 0
    };
    document.getElementById('payOrderId').value = payload.id;
    document.getElementById('payOrderLabel').textContent =
        'OC ' + (payload.number || '') + (payload.supplier ? ' — ' + payload.supplier : '');
    document.getElementById('payBalanceLabel').textContent =
        'Saldo pendiente: ' + poMoney(payCtx.balance);
    var invoiceEl = document.getElementById('payInvoiceValue');
    if (invoiceEl) {
        var inv = parseFloat(payload.invoiceValue || payload.total || 0) || 0;
        invoiceEl.value = window.SeriMoney ? SeriMoney.format(inv) : inv.toFixed(2);
        if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(invoiceEl);
    }
    payDiscountDriver = 'pct';
    var pctEl = document.getElementById('payDiscountPct');
    if (pctEl) pctEl.value = '';
    var discAmtEl = document.getElementById('payDiscountAmount');
    if (discAmtEl) {
        discAmtEl.value = window.SeriMoney ? SeriMoney.format(0) : '0.00';
        if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(discAmtEl);
    }
    var amount = document.getElementById('payAmount');
    amount.value = window.SeriMoney ? SeriMoney.format(payCtx.balance) : payCtx.balance.toFixed(2);
    amount.removeAttribute('max');
    document.getElementById('payDate').value = poToday();
    if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(amount);
    var receipt = document.getElementById('payReceiptFile');
    if (receipt) receipt.value = '';
    var method = document.getElementById('payMethod');
    if (method) method.value = 'cash';
    // Sin origen preseleccionado: el usuario debe elegir Caja u Otro.
    var drawer = document.getElementById('payCashDrawer');
    if (drawer) drawer.checked = false;
    var other = document.getElementById('payCashOther');
    if (other) other.checked = false;
    var note = document.getElementById('payCashSourceNote');
    if (note) note.value = '';
    syncPayCashSourceUi();
    recalcPayTotals(false);
    document.getElementById('payModal').style.display = 'flex';
}

function openFixCashSourceModal(paymentId, amount, orderNumber) {
    document.getElementById('purchaseDetailModal').style.display = 'none';
    document.getElementById('fixCashPaymentId').value = paymentId;
    document.getElementById('fixCashLabel').textContent =
        'Abono #' + paymentId + (orderNumber ? ' · OC ' + orderNumber : '') + ' · ' + poMoney(amount || 0);
    var note = document.getElementById('fixCashSourceNote');
    if (note) note.value = '';
    document.getElementById('fixCashModal').style.display = 'flex';
}

var fixDiscountCtx = { base: 0, old: 0 };

function recalcFixDiscount(source) {
    var round2 = function (v) { return Math.round(v * 100) / 100; };
    var pctEl = document.getElementById('fixDiscountPct');
    var amtEl = document.getElementById('fixDiscountAmount');
    var base = fixDiscountCtx.base || 0;
    var pct = pctEl ? parseFloat(String(pctEl.value).replace(',', '.')) || 0 : 0;
    if (pct < 0) pct = 0;
    if (pct > 100) pct = 100;
    var discount;
    if (source === 'amount') {
        discount = round2(payMoneyVal('fixDiscountAmount'));
        pct = base > 0 ? round2(discount / base * 100) : 0;
        if (pctEl) pctEl.value = pct ? String(pct) : '';
    } else {
        discount = base > 0 ? round2(base * pct / 100) : round2(payMoneyVal('fixDiscountAmount'));
        if (amtEl) {
            amtEl.value = window.SeriMoney ? SeriMoney.format(discount) : discount.toFixed(2);
            if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(amtEl);
        }
    }
    var diff = round2(fixDiscountCtx.old - discount);
    var preview = document.getElementById('fixDiscountPreview');
    if (preview) {
        if (Math.abs(diff) <= 0.009) {
            preview.textContent = 'Sin cambios: el nuevo descuento es igual al actual (' + poMoney(fixDiscountCtx.old) + ').';
            preview.style.color = 'var(--dmc-DC2626, #DC2626)';
        } else if (diff > 0) {
            preview.textContent = 'Al bajar el descuento, el saldo pendiente de la factura aumenta en ' + poMoney(diff) + ' (quedará por pagar esa diferencia).';
            preview.style.color = 'var(--color-text-secondary)';
        } else {
            preview.textContent = 'Al subir el descuento, el saldo pendiente de la factura disminuye en ' + poMoney(-diff) + '.';
            preview.style.color = 'var(--color-text-secondary)';
        }
    }
    var submit = document.getElementById('fixDiscountSubmitBtn');
    if (submit) submit.disabled = Math.abs(diff) <= 0.009 || discount < 0;
    return discount;
}

function openFixDiscountModal(paymentId, amount, discountAmount, discountPct, invoiceValue, orderNumber) {
    document.getElementById('purchaseDetailModal').style.display = 'none';
    var base = parseFloat(invoiceValue) || 0;
    if (base <= 0 && parseFloat(discountPct) > 0 && parseFloat(discountAmount) > 0) {
        base = Math.round((parseFloat(discountAmount) / parseFloat(discountPct) * 100) * 100) / 100;
    }
    if (base <= 0) base = (parseFloat(amount) || 0) + (parseFloat(discountAmount) || 0);
    fixDiscountCtx = { base: base, old: parseFloat(discountAmount) || 0 };
    document.getElementById('fixDiscountPaymentId').value = paymentId;
    document.getElementById('fixDiscountLabel').textContent =
        'Abono #' + paymentId + (orderNumber ? ' · OC ' + orderNumber : '')
        + ' · Pagado ' + poMoney(amount || 0)
        + ' · Dcto. actual ' + poMoney(discountAmount || 0);
    var invEl = document.getElementById('fixDiscountInvoice');
    if (invEl) invEl.value = poMoney(base);
    var pctEl = document.getElementById('fixDiscountPct');
    if (pctEl) pctEl.value = parseFloat(discountPct) ? String(parseFloat(discountPct)) : '';
    var amtEl = document.getElementById('fixDiscountAmount');
    if (amtEl) {
        amtEl.value = window.SeriMoney ? SeriMoney.format(parseFloat(discountAmount) || 0) : (parseFloat(discountAmount) || 0).toFixed(2);
        if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(amtEl);
    }
    var reason = document.getElementById('fixDiscountReason');
    if (reason) reason.value = '';
    recalcFixDiscount('pct');
    // recalc con % precargado cambia el monto al exacto según base; mostrar el monto real guardado.
    if (amtEl) {
        amtEl.value = window.SeriMoney ? SeriMoney.format(parseFloat(discountAmount) || 0) : (parseFloat(discountAmount) || 0).toFixed(2);
        if (window.SeriMoney && typeof SeriMoney.enhance === 'function') SeriMoney.enhance(amtEl);
    }
    recalcFixDiscount('amount');
    document.getElementById('fixDiscountModal').style.display = 'flex';
}

function openObservationsModal(payload) {
    if (!payload || !payload.id) return;
    var modal = document.getElementById('observationsModal');
    if (!modal) return;
    document.getElementById('obsOrderId').value = payload.id;
    var inv = String(payload.invoice || '').trim();
    var oc = String(payload.order || '').trim();
    var label = oc ? ('OC ' + oc) : ('Factura #' + payload.id);
    if (inv) label += ' · Factura ' + inv;
    document.getElementById('obsOrderLabel').textContent = label;
    var ta = document.getElementById('obsNotes');
    if (ta) {
        ta.value = String(payload.notes || '');
        if (!payload.canEdit) ta.setAttribute('readonly', 'readonly');
        else ta.removeAttribute('readonly');
    }
    var saveBtn = document.getElementById('obsSaveBtn');
    if (saveBtn) saveBtn.style.display = payload.canEdit ? '' : 'none';
    modal.style.display = 'flex';
    if (ta && payload.canEdit) {
        setTimeout(function () { ta.focus(); }, 50);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    var method = document.getElementById('payMethod');
    if (method) method.addEventListener('change', syncPayCashSourceUi);
    Array.prototype.forEach.call(document.querySelectorAll('input[name="cash_source"]'), function (el) {
        el.addEventListener('change', syncPayCashSourceUi);
    });
    var payInvoiceEl = document.getElementById('payInvoiceValue');
    if (payInvoiceEl) payInvoiceEl.addEventListener('input', function () {
        // Si el abono mandaba, se reajusta el dcto.; si no, se reajusta el abono.
        recalcPayTotals(payDiscountDriver !== 'payment', 'invoice');
    });
    var payPctEl = document.getElementById('payDiscountPct');
    if (payPctEl) payPctEl.addEventListener('input', function () { payDiscountDriver = 'pct'; recalcPayTotals(true, 'discountPct'); });
    var payDiscAmtEl = document.getElementById('payDiscountAmount');
    if (payDiscAmtEl) payDiscAmtEl.addEventListener('input', function () { payDiscountDriver = 'amount'; recalcPayTotals(true, 'discountAmount'); });
    var payAmountEl = document.getElementById('payAmount');
    if (payAmountEl) payAmountEl.addEventListener('input', function () {
        payDiscountDriver = 'payment';
        recalcPayTotals(false, 'payment');
    });
    var fixPctEl = document.getElementById('fixDiscountPct');
    if (fixPctEl) fixPctEl.addEventListener('input', function () { recalcFixDiscount('pct'); });
    var fixAmtEl = document.getElementById('fixDiscountAmount');
    if (fixAmtEl) fixAmtEl.addEventListener('input', function () { recalcFixDiscount('amount'); });
    var fixForm = document.getElementById('fixDiscountForm');
    if (fixForm) fixForm.addEventListener('submit', function (ev) {
        var d = recalcFixDiscount('amount');
        if (Math.abs((fixDiscountCtx.old || 0) - d) <= 0.009) ev.preventDefault();
    });
    var payForm = document.getElementById('payForm');
    if (payForm) payForm.addEventListener('submit', function (ev) {
        var methodEl = document.getElementById('payMethod');
        if (methodEl && String(methodEl.value || '') === 'cash'
            && !document.querySelector('#payModal input[name="cash_source"]:checked')) {
            ev.preventDefault();
            syncPayCashSourceUi();
            var wrapEl = document.getElementById('payCashSourceWrap');
            if (wrapEl) wrapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            var msg = 'Debe elegir el origen del efectivo (Caja u Otro) para registrar el abono.';
            if (typeof showAlert === 'function') showAlert(msg, 'warning');
            else alert(msg);
            return;
        }
        // Antes de enviar: si el abono mandó, sincroniza dcto./% en el FormData.
        var syncSrc = payDiscountDriver === 'payment'
            ? 'payment'
            : (payDiscountDriver === 'amount' ? 'discountAmount' : 'discountPct');
        if (recalcPayTotals(payDiscountDriver !== 'payment', syncSrc) < -0.009) {
            ev.preventDefault();
            var err = document.getElementById('payTotalsError');
            if (err) err.style.display = 'block';
        }
    });
    var receiveForm = document.querySelector('#receiveModal form');
    if (receiveForm) receiveForm.addEventListener('submit', function (ev) {
        if (!assertInvoiceCashSource('receive')) ev.preventDefault();
    });
    var editInvForm = document.getElementById('editInvoiceForm');
    if (editInvForm) editInvForm.addEventListener('submit', function (ev) {
        if (!assertInvoiceCashSource('edit')) ev.preventDefault();
    });
    var uploadForm = document.querySelector('#invoiceUploadModal form, form[action*="invoice_import"]');
    // Validación fina al confirmar revisión; en carga inicial el origen se pide al confirmar.
    syncPayCashSourceUi();
    syncInvoiceCashSourceUi('upload');
    syncInvoiceCashSourceUi('receive');
});

function voidReceivedOrder(id, number, opts) {
    opts = opts || {};
    var reason = opts.reason;
    if (!reason) {
        reason = prompt(
            'Anular factura/OC ' + (number || '') + ' por error.\n'
            + 'Se revierte inventario, asiento contable y trazabilidad (sin nota crédito).\n'
            + 'Efectivo del cajón: el dinero vuelve a esa caja del día (admin/gerente también si ya está cerrada).\n'
            + 'Otros medios: no tocan el cajón.\n'
            + 'Si hay abonos, se cancelan y se revierten automáticamente.\n\n'
            + 'Motivo de anulación:',
            'Error de recepción'
        );
        if (reason === null) return;
        reason = String(reason || '').trim();
        if (reason.length < 3) {
            return showAlert('Indique un motivo de al menos 3 caracteres', 'warning');
        }
        if (!confirm('¿Confirma anular la OC ' + (number || '') + '? Esta acción no se puede deshacer fácilmente.')) {
            return;
        }
    }
    var csrf = (window.SeriCsrf && SeriCsrf.get) ? SeriCsrf.get() : (window.poCsrfToken || '');
    var fd = new FormData();
    fd.append('csrf_token', csrf || '');
    fd.append('id', String(id));
    fd.append('reason', reason);
    var base = (typeof comprasBase !== 'undefined' && comprasBase)
        ? comprasBase
        : (window.comprasBase || <?php echo json_encode($comprasBase); ?>);
    fetch(base + '?action=void_received', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf || ''
        }
    })
    .then(function(r) {
        return r.text().then(function(text) {
            var d = null;
            try { d = JSON.parse(text); } catch (e) { d = null; }
            if (!d) {
                throw new Error(r.ok
                    ? 'Respuesta inválida del servidor'
                    : ('Error del servidor (HTTP ' + r.status + ')'));
            }
            if (window.SeriCsrf && d.csrf_token) SeriCsrf.apply(d.csrf_token);
            if (d.code === 'csrf' && !opts.retried && d.csrf_token) {
                return voidReceivedOrder(id, number, { reason: reason, retried: true });
            }
            if (!r.ok || !d.success) {
                throw new Error(d.message || 'No se pudo anular');
            }
            return d;
        });
    })
    .then(function(d) {
        if (!d || typeof d !== 'object' || !d.success) return;
        showAlert(d.message || 'Factura anulada', 'success');
        setTimeout(function() { window.location.href = base + '?action=facturas'; }, 700);
    })
    .catch(function(err) {
        showAlert(err.message || 'No se pudo anular', 'error');
    });
}

function poWhatsapp(orderId) {
    fetch('<?php echo $comprasBase; ?>?action=order_whatsapp&id=' + orderId, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d.success) return showAlert(d.message || 'No se pudo preparar el mensaje', 'error');
        if (!d.has_phone) {
            showAlert('El proveedor no tiene teléfono registrado: elija el contacto en WhatsApp', 'warning');
        }
        window.open(d.link, '_blank');
    })
    .catch(function() { showAlert('No se pudo preparar el mensaje', 'error'); });
}

function poEmail(orderId, supplier) {
    var modal = document.getElementById('poEmailModal');
    if (!modal) return showAlert('No tiene permiso para enviar correo', 'warning');
    document.getElementById('poEmailOrderId').value = orderId;
    document.getElementById('poEmailSupplier').textContent = supplier || '';
    modal.style.display = 'flex';
}

function openCreditNoteModal(id) {
    fetch(window.poDetailUrl + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return showAlert(d.message || 'No encontrada', 'error');
            var o = d.order, items = o.items || [];
            if (o.status !== 'received') {
                return showAlert('Solo se emiten notas de crédito sobre OC recibidas', 'warning');
            }
            document.getElementById('cnOrderId').value = o.id;
            document.getElementById('cnOrderLabel').textContent =
                'OC ' + (o.order_number || '') + (o.supplier_name ? ' — ' + o.supplier_name : '');
            document.getElementById('cnDate').value = poToday();
            document.getElementById('cnAffectsStock').checked = true;
            var body = document.getElementById('cnItemsBody');
            body.innerHTML = '';
            var hasAvail = false;
            items.forEach(function(it) {
                var received = parseInt(it.received_qty != null ? it.received_qty : it.quantity, 10) || 0;
                var credited = parseInt(it.credited_qty || 0, 10) || 0;
                var avail = Math.max(0, received - credited);
                if (avail > 0) hasAvail = true;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>' + esc(it.product_name) +
                    '<input type="hidden" name="item_id[]" value="' + it.id + '"></td>' +
                    '<td>' + received + '</td>' +
                    '<td>' + credited + '</td>' +
                    '<td>' + avail + '</td>' +
                    '<td><input type="number" name="quantity[]" class="form-control" min="0" max="' + avail +
                    '" value="0" ' + (avail <= 0 ? 'disabled' : '') + ' style="width:90px;"></td>';
                body.appendChild(tr);
            });
            if (!hasAvail) {
                return showAlert('No hay cantidades disponibles para acreditar en esta OC', 'warning');
            }
            document.getElementById('creditNoteModal').style.display = 'flex';
        });
}

/* ---- Detalle de compra: buscador (nombre / SKU / EAN) y orden asc/desc por columna ---- */
function poDetailNorm(s) {
    var t = String(s == null ? '' : s).toLowerCase();
    if (t.normalize) t = t.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    return t;
}

function poDetailTh(key, label) {
    return '<th data-sort="' + key + '" onclick="poDetailSort(\'' + key + '\')" style="cursor:pointer;user-select:none;white-space:nowrap;" '
        + 'title="Clic para ordenar (asc / desc / original)">' + label + ' <span class="po-sort-ind" style="font-size:10px;opacity:.5;">⇅</span></th>';
}

function poDetailValue(it, key) {
    switch (key) {
        case 'name': return poDetailNorm(it.product_name);
        case 'ean': return poDetailNorm(it.barcode || '');
        case 'qty': return parseFloat(it.quantity) || 0;
        case 'rec': return parseFloat(it.received_qty != null ? it.received_qty : it.quantity) || 0;
        case 'nc': return parseFloat(it.credited_qty || 0) || 0;
        case 'cost': return parseFloat(it.unit_cost) || 0;
        case 'tax': return parseFloat(it.tax_rate) || 0;
        case 'total': return parseFloat(it.line_total) || 0;
    }
    return 0;
}

function poDetailVisibleItems() {
    var st = window._poDetail || { items: [], q: '', key: '', dir: 1 };
    var tokens = poDetailNorm(st.q).split(/\s+/).filter(Boolean);
    var list = st.items.map(function(it, i) { return { it: it, i: i }; });
    if (tokens.length) {
        list = list.filter(function(x) {
            var hay = poDetailNorm((x.it.product_name || '') + ' ' + (x.it.product_code || '') + ' ' + (x.it.barcode || ''));
            return tokens.every(function(t) { return hay.indexOf(t) !== -1; });
        });
    }
    if (st.key) {
        list.sort(function(a, b) {
            var va = poDetailValue(a.it, st.key), vb = poDetailValue(b.it, st.key);
            var c = (typeof va === 'string')
                ? va.localeCompare(vb, 'es', { numeric: true })
                : (va - vb);
            return c !== 0 ? c * st.dir : (a.i - b.i);
        });
    }
    return list.map(function(x) { return x.it; });
}

function poDetailRowsHtml() {
    var list = poDetailVisibleItems();
    if (!list.length) {
        return '<tr><td colspan="8" style="text-align:center;color:var(--color-text-secondary);padding:14px;">Sin resultados para la búsqueda</td></tr>';
    }
    var h = '';
    list.forEach(function(it) {
        h += '<tr><td>' + esc(it.product_name) +
            (it.product_code ? '<div style="font-size:11px;color:var(--color-text-secondary);">' + esc(it.product_code) + '</div>' : '') +
            '</td>';
        h += '<td style="font-size:12px;white-space:nowrap;">' + esc(it.barcode || '—') + '</td>';
        h += '<td>' + it.quantity + '</td>';
        h += '<td>' + (it.received_qty != null ? it.received_qty : it.quantity) + '</td>';
        h += '<td>' + (it.credited_qty || 0) + '</td>';
        h += '<td>' + poMoney(it.unit_cost) + '</td>';
        h += '<td>' + parseFloat(it.tax_rate || 0).toFixed(2) + '</td>';
        h += '<td>' + poMoney(it.line_total) + '</td>';
        h += '</tr>';
    });
    return h;
}

function poDetailRefresh() {
    var st = window._poDetail;
    if (!st) return;
    var body = document.getElementById('poDetailBody');
    if (body) body.innerHTML = poDetailRowsHtml();
    var cnt = document.getElementById('poDetailCount');
    if (cnt) {
        var shown = poDetailVisibleItems().length;
        cnt.textContent = (st.q.trim() || shown !== st.items.length)
            ? (shown + ' de ' + st.items.length + ' línea(s)')
            : (st.items.length + ' línea(s)');
    }
    document.querySelectorAll('#poDetailTable thead th[data-sort]').forEach(function(th) {
        var ind = th.querySelector('.po-sort-ind');
        if (!ind) return;
        var active = th.dataset.sort === st.key;
        ind.textContent = active ? (st.dir === 1 ? '▲' : '▼') : '⇅';
        ind.style.opacity = active ? '1' : '.5';
    });
}

/** Descarga el Excel del detalle con las líneas visibles (filtro y orden actuales). */
function poDetailExport() {
    var st = window._poDetail;
    if (!st || !st.orderId) return;
    var list = poDetailVisibleItems();
    if (!list.length) {
        if (typeof showAlert === 'function') showAlert('No hay líneas para exportar', 'warning');
        return;
    }
    var url = String(window.poDetailUrl || '').replace('action=detail', 'action=detail_export') + '&id=' + encodeURIComponent(st.orderId);
    if (st.q.trim() || st.key) {
        url += '&ids=' + list.map(function(it) { return it.id; }).join(',');
    }
    window.location.href = url;
}

function poDetailFilter(q) {
    if (!window._poDetail) return;
    window._poDetail.q = String(q || '');
    poDetailRefresh();
}

function poDetailSort(key) {
    var st = window._poDetail;
    if (!st) return;
    if (st.key !== key) {
        st.key = key;
        st.dir = 1;
    } else if (st.dir === 1) {
        st.dir = -1;
    } else {
        st.key = '';
        st.dir = 1;
    }
    poDetailRefresh();
}

function viewPurchase(id) {
    fetch(window.poDetailUrl + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return showAlert(d.message || 'No encontrada', 'error');
            var o = d.order, items = o.items || [];
            var notesText = String(o.notes || '');
            var isVoided = o.status === 'cancelled' && (
                !!(o.voided_at)
                || notesText.indexOf('ANULADA POST-RECEPCIÓN') !== -1
                || notesText.indexOf('[[NC_FULL') !== -1
                || parseFloat(o.credit_total || 0) > 0.009
            );
            var statusLabel = isVoided ? 'Anulada' : esc(o.status);
            var h = '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">';
            h += '<div><strong>OC:</strong> ' + esc(o.order_number) + '</div>';
            h += '<div><strong>Estado:</strong> ' + (isVoided
                ? '<span class="badge badge-danger">Anulada</span>'
                : statusLabel) + '</div>';
            h += '<div><strong>Proveedor:</strong> ' + esc(o.supplier_name || '—') + '</div>';
            h += '<div><strong>Factura:</strong> ' + esc(o.invoice_number || '—') + '</div>';
            if (o.invoice_path) {
                h += '<div><strong>Adjunto:</strong> <a href="<?php echo $viewInstance->route('app/compras'); ?>?action=invoice&id=' + o.id + '" target="_blank">Ver foto/PDF</a></div>';
            }
            h += '<div><strong>Fecha OC:</strong> ' + esc((o.order_date || '').substr(0,10)) + '</div>';
            h += '<div><strong>Fecha de factura:</strong> ' + esc((o.invoice_date || '—').toString().substr(0,10)) + '</div>';
            h += '<div><strong>Vence pago (CxP):</strong> ' + esc((o.due_date || '—').toString().substr(0,10)) + '</div>';
            h += '<div><strong>Vence en factura:</strong> ' + esc((o.invoice_due_date || '—').toString().substr(0,10)) + '</div>';
            h += '<div><strong>Recepción de bodega:</strong> ' + esc((o.warehouse_date || '—').toString().substr(0,10)) + '</div>';
            var comAmt = parseFloat(o.commercial_discount_amount || 0) || 0;
            var comPct = parseFloat(o.commercial_discount_pct || 0) || 0;
            var bruto = parseFloat(o.subtotal || 0) || 0;
            if (comAmt <= 0.009 && comPct > 0.009) {
                comAmt = Math.round(bruto * comPct) / 100;
            }
            var subAfter = Math.max(0, bruto - comAmt);
            // o.tax en OC nuevas ya viene sobre Sub total; si fuera legacy (sobre bruto), prorratear.
            var ivaShow = parseFloat(o.tax || 0) || 0;
            var neto = parseFloat(o.total || 0) || 0;
            if (comAmt > 0.009 && bruto > 0.009 && Math.abs((subAfter + ivaShow) - neto) > 1) {
                ivaShow = ivaShow * (subAfter / bruto);
            }
            h += '<div><strong>Total bruto:</strong> ' + poMoney(bruto) + '</div>';
            if (comAmt > 0.009) {
                h += '<div><strong>Desc. comercial:</strong> −' + poMoney(comAmt)
                    + (comPct > 0.009 ? ' <small>(' + (Math.round(comPct * 100) / 100) + '%)</small>' : '') + '</div>';
            }
            h += '<div><strong>Sub total:</strong> ' + poMoney(subAfter) + '</div>';
            h += '<div><strong>IVA:</strong> ' + poMoney(ivaShow) + '</div>';
            var netAdjShow = parseFloat(o.net_adjustment || 0) || 0;
            if (Math.abs(netAdjShow) > 0.009) {
                h += '<div><strong>Ajuste valor neto:</strong> ' + (netAdjShow > 0 ? '+' : '−') + poMoney(Math.abs(netAdjShow)) + '</div>';
            }
            h += '<div><strong>Valor neto:</strong> ' + poMoney(neto) + '</div>';
            h += '<div><strong>Notas crédito:</strong> ' + poMoney(o.credit_total) + '</div>';
            h += '<div><strong>Neto:</strong> ' + poMoney(Math.max(0, parseFloat(o.total || 0) - parseFloat(o.credit_total || 0))) + '</div>';
            h += '<div><strong>Asiento:</strong> ' + esc(o.accounting_entry_number || (o.accounting_entry_id ? ('#'+o.accounting_entry_id) : 'pendiente')) + '</div>';
            h += '</div>';
            if (o.review_notes) {
                h += '<p style="margin:0 0 12px;padding:10px 12px;border-radius:8px;background:rgba(37,99,235,0.06);border:1px solid rgba(37,99,235,0.2);font-size:13px;">'
                    + '<strong>Observación:</strong> ' + esc(o.review_notes) + '</p>';
            }
            if (isVoided) {
                h += '<p style="margin:0 0 12px;padding:10px 12px;border-radius:8px;background:rgba(220,38,38,0.08);border:1px solid rgba(220,38,38,0.25);font-size:13px;">'
                    + '<strong>Factura anulada.</strong> Queda en el historial para trazabilidad; no admite abonos ni nuevas NC.'
                    + (o.voided_at ? (' · ' + esc(String(o.voided_at).substr(0, 16).replace('T', ' '))) : '')
                    + (o.void_reason ? (' · Motivo: ' + esc(o.void_reason)) : '')
                    + '</p>';
            } else {
                h += '<p style="margin:0 0 10px;font-size:12px;color:var(--color-text-secondary);">'
                    + 'NC con stock = devolución (sale inventario). Visible en Contabilidad → Trazabilidad de facturas y en Inventario → Trazabilidad.</p>';
            }
            window._poDetail = { items: items, q: '', key: '', dir: 1, orderId: o.id };
            h += '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 8px;">'
                + '<input type="search" id="poDetailSearch" class="form-control" style="flex:1;min-width:220px;max-width:420px;" '
                + 'placeholder="Buscar por nombre, SKU o EAN…" autocomplete="off" oninput="poDetailFilter(this.value)">'
                + '<span id="poDetailCount" style="font-size:12px;color:var(--color-text-secondary);"></span>'
                + '<button type="button" class="btn btn-secondary btn-sm" style="margin-left:auto;" onclick="poDetailExport()" '
                + 'title="Descarga las líneas que se ven (con el filtro y el orden actuales)">Exportar a Excel</button></div>';
            h += '<table id="poDetailTable"><thead><tr>'
                + poDetailTh('name', 'Producto') + poDetailTh('ean', 'EAN') + poDetailTh('qty', 'Cant')
                + poDetailTh('rec', 'Recibido') + poDetailTh('nc', 'NC') + poDetailTh('cost', 'Costo')
                + poDetailTh('tax', 'IVA%') + poDetailTh('total', 'Total')
                + '</tr></thead><tbody id="poDetailBody">' + poDetailRowsHtml() + '</tbody></table>';
            var payments = o.payments || [];
            if (payments.length) {
                h += '<h4 style="margin-top:16px;">Abonos al proveedor</h4>';
                h += '<table><thead><tr><th>Fecha</th><th>Medio</th><th>Estado</th><th>Referencia</th><th>Asiento</th><th>Comprobante</th><th>Valor</th></tr></thead><tbody>';
                payments.forEach(function(p) {
                    var paySt = String(p.status || 'applied');
                    var isCashPay = String(p.payment_method || '') === 'cash';
                    // Origen del efectivo SOLO es cajón con cash_from_drawer = 1 explícito.
                    var drawerFlag = (p.cash_from_drawer == null || p.cash_from_drawer === '')
                        ? null : parseInt(p.cash_from_drawer, 10);
                    if (p.cash_origin) drawerFlag = p.cash_origin === 'drawer' ? 1 : (p.cash_origin === 'other' ? 0 : null);
                    var fromDrawer = drawerFlag === 1;
                    var methodLabel = p.payment_method_label || p.payment_method || '';
                    h += '<tr' + (paySt === 'cancelled' ? ' style="opacity:0.7;"' : '') + '>';
                    h += '<td>' + esc((p.payment_date || '').substr(0,10)) + '</td>';
                    h += '<td>' + esc(methodLabel);
                    if (isCashPay) {
                        var originLabel = p.cash_origin_label || (fromDrawer ? 'Del cajón' : (drawerFlag === 0 ? 'Otro fondo' : 'Origen no registrado'));
                        h += '<div style="font-size:11px;color:var(--color-text-secondary);">' + esc(originLabel)
                            + (drawerFlag === 0 && p.cash_source_note ? ': ' + esc(p.cash_source_note) : '') + '</div>';
                    }
                    h += '</td>';
                    h += '<td>' + (paySt === 'cancelled'
                        ? '<span class="badge badge-danger">Cancelado</span>'
                        : esc(paySt)) + '</td>';
                    h += '<td>' + esc(p.reference || '—') + '</td>';
                    h += '<td>' + esc(p.accounting_entry_number || '—') + '</td>';
                    h += '<td>';
                    if (p.receipt_path) {
                        h += '<a class="btn btn-sm btn-secondary" href="<?php echo $viewInstance->route('app/compras'); ?>?action=payment_receipt&id=' + p.id + '" target="_blank" rel="noopener">Ver</a>';
                    } else {
                        h += '—';
                    }
                    h += '</td>';
                    h += '<td>' + poMoney(p.amount);
                    if (parseFloat(p.discount_amount || 0) > 0.009) {
                        h += '<div style="font-size:11px;color:var(--dmc-B45309, #B45309);">Dcto. pronto pago −' + poMoney(p.discount_amount) + '</div>';
                    }
                    if (paySt !== 'cancelled' && window.poCanEdit) {
                        h += '<div style="margin-top:4px;"><button type="button" class="btn btn-sm btn-secondary" title="El dcto. pronto pago quedó mal: corrige el % o el monto, reversa y re-emite el asiento (421040) y recalcula el saldo. El monto pagado y la caja no se tocan" onclick="openFixDiscountModal(' + p.id + ', ' + (parseFloat(p.amount) || 0) + ', ' + (parseFloat(p.discount_amount) || 0) + ', ' + (parseFloat(p.discount_pct) || 0) + ', ' + (parseFloat(p.invoice_value) || 0) + ', \'' + esc(o.order_number || '').replace(/'/g, '') + '\')">Corregir dcto.</button></div>';
                    }
                    if (isCashPay && paySt !== 'cancelled' && fromDrawer && window.poCanEdit) {
                        h += '<div style="margin-top:4px;"><button type="button" class="btn btn-sm btn-secondary" title="El efectivo NO salió del cajón: corrige el origen, reintegra la caja y re-emite el asiento por bancos" onclick="openFixCashSourceModal(' + p.id + ', ' + (parseFloat(p.amount) || 0) + ', \'' + esc(o.order_number || '').replace(/'/g, '') + '\')">No fue de caja</button></div>';
                    }
                    h += '</td></tr>';
                });
                h += '</tbody></table>';
            }
            var notes = o.credit_notes || [];
            if (notes.length) {
                h += '<h4 style="margin-top:16px;">Notas de crédito / devoluciones</h4>';
                h += '<table><thead><tr><th>Número</th><th>Fecha</th><th>Motivo</th><th>Stock</th><th>Asiento</th><th>Total</th><th></th></tr></thead><tbody>';
                notes.forEach(function(n) {
                    h += '<tr><td>' + esc(n.credit_number || '') + '</td>';
                    h += '<td>' + esc((n.credit_date || '').substr(0,10)) + '</td>';
                    h += '<td>' + esc(n.reason || n.external_number || '—') + '</td>';
                    h += '<td>' + (parseInt(n.affects_stock, 10) === 1 ? 'Sí (devolución)' : 'No (ajuste)') + '</td>';
                    h += '<td>' + esc(n.accounting_entry_number || (n.accounting_entry_id ? ('#' + n.accounting_entry_id) : 'pendiente')) + '</td>';
                    h += '<td>' + poMoney(n.total) + '</td>';
                    h += '<td><a class="btn btn-sm btn-primary" href="' + <?php echo json_encode($viewInstance->route('app/compras')); ?> + '?action=credit_note_pdf&id=' + n.id + '" target="_blank" rel="noopener">PDF</a></td></tr>';
                });
                h += '</tbody></table>';
            }
            var timeline = o.timeline || [];
            if (timeline.length) {
                h += '<h4 style="margin-top:16px;">Historial de movimientos</h4>';
                h += '<ol style="margin:0;padding-left:18px;font-size:13px;line-height:1.45;">';
                timeline.forEach(function(ev) {
                    var at = String(ev.at || '').replace('T', ' ').substr(0, 19);
                    h += '<li style="margin-bottom:8px;">';
                    h += '<strong>' + esc(ev.label || ev.type || 'Evento') + '</strong>';
                    if (at) h += ' <span style="color:var(--color-text-secondary);">· ' + esc(at) + '</span>';
                    if (ev.amount != null && isFinite(parseFloat(ev.amount))) {
                        h += ' <span style="font-weight:600;">· ' + poMoney(ev.amount) + '</span>';
                    }
                    if (ev.detail) {
                        h += '<div style="color:var(--color-text-secondary);font-size:12px;">' + esc(ev.detail) + '</div>';
                    }
                    h += '</li>';
                });
                h += '</ol>';
            }
            if (o.balance != null && parseFloat(o.balance) > 0.009) {
                h += '<p style="margin-top:10px;font-weight:600;color:var(--dmc-DC2626, #DC2626);">Saldo pendiente: '
                    + poMoney(o.balance) + '</p>';
            } else if (o.balance != null && parseFloat(o.balance) < -0.009) {
                h += '<p style="margin-top:10px;font-weight:600;color:var(--dmc-2563EB, #2563EB);">Saldo a favor: '
                    + poMoney(Math.abs(parseFloat(o.balance))) + '</p>';
            } else if (o.status === 'received') {
                h += '<p style="margin-top:10px;font-weight:600;color:#10B981;">Orden sin saldo pendiente</p>';
            }
            if (o.payment_mode_label) {
                h += '<p style="margin-top:6px;font-size:13px;"><strong>Medio de pago:</strong> ' + esc(o.payment_mode_label) + '</p>';
            }
            if (o.status === 'received' && !isVoided) {
                h += '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">'
                    + '<button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById(\'purchaseDetailModal\').style.display=\'none\';openCreditNoteModal(' + o.id + ')">Emitir nota de crédito</button>'
                    + '<button type="button" class="btn btn-sm btn-danger" onclick="document.getElementById(\'purchaseDetailModal\').style.display=\'none\';voidReceivedOrder(' + o.id + ', \'' + esc(o.order_number || '').replace(/'/g, '') + '\')">Anular por error</button>'
                    + '</div>';
            }
            if (o.notes) h += '<p style="margin-top:10px;font-size:13px;"><strong>Notas:</strong> ' + esc(o.notes) + '</p>';
            document.getElementById('purchaseDetailContent').innerHTML = h;
            if (document.getElementById('poDetailBody')) poDetailRefresh();
            document.getElementById('purchaseDetailModal').style.display = 'flex';
        });
}

document.addEventListener('DOMContentLoaded', function() {
    // Tras leer una factura se vuelve con ?import_id=N: abrimos la revisión directo.
    var importId = new URLSearchParams(window.location.search).get('import_id');
    if (importId && document.getElementById('invoiceReviewModal')) {
        openInvoiceReview(importId);
    }

    bindPoTopSearch();
});

function bindPoTopSearch() {
    var search = document.getElementById('poProductSearch');
    var suggest = document.getElementById('poProductSuggest');
    if (!search || !suggest || search.dataset.bound === '1') return;
    search.dataset.bound = '1';

    function closeSuggest() { suggest.hidden = true; }
    function renderSuggest(q) {
        var matches = poFilterProducts(q);
        if (!String(q || '').trim()) {
            closeSuggest();
            return;
        }
        if (!matches.length) {
            suggest.innerHTML = '<li class="combobox-option" style="opacity:.7;cursor:default;">Sin coincidencias — pruebe SKU/EAN exacto</li>';
            suggest.hidden = false;
            return;
        }
        suggest.innerHTML = matches.map(function(p) {
            var label = (p.code ? p.code + ' — ' : '') + p.name;
            return '<li class="combobox-option" data-id="' + p.id + '">' +
                esc(p.name) +
                '<small>' + esc((p.code || '') + (p.barcode ? ' · EAN ' + p.barcode : '') + ' · costo ' + (p.purchase_price || 0)) + '</small></li>';
        }).join('');
        suggest.hidden = false;
    }

    function commitQuery(raw) {
        var code = String(raw || '').trim();
        if (!code) return;
        var product = poFindExactProduct(code);
        if (!product) {
            var matches = poFilterProducts(code);
            if (matches.length === 1) product = matches[0];
        }
        search.value = '';
        closeSuggest();
        if (product) {
            addOrBumpPoProduct(product);
            return;
        }
        if (window.SoftNovaBarcode) {
            SoftNovaBarcode.lookup(code).then(function(d) {
                if (!d || !d.success || !d.product) {
                    return showAlert('Producto no encontrado: ' + code, 'warning');
                }
                addOrBumpPoProduct(d.product);
            });
        } else {
            showAlert('Producto no encontrado: ' + code, 'warning');
        }
    }

    search.addEventListener('input', function() { renderSuggest(search.value); });
    search.addEventListener('focus', function() { if (search.value.trim()) renderSuggest(search.value); });
    suggest.addEventListener('mousedown', function(e) {
        var li = e.target.closest('.combobox-option[data-id]');
        if (!li) return;
        e.preventDefault();
        var id = li.getAttribute('data-id');
        var product = (window.poProducts || []).find(function(p) { return String(p.id) === String(id); });
        search.value = '';
        closeSuggest();
        if (product) addOrBumpPoProduct(product);
    });
    search.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeSuggest(); return; }
        if (e.key !== 'Enter') return;
        e.preventDefault();
        var first = suggest.querySelector('.combobox-option[data-id]');
        if (first && !suggest.hidden && !poFindExactProduct(search.value)) {
            var id = first.getAttribute('data-id');
            var product = (window.poProducts || []).find(function(p) { return String(p.id) === String(id); });
            search.value = '';
            closeSuggest();
            if (product) addOrBumpPoProduct(product);
            return;
        }
        commitQuery(search.value);
    });
    document.addEventListener('click', function(e) {
        if (!search.contains(e.target) && !suggest.contains(e.target)) closeSuggest();
    });
}

function addOrBumpPoProduct(product) {
    if (!product || !product.id) return;
    // Asegurar que esté en el catálogo local (lookup remoto).
    var exists = (window.poProducts || []).some(function(p) { return String(p.id) === String(product.id); });
    if (!exists) {
        window.poProducts = window.poProducts || [];
        window.poProducts.push({
            id: product.id,
            code: product.code || '',
            barcode: product.barcode || '',
            name: product.name || ('#' + product.id),
            purchase_price: parseFloat(product.purchase_price) || 0,
            tax_rate: product.tax_rate != null ? parseFloat(product.tax_rate) : (window.poDefaultTaxRate || 0)
        });
    }
    var rows = document.querySelectorAll('#poItems .po-item-row');
    var found = null;
    Array.prototype.some.call(rows, function(row) {
        var sel = row.querySelector('input[name="product_id[]"], select[name="product_id[]"]');
        if (sel && String(sel.value) === String(product.id)) {
            found = row;
            return true;
        }
        return false;
    });
    if (found) {
        var qtyInput = found.querySelector('input[name="quantity[]"]');
        if (qtyInput) qtyInput.value = String((parseInt(qtyInput.value, 10) || 0) + 1);
        poRecalcTotals();
        showAlert(product.name + ': cantidad +1', 'success');
        return;
    }
    addPoItem({
        product_id: product.id,
        quantity: 1,
        unit_cost: product.purchase_price || 0,
        tax_rate: product.tax_rate != null ? product.tax_rate : (window.poDefaultTaxRate || 0)
    });
    showAlert(product.name + ' agregado a la OC', 'success');
}
</script>
