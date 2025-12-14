<?php
// helpers.php
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_input() {
    $t = csrf_token();
    return '<input type="hidden" name="csrf_token" value="'.e($t).'">';
}
function csrf_verify($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', (string)$token);
}
