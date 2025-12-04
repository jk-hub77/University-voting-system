<?php

session_start();

function require_student() {
    if (!isset($_SESSION['student_id'])) {
        // If you want to preserve a redirect location: store current URL
        header('Location: PHPlogin.php');
        exit;
    }
}

function current_student_id() {
    return $_SESSION['student_id'] ?? null;
}

