<?php

namespace App\Controllers\SuperAdmin;

class Sessions extends BaseSA
{
    public function index()
    {
        $sessions = $this->db->query(
            'SELECT a.*,
                (SELECT COUNT(*) FROM subscription_receipts r WHERE r.session_id = a.id) receipts,
                (SELECT COALESCE(SUM(total), 0) FROM subscription_receipts r WHERE r.session_id = a.id) billed,
                (SELECT COALESCE(SUM(IF(paid_on IS NULL, 0, total)), 0) FROM subscription_receipts r WHERE r.session_id = a.id) collected,
                (SELECT COUNT(*) FROM school_sessions ss WHERE ss.session_id = a.id AND ss.is_active = 1) schools_active,
                (SELECT COUNT(*) FROM student_enrollments e WHERE e.session_id = a.id) enrollments
             FROM academic_sessions a ORDER BY a.start_year DESC'
        )->getResultArray();
        $next    = $sessions ? (int) $sessions[0]['start_year'] + 1 : (int) date('Y');
        $per     = 25;
        $pageNo  = max(1, (int) $this->request->getGet('p'));
        $total   = $this->db->table('schools')->countAllResults();
        $schools = $this->db->query('SELECT s.id, s.name, s.code, s.session_start_month, s.status,
                (SELECT a.label FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = s.id AND ss.is_current = 1 LIMIT 1) current_session
            FROM schools s ORDER BY s.name LIMIT ? OFFSET ?', [$per, ($pageNo - 1) * $per])->getResultArray();

        return $this->render('sessions', ['title' => 'Sessions', 'page' => 'sessions', 'sessions' => $sessions, 'next' => $next, 'schools' => $schools,
            'total' => $total, 'per' => $per, 'pageNo' => $pageNo]);
    }

    public function create()
    {
        if ($r = $this->guard('sessions', 'create')) {
            return $r;
        }
        if (! $this->validate(['start_year' => 'required|integer|greater_than[2000]|less_than[2100]|is_unique[academic_sessions.start_year]'])) {
            return $this->back('error', 'That session already exists.');
        }
        $y     = (int) $this->request->getPost('start_year');
        $label = $y . '-' . ($y + 1);
        $this->db->transStart();
        if ($this->request->getPost('is_current')) {
            $this->db->table('academic_sessions')->update(['is_current' => 0]);
        }
        $this->db->table('academic_sessions')->insert([
            'label' => $label, 'start_year' => $y, 'short_code' => substr((string) $y, 2) . substr((string) ($y + 1), 2),
            'is_current' => $this->request->getPost('is_current') ? 1 : 0,
        ]);
        $this->db->transComplete();
        $created = $this->billing->generate();

        return $this->back('success', 'Session ' . $label . ' added. Schools are billed for it automatically from their start month.' . ($created ? ' ' . count($created) . ' receipt(s) created now.' : ''));
    }

    public function makeCurrent(int $id)
    {
        if ($r = $this->guard('sessions', 'edit')) {
            return $r;
        }
        $s = $this->db->table('academic_sessions')->where('id', $id)->get()->getRowArray();
        if (! $s) {
            return $this->back('error', 'Session not found.');
        }
        $this->db->transStart();
        $this->db->table('academic_sessions')->update(['is_current' => 0]);
        $this->db->table('academic_sessions')->where('id', $id)->update(['is_current' => 1]);
        $this->db->transComplete();

        return $this->back('success', $s['label'] . ' is now the current session.');
    }

    public function delete(int $id)
    {
        if ($r = $this->guard('sessions', 'delete')) {
            return $r;
        }
        $s = $this->db->table('academic_sessions')->where('id', $id)->get()->getRowArray();
        if (! $s) {
            return $this->back('error', 'Session not found.');
        }
        foreach (['subscription_receipts' => 'receipts', 'student_enrollments' => 'student records', 'school_sessions' => 'schools using it', 'exams' => 'exams'] as $table => $what) {
            if ($this->db->table($table)->where('session_id', $id)->countAllResults()) {
                return $this->back('error', $s['label'] . ' has ' . $what . ', so it can’t be deleted.');
            }
        }
        if ($s['is_current']) {
            return $this->back('error', 'Make another session current before deleting ' . $s['label'] . '.');
        }
        $this->db->table('academic_sessions')->where('id', $id)->delete();

        return $this->back('success', 'Session ' . $s['label'] . ' deleted.');
    }
}
