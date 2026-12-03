<?php
header('Content-Type: application/json; charset=utf-8');
$f = $_GET['from'] ?? ''; $t = $_GET['to'] ?? '';
if (!valid_date($f) || !valid_date($t) || $t < $f) { echo json_encode(['error' => 'bad date']); exit; }
$manikins = cpr_available_manikins($pdo, $f, $t);
echo json_encode([
    'total' => cpr_total($pdo),
    'available' => count($manikins),
    'unnamed_reserved' => cpr_legacy_reserved($pdo, $f, $t),
    'manikins' => array_map(static function ($manikin) {
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$manikin['color'])
            ? strtoupper($manikin['color'])
            : '#2563EB';
        return [
            'id' => (int)$manikin['id'],
            'name' => $manikin['name'],
            'color' => $color,
        ];
    }, $manikins),
], JSON_UNESCAPED_UNICODE);
