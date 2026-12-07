<?php
function load_loan_report_data($pdo, $from, $to) {
    $st = $pdo->prepare("SELECT l.*,
            COALESCE((SELECT GROUP_CONCAT(lm.manikin_name ORDER BY lm.manikin_name SEPARATOR ', ')
                FROM cpr_loan_manikins lm WHERE lm.loan_id = l.id), '') AS manikin_names,
            COALESCE((SELECT GROUP_CONCAT(CONCAT(li.item_name, ' x ', li.qty,
                    IF(li.returned_qty > 0, CONCAT(' (คืนแล้ว ', li.returned_qty, ')'), ''))
                    ORDER BY li.id SEPARATOR ', ')
                FROM cpr_loan_items li WHERE li.loan_id = l.id), '') AS extra_items,
            COALESCE(l.due_date, l.date_to) AS effective_due_date
        FROM cpr_loans l
        WHERE l.loan_date >= ? AND l.loan_date <= ?
        ORDER BY l.loan_date DESC, l.id DESC");
    $st->execute([$from, $to]);
    $loans = $st->fetchAll();

    $statusCounts = array_fill_keys(array_keys(STATUS), 0);
    $summary = [
        'loan_count' => count($loans),
        'cpr_qty' => 0,
        'returned_count' => 0,
        'overdue_count' => 0,
        'average_return_days' => null,
        'status_counts' => $statusCounts,
    ];
    $departments = [];
    $returnDays = [];
    $today = date('Y-m-d');

    foreach ($loans as $loan) {
        $status = (int)$loan['status'];
        $qty = (int)$loan['cpr_qty'];
        $department = trim((string)$loan['department']) ?: 'ไม่ระบุหน่วยงาน';
        $isOverdue = $status === 1 && $loan['effective_due_date'] < $today;

        $summary['cpr_qty'] += $qty;
        if (array_key_exists($status, $summary['status_counts'])) {
            $summary['status_counts'][$status]++;
        }
        if ($isOverdue) $summary['overdue_count']++;
        if ($status === 2) {
            $summary['returned_count']++;
            if ($loan['return_date']) {
                $returnDays[] = (int)((strtotime($loan['return_date']) - strtotime($loan['date_from'])) / 86400) + 1;
            }
        }

        if (!isset($departments[$department])) {
            $departments[$department] = ['department' => $department, 'loan_count' => 0, 'cpr_qty' => 0, 'overdue_count' => 0];
        }
        $departments[$department]['loan_count']++;
        $departments[$department]['cpr_qty'] += $qty;
        if ($isOverdue) $departments[$department]['overdue_count']++;
    }

    if ($returnDays) $summary['average_return_days'] = array_sum($returnDays) / count($returnDays);
    $departments = array_values($departments);
    usort($departments, static function ($a, $b) {
        return ($b['loan_count'] <=> $a['loan_count']) ?: strcmp($a['department'], $b['department']);
    });

    $manikinSt = $pdo->prepare("SELECT lm.manikin_name, COUNT(*) AS loan_count
        FROM cpr_loan_manikins lm
        JOIN cpr_loans l ON l.id = lm.loan_id
        WHERE l.loan_date >= ? AND l.loan_date <= ?
        GROUP BY lm.manikin_id, lm.manikin_name
        ORDER BY loan_count DESC, lm.manikin_name");
    $manikinSt->execute([$from, $to]);

    return [
        'loans' => $loans,
        'summary' => $summary,
        'departments' => $departments,
        'manikins' => $manikinSt->fetchAll(),
    ];
}
