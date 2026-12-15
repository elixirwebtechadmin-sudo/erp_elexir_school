<?php

namespace App\Controllers\Family;

class Home extends BaseFamily
{
    public function index(string $slug)
    {
        $results = [];
        if ($this->enrollment) {
            $results = $this->db->query('SELECT x.name exam, ROUND(SUM(r.marks_obtained) / SUM(r.max_marks) * 100, 1) pct, COUNT(*) subjects
                FROM exam_results r JOIN exams x ON x.id = r.exam_id WHERE r.enrollment_id = ? GROUP BY x.id ORDER BY x.starts_on DESC', [$this->enrollment['id']])->getResultArray();
        }

        return $this->render('home', ['title' => 'Dashboard', 'page' => 'dashboard', 'att' => $this->attendanceSummary(), 'fee' => $this->feeSummary(), 'results' => $results, 'buses' => $this->childBuses()]);
    }

    /** Switch the child shown (only children linked to this login) */
    public function child(string $slug, int $id)
    {
        foreach ($this->children as $c) {
            if ((int) $c['id'] === $id) {
                session()->set('family_child', $id);

                return redirect()->back()->with('info', 'Now showing ' . $c['name'] . '.');
            }
        }

        return redirect()->to($this->url());
    }
}
