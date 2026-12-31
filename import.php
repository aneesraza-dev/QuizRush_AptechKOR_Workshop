<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/csv.php';
requireAdmin();

if (isset($_GET['sample'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="quiz-sample.csv"');
    echo implode(',', array_keys(CSV_COLUMNS)) . "\r\nWhat is PHP?,Language,Database,Browser,OS,A\r\nWhat is HTML?,Programming Language,Markup Language,Database,Server,B\r\n";
    exit;
}

// Room diya ho to us room mein, warna Quiz Bank mein
$roomId = (int) ($_GET['room'] ?? 0);
$room = $roomId ? query('SELECT * FROM rooms WHERE id = ?', [$roomId])->fetch() : null;
if ($roomId && (!$room || $room['phase'] !== 'lobby')) {
    header('Location: rooms.php');
    exit;
}

function existingKeys(int $roomId, int $quizId): array
{
    $st = $roomId
        ? query('SELECT question_text FROM room_questions WHERE room_id = ?', [$roomId])
        : query('SELECT question_text FROM questions WHERE quiz_id = ?', [$quizId]);
    return array_flip(array_map('questionKey', $st->fetchAll(PDO::FETCH_COLUMN)));
}

$error = '';
$done = '';
$preview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST) { // post_max_size se bari file
        $error = 'File is too large (maximum 200 KB).';
    } else {
        checkCsrf();
    }
    $do = (string) ($_POST['do'] ?? '');

    if ($do === 'preview') {
        unset($_SESSION['import']);
        $quizId = $roomId ? 0 : (int) ($_POST['quiz_id'] ?? 0);
        $title = $roomId ? $room['quiz_title'] : trim((string) ($_POST['title'] ?? ''));
        $file = $_FILES['csv'] ?? null;
        try {
            if (!$roomId && $quizId) {
                $title = query('SELECT title FROM quizzes WHERE id = ?', [$quizId])->fetchColumn();
                if ($title === false) {
                    throw new RuntimeException('Quiz not found.');
                }
            } elseif (!$roomId) {
                if ($title === '' || mb_strlen($title) > 80) {
                    throw new RuntimeException('Choose a quiz, or type a new quiz name (1 to 80 characters).');
                }
                if (query('SELECT 1 FROM quizzes WHERE title = ?', [$title])->fetchColumn()) {
                    throw new RuntimeException('A quiz with this name already exists. Select it from the list.');
                }
            }
            if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                throw new RuntimeException('Choose a CSV file (maximum 200 KB).');
            }
            if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
                throw new RuntimeException('Incorrect file format. Upload a .csv file.');
            }
            $rows = parseQuizCsv($file['tmp_name']);
            $have = existingKeys($roomId, $quizId);
            foreach ($rows as &$r) {
                if (!$r['error'] && isset($have[questionKey($r['question'])])) {
                    $r['error'] = 'Already exists. It will be skipped.';
                }
            }
            unset($r);
            $preview = $_SESSION['import'] = ['token' => bin2hex(random_bytes(8)), 'room' => $roomId, 'quiz' => $quizId, 'title' => $title, 'rows' => $rows];
        } catch (RuntimeException $e) {
            if ($e instanceof PDOException) {
                throw $e;
            }
            $error = $e->getMessage();
        }
    } elseif ($do === 'import') {
        $job = $_SESSION['import'] ?? null;
        if (!$job || $job['room'] !== $roomId || !hash_equals($job['token'], (string) ($_POST['token'] ?? ''))) {
            $error = 'This preview has expired. Upload the file again.';
        } else {
            try {
                db()->beginTransaction();
                $quizId = $job['quiz'];
                // lock: beech mein game start ya quiz delete na ho
                if ($roomId) {
                    if (query('SELECT phase FROM rooms WHERE id = ? FOR UPDATE', [$roomId])->fetchColumn() !== 'lobby') {
                        throw new RuntimeException('The game has already started. Nothing was imported.');
                    }
                } elseif ($quizId) {
                    if (!query('SELECT id FROM quizzes WHERE id = ? FOR UPDATE', [$quizId])->fetchColumn()) {
                        throw new RuntimeException('Quiz not found. Nothing was imported.');
                    }
                } else {
                    query('INSERT INTO quizzes (title) VALUES (?)', [$job['title']]);
                    $quizId = (int) db()->lastInsertId();
                }
                $have = existingKeys($roomId, $quizId);
                $position = $roomId ? (int) query('SELECT COALESCE(MAX(position), 0) FROM room_questions WHERE room_id = ?', [$roomId])->fetchColumn() : 0;
                $count = 0;
                foreach ($job['rows'] as $i => $r) {
                    if ($r['error'] || isset($have[questionKey($r['question'])])) {
                        continue;
                    }
                    $correct = (string) ($_POST['correct'][$i] ?? '');
                    if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                        continue; // admin ne "Skip" chuna
                    }
                    $values = [$r['question'], $r['option_a'], $r['option_b'], $r['option_c'], $r['option_d'], $correct];
                    if ($roomId) {
                        query('INSERT INTO room_questions (question_text, choice_a, choice_b, choice_c, choice_d, correct, room_id, position) VALUES (?,?,?,?,?,?,?,?)',
                            [...$values, $roomId, ++$position]);
                    } else {
                        query('INSERT INTO questions (question_text, choice_a, choice_b, choice_c, choice_d, correct, quiz_id) VALUES (?,?,?,?,?,?,?)',
                            [...$values, $quizId]);
                    }
                    $count++;
                }
                if (!$count) {
                    throw new RuntimeException('No new valid questions to import.');
                }
                db()->commit();
                unset($_SESSION['import']);
                $done = "$count question" . ($count === 1 ? '' : 's') . " imported successfully into \"{$job['title']}\". Skipped: " . (count($job['rows']) - $count) . '.';
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                error_log('QuizRush import: ' . $e->getMessage());
                $error = $e instanceof RuntimeException && !$e instanceof PDOException ? $e->getMessage() : 'Import failed. Nothing was saved.';
            }
        }
    }
}

$quizzes = $roomId ? [] : query('SELECT id, title FROM quizzes ORDER BY title')->fetchAll();
$selected = (int) ($_POST['quiz_id'] ?? $_GET['quiz'] ?? 0);
pageTop('Import Quiz from CSV', true);
?>
    <?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif ?>
    <?php if ($done): ?><p class="alert" role="status"><?= h($done) ?></p><?php endif ?>
    <form method="post" enctype="multipart/form-data" class="card narrow">
      <?= csrfField() ?>
      <?php if ($roomId): ?>
        <p>Room <b><?= h($room['code']) ?></b>: <?= h($room['quiz_title']) ?></p>
      <?php else: ?>
        <label>Quiz <select name="quiz_id"><option value="0">New quiz</option>
          <?php foreach ($quizzes as $z): ?><option value="<?= (int) $z['id'] ?>"<?= $selected === (int) $z['id'] ? ' selected' : '' ?>><?= h($z['title']) ?></option><?php endforeach ?></select></label>
        <label>New quiz name (only for a new quiz) <input name="title" maxlength="80"></label>
      <?php endif ?>
      <label>CSV file <input type="file" name="csv" accept=".csv,text/csv" required></label>
      <button name="do" value="preview">Preview questions</button>
      <p><a href="import.php?sample=1">Download sample CSV</a></p>
    </form>
    <?php if ($preview): ?>
      <form method="post" class="card">
        <?= csrfField() ?><input type="hidden" name="token" value="<?= h($preview['token']) ?>">
        <h2>Preview: <?= h($preview['title']) ?></h2>
        <div class="scroll"><table>
          <tr><th>Row</th><th>Question and options</th><th>Correct</th></tr>
          <?php foreach ($preview['rows'] as $i => $r): ?>
            <tr><td><?= (int) $r['number'] ?></td>
              <td><b><?= h($r['question']) ?></b><br><span class="muted">A. <?= h($r['option_a']) ?><br>B. <?= h($r['option_b']) ?><br>C. <?= h($r['option_c']) ?><br>D. <?= h($r['option_d']) ?></span>
                <?php if ($r['error']): ?><p class="alert"><?= h($r['error']) ?></p><?php elseif ($r['badAnswer']): ?><p class="alert">Invalid answer "<?= h($r['correct_answer']) ?>". Choose A to D, or leave it on Skip.</p><?php endif ?></td>
              <td><?php if ($r['error']): ?>Skipped<?php else: ?>
                <select name="correct[<?= (int) $i ?>]" aria-label="Correct answer for row <?= (int) $r['number'] ?>" style="min-width:80px"><option value="">Skip</option>
                  <?php foreach (['A', 'B', 'C', 'D'] as $l): ?><option<?= $r['correct_answer'] === $l ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select><?php endif ?></td></tr>
          <?php endforeach ?>
        </table></div>
        <button name="do" value="import">Import questions</button>
      </form>
    <?php endif ?>
    <p><a class="button ghost-link" href="bank.php">Quiz Bank</a> <a class="button ghost-link" href="rooms.php">Rooms</a></p>
<?php pageBottom() ?>
