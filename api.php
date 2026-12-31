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
