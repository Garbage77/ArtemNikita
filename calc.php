<?php
/**
 * Лабораторная работа 4, вариант 14.
 * Веб-сервис расчёта пути при равноускоренном движении.
 *   S = (V^2 - V0^2) / (2a),  t = (V - V0) / a
 * Запрос:  GET calc.php?v0=..&v=..&a=..
 * Ответ:   JSON {"status":"ok","res":{"s":..,"t":..}}
 *          или {"status":"error","code":"..","message":".."}
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const MAX_SPEED = 299792458;   // м/с, предел скорости (скорость света)
const MAX_ACCEL = 1000000;     // м/с^2

function fail(int $http, string $code, string $message): void {
    http_response_code($http);
    echo json_encode(['status' => 'error', 'code' => $code, 'message' => $message],
        JSON_UNESCAPED_UNICODE);
    exit;
}

/** Приём и проверка одного числового параметра (контроллер). */
function readNumber(string $name): float {
    if (!isset($_GET[$name]) || trim($_GET[$name]) === '') {
        fail(400, 'empty', "Не передан параметр $name");
    }
    $raw = str_replace(',', '.', trim((string)$_GET[$name]));
    if (!preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $raw)) {
        fail(400, 'format', "Параметр $name не является числом");
    }
    return (float)$raw;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail(405, 'method', 'Разрешён только метод GET');
}

$v0 = readNumber('v0');
$v  = readNumber('v');
$a  = readNumber('a');

if (abs($v0) > MAX_SPEED || abs($v) > MAX_SPEED) {
    fail(422, 'range', 'Скорость по модулю не должна превышать ' . MAX_SPEED . ' м/с');
}
if (abs($a) > MAX_ACCEL) {
    fail(422, 'range', 'Ускорение по модулю не должно превышать ' . MAX_ACCEL . ' м/с²');
}
if ($a == 0.0) {
    fail(422, 'zero_accel', 'Ускорение не может быть равно 0');
}

// Модель: вычисления
$dv = $v - $v0;
if ($dv == 0.0) {
    fail(422, 'equal_speeds', 'При равных скоростях путь без времени рассчитать нельзя');
}
if ($dv > 0 && $a < 0) {
    fail(422, 'sign', 'Тело разгоняется: ускорение должно быть больше 0');
}
if ($dv < 0 && $a > 0) {
    fail(422, 'sign', 'Тело тормозит: ускорение должно быть меньше 0');
}

if ($v0 * $v < 0) {
    // Смена направления движения: полный путь = путь до остановки + путь после
    $s = ($v0 * $v0) / (2 * abs($a)) + ($v * $v) / (2 * abs($a));
} else {
    $s = abs(($v * $v - $v0 * $v0) / (2 * $a));
}
$t = $dv / $a;

if (!is_finite($s) || !is_finite($t)) {
    fail(422, 'overflow', 'Результат выходит за допустимые пределы');
}

// View: ответ клиенту
echo json_encode([
    'status' => 'ok',
    'res'    => ['s' => round($s, 4), 't' => round($t, 4)],
], JSON_UNESCAPED_UNICODE);
