<?php

namespace App\Controllers\School;

use App\Libraries\Permissions;
use App\Libraries\Uploads;

/**
 * Student Mgmt → Student Photos (class & section-wise) and Staff Mgmt → Staff Photos (department-wise).
 * Two ways for each photo: **crop** in the browser (passport shape 5:6), or **direct upload** of the file as it is
 * (the server centre-fits it to the same shape). Every upload is re-drawn as a clean JPEG (500 × 600): no camera
 * details (EXIF / location) are kept and only real images are accepted.
 */
class Photos extends BaseSchool
{
    public const W = 500;
    public const H = 600;

    private function can(string $kind): bool
    {
        return Permissions::$current === null || Permissions::levelOf($kind) === 'full';
    }

    public function staff(string $slug)
    {
        $deps = $this->db->query('SELECT DISTINCT COALESCE(NULLIF(sp.department, ""), "") d FROM users u JOIN roles r ON r.id = u.role_id AND r.role_key = "teacher" LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND u.status = "Active" ORDER BY d', [$this->school['id']])->getResultArray();

        return $this->render('photos', ['title' => 'Staff Photos', 'page' => 'staff-photos', 'kind' => 'staff',
            'groups' => array_map(static fn ($d) => ['id' => $d['d'] === '' ? '-' : $d['d'], 'label' => $d['d'] === '' ? 'No department' : $d['d']], $deps), 'canEdit' => $this->can('staff')]);
    }

    /** Active staff (teaching and non-teaching) with their photo; ?group=<department> */
    public function staffList(string $slug)
    {
        $g = (string) $this->request->getGet('group');
        $b = $this->db->table('users u')->select('u.id, u.name, sp.employee_code code, sp.designation, sp.department, sp.staff_category, sp.photo_url')
            ->join('roles r', 'r.id = u.role_id AND r.role_key = "teacher"')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where(['u.school_id' => $this->school['id'], 'u.status' => 'Active']);
        if ($g === '-') {
            $b->groupStart()->where('sp.department', null)->orWhere('sp.department', '')->groupEnd();
        } elseif ($g !== '') {
            $b->where('sp.department', $g);
        }
        $rows = $b->orderBy('u.name')->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['sub'] = implode(' · ', array_filter([$r['designation'], $r['code']]));
            $r['photo'] = $r['photo_url'] ? base_url($r['photo_url']) : null;
            unset($r['photo_url']);
        }

        return $this->json(['rows' => $rows]);
    }

    public function students(string $slug)
    {
        $sid = (int) $this->school['id'];

        return $this->render('photos', ['title' => 'Student Photos', 'page' => 'student-photos', 'kind' => 'students',
            'groups' => $this->db->query('SELECT sec.id, CONCAT(c.name, " – ", sec.name) label, c.id class_id, c.name class_name FROM sections sec JOIN classes c ON c.id = sec.class_id
                JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1 WHERE c.school_id = ?' . Permissions::scopeSql('sec.id') . ' ORDER BY c.sort_order, c.id, sec.name',
                [(int) ($this->session['id'] ?? 0), $sid])->getResultArray(),
            'canEdit' => $this->can('students')]);
    }

    /** Students of a section (this session) with their photo */
    public function studentList(string $slug)
    {
        $sec = (int) $this->request->getGet('group');
        if (! $sec || ! Permissions::sectionAllowed($sec)) {
            return $this->json(['rows' => []]);
        }
        $rows = $this->db->query('SELECT st.id, st.name, st.admission_no, st.gender, st.photo_url, e.roll_no FROM student_enrollments e JOIN students st ON st.id = e.student_id
            WHERE e.school_id = ? AND e.session_id = ? AND e.section_id = ? AND st.status IN ("Active", "Inactive") ORDER BY e.roll_no IS NULL, e.roll_no + 0, st.name',
            [$this->school['id'], (int) ($this->session['id'] ?? 0), $sec])->getResultArray();
        foreach ($rows as &$r) {
            $r['sub'] = implode(' · ', array_filter([$r['roll_no'] ? 'Roll ' . $r['roll_no'] : null, $r['admission_no']]));
            $r['photo'] = $r['photo_url'] ? base_url($r['photo_url']) : null;
            unset($r['photo_url']);
        }

        return $this->json(['rows' => $rows]);
    }

    /** The student, if this user may change it (school, session, class / section scope) */
    private function student(int $id): ?array
    {
        $st = $this->db->query('SELECT st.id, st.name, st.photo_url, e.section_id FROM students st JOIN student_enrollments e ON e.student_id = st.id AND e.session_id = ?
            WHERE st.id = ? AND st.school_id = ?', [(int) ($this->session['id'] ?? 0), $id, $this->school['id']])->getRowArray();

        return $st && Permissions::sectionAllowed((int) $st['section_id']) ? $st : null;
    }

    /** A staff member of this school (active) */
    private function staffMember(int $id): ?array
    {
        return $this->db->query('SELECT u.id, u.name, sp.photo_url, sp.user_id has_profile FROM users u JOIN roles r ON r.id = u.role_id AND r.role_key = "teacher"
            LEFT JOIN staff_profiles sp ON sp.user_id = u.id WHERE u.id = ? AND u.school_id = ?', [$id, $this->school['id']])->getRowArray();
    }

    /** Re-draw an uploaded image as a 500 × 600 JPEG (centre-fitted); [relative path, error] */
    private function savePhoto(string $dir, string $prefix): array
    {
        $f = $this->request->getFile('photo');
        if (! $f || ! $f->isValid()) {
            return [null, 'The photo did not upload. Try again.'];
        }
        if ($f->getSize() > 8 * 1024 * 1024) {
            return [null, 'The photo is too large (8 MB at most).'];
        }
        $info = @getimagesize($f->getTempName());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] > 8000 || $info[1] > 8000 || $info[0] < 60 || $info[1] < 60) {
            return [null, 'Upload a JPG, PNG or WebP photo (at least 60 × 60).'];
        }
        $src = @imagecreatefromstring((string) file_get_contents($f->getTempName()));
        if (! $src) {
            return [null, 'This photo cannot be read.'];
        }
        // phone photos sent directly: turn them upright first (EXIF orientation)
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($f->getTempName())['Orientation'] ?? 1);
            $src = match ($o) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => $src };
        }
        $w   = imagesx($src);
        $h   = imagesy($src);
        $cw  = min($w, (int) round($h * self::W / self::H));
        $ch  = min($h, (int) round($cw * self::H / self::W));
        $out = imagecreatetruecolor(self::W, self::H);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));   // transparent PNGs get a white background
        // centre horizontally; a little above centre vertically (faces are usually in the upper part)
        imagecopyresampled($out, $src, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) * 0.35), self::W, self::H, $cw, $ch);
        is_dir(FCPATH . $dir) || mkdir(FCPATH . $dir, 0755, true);
        $name = $prefix . bin2hex(random_bytes(8)) . '.jpg';

        return imagejpeg($out, FCPATH . $dir . '/' . $name, 86) ? [$dir . '/' . $name, null] : [null, 'Could not save the photo.'];
    }

    public function staffUpload(string $slug, string $id)
    {
        if (! $this->can('staff')) {
            return $this->json(['error' => 'You can only view staff.']);
        }
        $m = $this->staffMember((int) $id);
        if (! $m) {
            return $this->json(['error' => 'Staff member not found.']);
        }
        [$path, $err] = $this->savePhoto('uploads/staff', 'sf-');
        if ($err) {
            return $this->json(['error' => $err]);
        }
        if ($m['has_profile']) {
            $this->db->table('staff_profiles')->where('user_id', $m['id'])->update(['photo_url' => $path, 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $this->db->table('staff_profiles')->insert(['user_id' => $m['id'], 'photo_url' => $path, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $m['photo_url'] && Uploads::deleteOld($m['photo_url']);

        return $this->json(['ok' => true, 'message' => 'Photo saved: ' . $m['name'], 'photo' => base_url($path)]);
    }

    public function staffRemove(string $slug, string $id)
    {
        if (! $this->can('staff')) {
            return $this->json(['error' => 'You can only view staff.']);
        }
        $m = $this->staffMember((int) $id);
        if (! $m) {
            return $this->json(['error' => 'Staff member not found.']);
        }
        $this->db->table('staff_profiles')->where('user_id', $m['id'])->update(['photo_url' => null]);
        $m['photo_url'] && Uploads::deleteOld($m['photo_url']);

        return $this->json(['ok' => true, 'message' => 'Photo removed: ' . $m['name']]);
    }

    private function denied(): ?\CodeIgniter\HTTP\ResponseInterface
    {
        return Permissions::$current !== null && Permissions::levelOf('students') !== 'full' ? $this->json(['error' => 'You can only view students.']) : null;
    }

    public function studentUpload(string $slug, string $id)
    {
        if ($d = $this->denied()) {
            return $d;
        }
        $st = $this->student((int) $id);
        if (! $st) {
            return $this->json(['error' => 'Student not found in this session.']);
        }
        [$path, $err] = $this->savePhoto('uploads/students', 'st-');
        if ($err) {
            return $this->json(['error' => $err]);
        }
        $this->db->table('students')->where('id', $st['id'])->update(['photo_url' => $path, 'updated_at' => date('Y-m-d H:i:s')]);
        $st['photo_url'] && Uploads::deleteOld($st['photo_url']);

        return $this->json(['ok' => true, 'message' => 'Photo saved: ' . $st['name'], 'photo' => base_url($path)]);
    }

    public function studentRemove(string $slug, string $id)
    {
        if ($d = $this->denied()) {
            return $d;
        }
        $st = $this->student((int) $id);
        if (! $st) {
            return $this->json(['error' => 'Student not found in this session.']);
        }
        $this->db->table('students')->where('id', $st['id'])->update(['photo_url' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        $st['photo_url'] && Uploads::deleteOld($st['photo_url']);

        return $this->json(['ok' => true, 'message' => 'Photo removed: ' . $st['name']]);
    }
}
