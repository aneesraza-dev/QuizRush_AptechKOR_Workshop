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
