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
