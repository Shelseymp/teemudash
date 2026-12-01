<?php
/** logout.php — ends the session and returns to the login page. */
require_once __DIR__ . '/includes/auth.php';
logout_user();
redirect('index.php?loggedout=1');
