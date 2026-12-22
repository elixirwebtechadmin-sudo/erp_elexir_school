<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** ID cards: design settings, card data (students with / without transport, staff), Code 128 barcode */
class IdCards
{
    public const STUDENT_FIELDS = ['admission_no' => 'Admission no.', 'class' => 'Class & section', 'roll' => 'Roll no.', 'dob' => 'Date of birth', 'blood_group' => 'Blood group',
        'father_name' => 'Father’s name', 'mother_name' => 'Mother’s name', 'phone' => 'Parent’s phone', 'address' => 'Address', 'house' => 'House'];
    public const STAFF_FIELDS = ['employee_code' => 'Employee code', 'designation' => 'Designation', 'department' => 'Department', 'phone' => 'Phone', 'blood_group' => 'Blood group',
        'dob' => 'Date of birth', 'doj' => 'Joining date', 'address' => 'Address'];

    public function __construct(private BaseConnection $db, private array $school)
    {
    }

    public function defaults(string $kind): array
    {
        $brand = preg_match('/^#[0-9a-f]{6}$/i', (string) ($this->school['brand_color'] ?? '')) ? $this->school['brand_color'] : '#7A4F00';
        $d = ['orientation' => 'portrait', 'color' => $brand, 'back' => true, 'barcode' => true, 'photo_shape' => 'rounded',
            'back_text' => "This card is the property of the school.\nIf found, please return it to the school office.", 'emergency' => $this->school['phone'] ?? '', 'sign_label' => 'Principal'];
        if ($kind === 'student') {
            return $d + ['fields' => ['admission_no', 'class', 'roll', 'dob', 'blood_group', 'father_name', 'phone', 'address'],
                'transport_color' => '#0E7C66', 'transport_label' => 'TRANSPORT', 'regular_label' => 'STUDENT', 'show_route' => true, 'validity' => ''];
        }

        return $d + ['fields' => ['employee_code', 'designation', 'department', 'phone', 'blood_group'], 'validity' => '', 'staff_label' => 'STAFF'];
    }

    public function settings(string $kind): array
    {
        $row = $this->db->table('id_card_settings')->where(['school_id' => $this->school['id'], 'kind' => $kind])->get()->getRowArray();
        $s   = array_merge($this->defaults($kind), $row ? (array) json_decode($row['settings'], true) : []);
        $s['signature_url'] = $row['signature_url'] ?? null;

        return $s;
    }

    /** Students of a session with what the card needs, including their bus (if they use transport) */
    public function students(int $sessionId, array $f = [], ?array $ids = null): array
    {
        $b = $this->db->table('student_enrollments e')->select('e.id, e.roll_no, st.id student_id, st.name, st.admission_no, st.dob, st.blood_group, st.father_name, st.mother_name, st.father_phone, st.mother_phone,
                st.address, st.pincode, st.photo_url, st.gender, c.name class_name, sec.name section, h.name house, h.color house_color,
                t.status t_on, ta.name stop, pt.name pickup_trip, pt.start_time pickup_start, pv.bus_no pickup_bus, pv.reg_no pickup_reg, ps.stop_time pickup_time,
                dt.name drop_trip, dv.bus_no drop_bus, dv.reg_no drop_reg, ds.stop_time drop_time,
                (SELECT MAX(p.printed_at) FROM id_card_prints p WHERE p.school_id = e.school_id AND p.kind = "student" AND p.person_id = e.id) printed_at,
                (SELECT COUNT(*) FROM id_card_prints p WHERE p.school_id = e.school_id AND p.kind = "student" AND p.person_id = e.id) printed_n', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->join('houses h', 'h.id = st.house_id', 'left')
            ->join('student_transport t', 't.enrollment_id = e.id AND t.status = 1', 'left')->join('transport_areas ta', 'ta.id = t.area_id', 'left')
            ->join('bus_trips pt', 'pt.id = t.pickup_trip_id', 'left')->join('vehicles pv', 'pv.id = pt.vehicle_id', 'left')->join('bus_trip_stops ps', 'ps.trip_id = pt.id AND ps.area_id = t.area_id', 'left')
            ->join('bus_trips dt', 'dt.id = t.drop_trip_id', 'left')->join('vehicles dv', 'dv.id = dt.vehicle_id', 'left')->join('bus_trip_stops ds', 'ds.trip_id = dt.id AND ds.area_id = t.area_id', 'left')
            ->where(['e.school_id' => $this->school['id'], 'e.session_id' => $sessionId])->where('st.status', 'Active');
        Permissions::scope($b, 'e.section_id');
        if ($ids !== null) {
            $b->whereIn('e.id', $ids ?: [0]);
        }
        if (! empty($f['class'])) {
            $b->where('e.class_id', (int) $f['class']);
        }
        if (! empty($f['section'])) {
            $b->where('e.section_id', (int) $f['section']);
        }
        if (($f['transport'] ?? '') === 'yes') {
            $b->where('t.status', 1);
        } elseif (($f['transport'] ?? '') === 'no') {
            $b->where('t.enrollment_id IS NULL');
        }
        if (($f['printed'] ?? '') === 'no') {
            $b->where('NOT EXISTS (SELECT 1 FROM id_card_prints p WHERE p.school_id = e.school_id AND p.kind = "student" AND p.person_id = e.id)', null, false);
        } elseif (($f['printed'] ?? '') === 'yes') {
            $b->where('EXISTS (SELECT 1 FROM id_card_prints p WHERE p.school_id = e.school_id AND p.kind = "student" AND p.person_id = e.id)', null, false);
        }
        if (($f['photo'] ?? '') === 'no') {
            $b->where('st.photo_url IS NULL');
        }
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $b->groupStart()->like('st.name', $q)->orLike('st.admission_no', $q)->orLike('st.father_name', $q)->groupEnd();
        }

        return array_map(static fn ($r) => Permissions::maskRow($r + ['transport' => (bool) $r['t_on']]), $b->orderBy('c.sort_order')->orderBy('sec.name')->orderBy('e.roll_no + 0', '', false)->orderBy('st.name')->get()->getResultArray());
    }

    public function staff(array $f = [], ?array $ids = null): array
    {
        $b = $this->db->table('users u')->select('u.id, u.name, u.email, r.role_key, sp.employee_code, sp.designation, sp.department, sp.phone, sp.blood_group, sp.dob, sp.doj, sp.address, sp.photo_url, sp.gender,
                (SELECT MAX(p.printed_at) FROM id_card_prints p WHERE p.school_id = u.school_id AND p.kind = "staff" AND p.person_id = u.id) printed_at,
                (SELECT COUNT(*) FROM id_card_prints p WHERE p.school_id = u.school_id AND p.kind = "staff" AND p.person_id = u.id) printed_n', false)
            ->join('roles r', 'r.id = u.role_id')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where(['u.school_id' => $this->school['id'], 'u.status' => 'Active'])->whereIn('r.role_key', ['school_admin', 'teacher']);
        if ($ids !== null) {
            $b->whereIn('u.id', $ids ?: [0]);
        }
        if (! empty($f['designation'])) {
            $b->where('sp.designation', $f['designation']);
        }
        if (! empty($f['department'])) {
            $b->where('sp.department', $f['department']);
        }
        if (($f['printed'] ?? '') === 'no') {
            $b->where('NOT EXISTS (SELECT 1 FROM id_card_prints p WHERE p.school_id = u.school_id AND p.kind = "staff" AND p.person_id = u.id)', null, false);
        }
        if (($f['photo'] ?? '') === 'no') {
            $b->where('sp.photo_url IS NULL');
        }
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $b->groupStart()->like('u.name', $q)->orLike('sp.employee_code', $q)->orLike('sp.designation', $q)->groupEnd();
        }

        return $b->orderBy('u.name')->get()->getResultArray();
    }

    public function logPrint(string $kind, array $rows, int $by): string
    {
        $batch = date('ymdHis') . substr(bin2hex(random_bytes(2)), 0, 2);
        if ($rows) {
            $this->db->table('id_card_prints')->insertBatch(array_map(fn ($r) => ['school_id' => $this->school['id'], 'kind' => $kind, 'person_id' => $r['id'],
                'variant' => $kind === 'staff' ? 'staff' : (! empty($r['transport']) ? 'transport' : 'regular'), 'batch' => $batch, 'printed_by' => $by], $rows));
        }

        return $batch;
    }

    /* ------------------------------------------------------- Code 128 (set B) */

    private const C128 = ['212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313', '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111', '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412', '211214', '211232', '2331112'];

    /** Code 128-B barcode as an inline SVG (scanners for library / attendance can read it) */
    public static function barcode(string $text, int $height = 34): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', $text);
        if ($text === '') {
            return '';
        }
        $codes = [104];
        $sum   = 104;
        foreach (str_split($text) as $i => $ch) {
            $v       = ord($ch) - 32;
            $codes[] = $v;
            $sum    += $v * ($i + 1);
        }
        $codes[] = $sum % 103;
        $codes[] = 106;
        $x    = 10;   // quiet zone
        $rect = '';
        foreach ($codes as $c) {
            foreach (str_split(self::C128[$c]) as $j => $w) {
                if ($j % 2 === 0) {
                    $rect .= '<rect x="' . $x . '" width="' . $w . '" height="' . $height . '"/>';
                }
                $x += (int) $w;
            }
        }
        $x += 10;

        return '<svg class="bc" viewBox="0 0 ' . $x . ' ' . $height . '" preserveAspectRatio="none" role="img" aria-label="Barcode ' . esc($text, 'attr') . '" xmlns="http://www.w3.org/2000/svg"><g fill="#000">' . $rect . '</g></svg>';
    }
}
