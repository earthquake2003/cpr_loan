<?php
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM cpr_loans WHERE id = ?");
$st->execute([$id]);
$l = $st->fetch();
if (!$l || !in_array((int)$l['status'], [1, 4], true)) {
    echo '<div class="alert alert-warning">ไม่พบรายการ หรือรายการนี้ไม่อยู่ในสถานะรับคืน <a href="index.php?page=loans">กลับ</a></div>'; return;
}
$rows = [];
if ((int)$l['status'] === 4) {
    $r = $pdo->prepare("SELECT * FROM cpr_return_items WHERE loan_id = ? AND is_confirmed = 0"); $r->execute([$id]);
    $rows = array_map(static function ($x) {
        return [
            'name' => $x['item_name'],
            'qty' => $x['qty'],
            'max' => $x['qty'],
            'cond' => (int)$x['item_cond'],
            'detail' => $x['detail'],
            'readonly' => true,
        ];
    }, $r->fetchAll());
}
if (!$rows && (int)$l['status'] === 4) {
    echo '<div class="alert alert-warning">ไม่พบรายการแจ้งคืนที่รอยืนยัน <a href="index.php?page=loan_view&id=' . $id . '">กลับไปดูใบยืม</a></div>';
    return;
}
if (!$rows) {
    $items = $pdo->prepare("SELECT * FROM cpr_loan_items WHERE loan_id = ?"); $items->execute([$id]);
    $rows = default_return_rows($l, $items->fetchAll(), cpr_loan_manikin_names($pdo, $id, true));
}
$remainingCpr = max(0, (int)$l['cpr_qty'] - (int)$l['returned_cpr_qty']);
$remainingItemsSt = $pdo->prepare("SELECT COALESCE(SUM(GREATEST(qty - returned_qty, 0)), 0) FROM cpr_loan_items WHERE loan_id = ?");
$remainingItemsSt->execute([$id]);
$remainingItems = (int)$remainingItemsSt->fetchColumn();
$pendingReturnQty = pending_return_quantities($pdo, $id);
?>
<a href="index.php?page=loan_view&id=<?= $id ?>" class="small text-muted"><i class="bi bi-arrow-left"></i> กลับ</a>
<h3 class="mb-1 mt-3">รับคืนอุปกรณ์</h3>
<div class="d-inline-block mw-100 bg-light border-start border-4 border-danger rounded-3 px-3 py-2 mb-2">
  <div class="small text-muted">หน่วยงาน</div>
  <div class="fw-semibold fs-5 text-break"><?= h($l['department']) ?></div>
</div>
<p class="text-muted"><?= h($l['borrower_name']) ?> · กำหนดคืน <?= thdate($l['due_date']) ?></p>
<?php if ((int)$l['status'] === 4): ?>
<p class="small text-muted">ผู้ยืมแจ้งคืนแล้ว ตรวจสภาพอุปกรณ์ก่อนยืนยันรับคืน</p>
<?php else: ?>
<p class="small text-muted">บันทึกการรับคืนโดยเจ้าหน้าที่ ตรวจสภาพอุปกรณ์ก่อนยืนยัน</p>
<?php endif; ?>
<?php if ($remainingCpr > 0 || $remainingItems > 0): ?>
<div class="alert alert-warning small">บันทึกเฉพาะจำนวนที่รับคืนจริง และใส่ 0 ในรายการที่ยังไม่คืน หากคืนไม่ครบ ใบยืมจะยังเปิดอยู่และแจ้งจำนวนที่ค้างไว้</div>
<?php endif; ?>
<?php if ((int)$l['status'] === 4 && ($pendingReturnQty['cpr'] < $remainingCpr || $pendingReturnQty['items'] < $remainingItems)): ?>
<div class="alert alert-info small">ผู้ยืมแจ้งคืนมาไม่ครบ หลังยืนยันจะยังค้างหุ่น CPR <?= max(0, $remainingCpr - $pendingReturnQty['cpr']) ?> ตัว และอุปกรณ์เพิ่มเติม <?= max(0, $remainingItems - $pendingReturnQty['items']) ?> ชิ้น</div>
<?php endif; ?>
<form method="post" action="index.php?page=return_save" class="card card-body p-4" style="max-width:900px">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="form-floating">
      <input type="date" name="return_date" id="rd" class="form-control" value="<?= h($l['return_date'] ?: date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" required><label for="rd">วันที่คืนอุปกรณ์</label></div></div>
    <div class="col-md-8"><div class="form-floating">
      <input name="returner_name" id="rn" class="form-control" placeholder="ผู้ส่งคืน" value="<?= h($l['returner_name'] ?: $l['borrower_name']) ?>" required><label for="rn">ชื่อ-นามสกุล ผู้ส่งคืน</label></div></div>
  </div>
  <div class="form-section-title"><i class="bi bi-clipboard2-check text-brand"></i> ตรวจสอบสภาพอุปกรณ์ ณ วันที่คืน</div>
  <div class="row g-2 text-muted small fw-semibold d-none d-md-flex mb-1">
    <div class="col-md-4">รายการ</div><div class="col-md-2">จำนวนที่คืน</div><div class="col-md-2">สภาพ</div><div class="col-md-4">รายละเอียด</div>
  </div>
  <?php return_rows($rows); ?>
  <div class="mt-3"><label class="form-label small text-muted">ผู้รับคืน (เจ้าหน้าที่)</label>
    <input class="form-control" value="<?= h(current_user()) ?>" readonly style="max-width:360px"></div>
  <div class="d-flex gap-2 justify-content-end mt-3">
    <a class="btn btn-light" href="index.php?page=loan_view&id=<?= $id ?>">ยกเลิก</a>
    <button class="btn btn-success px-4"><i class="bi bi-check2-circle"></i> ยืนยันรับคืน</button>
  </div>
</form>
