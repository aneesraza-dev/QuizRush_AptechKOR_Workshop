<?php
require __DIR__ . '/auth.php';
startSession();
$loggedIn = (bool) currentUser(); // bina login sirf initials, photo nahi
session_write_close();
$row = query('SELECT full_name, avatar FROM users WHERE id = ?', [(int) ($_GET['u'] ?? 0)])->fetch();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=30');
if ($loggedIn && $row && $row['avatar'] !== null) {
    header('Content-Type: image/jpeg');
    echo $row['avatar'];
    exit;
}
// Default picture: naam ke letters (Anees Raza = AR, aneesraza = AN)
$words = preg_split('/\s+/', trim($row['full_name'] ?? '?'));
$letters = strtoupper(count($words) > 1 ? $words[0][0] . $words[1][0] : substr($words[0], 0, 2));
header('Content-Type: image/svg+xml');
echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#f5a01d"/>'
    . '<text x="50" y="52" dominant-baseline="middle" text-anchor="middle" font-family="Arial" font-weight="bold" font-size="40" fill="#1f1f22">' . h($letters) . '</text></svg>';
