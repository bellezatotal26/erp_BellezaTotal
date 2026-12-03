<?php
/**
 * Encabezado ordenable (A→Z / menor→mayor y Z→A / mayor→menor).
 * Vars: $label, $column, $filters (sort/dir/query), $baseUrl, $anchor (opcional, id sin #)
 */
$label = $label ?? '';
$column = $column ?? '';
$filters = $filters ?? [];
$baseUrl = $baseUrl ?? '';
$anchor = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($anchor ?? '')) ?: '';
$currentSort = $filters['sort'] ?? '';
$currentDir = $filters['dir'] ?? 'desc';
$nextDir = ($currentSort === $column && $currentDir === 'asc') ? 'desc' : 'asc';
$query = $filters['query'] ?? [];
$query['sort'] = $column;
$query['dir'] = $nextDir;
unset($query['page']);
$href = $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . http_build_query($query);
if ($anchor !== '') {
    $href .= '#' . $anchor;
}
$tip = 'Clic: A→Z / menor→mayor · otro clic: Z→A / mayor→menor';
$arrowHtml = '<span class="sortable-th__arrow" style="opacity:.35;" aria-hidden="true"> ↕</span>';
if ($currentSort === $column) {
    $arrowHtml = '<span class="sortable-th__arrow" aria-hidden="true">'
        . ($currentDir === 'asc' ? ' ↑' : ' ↓')
        . '</span>';
    $tip = $currentDir === 'asc'
        ? 'Orden actual: A→Z / menor→mayor. Clic para invertir.'
        : 'Orden actual: Z→A / mayor→menor. Clic para invertir.';
}
?>
<a href="<?php echo htmlspecialchars($href); ?>" class="sortable-th" data-sort-preserve-scroll="1" style="color:inherit;text-decoration:none;white-space:nowrap;" title="<?php echo htmlspecialchars($tip); ?>">
    <?php echo htmlspecialchars($label); ?><?php echo $arrowHtml; ?>
</a>
<?php if (empty($GLOBALS['__seri_sortable_scroll_js'])): $GLOBALS['__seri_sortable_scroll_js'] = true; ?>
<script>
(function () {
    var KEY = 'seri_sortable_scroll_y';
    document.addEventListener('click', function (e) {
        var a = e.target && e.target.closest ? e.target.closest('a.sortable-th[data-sort-preserve-scroll]') : null;
        if (!a) return;
        try {
            sessionStorage.setItem(KEY, String(window.scrollY || window.pageYOffset || 0));
        } catch (err) {}
    }, true);
    function restore() {
        try {
            var raw = sessionStorage.getItem(KEY);
            if (raw === null) return;
            sessionStorage.removeItem(KEY);
            var y = parseInt(raw, 10);
            if (isNaN(y)) return;
            window.scrollTo(0, y);
            requestAnimationFrame(function () { window.scrollTo(0, y); });
            setTimeout(function () { window.scrollTo(0, y); }, 80);
        } catch (err) {}
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', restore);
    } else {
        restore();
    }
})();
</script>
<?php endif; ?>
