<?php

namespace App\Controllers;

use App\Models\StockStandardModel;

class StockStandard extends BaseController
{
    private function mayAdjust(): bool
    {
        return $this->mayView() && $this->data['outletPick'] !== null
            && in_array((int) $this->data['outletPick'], $this->data['allowedOutletIds'], true);
    }

    private function mayView(): bool
    {
        return in_groups(['owner', 'supervisor', 'investor', 'logistik', 'operator']);
    }

    public function index()
    {
        if (!$this->mayView()) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }
        $model = new StockStandardModel();
        $search = trim((string) $this->request->getGet('search'));
        $perPage = (int) $this->request->getGet('per_page');
        $perPage = in_array($perPage, [20, 50, 100], true) ? $perPage : 20;
        $page = max(1, (int) $this->request->getGet('page'));
        $summary = $model->summary($this->data['allowedOutletIds'], $this->data['outletPick'], $search);
        $page = min($page, max(1, (int) ceil($summary['total_rows'] / $perPage)));
        $data = $this->data;
        $data['title'] = lang('Global.standardStock');
        $data['description'] = 'Stok aktual, standar, dan kebutuhan stok per outlet';
        $data['stocks'] = $model->rows($data['allowedOutletIds'], $data['outletPick'], $search, $perPage, ($page - 1) * $perPage);
        $data['totalCapital'] = $summary['total_capital'];
        $data['search'] = $search;
        $data['mayAdjust'] = $this->mayAdjust();
        $data['page'] = $page;
        $data['perPage'] = $perPage;
        $data['totalRows'] = (int) $summary['total_rows'];
        $data['offset'] = ($page - 1) * $perPage;
        $data['pagerLinks'] = service('pager')->makeLinks($page, $perPage, $data['totalRows'], 'front_full');
        $data['exportUrl'] = base_url('stockstandard/export') . '?' . http_build_query(['search' => $search]);
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'html' => view('partials/stockstandard_results', $data),
                'capital' => 'Rp ' . number_format((float) $data['totalCapital'], 0, ',', '.'),
                'exportUrl' => $data['exportUrl'],
                'search' => $search,
                'page' => $page,
                'perPage' => $perPage,
            ]);
        }
        return view('stockstandard', $data);
    }

    public function items()
    {
        if (!$this->mayAdjust()) {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Pilih outlet yang dapat diakses dan gunakan akun tim retail.']);
        }
        $search = trim((string) $this->request->getGet('search'));
        if (mb_strlen($search) < 2) {
            return $this->response->setJSON([]);
        }
        $rows = (new StockStandardModel())->rows($this->data['allowedOutletIds'], $this->data['outletPick'], $search, 40);
        return $this->response->setJSON($rows);
    }

    public function save()
    {
        if (!$this->mayAdjust()) {
            return $this->response->setStatusCode(403)->setBody('Penyesuaian hanya dapat dilakukan tim retail pada satu outlet yang dapat diakses.');
        }
        // Reject stale forms after the user changes the outlet in another tab.
        if ((string) $this->request->getPost('outletid') !== (string) $this->data['outletPick']) {
            return redirect()->to('stockstandard')->with('errors', ['outlet' => 'Outlet telah berubah. Buka ulang form penyesuaian.']);
        }
        $values = $this->request->getPost('standards');
        try {
            if (!is_array($values)) {
                throw new \InvalidArgumentException('Tambahkan minimal satu item.');
            }
            (new StockStandardModel())->saveStandards((int) $this->data['outletPick'], (int) $this->data['uid'], $values);
        } catch (\InvalidArgumentException $error) {
            return redirect()->to('stockstandard')->with('errors', ['standards' => $error->getMessage()]);
        }
        return redirect()->to('stockstandard')->with('message', 'Standar stok berhasil disesuaikan.');
    }

    public function export()
    {
        if (!$this->mayView()) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }
        $ids = $this->data['outletPick'] === null ? $this->data['allowedOutletIds'] : [(int) $this->data['outletPick']];
        $outlets = array_values(array_filter($this->data['outlets'], static function ($outlet) use ($ids) {
            return in_array((int) $outlet['id'], $ids, true);
        }));
        $items = [];
        foreach ((new StockStandardModel())->exportRows($ids, $this->data['outletPick'], trim((string) $this->request->getGet('search'))) as $row) {
            $id = $row['variantid'];
            if (!isset($items[$id])) {
                $items[$id] = ['row' => $row, 'total' => 0, 'outlets' => []];
            }
            $items[$id]['total'] += (int) $row['actual_qty'];
            $items[$id]['outlets'][$row['outletid']] = [
                'actual_qty' => (int) $row['actual_qty'],
                'standard_qty' => (int) $row['standard_qty'],
                'requirement' => (int) $row['requirement'],
            ];
        }
        uasort($items, static function ($a, $b) {
            return strnatcasecmp($a['row']['productname'] . ' ' . $a['row']['variantname'], $b['row']['productname'] . ' ' . $b['row']['variantname']);
        });
        $name = count($outlets) === 1 ? $outlets[0]['name'] : 'Semua Outlet';
        $businessName = trim((string) ($this->data['gconfig']['bizname'] ?? '')) ?: '58 Vapehouse';
        $html = view('exports/stockstandard', [
            'items' => $items,
            'exportOutlets' => $outlets,
            'exportBusinessName' => count($outlets) === 1 ? $name : $businessName,
            'exportAddress' => count($outlets) === 1 ? ($outlets[0]['address'] ?? '') : 'Semua Outlet',
        ]);
        return $this->response->setContentType('application/vnd.ms-excel', 'UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="Standar Stok ' . str_replace(['"', "\r", "\n"], '', $name) . '.xls"')
            ->setBody($html);
    }
}
