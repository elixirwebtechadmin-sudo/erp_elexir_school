<?php

namespace App\Controllers\Staff;

use App\Controllers\School\MyPeriods;
use App\Libraries\Permissions;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Teacher portal: class diary. Same as the office panel's "My Periods", but always the teacher's own periods
 * (their timetable periods and the ones they cover as a substitute), never someone else's.
 */
class Diary extends MyPeriods
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        Permissions::$current  = [];     // a teacher here: no office rights, whatever this request
        Permissions::$sections = null;   // their own periods are theirs whatever the class
        \App\Libraries\SchoolService::$own = null;
        $this->session = $this->schoolSession;   // the school's session
    }

    protected function who(): int
    {
        return (int) $this->me['id'];
    }

    protected function officeCan(array $row): bool
    {
        return false;
    }

    public function page(string $slug)
    {
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($this->school['brand_color'] ?? '')) ? $this->school['brand_color'] : '#7A4F00';

        return view('school/staff/diary', ['school' => $this->school, 'me' => $this->me, 'color' => $color, 'base' => site_url('s/' . $this->school['slug'] . '/staff'),
            'date' => $this->date($this->request->getGet('date')), 'tab' => $this->request->getGet('tab') === 'calendar' ? 'calendar' : 'day']);
    }
}
