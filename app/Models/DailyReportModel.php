<?php namespace App\Models;

use CodeIgniter\Model;

class DailyReportModel extends Model
{
    /** Bound an unfinished/overlapping report before the next opening in the same outlet. */
    public function reportingPeriod(array $report, ?string $now = null): array
    {
        $end = !empty($report['dateclose']) && $report['dateclose'] !== '0000-00-00 00:00:00'
            ? $report['dateclose'] : ($now ?? date('Y-m-d H:i:s'));
        $next = $this->select('dateopen')->where('outletid', $report['outletid'])
            ->where('dateopen >', $report['dateopen'])->orderBy('dateopen', 'ASC')->first();
        if ($next && $next['dateopen'] <= $end) {
            return ['end' => $next['dateopen'], 'operator' => 'date <'];
        }
        return ['end' => $end, 'operator' => 'date <='];
    }

    protected $table      = 'dailyreport';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType     = 'array';
    protected $allowedFields = [
        'dateopen','dateclose','useridopen','useridclose','outletid','initialcash','totalcashin','totalcashout','cashclose','noncashclose',
    ];
}
