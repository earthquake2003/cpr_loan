<?php
$today = date('Y-m-d');
$s = $_GET['s'] ?? 'all';
$q = trim($_GET['q'] ?? '');
$where = [];
$params = [];

if ($s === 'overdue') {
    $where[] = "l.status = 1 AND l.due_date < ?";
    $params[] = $today;
} elseif ($s === '1') {
    $where[] = "l.status = 1";
} elseif (in_array($s, ['0', '1', '2', '3', '4'], true)) {
    $where[] = "l.status = ?";
    $params[] = (int)$s;
} else {
    $s = 'all';
}

if ($q !== '') {
    $where[] = "(l.borrower_name LIKE ? OR l.department LIKE ? OR l.borrower_phone LIKE ?)";
    array_push($params, "%$q%", "%$q%", "%$q%");
}

$filter = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT l.*,
        COALESCE((SELECT GROUP_CONCAT(lm.manikin_name ORDER BY lm.manikin_name SEPARATOR ', ')
            FROM cpr_loan_manikins lm WHERE lm.loan_id = l.id), '') AS manikin_names,
        COALESCE((SELECT GROUP_CONCAT(CONCAT(li.item_name, ' x ', li.qty,
                IF(li.returned_qty > 0, CONCAT(' (คืนแล้ว ', li.returned_qty, ')'), ''))
                ORDER BY li.id SEPARATOR ', ')
            FROM cpr_loan_items li WHERE li.loan_id = l.id), '') AS extra_items
    FROM cpr_loans l $filter
    ORDER BY FIELD(l.status, 0, 4, 1, 2, 3), l.id DESC");
$st->execute($params);

$output = fopen('php://output', 'wb');
if ($output === false) {
    http_response_code(500);
    exit('ไม่สามารถสร้างไฟล์ส่งออกได้');
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="loan-list-' . date('Ymd-His') . '.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
fwrite($output, "\xEF\xBB\xBF");

$headers = [
    'เลขที่', 'สถานะ', 'หน่วยงาน', 'ผู้ยืม', 'เบอร์โทรศัพท์', 'ภารกิจ/โครงการ',
    'วันที่ยืม', 'วันเริ่มยืม', 'วันสิ้นสุด', 'ระยะเวลา (วัน)', 'กำหนดคืน',
    'รายชื่อหุ่น CPR', 'จำนวนหุ่น (ตัว)', 'คืนหุ่นแล้ว (ตัว)', 'อุปกรณ์เพิ่มเติม',
    'ผู้ให้ยืม', 'วันที่อนุมัติ', 'วันที่คืน', 'ผู้ส่งคืน', 'ผู้รับคืน',
    'เหตุผลที่ไม่อนุมัติ', 'วันที่สร้างรายการ',
];
fputcsv($output, $headers, ',', '"', '');

while ($loan = $st->fetch()) {
    $status = (int)$loan['status'];
    $statusText = $status === 1 && $loan['due_date'] && $loan['due_date'] < $today
        ? 'เกินกำหนดคืน'
        : (STATUS[$status][0] ?? '-');
    $row = [
        '#' . $loan['id'],
        $statusText,
        $loan['department'],
        $loan['borrower_name'],
        $loan['borrower_phone'],
        $loan['purpose'],
        $loan['loan_date'],
        $loan['date_from'],
        $loan['date_to'],
        (int)$loan['total_days'],
        $loan['due_date'],
        $loan['manikin_names'],
        (int)$loan['cpr_qty'],
        (int)$loan['returned_cpr_qty'],
        $loan['extra_items'],
        $loan['lender_name'],
        $loan['approved_at'],
        $loan['return_date'],
        $loan['returner_name'],
        $loan['receiver_name'],
        $loan['reject_reason'],
        $loan['created_at'],
    ];
    $row = array_map(static function ($value) {
        $value = (string)($value ?? '');
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
    }, $row);
    fputcsv($output, $row, ',', '"', '');
}

fclose($output);
