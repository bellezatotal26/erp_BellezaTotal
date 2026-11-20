<?php
$layout = 'tenant';
$title = 'Reportes - ' . ($tenantName ?? 'Sistema');
$pageTitle = 'Analíticas y Reportes';
$tenantName = $tenantName ?? 'Mi Empresa';
$userName = $userName ?? 'Usuario';
$currency = $currency ?? ['symbol'=>'$','decimals'=>2,'decimal'=>',','thousands'=>'.'];
$reportsFull = !empty($reportsFull);
$canExport = !empty($canExport);
$plan = $plan ?? ['plan_name' => 'Plan Basico', 'upgrade_plans' => 'Pro o Premium', 'tier' => 'basic'];
$chartType = in_array(($chartType ?? 'line'), ['line','bar','pie','doughnut'], true) ? $chartType : 'line';
$salesByMonth = $salesByMonth ?? [];
$salesByDay = $salesByDay ?? [];
$topProducts = $topProducts ?? [];
$profitability = $profitability ?? [];
$productSalesMovements = $productSalesMovements ?? [];
$salesByCategory = $salesByCategory ?? [];
$topCustomers = $topCustomers ?? [];
$paymentMethods = $paymentMethods ?? [];
$productTrend = $productTrend ?? [];
$lowStockProducts = $lowStockProducts ?? [];
$stockMovements = $stockMovements ?? [];
$inventoryByMonth = $inventoryByMonth ?? [];
$inventorySalesByMonth = $inventorySalesByMonth ?? [];
$totalSales = $totalSales ?? 0;
$totalSalesCount = $totalSalesCount ?? 0;
$totalProducts = $totalProducts ?? 0;
$totalCustomers = $totalCustomers ?? 0;
$lowStock = $lowStock ?? 0;
$avgTicket = $avgTicket ?? 0;
$salesTrend = $salesTrend ?? 0;
$countTrend = $countTrend ?? 0;
$ticketTrend = $ticketTrend ?? 0;
$dateFrom = $dateFrom ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $dateTo ?? date('Y-m-d');
$profitSummary = $profitSummary ?? ['revenue'=>0,'cost'=>0,'gross'=>0,'expenses'=>0,'expenses_fixed'=>0,'expenses_financial'=>0,'expenses_operating'=>0,'net'=>0,'margin'=>0];
$expenseBreakdown = $expenseBreakdown ?? ['by_group'=>[], 'by_category'=>[], 'fixed'=>0,'financial'=>0,'operating'=>0,'total'=>0];
$commissionSummary = $commissionSummary ?? ['pending'=>0,'paid'=>0];
$marginByChannel = $marginByChannel ?? [];
$dataphoneRecon = $dataphoneRecon ?? [
    'sales_total' => 0, 'expected_total' => 0, 'recorded_total' => 0, 'gap' => 0,
    'dataphone_sales' => 0, 'card_sales' => 0, 'rate_dataphone' => 2.5, 'rate_card' => 2.8,
    'suggest_amount' => 0, 'suggest_description' => '', 'suggest_category' => 'dataphone_commission',
];
$channelLabels = \SoftNova\Core\product_channels();
$receivablesAging = $receivablesAging ?? ['total'=>0,'d0'=>0,'d30'=>0,'d60'=>0,'d90'=>0,'cnt'=>0];
$topDebtors = $topDebtors ?? [];
$cashSummary = $cashSummary ?? ['income'=>0,'expense'=>0,'net'=>0,'opening'=>0,'expected'=>0,'session'=>null];
$purchasesLiquidity = $purchasesLiquidity ?? [
    'cash_other_amount' => 0.0, 'cash_other_count' => 0,
    'payable_total' => 0.0, 'payable_count' => 0, 'payable_overdue' => 0.0, 'payable_overdue_count' => 0,
    'sales_collected' => 0.0, 'sales_pending' => 0.0, 'sales_partial_count' => 0,
    'purchase_commercial_disc' => 0.0, 'cxp_payment_disc' => 0.0,
    'drawer_expense_total' => 0.0, 'drawer_expense_origins' => [],
];
$salesSummaryRpt = $salesSummary ?? ['discount' => 0.0, 'cash_other_payable' => ['amount' => 0.0, 'count' => 0]];

if (!function_exists('fmtR')) {
    function fmtR(float $a, array $c): string {
        return $c['symbol'].' '.number_format($a, $c['decimals'], $c['decimal']??',', $c['thousands']??'.');
    }
}
if (!function_exists('trendArrow')) {
    function trendArrow(float $pct): string { return $pct > 0 ? '↑' : ($pct < 0 ? '↓' : '→'); }
}
if (!function_exists('trendColor')) {
    function trendColor(float $pct): string { return $pct > 0 ? '#10B981' : ($pct < 0 ? '#DC2626' : '#64748B'); }
}

$salesMonthsLabels = []; $salesMonthsData = [];
foreach ($salesByMonth as $m) { $salesMonthsLabels[] = date('M Y', strtotime($m['month'].'-01')); $salesMonthsData[] = (float)$m['total']; }

$salesDaysLabels = []; $salesDaysData = [];
foreach ($salesByDay as $d) { $salesDaysLabels[] = date('d/m', strtotime($d['day'])); $salesDaysData[] = (float)$d['total']; }

$topProductsLabels = []; $topProductsData = []; $topProductsColors = [];
$colors = ['#0D7C4A','#10B981','#34D399','#6EE7B7','#A7F3D0','#059669','#047857','#065F46','#7C3AED','#8B5CF6'];
foreach ($topProducts as $i => $p) { $topProductsLabels[] = $p['name']; $topProductsData[] = (int)$p['total_qty']; $topProductsColors[] = $colors[$i % count($colors)]; }

$profitLabels = []; $profitData = []; $profitColors = [];
foreach ($profitability as $i => $p) { $profitLabels[] = $p['name']; $profitData[] = (float)$p['profit']; $profitColors[] = $p['profit'] >= 0 ? '#10B981' : '#DC2626'; }

$catLabels = []; $catData = [];
foreach ($salesByCategory as $cat) { $catLabels[] = $cat['category']; $catData[] = (float)$cat['total']; }

$channelChartLabels = []; $channelChartData = [];
foreach ($marginByChannel as $ch) {
    $channelChartLabels[] = $channelLabels[$ch['channel']] ?? $ch['channel'];
    $channelChartData[] = (float)$ch['profit'];
}

$payMethodLabels = []; $payMethodData = [];
$payNames = ['cash'=>'Efectivo','card'=>'Tarjeta','transfer'=>'Transferencia','credit'=>'Credito','other'=>'Otro','dataphone'=>'Datafono'];
foreach ($paymentMethods as $pm) { $payMethodLabels[] = $pm['label'] ?? ($payNames[$pm['payment_method']] ?? $pm['payment_method']); $payMethodData[] = round((float)($pm['total'] ?? 0), 2); }

$trendLabels = []; $trendCurrent = []; $trendLast = [];
foreach ($productTrend as $t) { $trendLabels[] = $t['name']; $trendCurrent[] = (int)$t['current_month']; $trendLast[] = (int)$t['last_month']; }

$invMonthLabels = []; $invInData = []; $invOutData = []; $invSoldData = [];
$salesMonthMap = [];
foreach ($inventorySalesByMonth as $row) { $salesMonthMap[$row['month']] = $row; }
foreach ($inventoryByMonth as $row) {
    $invMonthLabels[] = date('M Y', strtotime($row['month'].'-01'));
    $invInData[] = (int)$row['qty_in'];
    $invOutData[] = (int)$row['qty_out'];
    $invSoldData[] = (int)($salesMonthMap[$row['month']]['units_sold'] ?? 0);
}

$upgradeLabel = htmlspecialchars($plan['upgrade_plans'] ?? 'Pro o Premium');
$planName = htmlspecialchars($plan['plan_name'] ?? 'Plan Basico');
$reportBase = $viewInstance->route('app/reportes');
$qs = http_build_query(['from' => $dateFrom, 'to' => $dateTo]);

if (!function_exists('rptChartTypeSelect')) {
    function rptChartTypeSelect(string $chartId, array $types = ['line','bar','pie','doughnut']): string
    {
        $opts = [
            'line' => 'Línea',
            'bar' => 'Barras',
            'pie' => 'Torta',
            'doughnut' => 'Dona',
        ];
        $html = '<select class="form-control rpt-chart-type" data-chart-id="'
            . htmlspecialchars($chartId) . '" title="Tipo de gráfico" style="width:auto;min-width:110px;font-size:12px;padding:4px 8px;">';
        foreach ($types as $t) {
            if (!isset($opts[$t])) {
                continue;
            }
            $html .= '<option value="' . $t . '">' . $opts[$t] . '</option>';
        }
        return $html . '</select>';
    }
}
?>

<script src="<?php echo $viewInstance->asset('js/chart.umd.min.js'); ?>"></script>
<?php echo flashMessage(); ?>

<?php if (!$reportsFull): ?>
<div class="plan-banner neumorphic" style="margin-bottom:20px;">
    <div class="plan-banner-content">
        <div>
            <strong>Plan actual: <?php echo $planName; ?> · Reportes básicos</strong>
            <p>Resumen esencial activo. Las analíticas avanzadas se desbloquean en <?php echo $upgradeLabel; ?>.</p>
        </div>
        <a href="<?php echo $viewInstance->route('app/soporte'); ?>" class="btn btn-primary">Actualizar plan</a>
    </div>
</div>
<?php endif; ?>

<div class="card neumorphic" style="margin-bottom:20px;">
    <div class="card-body" style="display:flex;align-items:center;gap:15px;flex-wrap:wrap;padding:15px 20px;">
        <form method="GET" action="<?php echo $reportBase; ?>" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;flex:1;">
            <label style="font-weight:600;font-size:13px;">Periodo</label>
            <input type="date" name="from" id="rptFrom" value="<?php echo htmlspecialchars($dateFrom); ?>" class="form-control" style="width:150px;">
            <span style="color:var(--color-text-secondary);">hasta</span>
            <input type="date" name="to" id="rptTo" value="<?php echo htmlspecialchars($dateTo); ?>" class="form-control" style="width:150px;">
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" class="btn btn-secondary" style="font-size:12px;" onclick="rptPreset('today')">Hoy</button>
                <button type="button" class="btn btn-secondary" style="font-size:12px;" onclick="rptPreset('month')">Este mes</button>
                <button type="button" class="btn btn-secondary" style="font-size:12px;" onclick="rptPreset('prev_month')">Mes anterior</button>
                <button type="button" class="btn btn-secondary" style="font-size:12px;" onclick="rptPreset('30d')">30 días</button>
            </div>
            <button type="submit" class="btn btn-primary">Aplicar</button>
            <a href="<?php echo $reportBase; ?>" class="btn btn-secondary" style="font-size:12px;">Reset</a>
        </form>
        <div style="display:flex;gap:8px;">
            <?php if ($canExport): ?>
                <a href="<?php echo $reportBase; ?>?action=export&amp;<?php echo htmlspecialchars($qs); ?>" class="btn btn-secondary" style="font-size:12px;" title="Listado de ventas del periodo">CSV ventas</a>
                <a href="<?php echo $reportBase; ?>?action=pdf&amp;<?php echo htmlspecialchars($qs); ?>" class="btn btn-secondary" style="font-size:12px;" target="_blank">PDF analítico</a>
            <?php else: ?>
                <button type="button" class="btn btn-secondary is-locked-btn" style="font-size:12px;" onclick="showAlert('Exportación disponible en <?php echo $upgradeLabel; ?> con permiso de exportar','warning')">CSV (Pro)</button>
                <button type="button" class="btn btn-secondary is-locked-btn" style="font-size:12px;" onclick="showAlert('Exportación disponible en <?php echo $upgradeLabel; ?> con permiso de exportar','warning')">PDF (Pro)</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card neumorphic">
        <h4>Ventas del periodo</h4>
        <div class="stat-value" style="color:#10B981;"><?php echo fmtR((float)$totalSales, $currency); ?></div>
        <small><?php echo (int)$totalSalesCount; ?> ventas · total facturado</small>
        <?php if ($reportsFull): ?>
        <div style="margin-top:6px;font-size:12px;color:<?php echo trendColor((float)$salesTrend); ?>;">
            <?php echo trendArrow((float)$salesTrend); ?> <?php echo abs((float)$salesTrend); ?>% vs periodo anterior
        </div>
        <div style="font-size:11px;color:var(--color-text-secondary);margin-top:2px;">
            <?php echo trendArrow((float)$countTrend); ?> <?php echo abs((float)$countTrend); ?>% en cantidad de ventas
        </div>
        <?php endif; ?>
    </div>
    <div class="stat-card neumorphic">
        <h4>Ticket promedio</h4>
        <div class="stat-value" style="color:var(--color-accent-text, var(--color-primary));"><?php echo fmtR((float)$avgTicket, $currency); ?></div>
        <small>por venta</small>
        <?php if ($reportsFull): ?>
        <div style="margin-top:6px;font-size:12px;color:<?php echo trendColor((float)$ticketTrend); ?>;">
            <?php echo trendArrow((float)$ticketTrend); ?> <?php echo abs((float)$ticketTrend); ?>% vs periodo anterior
        </div>
        <?php endif; ?>
    </div>
    <div class="stat-card neumorphic">
        <h4>Catálogo</h4>
        <div class="stat-value"><?php echo (int)$totalProducts; ?></div>
        <small>productos activos</small>
    </div>
    <div class="stat-card neumorphic">
        <h4>Clientes</h4>
        <div class="stat-value"><?php echo (int)$totalCustomers; ?></div>
        <small>activos</small>
    </div>
</div>

<div class="reports-section-title">Resultado financiero</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:22px;">
    <div class="card neumorphic">
        <div class="card-header"><h3>Utilidad del periodo</h3></div>
        <div class="card-body">
            <div class="rpt-row"><span>Ventas brutas (subtotal ítems)</span><strong style="color:#10B981;"><?php echo fmtR((float)$profitSummary['revenue'], $currency); ?></strong></div>
            <?php if ((float)($profitSummary['discounts'] ?? 0) > 0.009): ?>
            <div class="rpt-row"><span>− Descuentos</span><span style="color:var(--dmc-B45309, #B45309);"><?php echo fmtR((float)$profitSummary['discounts'], $currency); ?></span></div>
            <div class="rpt-row muted"><span>Ventas netas</span><span><?php echo fmtR((float)($profitSummary['net_revenue'] ?? $profitSummary['revenue']), $currency); ?></span></div>
            <?php endif; ?>
            <div class="rpt-row muted"><span>Total facturado (con impuestos y domicilios)</span><span><?php echo fmtR((float)($profitSummary['billed'] ?? $totalSales), $currency); ?></span></div>
            <div class="rpt-row"><span>− Costo de ventas</span><span><?php echo fmtR((float)$profitSummary['cost'], $currency); ?></span></div>
            <div class="rpt-row rpt-row-sep"><span>Utilidad bruta <small style="color:var(--color-text-secondary);">(<?php echo (float)($profitSummary['gross_margin'] ?? 0); ?>%)</small></span><strong><?php echo fmtR((float)$profitSummary['gross'], $currency); ?></strong></div>
            <div class="rpt-row muted"><span>− Gastos fijos</span><span><?php echo fmtR((float)($profitSummary['expenses_fixed'] ?? 0), $currency); ?></span></div>
            <div class="rpt-row muted"><span>− Gastos financieros</span><span><?php echo fmtR((float)($profitSummary['expenses_financial'] ?? 0), $currency); ?></span></div>
            <div class="rpt-row muted"><span>− Otros gastos</span><span><?php echo fmtR((float)($profitSummary['expenses_operating'] ?? 0), $currency); ?></span></div>
            <div class="rpt-row rpt-row-total">
                <strong>Utilidad neta</strong>
                <strong style="font-size:18px;color:<?php echo (float)$profitSummary['net'] >= 0 ? '#10B981' : '#DC2626'; ?>;">
                    <?php echo fmtR((float)$profitSummary['net'], $currency); ?>
                </strong>
            </div>
            <div style="text-align:right;font-size:12px;color:var(--color-text-secondary);">Margen: <?php echo (float)$profitSummary['margin']; ?>%</div>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <h3 style="margin:0;">Margen por canal de ventas</h3>
            <?php echo rptChartTypeSelect('chartChannel', ['bar','line','pie','doughnut']); ?>
        </div>
        <div class="card-body">
            <?php if (empty($marginByChannel)): ?>
                <p class="rpt-empty">Sin ventas en el periodo</p>
            <?php else: ?>
                <div style="height:180px;margin-bottom:10px;"><canvas id="chartChannel"></canvas></div>
                <?php foreach ($marginByChannel as $ch): ?>
                    <div class="rpt-row">
                        <span><?php echo htmlspecialchars($channelLabels[$ch['channel']] ?? $ch['channel']); ?></span>
                        <span>
                            <?php echo fmtR((float)$ch['profit'], $currency); ?>
                            <small style="color:var(--color-text-secondary);">(<?php echo (float)$ch['margin']; ?>% · <?php echo fmtR((float)$ch['revenue'], $currency); ?>)</small>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Ventas por medio de pago</h3></div>
        <div class="card-body">
            <?php $ss = $salesSummary ?? ['by_method' => [], 'pending' => 0, 'total' => 0]; ?>
            <?php if (empty($ss['by_method']) && (float)($ss['pending'] ?? 0) <= 0.009): ?>
                <p class="rpt-empty">Sin ventas en el periodo</p>
            <?php else: ?>
                <?php foreach ($ss['by_method'] as $pm):
                    $pct = (float)$ss['total'] > 0.009 ? round(((float)$pm['amount'] / (float)$ss['total']) * 100, 1) : 0;
                ?>
                    <div class="rpt-row">
                        <span><?php echo htmlspecialchars($pm['label']); ?> <small style="color:var(--color-text-secondary);">(<?php echo (int)$pm['count']; ?> · <?php echo str_replace('.', ',', (string)$pct); ?>%)</small></span>
                        <strong><?php echo fmtR((float)$pm['amount'], $currency); ?></strong>
                    </div>
                <?php endforeach; ?>
                <?php if ((float)($ss['pending'] ?? 0) > 0.009): ?>
                    <div class="rpt-row"><span style="color:var(--dmc-B45309, #B45309);">Por cobrar (crédito)</span><strong style="color:var(--dmc-B45309, #B45309);"><?php echo fmtR((float)$ss['pending'], $currency); ?></strong></div>
                <?php endif; ?>
                <div class="rpt-row rpt-row-total"><strong>Total facturado</strong><strong><?php echo fmtR((float)$ss['total'], $currency); ?></strong></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Conciliación datáfono</h3></div>
        <div class="card-body">
            <div class="rpt-row muted"><span>Ventas datáfono (débito / crédito)<?php if ((int)($dataphoneRecon['dataphone_tx'] ?? 0) > 0): ?> · <?php echo (int)$dataphoneRecon['dataphone_tx']; ?> transacciones<?php endif; ?></span><strong><?php echo fmtR((float)$dataphoneRecon['dataphone_sales'], $currency); ?></strong></div>
            <div class="rpt-row muted"><span>Ventas link de pago</span><strong><?php echo fmtR((float)$dataphoneRecon['card_sales'], $currency); ?></strong></div>
            <div class="rpt-row muted"><span>Comisión esperada<?php if (empty($dataphoneRecon['vat_deductible']) && (float)($dataphoneRecon['expected_vat'] ?? 0) > 0): ?> (incluye IVA no descontable)<?php endif; ?></span><strong><?php echo fmtR((float)$dataphoneRecon['expected_total'], $currency); ?></strong></div>
            <?php if (!empty($dataphoneRecon['vat_deductible']) && (float)($dataphoneRecon['expected_vat'] ?? 0) > 0): ?>
            <div class="rpt-row muted"><span>IVA descontable sobre comisiones (240802)</span><span><?php echo fmtR((float)$dataphoneRecon['expected_vat'], $currency); ?></span></div>
            <?php endif; ?>
            <?php if ((float)($dataphoneRecon['expected_withholdings'] ?? 0) > 0): ?>
            <div class="rpt-row muted"><span>Retenciones del adquirente (anticipo de impuestos)</span><span><?php echo fmtR((float)$dataphoneRecon['expected_withholdings'], $currency); ?></span></div>
            <?php endif; ?>
            <div class="rpt-row muted"><span>Gastos de comisión registrados</span><span><?php echo fmtR((float)$dataphoneRecon['recorded_total'], $currency); ?></span></div>
            <div class="rpt-row rpt-row-total">
                <strong>Brecha</strong>
                <strong style="color:<?php echo (float)$dataphoneRecon['gap'] > 0.01 ? '#DC2626' : '#10B981'; ?>;">
                    <?php echo fmtR((float)$dataphoneRecon['gap'], $currency); ?>
                </strong>
            </div>
            <?php if ((float)$dataphoneRecon['suggest_amount'] > 0.01): ?>
                <a class="btn btn-sm btn-primary" style="margin-top:10px;"
                   href="<?php echo $viewInstance->route('app/contabilidad'); ?>?tab=commissions&amp;from=<?php echo urlencode((string)($dataphoneRecon['from'] ?? '')); ?>&amp;to=<?php echo urlencode((string)($dataphoneRecon['to'] ?? '')); ?>">
                    Revisar / recalcular comisiones del periodo
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="reports-section-title">Productos</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;margin-bottom:22px;">
    <div class="card neumorphic">
        <div class="card-header"><h3>Más vendidos</h3></div>
        <div class="card-body">
            <?php if (empty($topProducts)): ?>
                <p class="rpt-empty">Sin ventas en el periodo</p>
            <?php else: ?>
                <div class="table-container"><table>
                    <thead><tr><th>#</th><th>Producto</th><th>Unid.</th><th>Ventas</th></tr></thead>
                    <tbody>
                    <?php foreach ($topProducts as $i => $p): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><span class="badge badge-success"><?php echo (int)$p['total_qty']; ?></span></td>
                            <td><?php echo fmtR((float)$p['total_sales'], $currency); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <h3 style="margin:0;">Más rentables</h3>
            <?php echo rptChartTypeSelect('chartProfit', ['bar','line','pie','doughnut']); ?>
        </div>
        <div class="card-body">
            <?php if (empty($profitability)): ?>
                <p class="rpt-empty">Sin datos de margen</p>
            <?php else: ?>
                <div style="height:200px;margin-bottom:10px;"><canvas id="chartProfit"></canvas></div>
                <div class="table-container"><table>
                    <thead><tr><th>#</th><th>Producto</th><th>Utilidad</th><th>Margen</th></tr></thead>
                    <tbody>
                    <?php foreach ($profitability as $i => $p):
                        $rev = (float)$p['revenue'];
                        $prof = (float)$p['profit'];
                        $m = $rev > 0 ? round(($prof / $rev) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td style="color:<?php echo $prof >= 0 ? '#10B981' : '#DC2626'; ?>;font-weight:600;"><?php echo fmtR($prof, $currency); ?></td>
                            <td><?php echo $m; ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card neumorphic" style="margin-bottom:22px;" id="rptProductSalesCard">
    <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;">Movimientos de productos vendidos</h3>
            <p style="margin:4px 0 0;font-size:12px;color:var(--color-text-secondary);">Cantidad vendida por producto en el rango de fechas (busca por nombre, SKU o EAN).</p>
        </div>
        <span id="rptPsMeta" style="font-size:12px;color:var(--color-text-secondary);"></span>
    </div>
    <div class="card-body">
        <form id="rptPsForm" style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
            <div class="form-group" style="margin:0;flex:1;min-width:180px;">
                <label style="font-size:12px;">Buscar producto</label>
                <input type="search" id="rptPsQ" class="form-control" placeholder="Nombre, SKU o EAN..." autocomplete="off">
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-size:12px;">Desde</label>
                <input type="date" id="rptPsFrom" class="form-control" style="width:150px;" value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-size:12px;">Hasta</label>
                <input type="date" id="rptPsTo" class="form-control" style="width:150px;" value="<?php echo htmlspecialchars($dateTo); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <button type="button" class="btn btn-secondary" id="rptPsClear">Limpiar</button>
            <button type="button" class="btn btn-secondary" id="rptPsExcel" title="Exportar listado filtrado a Excel">Excel</button>
            <button type="button" class="btn btn-secondary" id="rptPsPdf" title="Exportar listado filtrado a PDF">PDF</button>
        </form>
        <div class="table-container" style="max-height:420px;overflow:auto;">
            <table id="rptPsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th class="rpt-ps-sortable" data-sort="code" title="Ordenar por SKU">SKU <span class="rpt-ps-ind"></span></th>
                        <th class="rpt-ps-sortable" data-sort="ean" title="Ordenar por EAN">EAN <span class="rpt-ps-ind"></span></th>
                        <th class="rpt-ps-sortable" data-sort="name" title="Ordenar por producto">Producto <span class="rpt-ps-ind"></span></th>
                        <th class="rpt-ps-sortable is-active is-desc" data-sort="qty" title="Ordenar por unidades">Unid. vendidas <span class="rpt-ps-ind">▼</span></th>
                        <th class="rpt-ps-sortable" data-sort="sales" title="Ordenar por ventas">Ventas <span class="rpt-ps-ind"></span></th>
                        <th class="rpt-ps-sortable" data-sort="tickets" title="Ordenar por nº de ventas">Nº ventas <span class="rpt-ps-ind"></span></th>
                    </tr>
                </thead>
                <tbody id="rptPsBody">
                <?php if (empty($productSalesMovements)): ?>
                    <tr class="rpt-ps-empty"><td colspan="7"><p class="rpt-empty">Sin ventas en el periodo</p></td></tr>
                <?php else: ?>
                    <?php foreach ($productSalesMovements as $i => $p): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td style="font-size:12px;color:var(--color-text-secondary);"><?php echo htmlspecialchars((string)($p['code'] ?? '') ?: '—'); ?></td>
                            <td style="font-size:12px;color:var(--color-text-secondary);"><?php echo htmlspecialchars((string)($p['ean'] ?? '') ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars((string)($p['name'] ?? '')); ?></td>
                            <td><span class="badge badge-success"><?php echo (int)$p['total_qty']; ?></span></td>
                            <td><?php echo fmtR((float)$p['total_sales'], $currency); ?></td>
                            <td><?php echo (int)($p['sale_count'] ?? 0); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($reportsFull && !empty($topCustomers)): ?>
<div class="reports-section-title">Clientes</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;margin-bottom:22px;">
    <div class="card neumorphic">
        <div class="card-header"><h3>Top clientes del periodo</h3></div>
        <div class="card-body">
            <div class="table-container"><table>
                <thead><tr><th>#</th><th>Cliente</th><th>Compras</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($topCustomers as $i => $cu): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($cu['customer_name']); ?></td>
                        <td><?php echo (int)$cu['purchase_count']; ?></td>
                        <td><?php echo fmtR((float)$cu['total'], $currency); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="reports-section-title">Inventario por mes</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:20px;margin-bottom:22px;">
    <div class="card neumorphic">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <h3 style="margin:0;">Movimientos mensuales (12 meses)</h3>
            <?php echo rptChartTypeSelect('chartInventoryMonth', ['bar','line']); ?>
        </div>
        <div class="card-body">
            <p style="font-size:12px;color:var(--color-text-secondary);margin:0 0 10px;">Histórico fijo de 12 meses (independiente del filtro de periodo).</p>
            <div style="height:240px;margin-bottom:12px;"><canvas id="chartInventoryMonth"></canvas></div>
            <?php if (empty($inventoryByMonth)): ?>
                <p class="rpt-empty">Sin movimientos registrados</p>
            <?php else: ?>
                <div class="table-container" style="max-height:260px;overflow:auto;"><table>
                    <thead><tr><th>Mes</th><th>Entradas</th><th>Salidas</th><th>Ajustes</th><th>Vendidas</th></tr></thead>
                    <tbody>
                    <?php foreach ($inventoryByMonth as $row):
                        $sold = (int)($salesMonthMap[$row['month']]['units_sold'] ?? 0);
                    ?>
                        <tr>
                            <td><?php echo date('M Y', strtotime($row['month'].'-01')); ?></td>
                            <td><?php echo (int)$row['qty_in']; ?></td>
                            <td><?php echo (int)$row['qty_out']; ?></td>
                            <td><?php echo (int)$row['qty_adj']; ?></td>
                            <td><?php echo $sold; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Stock bajo</h3></div>
        <div class="card-body">
            <?php if (empty($lowStockProducts)): ?>
                <p class="rpt-empty">Inventario en niveles saludables</p>
            <?php else: ?>
                <p style="font-size:13px;margin-top:0;"><?php echo (int)$lowStock; ?> producto(s) bajo el mínimo.</p>
                <div class="table-container"><table>
                    <thead><tr><th>Producto</th><th>Stock</th><th>Mín.</th><th>Faltante</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStockProducts as $lp): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($lp['name']); ?></td>
                            <td><span class="badge badge-danger"><?php echo (int)$lp['stock']; ?></span></td>
                            <td><?php echo (int)$lp['min_stock']; ?></td>
                            <td style="color:var(--dmc-DC2626, #DC2626);font-weight:600;"><?php echo (int)$lp['min_stock'] - (int)$lp['stock']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="reports-section-title">Compras, CxP y liquidez</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:22px;">
    <div class="card neumorphic" style="border-left:4px solid #DC2626;">
        <div class="card-header"><h3>Efectivo fuera de caja</h3></div>
        <div class="card-body">
            <div style="text-align:center;margin-bottom:10px;">
                <div style="font-size:24px;font-weight:700;color:var(--dmc-DC2626, #DC2626);"><?php echo fmtR((float)$purchasesLiquidity['cash_other_amount'], $currency); ?></div>
                <small style="color:var(--color-text-secondary);"><?php echo (int)$purchasesLiquidity['cash_other_count']; ?> pago(s) CxP · origen «otro fondo»</small>
            </div>
            <p style="font-size:12px;color:var(--color-text-secondary);margin:0;">
                Abonos a proveedores en efectivo que <strong>no salieron del cajón</strong>. No es medio de cobro de ventas.
            </p>
            <a href="<?php echo $viewInstance->route('app/compras'); ?>?tab=facturas" style="font-size:12px;">Ver cuentas por pagar →</a>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Cuentas por pagar</h3></div>
        <div class="card-body">
            <div class="rpt-row"><span>Saldo abierto</span><strong style="color:<?php echo (float)$purchasesLiquidity['payable_total'] > 0.009 ? '#DC2626' : '#10B981'; ?>;"><?php echo fmtR((float)$purchasesLiquidity['payable_total'], $currency); ?></strong></div>
            <div class="rpt-row muted"><span>Facturas abiertas</span><span><?php echo (int)$purchasesLiquidity['payable_count']; ?></span></div>
            <div class="rpt-row"><span>Vencido</span><strong style="color:#DC2626;"><?php echo fmtR((float)$purchasesLiquidity['payable_overdue'], $currency); ?></strong></div>
            <div class="rpt-row muted"><span>Facturas vencidas</span><span><?php echo (int)$purchasesLiquidity['payable_overdue_count']; ?></span></div>
            <div class="rpt-row rpt-row-sep"><span>Desc. comercial (periodo)</span><strong><?php echo fmtR((float)$purchasesLiquidity['purchase_commercial_disc'], $currency); ?></strong></div>
            <div class="rpt-row"><span>Desc. en pagos CxP</span><strong><?php echo fmtR((float)$purchasesLiquidity['cxp_payment_disc'], $currency); ?></strong></div>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Cobros de ventas</h3></div>
        <div class="card-body">
            <div class="rpt-row"><span>Cobrado en periodo</span><strong style="color:#10B981;"><?php echo fmtR((float)$purchasesLiquidity['sales_collected'], $currency); ?></strong></div>
            <div class="rpt-row"><span>Por cobrar (crédito)</span><strong style="color:#F59E0B;"><?php echo fmtR((float)$purchasesLiquidity['sales_pending'], $currency); ?></strong></div>
            <div class="rpt-row muted"><span>Ventas pago parcial</span><span><?php echo (int)$purchasesLiquidity['sales_partial_count']; ?></span></div>
            <div class="rpt-row rpt-row-sep"><span>Descuentos en ventas</span><strong><?php echo fmtR((float)($salesSummaryRpt['discount'] ?? 0), $currency); ?></strong></div>
            <?php if (!empty($paymentMethods)): ?>
                <div style="margin-top:10px;border-top:1px dashed var(--color-border);padding-top:8px;">
                    <?php foreach (array_slice($paymentMethods, 0, 5) as $pm): ?>
                        <div class="rpt-row muted">
                            <span><?php echo htmlspecialchars($pm['label'] ?? $pm['payment_method'] ?? ''); ?></span>
                            <span><?php echo fmtR((float)($pm['total'] ?? 0), $currency); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Gastos desde cajón (519595 / 539595)</h3></div>
        <div class="card-body">
            <div style="text-align:center;margin-bottom:10px;">
                <div style="font-size:22px;font-weight:700;"><?php echo fmtR((float)$purchasesLiquidity['drawer_expense_total'], $currency); ?></div>
                <small style="color:var(--color-text-secondary);">Neto contable del periodo</small>
            </div>
            <?php if (empty($purchasesLiquidity['drawer_expense_origins'])): ?>
                <p class="rpt-empty" style="margin:0;">Sin movimientos en cuentas de cajón</p>
            <?php else: ?>
                <?php foreach ($purchasesLiquidity['drawer_expense_origins'] as $origin): ?>
                    <div class="rpt-row muted">
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:62%;" title="<?php echo htmlspecialchars(($origin['code'] ?? '') . ' · ' . ($origin['label'] ?? '')); ?>">
                            <?php echo htmlspecialchars(($origin['code'] ?? '') . ' · ' . ($origin['label'] ?? $origin['source'] ?? '')); ?>
                        </span>
                        <span><?php echo fmtR((float)($origin['net'] ?? 0), $currency); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="<?php echo $viewInstance->route('app/contabilidad'); ?>" style="font-size:12px;">Abrir contabilidad →</a>
        </div>
    </div>
</div>

<div class="reports-section-title">Cobranza y caja</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:22px;">
    <div class="card neumorphic">
        <div class="card-header"><h3>Cuentas por cobrar</h3></div>
        <div class="card-body">
            <div style="text-align:center;margin-bottom:12px;">
                <div style="font-size:24px;font-weight:700;color:var(--color-accent-text, var(--color-primary));"><?php echo fmtR((float)$receivablesAging['total'], $currency); ?></div>
                <small style="color:var(--color-text-secondary);"><?php echo (int)$receivablesAging['cnt']; ?> facturas pendientes</small>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:13px;">
                <div class="rpt-row"><span>0-30 días</span><strong><?php echo fmtR((float)$receivablesAging['d0'], $currency); ?></strong></div>
                <div class="rpt-row"><span>31-60</span><strong><?php echo fmtR((float)$receivablesAging['d30'], $currency); ?></strong></div>
                <div class="rpt-row"><span>61-90</span><strong style="color:#F59E0B;"><?php echo fmtR((float)$receivablesAging['d60'], $currency); ?></strong></div>
                <div class="rpt-row"><span>+90 días</span><strong style="color:var(--dmc-DC2626, #DC2626);"><?php echo fmtR((float)$receivablesAging['d90'], $currency); ?></strong></div>
            </div>
            <?php if (!empty($topDebtors)): ?>
                <div style="margin-top:12px;border-top:1px dashed var(--color-border);padding-top:8px;">
                    <?php foreach (array_slice($topDebtors, 0, 4) as $d): ?>
                        <div class="rpt-row muted">
                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:55%;"><?php echo htmlspecialchars($d['customer_name']); ?></span>
                            <span><?php echo fmtR((float)$d['balance'], $currency); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Caja de hoy</h3></div>
        <div class="card-body">
            <p style="font-size:12px;color:var(--color-text-secondary);margin:0 0 10px;">Resumen del día actual, no del periodo filtrado arriba.</p>
            <?php if ($cashSummary['session']): ?>
                <div class="rpt-row muted"><span>Base inicial</span><span><?php echo fmtR((float)$cashSummary['opening'], $currency); ?></span></div>
                <div class="rpt-row muted"><span>+ Ingresos</span><strong style="color:#10B981;"><?php echo fmtR((float)$cashSummary['income'], $currency); ?></strong></div>
                <div class="rpt-row muted"><span>− Egresos</span><strong style="color:var(--dmc-DC2626, #DC2626);"><?php echo fmtR((float)$cashSummary['expense'], $currency); ?></strong></div>
                <div class="rpt-row rpt-row-total"><strong>Esperado en caja</strong><strong style="color:var(--color-accent-text, var(--color-primary));"><?php echo fmtR((float)$cashSummary['expected'], $currency); ?></strong></div>
                <small style="color:var(--color-text-secondary);">Sesión de <?php echo htmlspecialchars($cashSummary['session']['user_name'] ?? 'Usuario'); ?></small>
            <?php else: ?>
                <p class="rpt-empty">No hay caja abierta. <a href="<?php echo $viewInstance->route('app/caja'); ?>">Abrir caja</a></p>
                <div class="rpt-row"><span>Movimientos hoy (neto)</span><strong><?php echo fmtR((float)$cashSummary['net'], $currency); ?></strong></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card neumorphic">
        <div class="card-header"><h3>Gastos y comisiones</h3></div>
        <div class="card-body">
            <?php foreach (($expenseBreakdown['by_group'] ?? []) as $g): ?>
                <div class="rpt-row"><span><?php echo htmlspecialchars($g['label']); ?></span><strong><?php echo fmtR((float)$g['total'], $currency); ?></strong></div>
            <?php endforeach; ?>
            <div class="rpt-row rpt-row-sep"><span>Comisiones pendientes</span><strong style="color:#F59E0B;"><?php echo fmtR((float)$commissionSummary['pending'], $currency); ?></strong></div>
            <div class="rpt-row"><span>Comisiones registradas</span><strong><?php echo fmtR((float)$commissionSummary['paid'], $currency); ?></strong></div>
            <a href="<?php echo $viewInstance->route('app/contabilidad'); ?>?tab=commissions" style="font-size:12px;">Gestionar comisiones →</a>
        </div>
    </div>
</div>

<div class="reports-section-title">Gráficos del periodo</div>
<div class="reports-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(420px, 1fr));gap:20px;">
    <div class="card neumorphic">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <h3 style="margin:0;">Ventas diarias</h3>
            <?php echo rptChartTypeSelect('chartSalesDay', ['line','bar','pie','doughnut']); ?>
        </div>
        <div class="card-body"><canvas id="chartSalesDay" height="260"></canvas></div>
    </div>

    <?php if ($reportsFull): ?>
        <div class="card neumorphic">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <h3 style="margin:0;">Ventas por mes (12 meses)</h3>
                <?php echo rptChartTypeSelect('chartSalesMonth', ['line','bar','pie','doughnut']); ?>
            </div>
            <div class="card-body"><canvas id="chartSalesMonth" height="260"></canvas></div>
        </div>
        <div class="card neumorphic">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <h3 style="margin:0;">Ventas por categoría</h3>
                <?php echo rptChartTypeSelect('chartCategories', ['doughnut','pie','bar','line']); ?>
            </div>
            <div class="card-body"><canvas id="chartCategories" height="260"></canvas></div>
        </div>
        <div class="card neumorphic">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <h3 style="margin:0;">Métodos de pago</h3>
                <?php echo rptChartTypeSelect('chartPayMethods', ['doughnut','pie','bar','line']); ?>
            </div>
            <div class="card-body"><canvas id="chartPayMethods" height="260"></canvas></div>
        </div>
        <div class="card neumorphic">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <h3 style="margin:0;">Tendencia mes actual vs anterior</h3>
                <?php echo rptChartTypeSelect('chartTrend', ['bar','line']); ?>
            </div>
            <div class="card-body"><canvas id="chartTrend" height="260"></canvas></div>
        </div>
        <div class="card neumorphic">
            <div class="card-header"><h3>Últimos movimientos de inventario</h3></div>
            <div class="card-body">
                <?php if (empty($stockMovements)): ?>
                    <p class="rpt-empty">Sin movimientos</p>
                <?php else: ?>
                    <div class="table-container" style="max-height:320px;overflow:auto;"><table>
                        <thead><tr><th>Producto</th><th>Tipo</th><th>Cant</th><th>Origen</th><th>Fecha</th></tr></thead>
                        <tbody>
                        <?php foreach ($stockMovements as $sm):
                            $typeLabel = $sm['type'] === 'in' ? 'Entrada' : ($sm['type'] === 'out' ? 'Salida' : 'Ajuste');
                            $typeClass = $sm['type'] === 'in' ? 'badge-success' : ($sm['type'] === 'out' ? 'badge-danger' : 'badge-warning');
                            $dt = $sm['movement_date'] ?? $sm['created_at'];
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sm['product_name']); ?></td>
                                <td><span class="badge <?php echo $typeClass; ?>"><?php echo $typeLabel; ?></span></td>
                                <td><?php echo (int)$sm['quantity']; ?></td>
                                <td style="font-size:12px;"><?php echo htmlspecialchars($sm['reference_type'] ?? ''); ?></td>
                                <td style="font-size:12px;"><?php echo $dt ? date('d/m/Y H:i', strtotime($dt)) : '—'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ([
            'Ventas por mes (12 meses)',
            'Ventas por categoría',
            'Métodos de pago',
            'Tendencia mes vs anterior',
            'Trazabilidad de inventario',
        ] as $lockedTitle): ?>
            <div class="card neumorphic feature-locked">
                <div class="card-header"><h3><?php echo htmlspecialchars($lockedTitle); ?></h3></div>
                <div class="card-body feature-locked-body">
                    <div class="feature-locked-overlay">
                        <strong>Incluido en planes superiores</strong>
                        <p>Actualiza a <?php echo $upgradeLabel; ?> para desbloquear.</p>
                        <a href="<?php echo $viewInstance->route('app/soporte'); ?>" class="btn btn-primary btn-sm">Desbloquear</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
.reports-section-title {
    font-size: 14px;
    font-weight: 700;
    color: var(--color-text-secondary);
    text-transform: uppercase;
    letter-spacing: .04em;
    margin: 4px 0 12px;
}
.rpt-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 6px 0;
    font-size: 13px;
    border-bottom: 1px dashed var(--color-border);
}
.rpt-row.muted { font-size: 12px; color: var(--color-text-secondary); }
.rpt-row-sep { border-top: 1px dashed var(--color-border); margin-top: 4px; }
.rpt-row-total {
    border-top: 2px solid var(--color-border);
    border-bottom: none;
    margin-top: 6px;
    padding-top: 10px;
}
.rpt-empty { text-align: center; color: var(--color-text-secondary); padding: 18px; margin: 0; font-size: 13px; }
#rptPsTable thead th {
    color: #ffffff !important;
}
#rptPsTable th.rpt-ps-sortable {
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
    color: #ffffff !important;
}
#rptPsTable th.rpt-ps-sortable:hover {
    color: #ffffff !important;
    text-decoration: underline;
    text-underline-offset: 3px;
    opacity: 1;
}
#rptPsTable th.rpt-ps-sortable.is-active {
    color: #ffffff !important;
    font-weight: 700;
}
#rptPsTable th.rpt-ps-sortable .rpt-ps-ind {
    display: inline-block;
    min-width: 12px;
    font-size: 10px;
    opacity: .95;
    color: #A7F3D0 !important;
}
</style>

<script>
function rptPreset(key) {
    var from = document.getElementById('rptFrom');
    var to = document.getElementById('rptTo');
    if (!from || !to) return;
    var now = new Date();
    var pad = function(n) { return String(n).padStart(2, '0'); };
    var fmt = function(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
    var end = fmt(now);
    var start = end;
    if (key === 'today') {
        start = end;
    } else if (key === 'month') {
        start = fmt(new Date(now.getFullYear(), now.getMonth(), 1));
    } else if (key === 'prev_month') {
        var pm = new Date(now.getFullYear(), now.getMonth() - 1, 1);
        start = fmt(pm);
        end = fmt(new Date(now.getFullYear(), now.getMonth(), 0));
    } else if (key === '30d') {
        var d30 = new Date(now);
        d30.setDate(d30.getDate() - 29);
        start = fmt(d30);
    }
    from.value = start;
    to.value = end;
    from.closest('form').submit();
}

(function() {
    var form = document.getElementById('rptPsForm');
    var body = document.getElementById('rptPsBody');
    var meta = document.getElementById('rptPsMeta');
    var table = document.getElementById('rptPsTable');
    if (!form || !body) return;

    var base = <?php echo json_encode($reportBase); ?>;
    var currency = <?php echo json_encode([
        'symbol' => $currency['symbol'] ?? '$',
        'decimals' => (int)($currency['decimals'] ?? 2),
        'decimal' => $currency['decimal'] ?? ',',
        'thousands' => $currency['thousands'] ?? '.',
    ]); ?>;
    var defaultFrom = <?php echo json_encode($dateFrom); ?>;
    var defaultTo = <?php echo json_encode($dateTo); ?>;
    var sortState = { sort: 'qty', dir: 'desc' };
    var timer = null;
    var abortCtrl = null;

    function fmtMoney(n) {
        var parts = Number(n || 0).toFixed(currency.decimals).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, currency.thousands);
        return currency.symbol + ' ' + parts.join(currency.decimal);
    }

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function filterParams() {
        var qEl = document.getElementById('rptPsQ');
        var fromEl = document.getElementById('rptPsFrom');
        var toEl = document.getElementById('rptPsTo');
        return {
            q: (qEl && qEl.value || '').trim(),
            from: (fromEl && fromEl.value) || defaultFrom,
            to: (toEl && toEl.value) || defaultTo,
            sort: sortState.sort,
            dir: sortState.dir
        };
    }

    function qs(params) {
        return 'from=' + encodeURIComponent(params.from)
            + '&to=' + encodeURIComponent(params.to)
            + '&q=' + encodeURIComponent(params.q)
            + '&sort=' + encodeURIComponent(params.sort)
            + '&dir=' + encodeURIComponent(params.dir);
    }

    function syncSortHeaders() {
        if (!table) return;
        table.querySelectorAll('th.rpt-ps-sortable').forEach(function(th) {
            var key = th.getAttribute('data-sort');
            var ind = th.querySelector('.rpt-ps-ind');
            var active = key === sortState.sort;
            th.classList.toggle('is-active', active);
            th.classList.toggle('is-asc', active && sortState.dir === 'asc');
            th.classList.toggle('is-desc', active && sortState.dir === 'desc');
            if (ind) ind.textContent = active ? (sortState.dir === 'asc' ? '▲' : '▼') : '';
        });
    }

    function render(rows, from, to) {
        if (!rows || !rows.length) {
            body.innerHTML = '<tr class="rpt-ps-empty"><td colspan="7"><p class="rpt-empty">Sin ventas para el filtro indicado</p></td></tr>';
            if (meta) meta.textContent = '0 productos · ' + from + ' → ' + to;
            return;
        }
        var html = '';
        rows.forEach(function(p, i) {
            html += '<tr>'
                + '<td>' + (i + 1) + '</td>'
                + '<td style="font-size:12px;color:var(--color-text-secondary);">' + esc(p.code || '—') + '</td>'
                + '<td style="font-size:12px;color:var(--color-text-secondary);">' + esc(p.ean || '—') + '</td>'
                + '<td>' + esc(p.name || '') + '</td>'
                + '<td><span class="badge badge-success">' + Math.round(Number(p.total_qty || 0)) + '</span></td>'
                + '<td>' + fmtMoney(p.total_sales) + '</td>'
                + '<td>' + Number(p.sale_count || 0) + '</td>'
                + '</tr>';
        });
        body.innerHTML = html;
        if (meta) meta.textContent = rows.length + ' producto' + (rows.length === 1 ? '' : 's') + ' · ' + from + ' → ' + to;
    }

    function load() {
        var p = filterParams();
        syncSortHeaders();
        if (meta) meta.textContent = 'Cargando…';
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var url = base + '?action=product_sales&' + qs(p);
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: abortCtrl ? abortCtrl.signal : undefined
        }).then(function(r) { return r.json(); }).then(function(data) {
            if (!data || !data.success) {
                body.innerHTML = '<tr><td colspan="7"><p class="rpt-empty">No se pudo cargar el listado</p></td></tr>';
                if (meta) meta.textContent = '';
                return;
            }
            if (data.sort) sortState.sort = data.sort;
            if (data.dir) sortState.dir = data.dir;
            syncSortHeaders();
            render(data.rows || [], data.from || p.from, data.to || p.to);
        }).catch(function(err) {
            if (err && err.name === 'AbortError') return;
            body.innerHTML = '<tr><td colspan="7"><p class="rpt-empty">Error de red al consultar</p></td></tr>';
            if (meta) meta.textContent = '';
        });
    }

    function exportFile(action) {
        window.location.href = base + '?action=' + encodeURIComponent(action) + '&' + qs(filterParams());
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        load();
    });

    var qInput = document.getElementById('rptPsQ');
    if (qInput) {
        qInput.addEventListener('input', function() {
            clearTimeout(timer);
            timer = setTimeout(load, 350);
        });
    }

    if (table) {
        table.querySelectorAll('th.rpt-ps-sortable').forEach(function(th) {
            th.addEventListener('click', function() {
                var key = th.getAttribute('data-sort') || 'qty';
                if (sortState.sort === key) {
                    sortState.dir = sortState.dir === 'asc' ? 'desc' : 'asc';
                } else {
                    sortState.sort = key;
                    sortState.dir = (key === 'name' || key === 'code' || key === 'ean') ? 'asc' : 'desc';
                }
                load();
            });
        });
    }

    var clearBtn = document.getElementById('rptPsClear');
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            if (qInput) qInput.value = '';
            var fromEl = document.getElementById('rptPsFrom');
            var toEl = document.getElementById('rptPsTo');
            if (fromEl) fromEl.value = defaultFrom;
            if (toEl) toEl.value = defaultTo;
            sortState = { sort: 'qty', dir: 'desc' };
            load();
        });
    }

    var excelBtn = document.getElementById('rptPsExcel');
    if (excelBtn) excelBtn.addEventListener('click', function() { exportFile('product_sales_xlsx'); });
    var pdfBtn = document.getElementById('rptPsPdf');
    if (pdfBtn) pdfBtn.addEventListener('click', function() { exportFile('product_sales_pdf'); });

    syncSortHeaders();
    if (meta) {
        meta.textContent = <?php echo (int)count($productSalesMovements); ?> + ' productos · ' + defaultFrom + ' → ' + defaultTo;
    }
})();

(function() {
    var isDark = document.body.classList.contains('dark-mode');
    var gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    var textColor = isDark ? '#CBD5E1' : '#64748B';
    var reportsFull = <?php echo $reportsFull ? 'true' : 'false'; ?>;
    var symbol = <?php echo json_encode($currency['symbol'] ?? '$'); ?>;
    var palette = ['#0D7C4A','#10B981','#34D399','#7C3AED','#F59E0B','#3B82F6','#EF4444','#EC4899','#059669','#047857'];
    var STORAGE_KEY = 'seri_rpt_chart_types_v1';
    var instances = {};
    var builders = {};
    var defaults = {
        chartSalesDay: 'line',
        chartChannel: 'bar',
        chartProfit: 'bar',
        chartInventoryMonth: 'bar',
        chartSalesMonth: 'line',
        chartCategories: 'doughnut',
        chartPayMethods: 'doughnut',
        chartTrend: 'bar'
    };

    function moneyTick(v) { return symbol + ' ' + Number(v).toLocaleString('es-CO', { maximumFractionDigits: 0 }); }
    function isCircular(t) { return t === 'pie' || t === 'doughnut'; }

    function loadPrefs() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            return raw ? (JSON.parse(raw) || {}) : {};
        } catch (e) { return {}; }
    }
    function savePrefs(prefs) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs)); } catch (e) {}
    }
    function getType(id) {
        var prefs = loadPrefs();
        var sel = document.querySelector('.rpt-chart-type[data-chart-id="' + id + '"]');
        var allowed = sel
            ? Array.prototype.map.call(sel.options, function(o) { return o.value; })
            : ['line','bar','pie','doughnut'];
        var t = prefs[id] || defaults[id] || 'line';
        if (allowed.indexOf(t) === -1) t = defaults[id] || allowed[0] || 'line';
        return t;
    }
    function setType(id, type) {
        var prefs = loadPrefs();
        prefs[id] = type;
        savePrefs(prefs);
    }
    function syncSelect(id) {
        var sel = document.querySelector('.rpt-chart-type[data-chart-id="' + id + '"]');
        if (sel) sel.value = getType(id);
    }

    function baseOptions(circular, money, showLegend) {
        if (circular) {
            return {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: textColor, padding: 12 } },
                    tooltip: money ? { callbacks: { label: function(ctx) { return ctx.label + ': ' + moneyTick(ctx.raw); } } } : {}
                }
            };
        }
        return {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: !!showLegend, labels: { color: textColor } } },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, callback: money ? moneyTick : undefined } },
                x: { grid: { display: false }, ticks: { color: textColor, maxTicksLimit: 12 } }
            }
        };
    }

    function makeDataset(label, data, type, opts) {
        opts = opts || {};
        var circular = isCircular(type);
        return {
            label: label,
            data: data,
            borderColor: opts.border || '#10B981',
            backgroundColor: circular
                ? (opts.colors || palette)
                : (opts.fill || 'rgba(16,185,129,0.15)'),
            borderWidth: circular ? 2 : 1,
            fill: !circular && type === 'line',
            tension: 0.3,
            pointRadius: type === 'line' ? 2 : 0,
            borderRadius: type === 'bar' ? 6 : 0
        };
    }

    function destroyChart(id) {
        if (instances[id]) {
            try { instances[id].destroy(); } catch (e) {}
            instances[id] = null;
        }
    }

    function mount(id) {
        var build = builders[id];
        if (!build) return;
        destroyChart(id);
        syncSelect(id);
        instances[id] = build(getType(id));
    }

    builders.chartSalesDay = function(type) {
        var el = document.getElementById('chartSalesDay');
        if (!el) return null;
        return new Chart(el, {
            type: type,
            data: {
                labels: <?php echo json_encode($salesDaysLabels); ?>,
                datasets: [makeDataset('Ventas', <?php echo json_encode($salesDaysData); ?>, type, {
                    colors: palette, fill: 'rgba(13,124,74,0.65)', border: '#0D7C4A'
                })]
            },
            options: baseOptions(isCircular(type), true)
        });
    };

    builders.chartChannel = function(type) {
        var el = document.getElementById('chartChannel');
        if (!el) return null;
        return new Chart(el, {
            type: type,
            data: {
                labels: <?php echo json_encode($channelChartLabels); ?>,
                datasets: [makeDataset('Utilidad', <?php echo json_encode($channelChartData); ?>, type, {
                    colors: palette, fill: 'rgba(13,124,74,0.7)', border: '#0D7C4A'
                })]
            },
            options: baseOptions(isCircular(type), true)
        });
    };

    builders.chartProfit = function(type) {
        var el = document.getElementById('chartProfit');
        if (!el) return null;
        var circular = isCircular(type);
        return new Chart(el, {
            type: type,
            data: {
                labels: <?php echo json_encode($profitLabels); ?>,
                datasets: [{
                    label: 'Utilidad',
                    data: <?php echo json_encode($profitData); ?>,
                    backgroundColor: circular ? palette : <?php echo json_encode($profitColors); ?>,
                    borderColor: '#0D7C4A',
                    borderWidth: circular ? 2 : 0,
                    borderRadius: 6,
                    fill: type === 'line',
                    tension: 0.3
                }]
            },
            options: circular ? baseOptions(true, true) : {
                indexAxis: type === 'bar' ? 'y' : 'x',
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function(ctx) { return moneyTick(ctx.raw); } } } },
                scales: {
                    x: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, callback: moneyTick } },
                    y: { grid: { display: false }, ticks: { color: textColor } }
                }
            }
        });
    };

    builders.chartInventoryMonth = function(type) {
        var el = document.getElementById('chartInventoryMonth');
        if (!el) return null;
        var t = type === 'line' ? 'line' : 'bar';
        return new Chart(el, {
            type: t,
            data: {
                labels: <?php echo json_encode($invMonthLabels); ?>,
                datasets: [
                    { label: 'Entradas', data: <?php echo json_encode($invInData); ?>, backgroundColor: 'rgba(16,185,129,0.7)', borderColor: '#10B981', borderRadius: 4, tension: 0.3, fill: t === 'line' },
                    { label: 'Salidas', data: <?php echo json_encode($invOutData); ?>, backgroundColor: 'rgba(239,68,68,0.55)', borderColor: '#EF4444', borderRadius: 4, tension: 0.3, fill: t === 'line' },
                    { label: 'Vendidas', data: <?php echo json_encode($invSoldData); ?>, backgroundColor: 'rgba(59,130,246,0.55)', borderColor: '#3B82F6', borderRadius: 4, tension: 0.3, fill: t === 'line' }
                ]
            },
            options: baseOptions(false, false, true)
        });
    };

    if (reportsFull) {
        builders.chartSalesMonth = function(type) {
            var el = document.getElementById('chartSalesMonth');
            if (!el) return null;
            return new Chart(el, {
                type: type,
                data: {
                    labels: <?php echo json_encode($salesMonthsLabels); ?>,
                    datasets: [makeDataset('Ventas', <?php echo json_encode($salesMonthsData); ?>, type, {
                        colors: palette, fill: 'rgba(13,124,74,0.65)', border: '#0D7C4A'
                    })]
                },
                options: baseOptions(isCircular(type), true)
            });
        };

        builders.chartCategories = function(type) {
            var el = document.getElementById('chartCategories');
            if (!el) return null;
            var circular = isCircular(type);
            return new Chart(el, {
                type: type,
                data: {
                    labels: <?php echo json_encode($catLabels); ?>,
                    datasets: [makeDataset('Categorías', <?php echo json_encode($catData); ?>, type, {
                        colors: palette, fill: 'rgba(13,124,74,0.65)', border: circular ? (isDark ? '#1E293B' : '#fff') : '#0D7C4A'
                    })]
                },
                options: baseOptions(circular, true, !circular)
            });
        };

        builders.chartPayMethods = function(type) {
            var el = document.getElementById('chartPayMethods');
            if (!el) return null;
            var circular = isCircular(type);
            return new Chart(el, {
                type: type,
                data: {
                    labels: <?php echo json_encode($payMethodLabels); ?>,
                    datasets: [makeDataset('Monto', <?php echo json_encode($payMethodData); ?>, type, {
                        colors: palette, fill: 'rgba(59,130,246,0.55)', border: circular ? (isDark ? '#1E293B' : '#fff') : '#3B82F6'
                    })]
                },
                options: baseOptions(circular, true, false)
            });
        };

        builders.chartTrend = function(type) {
            var el = document.getElementById('chartTrend');
            if (!el) return null;
            var t = type === 'line' ? 'line' : 'bar';
            return new Chart(el, {
                type: t,
                data: {
                    labels: <?php echo json_encode($trendLabels); ?>,
                    datasets: [
                        { label: 'Mes actual', data: <?php echo json_encode($trendCurrent); ?>, backgroundColor: 'rgba(13,124,74,0.7)', borderColor: '#0D7C4A', borderRadius: 4, tension: 0.3, fill: t === 'line' },
                        { label: 'Mes anterior', data: <?php echo json_encode($trendLast); ?>, backgroundColor: 'rgba(100,116,139,0.35)', borderColor: '#64748B', borderRadius: 4, tension: 0.3, fill: t === 'line' }
                    ]
                },
                options: baseOptions(false, false, true)
            });
        };
    }

    Object.keys(builders).forEach(mount);

    document.querySelectorAll('.rpt-chart-type').forEach(function(sel) {
        syncSelect(sel.getAttribute('data-chart-id'));
        sel.addEventListener('change', function() {
            var id = sel.getAttribute('data-chart-id');
            setType(id, sel.value);
            mount(id);
        });
    });
})();
</script>
