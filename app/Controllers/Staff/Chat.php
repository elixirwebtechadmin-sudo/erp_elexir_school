<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Controllers\Concerns\ChatEndpoints;
use App\Libraries\StaffChat;

/** Staff Chat in the staff portal: the groups this teacher belongs to */
class Chat extends BaseController
{
    use ChatEndpoints;

    private ?StaffChat $c = null;

    protected function chat(): StaffChat
    {
        $me = session('school_user');

        return $this->c ??= new StaffChat(db_connect(), (int) $me['school_id'], $me);
    }

    protected function reply(array $data)
    {
        return $this->response->setJSON($data + ['csrf' => csrf_hash()]);
    }

    public function index(string $slug)
    {
        $me     = session('school_user');
        $school = db_connect()->table('schools')->where('id', $me['school_id'])->get()->getRowArray();
        $this->chat()->sync();

        return view('school/staff/chat', ['school' => $school, 'me' => $me, 'base' => site_url('s/' . $school['slug'] . '/staff'), 'open' => (int) $this->request->getGet('g')]);
    }

    /** Unread count for the badge on the staff home page */
    public function unread(string $slug)
    {
        $c = $this->chat();
        session()->close();

        return $this->response->setJSON(['unread' => $c->unreadTotal()]);
    }
}
