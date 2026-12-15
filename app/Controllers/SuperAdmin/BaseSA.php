<?php

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Libraries\Billing;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Shared base for every super admin page.
 */
abstract class BaseSA extends BaseController
{
    protected BaseConnection $db;
    protected Billing $billing;
    protected array $me;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['sa', 'form', 'url']);

        $this->db      = db_connect();
        $this->billing = new Billing($this->db);
        $this->me      = session('sa_user') ?? [];

        // Receipts are created automatically: at most once a day on the first page load
        // (a daily cron running `php spark receipts:generate` does the same).
        $today = date('Y-m-d');
        if (cache('receipts_generated_on') !== $today) {
            $this->billing->generate();
            (new \App\Libraries\ServiceBilling($this->db))->generate();   // extra-service subscriptions due today
            cache()->save('receipts_generated_on', $today, DAY);
        }
        \App\Libraries\ActivityLog::purgeDaily();   // keep 30 days of activity
    }

    /** Stop with a message when the role may not do this. */
    protected function guard(string $module, string $action): ?RedirectResponse
    {
        if (can($module, $action)) {
            return null;
        }

        return redirect()->back()->with('error', 'Your role (' . $this->me['role_name'] . ') cannot ' . $action . ' ' . $module . '.');
    }

    protected function render(string $view, array $data = []): string
    {
        return view('sa/' . $view, $data + ['me' => $this->me, 'navCounts' => $this->navCounts()]);
    }

    protected function back(string $type, string $message): RedirectResponse
    {
        return redirect()->back()->with($type, $message);
    }

    /** Badges in the sidebar */
    protected function navCounts(): array
    {
        $leads = $this->db->table('leads')->where('follow_up_on <=', date('Y-m-d'))->whereNotIn('stage', ['Won', 'Lost']);
        if (! is_super()) {
            $leads->where('owner_id', $this->me['id']);
        }

        return [
            'schools'  => $this->db->table('schools')->countAllResults(),
            'receipts' => $this->db->table('subscription_receipts')->where('paid_on', null)->where('due_on <', date('Y-m-d'))->countAllResults(),
            'services' => $this->db->table('service_bills')->where('paid_on', null)->where('cancelled_at', null)->where('due_on <', date('Y-m-d'))->countAllResults(),
            'leads'    => $leads->countAllResults(),
        ];
    }

    protected function log(int $schoolId, string $note): void
    {
        $this->db->table('school_history')->insert(['school_id' => $schoolId, 'note' => $note, 'created_by' => $this->me['id'] ?? null]);
    }

    /** Lists for selects */
    protected function packages(bool $activeOnly = true): array
    {
        $b = $this->db->table('packages')->orderBy('pricing_type')->orderBy('id');
        if ($activeOnly) {
            $b->where('is_active', 1);
        }

        return $b->get()->getResultArray();
    }

    protected function sessionsList(): array
    {
        return $this->db->table('academic_sessions')->orderBy('start_year', 'DESC')->get()->getResultArray();
    }
}
