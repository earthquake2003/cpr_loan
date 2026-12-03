<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php?page=loans'); exit; }
$id = (int)($_POST['id'] ?? 0);
$date = $_POST['return_date'] ?? '';
$name = trim($_POST['returner_name'] ?? '');
$items = collect_return_items($_POST);
$err = '';
if (!valid_date($date) || $date > date('Y-m-d')) $err = 'วันที่คืนไม่ถูกต้อง';
elseif ($name === '') $err = 'กรุณากรอกชื่อผู้ส่งคืน';
else $err = return_items_error($items);
if ($err) { flash('error', $err); header("Location: index.php?page=return_form&id=$id"); exit; }

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT * FROM cpr_loans WHERE id = ? AND status IN (1,4) FOR UPDATE");
    $st->execute([$id]);
    $loan = $st->fetch();
    if (!$loan) throw new RuntimeException('ไม่พบรายการ หรือรับคืนไปแล้ว');

    $pendingItems = null;
    if ((int)$loan['status'] === 4) {
        $pendingSt = $pdo->prepare("SELECT item_name, qty FROM cpr_return_items
            WHERE loan_id = ? AND is_confirmed = 0 FOR UPDATE");
        $pendingSt->execute([$id]);
        $pendingItems = $pendingSt->fetchAll();
        if (!$pendingItems) throw new RuntimeException('ไม่พบรายการแจ้งคืนที่รอยืนยัน');
    }

    $err = return_items_for_loan_error($pdo, $loan, $items, $pendingItems);
    if ($err) throw new RuntimeException($err);
    $limits = loan_return_limits($pdo, $loan);
    $returnedCprQty = (int)$loan['returned_cpr_qty'];
    $damagedManikinIds = [];
    $lostManikinIds = [];

    foreach ($items as $item) {
        $limit = $limits[$item['name']];
        if ($limit['kind'] === 'manikin') {
            $markReturned = $pdo->prepare("UPDATE cpr_loan_manikins SET is_returned = 1
                WHERE loan_id = ? AND manikin_id = ? AND is_returned = 0");
            $markReturned->execute([$id, $limit['id']]);
            if ($markReturned->rowCount() !== 1) throw new RuntimeException('สถานะหุ่นเปลี่ยนไปแล้ว');
            $returnedCprQty++;
            if ($item['cond'] === 2) $damagedManikinIds[] = $limit['id'];
            if ($item['cond'] === 3) $lostManikinIds[] = $limit['id'];
        } elseif ($limit['kind'] === 'cpr') {
            $returnedCprQty += $item['qty'];
        } elseif ($limit['kind'] === 'item') {
            $itemSt = $pdo->prepare("SELECT id, qty, returned_qty FROM cpr_loan_items
                WHERE loan_id = ? AND item_name = ? AND returned_qty < qty ORDER BY id FOR UPDATE");
            $itemSt->execute([$id, $item['name']]);
            $remaining = $item['qty'];
            $updateItem = $pdo->prepare('UPDATE cpr_loan_items SET returned_qty = returned_qty + ? WHERE id = ?');
            foreach ($itemSt->fetchAll() as $loanItem) {
                $qty = min($remaining, (int)$loanItem['qty'] - (int)$loanItem['returned_qty']);
                if ($qty > 0) {
                    $updateItem->execute([$qty, $loanItem['id']]);
                    $remaining -= $qty;
                }
                if ($remaining === 0) break;
            }
            if ($remaining > 0) throw new RuntimeException('จำนวนอุปกรณ์เปลี่ยนไปแล้ว');
        }
    }

    $markRepair = $pdo->prepare('UPDATE cpr_manikins SET is_repair = 1 WHERE id = ?');
    foreach ($damagedManikinIds as $manikinId) $markRepair->execute([$manikinId]);
    $markLost = $pdo->prepare('UPDATE cpr_manikins SET is_active = 0, is_repair = 0 WHERE id = ?');
    foreach ($lostManikinIds as $manikinId) $markLost->execute([$manikinId]);

    $itemOutstandingSt = $pdo->prepare("SELECT COALESCE(SUM(GREATEST(qty - returned_qty, 0)), 0)
        FROM cpr_loan_items WHERE loan_id = ?");
    $itemOutstandingSt->execute([$id]);
    $itemOutstanding = (int)$itemOutstandingSt->fetchColumn();
    $cprOutstanding = max(0, (int)$loan['cpr_qty'] - $returnedCprQty);
    $newStatus = $cprOutstanding === 0 && $itemOutstanding === 0 ? 2 : 1;
    replace_return_items($pdo, $id, $items, true, $date);
    $update = $pdo->prepare("UPDATE cpr_loans
        SET status = ?, returned_cpr_qty = ?, return_date = ?, returner_name = ?, receiver_name = ?
        WHERE id = ? AND status IN (1,4)");
    $update->execute([$newStatus, $returnedCprQty, $date, mb_substr($name, 0, 150), current_user(), $id]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'เกิดข้อผิดพลาด กรุณาลองใหม่');
    header("Location: index.php?page=return_form&id=$id");
    exit;
}

if ($newStatus === 2) {
    flash('success', 'รับคืนอุปกรณ์ครบแล้ว');
} else {
    $remainingParts = [];
    if ($cprOutstanding > 0) $remainingParts[] = "หุ่น CPR {$cprOutstanding} ตัว";
    if ($itemOutstanding > 0) $remainingParts[] = "อุปกรณ์เพิ่มเติม {$itemOutstanding} ชิ้น";
    flash('warning', 'รับคืนบางส่วนแล้ว ยังคืนไม่ครบ เหลือ' . implode(' และ', $remainingParts));
}
header("Location: index.php?page=loan_view&id=$id");
