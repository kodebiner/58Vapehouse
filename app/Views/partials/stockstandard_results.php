<p class="uk-light uk-text-small">Menampilkan <?= $totalRows ? $offset + 1 : 0 ?>–<?= $offset + count($stocks) ?> dari <?= number_format($totalRows, 0, ',', '.') ?> data</p>
<div class="uk-light uk-text-small uk-margin-small-bottom" role="note" aria-label="Legenda kebutuhan stok">
    <strong>Legenda Kebutuhan Stok:</strong>
    <span class="uk-display-inline-block uk-margin-small-right" style="color: #f0506e !important;">Merah (-): Perlu restock</span>
    <span class="uk-display-inline-block uk-margin-small-right" style="color: #32d296 !important;">Hijau (0): Aman / sesuai standar</span>
    <span class="uk-display-inline-block" style="color: #FFC000 !important;">Kuning (+): Perlu redistribusi / pemindahan stok</span>
</div>
<div class="uk-overflow-auto">
    <table class="uk-table uk-table-middle uk-table-divider uk-light">
        <thead><tr><th>No</th><th>Outlet</th><th>Produk</th><th>Stok Aktual</th><th>Standar Stok</th><th>Kebutuhan Stok</th><th>Tanggal Update</th><th>User Update</th></tr></thead>
        <tbody>
        <?php foreach ($stocks as $i => $stock) : $requirement = (int) $stock['requirement']; ?>
            <tr>
                <td><?= $offset + $i + 1 ?></td><td><?= esc($stock['outletname']) ?></td>
                <td><?= esc(trim($stock['productname'] . ' ' . $stock['variantname'])) ?><br><small><?= esc($stock['sku']) ?></small></td>
                <td><?= (int) $stock['actual_qty'] ?></td><td><?= (int) $stock['standard_qty'] ?></td>
                <td style="color: <?= $requirement > 0 ? '#FFC000' : ($requirement < 0 ? '#f0506e' : '#32d296') ?> !important;"><?= $requirement > 0 ? '+' : '' ?><?= $requirement ?></td>
                <td><?= $stock['updated_at'] ? esc(date('d-m-Y H:i', strtotime($stock['updated_at']))) : '-' ?></td>
                <td><?= esc($stock['updated_by_name'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$stocks) : ?><tr><td colspan="8" class="uk-text-center">Tidak ada data.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?= $pagerLinks ?>
