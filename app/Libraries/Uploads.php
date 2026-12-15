<?php

namespace App\Libraries;

/**
 * Removes an old uploaded image when it is replaced or removed.
 * Only files inside uploads/logos, uploads/company, uploads/staff or uploads/students are touched, and only when no record still uses them.
 */
class Uploads
{
    private const DIRS = ['uploads/logos/', 'uploads/company/', 'uploads/staff/', 'uploads/students/'];

    public static function deleteOld(?string $path): bool
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }
        $ok = false;
        foreach (self::DIRS as $d) {
            if (str_starts_with($path, $d) && basename($path) === substr($path, strlen($d))) {
                $ok = true;
            }
        }
        if (! $ok) {
            return false;
        }
        $db = db_connect();
        if ($db->table('schools')->where('logo_url', $path)->countAllResults() > 0
            || $db->table('company_settings')->where(['setting_key' => 'logo_url', 'value' => $path])->countAllResults() > 0
            || ($db->tableExists('staff_profiles') && $db->table('staff_profiles')->groupStart()->where('photo_url', $path)->orWhere('signature_url', $path)->groupEnd()->countAllResults() > 0)
            || $db->table('students')->where('photo_url', $path)->countAllResults() > 0
            || ($db->tableExists('admission_applications') && $db->table('admission_applications')->where('photo_url', $path)->countAllResults() > 0)) {
            return false;   // still in use
        }
        $file = FCPATH . $path;

        return is_file($file) && @unlink($file);
    }
}
