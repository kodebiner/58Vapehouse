<table>
    <thead>
        <?= view('exports/header', [
            'exportTitle' => 'Standar Stok',
            'exportBusinessName' => $exportBusinessName,
            'exportAddress' => $exportAddress,
            'columnCount' => 5 + 3 * count($exportOutlets),
        ]) ?>
        <tr>
            <th>Status</th><th>Nama</th><th>Merek</th><th>Kategori</th><th>Total Stok</th>
            <?php foreach (['Stok Aktual', 'Standar Stok', 'Kebutuhan Stok'] as $group) : ?>
                <?php foreach ($exportOutlets as $outlet) : ?><th><?= esc($group . ' ' . $outlet['name']) ?></th><?php endforeach; ?>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $item) : $row = $item['row']; ?>
        <tr>
            <td><?= (int) $row['status'] === 1 ? 'Aktif' : 'Tidak Aktif' ?></td>
            <td><?= esc(trim($row['productname'] . ' ' . $row['variantname'])) ?></td>
            <td><?= esc($row['brand'] ?? '') ?></td><td><?= esc($row['category'] ?? '') ?></td><td><?= $item['total'] ?></td>
            <?php foreach (['actual_qty', 'standard_qty', 'requirement'] as $field) : ?>
                <?php foreach ($exportOutlets as $outlet) : ?><td><?= (int) ($item['outlets'][$outlet['id']][$field] ?? 0) ?></td><?php endforeach; ?>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
