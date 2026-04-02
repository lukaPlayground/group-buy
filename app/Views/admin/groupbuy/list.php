<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<div class="page-header">
  <h1>공구 목록</h1>
  <a href="<?= base_url('admin/groupbuy/create') ?>" class="btn btn--primary">+ 공구 등록</a>
</div>

<table class="data-table">
  <thead>
    <tr>
      <th>코드</th><th>상품</th><th>유형</th><th>진행상태</th>
      <th>신청/목표</th><th>달성률</th><th>마감일</th><th>관리</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($baskets as $b):
      $rate = \App\Models\BasketModel::calcAchievementRate((int) $b['current_qty'], (int) $b['target_qty']);
    ?>
      <tr>
        <td><?= esc($b['code']) ?></td>
        <td><?= esc($b['goods_name']) ?></td>
        <td><?= $b['type'] === 's' ? '싱글' : '멀티' ?></td>
        <td><span class="badge badge--<?= $b['progress'] ?>"><?= esc(\App\Services\GroupBuyService::getProgressLabel($b['progress'])) ?></span></td>
        <td><?= $b['current_qty'] ?> / <?= $b['target_qty'] ?></td>
        <td><?= $rate ?>%</td>
        <td><?= date('Y-m-d', strtotime($b['end_at'])) ?></td>
        <td class="td-actions">
          <a href="<?= base_url('admin/groupbuy/' . $b['code']) ?>">상세</a>
          <a href="<?= base_url('admin/groupbuy/' . $b['code'] . '/applies') ?>">신청자</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?= $this->endSection() ?>
