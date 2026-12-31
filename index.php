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
