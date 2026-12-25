<?php

namespace App\Models;

use CodeIgniter\Model;

class StockStandardModel extends Model
{
    protected $table = 'stock_standard';
    protected $returnType = 'array';
    protected $allowedFields = ['outletid', 'variantid', 'qty', 'updated_at', 'updated_by'];

    private function rowsQuery(array $outletIds, $outletPick, string $search = '')
    {
        $stock = $this->db->table('stock')->select('outletid, variantid, SUM(qty) AS actual_qty')
            ->groupBy(['outletid', 'variantid'])->getCompiledSelect();
        $builder = $this->db->table('variant v')
            ->join('product p', 'p.id = v.productid')
            ->join('outlet o', '1 = 1')
            ->join('(' . $stock . ') actual', 'actual.variantid = v.id AND actual.outletid = o.id', 'left', false)
            ->join('stock_standard ss', 'ss.variantid = v.id AND ss.outletid = o.id', 'left')
            ->join('users u', 'u.id = ss.updated_by', 'left')
            ->join('brand b', 'b.id = p.brandid', 'left')
            ->join('category c', 'c.id = p.catid', 'left');
        // Keep active and inactive products, but exclude archived products everywhere.
        $builder->where('p.is_archived', 0)->whereIn('o.id', $outletIds ?: [-1]);
        if ($outletPick !== null) {
            $builder->where('o.id', $outletPick);
        }
        if ($search !== '') {
            $builder->groupStart()->like('p.name', $search)->orLike('v.name', $search)
                ->orLike('v.sku', $search)->groupEnd();
        }
        return $builder;
    }

    public function rows(array $outletIds, $outletPick, string $search = '', ?int $limit = null, int $offset = 0): array
    {
        $builder = $this->rowsQuery($outletIds, $outletPick, $search)->select(
            'v.id AS variantid, v.sku, v.name AS variantname, v.hargamodal, p.id AS productid,
            p.name AS productname, p.status, b.name AS brand, b.status AS brandstatus,
            c.name AS category, c.status AS categorystatus, o.id AS outletid, o.name AS outletname,
            COALESCE(actual.actual_qty, 0) AS actual_qty, COALESCE(ss.qty, 0) AS standard_qty,
            COALESCE(actual.actual_qty, 0) - COALESCE(ss.qty, 0) AS requirement,
            ss.updated_at, u.username AS updated_by_name', false
        )->orderBy('o.name', 'ASC')->orderBy('p.name', 'ASC')->orderBy('v.name', 'ASC')->orderBy('v.id', 'ASC');
        if ($limit !== null) {
            $builder->limit($limit, $offset);
        }
        return $builder->get()->getResultArray();
    }

    public function summary(array $outletIds, $outletPick, string $search = ''): array
    {
        return $this->rowsQuery($outletIds, $outletPick, $search)
            ->select('COUNT(*) AS total_rows, COALESCE(SUM(COALESCE(ss.qty, 0) * v.hargamodal), 0) AS total_capital', false)
            ->get()->getRowArray();
    }

    public function exportRows(array $outletIds, $outletPick, string $search = ''): \Generator
    {
        // Fetch one row at a time; exporting all outlets must not retain the full list view dataset.
        $result = $this->rowsQuery($outletIds, $outletPick, $search)->select(
            'v.id AS variantid, v.name AS variantname, p.name AS productname, p.status,
            b.name AS brand, c.name AS category, o.id AS outletid,
            COALESCE(actual.actual_qty, 0) AS actual_qty, COALESCE(ss.qty, 0) AS standard_qty,
            COALESCE(actual.actual_qty, 0) - COALESCE(ss.qty, 0) AS requirement', false
        )->orderBy('v.id', 'ASC')->orderBy('o.id', 'ASC')->get();
        try {
            while ($row = $result->getUnbufferedRow('array')) {
                yield $row;
            }
        } finally {
            $result->freeResult();
        }
    }

    public function saveStandards(int $outletId, int $userId, array $values): void
    {
        if ($outletId < 1 || !(new OutletModel())->find($outletId) || !$values || count($values) > 500) {
            throw new \InvalidArgumentException('Pilih outlet dan minimal satu item, maksimal 500 item per penyimpanan.');
        }
        foreach ($values as $variantId => $qty) {
            if (!ctype_digit((string) $variantId) || (int) $variantId < 1 || !is_scalar($qty)
                || !ctype_digit((string) $qty) || (float) $qty > 2147483647) {
                throw new \InvalidArgumentException('Standar stok harus bilangan bulat nol atau lebih.');
            }
        }
        $ids = array_map('intval', array_keys($values));
        if ((new VariantModel())->whereIn('id', $ids)->countAllResults() !== count($ids)) {
            throw new \InvalidArgumentException('Salah satu item tidak ditemukan.');
        }
        $this->db->transStart();
        $now = date('Y-m-d H:i:s');
        foreach ($values as $variantId => $qty) {
            $this->db->query('INSERT INTO stock_standard (outletid, variantid, qty, updated_at, updated_by)
                VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE
                qty = VALUES(qty), updated_at = VALUES(updated_at), updated_by = VALUES(updated_by)',
                [$outletId, (int) $variantId, (int) $qty, $now, $userId]);
        }
        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Standar stok gagal disimpan.');
        }
    }
}
