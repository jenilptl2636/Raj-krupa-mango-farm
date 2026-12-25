<?php
// App start screen: choose a login.
require_once __DIR__ . '/../config/database.php';
?><!doctype html>
<html lang="gu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#06170d">
<title>Raj Krupa Mango Farm App</title>
<link rel="manifest" href="customer.webmanifest">
<style>
body{margin:0;min-height:100vh;display:grid;place-content:center;justify-items:center;gap:14px;text-align:center;padding:24px;background:#06170d;color:#fff;font-family:system-ui,sans-serif}
a{display:block;width:260px;padding:14px;border-radius:14px;background:#ffc21c;color:#111;font-weight:700;text-decoration:none}
p{max-width:320px;margin:0;color:#cfe0d3;line-height:1.6}
</style>
</head>
<body>
<h1>રાજ કૃપા મેંગો ફાર્મ</h1>
<p>તમારું લોગિન પસંદ કરો</p>
<a href="../customer/login.php">Customer</a>
<a href="../admin/login.php">Staff</a>
<a href="../admin/login.php">Admin</a>
<a href="../admin/login.php">Super Admin</a>
<a href="../admin/login.php">Owner</a>
<p>ફોનમાં એપ ઉમેરવા: Chrome મેનુ (⋮) → "Add to Home screen".</p>
</body>
</html>
