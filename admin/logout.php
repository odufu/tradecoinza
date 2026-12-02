<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

logout_user();
session_start();
flash('success', 'Signed out of the Admin Console.');
redirect('admin/login.php');
