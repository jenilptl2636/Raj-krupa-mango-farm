<?php
/**
 * db_connect.php - Backward-compatible database bootstrap.
 */
require_once __DIR__ . '/config/database.php';
$conn = get_db_connection();
