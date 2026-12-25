<?= $this->extend('layout') ?>

<?= $this->section('extraScript') ?>
    <script src="js/ajax.googleapis.com_ajax_libs_jquery_3.6.4_jquery.min.js"></script>
    <script src="js/cdn.datatables.net_1.13.4_js_jquery.dataTables.min.js"></script>
<?= $this->endSection() ?>

<?= $this->section('main') ?>

<!-- Page Heading -->
<div class="tm-card-header tm-actions-header uk-light">
    <div uk-grid class="uk-flex-middle uk-flex-between uk-grid-small">
        <div class="uk-width-expand@m">
            <h3 class="tm-h3 uk-margin-remove"><?=lang('Global.inventoryList')?></h3>
        </div>

        <div class="uk-width-auto@m uk-width-1-1 tm-header-actions">
            <?php if (in_groups('owner') && in_array((int) $outletPick, $allowedOutletIds, true)) { ?>
                <!-- Button Trigger Modal Add -->
                <button type="button" class="uk-button uk-button-primary uk-preserve-color" uk-toggle="target: #tambahdata"><?=lang('Global.addInventory')?></button>
                <!-- End Of Button Trigger Modal Add -->
            <?php } ?>

            <!-- Button Export -->
            <a class="uk-button uk-button-success uk-preserve-color" target="_blank" href="export/inventory"><?=lang('Global.export')?></a>
            <!-- End Of Button Export -->
        </div>
    </div>
</div>
<!-- End Of Page Heading -->

<?= view('Views/Auth/_message_block') ?>

<?php if (in_groups('owner')) : ?>
<!-- Modal Add -->
<div uk-modal class="uk-flex-top" id="tambahdata">
    <div class="uk-modal-dialog uk-margin-auto-vertical">
        <div class="uk-modal-content">
            <div class="uk-modal-header">
                <div class="uk-child-width-1-2" uk-grid>
                    <div>
                        <h5 class="uk-modal-title" id="tambahdata" ><?=lang('Global.addInventory')?></h5>
                    </div>
                    <div class="uk-text-right">
                        <button class="uk-modal-close uk-icon-button-delete" uk-icon="icon: close;" type="button"></button>
                    </div>
                </div>
            </div>
            <div class="uk-modal-body">
                <form class="uk-form-stacked" role="form" action="stock/createinv" method="post">
                    <?= csrf_field() ?>

                    <div class="uk-margin">
                        <label class="uk-form-label" for="outlet"><?=lang('Global.outlet')?></label>
                        <div class="uk-form-controls">
                            <select class="uk-select" name="outlet" required>
                                <option disabled><?=lang('Global.outlet')?></option>
                                <?php foreach ($outlets as $outlet) {
                                    if ($outlet['id'] === $outletPick) {
                                        $checked = 'selected';
                                    } else {
                                        $checked = 'disabled';
                                    } ?>
                                    <option value="<?= $outlet['id']; ?>" <?=$checked?>><?= $outlet['name']; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="uk-margin-bottom">
                        <label class="uk-form-label" for="name"><?=lang('Global.name')?></label>
                        <div class="uk-form-controls">
                            <input type="text" class="uk-input <?php if (session('errors.name')) : ?>tm-form-invalid<?php endif ?>" id="name" name="name" placeholder="<?=lang('Global.name')?>" required />
                        </div>
                    </div>

                    <div class="uk-margin-bottom">
                        <label class="uk-form-label" for="qty"><?=lang('Global.quantity')?></label>
                        <div class="uk-form-controls">
                            <input type="number" class="uk-input <?php if (session('errors.quantity')) : ?>tm-form-invalid<?php endif ?>" id="qty" name="qty" placeholder="<?=lang('Global.quantity')?>" required />
                        </div>
                    </div>

                    <div class="uk-margin-bottom">
                        <label class="uk-form-label" for="price"><?=lang('Global.inventoryPrice')?></label>
                        <div class="uk-form-controls">
                            <input type="number" step="any" min="0" class="uk-input <?php if (session('errors.price')) : ?>tm-form-invalid<?php endif ?>" id="price" name="price" placeholder="<?=lang('Global.inventoryPrice')?>" required />
                        </div>
                    </div>

                    <hr>

                    <div class="uk-margin">
                        <button type="submit" class="uk-button uk-button-primary"><?=lang('Global.save')?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- End Of Modal Add -->

<?php endif; ?>
<!-- Table Of Content -->
<div class="uk-overflow-auto uk-margin">
    <table class="uk-table uk-table-justify uk-table-middle uk-table-divider uk-light" id="example" style="width:100%">
        <thead>
            <tr>
                <th class="uk-text-center uk-width-small">No</th>
                <th class="uk-width-medium"><?=lang('Global.name')?></th>
                <th class="uk-text-center uk-width-small"><?=lang('Global.outlet')?></th>
                <th class="uk-text-center uk-width-small"><?=lang('Global.quantity')?></th>
                <th class="uk-text-center uk-width-small"><?=lang('Global.inventoryPrice')?></th>
                <?php if (in_groups('owner')) : ?><th class="uk-text-center uk-width-small"><?=lang('Global.action')?></th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1 ; ?>
            <?php foreach ($inventory as $inv) : ?>
                <tr>
                    <td class="uk-text-center uk-width-small"><?= $i++; ?></td>
                    <td class="uk-width-medium"><?= $inv['name']; ?></td>
                    <td class="uk-text-center uk-width-small">
                        <?php foreach ($outlets as $outlet) {
                            if ($outlet['id'] === $inv['outletid']) {
                                echo $outlet['name'];
                            }
                        } ?>
                    </td>
                    <td class="uk-text-center uk-width-small"><?= $inv['qty']; ?></td>
                    <td class="uk-text-center uk-width-small">Rp <?= number_format((int)($inv['price'] ?? 0), 0, ',', '.'); ?></td>
                    <?php if (in_groups('owner')) : ?>
                    <td class="uk-child-width-auto uk-flex-center uk-grid-row-small uk-grid-column-small" uk-grid>
                        <!-- Button Trigger Modal Edit -->
                        <div>
                            <a class="uk-icon-button" uk-icon="pencil" uk-toggle="target: #editdata<?= $inv['id'] ?>"></a>
                        </div>
                        <!-- End Of Button Trigger Modal Edit -->

                        <!-- Button Delete -->
                        <div>
                            <a uk-icon="trash" class="uk-icon-button-delete" href="stock/deleteinv/<?= $inv['id'] ?>" onclick="return confirm('<?=lang('Global.deleteConfirm')?>')"></a>
                        </div>
                        <!-- End Of Button Delete -->
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- End Of Table Content -->

<?php if (in_groups('owner')) : ?>
<!-- Modal Edit -->
<?php foreach ($inventory as $inv) : ?>
    <div uk-modal class="uk-flex-top" id="editdata<?= $inv['id'] ?>">
        <div class="uk-modal-dialog uk-margin-auto-vertical">
            <div class="uk-modal-content">
                <div class="uk-modal-header">
                    <div class="uk-child-width-1-2" uk-grid>
                        <div>
                            <h5 class="uk-modal-title" id="editdata"><?=lang('Global.updateData')?></h5>
                        </div>
                        <div class="uk-text-right">
                            <button class="uk-modal-close uk-icon-button-delete" uk-icon="icon: close;" type="button"></button>
                        </div>
                    </div>
                </div>

                <div class="uk-modal-body">
                    <form class="uk-form-stacked" role="form" action="stock/updateinv/<?= $inv['id'] ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $inv['id']; ?>">

                        <div class="uk-margin-bottom">
                            <label class="uk-form-label" for="name"><?=lang('Global.name')?></label>
                            <div class="uk-form-controls">
                                <input type="text" class="uk-input" id="name" name="name" value="<?= $inv['name']; ?>" required />
                            </div>
                        </div>

                        <div class="uk-margin">
                            <label class="uk-form-label" for="outlet"><?=lang('Global.outlet')?></label>
                            <div class="uk-form-controls">
                                <select class="uk-select" name="outlet" required>
                                    <option disabled><?=lang('Global.outlet')?></option>
                                    <?php foreach ($outlets as $outlet) { ?>
                                        <option value="<?= $outlet['id']; ?>" <?php if ($inv['outletid'] === $outlet['id']) {echo 'selected';} ?>><?= $outlet['name']; ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>

                        <div class="uk-margin-bottom">
                            <label class="uk-form-label" for="qty"><?=lang('Global.quantity')?></label>
                            <div class="uk-form-controls">
                                <input type="number" class="uk-input" id="qty" name="qty" value="<?= $inv['qty']; ?>" />
                            </div>
                        </div>

                        <div class="uk-margin-bottom">
                            <label class="uk-form-label" for="price"><?=lang('Global.inventoryPrice')?></label>
                            <div class="uk-form-controls">
                                <input type="number" step="any" min="0" class="uk-input" id="price" name="price" value="<?= (int)($inv['price'] ?? 0); ?>" />
                            </div>
                        </div>

                        <hr>

                        <div class="uk-margin">
                            <button type="submit" class="uk-button uk-button-primary"><?=lang('Global.save')?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<!-- End Of Modal Edit -->
<?php endif; ?>

<!-- Search Engine Script -->
<script>
    $(document).ready(function () {
        $('#example').DataTable();
    });
</script>
<!-- Search Engine Script End -->

<?= $this->endSection() ?>
