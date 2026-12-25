<?= $this->extend('layout') ?>
<?= $this->section('extraScript') ?>
<script src="js/ajax.googleapis.com_ajax_libs_jquery_3.6.4_jquery.min.js"></script>
<style>
    #adjust-standard .uk-table th { color: #333; }
</style>
<?= $this->endSection() ?>
<?= $this->section('main') ?>
<div class="tm-card-header tm-actions-header uk-light">
    <div class="uk-flex-middle uk-flex-between uk-grid-small" uk-grid>
        <div class="uk-width-expand@m"><h3 class="tm-h3 uk-margin-remove"><?= esc($title) ?></h3></div>
        <div class="uk-width-auto@m uk-width-1-1 tm-header-actions">
            <?php if ($mayAdjust) : ?>
                <button type="button" class="uk-button uk-button-primary" uk-toggle="target: #adjust-standard">Sesuaikan Standar Stok</button>
            <?php endif; ?>
            <a id="standard-export" class="uk-button uk-button-success" href="<?= esc($exportUrl) ?>">Export</a>
        </div>
    </div>
</div>
<?= view('Views/Auth/_message_block') ?>
<div class="uk-light uk-margin-medium">
    <p>Total Harga Modal Standar Stok: <strong id="standard-capital">Rp <?= number_format((float) $totalCapital, 0, ',', '.') ?></strong></p>
</div>
<form id="standard-filters" action="<?= base_url('stockstandard') ?>" method="get" class="uk-margin">
    <div class="uk-flex uk-flex-wrap uk-flex-bottom uk-grid-small" uk-grid>
        <div class="uk-width-medium">
            <label class="uk-form-label uk-light" for="standard-list-search">Cari produk, varian, SKU</label>
            <input id="standard-list-search" class="uk-input" name="search" type="search" placeholder="Cari produk, varian, SKU..." value="<?= esc($search) ?>">
        </div>
        <div>
            <label class="uk-form-label uk-light" for="standard-per-page">Baris per halaman</label>
            <select id="standard-per-page" class="uk-select" name="per_page">
                <?php foreach ([20, 50, 100] as $size) : ?><option value="<?= $size ?>" <?= $size === $perPage ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?>
            </select>
        </div>
        <div><button class="uk-button uk-button-primary" type="submit">Cari</button></div>
    </div>
</form>
<p id="standard-list-status" class="uk-light" role="status" aria-live="polite"></p>
<div id="standard-list" aria-busy="false">
    <?= view('partials/stockstandard_results', ['stocks' => $stocks, 'offset' => $offset, 'totalRows' => $totalRows, 'pagerLinks' => $pagerLinks]) ?>
</div>
<script>
(() => {
    const form = document.getElementById('standard-filters');
    const search = document.getElementById('standard-list-search');
    const perPage = document.getElementById('standard-per-page');
    const list = document.getElementById('standard-list');
    const status = document.getElementById('standard-list-status');
    const exportLink = document.getElementById('standard-export');
    let timer, request, revision = 0;
    const cancel = () => {
        clearTimeout(timer);
        if (request) request.abort();
        return ++revision;
    };
    const busy = () => {
        list.setAttribute('aria-busy', 'true');
        exportLink.setAttribute('aria-disabled', 'true');
        status.textContent = 'Memuat data...';
    };
    const filterUrl = (page = 1) => {
        const url = new URL(form.action);
        url.searchParams.set('search', search.value.trim());
        url.searchParams.set('per_page', perPage.value);
        url.searchParams.set('page', page);
        return url;
    };
    async function load(url, historyMode = 'push') {
        const current = cancel();
        request = new AbortController();
        busy();
        try {
            const response = await fetch(url, {
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                signal: request.signal,
            });
            if (!response.ok || response.redirected) throw new Error('Request failed');
            const data = await response.json();
            if (current !== revision) return;
            list.innerHTML = data.html;
            document.getElementById('standard-capital').textContent = data.capital;
            exportLink.href = data.exportUrl;
            search.value = data.search;
            perPage.value = data.perPage;
            url.searchParams.set('search', data.search);
            url.searchParams.set('per_page', data.perPage);
            url.searchParams.set('page', data.page);
            if (historyMode === 'push') history.pushState(null, '', url);
            else history.replaceState(null, '', url);
            status.textContent = '';
        } catch (error) {
            if (current === revision && error.name !== 'AbortError') {
                status.textContent = 'Gagal memuat data. Klik Cari untuk mencoba lagi; jika sesi berakhir, silakan masuk kembali.';
            }
        } finally {
            if (current === revision) {
                request = null;
                list.setAttribute('aria-busy', 'false');
                exportLink.removeAttribute('aria-disabled');
            }
        }
    }
    search.addEventListener('input', () => {
        cancel();
        busy();
        timer = setTimeout(() => load(filterUrl(), 'replace'), 300);
    });
    perPage.addEventListener('change', () => load(filterUrl()));
    form.addEventListener('submit', event => { event.preventDefault(); load(filterUrl()); });
    list.addEventListener('click', event => {
        const link = event.target.closest('nav a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        if (list.getAttribute('aria-busy') === 'true') return;
        load(filterUrl(new URL(link.href).searchParams.get('page') || 1));
    });
    exportLink.addEventListener('click', event => {
        if (exportLink.getAttribute('aria-disabled') === 'true') event.preventDefault();
    });
    window.addEventListener('popstate', () => load(new URL(window.location.href), 'replace'));
})();
</script>
<?php if ($mayAdjust) : ?>
<div id="adjust-standard" class="uk-modal-container" uk-modal>
    <div class="uk-modal-dialog uk-modal-body">
        <button class="uk-modal-close-default" type="button" uk-close></button>
        <h3>Sesuaikan Standar Stok</h3>
        <form action="<?= base_url('stockstandard/save') ?>" method="post" id="standard-form">
            <?= csrf_field() ?>
            <input type="hidden" name="outletid" value="<?= esc($outletPick) ?>">
            <label class="uk-form-label" for="standard-search">Cari produk atau varian</label>
            <input type="search" id="standard-search" class="uk-input" placeholder="Ketik minimal 2 karakter" autocomplete="off">
            <p id="standard-search-status" role="status"></p>
            <div class="uk-overflow-auto"><table class="uk-table uk-table-small uk-table-divider"><tbody id="standard-results"></tbody></table></div>
            <div class="uk-overflow-auto">
                <table class="uk-table uk-table-small uk-table-divider">
                    <thead><tr><th>SKU</th><th>Produk / Varian</th><th>Stok Aktual</th><th>Standar Saat Ini</th><th>Standar Baru</th><th></th></tr></thead>
                    <tbody id="standard-selection"></tbody>
                </table>
            </div>
            <p>Isi jumlah standar baru. Angka 0 tetap disimpan sebagai standar.</p>
            <div class="uk-flex uk-flex-right uk-margin-top">
                <button class="uk-button uk-button-primary" type="submit" id="save-standard" disabled>Simpan</button>
            </div>
        </form>
    </div>
</div>
<script>
(() => {
    const search = document.getElementById('standard-search');
    const results = document.getElementById('standard-results');
    const selected = document.getElementById('standard-selection');
    const status = document.getElementById('standard-search-status');
    const save = document.getElementById('save-standard');
    let timer, request, revision = 0;
    const cell = (row, value) => { const td = document.createElement('td'); td.textContent = value; row.append(td); return td; };
    search.addEventListener('input', () => {
        clearTimeout(timer);
        if (request) request.abort();
        const current = ++revision;
        results.replaceChildren();
        const term = search.value.trim();
        status.textContent = '';
        if (term.length < 2) return;
        timer = setTimeout(() => {
            status.textContent = 'Mencari...';
            request = $.ajax({url: <?= json_encode(base_url('stockstandard/items')) ?>, data: {search: term}, dataType: 'json',
                success(items) {
                    if (current !== revision) return;
                    status.textContent = items.length ? '' : 'Produk tidak ditemukan.';
                    results.replaceChildren();
                    items.forEach(item => {
                        const row = document.createElement('tr');
                        cell(row, item.sku); cell(row, item.productname + ' ' + item.variantname);
                        const add = document.createElement('button');
                        add.type = 'button'; add.className = 'uk-button uk-button-small uk-button-default'; add.textContent = 'Tambah';
                        cell(row, '').append(add);
                        add.addEventListener('click', () => {
                            if (document.getElementById('standard-item-' + item.variantid)) return;
                            const line = document.createElement('tr'); line.id = 'standard-item-' + item.variantid;
                            cell(line, item.sku); cell(line, item.productname + ' ' + item.variantname);
                            cell(line, item.actual_qty); cell(line, item.standard_qty);
                            const input = document.createElement('input');
                            input.type = 'number'; input.min = '0'; input.max = '2147483647'; input.step = '1'; input.required = true;
                            input.className = 'uk-input'; input.name = 'standards[' + item.variantid + ']'; input.value = item.standard_qty;
                            cell(line, '').append(input);
                            const remove = document.createElement('button'); remove.type = 'button'; remove.textContent = 'Hapus';
                            remove.className = 'uk-button uk-button-small uk-button-danger'; cell(line, '').append(remove);
                            remove.addEventListener('click', () => { line.remove(); save.disabled = !selected.children.length; });
                            selected.append(line); save.disabled = false; input.focus();
                        });
                        results.append(row);
                    });
                }, error(xhr, state) { if (state !== 'abort' && current === revision) status.textContent = 'Pencarian gagal. Silakan ulangi.'; }
            });
        }, 250);
    });
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
