<?php
require __DIR__ . '/auth.php';
requireAdmin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    if (($_POST['do'] ?? '') === 'create') {
        $quizId = (int) ($_POST['quiz_id'] ?? 0);
        db()->beginTransaction();
        $title = query('SELECT title FROM quizzes WHERE id = ?', [$quizId])->fetchColumn();
        $questions = query('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id', [$quizId])->fetchAll();
        $roomId = 0;
        for ($try = 0; $title !== false && $questions && $try < 20 && !$roomId; $try++) {
            try {
                query('INSERT INTO rooms (code, quiz_title) VALUES (?, ?)', [(string) random_int(100000, 999999), $title]);
                $roomId = (int) db()->lastInsertId();
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
            }
        }
        if ($roomId) {
            foreach ($questions as $i => $q) {
                query('INSERT INTO room_questions (room_id, position, question_text, choice_a, choice_b, choice_c, choice_d, correct) VALUES (?,?,?,?,?,?,?,?)',
                    [$roomId, $i + 1, $q['question_text'], $q['choice_a'], $q['choice_b'], $q['choice_c'], $q['choice_d'], $q['correct']]);
            }
            db()->commit();
            header('Location: rooms.php?new=' . $roomId); // refresh par dobara room nahi banta
            exit;
        }
        db()->rollBack();
        $error = 'Choose a quiz that has at least one question.';
    } elseif (($_POST['do'] ?? '') === 'close') { // sirf adhoora room hata sakte hain
        $id = (int) ($_POST['room_id'] ?? 0);
        db()->beginTransaction();
        if (query("SELECT 1 FROM rooms WHERE id = ? AND phase <> 'finished' FOR UPDATE", [$id])->fetchColumn()) {
            query('DELETE a FROM answers a JOIN players p ON p.id = a.player_id WHERE p.room_id = ?', [$id]);
            query('DELETE FROM players WHERE room_id = ?', [$id]);
            query('DELETE FROM room_questions WHERE room_id = ?', [$id]);
            query('DELETE FROM rooms WHERE id = ?', [$id]);
        }
        db()->commit();
        header('Location: rooms.php');
        exit;
    }
}

$quizzes = query('SELECT z.id, z.title, COUNT(q.id) AS n FROM quizzes z JOIN questions q ON q.quiz_id = z.id GROUP BY z.id, z.title ORDER BY z.title')->fetchAll();
$rooms = query('SELECT r.id, r.code, r.quiz_title, r.phase, (SELECT COUNT(*) FROM players p WHERE p.room_id = r.id) AS players
    FROM rooms r WHERE r.phase <> \'finished\' ORDER BY r.id DESC')->fetchAll();
pageTop('Rooms', true);
?>
    <?php if ($error): ?><p class="alert"><?= h($error) ?></p><?php endif ?>
    <form method="post" class="card narrow">
      <?= csrfField() ?>
      <label>Choose a quiz
        <select name="quiz_id">
          <?php foreach ($quizzes as $z): ?><option value="<?= (int) $z['id'] ?>"><?= h($z['title']) ?> (<?= (int) $z['n'] ?> questions)</option><?php endforeach ?>
        </select></label>
      <button name="do" value="create">Create new room</button>
    </form>
    <p><a class="button" href="import.php">Import Quiz from CSV</a></p>
    <section class="card">
      <h2>Active rooms</h2>
      <div class="scroll"><table>
        <tr><th>Code</th><th>Quiz</th><th>Status</th><th>Players</th><th></th></tr>
        <?php foreach ($rooms as $r): ?>
          <tr<?= (int) ($_GET['new'] ?? 0) === (int) $r['id'] ? ' class="new"' : '' ?>>
            <td><b><?= h($r['code']) ?></b></td><td><?= h($r['quiz_title']) ?></td><td><span class="badge <?= h($r['phase']) ?>"><?= h(ucfirst($r['phase'])) ?></span></td><td><?= (int) $r['players'] ?></td>
            <td class="actions"><?php if ($r['phase'] === 'lobby'): ?><a class="button" href="import.php?room=<?= (int) $r['id'] ?>">Import CSV</a><?php endif ?>
              <a class="button" href="host.php?room=<?= (int) $r['id'] ?>" target="room<?= (int) $r['id'] ?>">Open</a>
              <?php if ($r['phase'] !== 'finished'): ?><form method="post" onsubmit="return confirm('Close this room?')"><?= csrfField() ?><input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>"><button class="ghost" name="do" value="close">Close</button></form><?php endif ?></td></tr>
        <?php endforeach ?>
        <?php if (!$rooms): ?><tr><td colspan="5">No rooms yet.</td></tr><?php endif ?>
      </table></div>
    </section>
<?php pageBottom() ?>
