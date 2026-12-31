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
