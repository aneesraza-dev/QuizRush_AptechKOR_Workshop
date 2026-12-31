<?php
require __DIR__ . '/auth.php';
requireAdmin();
$fields = ['question_text' => 255, 'choice_a' => 100, 'choice_b' => 100, 'choice_c' => 100, 'choice_d' => 100];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $do = (string) ($_POST['do'] ?? '');
    $quizId = (int) ($_POST['quiz_id'] ?? 0);
    $questionId = (int) ($_POST['question_id'] ?? 0);
    $note = 'Saved.';

    if ($do === 'add_quiz' || $do === 'rename_quiz') {
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 80) {
            $note = 'Quiz name: 1 to 80 characters.';
        } else {
            try {
                if ($do === 'add_quiz') {
                    query('INSERT INTO quizzes (title) VALUES (?)', [$title]);
                    $quizId = (int) db()->lastInsertId();
                } else {
                    query('UPDATE quizzes SET title = ? WHERE id = ?', [$title, $quizId]);
                }
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                $note = 'A quiz with this name already exists.';
            }
        }
    } elseif ($do === 'delete_quiz') {
        query('DELETE FROM quizzes WHERE id = ?', [$quizId]);
        $quizId = 0;
        $note = 'Quiz deleted.';
    } elseif ($do === 'delete_question') {
        query('DELETE FROM questions WHERE id = ? AND quiz_id = ?', [$questionId, $quizId]);
        $note = 'Question deleted.';
    } elseif ($do === 'save_question') {
        $values = [];
        foreach ($fields as $name => $max) {
            $value = trim((string) ($_POST[$name] ?? ''));
            if ($value === '' || mb_strlen($value) > $max) {
                $note = 'Fill the question and all four choices (not too long).';
            }
            $values[] = $value;
        }
        $correct = (string) ($_POST['correct'] ?? '');
        if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
            $note = 'Choose the correct answer.';
        }
        if ($note === 'Saved.') {
            $values[] = $correct;
            if ($questionId) {
                query('UPDATE questions SET question_text=?, choice_a=?, choice_b=?, choice_c=?, choice_d=?, correct=? WHERE id=? AND quiz_id=?',
                    [...$values, $questionId, $quizId]);
            } else {
                query('INSERT INTO questions (question_text, choice_a, choice_b, choice_c, choice_d, correct, quiz_id) VALUES (?,?,?,?,?,?,?)',
                    [...$values, $quizId]);
            }
        }
    }
    $_SESSION['note'] = $note;
    header('Location: bank.php' . ($quizId ? "?quiz=$quizId" : ''));
    exit;
}

$note = $_SESSION['note'] ?? '';
unset($_SESSION['note']);
$quizzes = query('SELECT z.id, z.title, COUNT(q.id) AS n FROM quizzes z LEFT JOIN questions q ON q.quiz_id = z.id GROUP BY z.id, z.title ORDER BY z.title')->fetchAll();
$quiz = query('SELECT * FROM quizzes WHERE id = ?', [(int) ($_GET['quiz'] ?? 0)])->fetch();
$questions = $quiz ? query('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id', [$quiz['id']])->fetchAll() : [];
$token = '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';

function questionForm(array $q, int $quizId, string $token, array $fields): void
{ ?>
    <form method="post" class="card">
      <?= $token ?>
      <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
      <input type="hidden" name="question_id" value="<?= (int) ($q['id'] ?? 0) ?>">
      <?php foreach ($fields as $name => $max): ?>
        <label><?= $name === 'question_text' ? 'Question' : 'Choice ' . strtoupper(substr($name, -1)) ?>
          <input name="<?= $name ?>" maxlength="<?= $max ?>" value="<?= h($q[$name] ?? '') ?>" required></label>
      <?php endforeach ?>
      <label>Correct answer
        <select name="correct"><?php foreach (['A', 'B', 'C', 'D'] as $l): ?><option <?= ($q['correct'] ?? '') === $l ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
      <button name="do" value="save_question"><?= $q ? 'Save changes' : 'Add question' ?></button>
      <?php if ($q): ?><button class="danger" name="do" value="delete_question" formnovalidate onclick="return confirm('Delete this question?')">Delete</button><?php endif ?>
    </form>
<?php }
?>
<?php pageTop('Quiz Bank', true) ?>
    <p id="message" role="status"><?= h($note) ?></p>
    <form method="post" class="card">
      <?= $token ?>
      <label>New quiz name <input name="title" maxlength="80" required></label>
      <button name="do" value="add_quiz">Create quiz</button>
    </form>
    <p><a class="button" href="import.php?quiz=<?= (int) ($quiz['id'] ?? 0) ?>">Import Quiz from CSV</a></p>
    <nav>
      <?php foreach ($quizzes as $z): ?>
        <a class="btn <?= $quiz && $quiz['id'] === $z['id'] ? 'active' : '' ?>" href="bank.php?quiz=<?= (int) $z['id'] ?>"><?= h($z['title']) ?> (<?= (int) $z['n'] ?>)</a>
      <?php endforeach ?>
    </nav>
    <?php if ($quiz): ?>
      <form method="post" class="card">
        <?= $token ?>
        <input type="hidden" name="quiz_id" value="<?= (int) $quiz['id'] ?>">
        <label>Quiz name <input name="title" maxlength="80" value="<?= h($quiz['title']) ?>" required></label>
        <button name="do" value="rename_quiz">Rename</button>
        <button class="danger" name="do" value="delete_quiz" formnovalidate onclick="return confirm('Delete this quiz and its questions?')">Delete quiz</button>
      </form>
      <?php foreach ($questions as $i => $q): ?>
        <details class="card"><summary><?= $i + 1 ?>. <?= h($q['question_text']) ?></summary>
          <?php questionForm($q, (int) $quiz['id'], $token, $fields) ?>
        </details>
      <?php endforeach ?>
      <h2>Add a question</h2>
      <?php questionForm([], (int) $quiz['id'], $token, $fields) ?>
    <?php endif ?>
<?php pageBottom() ?>
