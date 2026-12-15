<?php

namespace App\Libraries;

use RuntimeException;

/**
 * The student registration fields, shared by Add student, Add sibling, Edit student and Bulk update:
 * option lists, validation and clean-up into `students` columns.
 */
class StudentFields
{
    public const GENDERS     = ['Male', 'Female', 'Other'];
    public const NATIONALITY = ['Indian', 'Other'];
    public const RELIGIONS   = ['Hindu', 'Muslim', 'Christian', 'Sikh', 'Buddhist', 'Jain', 'Parsi', 'Other'];
    public const CATEGORIES  = ['General', 'OBC', 'SC', 'ST', 'EWS', 'Other'];
    public const BLOOD       = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
    public const STATUSES    = ['Active', 'Inactive', 'Left', 'Alumni'];

    /** Suggestions shown while typing; schools can type any value */
    public const CASTES = ['Agarwal', 'Ahir', 'Baniya', 'Brahmin', 'Gond', 'Gujjar', 'Jat', 'Kayastha', 'Kshatriya', 'Kumhar', 'Kurmi', 'Lodhi', 'Lohar', 'Mahar',
        'Mali', 'Maratha', 'Nai', 'Rajput', 'Sahu', 'Satnami', 'Sonar', 'Teli', 'Vaishya', 'Yadav', 'Not applicable'];
    public const TONGUES = ['Hindi', 'English', 'Marathi', 'Bengali', 'Telugu', 'Tamil', 'Gujarati', 'Urdu', 'Kannada', 'Odia', 'Malayalam', 'Punjabi', 'Chhattisgarhi', 'Assamese', 'Konkani'];

    /** Editable columns: key => [label, max length] (used by the bulk grid too) */
    public const TEXT = [
        'name'              => ['Name', 120],
        'mother_tongue'     => ['Mother tongue', 40],
        'caste'             => ['Caste', 40],
        'sub_caste'         => ['Sub-caste', 40],
        'register_no'       => ['Register no.', 30],
        'sts_no'            => ['STS no.', 30],
        'address'           => ['Address', 255],
        'pincode'           => ['Pincode', 6],
        'father_name'       => ['Father’s name', 120],
        'father_occupation' => ['Father’s occupation', 80],
        'mother_name'       => ['Mother’s name', 120],
    ];

    /** Default lists a school starts with (Configuration → Student Masters) */
    public const MASTER_DEFAULTS = ['gender' => self::GENDERS, 'religion' => self::RELIGIONS, 'category' => self::CATEGORIES];

    /** Give a school its starting religion / category / gender lists (only types it has none of) */
    public static function seedMasters(int $schoolId, $db = null): void
    {
        $db ??= db_connect();
        foreach (self::MASTER_DEFAULTS as $type => $list) {
            if ($db->table('school_masters')->where(['school_id' => $schoolId, 'type' => $type])->countAllResults()) {
                continue;
            }
            foreach ($list as $i => $name) {
                $db->query('INSERT IGNORE INTO school_masters (school_id, type, name, sort_order) VALUES (?, ?, ?, ?)', [$schoolId, $type, $name, $i + 1]);
            }
            // keep values students already have, so nothing becomes invalid
            $col = $type;
            $db->query('INSERT IGNORE INTO school_masters (school_id, type, name, sort_order)
                SELECT DISTINCT school_id, ?, ' . $col . ', 99 FROM students WHERE school_id = ? AND ' . $col . ' IS NOT NULL AND ' . $col . ' <> ""', [$type, $schoolId]);
        }
    }

    /** The school's gender, religion and category options (seeded on first use) */
    public static function options(int $schoolId): array
    {
        static $cache = [];
        if (isset($cache[$schoolId])) {
            return $cache[$schoolId];
        }
        $db  = db_connect();
        $out = ['gender' => [], 'religion' => [], 'category' => []];
        $rows = $db->query('SELECT type, name FROM school_masters WHERE school_id = ? ORDER BY sort_order, name', [$schoolId])->getResultArray();
        if (! $rows) {
            self::seedMasters($schoolId, $db);
            $rows = $db->query('SELECT type, name FROM school_masters WHERE school_id = ? ORDER BY sort_order, name', [$schoolId])->getResultArray();
        }
        foreach ($rows as $r) {
            $out[$r['type']][] = $r['name'];
        }
        foreach ($out as $t => $l) {
            $out[$t] = $l ?: self::MASTER_DEFAULTS[$t];
        }

        return $cache[$schoolId] = $out;
    }

    /** Validation rules for the student fields (not the parent login or class) */
    public static function rules(?int $schoolId = null): array
    {
        $in   = static fn (array $l) => 'in_list[' . implode(',', array_map(static fn ($v) => str_replace(',', '', $v), $l)) . ']';
        $opts = $schoolId ? self::options($schoolId) : self::MASTER_DEFAULTS;

        return [
            'name'          => ['label' => 'Name', 'rules' => 'required|max_length[120]'],
            'gender'        => ['label' => 'Gender', 'rules' => 'required|' . $in($opts['gender'])],
            'dob'           => ['label' => 'Date of birth', 'rules' => 'required|valid_date[Y-m-d]'],
            'nationality'   => ['label' => 'Nationality', 'rules' => 'required|' . $in(self::NATIONALITY)],
            'religion'      => ['label' => 'Religion', 'rules' => 'required|' . $in($opts['religion'])],
            'category'      => ['label' => 'Category', 'rules' => 'required|' . $in($opts['category'])],
            'caste'         => ['label' => 'Caste', 'rules' => 'permit_empty|max_length[40]'],
            'sub_caste'     => ['label' => 'Sub-caste', 'rules' => 'permit_empty|max_length[40]'],
            'blood_group'   => ['label' => 'Blood group', 'rules' => 'permit_empty|' . $in(self::BLOOD)],
            'mother_tongue' => ['label' => 'Mother tongue', 'rules' => 'permit_empty|max_length[40]'],
            'register_no'   => ['label' => 'Register number', 'rules' => 'permit_empty|max_length[30]'],
            'sts_no'        => ['label' => 'STS number', 'rules' => 'permit_empty|max_length[30]'],
            'address'       => ['label' => 'Address', 'rules' => 'permit_empty|max_length[255]'],
            'pincode'       => ['label' => 'Pincode', 'rules' => 'permit_empty|exact_length[6]|is_natural'],
            'registered_on' => ['label' => 'Registration date', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'admitted_on'   => ['label' => 'Admission date', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'father_name'   => ['label' => 'Father’s name', 'rules' => 'permit_empty|max_length[120]'],
            'father_email'  => ['label' => 'Father’s email', 'rules' => 'permit_empty|valid_email|max_length[150]'],
            'father_occupation' => ['label' => 'Father’s occupation', 'rules' => 'permit_empty|max_length[80]'],
            'mother_name'   => ['label' => 'Mother’s name', 'rules' => 'permit_empty|max_length[120]'],
            'mother_email'  => ['label' => 'Mother’s email', 'rules' => 'permit_empty|valid_email|max_length[150]'],
            'mother_occupation' => ['label' => 'Mother’s occupation', 'rules' => 'permit_empty|max_length[80]'],
            'father_employer'   => ['label' => 'Father’s employer', 'rules' => 'permit_empty|max_length[120]'],
            'mother_employer'   => ['label' => 'Mother’s employer', 'rules' => 'permit_empty|max_length[120]'],
            'other_languages'   => ['label' => 'Other languages', 'rules' => 'permit_empty|max_length[120]'],
            'transport'     => ['label' => 'Transport', 'rules' => 'permit_empty|in_list[0,1]'],
            'area'          => ['label' => 'Area', 'rules' => 'permit_empty|max_length[80]'],
            'apl_bpl'       => ['label' => 'APL/BPL', 'rules' => 'permit_empty|in_list[None,APL,BPL]'],
            'previous_school' => ['label' => 'Previous school', 'rules' => 'permit_empty|max_length[150]'],
            'previous_class'  => ['label' => 'Previous class', 'rules' => 'permit_empty|max_length[40]'],
            'photo'         => ['label' => 'Photo', 'rules' => 'permit_empty|is_image[photo]|max_size[photo,2048]|ext_in[photo,png,jpg,jpeg,webp]'],
        ];
    }

    /**
     * Clean the posted values into `students` columns. Throws RuntimeException with a field => message array in the message (JSON).
     * Aadhaar values are turned into hash + last 4 here; the full numbers are never returned.
     */
    public static function data(array $p): array
    {
        $errors = [];
        $t      = static fn (string $k) => ($v = trim(preg_replace('/\s+/', ' ', (string) ($p[$k] ?? '')))) === '' ? null : $v;

        $out = [
            'name' => $t('name'), 'gender' => $t('gender'), 'dob' => $t('dob'), 'nationality' => $t('nationality') ?? 'Indian',
            'religion' => $t('religion'), 'category' => $t('category'), 'caste' => $t('caste'), 'sub_caste' => $t('sub_caste'),
            'blood_group' => $t('blood_group'), 'mother_tongue' => $t('mother_tongue'), 'register_no' => $t('register_no'), 'sts_no' => $t('sts_no'),
            'address' => $t('address'), 'pincode' => $t('pincode'), 'registered_on' => $t('registered_on'),
            'father_name' => $t('father_name'), 'father_email' => $t('father_email'), 'father_occupation' => $t('father_occupation'),
            'mother_name' => $t('mother_name'), 'mother_email' => $t('mother_email'), 'mother_occupation' => $t('mother_occupation'),
            'father_employer' => $t('father_employer'), 'mother_employer' => $t('mother_employer'), 'other_languages' => $t('other_languages'),
            'transport' => (int) (($p['transport'] ?? '0') === '1'), 'area' => $t('area'), 'apl_bpl' => $t('apl_bpl'),
            'previous_school' => $t('previous_school'), 'previous_class' => $t('previous_class'),
        ];
        if (array_key_exists('house_id', $p)) {   // only forms that show the House field
            $hid = (int) $p['house_id'];
            $out['house_id'] = $hid && db_connect()->table('houses')->where('id', $hid)->countAllResults() ? $hid : null;
        }
        if ($out['dob'] && $out['dob'] >= date('Y-m-d')) {
            $errors['dob'] = 'Date of birth must be in the past.';
        }
        if ($out['registered_on'] && $out['registered_on'] > date('Y-m-d')) {
            $errors['registered_on'] = 'Registration date can’t be in the future.';
        }
        foreach (['father_phone', 'mother_phone'] as $k) {
            $raw = $t($k);
            if ($raw === null) {
                $out[$k] = null;
            } elseif (! ($m = SchoolService::mobile($raw))) {
                $errors[$k] = 'Enter a valid 10-digit mobile number.';
            } else {
                $out[$k] = $m;
            }
        }
        // Student Aadhaar: '' keeps what is stored (edit), 'remove' is not offered; new value replaces it
        if (array_key_exists('aadhaar_no', $p) && ($raw = $t('aadhaar_no')) !== null) {
            if (! ($d = SchoolService::aadhaar($raw))) {
                $errors['aadhaar_no'] = 'This Aadhaar number is not valid. Check the 12 digits.';
            } else {
                $out['aadhaar_hash']  = SchoolService::aadhaarHash($d);
                $out['aadhaar_last4'] = substr($d, -4);
            }
        }
        foreach (['father', 'mother'] as $who) {
            if (($raw = $t($who . '_aadhaar')) !== null) {
                if (! ($d = SchoolService::aadhaar($raw))) {
                    $errors[$who . '_aadhaar'] = 'This Aadhaar number is not valid. Check the 12 digits.';
                } else {
                    $out[$who . '_aadhaar_last4'] = substr($d, -4);
                    $out[$who . '_aadhaar_hash']  = SchoolService::aadhaarHash($d);   // kept on applications (for the parent login); students keep only the last 4
                }
            }
        }
        if ($errors) {
            throw new RuntimeException(json_encode($errors));
        }

        return $out;
    }

    /** Keep only the keys that are columns of the table */
    public static function only(array $row, string $table): array
    {
        static $cols = [];
        $cols[$table] ??= array_flip(db_connect()->getFieldNames($table));

        return array_intersect_key($row, $cols[$table]);
    }

    /** Save a cropped photo to uploads/students; returns the path or null */
    public static function savePhoto($file): ?string
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $dir = FCPATH . 'uploads/students';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = 'st-' . bin2hex(random_bytes(8)) . '.' . ($file->guessExtension() ?: 'png');
        $file->move($dir, $name);

        return 'uploads/students/' . $name;
    }
}
