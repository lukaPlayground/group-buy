<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<div class="page-header">
  <h1>공동구매 목록</h1>
</div>

<div class="filter-bar">
  <a href="?<?= http_build_query(array_merge($_GET, ['type' => ''])) ?>"   class="<?= $type === '' ? 'active' : '' ?>">전체</a>
  <a href="?<?= http_build_query(array_merge($_GET, ['type' => 's'])) ?>"  class="<?= $type === 's' ? 'active' : '' ?>">싱글</a>
  <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'm'])) ?>"  class="<?= $type === 'm' ? 'active' : '' ?>">멀티</a>
  <span class="divider">|</span>
  <a href="?<?= http_build_query(array_merge($_GET, ['progress' => '03'])) ?>" class="<?= $progress === '03' ? 'active' : '' ?>">진행중</a>
  <a href="?<?= http_build_query(array_merge($_GET, ['progress' => ''])) ?>"   class="<?= $progress === '' ? 'active' : '' ?>">전체 상태</a>
</div>

<div class="basket-grid">
  <?php foreach ($baskets as $b):
    $rate  = \App\Models\BasketModel::calcAchievementRate((int) $b['current_qty'], (int) $b['target_qty']);
    $label = \App\Services\GroupBuyService::getProgressLabel($b['progress']);
    $price = $b['diy_price'] ?? $b['goods_price'];
  ?>
    <a class="basket-card" href="<?= base_url('groupbuy/' . $b['code']) ?>">
      <span class="badge badge--<?= $b['progress'] ?>"><?= esc($label) ?></span>
      <h2><?= esc($b['goods_name']) ?></h2>
      <p class="price"><?= number_format($price) ?>원</p>
      <div class="progress-bar">
        <div class="progress-bar__fill" style="width:<?= $rate ?>%"></div>
      </div>
      <p class="stats"><?= $b['current_qty'] ?>명 신청 / 목표 <?= $b['target_qty'] ?>명 (<?= $rate ?>%)</p>
      <p class="deadline">마감: <?= date('Y-m-d', strtotime($b['end_at'])) ?></p>
    </a>
  <?php endforeach; ?>

  <?php if (empty($baskets)): ?>
    <p class="empty">해당하는 공구가 없습니다.</p>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
