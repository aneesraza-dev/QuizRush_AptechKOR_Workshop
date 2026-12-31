# Aptech QuizRush: restore my project exactly

This file holds the complete source code of my working project. Your job is to recreate these files, not to write your own version.

Rules:
1. Create every file listed below at the same path inside `QuizRush/`, copied character for character. Do not rewrite, shorten, refactor, "improve", redesign, translate comments or fix spellings (`singature` is intentional). No placeholders.
2. Copy these from the attached `assets.zip` without changes: `qrcode.js` to `QuizRush/quizrush/qrcode.js`, `bebas.woff2` to `QuizRush/quizrush/fonts/bebas.woff2`, `LICENSE.txt` to `QuizRush/quizrush/fonts/LICENSE.txt`, `singature.png` to `QuizRush/quizrush/private/singature.png`. If `assets.zip` is missing, ask me.
3. Each file's content is between the `~~~~` lines. Those lines are not part of the file. Each file ends with a newline only where the original listing has an empty line before the closing `~~~~`.
4. If your tools allow, write the files with code execution, then run `php -l` on PHP files if PHP is available, and check that all files below exist.
5. If you hit a length limit, stop between files and continue from the next file when I say "continue".
6. Finally give me one zip of `QuizRush/`. Reply in Roman Urdu.

Files to create (23):
- QuizRush/README.txt
- QuizRush/database.sql
- QuizRush/quizrush/admin.php
- QuizRush/quizrush/api.php
- QuizRush/quizrush/app.js
- QuizRush/quizrush/auth.php
- QuizRush/quizrush/avatar.php
- QuizRush/quizrush/awards.php
- QuizRush/quizrush/bank.php
- QuizRush/quizrush/certificate.php
- QuizRush/quizrush/dashboard.php
- QuizRush/quizrush/db.php
- QuizRush/quizrush/game.html
- QuizRush/quizrush/host.php
- QuizRush/quizrush/index.php
- QuizRush/quizrush/leaderboard.php
- QuizRush/quizrush/login.php
- QuizRush/quizrush/private/.htaccess
- QuizRush/quizrush/profile.php
- QuizRush/quizrush/rooms.php
- QuizRush/quizrush/settings.js
- QuizRush/quizrush/settings.php
- QuizRush/quizrush/style.css

## FILE: QuizRush/README.txt

~~~~
Aptech QuizRush KOR - Setup (XAMPP)

1. XAMPP mein Apache aur MySQL start karein (PHP 8).
2. Purane "quizrush" folder ka backup le kar C:\xampp\htdocs\ se hata dein,
   naya "quizrush" folder rakhein. db.php mein password likha tha to dobara likhein.
3. phpMyAdmin > Import > database.sql. v3 chala chuke hain to accounts, quiz aur
   results mehfooz rehte hain (database: quizrush3).
4. Laptop: http://localhost/quizrush/login.php
5. Admin: Quiz Bank > Rooms > Create new room > Open (har room alag tab mein).
6. Lobby mein Phone address (ipconfig wala Wi-Fi IPv4) check karein.

Signature: quizrush\private\singature.png (.htaccess se browser mein band).
Badalni ho to 8-bit RGB PNG (transparent nahi), safed background.
Instructor / centre ka naam: certificate.php ke upar.
Theme ke rang: style.css ke upar.

v5: database mein koi tabdeeli nahi, sirf "quizrush" folder replace karein.
Public leaderboard: /quizrush/leaderboard.php (login ke baghair; photos ki jagah initials).
Font: Bebas Neue (fonts folder, OFL license), offline chalta hai.

~~~~

## FILE: QuizRush/database.sql

~~~~
-- QuizRush: phpMyAdmin > Import. Existing data delete nahi hota.
CREATE DATABASE IF NOT EXISTS quizrush3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quizrush3;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(40) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  session_token CHAR(32) NULL,
  last_seen DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quizzes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code CHAR(6) NOT NULL UNIQUE,
  phase ENUM('lobby','live','results','finished') NOT NULL DEFAULT 'lobby',
  question_number INT UNSIGNED NOT NULL DEFAULT 0,
  started_at DATETIME(3) NULL,
  quiz_title VARCHAR(80) NOT NULL,
  finished_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS players (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  nickname VARCHAR(40) NOT NULL,
  final_rank INT UNSIGNED NULL,
  final_score INT UNSIGNED NULL,
  UNIQUE KEY one_seat (room_id, user_id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- v4: profile picture (v3 ka data mehfooz rehta hai)
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar MEDIUMBLOB NULL;

-- Quiz bank
CREATE TABLE IF NOT EXISTS questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT UNSIGNED NOT NULL,
  question_text VARCHAR(255) NOT NULL,
  choice_a VARCHAR(100) NOT NULL,
  choice_b VARCHAR(100) NOT NULL,
  choice_c VARCHAR(100) NOT NULL,
  choice_d VARCHAR(100) NOT NULL,
  correct CHAR(1) NOT NULL,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Har room ki apni copy: bank edit karne se purane result nahi badalte
CREATE TABLE IF NOT EXISTS room_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  position INT UNSIGNED NOT NULL,
  question_text VARCHAR(255) NOT NULL,
  choice_a VARCHAR(100) NOT NULL,
  choice_b VARCHAR(100) NOT NULL,
  choice_c VARCHAR(100) NOT NULL,
  choice_d VARCHAR(100) NOT NULL,
  correct CHAR(1) NOT NULL,
  UNIQUE KEY room_position (room_id, position),
  FOREIGN KEY (room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS answers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  player_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  choice CHAR(1) NOT NULL,
  elapsed_ms INT UNSIGNED NOT NULL,
  points INT UNSIGNED NOT NULL,
  UNIQUE KEY one_answer (player_id, question_id),
  FOREIGN KEY (player_id) REFERENCES players(id),
  FOREIGN KEY (question_id) REFERENCES room_questions(id)
) ENGINE=InnoDB;

-- Demo quiz (dobara import karne par duplicate nahi banta)
INSERT IGNORE INTO quizzes (id, title) VALUES (1, 'Web Basics');
INSERT INTO questions (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct)
SELECT 1, 'What gives a web page structure?', 'HTML', 'CSS', 'PHP', 'SQL', 'A' FROM DUAL WHERE EXISTS (SELECT 1 FROM quizzes WHERE id = 1 AND title = 'Web Basics') AND NOT EXISTS (SELECT 1 FROM questions WHERE quiz_id = 1 AND question_text = 'What gives a web page structure?');
INSERT INTO questions (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct)
SELECT 1, 'What styles a web page?', 'SQL', 'CSS', 'HTML', 'PHP', 'B' FROM DUAL WHERE EXISTS (SELECT 1 FROM quizzes WHERE id = 1 AND title = 'Web Basics') AND NOT EXISTS (SELECT 1 FROM questions WHERE quiz_id = 1 AND question_text = 'What styles a web page?');
INSERT INTO questions (quiz_id, question_text, choice_a, choice_b, choice_c, choice_d, correct)
SELECT 1, 'Which one is a database system?', 'PHP', 'CSS', 'MySQL', 'HTML', 'C' FROM DUAL WHERE EXISTS (SELECT 1 FROM quizzes WHERE id = 1 AND title = 'Web Basics') AND NOT EXISTS (SELECT 1 FROM questions WHERE quiz_id = 1 AND question_text = 'Which one is a database system?');

~~~~

## FILE: QuizRush/quizrush/admin.php

~~~~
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

~~~~

## FILE: QuizRush/quizrush/api.php

~~~~
<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require __DIR__ . '/auth.php';

const ROUND_MS = 15000;

function reply(bool $ok, string $message, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'message' => $message, 'data' => (object) $data]);
    exit;
}

// Elapsed time hamesha database ki clock se
function elapsedMs(int $roomId): int
{
    return (int) query('SELECT TIMESTAMPDIFF(MICROSECOND, started_at, NOW(3)) DIV 1000 FROM rooms WHERE id = ?', [$roomId])->fetchColumn();
}

// Room ko transaction ke andar lock karta hai
function lockRoom(int $roomId): array
{
    $room = query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [$roomId])->fetch();
    if (!$room) {
        fail('Room not found.');
    }
    return $room;
}

function fail(string $message, int $status = 400): never
{
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    reply(false, $message, [], $status);
}

// Admin har request mein bataata hai kaunsa room, is liye kai rooms ek saath chalte hain
function hostRoomId(): int
{
    if (!isAdmin()) {
        fail('Admin login required.', 403);
    }
    return (int) ($_POST['room_id'] ?? 0);
}

// Is login user ki seat (room session mein yaad rehta hai)
function currentPlayer(): ?array
{
    $user = currentUser();
    if (!$user || empty($_SESSION['room_id'])) {
        return null;
    }
    return query('SELECT * FROM players WHERE room_id = ? AND user_id = ?', [$_SESSION['room_id'], $user['id']])->fetch() ?: null;
}

function questionAt(int $roomId, int $position): array
{
    return query('SELECT * FROM room_questions WHERE room_id = ? AND position = ?', [$roomId, $position])->fetch() ?: [];
}

function leaderboard(int $roomId): array
{
    $rows = query(
        'SELECT p.id, p.user_id, p.nickname, COALESCE(SUM(a.points), 0) AS score
         FROM players p LEFT JOIN answers a ON a.player_id = p.id
         WHERE p.room_id = ?
         GROUP BY p.id, p.user_id, p.nickname
         ORDER BY score DESC, p.id ASC',
        [$roomId]
    )->fetchAll();
    return $rows;
}

function state(string $role): never
{
    $player = null;
    if ($role === 'host') {
        if (!isAdmin()) {
            reply(false, 'Login expired.', [], 401);
        }
        $roomId = (int) ($_GET['room'] ?? 0);
    } else {
        if (!currentUser()) {
            reply(false, 'Login expired.', [], 401);
        }
        $player = currentPlayer();
        $roomId = $player['room_id'] ?? null;
    }
    $room = $roomId ? query('SELECT * FROM rooms WHERE id = ?', [$roomId])->fetch() : null;
    if (!$room) {
        reply(true, 'Connected', ['joined' => false]);
    }

    if ($room['phase'] === 'live' && elapsedMs($room['id']) >= ROUND_MS) {
        query("UPDATE rooms SET phase = 'results' WHERE id = ? AND phase = 'live' AND question_number = ?",
            [$room['id'], $room['question_number']]);
        $room = query('SELECT * FROM rooms WHERE id = ?', [$room['id']])->fetch();
    }

    $players = query('SELECT user_id AS user, nickname AS name FROM players WHERE room_id = ? ORDER BY id', [$room['id']])->fetchAll();
    $data = [
        'joined' => true,
        'code' => $room['code'],
        'roomId' => (int) $room['id'],
        'phase' => $room['phase'],
        'questionNumber' => (int) $room['question_number'],
        'totalQuestions' => (int) query('SELECT COUNT(*) FROM room_questions WHERE room_id = ?', [$room['id']])->fetchColumn(),
        'quizTitle' => $room['quiz_title'],
        'playerCount' => count($players),
    ];
    if ($role === 'host') {
        $data['players'] = $players;
    } else {
        $data['nickname'] = $player['nickname'];
    }

    if ($room['phase'] === 'live' || $room['phase'] === 'results') {
        $q = questionAt($room['id'], (int) $room['question_number']);
        $data['question'] = [
            'id' => (int) $q['id'],
            'position' => (int) $q['position'],
            'text' => $q['question_text'],
            'choices' => ['A' => $q['choice_a'], 'B' => $q['choice_b'], 'C' => $q['choice_c'], 'D' => $q['choice_d']],
        ];
        if ($room['phase'] === 'live') {
            $data['remainingMs'] = max(0, ROUND_MS - elapsedMs($room['id']));
        }
        if ($player) {
            $data['hasAnswered'] = (bool) query('SELECT 1 FROM answers WHERE player_id = ? AND question_id = ?',
                [$player['id'], $q['id']])->fetchColumn();
        }
    }

    if ($room['phase'] === 'live' || $room['phase'] === 'results') {
        // Kis ne jawab de diya (choice kabhi nahi bheji jati)
        $data['answered'] = query('SELECT p.user_id AS user, p.nickname AS name FROM answers a JOIN players p ON p.id = a.player_id
            WHERE p.room_id = ? AND a.question_id = ? ORDER BY a.id', [$room['id'], $q['id']])->fetchAll();
    }

    // Sahi jawab aur scores sirf time khatam hone ke baad
    if ($room['phase'] === 'results' || $room['phase'] === 'finished') {
        if ($room['phase'] === 'results') {
            $data['correct'] = ['letter' => $q['correct'], 'text' => $q['choice_' . strtolower($q['correct'])]];
        }
        $data['leaderboard'] = [];
        foreach (leaderboard($room['id']) as $i => $row) {
            $data['leaderboard'][] = [
                'rank' => $i + 1,
                'nickname' => $row['nickname'],
                'user' => (int) $row['user_id'],
                'score' => (int) $row['score'],
                'you' => $player && (int) $row['id'] === (int) $player['id'],
            ];
        }
    }
    reply(true, 'Connected', $data);
}

try {
    startSession();

    $method = $_SERVER['REQUEST_METHOD'];
    $action = (string) ($method === 'POST' ? ($_POST['action'] ?? '') : ($_GET['action'] ?? ''));

    if ($method === 'GET' && $action === 'ping') {
        session_write_close();
        reply(true, 'Connected', ['questions' => (int) query('SELECT COUNT(*) FROM questions')->fetchColumn()]);
    }
    if ($method === 'GET' && $action === 'state') {
        session_write_close();
        state(($_GET['role'] ?? '') === 'host' ? 'host' : 'player');
    }
    if ($method !== 'POST') {
        fail('Unknown request.', 405);
    }
    $user = currentUser(); // last_seen bhi update hota hai
    if (!$user) {
        fail('Login expired.', 401);
    }

    switch ($action) {
        case 'beat':
            reply(true, 'OK');

        case 'join':
            if ($user['role'] !== 'user') {
                fail('Login with a student account to play.', 403);
            }
            $code = trim((string) ($_POST['code'] ?? ''));
            if (!preg_match('/^[0-9]{6}$/', $code)) {
                fail('Enter the 6-digit room code.');
            }
            db()->beginTransaction();
            $room = query('SELECT * FROM rooms WHERE code = ? FOR UPDATE', [$code])->fetch();
            if (!$room) {
                fail('Room not found.');
            }
            $seat = query('SELECT id FROM players WHERE room_id = ? AND user_id = ?', [$room['id'], $user['id']])->fetchColumn();
            if (!$seat) { // wapas aane wale ko apni purani seat milti hai
                if ($room['phase'] !== 'lobby') {
                    fail('This game has already started.');
                }
                query('INSERT INTO players (room_id, user_id, nickname) VALUES (?, ?, ?)', [$room['id'], $user['id'], $user['full_name']]);
            }
            db()->commit();
            $_SESSION['room_id'] = (int) $room['id'];
            reply(true, 'Joined.');

        case 'leave':
            unset($_SESSION['room_id']);
            reply(true, 'You left the room.');

        case 'start':
            $roomId = hostRoomId();
            db()->beginTransaction();
            $room = lockRoom($roomId);
            if ($room['phase'] !== 'lobby') {
                fail('Game already started.');
            }
            if (!query('SELECT 1 FROM players WHERE room_id = ? LIMIT 1', [$roomId])->fetchColumn()) {
                fail('Wait for at least one player.');
            }
            if (!questionAt($roomId, 1)) {
                fail('This room has no questions.');
            }
            query("UPDATE rooms SET phase = 'live', question_number = 1, started_at = NOW(3) WHERE id = ?", [$roomId]);
            db()->commit();
            reply(true, 'Round started.');

        case 'next':
            $roomId = hostRoomId();
            $seen = (int) ($_POST['question_number'] ?? 0);
            db()->beginTransaction();
            $room = lockRoom($roomId);
            if ($room['phase'] !== 'results' || (int) $room['question_number'] !== $seen) {
                fail('This round has already moved on.');
            }
            if (questionAt($roomId, $seen + 1)) {
                query("UPDATE rooms SET phase = 'live', question_number = ?, started_at = NOW(3) WHERE id = ?", [$seen + 1, $roomId]);
            } else {
                query("UPDATE rooms SET phase = 'finished', finished_at = NOW() WHERE id = ?", [$roomId]);
                // final result profile aur certificate ke liye mehfooz
                foreach (leaderboard($roomId) as $i => $row) {
                    query('UPDATE players SET final_rank = ?, final_score = ? WHERE id = ?', [$i + 1, $row['score'], $row['id']]);
                }
            }
            db()->commit();
            reply(true, 'Done.');

        case 'answer':
            $player = currentPlayer();
            session_write_close();
            if (!$player) {
                fail('Join a room first.', 403);
            }
            $questionId = (int) ($_POST['question_id'] ?? 0);
            $choice = (string) ($_POST['choice'] ?? '');
            if (!in_array($choice, ['A', 'B', 'C', 'D'], true)) {
                fail('Choose A, B, C or D.');
            }
            db()->beginTransaction();
            $room = lockRoom((int) $player['room_id']);
            $elapsed = $room['phase'] === 'live' ? elapsedMs($room['id']) : -1;
            $q = questionAt($room['id'], (int) $room['question_number']);
            if ($elapsed < 0 || $elapsed >= ROUND_MS || !$q || (int) $q['id'] !== $questionId) {
                fail('Too late or wrong question.');
            }
            $correct = query('SELECT correct = ? FROM room_questions WHERE id = ?', [$choice, $questionId])->fetchColumn();
            $points = $correct ? 100 + intdiv(ROUND_MS - $elapsed, 100) : 0;
            try {
                query('INSERT INTO answers (player_id, question_id, choice, elapsed_ms, points) VALUES (?, ?, ?, ?, ?)',
                    [$player['id'], $questionId, $choice, $elapsed, $points]);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    fail('You already answered.');
                }
                throw $e;
            }
            db()->commit();
            reply(true, 'Answer saved.');

        default:
            fail('Unknown action.');
    }
} catch (Throwable $e) {
    error_log('QuizRush: ' . $e->getMessage());
    try {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    } catch (Throwable $ignored) {
    }
    reply(false, 'Server error. Check the database and the Apache error log.', [], 500);
}

~~~~

## FILE: QuizRush/quizrush/app.js

~~~~
const role = document.body.dataset.role;
const $ = (id) => document.getElementById(id);
const hostRoom = new URLSearchParams(location.search).get('room') || '';
const choiceButtons = [...document.querySelectorAll('[data-choice]')];

let state = null;      // server ka latest jawab
let generation = 0;    // purane replies ignore karne ke liye
let pollTimer = null;
let deadline = 0;
let busy = false;
let lockedQuestion = null; // "code:questionId" jahan answer lock hai

async function api(action, fields) {
  const options = { cache: 'no-store' };
  let url = 'api.php';
  if (fields) {
    const form = new FormData();
    form.append('action', action);
    for (const [key, value] of Object.entries(fields)) form.append(key, value);
    options.method = 'POST';
    options.body = form;
  } else {
    url += '?' + new URLSearchParams({ action, role, room: hostRoom });
  }
  if (AbortSignal.timeout) options.signal = AbortSignal.timeout(5000);
  const response = await fetch(url, options);
  if (response.status === 401) location.href = 'login.php';
  return response.json();
}

// Ek hi polling loop: agla request pichle ke khatam hone ke 1 second baad
async function poll() {
  clearTimeout(pollTimer);
  const mine = ++generation;
  try {
    const reply = await api('state');
    if (mine !== generation) return;
    if (!reply.ok) throw new Error(reply.message);
    state = reply.data;
    $('status').textContent = 'Connected';
    render();
  } catch (error) {
    if (mine !== generation) return;
    $('status').textContent = 'Reconnecting...';
  }
  const done = state && state.joined && state.phase === 'finished' && $('status').textContent === 'Connected';
  if (!done) pollTimer = setTimeout(poll, 1000);
}

async function send(action, fields = {}) {
  if (busy) return;
  busy = true;
  generation++;            // chal raha poll ab purana hai
  clearTimeout(pollTimer);
  $('message').textContent = '';
  if (state) render();
  try {
    const reply = await api(action, fields);
    if (!reply.ok) $('message').textContent = reply.message;
  } catch (error) {
    $('message').textContent = 'Network problem. Please try again.';
  }
  await poll();            // pehle server se check, phir buttons khulenge
  busy = false;
  if (state) render();
}

function drawQr() {
  const input = $('joinurl');
  const url = `${input.value.trim()}?code=${state.code}`;
  if ($('qr').dataset.url === url) return;
  $('qr').dataset.url = url;
  const qr = qrcode(0, 'M');
  qr.addData(url);
  qr.make();
  $('qr').innerHTML = qr.createSvgTag({ cellSize: 6, margin: 24, scalable: true });
}

// items: { user, text }  (naam textContent se, is liye safe)
function fillList(list, items) {
  const signature = JSON.stringify(items);
  if (list.dataset.signature === signature) return;
  list.dataset.signature = signature;
  list.replaceChildren(...items.map((item) => {
    const li = document.createElement('li');
    const img = document.createElement('img');
    img.src = `avatar.php?u=${item.user}`;
    img.alt = '';
    img.className = 'avatar';
    li.append(img, document.createTextNode(item.text));
    return li;
  }));
}

const line = (p) => ({ user: p.user, text: `${p.rank}. ${p.nickname} - ${p.score} pts${p.you ? ' (you)' : ''}` });

function render() {
  const joined = state.joined;
  const phase = joined ? state.phase : null;

  $('entry').hidden = joined;
  $('lobby').hidden = phase !== 'lobby';
  $('round').hidden = phase !== 'live' && phase !== 'results';
  $('board').hidden = phase !== 'results' && phase !== 'finished';
  if (role === 'host') $('next').hidden = phase !== 'results';
  if (role === 'player') $('cert').hidden = phase !== 'finished' || $('cert').hidden;

  if (role === 'player') {
    $('leave').hidden = !joined;
    $('leave').textContent = phase === 'finished' ? 'Join Another Room' : 'Leave';
    $('leave').disabled = busy;
    $('join').querySelector('button').disabled = busy;
  }
  if (!joined) {
    if (role === 'host') location.href = 'rooms.php';
    return;
  }

  if (role === 'host') {
    $('code').textContent = state.code;
    $('quiztitle').textContent = state.quizTitle;
    drawQr();
    $('count').textContent = state.playerCount;
    fillList($('players'), state.players.map((p) => ({ user: p.user, text: p.name })));
    $('start').disabled = busy || state.playerCount === 0;
  } else {
    $('me').textContent = state.nickname;
    $('quizname').textContent = state.quizTitle;
  }

  if (state.question) renderRound();
  if (state.leaderboard) renderBoard();
}

function renderRound() {
  const q = state.question;
  const live = state.phase === 'live';
  const key = `${state.code}:${q.id}`;
  if (state.hasAnswered) lockedQuestion = key;
  else if (!busy && lockedQuestion === key) lockedQuestion = null; // server ne save nahi kiya: dobara try

  $('progress').textContent = `Room ${state.code} | Question ${state.questionNumber} of ${state.totalQuestions}`;
  $('question').textContent = q.text;
  if (live) deadline = performance.now() + state.remainingMs;
  tick();

  for (const button of choiceButtons) {
    const letter = button.dataset.choice;
    const isCorrect = !live && state.correct.letter === letter;
    button.textContent = `${letter}. ${q.choices[letter]}${isCorrect ? '  ✓ Correct' : ''}`;
    button.classList.toggle('correct', isCorrect);
    button.disabled = role === 'host' || !live || busy || lockedQuestion === key || performance.now() >= deadline;
  }
  $('receipt').textContent = role === 'player' && live && state.hasAnswered
    ? 'Your answer has been collected! Please wait for the others to respond.' : '';
  $('answeredcount').textContent = `${state.answered.length} of ${state.playerCount} answered`;
  fillList($('answered'), state.answered.map((p) => ({ user: p.user, text: `${p.name} ✓` })));
}

function tick() {
  if (!state || !state.joined || !state.question) return;
  if (state.phase !== 'live') {
    $('timer').textContent = 'Time is up';
    return;
  }
  const left = Math.max(0, deadline - performance.now());
  $('timer').textContent = `${Math.ceil(left / 1000)} s`;
  if (left === 0) choiceButtons.forEach((b) => { b.disabled = true; });
}
setInterval(tick, 200);

function renderBoard() {
  const finished = state.phase === 'finished';
  const board = state.leaderboard;
  $('correct').textContent = finished ? 'Winners' : `Correct answer: ${state.correct.letter}. ${state.correct.text}`;
  const me = board.find((p) => p.you);
  $('mine').textContent = me ? `Your rank: ${me.rank} | Total: ${me.score} points` : '';
  $('podium').hidden = !finished;
  fillList($('podium'), finished ? board.slice(0, 3).map(line) : []);
  fillList($('ranking'), board.map(line));
  if (role === 'host') {
    $('next').disabled = busy;
    $('next').textContent = state.questionNumber < state.totalQuestions ? 'Next Question' : 'Show Winners';
  }
  if (role === 'player') $('cert').hidden = !(finished && me && me.rank === 1 && me.score > 0);
  if (role === 'player' && me) $('cert').href = `certificate.php?room=${state.roomId}`;
  if (finished) confetti();
}

function confetti() {
  const key = `quizrush-confetti-${state.code}`;
  if (window.confettiDone === key) return;
  window.confettiDone = key;
  try {
    if (localStorage.getItem(key)) return;
    localStorage.setItem(key, '1');
  } catch (error) { /* storage band ho to bhi game chale */ }
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const colors = ['var(--o9)', 'var(--o7)', 'var(--o6)', 'var(--o4)'];
  for (let i = 0; i < 80; i++) {
    const piece = document.createElement('i');
    piece.style.left = `${Math.random() * 100}%`;
    piece.style.background = colors[i % colors.length];
    piece.style.animationDelay = `${Math.random()}s`;
    $('confetti').append(piece);
  }
  setTimeout(() => $('confetti').replaceChildren(), 4000);
}

if (role === 'host') {
  const input = $('joinurl');
  input.value = input.dataset.default;
  const saveKey = `quizrush-url:${input.dataset.default}`;
  try { input.value = localStorage.getItem(saveKey) || input.value; } catch (e) {}
  input.addEventListener('input', () => {
    try { localStorage.setItem(saveKey, input.value); } catch (e) {}
    if (state && state.joined) drawQr();
  });
  $('start').addEventListener('click', () => send('start', { room_id: hostRoom }));
  $('next').addEventListener('click', () => send('next', { room_id: hostRoom, question_number: state.questionNumber }));
} else {
  $('join').addEventListener('submit', (event) => {
    event.preventDefault();
    const form = event.target;
    send('join', { code: form.code.value.trim() });
  });
  $('leave').addEventListener('click', () => send('leave'));
  choiceButtons.forEach((button) => button.addEventListener('click', () => {
    if (busy) return;
    lockedQuestion = `${state.code}:${state.question.id}`;
    send('answer', { question_id: state.question.id, choice: button.dataset.choice });
  }));
}

// login zinda rakhne ke liye (doosre device se block rahe)
if (role === 'player') setInterval(() => api('beat', {}).catch(() => {}), 20000);

// QR se aane par room code pehle se bhara hua
const scanned = role === 'player' ? new URLSearchParams(location.search).get('code') : null;
if (scanned) $('join').code.value = scanned;
poll().then(() => {
  if (scanned && state && state.joined && state.code !== scanned) send('leave');
});

~~~~

## FILE: QuizRush/quizrush/auth.php

~~~~
<?php
require_once __DIR__ . '/db.php';

const ONLINE_SECONDS = 90; // itni der tak account "kisi device par login" mana jata hai

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function query(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function isLocalhost(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

// Session ka token database se match hona chahiye, warna logout
function currentUser(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $user = query('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
    if (!$user || !hash_equals((string) $user['session_token'], (string) ($_SESSION['token'] ?? ''))) {
        return null;
    }
    query('UPDATE users SET last_seen = NOW() WHERE id = ?', [$user['id']]);
    return $user;
}

// Admin sirf laptop par
function isAdmin(): bool
{
    $user = currentUser();
    return $user && $user['role'] === 'admin' && isLocalhost();
}

function requireAdmin(): array
{
    startSession();
    if (!isAdmin()) {
        header('Location: login.php');
        exit;
    }
    return currentUser();
}

function requireUser(string $next = ''): array
{
    startSession();
    $user = currentUser();
    if (!$user || $user['role'] !== 'user') {
        header('Location: ' . ($user ? 'admin.php' : 'login.php' . $next));
        exit;
    }
    return $user;
}

function requireLogin(): array
{
    startSession();
    $user = currentUser();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function avatarImg(int $userId, string $class = 'avatar'): string
{
    return '<img class="' . $class . '" alt="" src="avatar.php?u=' . $userId . '">';
}

// Tamam finished games se overall ranking
function rankings(): array
{
    return query("SELECT u.id, u.full_name, COUNT(r.id) AS played,
        COALESCE(SUM(IF(r.id IS NULL, 0, p.final_score)), 0) AS points,
        COALESCE(SUM(r.id IS NOT NULL AND p.final_rank = 1 AND p.final_score > 0), 0) AS wins
        FROM users u LEFT JOIN players p ON p.user_id = u.id LEFT JOIN rooms r ON r.id = p.room_id AND r.phase = 'finished'
        WHERE u.role = 'user' GROUP BY u.id, u.full_name ORDER BY points DESC, wins DESC, u.id")->fetchAll();
}

function awardName(int $rank): string
{
    return [1 => 'Winner (Gold)', 2 => 'Runner-up (Silver)', 3 => 'Third place (Bronze)'][$rank] ?? '';
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function checkCsrf(): void
{
    if (!hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Form expired. Go back and reload the page.');
    }
}

// Phone ke liye laptop ka Wi-Fi address (admin badal sakta hai)
function joinUrl(): string
{
    $ips = gethostbynamel(gethostname()) ?: [];
    usort($ips, fn($a, $b) => str_starts_with($b, '192.168.') <=> str_starts_with($a, '192.168.'));
    $ips = array_values(array_filter($ips, fn($ip) => !str_starts_with($ip, '127.')));
    $port = (int) ($_SERVER['SERVER_PORT'] ?? 80);
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return 'http://' . ($ips[0] ?? 'LAPTOP-IP') . ($port === 80 ? '' : ":$port") . $path . '/';
}

function asset(string $file): string
{
    return $file . '?v=' . filemtime(__DIR__ . '/' . $file);
}

// $nav: true = admin menu, false = student menu, null = koi menu nahi
function pageTop(string $title, ?bool $nav = null, string $role = ''): void
{
    $me = session_status() === PHP_SESSION_ACTIVE ? currentUser() : null;
    $links = $nav
        ? ['admin.php' => 'Dashboard', 'bank.php' => 'Quiz Bank', 'rooms.php' => 'Rooms', 'leaderboard.php' => 'Leaderboard', 'awards.php' => 'Awards']
        : ['dashboard.php' => 'Dashboard', 'index.php' => 'Play', 'leaderboard.php' => 'Leaderboard'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c0904">
  <title><?= h($title) ?> | Aptech QuizRush</title>
  <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body<?= $role ? ' data-role="' . $role . '"' : '' ?>>
  <header>
    <a class="brand" href="<?= $me ? ($me['role'] === 'admin' ? 'admin.php' : 'dashboard.php') : 'login.php' ?>"><span>Aptech</span> QuizRush</a>
    <?php if ($me && $nav !== null): ?>
      <nav>
        <?php foreach ($links as $url => $label): ?>
          <a href="<?= $url ?>"<?= basename($_SERVER['SCRIPT_NAME']) === $url ? ' class="active"' : '' ?>><?= $label ?></a>
        <?php endforeach ?>
      </nav>
      <details class="menu">
        <summary aria-label="Account menu"><?= avatarImg((int) $me['id'], 'avatar ring') ?></summary>
        <div class="dropdown">
          <p><b><?= h($me['full_name']) ?></b><span>@<?= h($me['username']) ?></span></p>
          <?php if ($me['role'] === 'user'): ?><a href="profile.php">My Profile</a><?php endif ?>
          <a href="settings.php"><?= $me['role'] === 'admin' ? 'My Profile' : 'Settings' ?></a>
          <form method="post" action="login.php"><?= csrfField() ?><button name="do" value="logout">Logout</button></form>
        </div>
      </details>
    <?php elseif (!$me): ?>
      <a class="button small" href="login.php">Login</a>
    <?php endif ?>
  </header>
  <main>
    <h1><?= h($title) ?></h1>
<?php }

// Sirf chalne wale rooms (jin ka quiz khatam ho gaya wo nahi)
function activeRooms(): array
{
    return query("SELECT r.id, r.code, r.quiz_title, r.phase, (SELECT COUNT(*) FROM players p WHERE p.room_id = r.id) AS players
        FROM rooms r WHERE r.phase <> 'finished' ORDER BY r.id DESC")->fetchAll();
}

// Top 3 spotlight mein, baqi table mein
function leaderboardHtml(array $rows, int $meId = 0, int $limit = 0): void
{
    $rows = $limit ? array_slice($rows, 0, $limit) : $rows;
    if (!$rows) {
        echo '<p class="muted">No players yet.</p>';
        return;
    }
    echo '<ol class="stage">';
    foreach (array_slice($rows, 0, 3) as $i => $r) {
        echo '<li class="p' . ($i + 1) . '">' . avatarImg((int) $r['id'], 'avatar') . '<b>' . h($r['full_name']) . '</b><span>'
            . (int) $r['points'] . ' pts</span><em>' . ($i + 1) . '</em></li>';
    }
    echo '</ol>';
    if (count($rows) > 3) {
        echo '<div class="scroll"><table><tr><th>Rank</th><th>Student</th><th>Points</th><th>Wins</th><th>Games</th></tr>';
        foreach (array_slice($rows, 3) as $i => $r) {
            echo '<tr' . ((int) $r['id'] === $meId ? ' class="new"' : '') . '><td>' . ($i + 4) . '</td><td>' . avatarImg((int) $r['id']) . h($r['full_name'])
                . '</td><td><b>' . (int) $r['points'] . '</b></td><td>' . (int) $r['wins'] . '</td><td>' . (int) $r['played'] . '</td></tr>';
        }
        echo '</table></div>';
    }
}

function pageBottom(array $scripts = []): void
{
    echo "  </main>\n";
    // profile dropdown bahar click ya Escape se band
    echo "  <script>const m=document.querySelector('.menu');if(m){document.addEventListener('click',e=>{if(!m.contains(e.target))m.open=false});document.addEventListener('keydown',e=>{if(e.key==='Escape')m.open=false})}</script>\n";
    foreach ($scripts as $s) {
        echo '  <script src="' . asset($s) . "\"></script>\n";
    }
    echo "</body>\n</html>\n";
}

~~~~

## FILE: QuizRush/quizrush/avatar.php

~~~~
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

~~~~

## FILE: QuizRush/quizrush/awards.php

~~~~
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

~~~~

## FILE: QuizRush/quizrush/bank.php

~~~~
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

~~~~

## FILE: QuizRush/quizrush/certificate.php

~~~~
<?php
// Winner certificate: seedha PDF banata hai, koi library nahi
require __DIR__ . '/auth.php';
$user = requireLogin();

const INSTRUCTOR = 'Muhammad Anees Raza';
const CENTRE = 'Aptech Learning Korangi';
const SIGNATURE = __DIR__ . '/private/singature.png'; // 8-bit RGB PNG, safed background
// Har font ki letter width (ASCII 32-126), center karne ke liye
const WIDTHS = [
    'F1' => [278,278,355,556,556,889,667,222,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,222,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584],
    'F2' => [278,333,474,556,556,889,722,278,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,278,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584],
    'F3' => [250,389,555,500,500,833,778,333,333,333,500,570,250,333,250,278,500,500,500,500,500,500,500,500,500,500,333,333,570,570,570,500,832,667,667,667,722,667,667,722,778,389,500,667,611,889,722,722,611,722,667,556,611,722,667,889,667,611,611,333,278,333,570,500,333,500,500,444,500,444,333,500,556,278,278,500,278,778,556,500,500,500,389,389,278,556,444,667,500,444,389,348,220,348,570],
];

$win = query("SELECT r.id, r.quiz_title, r.finished_at, p.user_id, p.nickname, p.final_score FROM rooms r
    JOIN players p ON p.room_id = r.id AND p.final_rank = 1
    WHERE r.id = ? AND r.phase = 'finished' AND p.final_score > 0", [(int) ($_GET['room'] ?? 0)])->fetch();
if (!$win || !((int) $win['user_id'] === (int) $user['id'] || ($user['role'] === 'admin' && isLocalhost()))) {
    http_response_code(403);
    exit('Certificate is only for the winner of this game.');
}

$orange = '0.961 0.627 0.114';
$ink = '0.12 0.12 0.135';
$gray = '0.42 0.43 0.45';
$page = '';

// Background, frame aur corner design
$page .= "1 1 1 rg 0 0 842 595 re f\n";
$page .= "$ink rg 0 595 m 250 595 l 0 420 l f 842 0 m 672 0 l 842 118 l f\n";
$page .= "$orange rg 250 595 m 310 595 l 0 378 l 0 420 l f 672 0 m 626 0 l 842 150 l 842 118 l f\n";
$page .= "$ink RG 2 w 22 22 798 551 re S $orange RG 0.8 w 30 30 782 535 re S\n";

$width = function (string $s, string $font, float $size): float {
    $sum = 0;
    foreach (str_split($s) as $c) {
        $sum += WIDTHS[$font][ord($c) - 32] ?? 556;
    }
    return $sum * $size / 1000;
};
// $cx par center; lambi line khud choti ho jati hai
$text = function (string $s, float $cx, float $y, float $size, string $font, string $color, float $max = 640, float $spacing = 0) use (&$page, $width) {
    $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) ?: '?';
    $w = $width($s, $font, $size) + $spacing * (strlen($s) - 1);
    if ($w > $max) {
        $size *= $max / $w;
        $spacing *= $max / $w;
        $w = $max;
    }
    $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    $page .= sprintf("BT /%s %.2f Tf %.2f Tc %s rg %.1f %.1f Td (%s) Tj ET\n", $font, $size, $spacing, $color, $cx - $w / 2, $y, $s);
};

$text('APTECH QUIZRUSH', 421, 522, 19, 'F2', $ink, 500, 3);
$text(strtoupper(CENTRE), 421, 504, 10, 'F1', $gray, 500, 2);
$text('CERTIFICATE', 421, 448, 46, 'F2', $ink, 600, 8);
$text('OF ACHIEVEMENT', 421, 423, 15, 'F2', $orange, 600, 6);
$text('This certificate is proudly presented to', 421, 382, 14, 'F1', $gray);
$text($win['nickname'], 421, 328, 48, 'F3', $ink, 600);
$page .= "$orange RG 2 w 181 312 m 661 312 l S\n";
$text('for securing FIRST PLACE in the live quiz competition', 421, 284, 14, 'F1', $gray);
$text($win['quiz_title'], 421, 249, 26, 'F2', $ink);
$text('with a score of ' . (int) $win['final_score'] . ' points', 421, 224, 13, 'F1', $gray);

// Seal (ribbon + circle)
$circle = function (float $x, float $y, float $r) use (&$page) {
    $k = $r * 0.5523;
    $page .= sprintf("%.1f %.1f m %.1f %.1f %.1f %.1f %.1f %.1f c %.1f %.1f %.1f %.1f %.1f %.1f c %.1f %.1f %.1f %.1f %.1f %.1f c %.1f %.1f %.1f %.1f %.1f %.1f c ",
        $x + $r, $y, $x + $r, $y + $k, $x + $k, $y + $r, $x, $y + $r, $x - $k, $y + $r, $x - $r, $y + $k, $x - $r, $y,
        $x - $r, $y - $k, $x - $k, $y - $r, $x, $y - $r, $x + $k, $y - $r, $x + $r, $y - $k, $x + $r, $y);
};
$page .= "$ink rg 401 120 m 381 62 l 397 70 l 408 56 l 421 110 l f 441 120 m 461 62 l 445 70 l 434 56 l 421 110 l f\n";
$page .= "$orange rg ";
$circle(421, 135, 43);
$page .= "f 1 1 1 RG 1.5 w ";
$circle(421, 135, 35);
$page .= "S\n";
$text('1st', 421, 133, 24, 'F2', $ink, 60);
$text('WINNER', 421, 118, 9, 'F2', $ink, 60, 1);

// Date (left), signature (right)
$page .= "$ink RG 1 w 100 104 m 280 104 l S 560 104 m 750 104 l S\n";
$text(date('d F Y', strtotime($win['finished_at'])), 190, 112, 14, 'F1', $ink, 180);
$text('Date', 190, 88, 11, 'F1', $gray);
$text(INSTRUCTOR, 655, 88, 12, 'F2', $ink, 190);
$text('Instructor', 655, 73, 10, 'F1', $gray);
$text('Certificate No: AQR-' . str_pad($win['id'], 5, '0', STR_PAD_LEFT), 421, 39, 9, 'F1', $gray);

// Signature PNG ko PDF image banana (IDAT data seedha lagta hai)
$image = null;
$png = is_file(SIGNATURE) ? file_get_contents(SIGNATURE) : '';
if (substr($png, 0, 8) === "\x89PNG\r\n\x1a\n") {
    $head = unpack('Nw/Nh/Cdepth/Ctype/Ccomp/Cfilter/Cinterlace', substr($png, 16, 13));
    $data = '';
    for ($at = 8; $at + 8 <= strlen($png); $at += 12 + $len) {
        $len = unpack('N', substr($png, $at, 4))[1];
        if (substr($png, $at + 4, 4) === 'IDAT') {
            $data .= substr($png, $at + 8, $len);
        }
    }
    if ($head['depth'] === 8 && $head['type'] === 2 && $head['interlace'] === 0) {
        $image = "<< /Type /XObject /Subtype /Image /Width {$head['w']} /Height {$head['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8"
            . " /Mask [245 255 245 255 245 255] /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 3 /BitsPerComponent 8 /Columns {$head['w']} >>"
            . ' /Length ' . strlen($data) . " >>\nstream\n$data\nendstream";
        $scale = min(150 / $head['w'], 100 / $head['h']);
        $page .= sprintf("q %.2f 0 0 %.2f %.2f 103 cm /Sig Do Q\n", $head['w'] * $scale, $head['h'] * $scale, 655 - $head['w'] * $scale / 2);
    }
}

$font = fn(string $name) => "<< /Type /Font /Subtype /Type1 /BaseFont /$name /Encoding /WinAnsiEncoding >>";
$xobject = $image ? '/XObject << /Sig 8 0 R >>' : '';
$objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> $xobject >> /Contents 4 0 R >>",
    '<< /Length ' . strlen($page) . " >>\nstream\n$page\nendstream",
    $font('Helvetica'), $font('Helvetica-Bold'), $font('Times-BoldItalic'),
];
if ($image) {
    $objects[] = $image;
}
$pdf = "%PDF-1.4\n";
$offsets = [];
foreach ($objects as $i => $obj) {
    $offsets[] = strlen($pdf);
    $pdf .= ($i + 1) . " 0 obj\n$obj\nendobj\n";
}
$xref = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
foreach ($offsets as $o) {
    $pdf .= sprintf("%010d 00000 n \n", $o);
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Aptech-QuizRush-Certificate-' . (int) $win['id'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;

~~~~

## FILE: QuizRush/quizrush/dashboard.php

~~~~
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

~~~~

## FILE: QuizRush/quizrush/db.php

~~~~
<?php
// LOCAL SETTINGS: XAMPP default user "root", password khali.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'quizrush3';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

~~~~

## FILE: QuizRush/quizrush/game.html

~~~~
<section id="round" class="card" hidden>
      <p id="progress" class="muted"></p>
      <h2 id="question"></h2>
      <p id="timer"></p>
      <div id="choices">
        <button data-choice="A"></button>
        <button data-choice="B"></button>
        <button data-choice="C"></button>
        <button data-choice="D"></button>
      </div>
      <p id="receipt" role="status"></p>
      <p id="answeredcount" class="muted"></p>
      <ul id="answered" class="chips"></ul>
    </section>
    <section id="board" class="card" hidden>
      <h2 id="correct"></h2>
      <p id="mine"></p>
      <ol id="podium"></ol>
      <h3>Leaderboard</h3>
      <ol id="ranking"></ol>
    </section>

~~~~

## FILE: QuizRush/quizrush/host.php

~~~~
<?php
require __DIR__ . '/auth.php';
requireAdmin();
$room = query('SELECT id FROM rooms WHERE id = ?', [(int) ($_GET['room'] ?? 0)])->fetch();
if (!$room) {
    header('Location: rooms.php');
    exit;
}
pageTop('Game Room', true, 'host');
?>
    <p id="status" role="status">Connecting...</p>
    <p id="message" class="alert" role="alert"></p>
    <section id="entry" hidden></section>
    <section id="lobby" class="card" hidden>
      <h2 id="quiztitle"></h2>
      <div class="joinbox">
        <div id="qr"></div>
        <div>
          <p class="muted">Room code</p>
          <p class="code" id="code"></p>
          <label>Phone address <input id="joinurl" data-default="<?= h(joinUrl()) ?>" spellcheck="false"></label>
          <p class="muted">QR na khule to yahan ipconfig wala Wi-Fi IPv4 likhein.</p>
        </div>
      </div>
      <p><span id="count">0</span> players</p>
      <ul id="players"></ul>
      <button id="start" disabled>Start</button>
    </section>
    <?php include __DIR__ . '/game.html'; ?>
    <button id="next" hidden></button>
    <p><a class="button ghost-link" href="rooms.php">All rooms</a></p>
    <div id="confetti" aria-hidden="true"></div>
<?php pageBottom(['qrcode.js', 'app.js']) ?>

~~~~

## FILE: QuizRush/quizrush/index.php

~~~~
<?php
require __DIR__ . '/auth.php';
$code = preg_match('/^[0-9]{6}$/', (string) ($_GET['code'] ?? '')) ? "?code={$_GET['code']}" : '';
$user = requireUser($code);
pageTop('Play', false, 'player');
?>
    <p id="status" role="status">Connecting...</p>
    <p id="message" class="alert" role="alert"></p>
    <section id="entry" class="card narrow" hidden>
      <p>Hello, <b><?= h($user['full_name']) ?></b></p>
      <form id="join">
        <label>Room code <input name="code" inputmode="numeric" maxlength="6" autocomplete="off" required></label>
        <button>Join</button>
      </form>
    </section>
    <section id="lobby" class="card" hidden>
      <p id="quizname"></p>
      <h2 id="me"></h2>
      <p>Waiting for host...</p>
    </section>
    <?php include __DIR__ . '/game.html'; ?>
    <a id="cert" class="button" href="#" hidden>Download Certificate (PDF)</a>
    <button id="leave" class="ghost" hidden>Leave</button>
    <div id="confetti" aria-hidden="true"></div>
<?php pageBottom(['app.js']) ?>

~~~~

## FILE: QuizRush/quizrush/leaderboard.php

~~~~
<?php
require __DIR__ . '/auth.php';
startSession(); // public page: login zaroori nahi
$user = currentUser();
pageTop('Leaderboard', $user ? $user['role'] === 'admin' : null);
?>
    <section class="card"><?php leaderboardHtml(rankings(), (int) ($user['id'] ?? 0)) ?></section>
<?php pageBottom() ?>

~~~~

## FILE: QuizRush/quizrush/login.php

~~~~
<?php
require __DIR__ . '/auth.php';
startSession();
$setup = !query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
if ($setup && !isLocalhost()) {
    exit('Admin account is not set up yet. Open this page on the laptop first.');
}
$code = preg_match('/^[0-9]{6}$/', (string) ($_GET['code'] ?? '')) ? $_GET['code'] : '';
$register = !$setup && isset($_GET['register']);
$error = '';

function home(array $user, string $code): never
{
    header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : ($code ? "index.php?code=$code" : 'dashboard.php')));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    if (($_POST['do'] ?? '') === 'logout') {
        if ($user = currentUser()) {
            query('UPDATE users SET session_token = NULL WHERE id = ?', [$user['id']]);
        }
        unset($_SESSION['uid'], $_SESSION['token'], $_SESSION['room_id'], $_SESSION['host_room_id']);
        session_regenerate_id(true);
        header('Location: login.php');
        exit;
    }
    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($setup || $register) {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        if (!preg_match('/^[a-z0-9_]{3,30}$/', $username) || !preg_match("/^[A-Za-z][A-Za-z .'-]{1,39}$/", $name) || strlen($password) < 6) {
            $error = 'Name in English letters, username 3+ (letters, digits, _), password 6+.';
        } else {
            try {
                query('INSERT INTO users (username, full_name, password_hash, role) VALUES (?, ?, ?, ?)',
                    [$username, $name, password_hash($password, PASSWORD_DEFAULT), $setup ? 'admin' : 'user']);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                $error = 'This username is taken.';
            }
        }
    }

    if (!$error) {
        db()->beginTransaction();
        $user = query('SELECT *, last_seen > NOW() - INTERVAL ' . ONLINE_SECONDS . ' SECOND AS online FROM users WHERE username = ? FOR UPDATE', [$username])->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            db()->rollBack();
            sleep(1);
            $error = 'Wrong username or password.';
        } elseif ($user['role'] === 'admin' && !isLocalhost()) {
            db()->rollBack();
            $error = 'Admin can login only on the laptop (localhost).';
        } elseif ($user['role'] === 'user' && $user['session_token'] && $user['online']
            && !hash_equals($user['session_token'], (string) ($_SESSION['token'] ?? ''))) {
            db()->rollBack();
            $error = 'This account is already logged in on another device. Logout there first, or ask the admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $user['id'];
            $_SESSION['token'] = bin2hex(random_bytes(16));
            unset($_SESSION['room_id'], $_SESSION['host_room_id']);
            query('UPDATE users SET session_token = ?, last_seen = NOW() WHERE id = ?', [$_SESSION['token'], $user['id']]);
            db()->commit();
            home($user, $code);
        }
    }
} elseif ($user = currentUser()) {
    home($user, $code);
}

pageTop($setup ? 'Create admin account' : ($register ? 'Student sign up' : 'Login'));
$q = $code ? "code=$code" : '';
?>
    <form method="post" class="card narrow">
      <?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif ?>
      <?= csrfField() ?>
      <?php if ($setup || $register): ?><label>Full name (certificate par yehi aayega) <input name="full_name" maxlength="40" required></label><?php endif ?>
      <label>Username <input name="username" maxlength="30" autocapitalize="none" required></label>
      <label>Password <input type="password" name="password" required></label>
      <button><?= $setup || $register ? 'Create account' : 'Login' ?></button>
      <?php if (!$setup): ?>
        <p><?php if ($register): ?><a href="login.php?<?= $q ?>">I already have an account</a><?php else: ?><a href="login.php?register=1&amp;<?= $q ?>">New student? Sign up</a><?php endif ?></p>
      <?php endif ?>
    </form>
    <p><a href="leaderboard.php">View public leaderboard</a></p>
<?php pageBottom() ?>

~~~~

## FILE: QuizRush/quizrush/private/.htaccess

~~~~
Require all denied

~~~~

## FILE: QuizRush/quizrush/profile.php

~~~~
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

~~~~

## FILE: QuizRush/quizrush/rooms.php

~~~~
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
    <section class="card">
      <h2>Active rooms</h2>
      <div class="scroll"><table>
        <tr><th>Code</th><th>Quiz</th><th>Status</th><th>Players</th><th></th></tr>
        <?php foreach ($rooms as $r): ?>
          <tr<?= (int) ($_GET['new'] ?? 0) === (int) $r['id'] ? ' class="new"' : '' ?>>
            <td><b><?= h($r['code']) ?></b></td><td><?= h($r['quiz_title']) ?></td><td><span class="badge <?= h($r['phase']) ?>"><?= h(ucfirst($r['phase'])) ?></span></td><td><?= (int) $r['players'] ?></td>
            <td class="actions"><a class="button" href="host.php?room=<?= (int) $r['id'] ?>" target="room<?= (int) $r['id'] ?>">Open</a>
              <?php if ($r['phase'] !== 'finished'): ?><form method="post" onsubmit="return confirm('Close this room?')"><?= csrfField() ?><input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>"><button class="ghost" name="do" value="close">Close</button></form><?php endif ?></td></tr>
        <?php endforeach ?>
        <?php if (!$rooms): ?><tr><td colspan="5">No rooms yet.</td></tr><?php endif ?>
      </table></div>
    </section>
<?php pageBottom() ?>

~~~~

## FILE: QuizRush/quizrush/settings.js

~~~~
// Photo ko 256x256 square bana kar bhejte hain (bari file upload nahi hoti)
document.getElementById('file').addEventListener('change', (event) => {
  const file = event.target.files[0];
  if (!file) return;
  const image = new Image();
  image.onload = () => {
    const side = Math.min(image.width, image.height);
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, 256, 256);
    ctx.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 256, 256);
    const data = canvas.toDataURL('image/jpeg', 0.85);
    document.getElementById('photo').value = data;
    document.getElementById('preview').src = data;
    URL.revokeObjectURL(image.src);
  };
  image.src = URL.createObjectURL(file);
});

~~~~

## FILE: QuizRush/quizrush/settings.php

~~~~
<?php
require __DIR__ . '/auth.php';
$user = requireLogin();
$note = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'photo') {
        $data = base64_decode(preg_replace('#^data:image/jpeg;base64,#', '', (string) ($_POST['photo'] ?? '')), true);
        $info = $data ? @getimagesizefromstring($data) : false;
        if (!$info || $info[2] !== IMAGETYPE_JPEG || strlen($data) > 200000) {
            $note = 'Choose a photo first.';
        } else {
            query('UPDATE users SET avatar = ? WHERE id = ?', [$data, $user['id']]);
            $note = 'Profile picture updated.';
        }
    } elseif ($do === 'remove') {
        query('UPDATE users SET avatar = NULL WHERE id = ?', [$user['id']]);
        $note = 'Picture removed.';
    } elseif ($do === 'password') {
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify((string) ($_POST['current'] ?? ''), $user['password_hash'])) {
            $note = 'Current password is wrong.';
        } elseif (strlen($new) < 6 || $new !== (string) ($_POST['again'] ?? '')) {
            $note = 'New password: 6+ characters, typed the same twice.';
        } else {
            query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $note = 'Password changed.';
        }
    }
}
pageTop('Settings', $user['role'] === 'admin');
?>
    <?php if ($note): ?><p class="alert" role="status"><?= h($note) ?></p><?php endif ?>
    <form method="post" class="card narrow">
      <?= csrfField() ?>
      <h2>Profile picture</h2>
      <p><img id="preview" class="avatar big" alt="" src="avatar.php?u=<?= (int) $user['id'] ?>&amp;t=<?= time() ?>"></p>
      <label>New photo <input type="file" id="file" accept="image/*"></label>
      <input type="hidden" name="photo" id="photo">
      <button name="do" value="photo">Save picture</button>
      <button class="ghost" name="do" value="remove">Use my initials</button>
    </form>
    <form method="post" class="card narrow">
      <?= csrfField() ?>
      <h2>Change password</h2>
      <label>Current password <input type="password" name="current" required></label>
      <label>New password <input type="password" name="new" minlength="6" required></label>
      <label>New password again <input type="password" name="again" minlength="6" required></label>
      <button name="do" value="password">Change password</button>
    </form>
<?php pageBottom(['settings.js']) ?>

~~~~

## FILE: QuizRush/quizrush/style.css

~~~~
/* Aptech QuizRush - cinematic monochrome: ek hi orange hue ke shades. --hue se rang badlein */
@font-face { font-family: 'Bebas'; src: url('fonts/bebas.woff2') format('woff2'); font-display: swap; }
:root {
  --hue: 36;
  --o0: hsl(var(--hue) 45% 3%);  --o1: hsl(var(--hue) 35% 7%);  --o2: hsl(var(--hue) 30% 11%);
  --o3: hsl(var(--hue) 35% 20%); --o4: hsl(var(--hue) 55% 36%); --o5: hsl(var(--hue) 20% 62%);
  --o6: hsl(var(--hue) 92% 45%); --o7: hsl(var(--hue) 92% 54%); --o8: hsl(var(--hue) 100% 74%); --o9: hsl(var(--hue) 60% 94%);
  --display: 'Bebas', 'Bahnschrift', Impact, sans-serif;
}
* { box-sizing: border-box; }
[hidden] { display: none !important; }
html { background: var(--o0); color-scheme: dark; }
body {
  margin: 0; min-height: 100vh; color: var(--o9); text-align: center; font-family: system-ui, 'Segoe UI', sans-serif;
  background:
    radial-gradient(60% 45% at 50% -5%, hsl(var(--hue) 95% 52% / .28), transparent 70%),
    radial-gradient(45% 40% at 100% 100%, hsl(var(--hue) 95% 45% / .14), transparent 70%),
    var(--o0);
  background-attachment: fixed;
}
/* spotlight beams, film grain aur vignette */
body::before {
  content: ''; position: fixed; inset: -20% 0 0; z-index: -1; pointer-events: none;
  background: conic-gradient(from 160deg at 15% 0, transparent 0 8deg, hsl(var(--hue) 100% 60% / .09) 16deg, transparent 26deg),
              conic-gradient(from 176deg at 85% 0, transparent 0 8deg, hsl(var(--hue) 100% 60% / .09) 16deg, transparent 26deg);
  animation: beams 9s ease-in-out infinite alternate;
}
body::after {
  content: ''; position: fixed; inset: 0; z-index: 50; pointer-events: none;
  background: radial-gradient(ellipse at 50% 40%, transparent 55%, rgba(0,0,0,.6)),
    url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='.85' numOctaves='2'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='.07'/%3E%3C/svg%3E");
}
header { position: sticky; top: 0; z-index: 40; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 10px 22px; background: hsl(var(--hue) 40% 4% / .82); backdrop-filter: blur(14px); border-bottom: 1px solid var(--o3); }
.brand { margin-right: auto; font: 1.9rem var(--display); letter-spacing: .08em; color: var(--o9); text-decoration: none; }
.brand span { color: var(--o7); text-shadow: 0 0 18px var(--o6); }
nav { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px; }
header nav a { padding: 8px 12px; font: 1.15rem var(--display); letter-spacing: .09em; color: var(--o5); text-decoration: none; border-bottom: 2px solid transparent; }
header nav a:hover { color: var(--o9); }
header nav a.active { color: var(--o8); border-color: var(--o7); text-shadow: 0 0 14px var(--o6); }
/* profile circle + dropdown */
.menu { position: relative; }
.menu summary { list-style: none; cursor: pointer; border-radius: 50%; line-height: 0; }
.menu summary::-webkit-details-marker { display: none; }
.avatar.ring { width: 44px; height: 44px; margin: 0; border: 2px solid var(--o7); box-shadow: 0 0 16px hsl(var(--hue) 95% 50% / .55); }
.dropdown { position: absolute; right: 0; top: 56px; width: 220px; padding: 8px; text-align: left; background: var(--o1); border: 1px solid var(--o4); border-radius: 12px; box-shadow: 0 20px 50px #000c; animation: rise .2s ease-out; }
.dropdown p { margin: 4px 10px 10px; } .dropdown p span { display: block; font-size: .85rem; color: var(--o5); }
.dropdown a, .dropdown button { display: block; width: 100%; margin: 0; padding: 10px; text-align: left; font: 600 .95rem system-ui, sans-serif; color: var(--o9); background: none; border: 0; border-radius: 8px; box-shadow: none; text-decoration: none; cursor: pointer; }
.dropdown a:hover, .dropdown button:hover:not(:disabled) { background: var(--o3); color: var(--o8); box-shadow: none; transform: none; }
main { max-width: 980px; margin: auto; padding: 18px 16px 60px; }
h1, h2, h3 { font-family: var(--display); font-weight: 400; letter-spacing: .06em; }
h1 { margin: 18px 0 22px; font-size: clamp(2.8rem, 8vw, 5rem); line-height: 1;
  background: linear-gradient(100deg, var(--o6) 20%, var(--o9) 45%, var(--o7) 70%); background-size: 220% 100%;
  -webkit-background-clip: text; background-clip: text; color: transparent; filter: drop-shadow(0 4px 24px hsl(var(--hue) 95% 45% / .45));
  animation: shine 7s linear infinite; }
h2 { margin: 6px 0 14px; font-size: 2rem; color: var(--o8); }
h3 { margin: 10px 0 4px; font-size: 1.5rem; }
a { color: var(--o8); }
.card, .hero { margin: 18px auto; padding: 24px 20px; border: 1px solid var(--o3); border-radius: 18px;
  background: linear-gradient(160deg, hsl(var(--hue) 32% 12% / .92), hsl(var(--hue) 40% 5% / .92));
  box-shadow: inset 0 1px 0 hsl(var(--hue) 90% 70% / .16), 0 24px 60px #000a;
  animation: rise .55s cubic-bezier(.2,.8,.2,1) backwards; }
.card:nth-of-type(2) { animation-delay: .08s; } .card:nth-of-type(3) { animation-delay: .16s; } .card:nth-of-type(n+4) { animation-delay: .24s; }
.narrow { max-width: 420px; }
.hero { padding: 40px 20px; border-color: var(--o4); background: radial-gradient(90% 120% at 50% 0, hsl(var(--hue) 90% 35% / .45), transparent 70%), var(--o1); }
.hero h2 { margin: 4px 0 14px; font-size: clamp(2.6rem, 9vw, 5.5rem); line-height: .95; color: var(--o9); }
.hero p { margin: 0; color: var(--o8); }
.muted, #status { color: var(--o5); font-size: .9rem; }
.alert { padding: 12px; font-weight: 700; background: var(--o2); border-left: 4px solid var(--o7); border-radius: 6px; }
.alert:empty { display: none; }
label { display: block; text-align: left; font-weight: 600; margin-bottom: 14px; color: var(--o8); }
input, select { display: block; width: 100%; margin-top: 6px; padding: 13px; font: inherit; color: var(--o9); background: var(--o0); border: 1px solid var(--o3); border-radius: 10px; }
input:focus, select:focus { border-color: var(--o7); box-shadow: 0 0 0 3px hsl(var(--hue) 95% 50% / .25); outline: none; }
input::file-selector-button { font: inherit; color: var(--o9); background: var(--o3); border: 0; border-radius: 6px; padding: 6px 12px; margin-right: 10px; }
button, .button, a.btn { position: relative; display: inline-block; margin: 6px 4px; padding: 11px 26px; font: 1.3rem var(--display); letter-spacing: .1em; text-decoration: none; cursor: pointer;
  color: var(--o0); background: linear-gradient(180deg, var(--o8), var(--o7) 45%, var(--o6)); border: 1px solid var(--o8); border-radius: 10px;
  box-shadow: 0 6px 24px hsl(var(--hue) 95% 45% / .4); transition: transform .15s, box-shadow .15s; }
button:hover:not(:disabled), .button:hover, a.btn:hover { transform: translateY(-2px); box-shadow: 0 10px 34px hsl(var(--hue) 95% 50% / .65); }
button:disabled { filter: brightness(.55) saturate(.6); box-shadow: none; cursor: default; }
button.ghost, button.danger, a.btn, .button.ghost-link { color: var(--o8); background: transparent; border-color: var(--o4); box-shadow: none; }
button.danger { border-style: dashed; }
a.btn.active { color: var(--o0); background: var(--o7); }
.button.small { font-size: 1.1rem; padding: 7px 18px; }
:focus-visible { outline: 3px solid var(--o8); outline-offset: 3px; }
details.card summary { cursor: pointer; text-align: left; font-weight: 600; }
details .card { border: 0; box-shadow: none; background: none; padding: 12px 0 0; margin: 0; }
.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; }
.stats .card { margin: 0; border-bottom: 3px solid var(--o7); }
.stats b { display: block; font: 3.6rem/1 var(--display); color: var(--o8); text-shadow: 0 0 24px var(--o6); }
.stats span { color: var(--o5); }
.scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th, td { padding: 11px 8px; border-bottom: 1px solid var(--o3); vertical-align: middle; }
th { font: 1.1rem var(--display); letter-spacing: .1em; color: var(--o5); }
tr.new { background: hsl(var(--hue) 90% 45% / .17); }
td.actions { white-space: nowrap; } td.actions form { display: inline; }
td.actions .button, td.actions button { padding: 6px 14px; font-size: 1.05rem; }
.badge { display: inline-block; padding: 3px 12px; border: 1px solid var(--o4); border-radius: 20px; font-size: .8rem; font-weight: 700; color: var(--o8); }
.badge.live { background: var(--o7); color: var(--o0); animation: pulse 1.4s infinite; }
.badge.finished { background: var(--o3); }
.rooms { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
.rooms article { padding: 18px 14px; border: 1px solid var(--o3); border-radius: 14px; background: var(--o0); transition: transform .2s, border-color .2s; }
.rooms article:hover { transform: translateY(-4px); border-color: var(--o7); }
.rooms p { margin: 0 0 8px; color: var(--o5); }
.avatar { width: 34px; height: 34px; margin-right: 8px; border-radius: 50%; object-fit: cover; vertical-align: middle; }
.avatar.big { width: 120px; height: 120px; margin: 0; border: 3px solid var(--o7); box-shadow: 0 0 34px hsl(var(--hue) 95% 50% / .5); }
/* leaderboard stage: 2 - 1 - 3 */
.stage { display: flex; justify-content: center; align-items: flex-end; gap: 10px; margin: 10px 0 18px; padding: 0; list-style: none; }
.stage li { flex: 1; max-width: 200px; min-width: 0; margin: 0; padding: 0; display: flex; flex-direction: column; align-items: center; background: none; border: 0; animation: rise .7s cubic-bezier(.2,.8,.2,1) backwards; }
.stage .p1 { order: 2; animation-delay: .3s; } .stage .p2 { order: 1; animation-delay: .15s; } .stage .p3 { order: 3; }
.stage .avatar { width: 58px; height: 58px; margin: 0 0 6px; border: 2px solid var(--o4); }
.stage .p1 .avatar { width: 82px; height: 82px; border-color: var(--o8); box-shadow: 0 0 34px var(--o6); }
.stage b { max-width: 100%; overflow-wrap: anywhere; } .stage span { color: var(--o5); font-size: .9rem; }
.stage em { width: 100%; margin-top: 8px; height: 62px; font: normal 3rem/62px var(--display); color: var(--o8); border-radius: 10px 10px 0 0; border: 1px solid var(--o4); border-bottom: 0; background: linear-gradient(var(--o3), transparent); }
.stage .p1 em { height: 110px; line-height: 110px; color: var(--o0); background: linear-gradient(var(--o8), var(--o6) 60%, var(--o4)); }
.stage .p2 em { height: 84px; line-height: 84px; }
/* game */
.code { margin: 0 0 14px; font: clamp(4rem, 14vw, 8.5rem)/1 var(--display); letter-spacing: .12em; color: var(--o8); text-shadow: 0 0 40px var(--o6); }
.joinbox { display: flex; flex-wrap: wrap; gap: 28px; justify-content: center; align-items: center; }
#qr { width: min(290px, 100%); background: #fff; border: 4px solid var(--o7); border-radius: 14px; box-shadow: 0 0 50px hsl(var(--hue) 95% 50% / .5); }
#qr svg { display: block; width: 100%; height: auto; }
#question { font-size: clamp(2rem, 6vw, 3.4rem); line-height: 1.05; color: var(--o9); }
#timer { display: grid; place-items: center; width: 130px; height: 130px; margin: 4px auto 20px; font: 3rem var(--display); color: var(--o8); border: 4px solid var(--o7); border-radius: 50%; box-shadow: 0 0 36px hsl(var(--hue) 95% 50% / .55), inset 0 0 30px hsl(var(--hue) 95% 50% / .3); }
#choices { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
#choices button { min-height: 88px; margin: 0; font: 700 1.2rem system-ui, sans-serif; letter-spacing: 0; color: var(--o9); background: linear-gradient(160deg, var(--o2), var(--o0)); border: 1px solid var(--o4); box-shadow: none; }
#choices button:hover:not(:disabled) { border-color: var(--o8); box-shadow: 0 0 26px hsl(var(--hue) 95% 50% / .5); }
#choices button.correct { filter: none; color: var(--o0); background: linear-gradient(var(--o8), var(--o6)); box-shadow: 0 0 40px var(--o6); }
#receipt:not(:empty) { padding: 14px; font-weight: 700; color: var(--o8); background: hsl(var(--hue) 90% 45% / .14); border: 1px solid var(--o7); border-radius: 10px; animation: rise .3s ease-out; }
ul, ol { list-style: none; padding: 0; }
li { max-width: 520px; margin: 8px auto; padding: 10px; background: var(--o1); border: 1px solid var(--o3); border-radius: 10px; overflow-wrap: anywhere; }
.chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; }
.chips li { margin: 0; padding: 5px 14px 5px 6px; border-radius: 30px; border-color: var(--o4); font-weight: 600; animation: rise .3s ease-out; }
#podium li { font: 2rem var(--display); letter-spacing: .06em; }
#podium li:first-child { font-size: 2.8rem; color: var(--o0); background: linear-gradient(var(--o8), var(--o6)); box-shadow: 0 0 44px var(--o6); }
#confetti { position: fixed; inset: 0; z-index: 45; pointer-events: none; overflow: hidden; }
#confetti i { position: absolute; top: -20px; width: 10px; height: 16px; animation: fall 2.5s linear forwards; }
@keyframes fall { to { transform: translateY(110vh) rotate(720deg); } }
@keyframes rise { from { opacity: 0; transform: translateY(22px); } }
@keyframes shine { to { background-position: -220% 0; } }
@keyframes beams { from { transform: translateX(-3%); opacity: .6; } to { transform: translateX(3%); opacity: 1; } }
@keyframes pulse { 50% { box-shadow: 0 0 18px var(--o7); } }
@media (max-width: 640px) {
  header { padding: 8px 12px; } .brand { font-size: 1.6rem; }
  header nav { order: 3; width: 100%; } header nav a { font-size: 1.05rem; padding: 4px 7px; }
  #choices { grid-template-columns: 1fr; } #choices button { min-height: 60px; }
}
@media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } #confetti { display: none; } }

~~~~
