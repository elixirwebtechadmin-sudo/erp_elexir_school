<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>School not found · <?= esc(\App\Libraries\Company::get()['name']) ?></title>
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/login.css') ?>">
</head>
<body>
<div class="auth"><section class="auth-form" style="grid-column:1/-1;min-height:100vh"><div class="auth-box" style="text-align:center;align-items:center">
  <span style="width:72px;height:72px;border-radius:22px;background:var(--c-red-s);color:var(--c-red);display:grid;place-items:center;font-size:30px;font-weight:800">?</span>
  <h2>School not found</h2>
  <p>We couldn’t find a school at “<?= esc($slug) ?>”. Check the link your school shared, or search for your school.</p>
  <a class="btn btn-brand" href="<?= site_url('/') ?>">Find your school</a>
</div></section></div>
</body>
</html>
