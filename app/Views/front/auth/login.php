<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<div class="login-wrap">
  <h1>로그인</h1>

  <div class="guest-section">
    <p class="guest-label">데모 계정으로 빠르게 시작</p>
    <div class="guest-buttons">
      <form method="post" action="<?= base_url('guest-login') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="user">
        <button type="submit" class="btn-guest btn-guest--user">👤 일반 사용자로 시작</button>
      </form>
      <form method="post" action="<?= base_url('guest-login') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="admin">
        <button type="submit" class="btn-guest btn-guest--admin">⚙️ 관리자로 시작</button>
      </form>
    </div>
  </div>

  <div class="divider"><span>또는 직접 입력</span></div>

  <?php if (! empty($error)): ?>
    <p class="alert alert--error"><?= esc($error) ?></p>
  <?php endif; ?>

  <form method="post" action="<?= base_url('login') ?>">
    <?= csrf_field() ?>
    <label>이메일<input type="email" name="email" placeholder="admin@demo.com"></label>
    <label>비밀번호<input type="password" name="password" placeholder="password"></label>
    <button type="submit" class="btn-submit">로그인</button>
  </form>
</div>

<?= $this->endSection() ?>
