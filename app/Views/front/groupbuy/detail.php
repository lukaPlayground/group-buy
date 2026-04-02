<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('groupbuy') ?>" class="back-link">← 목록</a>

<div class="detail-wrap">
  <span class="badge badge--<?= $basket['progress'] ?>"><?= esc($progressLabel) ?></span>
  <h1><?= esc($basket['goods_name']) ?></h1>

  <div class="price-box">
    <?php if ($basket['diy_price'] && $basket['diy_price'] < $basket['goods_price']): ?>
      <span class="price-original"><?= number_format($basket['goods_price']) ?>원</span>
    <?php endif; ?>
    <span class="price-diy"><?= number_format($basket['diy_price'] ?? $basket['goods_price']) ?>원</span>
  </div>

  <div class="progress-bar">
    <div class="progress-bar__fill" style="width:<?= $achievementRate ?>%"></div>
  </div>
  <p class="stats">
    <?= $basket['current_qty'] ?>명 신청 · 목표 <?= $basket['target_qty'] ?>명 · 달성률 <?= $achievementRate ?>%
  </p>
  <p class="deadline">마감: <?= $basket['end_at'] ?></p>

  <div class="action-area">
    <?php if ($basket['progress'] === '03'): ?>
      <?php if ($myApply): ?>
        <form method="post" action="<?= base_url("groupbuy/{$basket['code']}/cancel") ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--cancel">신청 취소</button>
        </form>
        <p class="apply-status">현재 신청 중입니다.</p>
      <?php elseif (session()->get('user_id')): ?>
        <form method="post" action="<?= base_url("groupbuy/{$basket['code']}/apply") ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--apply">신청하기</button>
        </form>
      <?php else: ?>
        <a href="<?= base_url('login') ?>" class="btn btn--apply">로그인 후 신청</a>
      <?php endif; ?>
    <?php else: ?>
      <p class="status-msg">현재 신청할 수 없는 상태입니다. (<?= esc($progressLabel) ?>)</p>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
