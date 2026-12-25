<?php
$inventorySegments = $uri->getSegments();
$inventorySection = $inventorySegments[0] ?? '';
$inventoryPage = $inventorySegments[1] ?? '';
$inventoryActive = in_array($inventorySection, ['stock', 'stockstandard', 'stockmove', 'stockadjustment', 'stockopname'], true);
?>
<li class="tm-main-navbar uk-parent <?= $inventoryActive ? 'uk-active uk-open' : '' ?>">
    <a class="tm-h3" href=""><img src="img/layout/inventori.svg" uk-svg><?= lang('Global.inventory') ?><span uk-nav-parent-icon></span></a>
    <ul class="uk-nav-sub">
        <li class="tm-h4 <?= $inventorySection === 'stock' && $inventoryPage === 'inventory' ? 'uk-active' : '' ?>">
            <a href="<?= base_url('stock/inventory') ?>"><?= lang('Global.storeAssets') ?></a>
        </li>
        <?php if (in_groups(['owner', 'supervisor', 'logistik', 'operator'])) : ?>
            <?php if (in_groups('owner')) : ?>
                <li class="tm-h4 <?= $inventorySection === 'stock' && $inventoryPage === 'supplier' ? 'uk-active' : '' ?>">
                    <a href="<?= base_url('stock/supplier') ?>"><?= lang('Global.supplier') ?></a>
                </li>
            <?php endif; ?>
            <?php if (in_groups(['owner', 'logistik'])) : ?>
                <li class="tm-h4 <?= $inventorySection === 'stock' && $inventoryPage === 'purchase' ? 'uk-active' : '' ?>">
                    <a href="<?= base_url('stock/purchase') ?>"><?= lang('Global.purchase') ?></a>
                </li>
            <?php endif; ?>
            <?php if (in_groups('owner')) : ?>
                <li class="tm-h4 <?= $inventorySection === 'stockadjustment' ? 'uk-active' : '' ?>">
                    <a href="<?= base_url('stockadjustment') ?>"><?= lang('Global.stockAdj') ?></a>
                </li>
            <?php endif; ?>
            <li class="tm-h4 <?= $inventorySection === 'stock' && $inventoryPage === '' ? 'uk-active' : '' ?>">
                <a href="<?= base_url('stock') ?>"><?= lang('Global.stock') ?></a>
            </li>
        <?php endif; ?>
        <?php if (in_groups(['owner', 'supervisor', 'investor', 'logistik', 'operator'])) : ?>
            <li class="tm-h4 <?= $inventorySection === 'stockstandard' ? 'uk-active' : '' ?>">
                <a href="<?= base_url('stockstandard') ?>"><?= lang('Global.standardStock') ?></a>
            </li>
        <?php endif; ?>
        <?php if (in_groups(['owner', 'supervisor', 'logistik', 'operator'])) : ?>
            <li class="tm-h4 <?= $inventorySection === 'stockmove' ? 'uk-active' : '' ?>">
                <a href="<?= base_url('stockmove') ?>"><?= lang('Global.stockMove') ?></a>
            </li>
            <li class="tm-h4 <?= $inventorySection === 'stockopname' ? 'uk-active' : '' ?>">
                <a href="<?= base_url('stockopname') ?>">Stock Opname</a>
            </li>
        <?php endif; ?>
    </ul>
</li>
