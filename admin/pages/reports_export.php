<?php
require_once __DIR__ . '/../includes/report_data.php';

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$from = $_GET['from'] ?? $monthStart;
$to = $_GET['to'] ?? $today;
if (!is_string($from) || !is_string($to) || !valid_date($from) || !valid_date($to) || $to < $from) {
    http_response_code(400);
    exit('ช่วงวันที่ไม่ถูกต้อง');
}

$report = load_loan_report_data($pdo, $from, $to);
$output = fopen('php://output', 'wb');
if ($output === false) {
    http_response_code(500);
    exit('ไม่สามารถสร้างไฟล์ส่งออกได้');
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="loan-report-' . $from . '-to-' . $to . '.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
fwrite($output, "\xEF\xBB\xBF");

$headers = [
    'เลขที่', 'วันที่ทำรายการ', 'สถานะปัจจุบัน', 'หน่วยงาน', 'ผู้ยืม', 'เบอร์โทรศัพท์',
    'ภารกิจ/โครงการ', 'วันเริ่มยืม', 'วันสิ้นสุด', 'กำหนดคืน', 'จำนวนวัน',
    'รายชื่อหุ่น CPR', 'จำนวนหุ่น (ตัว)', 'คืนหุ่นแล้ว (ตัว)', 'อุปกรณ์เพิ่มเติม',
    'ผู้ให้ยืม', 'วันที่อนุมัติ', 'วันที่คืน', 'ผู้ส่งคืน', 'ผู้รับคืน', 'เหตุผลที่ไม่อนุมัติ',
];
fputcsv($output, $headers, ',', '"', '');

foreach ($report['loans'] as $loan) {
    $status = (int)$loan['status'];
    $statusText = $status === 1 && $loan['effective_due_date'] < $today
        ? 'เกินกำหนดคืน'
        : (STATUS[$status][0] ?? '-');
    $row = [
        '#' . $loan['id'],
        $loan['loan_date'],
        $statusText,
        $loan['department'],
        $loan['borrower_name'],
        $loan['borrower_phone'],
        $loan['purpose'],
        $loan['date_from'],
        $loan['date_to'],
        $loan['effective_due_date'],
        (int)$loan['total_days'],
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
    ];
    $row = array_map(static function ($value) {
        $value = (string)($value ?? '');
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
    }, $row);
    fputcsv($output, $row, ',', '"', '');
}

fclose($output);
