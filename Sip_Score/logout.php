<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/includes/auth.php';

logout_user();
session_start();
set_flash('success', 'You have been signed out.');
header('Location: index.php');
exit;
