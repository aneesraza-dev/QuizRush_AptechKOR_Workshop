<?php
require __DIR__ . '/auth.php';
requireAdmin();
$awards = query("SELECT r.id, r.code, r.quiz_title, r.finished_at, p.final_rank, p.final_score, p.user_id, p.nickname
    FROM players p JOIN rooms r ON r.id = p.room_id
    WHERE r.phase = 'finished' AND p.final_rank <= 3 AND p.final_score > 0 ORDER BY r.id DESC, p.final_rank")->fetchAll();
pageTop('Awards', true);
?>
    <section class="card">
      <div class="scroll"><table>
        <tr><th>Student</th><th>Award</th><th>Quiz</th><th>Room</th><th>Score</th><th>Date</th><th>Certificate</th></tr>
        <?php foreach ($awards as $a): ?>
          <tr><td><?= avatarImg((int) $a['user_id']) ?><?= h($a['nickname']) ?></td><td><?= awardName((int) $a['final_rank']) ?></td><td><?= h($a['quiz_title']) ?></td><td><?= h($a['code']) ?></td><td><?= (int) $a['final_score'] ?></td>
            <td><?= h(date('d M Y', strtotime($a['finished_at']))) ?></td>
            <td><?php if ((int) $a['final_rank'] === 1): ?><a href="certificate.php?room=<?= (int) $a['id'] ?>">PDF</a><?php else: ?>-<?php endif ?></td></tr>
        <?php endforeach ?>
        <?php if (!$awards): ?><tr><td colspan="7">No awards yet.</td></tr><?php endif ?>
      </table></div>
    </section>
<?php pageBottom() ?>
