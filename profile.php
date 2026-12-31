<?php
require __DIR__ . '/auth.php';
$user = requireUser();
$games = query("SELECT r.id, r.quiz_title, r.finished_at, p.final_rank, p.final_score FROM players p
    JOIN rooms r ON r.id = p.room_id WHERE p.user_id = ? AND r.phase = 'finished' ORDER BY r.id DESC", [$user['id']])->fetchAll();
$won = fn(array $g) => (int) $g['final_rank'] === 1 && $g['final_score'] > 0;
$stats = [
    'Games' => count($games),
    'Wins' => count(array_filter($games, $won)),
    'Total points' => array_sum(array_column($games, 'final_score')),
    'Best score' => $games ? max(array_column($games, 'final_score')) : 0,
];
pageTop('My Profile', false);
?>
    <p><?= avatarImg((int) $user['id'], 'avatar big') ?></p>
    <p><b><?= h($user['full_name']) ?></b> (@<?= h($user['username']) ?>)</p>
    <div class="stats">
      <?php foreach ($stats as $label => $n): ?><div class="card"><b><?= (int) $n ?></b><span><?= $label ?></span></div><?php endforeach ?>
    </div>
    <section class="card">
      <h2>My games</h2>
      <div class="scroll"><table>
        <tr><th>Quiz</th><th>Date</th><th>Rank</th><th>Award</th><th>Score</th><th>Certificate</th></tr>
        <?php foreach ($games as $g): ?>
          <tr><td><?= h($g['quiz_title']) ?></td><td><?= h(date('d M Y', strtotime($g['finished_at']))) ?></td><td><?= (int) $g['final_rank'] ?></td><td><?= $g['final_score'] > 0 ? awardName((int) $g['final_rank']) : '' ?></td><td><?= (int) $g['final_score'] ?></td>
            <td><?php if ($won($g)): ?><a href="certificate.php?room=<?= (int) $g['id'] ?>">Download PDF</a><?php else: ?>-<?php endif ?></td></tr>
        <?php endforeach ?>
        <?php if (!$games): ?><tr><td colspan="6">Play your first game.</td></tr><?php endif ?>
      </table></div>
    </section>
    <script>setInterval(() => { const f = new FormData(); f.append('action', 'beat'); fetch('api.php', { method: 'POST', body: f }).then((r) => { if (r.status === 401) location.href = 'login.php'; }); }, 20000);</script>
<?php pageBottom() ?>
