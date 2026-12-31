<?php
require __DIR__ . '/auth.php';
$user = requireUser();
$rooms = activeRooms();
$mine = query('SELECT room_id FROM players WHERE user_id = ?', [$user['id']])->fetchAll(PDO::FETCH_COLUMN);
pageTop('Dashboard', false);
?>
    <section class="hero">
      <p>Welcome, <?= h($user['full_name']) ?></p>
      <h2>The stage is yours</h2>
      <a class="button" href="index.php">Enter room code</a>
    </section>
    <section class="card">
      <h2>Active rooms</h2>
      <div class="rooms">
        <?php foreach ($rooms as $r): ?>
          <article>
            <span class="badge <?= h($r['phase']) ?>"><?= $r['phase'] === 'lobby' ? 'Open' : 'In progress' ?></span>
            <h3><?= h($r['quiz_title']) ?></h3>
            <p><?= (int) $r['players'] ?> players</p>
            <?php if ($r['phase'] === 'lobby' || in_array($r['id'], $mine)): ?><a class="button" href="index.php?code=<?= h($r['code']) ?>"><?= in_array($r['id'], $mine) ? 'Rejoin' : 'Join' ?></a><?php endif ?>
          </article>
        <?php endforeach ?>
      </div>
      <?php if (!$rooms): ?><p class="muted">No active room right now.</p><?php endif ?>
    </section>
    <section class="card">
      <h2>Leaderboard</h2>
      <?php leaderboardHtml(rankings(), (int) $user['id'], 10) ?>
    </section>
    <script>setInterval(() => { const f = new FormData(); f.append('action', 'beat'); fetch('api.php', { method: 'POST', body: f }).then((r) => { if (r.status === 401) location.href = 'login.php'; }); }, 20000);
    setTimeout(() => { if (!document.querySelector('.menu[open]')) location.reload(); }, 15000);</script>
<?php pageBottom() ?>
