<?php

namespace App\Controllers\School;

use App\Libraries\FeeReportData;

/** Reports menu: fee / bus reports and U-DISE – one page, one JSON endpoint and one print view for all of them */
class FeeReportsPlus extends BaseSchool
{
    private function key(string $k): string
    {
        if (! isset(FeeReportData::REPORTS[$k])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('No such report');
        }

        return $k;
    }

    private function lib(): FeeReportData
    {
        return new FeeReportData($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0), $this->request->getGet() ?? []);
    }

    public function index(string $slug, string $k)
    {
        $k   = $this->key($k);
        $sid = (int) $this->school['id'];

        return $this->render('fin_report', ['title' => FeeReportData::REPORTS[$k][0], 'page' => 'frp-' . $k, 'key' => $k, 'def' => FeeReportData::REPORTS[$k], 'months' => $this->lib()->months(),
            'classes' => $this->db->table('classes')->select('id, name')->where('school_id', $sid)->orderBy('sort_order, id')->get()->getResultArray(),
            'sections' => $this->db->query('SELECT sec.id, sec.name, sec.class_id FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ?' . \App\Libraries\Permissions::scopeSql('sec.id') . ' ORDER BY c.sort_order, sec.name', [$sid])->getResultArray(),
            'areas' => $this->db->table('transport_areas')->select('id, name')->where('school_id', $sid)->orderBy('name')->get()->getResultArray(),
            'modes' => array_values(array_unique(array_merge(FeeCollect::MODES, array_column($this->db->query('SELECT DISTINCT mode FROM fee_payments WHERE school_id = ? AND mode <> ?', [$sid, \App\Libraries\Fees::CARRY_MODE])->getResultArray(), 'mode'))))]);
    }

    public function data(string $slug, string $k)
    {
        return $this->json($this->lib()->run($this->key($k)));
    }

    public function print(string $slug, string $k)
    {
        $k = $this->key($k);

        return view('school/fin_report_print', ['school' => $this->school, 'session' => $this->session, 'def' => FeeReportData::REPORTS[$k], 'r' => $this->lib()->run($k), 'filters' => (string) $this->request->getGet('_f'), 'me' => $this->me]);
    }
}
