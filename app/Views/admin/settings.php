<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<div class="page-header">
  <h1>전역 설정</h1>
</div>

<form method="post" action="<?= base_url('admin/settings') ?>" class="admin-form">
  <?= csrf_field() ?>

  <label>공구가 최대 할인율 (%)
    <input type="number" name="cost_rate_max" value="<?= $settings['cost_rate_max'] ?>" min="1" max="100" required>
    <span class="field-hint">공구 등록 시 diy_price의 할인율이 이 값을 초과하면 등록이 거부됩니다.</span>
  </label>

  <div class="form-actions">
    <button type="submit" class="btn btn--primary">저장</button>
  </div>
</form>

<?= $this->endSection() ?>
