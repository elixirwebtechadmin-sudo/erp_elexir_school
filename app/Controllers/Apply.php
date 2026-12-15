<?php

namespace App\Controllers;

use App\Libraries\Applications;
use App\Libraries\StudentFields;
use RuntimeException;

/**
 * Public admission form for parents: /s/{school}/apply (no login).
 * After sending, the parent gets an application number and a private link (/s/{school}/apply/{token}) to view and print it.
 */
class Apply extends BaseController
{
    protected $helpers = ['sa', 'form', 'url'];

    protected function school(string $slug): ?array
    {
        return db_connect()->table('schools')->where('slug', strtolower($slug))->get()->getRowArray();
    }

    public function form(string $slug)
    {
        $school = $this->school($slug);
        if (! $school) {
            return $this->response->setStatusCode(404)->setBody(view('school/login_notfound', ['slug' => $slug]));
        }
        $apps = new Applications();
        $open = $school['status'] === 'Active' && $school['online_admission'] && $apps->openSessions((int) $school['id']);

        return view('school/apply', ['school' => $school, 'open' => $open, 'appSessions' => $apps->openSessions((int) $school['id']),
            'classesAll' => $apps->classes((int) $school['id'])]);
    }

    public function submit(string $slug)
    {
        $school = $this->school($slug);
        if (! $school || $school['status'] !== 'Active' || ! $school['online_admission']) {
            return redirect()->to(site_url('s/' . $slug . '/apply'));
        }
        if (trim((string) $this->request->getPost('website')) !== '') {   // filled only by bots
            return redirect()->to(site_url('s/' . $slug . '/apply'));
        }
        $ip = $this->request->getIPAddress();
        if (! service('throttler')->check('apply-' . md5($ip . '|' . $school['id']), 5, 600)) {
            return redirect()->back()->withInput()->with('error', 'Too many forms from this network. Please try again in a few minutes.');
        }
        $apps = new Applications();
        try {
            $row = $apps->fromPost($this->request->getPost(), (int) $school['id']);
            if (! $this->validate(['photo' => StudentFields::rules()['photo']])) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            if ($photo = StudentFields::savePhoto($this->request->getFile('photo'))) {
                $row['photo_url'] = $photo;
            }
            [, $no, $token] = $apps->create((int) $school['id'], $row, 'parent', null, $ip);
        } catch (RuntimeException $e) {
            $errs = json_decode($e->getMessage(), true);

            return is_array($errs) ? redirect()->back()->withInput()->with('errors', $errs) : redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('s/' . $school['slug'] . '/apply/' . $token))->with('submitted', $no);
    }

    /** The parent's private link: what they sent, its status, and print */
    public function view(string $slug, string $token)
    {
        $school = $this->school($slug);
        if (! $school || ! preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $this->response->setStatusCode(404)->setBody(view('school/login_notfound', ['slug' => $slug]));
        }
        $ap = db_connect()->query('SELECT ap.*, c.name class_name, a.label session_label, NULL student_admission_no FROM admission_applications ap
            LEFT JOIN classes c ON c.id = ap.seeking_class_id LEFT JOIN academic_sessions a ON a.id = ap.session_id WHERE ap.school_id = ? AND ap.token = ?', [$school['id'], $token])->getRowArray();
        if (! $ap) {
            return $this->response->setStatusCode(404)->setBody(view('school/login_notfound', ['slug' => $slug]));
        }

        return view('school/application_print', ['school' => $school, 'ap' => $ap, 'back' => site_url('s/' . $school['slug']), 'public' => true, 'submitted' => session('submitted')]);
    }
}
