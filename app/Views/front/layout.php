<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? '공동구매') ?> — Group Buy Demo</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/front.css') ?>">
</head>
<body>
<header class="site-header">
  <a href="<?= base_url('groupbuy') ?>" class="logo">공동구매 데모</a>
  <nav>
    <?php if (session()->get('user_id')): ?>
      <span class="nav-user"><?= esc(session()->get('name')) ?>님</span>
      <a href="<?= base_url('logout') ?>">로그아웃</a>
    <?php else: ?>
      <a href="<?= base_url('login') ?>">로그인</a>
    <?php endif; ?>
    <?php if (session()->get('role') === 'admin'): ?>
      <a href="<?= base_url('admin/groupbuy') ?>" class="nav-admin">관리자</a>
    <?php endif; ?>
  </nav>
</header>

<main class="container">
  <?php if ($msg = session()->getFlashdata('success')): ?>
    <div class="alert alert--success"><?= esc($msg) ?></div>
  <?php endif; ?>
  <?php if ($msg = session()->getFlashdata('error')): ?>
    <div class="alert alert--error"><?= esc($msg) ?></div>
  <?php endif; ?>

  <?= $this->renderSection('content') ?>
</main>
</body>
</html>
