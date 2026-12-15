<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data every installation needs: packages, billing cycles, module types,
 * roles with their permissions, and the first super admin login.
 *
 *   php spark db:seed StarterSeeder
 *
 * Super admin login: SA_EMAIL / SA_PASSWORD from .env,
 * otherwise admin@elexirweb.tech / Admin@123 (change it after the first login).
 */
class StarterSeeder extends Seeder
{
    public const MODULES = ['overview', 'schools', 'sessions', 'receipts', 'services', 'students', 'packages', 'leads', 'modules', 'users'];

    public function run()
    {
        $db = $this->db;

        if ($db->table('roles')->countAllResults() > 0) {
            echo "Starter data already present, skipped.\n";

            return;
        }

        // Packages: fixed yearly price, or a rate per student per year with a minimum
        $packages = [
            ['Basic', 'fixed', 24999, 300, null, null, 'Students, attendance, fees, parent app'],
            ['Standard', 'fixed', 59999, 1000, null, null, 'Everything in Basic + exams, timetable'],
            ['Premium', 'fixed', 119999, 3000, null, null, 'Everything in Standard + HR, payroll, transport, branded app'],
            ['Enterprise', 'fixed', 249999, null, null, null, 'Multi-branch, dedicated server, SLA'],
            ['Per Student Lite', 'per_student', null, null, 99, 150, 'Core modules, billed for each student'],
            ['Per Student Plus', 'per_student', null, null, 149, 300, 'All academic modules, billed for each student'],
            ['Per Student Max', 'per_student', null, null, 219, 500, 'Every module incl. HR & transport, billed for each student'],
        ];
        foreach ($packages as $p) {
            $db->table('packages')->insert([
                'name' => $p[0], 'pricing_type' => $p[1], 'annual_price' => $p[2], 'student_limit' => $p[3],
                'rate_per_student' => $p[4], 'min_students' => $p[5], 'features' => $p[6], 'is_active' => 1,
            ]);
            $id = $db->insertID();
            foreach (['monthly' => [1, 0], 'quarterly' => [3, 0], 'half_yearly' => [6, -2], 'yearly' => [12, -5]] as $cycle => [$months, $adj]) {
                $db->table('package_cycles')->insert([
                    'package_id' => $id, 'billing_cycle' => $cycle, 'months' => $months,
                    'allowed'    => ($p[0] === 'Enterprise' && $cycle === 'monthly') ? 0 : 1, 'adjust_pct' => $adj,
                ]);
            }
        }

        $modules = [
            ['attendance', 'Attendance', 'Daily student and staff attendance'],
            ['exam', 'Exam Management', 'Exam schedule, marks entry, report cards'],
            ['fees', 'Fee Management', 'Fee structure, collection and receipts'],
            ['timetable', 'Timetable', 'Class and teacher timetables'],
            ['library', 'Library', 'Books, issue and return'],
            ['transport', 'Transport', 'Routes, vehicles, bus attendance'],
            ['hostel', 'Hostel', 'Rooms and allocation'],
            ['communication', 'Communication', 'SMS, notices, WhatsApp'],
        ];
        foreach ($modules as $m) {
            $db->table('module_types')->insert(['module_key' => $m[0], 'name' => $m[1], 'description' => $m[2], 'built_in' => 1]);
        }

        // Roles and what each platform role may do (super_admin can do everything)
        $roles = [
            ['super_admin', 'Super Admin', 'platform'], ['accounts', 'Accounts', 'platform'], ['bde', 'BDE', 'platform'],
            ['telecaller', 'Telecaller', 'platform'], ['support', 'Support', 'platform'],
            ['school_admin', 'School Admin', 'school'], ['teacher', 'Teacher', 'school'], ['parent', 'Parent', 'school'], ['student', 'Student', 'school'],
        ];
        // module => 'vced' letters: view, create, edit, delete
        $perms = [
            'accounts'   => ['overview' => 'v', 'schools' => 've', 'sessions' => 'v', 'receipts' => 'vce', 'students' => 'v', 'packages' => 'v'],
            'bde'        => ['overview' => 'v', 'schools' => 'vc', 'packages' => 'v', 'leads' => 'vce'],
            'telecaller' => ['overview' => 'v', 'leads' => 'vce'],
            'support'    => ['overview' => 'v', 'schools' => 'v', 'students' => 'v', 'modules' => 've'],
        ];
        foreach ($roles as $r) {
            $db->table('roles')->insert(['role_key' => $r[0], 'name' => $r[1], 'scope' => $r[2]]);
            $roleId = $db->insertID();
            if ($r[2] !== 'platform') {
                continue;
            }
            foreach (self::MODULES as $module) {
                $letters = $r[0] === 'super_admin' ? 'vced' : ($perms[$r[0]][$module] ?? '');
                $db->table('role_permissions')->insert([
                    'role_id'    => $roleId, 'module' => $module,
                    'can_view'   => (int) str_contains($letters, 'v'), 'can_create' => (int) str_contains($letters, 'c'),
                    'can_edit'   => (int) str_contains($letters, 'e'), 'can_delete' => (int) str_contains($letters, 'd'),
                ]);
            }
        }

        $roleId = $db->table('roles')->where('role_key', 'super_admin')->get()->getRow()->id;
        $db->table('users')->insert([
            'school_id'     => null,
            'role_id'       => $roleId,
            'name'          => env('SA_NAME', 'Super Admin'),
            'email'         => env('SA_EMAIL', 'admin@elexirweb.tech'),
            'phone'         => null,
            'password_hash' => password_hash(env('SA_PASSWORD', 'Admin@123'), PASSWORD_DEFAULT),
            'status'        => 'Active',
        ]);

        echo "Starter data added. Super admin: " . env('SA_EMAIL', 'admin@elexirweb.tech') . "\n";
    }
}
