<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Admission applications: checking a filled form, saving it, and granting admission
 * (turning the application into a student with logins, in the session / class / section the school chooses).
 */
class Applications
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Sessions a school is taking applications for: switched-on sessions, current first */
    public function openSessions(int $schoolId): array
    {
        return $this->db->query('SELECT a.id, a.label, a.start_year, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY a.start_year DESC', [$schoolId])->getResultArray();
    }

    public function classes(int $schoolId): array
    {
        return $this->db->table('classes')->select('id, name')->where('school_id', $schoolId)->orderBy('sort_order')->get()->getResultArray();
    }

    /**
     * Check a submitted form. Returns the row for `admission_applications`; throws RuntimeException(JSON field errors).
     * $existing: the application being edited (keeps saved Aadhaar codes when fields are left empty).
     */
    public function fromPost(array $p, int $schoolId, ?array $existing = null): array
    {
        $validation = service('validation');
        $rules      = StudentFields::rules($schoolId) + [
            'session_id'       => ['label' => 'Academic year', 'rules' => 'required|is_natural_no_zero'],
            'seeking_class_id' => ['label' => 'Class', 'rules' => 'required|is_natural_no_zero'],
        ];
        unset($rules['photo']);
        if (! $validation->setRules($rules)->run($p)) {
            throw new RuntimeException(json_encode($validation->getErrors()));
        }
        $d   = StudentFields::data($p);
        $err = [];
        if (! in_array((int) $p['session_id'], array_map('intval', array_column($this->openSessions($schoolId), 'id')), true)) {
            $err['session_id'] = 'Choose an academic year the school is taking admissions for.';
        }
        if (! $this->db->table('classes')->where(['id' => (int) $p['seeking_class_id'], 'school_id' => $schoolId])->countAllResults()) {
            $err['seeking_class_id'] = 'Choose a class from the list.';
        }
        $hasF = $d['father_name'] && $d['father_phone'];
        $hasM = $d['mother_name'] && $d['mother_phone'];
        if (! $hasF && ! $hasM) {
            $err[$d['father_name'] || ! $d['mother_name'] ? 'father_phone' : 'mother_phone'] = 'Enter at least one parent’s name and mobile number.';
        }
        if ($err) {
            throw new RuntimeException(json_encode($err));
        }
        $row = StudentFields::only($d, 'admission_applications') + ['session_id' => (int) $p['session_id'], 'seeking_class_id' => (int) $p['seeking_class_id']];
        if ($existing) {   // empty Aadhaar fields keep what was saved
            foreach (['aadhaar_hash', 'aadhaar_last4', 'father_aadhaar_hash', 'father_aadhaar_last4', 'mother_aadhaar_hash', 'mother_aadhaar_last4'] as $k) {
                if (! array_key_exists($k, $row)) {
                    unset($row[$k]);
                }
            }
        }

        return $row;
    }

    public function nextNo(int $schoolId): string
    {
        $prefix = 'APP/' . date('Y') . '/';
        $row    = $this->db->query('SELECT MAX(CAST(SUBSTRING(app_no, ?) AS UNSIGNED)) n FROM admission_applications WHERE school_id = ? AND app_no LIKE ?',
            [strlen($prefix) + 1, $schoolId, $prefix . '%'])->getRow();

        return $prefix . str_pad((string) (((int) ($row->n ?? 0)) + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Save a new application; returns [id, app_no, token] */
    public function create(int $schoolId, array $row, string $source, ?int $by, ?string $ip): array
    {
        for ($try = 0; $try < 3; $try++) {   // two forms at the same moment: retry the number
            $no    = $this->nextNo($schoolId);
            $token = bin2hex(random_bytes(16));
            try {
                $this->db->table('admission_applications')->insert($row + ['school_id' => $schoolId, 'app_no' => $no, 'token' => $token, 'source' => $source,
                    'status' => 'Pending', 'created_by' => $by, 'ip' => $ip]);

                return [(int) $this->db->insertID(), $no, $token];
            } catch (\Throwable $e) {
                if ($try === 2) {
                    throw $e;
                }
            }
        }

        return [0, '', ''];
    }

    /** A parent of this school with the same mobile or Aadhaar as the application (for admitting as a sibling) */
    public function existingParent(array $app): ?array
    {
        $phones = array_values(array_filter([$app['father_phone'], $app['mother_phone']]));
        $hashes = array_values(array_filter([$app['father_aadhaar_hash'], $app['mother_aadhaar_hash']]));
        if (! $phones && ! $hashes) {
            return null;
        }
        $b = $this->db->table('guardians')->where('school_id', $app['school_id'])->groupStart();
        if ($phones) {
            $b->whereIn('phone', $phones);
        }
        if ($hashes) {
            $b->orWhereIn('aadhaar_hash', $hashes);
        }
        $g = $b->groupEnd()->get()->getRowArray();
        if ($g) {
            $g['children'] = (new SchoolService())->children((int) $g['id']);
        }

        return $g;
    }

    /**
     * Grant admission: create the student (and the parent login, or link to an existing parent) and mark the application admitted.
     * $o: session_id, section_id, roll_no, login_parent ('father'|'mother'), aadhaar (raw, when the application has none for that parent), sibling (bool)
     */
    public function admit(array $school, array $app, array $o, int $by): array
    {
        if ($app['status'] === 'Admitted') {
            throw new RuntimeException('This application is already admitted.');
        }
        $details = array_intersect_key($app, array_flip(['aadhaar_hash', 'aadhaar_last4', 'nationality', 'religion', 'category', 'caste', 'sub_caste', 'blood_group', 'mother_tongue',
            'other_languages', 'address', 'transport', 'area', 'apl_bpl', 'previous_school', 'previous_class', 'sts_no', 'photo_url',
            'father_name', 'father_phone', 'father_email', 'father_occupation', 'father_employer', 'father_aadhaar_last4',
            'mother_name', 'mother_phone', 'mother_email', 'mother_occupation', 'mother_employer', 'mother_aadhaar_last4']));
        $details = array_filter($details, static fn ($v) => $v !== null && $v !== '');
        $details += ['registered_on' => substr((string) $app['created_at'], 0, 10), 'admission_type' => 'New', 'application_id' => $app['id']];

        $student = ['name' => $app['name'], 'gender' => $app['gender'], 'dob' => $app['dob'], 'section_id' => (int) $o['section_id'], 'admitted_on' => date('Y-m-d'),
            'session_id' => (int) $o['session_id'], 'roll_no' => (int) ($o['roll_no'] ?? 0), 'admission_no' => '', 'details' => $details];

        $sibling = ! empty($o['sibling']) ? $this->existingParent($app) : null;
        if ($sibling) {
            $parent = ['guardian_id' => $sibling['id'], 'relation' => $sibling['phone'] === $app['mother_phone'] ? 'Mother' : 'Father'];
        } else {
            $who = ($o['login_parent'] ?? 'father') === 'mother' ? 'mother' : 'father';
            if (! $app[$who . '_name'] || ! $app[$who . '_phone']) {
                throw new RuntimeException('The ' . $who . '’s name and mobile are missing in the application. Edit the application, or choose the other parent for the login.');
            }
            $parent = ['name' => $app[$who . '_name'], 'phone' => $app[$who . '_phone'], 'email' => $app[$who . '_email'] ?? '', 'occupation' => $app[$who . '_occupation'] ?? '',
                'address' => $app['address'] ?? '', 'relation' => ucfirst($who)];
            if (! empty($o['aadhaar'])) {
                $parent['aadhaar'] = $o['aadhaar'];
                $student['details'][$who . '_aadhaar_last4'] = substr(preg_replace('/\D/', '', $o['aadhaar']), -4);
            } elseif ($app[$who . '_aadhaar_hash']) {
                $parent['aadhaar_hash']  = $app[$who . '_aadhaar_hash'];
                $parent['aadhaar_last4'] = $app[$who . '_aadhaar_last4'];
            } else {
                throw new RuntimeException('Enter the ' . $who . '’s Aadhaar number. It is needed for the parent login and to add siblings later.');
            }
        }

        $out = (new SchoolService())->admit($school, $student, $parent, $by);
        $this->db->table('admission_applications')->where('id', $app['id'])->update(['status' => 'Admitted', 'student_id' => $out['student_id'], 'decided_by' => $by, 'decided_at' => date('Y-m-d H:i:s')]);

        return $out + ['sibling' => (bool) $sibling];
    }
}
