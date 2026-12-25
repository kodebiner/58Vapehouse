<?php $columnCount = 5 + 3 * count($exportOutlets); ?>
<table>
    <thead>
        <?= view('exports/header', [
            'exportTitle' => 'Standar Stok',
            'exportBusinessName' => $exportBusinessName,
            'exportAddress' => $exportAddress,
            'columnCount' => $columnCount,
        ]) ?>
        <tr><th colspan="<?= $columnCount ?>" style="text-align:left;">Legenda Kebutuhan Stok</th></tr>
        <tr><td colspan="<?= $columnCount ?>" style="color: #FF0000;">Merah (-): Perlu restock</td></tr>
        <tr><td colspan="<?= $columnCount ?>" style="color: #008000;">Hijau (0): Aman / sesuai standar</td></tr>
        <tr><td colspan="<?= $columnCount ?>" style="color: #FFC000;">Kuning (+): Perlu redistribusi / pemindahan stok</td></tr>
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
                <?php foreach ($exportOutlets as $outlet) : $qty = (int) ($item['outlets'][$outlet['id']][$field] ?? 0); ?>
                    <?php if ($field === 'requirement') : ?>
                        <td style="mso-number-format: '+0;-0;0'; color: <?= $qty > 0 ? '#FFC000' : ($qty < 0 ? '#FF0000' : '#008000') ?>;"><?= $qty > 0 ? '+' : '' ?><?= $qty ?></td>
                    <?php else : ?>
                        <td><?= $qty ?></td>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
