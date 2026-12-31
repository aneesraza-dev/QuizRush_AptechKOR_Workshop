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
