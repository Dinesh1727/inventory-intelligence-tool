<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();
// Reuse edit form for the "Add" page
$_GET['id'] = 0;
include __DIR__ . '/edit.php';
