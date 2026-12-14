<?php

namespace App\Controllers\SuperAdmin;

class Leads extends BaseSA
{
    public const STAGES  = ['New', 'Contacted', 'Demo Scheduled', 'Proposal Sent', 'Negotiation', 'Won', 'Lost'];
    public const SOURCES = ['Website', 'Referral', 'Cold call', 'Walk-in', 'Exhibition', 'Social media', 'Other'];

    /** Super admin (and roles allowed to delete leads) see every lead; others see their own. */
    protected function seesAll(): bool
    {
        return is_super() || can('leads', 'delete');
    }

    protected function findLead(int $id): ?array
    {
        $b = $this->db->table('leads')->where('id', $id);
        if (! $this->seesAll()) {
            $b->where('owner_id', $this->me['id']);
        }

        return $b->get()->getRowArray();
    }

    /** Platform users who can be given leads */
    protected function owners(): array
    {
        return $this->db->query('SELECT u.id, u.name, r.name role FROM users u JOIN roles r ON r.id = u.role_id
            LEFT JOIN role_permissions p ON p.role_id = r.id AND p.module = "leads"
            WHERE u.school_id IS NULL AND u.status = "Active" AND (r.role_key = "super_admin" OR p.can_view = 1) ORDER BY u.name')->getResultArray();
    }

    public function index()
    {
        $b = $this->db->table('leads')->select('stage, COUNT(*) n')->groupBy('stage');
        $d = $this->db->table('leads')->where('follow_up_on <=', date('Y-m-d'))->whereNotIn('stage', ['Won', 'Lost']);
        if (! $this->seesAll()) {
            $b->where('owner_id', $this->me['id']);
            $d->where('owner_id', $this->me['id']);
        }

        return $this->render('leads/index', [
            'title' => 'Leads', 'page' => 'leads', 'count' => array_column($b->get()->getResultArray(), 'n', 'stage'), 'dueFU' => $d->countAllResults(),
            'stages' => self::STAGES, 'sources' => self::SOURCES, 'owners' => $this->owners(), 'packages' => $this->packages(), 'seesAll' => $this->seesAll(),
            'openNew' => (bool) $this->request->getGet('new'),
        ]);
    }

    /** JSON / CSV for the leads table (server-side paging) */
    public function list()
    {
        $b = $this->db->table('leads l')->select('l.*, u.name owner, p.name package')
            ->join('users u', 'u.id = l.owner_id')->join('packages p', 'p.id = l.package_id', 'left');
        if (! $this->seesAll()) {
            $b->where('l.owner_id', $this->me['id']);
        }
        $stage = (string) $this->request->getGet('stage');
        if ($stage === '__due') {
            $b->where('l.follow_up_on <=', date('Y-m-d'))->whereNotIn('l.stage', ['Won', 'Lost']);
        } elseif (in_array($stage, self::STAGES, true)) {
            $b->where('l.stage', $stage);
        }

        return \App\Libraries\ServerTable::respond($b, [
            'search'   => ['l.school_name', 'l.contact_name', 'l.city', 'l.phone'],
            'sort'     => ['school_name' => 'l.school_name', 'contact_name' => 'l.contact_name', 'package' => 'p.name', 'owner' => 'u.name', 'follow_up_on' => 'l.follow_up_on', 'stage' => 'l.stage'],
            'default'  => ['l.created_at', 'DESC'],
            'tiebreak' => 'l.id',
            'file'     => 'leads',
            'csv'      => ['School' => 'school_name', 'Contact' => 'contact_name', 'Phone' => 'phone', 'Email' => 'email', 'City' => 'city', 'Students' => 'students',
                'Source' => 'source', 'Interested in' => 'package', 'Owner' => 'owner', 'Stage' => 'stage', 'Follow-up' => 'follow_up_on', 'Created' => 'created_at'],
        ]);
    }

    protected function rules(): array
    {
        return [
            'school_name'  => 'required|max_length[150]', 'contact_name' => 'required|max_length[120]', 'phone' => 'required|max_length[20]',
            'email'        => 'permit_empty|valid_email', 'city' => 'required|max_length[80]', 'students' => 'permit_empty|is_natural',
            'source'       => 'required|in_list[' . implode(',', self::SOURCES) . ']', 'package_id' => 'permit_empty|is_not_unique[packages.id]',
            'follow_up_on' => 'permit_empty|valid_date[Y-m-d]',
        ];
    }

    protected function payload(): array
    {
        $p     = $this->request->getPost();
        $owner = $this->seesAll() && ! empty($p['owner_id']) ? (int) $p['owner_id'] : (int) $this->me['id'];

        return [
            'school_name' => trim($p['school_name']), 'contact_name' => trim($p['contact_name']), 'phone' => trim($p['phone']), 'email' => trim($p['email'] ?? '') ?: null,
            'city' => trim($p['city']), 'students' => ($p['students'] ?? '') === '' ? null : (int) $p['students'], 'source' => $p['source'],
            'package_id' => ($p['package_id'] ?? '') ?: null, 'owner_id' => $owner, 'follow_up_on' => ($p['follow_up_on'] ?? '') ?: null,
        ];
    }

    public function create()
    {
        if ($r = $this->guard('leads', 'create')) {
            return $r;
        }
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload() + ['stage' => 'New'];
        $this->db->table('leads')->insert($data);
        $id = $this->db->insertID();
        $this->db->table('lead_notes')->insert(['lead_id' => $id, 'user_id' => $this->me['id'], 'note' => 'Lead created from ' . strtolower($data['source']) . '.']);

        return redirect()->to(site_url('super-admin/leads/' . $id))->with('success', 'Lead added for ' . $data['school_name'] . '.');
    }

    public function show(int $id)
    {
        $lead = $this->findLead($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Lead not found');
        $notes = $this->db->table('lead_notes n')->select('n.*, u.name by_name')->join('users u', 'u.id = n.user_id')
            ->where('n.lead_id', $id)->orderBy('n.created_at', 'DESC')->orderBy('n.id', 'DESC')->get()->getResultArray();

        return $this->render('leads/show', [
            'title' => $lead['school_name'], 'page' => 'leads', 'lead' => $lead, 'notes' => $notes, 'stages' => self::STAGES, 'sources' => self::SOURCES,
            'owners' => $this->owners(), 'packages' => $this->packages(), 'seesAll' => $this->seesAll(),
            'owner' => $this->db->table('users')->select('name')->where('id', $lead['owner_id'])->get()->getRow()?->name,
        ]);
    }

    public function update(int $id)
    {
        if ($r = $this->guard('leads', 'edit')) {
            return $r;
        }
        $lead = $this->findLead($id);
        if (! $lead) {
            return $this->back('error', 'Lead not found.');
        }
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if ((int) $data['owner_id'] !== (int) $lead['owner_id']) {
            $this->db->table('lead_notes')->insert(['lead_id' => $id, 'user_id' => $this->me['id'], 'note' => 'Lead moved to ' . $this->db->table('users')->select('name')->where('id', $data['owner_id'])->get()->getRow()->name . '.']);
        }
        $this->db->table('leads')->where('id', $id)->update($data);

        return $this->back('success', 'Lead saved.');
    }

    public function stage(int $id)
    {
        if ($r = $this->guard('leads', 'edit')) {
            return $r;
        }
        $lead  = $this->findLead($id);
        $stage = $this->request->getPost('stage');
        if (! $lead || ! in_array($stage, self::STAGES, true)) {
            return $this->back('error', 'Choose a valid stage.');
        }
        $note = trim((string) $this->request->getPost('note'));
        $this->db->table('leads')->where('id', $id)->update(['stage' => $stage] + (in_array($stage, ['Won', 'Lost'], true) ? ['follow_up_on' => null] : []));
        $this->db->table('lead_notes')->insert(['lead_id' => $id, 'user_id' => $this->me['id'], 'note' => 'Stage: ' . $lead['stage'] . ' → ' . $stage . ($note ? '. ' . $note : '')]);

        return $this->back('success', $lead['school_name'] . ' moved to ' . $stage . '.' . ($stage === 'Won' && can('schools', 'create') && ! $lead['school_id'] ? ' Next: onboard it as a school.' : ''));
    }

    public function note(int $id)
    {
        if ($r = $this->guard('leads', 'edit')) {
            return $r;
        }
        $lead = $this->findLead($id);
        $note = trim((string) $this->request->getPost('note'));
        if (! $lead || $note === '') {
            return $this->back('error', 'Write a note first.');
        }
        $this->db->table('lead_notes')->insert(['lead_id' => $id, 'user_id' => $this->me['id'], 'note' => mb_substr($note, 0, 500)]);
        if ($fu = $this->request->getPost('follow_up_on')) {
            $this->db->table('leads')->where('id', $id)->update(['follow_up_on' => $fu]);
        }

        return $this->back('success', 'Note added.');
    }

    public function delete(int $id)
    {
        if ($r = $this->guard('leads', 'delete')) {
            return $r;
        }
        $lead = $this->findLead($id);
        if (! $lead) {
            return $this->back('error', 'Lead not found.');
        }
        $this->db->table('leads')->where('id', $id)->delete();

        return redirect()->to(site_url('super-admin/leads'))->with('success', 'Lead ' . $lead['school_name'] . ' deleted.');
    }
}
