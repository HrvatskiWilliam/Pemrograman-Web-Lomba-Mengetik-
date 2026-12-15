/* BalapSound — synthetic Web Audio SFX + looping BGM (no external audio files, kept quiet) */
(function () {
  var ctx = null;
  var sfxGain = null;
  var bgmGain = null;

  /* ---- Settings (persisted in localStorage, synced across pages) ---- */
  function loadSettings() {
    var s = { bgmEnabled: true, bgmVolume: 0.35, bgmStyle: 'tokyo', sfxEnabled: true, sfxVolume: 0.7 };
    try {
      var legacyMuted = localStorage.getItem('balapMuted');
      if (legacyMuted !== null) s.sfxEnabled = legacyMuted !== '1';
      if (localStorage.getItem('balapBgmEnabled') !== null) s.bgmEnabled = localStorage.getItem('balapBgmEnabled') === '1';
      if (localStorage.getItem('balapSfxEnabled') !== null) s.sfxEnabled = localStorage.getItem('balapSfxEnabled') === '1';
      var bv = parseFloat(localStorage.getItem('balapBgmVolume'));
      if (!isNaN(bv)) s.bgmVolume = Math.max(0, Math.min(1, bv));
      var sv = parseFloat(localStorage.getItem('balapSfxVolume'));
      if (!isNaN(sv)) s.sfxVolume = Math.max(0, Math.min(1, sv));
      var st = localStorage.getItem('balapBgmStyle');
      if (st === 'tokyo' || st === 'nismo') s.bgmStyle = st;
    } catch (e) {}
    return s;
  }
  var settings = loadSettings();

  function saveSettings() {
    try {
      localStorage.setItem('balapBgmEnabled', settings.bgmEnabled ? '1' : '0');
      localStorage.setItem('balapBgmVolume', String(settings.bgmVolume));
      localStorage.setItem('balapBgmStyle', settings.bgmStyle);
      localStorage.setItem('balapSfxEnabled', settings.sfxEnabled ? '1' : '0');
      localStorage.setItem('balapSfxVolume', String(settings.sfxVolume));
      localStorage.setItem('balapMuted', settings.sfxEnabled ? '0' : '1');
    } catch (e) {}
  }

  function ac() {
    if (!ctx) {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return null;
      ctx = new AC();
      sfxGain = ctx.createGain();
      bgmGain = ctx.createGain();
      sfxGain.connect(ctx.destination);
      bgmGain.connect(ctx.destination);
      applyGains();
    }
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
  }

  function applyGains() {
    if (!ctx) return;
    sfxGain.gain.setValueAtTime(settings.sfxEnabled ? settings.sfxVolume * 0.6 : 0, ctx.currentTime);
    bgmGain.gain.setValueAtTime(settings.bgmEnabled ? settings.bgmVolume * 0.35 : 0, ctx.currentTime);
  }

  function tone(freq, dur, type, vol, delay, slideTo) {
    if (!settings.sfxEnabled) return;
    var c = ac();
    if (!c) return;
    var t = c.currentTime + (delay || 0);
    var o = c.createOscillator();
    var g = c.createGain();
    o.type = type || 'sine';
    o.frequency.setValueAtTime(freq, t);
    if (slideTo) o.frequency.exponentialRampToValueAtTime(Math.max(20, slideTo), t + dur);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(vol || 0.12, t + 0.012);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    o.connect(g);
    g.connect(sfxGain);
    o.start(t);
    o.stop(t + dur + 0.05);
  }

  function noiseBurst(dur, vol, delay, fFrom, fTo) {
    if (!settings.sfxEnabled) return;
    var c = ac();
    if (!c) return;
    var t = c.currentTime + (delay || 0);
    var len = Math.max(1, Math.floor(dur * c.sampleRate));
    var buf = c.createBuffer(1, len, c.sampleRate);
    var d = buf.getChannelData(0);
    for (var i = 0; i < len; i++) d[i] = Math.random() * 2 - 1;
    var src = c.createBufferSource();
    src.buffer = buf;
    var f = c.createBiquadFilter();
    f.type = 'bandpass';
    f.Q.value = 1.1;
    f.frequency.setValueAtTime(Math.max(40, fFrom), t);
    f.frequency.exponentialRampToValueAtTime(Math.max(40, fTo), t + dur);
    var g = c.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(vol, t + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    src.connect(f);
    f.connect(g);
    g.connect(sfxGain);
    src.start(t);
    src.stop(t + dur + 0.05);
  }

  /* ---- BGM generator (lookahead scheduler, 16th notes) ---- */
  function midiFreq(m) { return 440 * Math.pow(2, (m - 69) / 12); }

  var BGM_STYLES = {
    tokyo: {
      bpm: 92,
      // A minor progression: Am - F - C - G (bass root midi, chord intervals)
      chords: [
        { root: 45, tones: [0, 3, 7, 12] },
        { root: 41, tones: [0, 4, 7, 12] },
        { root: 48, tones: [0, 4, 7, 12] },
        { root: 43, tones: [0, 4, 7, 12] }
      ]
    },
    nismo: {
      bpm: 128,
      // D minor drive: Dm - Bb - F - C
      chords: [
        { root: 38, tones: [0, 3, 7, 12] },
        { root: 34, tones: [0, 4, 7, 12] },
        { root: 41, tones: [0, 4, 7, 12] },
        { root: 36, tones: [0, 4, 7, 12] }
      ]
    }
  };

  var bgmTimer = null;
  var nextNoteTime = 0;
  var current16 = 0;

  function bgmTone(freq, time, dur, type, vol, slideTo) {
    var o = ctx.createOscillator();
    var g = ctx.createGain();
    o.type = type;
    o.frequency.setValueAtTime(freq, time);
    if (slideTo) o.frequency.exponentialRampToValueAtTime(Math.max(20, slideTo), time + dur);
    g.gain.setValueAtTime(0.0001, time);
    g.gain.exponentialRampToValueAtTime(vol, time + 0.015);
    g.gain.exponentialRampToValueAtTime(0.0001, time + dur);
    var lp = ctx.createBiquadFilter();
    lp.type = 'lowpass';
    lp.frequency.value = 1600;
    o.connect(lp);
    lp.connect(g);
    g.connect(bgmGain);
    o.start(time);
    o.stop(time + dur + 0.05);
  }

  function bgmHat(time, vol) {
    var dur = 0.04;
    var len = Math.max(1, Math.floor(dur * ctx.sampleRate));
    var buf = ctx.createBuffer(1, len, ctx.sampleRate);
    var d = buf.getChannelData(0);
    for (var i = 0; i < len; i++) d[i] = Math.random() * 2 - 1;
    var src = ctx.createBufferSource();
    src.buffer = buf;
    var f = ctx.createBiquadFilter();
    f.type = 'highpass';
    f.frequency.value = 6500;
    var g = ctx.createGain();
    g.gain.setValueAtTime(vol, time);
    g.gain.exponentialRampToValueAtTime(0.0001, time + dur);
    src.connect(f);
    f.connect(g);
    g.connect(bgmGain);
    src.start(time);
    src.stop(time + dur + 0.02);
  }

  function scheduleStep(step, time) {
    var style = BGM_STYLES[settings.bgmStyle] || BGM_STYLES.tokyo;
    var bar = Math.floor(step / 16) % style.chords.length;
    var chord = style.chords[bar];
    var inBar = step % 16;

    // Kick on every beat
    if (inBar % 4 === 0) bgmTone(120, time, 0.12, 'sine', 0.5, 42);

    if (settings.bgmStyle === 'nismo') {
      // Driving 16th bassline on the root
      bgmTone(midiFreq(chord.root - 12), time, 0.09, 'sawtooth', 0.34);
      // Fast arp up-down, two octaves above root
      var arpPattern = [0, 1, 2, 3, 2, 1, 2, 3];
      var arpNote = chord.root + 24 + chord.tones[arpPattern[inBar % 8]];
      bgmTone(midiFreq(arpNote), time, 0.09, 'triangle', 0.16);
      // Hats on offbeats
      if (inBar % 4 === 2) bgmHat(time, 0.12);
    } else {
      // Tokyo: pulsing 8th-note bass with octave pops
      if (inBar % 2 === 0) {
        var bassMidi = chord.root - 12 + (inBar === 14 ? 12 : 0);
        bgmTone(midiFreq(bassMidi), time, 0.16, 'sawtooth', 0.3);
      }
      // Light arpeggio every 16th
      var arpSeq = [0, 1, 2, 3, 2, 1, 2, 3, 0, 1, 2, 3, 2, 1, 3, 2];
      var arpMidi = chord.root + 24 + chord.tones[arpSeq[inBar]];
      bgmTone(midiFreq(arpMidi), time, 0.14, 'triangle', 0.13);
      if (inBar % 4 === 2) bgmHat(time, 0.07);
    }
  }

  function bgmScheduler() {
    var style = BGM_STYLES[settings.bgmStyle] || BGM_STYLES.tokyo;
    var secPer16 = 60 / style.bpm / 4;
    while (nextNoteTime < ctx.currentTime + 0.12) {
      scheduleStep(current16, nextNoteTime);
      nextNoteTime += secPer16;
      current16 = (current16 + 1) % 64;
    }
  }

  function startBgm() {
    if (!settings.bgmEnabled || bgmTimer !== null) return;
    if (!ac()) return;
    applyGains();
    current16 = 0;
    nextNoteTime = ctx.currentTime + 0.08;
    bgmTimer = setInterval(bgmScheduler, 25);
  }

  function stopBgm() {
    if (bgmTimer !== null) {
      clearInterval(bgmTimer);
      bgmTimer = null;
    }
  }

  function restartBgm() {
    stopBgm();
    startBgm();
  }

  /* ---- Public SFX API ---- */
  var BalapSound = {
    isMuted: function () { return !settings.sfxEnabled; },
    setMuted: function (m) {
      settings.sfxEnabled = !m;
      saveSettings();
      applyGains();
      syncPanel();
    },
    toggleMute: function () {
      BalapSound.setMuted(settings.sfxEnabled);
      if (settings.sfxEnabled) BalapSound.playClick();
    },
    getSettings: function () {
      return {
        bgmEnabled: settings.bgmEnabled, bgmVolume: settings.bgmVolume, bgmStyle: settings.bgmStyle,
        sfxEnabled: settings.sfxEnabled, sfxVolume: settings.sfxVolume
      };
    },
    startBgm: startBgm,
    stopBgm: stopBgm,

    playClick: function () {
      tone(1700, 0.05, 'square', 0.05);
      tone(880, 0.06, 'sine', 0.08, 0.01);
    },
    playEngineRev: function () {
      tone(58, 0.55, 'sawtooth', 0.13, 0, 230);
      tone(87, 0.5, 'sawtooth', 0.09, 0.03, 320);
      noiseBurst(0.45, 0.07, 0.05, 320, 2600);
    },
    playTypeOk: function () {
      noiseBurst(0.035, 0.08, 0, 2600, 1800);
      tone(1500, 0.03, 'triangle', 0.05);
    },
    playTypeErr: function () {
      tone(150, 0.13, 'square', 0.09, 0, 92);
    },
    playNosBoost: function () {
      noiseBurst(0.5, 0.1, 0, 420, 3100);
      tone(340, 0.42, 'sawtooth', 0.045, 0.02, 980);
    },
    playSuccess: function () {
      tone(659, 0.12, 'sine', 0.1, 0);
      tone(880, 0.12, 'sine', 0.1, 0.07);
      tone(1318, 0.18, 'sine', 0.09, 0.14);
    },
    playWin: function () {
      var notes = [523, 659, 784, 1046, 784, 1046, 1318];
      for (var i = 0; i < notes.length; i++) tone(notes[i], 0.2, 'triangle', 0.11, i * 0.09);
      noiseBurst(0.3, 0.05, 0.4, 2000, 3200);
    },
    playLose: function () {
      var notes = [392, 330, 262, 196];
      for (var i = 0; i < notes.length; i++) tone(notes[i], 0.22, 'sine', 0.1, i * 0.14);
    },
    playCoin: function () {
      tone(1568, 0.09, 'triangle', 0.12, 0);
      tone(2093, 0.22, 'triangle', 0.12, 0.07);
      tone(3136, 0.16, 'sine', 0.06, 0.07);
    },
    playTest: function () {
      if (!ac()) return;
      var wasEnabled = settings.sfxEnabled;
      sfxGain.gain.setValueAtTime(settings.sfxVolume * 0.6, ctx.currentTime);
      var prev = settings.sfxEnabled;
      settings.sfxEnabled = true;
      BalapSound.playClick();
      BalapSound.playSuccess();
      settings.sfxEnabled = prev;
      setTimeout(function () { applyGains(); }, 700);
      if (!wasEnabled) { /* gain restored by applyGains above */ }
    }
  };

  window.BalapSound = BalapSound;

  /* ---- Settings panel + gear button ---- */
  var panel = null;

  function syncPanel() {
    if (!panel) return;
    panel.querySelector('#bgmEnabled').checked = settings.bgmEnabled;
    var bv = panel.querySelector('#bgmVolume');
    bv.value = Math.round(settings.bgmVolume * 100);
    panel.querySelector('#bgmVolumeVal').textContent = Math.round(settings.bgmVolume * 100) + '%';
    panel.querySelector('#bgmStyle').value = settings.bgmStyle;
    panel.querySelector('#sfxEnabled').checked = settings.sfxEnabled;
    var sv = panel.querySelector('#sfxVolume');
    sv.value = Math.round(settings.sfxVolume * 100);
    panel.querySelector('#sfxVolumeVal').textContent = Math.round(settings.sfxVolume * 100) + '%';
  }

  function applySettingsFromPanel() {
    settings.bgmEnabled = panel.querySelector('#bgmEnabled').checked;
    settings.bgmVolume = parseInt(panel.querySelector('#bgmVolume').value, 10) / 100;
    settings.bgmStyle = panel.querySelector('#bgmStyle').value;
    settings.sfxEnabled = panel.querySelector('#sfxEnabled').checked;
    settings.sfxVolume = parseInt(panel.querySelector('#sfxVolume').value, 10) / 100;
    saveSettings();
    applyGains();
    if (settings.bgmEnabled) restartBgm(); else stopBgm();
    syncPanel();
  }

  function buildPanel() {
    if (panel) return panel;
    panel = document.createElement('div');
    panel.id = 'audio-settings-panel';
    panel.className = 'audio-panel';
    panel.hidden = true;
    panel.innerHTML =
      '<div class="audio-panel-head"><span>⚙️ Pengaturan Audio</span>' +
      '<button type="button" class="audio-panel-close" data-close aria-label="Tutup">✕</button></div>' +
      '<label class="audio-row"><span>Background Music (BGM)</span>' +
      '<input type="checkbox" id="bgmEnabled" checked></label>' +
      '<label class="audio-row"><span>Volume BGM</span>' +
      '<span class="audio-vol"><input type="range" id="bgmVolume" min="0" max="100" value="35">' +
      '<span id="bgmVolumeVal">35%</span></span></label>' +
      '<label class="audio-row"><span>Style Musik</span>' +
      '<select id="bgmStyle"><option value="tokyo">Tokyo Synthwave</option>' +
      '<option value="nismo">Nismo Rush</option></select></label>' +
      '<label class="audio-row"><span>Efek Suara (SFX)</span>' +
      '<input type="checkbox" id="sfxEnabled" checked></label>' +
      '<label class="audio-row"><span>Volume SFX</span>' +
      '<span class="audio-vol"><input type="range" id="sfxVolume" min="0" max="100" value="70">' +
      '<span id="sfxVolumeVal">70%</span></span></label>' +
      '<div class="audio-row"><span>Tes bunyi</span>' +
      '<button type="button" class="audio-test-btn" id="sfxTest">Tes Suara</button></div>' +
      '<div class="audio-panel-foot">' +
      '<button type="button" class="audio-close-btn" data-close>Tutup</button>' +
      '<button type="button" class="audio-save-btn" id="audioSave">Simpan</button></div>';
    document.body.appendChild(panel);

    panel.querySelector('#bgmEnabled').addEventListener('change', applySettingsFromPanel);
    panel.querySelector('#bgmStyle').addEventListener('change', applySettingsFromPanel);
    ['bgmVolume', 'sfxVolume'].forEach(function (id) {
      panel.querySelector('#' + id).addEventListener('input', function () {
        settings.bgmVolume = parseInt(panel.querySelector('#bgmVolume').value, 10) / 100;
        settings.sfxVolume = parseInt(panel.querySelector('#sfxVolume').value, 10) / 100;
        saveSettings();
        applyGains();
        syncPanel();
      });
    });
    panel.querySelector('#sfxEnabled').addEventListener('change', applySettingsFromPanel);
    panel.querySelector('#sfxTest').addEventListener('click', function () { BalapSound.playTest(); });
    panel.querySelector('#audioSave').addEventListener('click', function () {
      applySettingsFromPanel();
      panel.hidden = true;
    });
    panel.querySelectorAll('[data-close]').forEach(function (b) {
      b.addEventListener('click', function () { panel.hidden = true; });
    });
    syncPanel();
    return panel;
  }

  function initGearButtons() {
    var converted = document.querySelectorAll('[data-sound-toggle]');
    if (converted.length) {
      converted.forEach(function (b) {
        b.removeAttribute('data-sound-toggle');
        b.className = 'sound-setting-btn';
        b.textContent = '⚙️ Audio';
        b.title = 'Pengaturan audio';
      });
    } else {
      var fb = document.createElement('button');
      fb.type = 'button';
      fb.className = 'sound-setting-btn sound-setting-floating';
      fb.setAttribute('aria-label', 'Pengaturan audio');
      fb.textContent = '⚙️ Audio';
      document.body.appendChild(fb);
    }
    document.querySelectorAll('.sound-setting-btn').forEach(function (b) {
      b.addEventListener('click', function (e) {
        e.stopPropagation();
        var p = buildPanel();
        p.hidden = !p.hidden;
      });
    });
    buildPanel();
    syncPanel();
  }

  document.addEventListener('click', function (e) {
    if (panel && !panel.hidden && !e.target.closest('#audio-settings-panel,.sound-setting-btn')) {
      panel.hidden = true;
    }
    var rev = e.target.closest ? e.target.closest('.btn-masuk,.btn-pilih') : null;
    if (rev) { BalapSound.playEngineRev(); return; }
    var coinBtn = e.target.closest ? e.target.closest('#claimBtn,.btn-buy') : null;
    if (coinBtn) { BalapSound.playCoin(); return; }
    if (e.target.closest('a,button')) BalapSound.playClick();
  });

  // Unlock + start BGM on first user interaction (autoplay policy)
  ['pointerdown', 'keydown', 'touchstart'].forEach(function (evt) {
    document.addEventListener(evt, function () {
      if (settings.bgmEnabled) startBgm();
    });
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGearButtons);
  } else {
    initGearButtons();
  }
})();
