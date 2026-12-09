<?php
/*
 * logout.php - only works by POST with a CSRF token,
 * so another website cannot log our users out with a simple link.
 */
require __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();
log_out();
redirect('login.php?loggedout=1');
