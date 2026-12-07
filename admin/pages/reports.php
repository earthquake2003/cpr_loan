<?php
require_once __DIR__ . '/../includes/report_data.php';

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$from = $_GET['from'] ?? $monthStart;
$to = $_GET['to'] ?? $today;
$dateError = '';
if (!is_string($from) || !is_string($to) || !valid_date($from) || !valid_date($to) || $to < $from) {
    $dateError = 'ช่วงวันที่ไม่ถูกต้อง กรุณาเลือกวันที่เริ่มต้นและสิ้นสุดใหม่';
    $from = $monthStart;
    $to = $today;
}

$report = load_loan_report_data($pdo, $from, $to);
$summary = $report['summary'];
$statusRows = [
    ['label' => 'กำลังยืม', 'count' => max(0, $summary['status_counts'][1] - $summary['overdue_count'])],
    ['label' => 'เกินกำหนด', 'count' => $summary['overdue_count']],
    ['label' => 'คืนแล้ว', 'count' => $summary['status_counts'][2]],
];
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div>
    <h3 class="mb-1">รายงานการยืม-คืน</h3>
    <div class="text-muted small">สรุปใบยืมตามวันที่ทำรายการ</div>
  </div>
  <form method="get" class="d-flex align-items-end gap-2 flex-wrap">
    <input type="hidden" name="page" value="reports">
    <div>
      <label for="reportFrom" class="form-label small mb-1">ตั้งแต่วันที่</label>
      <input type="date" id="reportFrom" name="from" class="form-control form-control-sm" value="<?= h($from) ?>" required>
    </div>
    <div>
      <label for="reportTo" class="form-label small mb-1">ถึงวันที่</label>
      <input type="date" id="reportTo" name="to" class="form-control form-control-sm" value="<?= h($to) ?>" required>
    </div>
    <button class="btn btn-sm btn-brand"><i class="bi bi-funnel"></i> แสดง</button>
    <a class="btn btn-sm btn-outline-success text-nowrap" href="index.php?page=reports_export&amp;from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?>">
      <i class="bi bi-file-earmark-excel"></i> ส่งออก Excel
    </a>
  </form>
</div>
<?php if ($dateError): ?><div class="alert alert-warning"><?= h($dateError) ?></div><?php endif; ?>
<p class="text-muted small mb-3">นับใบยืมที่ทำรายการในช่วง <?= thdate($from) ?> – <?= thdate($to) ?>; สถานะและการคืนเป็นสถานะปัจจุบันของใบยืมเหล่านั้น</p>

<div class="row g-3 mb-4">
  <div class="col-6 col-md">
    <div class="card h-100"><div class="card-body">
      <div class="text-muted small">ใบยืมทั้งหมด</div><div class="fs-3 fw-semibold"><?= $summary['loan_count'] ?></div>
    </div></div>
  </div>
  <div class="col-6 col-md">
    <div class="card h-100"><div class="card-body">
      <div class="text-muted small">หุ่น CPR ที่ขอยืม</div><div class="fs-3 fw-semibold"><?= $summary['cpr_qty'] ?> <small class="fs-6 fw-normal">ตัว</small></div>
    </div></div>
  </div>
  <div class="col-6 col-md">
    <div class="card h-100"><div class="card-body">
      <div class="text-muted small">คืนเรียบร้อย</div><div class="fs-3 fw-semibold text-success"><?= $summary['returned_count'] ?> <small class="fs-6 fw-normal">ใบ</small></div>
    </div></div>
  </div>
  <div class="col-6 col-md">
    <div class="card h-100"><div class="card-body">
      <div class="text-muted small">เกินกำหนดขณะนี้</div><div class="fs-3 fw-semibold text-danger"><?= $summary['overdue_count'] ?> <small class="fs-6 fw-normal">ใบ</small></div>
    </div></div>
  </div>
  <div class="col-12 col-md">
    <div class="card h-100"><div class="card-body">
      <div class="text-muted small">ระยะเวลายืมเฉลี่ยก่อนคืน</div>
      <div class="fs-3 fw-semibold"><?= $summary['average_return_days'] === null ? '-' : number_format($summary['average_return_days'], 1) ?> <small class="fs-6 fw-normal">วัน</small></div>
    </div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body">
      <h5 class="mb-3">สรุปตามสถานะ</h5>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>สถานะ</th><th class="text-end">จำนวนใบ</th></tr></thead>
        <tbody>
          <?php foreach ($statusRows as $row): ?>
          <tr><td><?= h($row['label']) ?></td><td class="text-end"><?= (int)$row['count'] ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h5 class="mb-3">สรุปตามหน่วยงาน</h5>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>หน่วยงาน</th><th class="text-end">ใบยืม</th><th class="text-end">หุ่นที่ขอ</th><th class="text-end">เกินกำหนด</th></tr></thead>
        <tbody>
          <?php foreach ($report['departments'] as $row): ?>
          <tr>
            <td><?= h($row['department']) ?></td>
            <td class="text-end"><?= (int)$row['loan_count'] ?></td>
            <td class="text-end"><?= (int)$row['cpr_qty'] ?></td>
            <td class="text-end"><?= (int)$row['overdue_count'] ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$report['departments']): ?><tr><td colspan="4" class="text-center text-muted py-4">ไม่มีข้อมูลในช่วงวันที่นี้</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>
  <div class="col-12">
    <div class="card"><div class="card-body">
      <h5 class="mb-3">หุ่น CPR ที่ถูกขอยืมบ่อย</h5>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>ชื่อหุ่น</th><th class="text-end">จำนวนครั้งที่ถูกขอ</th></tr></thead>
        <tbody>
          <?php foreach ($report['manikins'] as $row): ?>
          <tr><td><?= h($row['manikin_name']) ?></td><td class="text-end"><?= (int)$row['loan_count'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$report['manikins']): ?><tr><td colspan="2" class="text-center text-muted py-4">ไม่มีข้อมูลหุ่นในช่วงวันที่นี้</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>
</div>
