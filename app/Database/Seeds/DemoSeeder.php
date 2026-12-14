<?php

namespace App\Database\Seeds;

use App\Libraries\Billing;
use App\Libraries\SchoolService;
use CodeIgniter\Database\Seeder;
use DateTimeImmutable;

/**
 * Demo data to try the super admin panel:
 * sessions, 10 schools on different packages and cycles, platform team,
 * school admins, leads, and classes/students/parents for three schools.
 * Receipts are created by the real billing engine.
 *
 *   php spark db:seed DemoSeeder      (runs StarterSeeder first)
 *
 * Demo team logins use the password Demo@123.
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        helper('url');
        $this->call('StarterSeeder');
        $db = $this->db;

        if ($db->table('schools')->countAllResults() > 0) {
            echo "Demo data already present, skipped.\n";

            return;
        }

        $today = new DateTimeImmutable('today');
        $year  = (int) $today->format('Y') - ((int) $today->format('n') < 4 ? 1 : 0);   // current session start year

        // Sessions: two past, current, next
        foreach ([$year - 2, $year - 1, $year, $year + 1] as $y) {
            $db->table('academic_sessions')->insert([
                'label' => $y . '-' . ($y + 1), 'start_year' => $y, 'short_code' => substr((string) $y, 2) . substr((string) ($y + 1), 2),
                'is_current' => (int) ($y === $year),
            ]);
        }
        $sessions = array_column($db->table('academic_sessions')->get()->getResultArray(), null, 'start_year');
        $current  = $sessions[$year];

        $role  = fn (string $key) => (int) $db->table('roles')->where('role_key', $key)->get()->getRow()->id;
        $pkg   = fn (string $name) => (int) $db->table('packages')->where('name', $name)->get()->getRow()->id;
        $super = (int) $db->table('users')->where('role_id', $role('super_admin'))->get()->getRow()->id;

        // Platform team
        $team = [['Aditi Sharma', 'accounts'], ['Rohit Verma', 'bde'], ['Neha Gupta', 'bde'], ['Imran Shaikh', 'telecaller'], ['Kavya Iyer', 'support']];
        $ids  = [];
        foreach ($team as $i => [$name, $key]) {
            $db->table('users')->insert([
                'school_id' => null, 'role_id' => $role($key), 'name' => $name,
                'email'     => strtolower(explode(' ', $name)[0]) . '@elexirweb.tech', 'phone' => '+91 98100' . str_pad((string) ($i + 11), 5, '0', STR_PAD_LEFT),
                'password_hash' => password_hash('Demo@123', PASSWORD_DEFAULT), 'status' => 'Active', 'created_by' => $super,
            ]);
            $ids[$key][] = $db->insertID();
        }

        // Schools: code, name, city, start month, package, cycle, basis, students, joined (months ago), status
        $schools = [
            ['SPS', 'Sunrise Public School', 'Pune', 4, 'Premium', 'yearly', 'contract', 1450, '-32 months', 'Active', '#7A4F00'],
            ['GVA', 'Green Valley Academy', 'Bengaluru', 6, 'Per Student Plus', 'monthly', 'contract', 420, '-18 months', 'Active', '#1E7B4F'],
            ['SMC', "St. Mary's Convent", 'Kochi', 6, 'Premium', 'quarterly', 'contract', 1800, '-29 months', 'Active', '#2557A7'],
            ['DPV', 'Delhi Public Vidyalaya', 'New Delhi', 4, 'Basic', 'yearly', 'contract', 280, '-23 months', 'Active', '#B3261E'],
            ['OIS', 'Oakridge International', 'Hyderabad', 4, 'Enterprise', 'half_yearly', 'contract', 3600, '-32 months', 'Active', '#5B3FA8'],
            ['NHS', 'New Horizon School', 'Mumbai', 6, 'Per Student Plus', 'quarterly', 'enrolled', 600, '-18 months', 'Active', '#0F6E8C'],
            ['RVM', 'Ramakrishna Vidya Mandir', 'Chennai', 6, 'Basic', 'yearly', 'contract', 240, '-6 months', 'Suspended', '#8A5A00'],
            ['KMS', 'Kendriya Model School', 'Jaipur', 7, 'Premium', 'half_yearly', 'contract', 2100, '-17 months', 'Active', '#A33F2B'],
            ['LPS', 'Little Petals School', 'Indore', 4, 'Per Student Lite', 'quarterly', 'contract', 180, '-8 months', 'Active', '#C2185B'],
            ['AGS', 'Army Garrison School', 'Lucknow', 4, 'Premium', 'monthly', 'contract', 1250, '-10 months', 'Active', '#3A5A40'],
        ];
        $schoolIds = [];
        foreach ($schools as $i => $s) {
            $joined = $today->modify($s[8])->modify('+' . ($i % 9) . ' days');
            $db->table('schools')->insert([
                'code' => $s[0], 'slug' => url_title(strtolower(str_replace("'", '', $s[1])), '-', true), 'name' => $s[1], 'city' => $s[2],
                'phone' => '+91 20' . str_pad((string) (24560000 + $i * 1111), 8, '0'), 'admin_email' => 'office@' . strtolower($s[0]) . '.edu.in',
                'brand_color' => $s[10], 'tagline' => 'Learning for life',
                'package_id' => $pkg($s[4]), 'billing_cycle' => $s[5], 'student_basis' => $s[6], 'contracted_students' => $s[7],
                'session_start_month' => $s[3], 'joined_on' => $joined->format('Y-m-d'), 'created_by' => $i % 3 ? $ids['bde'][$i % 2] : $super, 'status' => 'Active',
            ]);
            $id                = $db->insertID();
            $schoolIds[$s[0]] = $id;
            $db->table('school_history')->insert(['school_id' => $id, 'note' => 'School onboarded on ' . $s[4] . ' (' . Billing::CYCLES[$s[5]]['label'] . ')', 'created_by' => $super, 'created_at' => $joined->format('Y-m-d 10:00:00')]);
            $db->table('users')->insert([
                'school_id' => $id, 'role_id' => $role('school_admin'), 'name' => 'Principal, ' . $s[0], 'email' => 'principal@' . strtolower($s[0]) . '.edu.in', 'username' => 'principal@' . strtolower($s[0]) . '.edu.in',
                'password_hash' => password_hash('Demo@123', PASSWORD_DEFAULT), 'status' => 'Active', 'created_by' => $super,
            ]);
            foreach ($db->table('module_types')->get()->getResultArray() as $m) {
                $db->table('school_modules')->insert(['school_id' => $id, 'module_id' => $m['id'], 'mode' => ($s[0] === 'SPS' && $m['module_key'] === 'exam') ? 'custom' : 'default', 'enabled' => 1]);
            }
        }

        // Classes, sections, students and parents for three schools (needed before billing "enrolled" schools)
        $first = ['Aarav', 'Diya', 'Vivaan', 'Ananya', 'Ishaan', 'Saanvi', 'Reyansh', 'Myra', 'Kabir', 'Anika', 'Arjun', 'Kiara', 'Advait', 'Navya', 'Dhruv', 'Pari'];
        $last  = ['Sharma', 'Patel', 'Iyer', 'Reddy', 'Khan', 'Gupta', 'Nair', 'Joshi', 'Singh', 'Das'];
        $uid      = 0;
        $stuHash  = password_hash('Student@123', PASSWORD_DEFAULT);
        $parHash  = password_hash('Parent@123', PASSWORD_DEFAULT);
        $demoParents = $enrolIds = [];
        $lastGuardian = null;
        foreach (['SPS', 'GVA', 'NHS'] as $si => $code) {
            $lastGuardian = null;
            $sid = $schoolIds[$code];
            foreach ([$year - 1, $year] as $y) {
                $db->table('school_sessions')->insert(['school_id' => $sid, 'session_id' => $sessions[$y]['id'], 'is_active' => 1, 'is_current' => (int) ($y === $year), 'activated_on' => $y . '-04-01']);
            }
            $db->table('school_sessions')->insert(['school_id' => $sid, 'session_id' => $sessions[$year + 1]['id'], 'is_active' => 0]);
            $seq = 0;
            for ($c = 1; $c <= 5; $c++) {
                $db->table('classes')->insert(['school_id' => $sid, 'name' => (string) $c, 'sort_order' => $c]);
                $classId = $db->insertID();
                foreach ([$year - 1, $year] as $y) {
                    $db->table('session_classes')->insert(['school_id' => $sid, 'session_id' => $sessions[$y]['id'], 'class_id' => $classId, 'is_active' => 1]);
                }
                foreach (['A', 'B'] as $sec) {
                    $db->table('sections')->insert(['school_id' => $sid, 'class_id' => $classId, 'name' => $sec, 'capacity' => 40]);
                    $sectionId = $db->insertID();
                    foreach ([$year - 1, $year] as $y) {
                        $db->table('session_sections')->insert(['school_id' => $sid, 'session_id' => $sessions[$y]['id'], 'section_id' => $sectionId, 'is_active' => 1]);
                    }
                    for ($r = 1; $r <= 4; $r++) {
                        $uid++;
                        $seq++;
                        $n    = $first[($uid * 7) % 16] . ' ' . $last[($uid * 3) % 10];
                        $male = ($uid * 7) % 2 === 0;
                        $db->table('students')->insert([
                            'uid' => 'EWT' . str_pad((string) $uid, 6, '0', STR_PAD_LEFT), 'school_id' => $sid,
                            'admission_no' => $code . '/' . ($year - 1) . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                            'name' => $n, 'gender' => $male ? 'Male' : 'Female', 'dob' => (2020 - $c) . '-0' . (1 + $r) . '-1' . $r, 'admitted_on' => ($year - 1) . '-04-05',
                        ]);
                        $studentId = $db->insertID();
                        $admNo     = $code . '/' . ($year - 1) . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                        $db->table('users')->insert(['school_id' => $sid, 'role_id' => $role('student'), 'username' => $admNo, 'name' => $n,
                            'password_hash' => $stuHash, 'status' => 'Active', 'created_by' => $super]);
                        $db->table('students')->where('id', $studentId)->update(['user_id' => $db->insertID()]);
                        if ($seq % 7 === 0 && $lastGuardian) {
                            $gid = $lastGuardian;                       // sibling: same parent as the previous child
                        } else {
                            $phone = '9' . str_pad((string) (700000000 + $uid * 137), 9, '0', STR_PAD_LEFT);
                            $aad   = SchoolService::withVerhoeff((string) (23456789000 + $uid * 7919));
                            $db->table('users')->insert(['school_id' => $sid, 'role_id' => $role('parent'), 'username' => $phone, 'name' => 'Mr. ' . explode(' ', $n)[1],
                                'phone' => $phone, 'password_hash' => $parHash, 'status' => 'Active', 'created_by' => $super]);
                            $db->table('guardians')->insert(['school_id' => $sid, 'user_id' => $db->insertID(), 'name' => 'Mr. ' . explode(' ', $n)[1], 'phone' => $phone,
                                'aadhaar_hash' => SchoolService::aadhaarHash($aad), 'aadhaar_last4' => substr($aad, -4), 'created_by' => $super]);
                            $gid = $db->insertID();
                            $demoParents[] = [$code, $phone, $aad, $n];
                        }
                        $lastGuardian = $gid;
                        $db->table('student_guardians')->insert(['student_id' => $studentId, 'guardian_id' => $gid, 'relation' => 'Father', 'is_primary' => 1]);
                        $enrolIds[$code][] = $studentId;
                        $db->table('student_enrollments')->insert([
                            'student_yearly_id' => $code . $current['short_code'] . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                            'student_id' => $studentId, 'school_id' => $sid, 'session_id' => $current['id'], 'class_id' => $classId, 'section_id' => $sectionId,
                            'roll_no' => $r, 'status' => 'Studying', 'attendance_pct' => 82 + ($uid * 5) % 17,
                        ]);
                    }
                }
            }
            $db->table('id_sequences')->insert(['school_id' => $sid, 'session_id' => $current['id'], 'last_seq' => $seq]);
        }

        // Every other school: classes 1–10 (section A) and the current session switched on
        $svc = new SchoolService($db);
        foreach ($schoolIds as $code => $sid) {
            if (in_array($code, ['SPS', 'GVA', 'NHS'], true)) {
                continue;
            }
            for ($c = 1; $c <= 10; $c++) {
                $db->table('classes')->insert(['school_id' => $sid, 'name' => (string) $c, 'sort_order' => $c]);
                $db->table('sections')->insert(['school_id' => $sid, 'class_id' => $db->insertID(), 'name' => 'A', 'capacity' => 40]);
            }
            $svc->activateSession($sid, (int) $current['id']);
            $db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $current['id']])->update(['is_current' => 1]);
        }

        // Sunrise Public School: attendance, a mid-term exam and fees so the parent panel has data
        $sps  = $schoolIds['SPS'];
        $ens  = $db->table('student_enrollments')->where(['school_id' => $sps, 'session_id' => $current['id']])->get()->getResultArray();
        $rows = [];
        for ($d = 45; $d >= 1; $d--) {
            $day = $today->modify("-{$d} days");
            if ((int) $day->format('N') >= 6) {
                continue;
            }
            foreach ($ens as $i => $en) {
                $r      = ($i * 31 + $d * 17) % 100;
                $rows[] = ['enrollment_id' => $en['id'], 'att_date' => $day->format('Y-m-d'), 'status' => $r < 4 ? 'A' : ($r < 6 ? 'L' : 'P')];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            $db->table('attendance')->insertBatch($chunk);
        }
        $subjects = [];
        foreach (['English', 'Hindi', 'Mathematics', 'Science', 'Social Studies'] as $sub) {
            $db->table('subjects')->insert(['school_id' => $sps, 'name' => $sub]);
            $subjects[] = $db->insertID();
        }
        $db->table('exams')->insert(['school_id' => $sps, 'session_id' => $current['id'], 'name' => 'Mid-term', 'starts_on' => $year . '-09-15']);
        $exam   = $db->insertID();
        $grades = static fn ($m) => $m >= 90 ? 'A+' : ($m >= 80 ? 'A' : ($m >= 70 ? 'B+' : ($m >= 60 ? 'B' : 'C')));
        $rows   = [];
        foreach ($ens as $i => $en) {
            foreach ($subjects as $k => $subId) {
                $m      = 55 + ($i * 13 + $k * 29) % 45;
                $rows[] = ['enrollment_id' => $en['id'], 'exam_id' => $exam, 'subject_id' => $subId, 'marks_obtained' => $m, 'max_marks' => 100, 'grade' => $grades($m)];
            }
        }
        $db->table('exam_results')->insertBatch($rows);
        $db->table('fee_heads')->insert(['school_id' => $sps, 'name' => 'Tuition']);
        $tuition = $db->insertID();
        $db->table('fee_heads')->insert(['school_id' => $sps, 'name' => 'Activities']);
        $act = $db->insertID();
        foreach ($ens as $i => $en) {
            foreach ([[$tuition, 18000, $year . '-04-15'], [$tuition, 18000, $year . '-10-15'], [$act, 4000, $year . '-04-15']] as [$head, $amt, $due]) {
                $db->table('student_fees')->insert(['enrollment_id' => $en['id'], 'fee_head_id' => $head, 'amount' => $amt, 'concession' => $i % 9 === 0 ? 2000 : 0, 'due_on' => $due]);
            }
            $paid = $i % 3 === 0 ? 22000 : 40000 - ($i % 9 === 0 ? 2000 : 0);
            $db->table('fee_payments')->insert(['receipt_no' => 'SPS/F/' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT), 'school_id' => $sps, 'enrollment_id' => $en['id'],
                'amount' => $paid, 'paid_on' => $year . '-04-12', 'mode' => ['UPI', 'Cash', 'Card'][$i % 3]]);
        }

        // Receipts up to today, then mark older ones paid
        (new Billing($db))->generate($today);
        $modes = ['UPI', 'Net banking', 'Cheque', 'NEFT'];
        foreach ($db->table('subscription_receipts')->get()->getResultArray() as $r) {
            $recent = $r['issued_on'] > $today->modify('-25 days')->format('Y-m-d');
            if ($recent || ($r['school_id'] == $schoolIds['KMS'] && $r['issued_on'] > $today->modify('-200 days')->format('Y-m-d'))) {
                continue;   // left unpaid → shows as Due / Overdue
            }
            $db->table('subscription_receipts')->where('id', $r['id'])->update([
                'paid_on' => (new DateTimeImmutable($r['issued_on']))->modify('+' . (3 + $r['id'] % 9) . ' days')->format('Y-m-d'),
                'payment_mode' => $modes[$r['id'] % 4], 'reference' => 'TXN' . (880000 + $r['id'] * 37),
            ]);
        }
        $db->table('schools')->where('code', 'RVM')->update(['status' => 'Suspended']);
        $db->table('school_history')->insert(['school_id' => $schoolIds['RVM'], 'note' => 'School suspended: subscription unpaid', 'created_by' => $super]);

        // Leads for BDE / telecaller
        $leads = [
            ['Little Flower School', 'Mrs. Sunita Rao', 'Hyderabad', 250, 'Walk-in', 'telecaller', 'Lost', 'Basic', null],
            ['Aryan Global School', 'Mr. Vikram Singh', 'Pune', 1700, 'Referral', 'bde', 'Contacted', 'Premium', 1],
            ['Bal Bharati School', 'Mrs. Neeta Desai', 'Nagpur', 480, 'Cold call', 'telecaller', 'New', 'Basic', 0],
            ['Modern English School', 'Mr. Faisal Khan', 'Hyderabad', 920, 'Website', 'bde', 'Demo Scheduled', 'Standard', -1],
            ['DAV Model School', 'Mr. Harish Arora', 'New Delhi', 3200, 'Exhibition', 'bde', 'Proposal Sent', 'Enterprise', 2],
            ['Kids Paradise', 'Ms. Pooja Nair', 'Indore', 180, 'Walk-in', 'telecaller', 'Contacted', 'Per Student Lite', 0],
            ['Shanti Niketan Vidyalaya', 'Mr. R. Subramanian', 'Chennai', 760, 'Website', 'bde', 'Negotiation', 'Standard', 3],
            ['Blue Bells School', 'Ms. Ritu Malhotra', 'Gurugram', 1100, 'Referral', 'bde', 'Won', 'Premium', null],
        ];
        foreach ($leads as $i => $l) {
            $owner = $ids[$l[5]][$i % count($ids[$l[5]])];
            $db->table('leads')->insert([
                'school_name' => $l[0], 'contact_name' => $l[1], 'phone' => '+91 98' . str_pad((string) (12345670 + $i * 7919), 8, '0'), 'city' => $l[2],
                'students'    => $l[3], 'source' => $l[4], 'package_id' => $pkg($l[7]), 'owner_id' => $owner, 'stage' => $l[6],
                'follow_up_on' => $l[8] === null ? null : $today->modify(($l[8] >= 0 ? '+' : '') . $l[8] . ' days')->format('Y-m-d'),
                'created_at'  => $today->modify('-' . (30 - $i * 3) . ' days')->format('Y-m-d 11:00:00'),
            ]);
            $db->table('lead_notes')->insert(['lead_id' => $db->insertID(), 'user_id' => $owner, 'note' => 'Lead created from ' . strtolower($l[4]) . '.', 'created_at' => $today->modify('-' . (30 - $i * 3) . ' days')->format('Y-m-d 11:00:00')]);
        }

        echo 'Demo data added: ' . count($schools) . ' schools, ' . $db->table('subscription_receipts')->countAllResults() . " receipts, {$uid} students.\n";
        echo "Logins (password): school admin principal@sps.edu.in (Demo@123), parent " . $demoParents[0][1] . " (Parent@123), student SPS/" . ($year - 1) . "/0001 (Student@123)\n";
        echo 'Aadhaar of that parent, for Add sibling: ' . $demoParents[0][2] . "\n";
    }
}
