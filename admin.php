<?php
require __DIR__ . '/auth.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // student ka phansa hua login kholna
    checkCsrf();
    query("UPDATE users SET session_token = NULL WHERE id = ? AND role = 'user'", [(int) ($_POST['user_id'] ?? 0)]);
    header('Location: admin.php');
    exit;
}
$count = fn(string $sql) => (int) query($sql)->fetchColumn();
$stats = [
    'Quizzes' => $count('SELECT COUNT(*) FROM quizzes'),
    'Questions' => $count('SELECT COUNT(*) FROM questions'),
    'Students' => $count("SELECT COUNT(*) FROM users WHERE role = 'user'"),
    'Games played' => $count("SELECT COUNT(*) FROM rooms WHERE phase = 'finished'"),
];
$games = query("SELECT r.id, r.quiz_title, r.finished_at, p.nickname, p.final_score FROM rooms r
    LEFT JOIN players p ON p.room_id = r.id AND p.final_rank = 1
    WHERE r.phase = 'finished' ORDER BY r.id DESC LIMIT 10")->fetchAll();
$students = query("SELECT u.id, u.full_name, u.username,
    u.session_token IS NOT NULL AND u.last_seen > NOW() - INTERVAL " . ONLINE_SECONDS . " SECOND AS online,
    COUNT(r.id) AS played, COALESCE(SUM(p.final_rank = 1 AND p.final_score > 0), 0) AS wins
    FROM users u LEFT JOIN players p ON p.user_id = u.id LEFT JOIN rooms r ON r.id = p.room_id AND r.phase = 'finished'
    WHERE u.role = 'user' GROUP BY u.id ORDER BY wins DESC, u.full_name")->fetchAll();
pageTop('Dashboard', true);
?>
    <div class="stats">
      <?php foreach ($stats as $label => $n): ?><div class="card"><b><?= $n ?></b><span><?= $label ?></span></div><?php endforeach ?>
    </div>
    <p><a class="button" href="bank.php">Add quiz</a> <a class="button" href="rooms.php">Create room</a></p>
    <section class="card">
      <h2>Active rooms</h2>
      <div class="rooms">
        <?php foreach (activeRooms() as $r): ?>
          <article>
            <span class="badge <?= h($r['phase']) ?>"><?= h(ucfirst($r['phase'])) ?></span>
            <h3><?= h($r['quiz_title']) ?></h3>
            <p><b><?= h($r['code']) ?></b> · <?= (int) $r['players'] ?> players</p>
            <a class="button" href="host.php?room=<?= (int) $r['id'] ?>" target="room<?= (int) $r['id'] ?>">Open</a>
          </article>
        <?php endforeach ?>
      </div>
      <?php if (!activeRooms()): ?><p class="muted">No active room. Create one.</p><?php endif ?>
    </section>
    <section class="card">
      <h2>Leaderboard</h2>
      <?php leaderboardHtml(rankings(), 0, 10) ?>
      <p><a href="leaderboard.php">Public leaderboard page</a></p>
    </section>
    <section class="card">
      <h2>Recent games</h2>
      <div class="scroll"><table>
        <tr><th>Quiz</th><th>Date</th><th>Winner</th><th>Score</th><th>Certificate</th></tr>
        <?php foreach ($games as $g): ?>
          <tr><td><?= h($g['quiz_title']) ?></td><td><?= h(date('d M Y', strtotime($g['finished_at']))) ?></td><td><?= h($g['nickname'] ?? '-') ?></td><td><?= (int) $g['final_score'] ?></td>
            <td><?php if ($g['final_score'] > 0): ?><a href="certificate.php?room=<?= (int) $g['id'] ?>">PDF</a><?php else: ?>-<?php endif ?></td></tr>
        <?php endforeach ?>
        <?php if (!$games): ?><tr><td colspan="5">No finished games yet.</td></tr><?php endif ?>
      </table></div>
    </section>
    <section class="card">
      <h2>Students</h2>
      <div class="scroll"><table>
        <tr><th>Name</th><th>Username</th><th>Played</th><th>Wins</th><th>Login</th></tr>
        <?php foreach ($students as $s): ?>
          <tr><td><?= h($s['full_name']) ?></td><td><?= h($s['username']) ?></td><td><?= (int) $s['played'] ?></td><td><?= (int) $s['wins'] ?></td>
            <td><?php if ($s['online']): ?><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= (int) $s['id'] ?>"><button class="ghost">Force logout</button></form><?php else: ?>Offline<?php endif ?></td></tr>
        <?php endforeach ?>
        <?php if (!$students): ?><tr><td colspan="5">No students yet.</td></tr><?php endif ?>
      </table></div>
    </section>
<?php pageBottom() ?>
