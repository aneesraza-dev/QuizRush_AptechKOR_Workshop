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
