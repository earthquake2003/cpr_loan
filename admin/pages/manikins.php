<?php
$id = (int)($_GET['id'] ?? 0);
$standardColor = '#2563EB';
$colorPalette = [
    '#2563EB', '#DC2626', '#16A34A', '#9333EA', '#EA580C',
    '#0891B2', '#DB2777', '#4F46E5', '#65A30D', '#0F766E',
    '#C026D3', '#B45309', '#475569', '#0284C7', '#E11D48',
    '#15803D', '#C2410C', '#6D28D9', '#0E7490', '#A21CAF',
];
$usedColors = array_map('strtoupper', $pdo->query('SELECT color FROM cpr_manikins')->fetchAll(PDO::FETCH_COLUMN));
$defaultColor = null;
foreach ($colorPalette as $colorOption) {
    if (!in_array($colorOption, $usedColors, true)) {
        $defaultColor = $colorOption;
        break;
    }
}
if ($defaultColor === null) {
    do {
        $defaultColor = sprintf('#%06X', random_int(0, 0xFFFFFF));
    } while (in_array($defaultColor, $usedColors, true));
}
$manikin = ['name' => '', 'details' => '', 'category' => 'standard', 'color' => $standardColor, 'is_repair' => 0, 'is_active' => 1];
if ($id) {
    $st = $pdo->prepare('SELECT id, name, details, category, color, is_repair, is_active FROM cpr_manikins WHERE id = ?');
    $st->execute([$id]);
    $manikin = $st->fetch();
    if (!$manikin) {
        echo '<div class="alert alert-danger">ไม่พบหุ่น CPR</div>';
        return;
    }
}
$manikins = $pdo->query("SELECT m.id, m.name, m.details, m.category, m.color, m.is_repair, m.is_active,
        EXISTS(SELECT 1 FROM cpr_loan_manikins lm WHERE lm.manikin_id = m.id) AS has_history
    FROM cpr_manikins m ORDER BY m.is_active DESC, m.name")->fetchAll();
$today = date('Y-m-d');
$loanAvailability = $pdo->query("SELECT lm.manikin_id, l.status, l.date_from,
        COALESCE(l.due_date, l.date_to) AS due_date
    FROM cpr_loan_manikins lm
    JOIN cpr_loans l ON l.id = lm.loan_id
    WHERE lm.is_returned = 0 AND l.status IN (0,1,4)
    ORDER BY CASE l.status WHEN 4 THEN 0 WHEN 1 THEN 1 ELSE 2 END, l.date_from")->fetchAll();
$loansByManikin = [];
foreach ($loanAvailability as $loanAvailabilityRow) {
    if (!isset($loansByManikin[$loanAvailabilityRow['manikin_id']])) {
        $loansByManikin[$loanAvailabilityRow['manikin_id']] = $loanAvailabilityRow;
    }
}
$categoryLabels = ['standard' => 'หุ่นทั่วไป', 'special' => 'หุ่นพิเศษ'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h3 class="mb-1">จัดการหุ่น CPR</h3>
    <div class="text-muted small">หุ่นที่พร้อมให้ยืม <?= cpr_total($pdo) ?> ตัว</div>
  </div>
  <?php if ($id): ?>
  <a class="btn btn-brand" href="index.php?page=manikins"><i class="bi bi-plus-lg"></i> เพิ่มหุ่นใหม่</a>
  <?php else: ?>
  <button class="btn btn-brand" type="button" data-bs-toggle="collapse" data-bs-target="#manikinForm" aria-expanded="false" aria-controls="manikinForm">
    <i class="bi bi-plus-lg"></i> เพิ่มหุ่น
  </button>
  <?php endif; ?>
</div>

<div class="collapse <?= $id ? 'show' : '' ?> mb-3" id="manikinForm">
<div class="card"><div class="card-body p-4">
  <h5 class="mb-3"><?= $id ? 'แก้ไขหุ่น CPR' : 'เพิ่มหุ่น CPR' ?></h5>
  <form method="post" action="index.php?page=manikin_save" class="row g-3 align-items-end">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="col-md-7">
      <label for="name" class="form-label">ชื่อหุ่น</label>
      <input name="name" id="name" class="form-control" value="<?= h($manikin['name']) ?>" maxlength="100" required>
    </div>
    <div class="col-md-3">
      <label for="category" class="form-label">หมวดหมู่</label>
      <select name="category" id="category" class="form-select" required>
        <?php foreach ($categoryLabels as $value => $label): ?>
        <option value="<?= h($value) ?>" <?= $manikin['category'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label for="color" class="form-label">สีประจำหุ่น</label>
      <input type="color" name="color" id="color" class="form-control form-control-color" style="width:3.25rem;height:2.5rem" value="<?= h($manikin['category'] === 'standard' ? $standardColor : ($manikin['color'] ?? $defaultColor)) ?>" title="เลือกสีประจำหุ่น" <?= $manikin['category'] === 'standard' ? 'disabled' : 'required' ?>>
      <div class="form-text" id="colorHelp"><?= $manikin['category'] === 'standard' ? 'หุ่นทั่วไปใช้สีเดียวกัน' : 'ใช้แสดงสีหุ่นบนกราฟ' ?></div>
    </div>
    <div class="col-12">
      <label for="details" class="form-label">รายละเอียด</label>
      <textarea name="details" id="details" class="form-control" rows="3" maxlength="1000" placeholder="เช่น รุ่น สภาพ หรือหมายเหตุ"><?= h($manikin['details'] ?? '') ?></textarea>
    </div>
    <?php if ($id): ?>
    <div class="col-md-3">
      <div class="form-check mb-2">
        <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" <?= $manikin['is_active'] ? 'checked' : '' ?>>
        <label for="is_active" class="form-check-label">เปิดให้ยืม</label>
      </div>
      <div class="form-check mb-2">
        <input type="checkbox" name="is_repair" id="is_repair" class="form-check-input" value="1" <?= $manikin['is_repair'] ? 'checked' : '' ?>>
        <label for="is_repair" class="form-check-label">กำลังซ่อม</label>
      </div>
    </div>
    <?php endif; ?>
    <div class="col-md-auto">
      <button class="btn btn-brand"><?= $id ? 'บันทึกการแก้ไข' : 'เพิ่มหุ่น' ?></button>
      <?php if ($id): ?><a href="index.php?page=manikins" class="btn btn-light">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</div></div>
</div>

<div class="card">
  <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center flex-wrap gap-2">
      <div class="input-group" style="max-width: 24rem">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="search" id="manikinSearch" class="form-control" placeholder="ค้นหาชื่อ หมวดหมู่ หรือรายละเอียด" aria-label="ค้นหาหุ่น">
      </div>
      <label for="manikinCategoryFilter" class="small text-muted">หมวดหมู่
        <select id="manikinCategoryFilter" class="form-select form-select-sm d-inline-block ms-1" style="width:auto">
          <option value="all">ทุกหมวดหมู่</option>
          <option value="standard">หุ่นทั่วไป</option>
          <option value="special">หุ่นพิเศษ</option>
        </select>
      </label>
    </div>
    <label class="small text-muted">แสดง
      <select id="manikinPageSize" class="form-select form-select-sm d-inline-block mx-1" style="width:auto" aria-label="จำนวนรายการต่อหน้า">
        <option value="10">10</option>
        <option value="25">25</option>
        <option value="50">50</option>
      </select>
      รายการ
    </label>
  </div>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0" id="manikinsTable">
  <thead><tr>
    <th scope="col" aria-sort="ascending"><button type="button" class="btn btn-link p-0 text-reset text-decoration-none" data-sort="name">ชื่อหุ่น <i class="bi bi-arrow-down-up small"></i></button></th>
    <th scope="col"><button type="button" class="btn btn-link p-0 text-reset text-decoration-none" data-sort="category">หมวดหมู่ <i class="bi bi-arrow-down-up small"></i></button></th>
    <th scope="col"><button type="button" class="btn btn-link p-0 text-reset text-decoration-none" data-sort="color">สี <i class="bi bi-arrow-down-up small"></i></button></th>
    <th scope="col"><button type="button" class="btn btn-link p-0 text-reset text-decoration-none" data-sort="availability">สถานะการยืม <i class="bi bi-arrow-down-up small"></i></button></th>
    <th scope="col"><button type="button" class="btn btn-link p-0 text-reset text-decoration-none" data-sort="status">สถานะหุ่น 
      <i class="bi bi-arrow-down-up small"></i></button></th>
    <th class="text-end" scope="col">จัดการ</th>
  </tr></thead>
  <tbody>
  <?php if (!$manikins): ?>
    <tr data-empty-state><td colspan="6" class="text-center text-muted py-4">ยังไม่มีทะเบียนหุ่น CPR</td></tr>
  <?php else: ?>
    <tr data-empty-state hidden><td colspan="6" class="text-center text-muted py-4">ไม่พบรายการ</td></tr>
  <?php endif; ?>
  <?php foreach ($manikins as $item): ?>
    <?php
      $itemCategory = $item['category'] === 'special' ? 'special' : 'standard';
      $itemColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$item['color']) ? strtoupper($item['color']) : '#2563EB';
      $currentLoan = $loansByManikin[$item['id']] ?? null;
      $availabilityLabel = 'ว่าง';
      $availabilityNote = '';
      $availabilityClass = 'bg-success';
      $availabilitySort = 0;
      if ($item['is_repair']) {
          $availabilityLabel = 'กำลังซ่อม';
          $availabilityClass = 'bg-warning text-dark';
          $availabilitySort = 5;
      } elseif ($currentLoan && (int)$currentLoan['status'] === 4) {
          $availabilityLabel = 'รอยืนยันคืน';
          $availabilityNote = 'กำหนดคืน ' . thdate($currentLoan['due_date']);
          $availabilityClass = 'bg-info text-dark';
          $availabilitySort = 4;
      } elseif ($currentLoan && (int)$currentLoan['status'] === 0) {
          $availabilityLabel = 'รอตรวจสอบ';
          $availabilityClass = 'bg-secondary';
          $availabilitySort = 3;
      } elseif ($currentLoan && (int)$currentLoan['status'] === 1) {
          if ($currentLoan['date_from'] > $today) {
              $availabilityLabel = 'จองแล้ว';
              $availabilityNote = 'เริ่ม ' . thdate($currentLoan['date_from']) . ' · คืน ' . thdate($currentLoan['due_date']);
              $availabilityClass = 'bg-info text-dark';
              $availabilitySort = 2;
          } elseif ($currentLoan['due_date'] < $today) {
              $availabilityLabel = 'เกินกำหนดคืน';
              $availabilityNote = 'กำหนดคืน ' . thdate($currentLoan['due_date']);
              $availabilityClass = 'bg-danger';
              $availabilitySort = 2;
          } else {
              $availabilityLabel = 'ถูกยืม';
              $availabilityNote = 'ถึงวันที่ ' . thdate($currentLoan['due_date']);
              $availabilityClass = 'bg-primary';
              $availabilitySort = 1;
          }
      } elseif (!$item['is_active']) {
          $availabilityLabel = 'ปิดใช้งาน';
          $availabilityClass = 'bg-secondary';
          $availabilitySort = 6;
      }
      $itemSearch = implode(' ', [$item['name'], $categoryLabels[$itemCategory], $availabilityLabel, $item['details'] ?? '', $itemColor, $item['is_active'] ? 'เปิดใช้งาน' : 'ปิดใช้งาน']);
    ?>
    <tr data-manikin-row data-category="<?= h($itemCategory) ?>" data-search="<?= h(mb_strtolower($itemSearch, 'UTF-8')) ?>"
        data-sort-name="<?= h(mb_strtolower($item['name'], 'UTF-8')) ?>"
        data-sort-category="<?= h($categoryLabels[$itemCategory]) ?>"
        data-sort-color="<?= h($itemColor) ?>"
        data-sort-availability="<?= $availabilitySort ?>"
        data-sort-status="<?= (int)$item['is_active'] ?>">
      <td>
        <div><?= h($item['name']) ?></div>
        <?php if (!empty($item['details'])): ?><div class="text-muted small"><?= nl2br(h($item['details'])) ?></div><?php endif; ?>
      </td>
      <td><span class="badge <?= $itemCategory === 'special' ? 'bg-warning text-dark' : 'bg-secondary' ?>"><?= h($categoryLabels[$itemCategory]) ?></span></td>
      <td><span class="d-inline-block rounded-circle border align-middle" role="img" aria-label="สีประจำหุ่น <?= h($item['name']) ?>" title="<?= h($itemColor) ?>" style="width:1rem;height:1rem;background-color:<?= h($itemColor) ?>"></span></td>
      <td><span class="badge <?= h($availabilityClass) ?>"><?= h($availabilityLabel) ?></span>
        <?php if ($availabilityNote): ?><div class="small text-muted mt-1"><?= h($availabilityNote) ?></div><?php endif; ?>
      </td>
      <td><?= $item['is_active'] ? '<span class="badge bg-success">เปิดใช้งาน</span>' : '<span class="badge bg-secondary">ปิดใช้งาน</span>' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-primary" href="index.php?page=manikins&id=<?= (int)$item['id'] ?>">แก้ไข</a>
        <?php if ($item['is_active']): ?>
        <form method="post" action="index.php?page=manikin_delete" class="d-inline"
              data-swal-confirm data-swal-icon="warning" data-swal-title="ยืนยันปิดใช้งานหุ่น?"
              data-swal-text="ต้องการปิดใช้งานหุ่น <?= h($item['name']) ?> ใช่หรือไม่"
              data-swal-confirm-text="ปิดใช้งาน">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="action" value="deactivate">
          <button class="btn btn-sm btn-outline-secondary">ปิดใช้งาน</button>
        </form>
        <?php endif; ?>
        <?php if (!(int)$item['has_history']): ?>
        <form method="post" action="index.php?page=manikin_delete" class="d-inline"
              data-swal-confirm data-swal-icon="warning" data-swal-title="ยืนยันลบหุ่นถาวร?"
              data-swal-text="ต้องการลบหุ่น <?= h($item['name']) ?> ใช่หรือไม่"
              data-swal-confirm-text="ลบถาวร">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="action" value="delete">
          <button class="btn btn-sm btn-outline-danger">ลบถาวร</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
  <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div id="manikinTableInfo" class="small text-muted" aria-live="polite"></div>
    <div class="d-flex align-items-center gap-2">
      <button type="button" id="manikinPrevPage" class="btn btn-sm btn-outline-secondary">ก่อนหน้า</button>
      <span id="manikinPageInfo" class="small text-muted"></span>
      <button type="button" id="manikinNextPage" class="btn btn-sm btn-outline-secondary">ถัดไป</button>
    </div>
  </div>
</div>
<script>
(function () {
  var category = document.getElementById('category');
  var color = document.getElementById('color');
  var help = document.getElementById('colorHelp');
  if (!category || !color || !help) return;
  var standardColor = '<?= $standardColor ?>';
  var specialColor = color.disabled ? '<?= $defaultColor ?>' : color.value;
  function syncColor() {
    if (category.value === 'standard') {
      if (!color.disabled) specialColor = color.value;
      color.value = standardColor;
      color.disabled = true;
      color.required = false;
      help.textContent = 'หุ่นทั่วไปใช้สีเดียวกัน';
    } else {
      color.disabled = false;
      color.required = true;
      color.value = specialColor;
      help.textContent = 'ใช้แสดงสีหุ่นบนกราฟ';
    }
  }
  category.addEventListener('change', syncColor);
})();
</script>
<script>
(function () {
  var table = document.getElementById('manikinsTable');
  var body = table.tBodies[0];
  var rows = Array.prototype.slice.call(body.querySelectorAll('[data-manikin-row]'));
  var search = document.getElementById('manikinSearch');
  var categoryFilter = document.getElementById('manikinCategoryFilter');
  var pageSize = document.getElementById('manikinPageSize');
  var info = document.getElementById('manikinTableInfo');
  var pageInfo = document.getElementById('manikinPageInfo');
  var prev = document.getElementById('manikinPrevPage');
  var next = document.getElementById('manikinNextPage');
  var emptyStates = body.querySelectorAll('[data-empty-state]');
  var sortKey = 'name';
  var sortDirection = 1;
  var currentPage = 1;

  function render() {
    var query = search.value.trim().toLocaleLowerCase();
    var filtered = rows.filter(function (row) {
      return row.getAttribute('data-search').indexOf(query) !== -1
        && (categoryFilter.value === 'all' || row.getAttribute('data-category') === categoryFilter.value);
    });
    filtered.sort(function (a, b) {
      var left = a.getAttribute('data-sort-' + sortKey) || '';
      var right = b.getAttribute('data-sort-' + sortKey) || '';
      return left.localeCompare(right, 'th', {numeric: true}) * sortDirection;
    });

    var size = parseInt(pageSize.value, 10);
    var pageCount = Math.max(1, Math.ceil(filtered.length / size));
    currentPage = Math.min(currentPage, pageCount);
    var start = (currentPage - 1) * size;
    var end = Math.min(start + size, filtered.length);
    rows.forEach(function (row) { row.hidden = true; });
    filtered.slice(start, end).forEach(function (row) {
      row.hidden = false;
      body.appendChild(row);
    });
    emptyStates.forEach(function (row) { row.hidden = filtered.length !== 0; });
    info.textContent = filtered.length ? 'แสดง ' + (start + 1) + '–' + end + ' จาก ' + filtered.length + ' รายการ' : 'ไม่พบรายการ';
    pageInfo.textContent = 'หน้า ' + currentPage + ' / ' + pageCount;
    prev.disabled = currentPage <= 1;
    next.disabled = currentPage >= pageCount;
  }

  search.addEventListener('input', function () { currentPage = 1; render(); });
  categoryFilter.addEventListener('change', function () { currentPage = 1; render(); });
  pageSize.addEventListener('change', function () { currentPage = 1; render(); });
  prev.addEventListener('click', function () { currentPage--; render(); });
  next.addEventListener('click', function () { currentPage++; render(); });
  table.querySelectorAll('[data-sort]').forEach(function (button) {
    button.addEventListener('click', function () {
      var nextKey = button.getAttribute('data-sort');
      sortDirection = sortKey === nextKey ? -sortDirection : 1;
      sortKey = nextKey;
      currentPage = 1;
      render();
    });
  });
  render();
})();
</script>
