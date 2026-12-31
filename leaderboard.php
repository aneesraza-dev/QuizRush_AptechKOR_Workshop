<?php
require __DIR__ . '/auth.php';
startSession(); // public page: login zaroori nahi
$user = currentUser();
pageTop('Leaderboard', $user ? $user['role'] === 'admin' : null);
?>
    <section class="card"><?php leaderboardHtml(rankings(), (int) ($user['id'] ?? 0)) ?></section>
<?php pageBottom() ?>
