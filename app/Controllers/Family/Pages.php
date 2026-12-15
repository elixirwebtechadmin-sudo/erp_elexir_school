<?php

namespace App\Controllers\Family;

class Pages extends BaseFamily
{
    public function attendance(string $slug)
    {
        $days = [];
        if ($this->enrollment) {
            foreach ($this->db->query('SELECT att_date, status FROM attendance WHERE enrollment_id = ? AND att_date >= ? ORDER BY att_date',
                [$this->enrollment['id'], date('Y-m-01', strtotime('first day of -2 months'))])->getResultArray() as $r) {
                $days[$r['att_date']] = $r['status'];
            }
        }

        return $this->render('attendance', ['title' => 'Attendance', 'page' => 'attendance', 'att' => $this->attendanceSummary(), 'days' => $days]);
    }

    public function results(string $slug)
    {
        $exams = [];
        if ($this->enrollment) {
            foreach ($this->db->query('SELECT x.id, x.name exam, x.starts_on, s.name subject, r.marks_obtained, r.max_marks, r.grade
                FROM exam_results r JOIN exams x ON x.id = r.exam_id JOIN subjects s ON s.id = r.subject_id
                WHERE r.enrollment_id = ? ORDER BY x.starts_on DESC, s.name', [$this->enrollment['id']])->getResultArray() as $r) {
                $exams[$r['id']]['name']       = $r['exam'];
                $exams[$r['id']]['date']       = $r['starts_on'];
                $exams[$r['id']]['subjects'][] = $r;
            }
        }

        return $this->render('results', ['title' => 'Exams & Results', 'page' => 'results', 'exams' => $exams]);
    }

    public function fees(string $slug)
    {
        $lines = $payments = [];
        if ($this->enrollment) {
            $lines    = $this->db->query('SELECT f.*, h.name head FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id WHERE f.enrollment_id = ? ORDER BY f.due_on, h.name', [$this->enrollment['id']])->getResultArray();
            $payments = $this->db->table('fee_payments')->where(['enrollment_id' => $this->enrollment['id'], 'status' => 'Paid'])->orderBy('paid_on', 'DESC')->get()->getResultArray();
        }

        return $this->render('fees', ['title' => 'Fees & Payments', 'page' => 'fees', 'fee' => $this->feeSummary(), 'lines' => $lines, 'payments' => $payments]);
    }

    public function profile(string $slug)
    {
        $parents = [];
        if ($this->child) {
            $parents = $this->db->query('SELECT g.name, g.phone, g.email, sg.relation FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = ? ORDER BY sg.is_primary DESC', [$this->child['id']])->getResultArray();
        }

        return $this->render('profile', ['title' => 'Profile & Settings', 'page' => 'profile', 'parents' => $parents]);
    }

    public function password(string $slug)
    {
        $rules = ['current' => 'required', 'password' => 'required|min_length[8]', 'confirm' => 'required|matches[password]'];
        if (! $this->validate($rules, ['confirm' => ['matches' => 'The two new passwords don’t match.'], 'password' => ['min_length' => 'Use at least 8 characters.']])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $u = $this->db->table('users')->where(['id' => $this->me['id'], 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $u || ! password_verify((string) $this->request->getPost('current'), $u['password_hash'])) {
            return redirect()->back()->with('error', 'Your current password is wrong.');
        }
        $this->db->table('users')->where('id', $u['id'])->update(['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);

        return redirect()->back()->with('success', 'Password changed.');
    }

    public function soon(string $slug, string $item)
    {
        $pages = ['homework' => ['Homework', 'book'], 'timetable' => ['Timetable', 'clock'], 'notices' => ['Notices & Events', 'mega'], 'transport' => ['Transport', 'bus'], 'messages' => ['Messages', 'chat']];
        [$title, $icon] = $pages[$item] ?? ['Coming soon', 'info'];

        return $this->render('soon', ['title' => $title, 'page' => $item, 'icon' => $icon]);
    }
}
