<?php
require_once __DIR__ . '/../config/app.php';
logout_customer_session();
header("Location: " . app_url('index.php'));
exit();
