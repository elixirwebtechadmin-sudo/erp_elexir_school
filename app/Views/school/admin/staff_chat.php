<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?= view('school/chat/_chat', ['chatBase' => $base . '/staff-chat', 'chatAdmin' => true, 'chatMe' => $me['id'], 'chatOpen' => $open, 'chatManage' => $base . '/staff-chat/groups', 'chatLog' => $base . '/staff-chat/log']) ?>
<?= $this->endSection() ?>
