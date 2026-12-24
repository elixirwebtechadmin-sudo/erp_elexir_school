<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Checks a school sign-in (web form and the mobile app use the same rules) and builds the signed-in user array.
 * Admin signs in with email, parent with mobile number, student with admission no., staff with email (or username).
 */
class SchoolLogins
{
    public const ROLES = [
        'admin'   => ['label' => 'Admin', 'roles' => ['school_admin'], 'field' => 'Email', 'placeholder' => 'principal@school.edu.in', 'type' => 'email', 'mode' => 'email'],
        'parent'  => ['label' => 'Parent', 'roles' => ['parent'], 'field' => 'Mobile number', 'placeholder' => '98765 43210', 'type' => 'tel', 'mode' => 'tel'],
        'student' => ['label' => 'Student', 'roles' => ['student'], 'field' => 'Admission number', 'placeholder' => 'SPS/2026/0001', 'type' => 'text', 'mode' => 'text'],
        'staff'   => ['label' => 'Teacher', 'roles' => ['teacher'], 'field' => 'Email', 'placeholder' => 'teacher@school.edu.in', 'type' => 'email', 'mode' => 'email'],
    ];

    /** @return array{0: ?array, 1: ?string} [signed-in user array, error] */
    public static function verify(BaseConnection $db, array $school, string $role, string $id, string $pw): array
    {
        $cfg = self::ROLES[$role] ?? null;
        $id  = trim($id);
        if (! $cfg || $id === '' || $pw === '') {
            return [null, 'Enter your ' . strtolower($cfg['field'] ?? 'user ID') . ' and password.'];
        }
        if ($school['status'] !== 'Active') {
            return [null, $school['name'] . '’s account is paused. Please contact the school office.'];
        }
        $username = match ($role) {
            'parent'  => SchoolService::mobile($id),
            'student' => strtoupper(preg_replace('/\s+/', '', $id)),
            default   => strtolower($id),
        };
        if (! $username) {
            return [null, 'Enter a valid 10-digit mobile number.'];
        }
        $user = $db->table('users u')->select('u.*, r.role_key, r.name role_name')->join('roles r', 'r.id = u.role_id')
            ->where('u.school_id', $school['id'])->where('u.username', $username)->whereIn('r.role_key', $cfg['roles'])->get()->getRowArray();
        if (! $user || ! password_verify($pw, $user['password_hash'])) {
            if ($user && ($role === 'admin' || $role === 'staff')) {
                ActivityLog::write('Failed sign-in', 'Wrong password', ['school_id' => (int) $school['id'], 'user_id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role_name']]);
            }

            return [null, $cfg['field'] . ' or password is wrong.'];
        }
        if ($user['status'] !== 'Active') {
            return [null, 'This login is switched off. Please contact the school office.'];
        }

        return [self::sessionUser($db, $school, $user), null];
    }

    /** The array kept as session('school_user') (and rebuilt for app tokens) */
    public static function sessionUser(BaseConnection $db, array $school, array $user): array
    {
        $sess = ['id' => (int) $user['id'], 'school_id' => (int) $school['id'], 'slug' => $school['slug'], 'name' => $user['name'], 'username' => $user['username'],
            'role_key' => $user['role_key'], 'role_name' => $user['role_name'], 'checked_at' => time()];
        if ($user['role_key'] === 'parent') {
            $sess['guardian_id'] = (int) $db->table('guardians')->select('id')->where('user_id', $user['id'])->get()->getRow()?->id;
        }
        if ($user['role_key'] === 'student') {
            $sess['student_id'] = (int) $db->table('students')->select('id')->where('user_id', $user['id'])->get()->getRow()?->id;
        }

        return $sess;
    }
}
