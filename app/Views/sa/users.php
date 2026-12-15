<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php $labels = ['overview' => 'Overview', 'schools' => 'Schools', 'sessions' => 'Sessions', 'receipts' => 'Receipts', 'students' => 'Students', 'packages' => 'Packages', 'leads' => 'Leads', 'modules' => 'Module types', 'users' => 'Users & Roles']; ?>
<section class="page-head">
  <div><h1>Users &amp; roles</h1><p>The Elexirweb team: super admin, accounts, BDE, telecaller and support. School admins are created when a school is added.</p></div>
  <div class="page-actions"><?php if (can('users', 'create')): ?><button class="btn btn-brand" data-open="userModal"><?= ic('plus') ?>Add team member</button><?php endif ?></div>
</section>

<section class="card blue" style="--ewt-dt-min:760px">
  <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>Platform team<small><?= count($users) ?> users</small></h2></div>
  <div id="uTable"></div>
</section>

<section class="card orange">
  <div class="card-head"><span class="hic"><?= ic('shield') ?></span><h2>Role permissions<small><?= is_super() ? 'Tick what each role can do. Changes apply within 5 minutes.' : 'Only a super admin can change these.' ?></small></h2></div>
  <?php foreach ($roles as $role): if ($role['role_key'] === 'super_admin') continue; ?>
    <form method="post" action="<?= site_url('super-admin/users/roles/' . $role['id']) ?>" style="display:flex;flex-direction:column;gap:10px;padding-bottom:16px;border-bottom:1px solid var(--line)">
      <?= csrf_field() ?>
      <b><span class="pill <?= role_color($role['role_key']) ?>"><?= esc($role['name']) ?></span></b>
      <div class="table-wrap"><table class="simple-table"><thead><tr><th>Module</th><th>View</th><th>Create</th><th>Edit</th><th>Delete</th></tr></thead><tbody>
        <?php foreach ($modules as $m): $p = $perms[$role['id']][$m] ?? []; ?>
          <tr><td><?= $labels[$m] ?? $m ?></td>
            <?php foreach (['view', 'create', 'edit', 'delete'] as $a): ?>
              <td><input type="checkbox" name="perm[<?= $m ?>][<?= $a ?>]" value="1" <?= ! empty($p['can_' . $a]) ? 'checked' : '' ?> <?= is_super() ? '' : 'disabled' ?> aria-label="<?= esc($role['name'] . ' ' . $a . ' ' . ($labels[$m] ?? $m), 'attr') ?>" style="width:18px;height:18px;min-height:0;accent-color:#7A4F00"></td>
            <?php endforeach ?></tr>
        <?php endforeach ?>
      </tbody></table></div>
      <?php if (is_super()): ?><button class="btn btn-ghost btn-sm" type="submit" style="align-self:flex-start">Save <?= esc($role['name']) ?> permissions</button><?php endif ?>
    </form>
  <?php endforeach ?>
  <div class="note blue"><span><b>Super Admin</b> always has full access. Leads: roles without <i>delete</i> on Leads only see their own leads.</span></div>
</section>

<section class="card green" style="--ewt-dt-min:640px">
  <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>School admins<small>Level 2: created with each school</small></h2></div>
  <div id="saTable"></div>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php $roleOpts = static function ($sel = null) use ($roles) { $o = ''; foreach ($roles as $r) { if ($r['role_key'] === 'super_admin' && ! is_super()) continue; $o .= '<option value="' . $r['id'] . '"' . ((int) $sel === (int) $r['id'] ? ' selected' : '') . '>' . esc($r['name']) . '</option>'; } return $o; }; ?>
<?php if (can('users', 'create')): ?>
<div class="modal" id="userModal" role="dialog" aria-modal="true" aria-labelledby="umTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/users') ?>">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="umTitle">Add team member</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="uName">Name</label><input id="uName" name="name" required maxlength="120" value="<?= esc(old('name') ?? '') ?>"></div>
      <div class="field"><label for="uRole">Role</label><select id="uRole" name="role_id"><?= $roleOpts(old('role_id')) ?></select></div>
      <div class="field"><label for="uEmail">Email (sign-in)</label><input id="uEmail" name="email" type="email" required value="<?= esc(old('email') ?? '') ?>"></div>
      <div class="field"><label for="uPhone">Phone</label><input id="uPhone" name="phone" type="tel" maxlength="20" value="<?= esc(old('phone') ?? '') ?>"></div>
      <div class="field full"><label for="uPw">Temporary password (8+ characters)</label><input id="uPw" name="password" type="text" minlength="8" required autocomplete="new-password"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Add</button></div>
  </form>
</div>
<?php endif ?>
<?php if (can('users', 'edit')): ?>
<div class="modal" id="editModal" role="dialog" aria-modal="true" aria-labelledby="emTitle">
  <form class="sheet" method="post" id="editForm" action="">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="emTitle">Edit team member</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="eName">Name</label><input id="eName" name="name" required maxlength="120"></div>
      <div class="field"><label for="eRole">Role</label><select id="eRole" name="role_id"><?= $roleOpts() ?></select></div>
      <div class="field"><label for="ePhone">Phone</label><input id="ePhone" name="phone" type="tel" maxlength="20"></div>
      <div class="field"><label for="ePw">New password <small class="muted">(leave empty to keep)</small></label><input id="ePw" name="password" type="text" minlength="8" autocomplete="new-password"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<form method="post" id="statusForm" action="" hidden><?= csrf_field() ?></form>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= view('sa/_admin_reset') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode(site_url('super-admin/users/')) ?>, me = <?= (int) $me['id'] ?>, canE = <?= can('users', 'edit') ? 'true' : 'false' ?>;
  var rc = { super_admin: 'orange', accounts: 'green', bde: 'blue', telecaller: 'purple', support: 'red' };
  var dt = new U.DataTable('#uTable', { title: 'Platform team', filename: 'platform-users', pageSize: 10, data: <?= json_encode($users, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    columns: [
      { key: 'name', label: 'Name', primary: true, searchText: function (r) { return r.name + ' ' + r.email + ' ' + r.role; }, render: function (r) { return '<b>' + esc(r.name) + (r.id == me ? ' <span class="small muted">(you)</span>' : '') + '</b><div class="small muted">' + esc(r.email) + '</div>'; } },
      { key: 'role', label: 'Role', render: function (r) { return '<span class="pill ' + (rc[r.role_key] || 'blue') + '">' + esc(r.role) + '</span>'; } },
      { key: 'phone', label: 'Phone', hideOnMobile: true, render: function (r) { return r.phone ? esc(r.phone) : '<span class="muted">—</span>'; } },
      { key: 'last_login_at', label: 'Last sign-in', type: 'date', hideOnMobile: true, render: function (r) { return r.last_login_at ? new Date(r.last_login_at.replace(' ', 'T')).toLocaleString('en-IN', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '<span class="muted">Never</span>'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + (r.status === 'Active' ? 'green' : 'red') + '">' + r.status + '</span>'; } },
      { label: '', actions: true, sortable: false, export: false, render: function (r) {
        if (!canE) return '';
        return '<div class="row-actions"><button class="act" data-action="edit" aria-label="Edit ' + esc(r.name) + '" title="Edit">' + SAI.ic('edit', 'width:16px;height:16px') + '</button>' +
          (r.id == me ? '' : '<button class="act" data-action="status" aria-label="' + (r.status === 'Active' ? 'Deactivate ' : 'Activate ') + esc(r.name) + '" title="' + (r.status === 'Active' ? 'Deactivate' : 'Activate') + '" style="color:var(--c-' + (r.status === 'Active' ? 'red' : 'green') + ')">' + SAI.ic(r.status === 'Active' ? 'lock' : 'check', 'width:16px;height:16px') + '</button>') + '</div>'; } }
    ] });
  var canReset = <?= can('schools', 'edit') ? 'true' : 'false' ?>;
  var saDt = new U.DataTable('#saTable', { title: 'School admins', filename: 'school-admins', pageSize: 10, server: { url: <?= json_encode(site_url('super-admin/users/school-admins')) ?> },
    columns: [
      { key: 'name', label: 'Name', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc(r.email || r.username || '') + '</div>'; } },
      { key: 'school', label: 'School', render: function (r) { return '<a class="linkbtn" href="' + <?= json_encode(site_url('super-admin/schools/')) ?> + r.school_id + '">' + esc(r.school) + '</a>'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + (r.status === 'Active' ? 'green' : 'red') + '">' + r.status + '</span>'; } },
      { key: 'last_login_at', label: 'Last sign-in', render: function (r) { return r.last_login_at ? new Date(r.last_login_at.replace(' ', 'T')).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : '<span class="muted">Never</span>'; } },
      { label: '', actions: true, sortable: false, export: false, render: function (r) { return canReset ? '<div class="row-actions"><button class="act" data-action="reset" title="Reset password" aria-label="Reset password of ' + esc(r.name) + '">' + SAI.ic('key', 'width:16px;height:16px') + '</button></div>' : ''; } }
    ] });
  saDt.on('action', function (e) { if (e.action === 'reset') saResetAdmin({ school_id: e.row.school_id, id: e.row.id, name: e.row.name, login: e.row.email || e.row.username, status: e.row.status, school: e.row.school }); });
  window.saAfterReset = function () { saDt.reload(); };
  dt.on('action', function (e) {
    var r = e.row;
    if (e.action === 'edit') {
      document.getElementById('editForm').action = base + r.id;
      document.getElementById('eName').value = r.name; document.getElementById('ePhone').value = r.phone || ''; document.getElementById('eRole').value = r.role_id; document.getElementById('ePw').value = '';
      openModal('editModal');
    }
    if (e.action === 'status') {
      var off = r.status === 'Active';
      U.confirm({ title: (off ? 'Deactivate ' : 'Activate ') + r.name + '?', text: off ? 'They are signed out and can’t sign in until activated again.' : 'They can sign in again.', danger: off, confirmText: off ? 'Deactivate' : 'Activate' })
        .then(function (ok) { if (ok) { var f = document.getElementById('statusForm'); f.action = base + r.id + '/status'; f.submit(); } });
    }
  });
})();
</script>
<?= $this->endSection() ?>
