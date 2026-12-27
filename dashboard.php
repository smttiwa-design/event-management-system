<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
redirect(role_can(user()['role'], 'overview') ? 'admin/dashboard.php' : 'user-dashboard.php');
