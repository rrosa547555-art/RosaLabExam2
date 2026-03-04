<?php
/*
 * csrf.php – CSRF Protection Utilities
 * Generates, renders, and validates anti-CSRF tokens.
 */

function generate_csrf_token(): string {
    if (!isset($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): void {
    $t = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '">';
}

function validate_csrf_token(string $submitted): bool {
    if (!isset($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '' || $submitted === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}
