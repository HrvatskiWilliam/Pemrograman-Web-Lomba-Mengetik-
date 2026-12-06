
const input = document.getElementById('typingInput'),
    target = window.typingTarget,
    timerEl = document.getElementById('timer'),
    wpmEl = document.getElementById('wpm'),
    accEl = document.getElementById('accuracy'),
    car = document.getElementById('car'),
    msg = document.getElementById('gameMessage');

let started = false,
    startAt = 0,
    tick = null;

document.getElementById('startBtn').addEventListener('click', () => {
    clearInterval(tick);
    input.value = '';
    input.disabled = false;
    input.focus();
    started = true;
    startAt = Date.now();
    timerEl.textContent = '0.0s';
    wpmEl.textContent = '0';
    accEl.textContent = '100%';
    car.style.left = '0%';
    msg.textContent = 'Gas! Ketik teks sampai selesai.';
    tick = setInterval(update, 100);
});

function update() {
    if (!started) return;

    let sec = (Date.now() - startAt) / 1000;
    timerEl.textContent = sec.toFixed(1) + 's';

    let typed = input.value;
    let correct = 0;

    for (let i = 0; i < typed.length && i < target.length; i++)
        if (typed[i] === target[i]) correct++;

    let accuracy = typed.length ? Math.round(correct / typed.length * 100) : 100;

    accEl.textContent = accuracy + '%';
    wpmEl.textContent = sec > 0 ? Math.round((typed.length / 5) / (sec / 60)) : 0;
    car.style.left = Math.min(100, correct / target.length * 100) + '%';

    if (typed === target) {
        finish(sec, accuracy);
    }
}

function finish(sec, accuracy) {
    started = false;
    clearInterval(tick);
    input.disabled = true;

    let wpm = Math.round((target.length / 5) / (sec / 60));
    let score = Math.max(0, Math.round(wpm * accuracy / 100));

    msg.textContent = `Finish! Skor ${score} · ${wpm} WPM · Akurasi ${accuracy}%. Menyimpan skor...`;

    document.getElementById('scoreValue').value = score;
    document.getElementById('scoreDetail').value = `${wpm} WPM, akurasi ${accuracy}%, waktu ${sec.toFixed(1)} detik`;
    document.getElementById('scoreForm').submit();
}

input.addEventListener('input', () => {
    if (started) update();
});
