<?php
$pdo = new PDO(
    "mysql:host=localhost;dbname=cpr_loan_db;charset=utf8mb4",
    "root", "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

const COND = [1 => 'สมบูรณ์', 2 => 'ชำรุด', 3 => 'สูญหาย'];
// สถานะ => [ข้อความ, สี bootstrap, ไอคอน]
const STATUS = [
    0 => ['รอตรวจสอบ',            'warning text-dark', 'bi-hourglass-split'],
    1 => ['กำลังยืม',               'primary',           'bi-box-arrow-up-right'],
    4 => ['แจ้งคืนแล้ว รอยืนยัน',  'info text-dark',    'bi-box-arrow-in-down'],
    2 => ['คืนแล้ว',               'success',           'bi-check-circle'],
    3 => ['ไม่อนุมัติ',            'secondary',         'bi-x-circle'],
];

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function thdate($d) {
    if (!$d) return '-';
    $t = strtotime($d);
    return date('d/m/', $t) . (date('Y', $t) + 543);
}
function valid_date($d) {
    $x = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $x && $x->format('Y-m-d') === $d;
}
function days_between($a, $b) { return (int)((strtotime($b) - strtotime($a)) / 86400) + 1; }
function mask_phone($p) {
    $d = preg_replace('/\D/', '', (string)$p);
    return strlen($d) >= 7 ? substr($d, 0, 3) . '-xxx-' . substr($d, -3) : '-';
}

function status_badge($row) {
    $s = (int)$row['status'];
    if ($s === 1 && $row['due_date'] && $row['due_date'] < date('Y-m-d')) {
        return '<span class="badge rounded-pill bg-danger"><i class="bi bi-exclamation-triangle"></i> เกินกำหนดคืน</span>';
    }
    [$t, $c, $i] = STATUS[$s] ?? ['-', 'secondary', 'bi-question'];
    return '<span class="badge rounded-pill bg-' . $c . '"><i class="bi ' . $i . '"></i> ' . $t . '</span>';
}

/* ---------- ทะเบียนหุ่น CPR ---------- */
function cpr_total($pdo) {
    return (int)$pdo->query("SELECT COUNT(*) FROM cpr_manikins WHERE is_active = 1 AND is_repair = 0")->fetchColumn();
}

function cpr_legacy_reserved($pdo, $from, $to, $excludeId = 0) {
    $st = $pdo->prepare("SELECT GREATEST(l.cpr_qty - l.returned_cpr_qty, 0) AS remaining_qty,
            COUNT(lm.manikin_id) AS assigned_qty
        FROM cpr_loans l
        LEFT JOIN cpr_loan_manikins lm ON lm.loan_id = l.id AND lm.is_returned = 0
        WHERE l.id <> ? AND l.status IN (0,1,4)
          AND l.date_from <= ? AND GREATEST(l.date_to, ?) >= ?
        GROUP BY l.id, l.cpr_qty, l.returned_cpr_qty");
    $st->execute([$excludeId, $to, date('Y-m-d'), $from]);
    $reserved = 0;
    foreach ($st->fetchAll() as $loan) {
        $reserved += max(0, (int)$loan['remaining_qty'] - (int)$loan['assigned_qty']);
    }
    return $reserved;
}

function cpr_has_legacy_active_loans($pdo) {
    return (int)$pdo->query("SELECT COUNT(*) FROM (
        SELECT l.id
        FROM cpr_loans l
        LEFT JOIN cpr_loan_manikins lm ON lm.loan_id = l.id AND lm.is_returned = 0
        WHERE l.status IN (0,1,4)
        GROUP BY l.id, l.cpr_qty, l.returned_cpr_qty
        HAVING GREATEST(l.cpr_qty - l.returned_cpr_qty, 0) > COUNT(lm.manikin_id)
    ) legacy_loans")->fetchColumn() > 0;
}

function cpr_available_manikins($pdo, $from, $to, $excludeId = 0) {
    $st = $pdo->prepare("SELECT m.id, m.name, m.color FROM cpr_manikins m
        WHERE m.is_active = 1 AND m.is_repair = 0
          AND NOT EXISTS (
              SELECT 1 FROM cpr_loan_manikins lm
              JOIN cpr_loans l ON l.id = lm.loan_id
              WHERE lm.manikin_id = m.id AND lm.is_returned = 0 AND l.id <> ? AND l.status IN (0,1,4)
                AND l.date_from <= ? AND GREATEST(l.date_to, ?) >= ?
          )
        ORDER BY m.name, m.id");
    $st->execute([$excludeId, $to, date('Y-m-d'), $from]);
    $available = $st->fetchAll();

    $reserved = cpr_legacy_reserved($pdo, $from, $to, $excludeId);
    return array_slice($available, min($reserved, count($available)));
}

function cpr_available($pdo, $from, $to, $excludeId = 0) {
    return count(cpr_available_manikins($pdo, $from, $to, $excludeId));
}

function cpr_used($pdo, $from, $to, $excludeId = 0) {
    return max(0, cpr_total($pdo) - cpr_available($pdo, $from, $to, $excludeId));
}

function cpr_loan_manikin_names($pdo, $loanId, $outstandingOnly = false) {
    $query = "SELECT manikin_name FROM cpr_loan_manikins WHERE loan_id = ?";
    if ($outstandingOnly) $query .= " AND is_returned = 0";
    $query .= " ORDER BY manikin_name";
    $st = $pdo->prepare($query);
    $st->execute([$loanId]);
    return array_column($st->fetchAll(), 'manikin_name');
}

function pending_return_quantities($pdo, $loanId) {
    $st = $pdo->prepare("SELECT item_name, qty FROM cpr_return_items
        WHERE loan_id = ? AND is_confirmed = 0");
    $st->execute([$loanId]);
    $quantities = ['cpr' => 0, 'items' => 0];
    foreach ($st->fetchAll() as $item) {
        if (strpos($item['item_name'], 'หุ่น CPR') === 0) {
            $quantities['cpr'] += (int)$item['qty'];
        } else {
            $quantities['items'] += (int)$item['qty'];
        }
    }
    return $quantities;
}

function new_ref($pdo) {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // ไม่มี I, O, 0, 1 กันอ่านสับสน
    do {
        $c = '';
        for ($i = 0; $i < 6; $i++) $c .= $a[random_int(0, 31)];
        $st = $pdo->prepare("SELECT 1 FROM cpr_loans WHERE ref_code = ?");
        $st->execute([$c]);
    } while ($st->fetch());
    return $c;
}

/* ---------- รายการตรวจสอบตอนคืน (ใช้ทั้งฝั่งผู้ยืมและเจ้าหน้าที่) ---------- */
function default_return_rows($loan, $items, $manikins = []) {
    $rows = [];
    foreach ($manikins as $name) {
        $rows[] = ['name' => 'หุ่น CPR - ' . $name, 'qty' => 1, 'max' => 1, 'cond' => 1, 'detail' => '', 'readonly' => true];
    }
    $remainingCpr = max(0, (int)$loan['cpr_qty'] - (int)$loan['returned_cpr_qty']);
    $unassignedCpr = max(0, $remainingCpr - count($manikins));
    if ($unassignedCpr > 0) {
        $rows[] = ['name' => 'หุ่น CPR (ไม่ระบุชื่อ)', 'qty' => $unassignedCpr, 'max' => $unassignedCpr, 'cond' => 1, 'detail' => '', 'readonly' => true];
    }
    $remainingItems = [];
    foreach ($items as $item) {
        $qty = max(0, (int)$item['qty'] - (int)($item['returned_qty'] ?? 0));
        if ($qty > 0) $remainingItems[$item['item_name']] = ($remainingItems[$item['item_name']] ?? 0) + $qty;
    }
    foreach ($remainingItems as $itemName => $qty) {
        $rows[] = ['name' => $itemName, 'qty' => $qty, 'max' => $qty, 'cond' => 1, 'detail' => '', 'readonly' => true];
    }
    return $rows;
}

function loan_return_limits($pdo, $loan) {
    $limits = [];
    $manikinSt = $pdo->prepare("SELECT manikin_id, manikin_name FROM cpr_loan_manikins
        WHERE loan_id = ? AND is_returned = 0 ORDER BY manikin_name");
    $manikinSt->execute([$loan['id']]);
    $manikins = $manikinSt->fetchAll();
    foreach ($manikins as $manikin) {
        $limits['หุ่น CPR - ' . $manikin['manikin_name']] = [
            'kind' => 'manikin', 'id' => (int)$manikin['manikin_id'], 'max' => 1,
        ];
    }
    $remainingCpr = max(0, (int)$loan['cpr_qty'] - (int)$loan['returned_cpr_qty']);
    $unassignedCpr = max(0, $remainingCpr - count($manikins));
    if ($unassignedCpr > 0) {
        $limits['หุ่น CPR (ไม่ระบุชื่อ)'] = ['kind' => 'cpr', 'max' => $unassignedCpr];
        $limits['หุ่น CPR'] = ['kind' => 'cpr', 'max' => $unassignedCpr];
    }

    $itemSt = $pdo->prepare("SELECT item_name, SUM(GREATEST(qty - returned_qty, 0)) AS remaining_qty
        FROM cpr_loan_items WHERE loan_id = ? GROUP BY item_name");
    $itemSt->execute([$loan['id']]);
    foreach ($itemSt->fetchAll() as $item) {
        $remaining = (int)$item['remaining_qty'];
        if ($remaining > 0 && !isset($limits[$item['item_name']])) {
            $limits[$item['item_name']] = ['kind' => 'item', 'max' => $remaining];
        }
    }
    return $limits;
}

function return_items_for_loan_error($pdo, $loan, $items, $pendingItems = null) {
    $limits = loan_return_limits($pdo, $loan);
    $pending = [];
    if ($pendingItems !== null) {
        foreach ($pendingItems as $item) $pending[$item['item_name']] = ($pending[$item['item_name']] ?? 0) + (int)$item['qty'];
    }
    $seen = [];
    foreach ($items as $item) {
        if (isset($seen[$item['name']])) return 'พบรายการซ้ำ กรุณาส่งคืนแต่ละรายการเพียงครั้งเดียว';
        $seen[$item['name']] = true;
        if (!isset($limits[$item['name']])) return 'พบรายการที่ไม่ได้อยู่ในใบยืม หรือคืนรายการนี้ไปแล้ว';
        if ($item['qty'] > $limits[$item['name']]['max']) return 'จำนวนคืนเกินจำนวนที่ยังค้าง';
        if ($pendingItems !== null && $item['qty'] > ($pending[$item['name']] ?? 0)) {
            return 'จำนวนรับคืนต้องไม่เกินจำนวนที่ผู้ยืมแจ้ง';
        }
    }
    return '';
}

function return_rows($rows) {
    foreach ($rows as $i => $r) { ?>
  <div class="row g-2 mb-2 align-items-center">
    <div class="col-md-4"><input name="item_name[]" class="form-control" value="<?= h($r['name']) ?>" <?= !empty($r['readonly']) ? 'readonly' : '' ?> placeholder="ชื่ออุปกรณ์"></div>
    <div class="col-5 col-md-2">
      <input type="number" min="0" max="<?= (int)($r['max'] ?? $r['qty']) ?>" name="item_qty[]" class="form-control" value="<?= h($r['qty']) ?>" placeholder="จำนวน">
      <div class="form-text">สูงสุด <?= (int)($r['max'] ?? $r['qty']) ?></div>
    </div>
    <div class="col-7 col-md-2"><select name="item_cond[]" class="form-select" data-cond>
      <?php foreach (COND as $k => $v): ?><option value="<?= $k ?>" <?= (int)$r['cond'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-4"><input name="item_detail[]" class="form-control" value="<?= h($r['detail']) ?>" placeholder="รายละเอียด (ถ้าชำรุด/สูญหาย)"></div>
  </div>
<?php }
}
function collect_return_items($p) {
    $out = [];
    foreach (($p['item_name'] ?? []) as $i => $n) {
        $n = trim($n);
        if ($n === '') continue;
        $qty = max(0, (int)($p['item_qty'][$i] ?? 0));
        if ($qty === 0) continue;
        $c = (int)($p['item_cond'][$i] ?? 1);
        if (!isset(COND[$c])) $c = 1;
        $out[] = ['name' => mb_substr($n, 0, 200), 'qty' => $qty,
                  'cond' => $c, 'detail' => mb_substr(trim($p['item_detail'][$i] ?? ''), 0, 255)];
    }
    return $out;
}
function return_items_error($items) {
    if (!$items) return 'กรุณากรอกรายการอุปกรณ์ที่คืนอย่างน้อย 1 รายการ';
    foreach ($items as $x) {
        if ($x['qty'] > 0 && $x['cond'] !== 1 && $x['detail'] === '') return 'กรุณาระบุรายละเอียดของอุปกรณ์ที่ชำรุด/สูญหาย';
    }
    return '';
}
function replace_return_items($pdo, $loanId, $items, $confirmed = false, $returnDate = null) {
    $pdo->prepare("DELETE FROM cpr_return_items WHERE loan_id = ? AND is_confirmed = 0")->execute([$loanId]);
    $ins = $pdo->prepare("INSERT INTO cpr_return_items (loan_id, item_name, qty, item_cond, detail, return_date, is_confirmed) VALUES (?,?,?,?,?,?,?)");
    foreach ($items as $x) $ins->execute([$loanId, $x['name'], $x['qty'], $x['cond'], $x['detail'], $returnDate, $confirmed ? 1 : 0]);
}
