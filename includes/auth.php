<?php
require_once __DIR__ . '/session.php';

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (($_SESSION['account_type'] ?? '') !== 'admin') {
        header('Location: index.php');
        exit;
    }
}

function is_verified_student(): bool {
    return !empty($_SESSION['user_id'])
        && ($_SESSION['account_type'] ?? '') === 'student'
        && ($_SESSION['verification_status'] ?? '') === 'verified';
}
