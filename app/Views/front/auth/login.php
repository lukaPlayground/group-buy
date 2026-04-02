<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<div class="login-wrap">
  <h1>로그인</h1>
  <?php if (! empty($error)): ?>
    <p class="alert alert--error"><?= esc($error) ?></p>
  <?php endif; ?>
  <form method="post" action="<?= base_url('login') ?>">
    <?= csrf_field() ?>
    <label>이메일<input type="email" name="email" required placeholder="admin@demo.com"></label>
    <label>비밀번호<input type="password" name="password" required placeholder="password"></label>
    <button type="submit">로그인</button>
  </form>
  <p class="hint">데모 계정: admin@demo.com 또는 user1@demo.com · 비밀번호: password</p>
</div>

<?= $this->endSection() ?>
