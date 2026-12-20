<?php

namespace App\Controllers\Family;

use App\Libraries\ActivityFees;
use RuntimeException;

/** Parent / student panel: optional activities for the child – details, fee, pay by UPI, status and receipt no. */
class Activities extends BaseFamily
{
    private function lib(): ActivityFees
    {
        return new ActivityFees($this->db, $this->school);
    }

    public function index(string $slug)
    {
        $acts = [];
        $lib  = $this->lib();
        if ($this->enrollment) {
            foreach ($lib->forStudent($this->enrollment, true) as $a) {
                $a['upi'] = $a['parent_pay'] ? $lib->upiLink((float) $a['fee'], $a['name'] . ' ' . $this->child['name']) : null;
                $acts[] = $a;
            }
        }

        return $this->render('activities', ['title' => 'Activities', 'page' => 'activities', 'acts' => $acts]);
    }

    public function pay(string $slug, string $id)
    {
        if (! $this->enrollment) {
            return $this->response->setJSON(['error' => 'Your child is not enrolled this session.', 'csrf' => csrf_hash()]);
        }
        try {
            $this->lib()->parentSubmit($this->enrollment, (int) $id, (string) $this->request->getPost('utr'), $this->request->getFile('proof'), (int) $this->me['id']);
        } catch (RuntimeException $ex) {
            return $this->response->setJSON(['error' => $ex->getMessage(), 'csrf' => csrf_hash()]);
        }

        return $this->response->setJSON(['ok' => true, 'message' => 'Thank you! The school will check your payment and the receipt will show here.', 'csrf' => csrf_hash()]);
    }
}
