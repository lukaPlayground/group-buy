<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('admin/groupbuy/' . $basket['code']) ?>" class="back-link">← 상세</a>
<h1><?= esc($basket['goods_name']) ?> — 신청자 목록</h1>
<p class="meta">총 <?= count($applies) ?>명 신청</p>

<table class="data-table">
  <thead>
    <tr>
      <th>#</th><th>이름</th><th>이메일</th>
      <th>신청상태</th><th>결제상태</th><th>주문번호(TID)</th><th>신청일</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $applyStatus = ['01' => '신청완료', '02' => '신청취소'];
    $payStatus   = ['01' => '미결제', '02' => '결제완료', '03' => '결제실패', '04' => '결제취소'];
    foreach ($applies as $a): ?>
      <tr>
        <td><?= $a['reg_no'] ?></td>
        <td><?= esc($a['mem_name']) ?></td>
        <td><?= esc($a['email']) ?></td>
        <td><?= $applyStatus[$a['status']] ?? '-' ?></td>
        <td><?= $payStatus[$a['pay_status']] ?? '-' ?></td>
        <td><?= esc($a['order_no'] ?? '-') ?></td>
        <td><?= $a['applied_at'] ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?= $this->endSection() ?>
