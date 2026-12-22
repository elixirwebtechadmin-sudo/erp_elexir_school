<?php

namespace App\Controllers\School;

use App\Libraries\IdCards;

/** Student ID cards (transport / non-transport printed separately), staff ID cards, design and printing */
class IdCardsController extends BaseSchool
{
    private function lib(): IdCards
    {
        return new IdCards($this->db, $this->school);
    }

    private function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    private function filters(): array
    {
        $g = $this->request->getGet();

        return ['class' => (int) ($g['class'] ?? 0), 'section' => (int) ($g['section'] ?? 0), 'transport' => (string) ($g['transport'] ?? ''), 'printed' => (string) ($g['printed'] ?? ''),
            'photo' => (string) ($g['photo'] ?? ''), 'q' => (string) ($g['q'] ?? ''), 'designation' => (string) ($g['designation'] ?? ''), 'department' => (string) ($g['department'] ?? '')];
    }

    /* ----------------------------------------------------------------- lists */

    public function students(string $slug)
    {
        $sections = $this->db->query('SELECT sec.id, sec.name, sec.class_id FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ?' . \App\Libraries\Permissions::scopeSql('sec.id') . ' ORDER BY c.sort_order, sec.name', [$this->school['id']])->getResultArray();
        $classes  = $this->db->table('classes')->select('id, name')->where('school_id', $this->school['id'])->whereIn('id', array_merge([0], array_column($sections, 'class_id')))->orderBy('sort_order')->get()->getResultArray();

        return $this->render('idcards_list', ['title' => 'Student ID Cards', 'page' => 'idcards-students', 'kind' => 'student', 'classes' => $classes, 'sections' => $sections, 'filter' => $this->filters()]);
    }

    public function staff(string $slug)
    {
        $des  = array_column($this->db->query('SELECT DISTINCT sp.designation d FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.designation <> "" ORDER BY d', [$this->school['id']])->getResultArray(), 'd');
        $deps = array_column($this->db->query('SELECT DISTINCT sp.department d FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.department <> "" ORDER BY d', [$this->school['id']])->getResultArray(), 'd');

        return $this->render('idcards_list', ['title' => 'Staff ID Cards', 'page' => 'idcards-staff', 'kind' => 'staff', 'designations' => $des, 'departments' => $deps, 'filter' => $this->filters()]);
    }

    public function list(string $slug, string $kind)
    {
        $f    = $this->filters();
        $rows = $kind === 'staff' ? $this->lib()->staff($f) : $this->lib()->students($this->ses(), $f);
        $out  = array_map(static fn ($r) => $kind === 'staff'
            ? ['id' => (int) $r['id'], 'name' => $r['name'], 'code' => $r['employee_code'], 'designation' => $r['designation'], 'department' => $r['department'], 'photo' => $r['photo_url'], 'printed_at' => $r['printed_at'], 'printed_n' => (int) $r['printed_n']]
            : ['id' => (int) $r['id'], 'name' => $r['name'], 'admission_no' => $r['admission_no'], 'class' => $r['class_name'] . '-' . $r['section'], 'roll' => $r['roll_no'], 'father' => $r['father_name'],
                'photo' => $r['photo_url'], 'transport' => $r['transport'], 'stop' => $r['stop'], 'bus' => $r['pickup_bus'] ?: $r['drop_bus'], 'printed_at' => $r['printed_at'], 'printed_n' => (int) $r['printed_n']], $rows);

        return $this->json(['rows' => $out]);
    }

    /* ------------------------------------------------------------------ print */

    /** Printable A4 sheets. ?ids[]=… (selected) or the list filters; ?layout=card|duplex|side (card = one card per page for ID card printers); ?sample=1 for the design preview */
    public function print(string $slug, string $kind)
    {
        $kind = $kind === 'staff' ? 'staff' : 'student';
        $lib  = $this->lib();
        $ids  = $this->request->getGet('ids');
        $ids  = $ids !== null ? array_values(array_filter(array_map('intval', explode(',', (string) $ids)))) : null;
        $s    = $lib->settings($kind);
        $draft = $this->request->getGet('draft');
        if ($draft) {   // live preview from the design page (not saved)
            $d = json_decode(base64_decode(strtr((string) $draft, '-_', '+/')), true);
            if (is_array($d)) {
                $s = array_merge($s, $this->cleanSettings($kind, $d));
            }
        }
        if ($this->request->getGet('sample')) {
            $rows = $kind === 'staff' ? array_slice($lib->staff(), 0, 2) : $this->sampleStudents();
        } else {
            $rows = $kind === 'staff' ? $lib->staff($this->filters(), $ids) : $lib->students($this->ses(), $this->filters(), $ids);
        }

        return view('school/idcards_print', ['school' => $this->school, 'session' => $this->session, 'kind' => $kind, 's' => $s, 'rows' => $rows, 'base' => $this->url(),
            'layout' => in_array($this->request->getGet('layout'), ['duplex', 'side'], true) ? $this->request->getGet('layout') : 'card', 'sample' => (bool) $this->request->getGet('sample'), 'cut' => $this->request->getGet('cut') !== '0']);
    }

    /** One student with transport and one without, so the design shows both cards */
    private function sampleStudents(): array
    {
        $lib = $this->lib();
        $t   = $lib->students($this->ses(), ['transport' => 'yes']);
        $n   = $lib->students($this->ses(), ['transport' => 'no']);
        $pick = static function (array $l) {
            usort($l, static fn ($a, $b) => (int) ! $a['photo_url'] <=> (int) ! $b['photo_url']);

            return array_slice($l, 0, 1);
        };

        return array_merge($pick($t), $pick($n));
    }

    /** Remember what was printed (button on the print page) */
    public function printed(string $slug, string $kind)
    {
        $kind = $kind === 'staff' ? 'staff' : 'student';
        $ids  = array_values(array_filter(array_map('intval', (array) $this->request->getPost('ids'))));
        $rows = $kind === 'staff' ? $this->lib()->staff([], $ids) : $this->lib()->students($this->ses(), [], $ids);
        $batch = $this->lib()->logPrint($kind, $rows, (int) $this->me['id']);

        return $this->json(['ok' => true, 'message' => count($rows) . ' ID card' . (count($rows) === 1 ? '' : 's') . ' marked as printed.', 'batch' => $batch]);
    }

    /* ----------------------------------------------------------------- design */

    public function design(string $slug, string $kind)
    {
        $kind = $kind === 'staff' ? 'staff' : 'student';

        return $this->render('idcards_design', ['title' => ($kind === 'staff' ? 'Staff' : 'Student') . ' ID Card Design', 'page' => $kind === 'staff' ? 'idcards-staff' : 'idcards-students', 'kind' => $kind,
            's' => $this->lib()->settings($kind), 'fields' => $kind === 'staff' ? IdCards::STAFF_FIELDS : IdCards::STUDENT_FIELDS]);
    }

    private function cleanSettings(string $kind, array $p): array
    {
        $hex  = static fn ($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? $v : $d;
        $all  = $kind === 'staff' ? IdCards::STAFF_FIELDS : IdCards::STUDENT_FIELDS;
        $def  = $this->lib()->defaults($kind);
        $txt  = static fn ($v, $n) => mb_substr(trim(strip_tags((string) $v)), 0, $n);
        $out  = ['orientation' => ($p['orientation'] ?? '') === 'landscape' ? 'landscape' : 'portrait', 'color' => $hex($p['color'] ?? '', $def['color']),
            'back' => ! empty($p['back']), 'barcode' => ! empty($p['barcode']), 'photo_shape' => in_array($p['photo_shape'] ?? '', ['rounded', 'circle', 'square'], true) ? $p['photo_shape'] : 'rounded',
            'fields' => array_values(array_intersect(array_keys($all), (array) ($p['fields'] ?? []))), 'back_text' => $txt($p['back_text'] ?? '', 300), 'emergency' => $txt($p['emergency'] ?? '', 40),
            'sign_label' => $txt($p['sign_label'] ?? '', 40) ?: 'Principal', 'validity' => $txt($p['validity'] ?? '', 40)];
        if ($kind === 'student') {
            $out += ['transport_color' => $hex($p['transport_color'] ?? '', $def['transport_color']), 'transport_label' => $txt($p['transport_label'] ?? '', 20) ?: 'TRANSPORT',
                'regular_label' => $txt($p['regular_label'] ?? '', 20) ?: 'STUDENT', 'show_route' => ! empty($p['show_route'])];
        } else {
            $out += ['staff_label' => $txt($p['staff_label'] ?? '', 20) ?: 'STAFF'];
        }

        return $out;
    }

    public function saveDesign(string $slug, string $kind)
    {
        $kind = $kind === 'staff' ? 'staff' : 'student';
        $s    = $this->cleanSettings($kind, $this->request->getPost());
        $row  = ['settings' => json_encode($s), 'updated_by' => $this->me['id']];
        $f    = $this->request->getFile('signature');
        if ($f && $f->isValid() && ! $f->hasMoved()) {
            $info = @getimagesize($f->getTempName());
            if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true) || $f->getSize() > 2 * 1024 * 1024) {
                return $this->json(['error' => 'Upload the signature as a PNG / JPG image up to 2 MB (a PNG with a clear background looks best).']);
            }
            $dir = FCPATH . 'uploads/logos';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = 'sign-' . $kind . '-' . bin2hex(random_bytes(6)) . '.' . ($info[2] === IMAGETYPE_PNG ? 'png' : ($info[2] === IMAGETYPE_WEBP ? 'webp' : 'jpg'));
            $f->move($dir, $name);
            $row['signature_url'] = 'uploads/logos/' . $name;
        } elseif ($this->request->getPost('remove_signature')) {
            $row['signature_url'] = null;
        }
        $old = $this->db->table('id_card_settings')->where(['school_id' => $this->school['id'], 'kind' => $kind])->get()->getRowArray();
        if ($old) {
            $this->db->table('id_card_settings')->where(['school_id' => $this->school['id'], 'kind' => $kind])->update($row);
        } else {
            $this->db->table('id_card_settings')->insert($row + ['school_id' => $this->school['id'], 'kind' => $kind]);
        }
        if (array_key_exists('signature_url', $row) && ! empty($old['signature_url']) && $old['signature_url'] !== $row['signature_url']) {
            \App\Libraries\Uploads::deleteOld($old['signature_url']);
        }

        return $this->json(['ok' => true, 'message' => ($kind === 'staff' ? 'Staff' : 'Student') . ' ID card design saved.']);
    }
}
