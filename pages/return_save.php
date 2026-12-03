<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
$ref = strtoupper(trim($_POST['ref'] ?? ''));
$to = "index.php?page=return_form&ref=$ref";
$date = $_POST['return_date'] ?? '';
$name = trim($_POST['returner_name'] ?? '');
$items = collect_return_items($_POST);
$err = '';
if (!valid_date($date) || $date > date('Y-m-d')) $err = 'วันที่คืนไม่ถูกต้อง';
elseif ($name === '') $err = 'กรุณากรอกชื่อผู้ส่งคืน';
else $err = return_items_error($items);
if ($err) { flash('error', $err); header("Location: $to"); exit; }

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT * FROM cpr_loans WHERE ref_code = ? AND status = 1 FOR UPDATE");
    $st->execute([$ref]);
    $loan = $st->fetch();
    if (!$loan) throw new RuntimeException('ไม่พบรายการ หรือแจ้งคืนไปแล้ว');

    $err = return_items_for_loan_error($pdo, $loan, $items);
    if ($err) throw new RuntimeException($err);
    replace_return_items($pdo, $loan['id'], $items, false, $date);
    $update = $pdo->prepare("UPDATE cpr_loans SET status = 4, return_date = ?, returner_name = ?
        WHERE id = ? AND status = 1");
    $update->execute([$date, mb_substr($name, 0, 150), $loan['id']]);
    if ($update->rowCount() !== 1) throw new RuntimeException('สถานะรายการเปลี่ยนไปแล้ว');
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'เกิดข้อผิดพลาด กรุณาลองใหม่');
    header("Location: $to");
    exit;
}

flash('success', 'แจ้งคืนแล้ว กรุณาส่งอุปกรณ์ให้เจ้าหน้าที่ตรวจสอบและยืนยัน หากคืนบางส่วน ใบยืมจะยังคงเปิดอยู่จนกว่าจะคืนครบ');
header("Location: index.php?page=track&ref=$ref");
