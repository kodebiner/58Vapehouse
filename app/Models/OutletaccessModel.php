<?php namespace App\Models;

use CodeIgniter\Model;

class OutletaccessModel extends Model
{
    public function allowedIds($userId): array
    {
        return array_map('intval', array_column($this->select('outletaccess.outletid')
            ->join('outlet', 'outlet.id = outletaccess.outletid')
            ->where('userid', $userId)->distinct()->findAll(), 'outletid'));
    }

    public function validateIds($outletIds): array
    {
        if (!is_array($outletIds)) {
            throw new \InvalidArgumentException('Pilihan outlet tidak valid.');
        }
        foreach ($outletIds as $id) {
            if (!is_scalar($id) || !ctype_digit((string) $id) || (int) $id < 1) {
                throw new \InvalidArgumentException('Pilihan outlet tidak valid.');
            }
        }
        $ids = array_values(array_unique(array_map('intval', $outletIds)));
        if ($ids && (new OutletModel())->whereIn('id', $ids)->countAllResults() !== count($ids)) {
            throw new \InvalidArgumentException('Outlet tidak ditemukan.');
        }
        return $ids;
    }

    public function replaceForUser($userId, array $outletIds): void
    {
        $ids = $this->validateIds($outletIds);
        $this->db->transStart();
        $this->where('userid', $userId)->delete();
        if ($ids) {
            $this->insertBatch(array_map(static function ($id) use ($userId) {
                return ['userid' => $userId, 'outletid' => $id];
            }, $ids));
        }
        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Akses outlet gagal disimpan.');
        }
    }

    protected $allowedFields = [
        'userid','outletid',

    ];

    protected $table      = 'outletaccess';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType     = 'array';
    

}
