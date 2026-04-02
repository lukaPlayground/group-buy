<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('admin/groupbuy') ?>" class="back-link">← 목록</a>
<h1><?= esc($basket['goods_name']) ?></h1>
<p class="meta">코드: <?= esc($basket['code']) ?> | 유형: <?= $basket['type'] === 's' ? '싱글' : '멀티' ?></p>

<div class="detail-grid">
  <div><strong>진행상태</strong><span class="badge badge--<?= $basket['progress'] ?>"><?= esc($progressLabel) ?></span></div>
  <div><strong>목표 수량</strong><?= number_format($basket['target_qty']) ?>명</div>
  <div><strong>현재 신청</strong><?= number_format($basket['current_qty']) ?>명</div>
  <div><strong>달성률</strong><?= \App\Models\BasketModel::calcAchievementRate((int)$basket['current_qty'], (int)$basket['target_qty']) ?>%</div>
  <div><strong>상품 원가</strong><?= number_format($basket['goods_price']) ?>원</div>
  <div><strong>공구가</strong><?= $basket['diy_price'] ? number_format($basket['diy_price']) . '원' : '(원가 사용)' ?></div>
  <div><strong>마감일시</strong><?= $basket['end_at'] ?></div>
  <div><strong>등록일</strong><?= $basket['created_at'] ?></div>
</div>

<div class="action-section">
  <h2>상태 전환</h2>
  <?php if ($basket['progress'] === '01'): ?>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/progress') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="progress" value="03">
      <button class="btn btn--primary">▶ 공구 시작 (→ 진행중)</button>
    </form>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/progress') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="progress" value="02">
      <button class="btn btn--danger">✕ 시작 전 취소</button>
    </form>
  <?php elseif ($basket['progress'] === '03'): ?>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/progress') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="progress" value="04">
      <button class="btn btn--danger">✕ 강제 취소</button>
    </form>
  <?php elseif ($basket['progress'] === '07'): ?>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/payment') ?>">
      <?= csrf_field() ?>
      <button class="btn btn--primary">💳 결제 처리 (NicePayMock)</button>
    </form>
  <?php else: ?>
    <p class="text-muted">현재 상태에서 가능한 전환이 없습니다.</p>
  <?php endif; ?>
</div>

<div class="action-section">
  <a href="<?= base_url('admin/groupbuy/' . $basket['code'] . '/applies') ?>" class="btn btn--secondary">신청자 목록 →</a>
</div>

<?= $this->endSection() ?>
