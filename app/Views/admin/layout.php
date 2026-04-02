<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? '관리자') ?> — Group Buy Admin</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar">
    <div class="sidebar-logo">Admin</div>
    <nav class="sidebar-nav">
      <a href="<?= base_url('admin/groupbuy') ?>">공구 목록</a>
      <a href="<?= base_url('admin/groupbuy/create') ?>">공구 등록</a>
      <a href="<?= base_url('admin/settings') ?>">설정</a>
      <hr>
      <a href="<?= base_url('groupbuy') ?>">← 프론트</a>
    </nav>
  </aside>
  <main class="admin-main">
    <?php if ($msg = session()->getFlashdata('success')): ?>
      <div class="alert alert--success"><?= esc($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = session()->getFlashdata('error')): ?>
      <div class="alert alert--error"><?= esc($msg) ?></div>
    <?php endif; ?>
    <?= $this->renderSection('content') ?>
  </main>
</div>
</body>
</html>
