<?php
require __DIR__ . '/inc/bootstrap.php';
if (is_post()) {
    verify_csrf();
    $_SESSION = [];
    session_destroy();
}
header('Location: ' . url(''));
