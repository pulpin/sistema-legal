<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: ../sistema-legal/");
        exit();
    }
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function isAdmin() {
    return getUserRole() === 'admin';
}

function isSecretario() {
    return getUserRole() === 'secretario';
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header("Location: ../dashboard.php");
        exit();
    }
}

// Función para verificar permisos en páginas financieras
function checkFinancialAccess() {
    if (!isAdmin()) {
        $_SESSION['error'] = "No tienes permisos para acceder a esta sección";
        header("Location: dashboard.php");
        exit();
    }
}
?>