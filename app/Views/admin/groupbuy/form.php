<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<div class="page-header">
  <h1>공구 등록</h1>
</div>

<form method="post" action="<?= base_url('admin/groupbuy/create') ?>" class="admin-form">
  <?= csrf_field() ?>

  <label>상품
    <select name="goods_no" required>
      <?php foreach ($goods as $g): ?>
        <option value="<?= $g['no'] ?>"><?= esc($g['name']) ?> (<?= number_format($g['price']) ?>원)</option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>유형
    <select name="type">
      <option value="s">싱글 (단일 상품)</option>
      <option value="m">멀티 (묶음 상품)</option>
    </select>
  </label>

  <label>목표 수량 (명)
    <input type="number" name="target_qty" min="1" required placeholder="예: 50">
  </label>

  <label>공구가 (선택 — 비우면 상품 원가 사용)
    <input type="number" name="diy_price" min="0" placeholder="예: 24000">
  </label>

  <label>마감일시
    <input type="datetime-local" name="end_at" required>
  </label>

  <label>혜택 유형
    <select name="benefit_type">
      <option value="a">관리자 수기 지급</option>
      <option value="p">포인트 자동 지급</option>
      <option value="f">적립금 자동 지급</option>
    </select>
  </label>

  <div class="form-row">
    <label>혜택 값
      <input type="number" name="benefit_value" value="0" min="0">
    </label>
    <label>단위
      <select name="benefit_unit">
        <option value="w">원</option>
        <option value="pe">%</option>
        <option value="po">P</option>
      </select>
    </label>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn--primary">등록</button>
    <a href="<?= base_url('admin/groupbuy') ?>" class="btn btn--secondary">취소</a>
  </div>
</form>

<?= $this->endSection() ?>
