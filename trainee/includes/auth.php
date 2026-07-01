<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_trainee_logged_in() {
    return isset($_SESSION['trainee_id']);
}

function require_trainee_login() {
    if (!is_trainee_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function login_trainee($trainee) {
    $_SESSION['trainee_id'] = $trainee['id'];
    $_SESSION['trainee_name'] = $trainee['full_name'];
    $_SESSION['trainee_nic'] = $trainee['nic'] ?? $trainee['passport'];
}

function logout_trainee() {
    unset($_SESSION['trainee_id']);
    unset($_SESSION['trainee_name']);
    unset($_SESSION['trainee_nic']);
}
