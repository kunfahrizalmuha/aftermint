/* Aftermint 60 second recap: slides drawn on a canvas from the page's data, played in the page and recorded to a
   video file with MediaRecorder. No images from other sites are drawn, so the canvas stays exportable. */
(function () {
  'use strict';
  var node = document.getElementById('am-data');
  var stage = document.querySelector('[data-recap-stage]');
  if (!node || !stage) return;
  var D;
  try { D = JSON.parse(node.textContent); } catch (e) { return; }

  var cv = stage.querySelector('canvas'), ctx = cv.getContext('2d');
  var W = 1280, H = 720;
  var BG = '#0e131c', PANEL = '#161d29', INK = '#f4f6fa', MUTED = '#9aa4b5', LINE = '#263041', UP = '#2fcf86', DOWN = '#ff5c63', ACC = '#7c8cff';
  var DISP = '"Red Hat Display", system-ui, sans-serif', BODY = '"Red Hat Text", system-ui, sans-serif';
  var SERIES = ['#3d8ff0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#0aac23', '#9887ef', '#ec4647'];

  // ---------- formatting ----------
  function usd(v) {
    if (v === null || v === undefined) return 'not listed';
    var a = Math.abs(v);
    if (a >= 1e9) return '$' + (a / 1e9).toFixed(2) + 'B';
    if (a >= 1e6) return '$' + (a / 1e6).toFixed(a >= 1e8 ? 0 : 1) + 'M';
    if (a >= 1e4) return '$' + Math.round(a / 1e3) + 'K';
    if (a >= 100) return '$' + Math.round(a);
    if (a >= 1) return '$' + a.toFixed(2);
    return '$' + a.toPrecision(2);
  }
  function sgn(p) { if (p === null || p === undefined) return 'flat'; var v = Math.round(p); return (v > 0 ? '+' : v < 0 ? '−' : '') + Math.abs(v) + '%'; }
  function int(n) { return Math.round(n).toLocaleString('en-US'); }
  function ease(t) { t = Math.max(0, Math.min(1, t)); return 1 - Math.pow(1 - t, 3); }
  function rr(x, y, w, h, r) { r = Math.min(r, h / 2, w / 2); ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
  function text(s, x, y, font, color, align) { ctx.font = font; ctx.fillStyle = color; ctx.textAlign = align || 'left'; ctx.fillText(s, x, y); ctx.textAlign = 'left'; }
  function fit(s, font, max) { ctx.font = font; if (ctx.measureText(s).width <= max) return s; while (s.length > 3 && ctx.measureText(s + '...').width > max) s = s.slice(0, -1); return s + '...'; }
  function letter(sym, x, y, r, color) {
    ctx.fillStyle = color; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
    text(String(sym || '?').replace(/[^A-Za-z0-9]/g, '').slice(0, 1).toUpperCase() || '?', x, y + r * 0.36, '800 ' + Math.round(r * 1.05) + 'px ' + DISP, '#fff', 'center');
  }
  function hashColor(s) { var h = 0; s = String(s || ''); for (var i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0; return SERIES[h % SERIES.length]; }

  // ---------- slides ----------
  function title(kicker, head, a) {
    ctx.globalAlpha = a;
    text(kicker, 80, 118, '700 22px ' + BODY, ACC);
    text(head, 80, 176, '800 52px ' + DISP, INK);
    ctx.globalAlpha = 1;
  }
  function barList(rows, t, opts) {
    // rows: [label, sub, value, display, color]
    var max = 0; rows.forEach(function (r) { max = Math.max(max, Math.abs(r[2])); }); max = max || 1;
    var y0 = 250, rowH = Math.min(84, 380 / Math.max(rows.length, 1)), bx = 470, bw = W - 80 - bx - 170;
    rows.forEach(function (r, i) {
      var k = ease((t - 0.35 - i * 0.12) / 0.9), y = y0 + i * rowH;
      ctx.globalAlpha = Math.min(1, k * 1.6);
      letter(r[0], 104, y + 22, 22, r[4] || hashColor(r[0]));
      text(fit(r[0], '750 28px ' + DISP, 290), 142, y + 22, '750 28px ' + DISP, INK);
      if (r[1]) text(fit(r[1], '500 18px ' + BODY, 300), 142, y + 48, '500 18px ' + BODY, MUTED);
      ctx.fillStyle = LINE; rr(bx, y + 8, bw, 22, 11); ctx.fill();
      ctx.fillStyle = opts && opts.color ? opts.color(r) : (r[4] || ACC);
      rr(bx, y + 8, Math.max(22, bw * Math.abs(r[2]) / max * k), 22, 11); ctx.fill();
      text(r[3], W - 80, y + 28, '800 30px ' + DISP, opts && opts.color ? opts.color(r) : INK, 'right');
      ctx.globalAlpha = 1;
    });
  }
  function bigNumber(value, label, x, y, t, fmt, color) {
    var k = ease(t / 1.2);
    text(fmt(value * k), x, y, '800 110px ' + DISP, color || INK);
    text(label, x, y + 50, '500 26px ' + BODY, MUTED);
  }
  function wrap(s, font, max) {
    ctx.font = font; var words = String(s).split(' '), lines = [], cur = '';
    words.forEach(function (w) { var test = cur ? cur + ' ' + w : w; if (ctx.measureText(test).width > max && cur) { lines.push(cur); cur = w; } else cur = test; });
    if (cur) lines.push(cur); return lines;
  }

  var slides = [];
  slides.push({ name: 'SOL today', dur: 6, draw: function (t) {
    var a = ease(t / 0.6);
    ctx.globalAlpha = a;
    text('Solana today', 80, 150, '700 30px ' + BODY, ACC);
    text(D.date_label, 80, 236, '800 76px ' + DISP, INK);
    if (D.sol) {
      text('SOL', 80, 360, '700 30px ' + BODY, MUTED);
      bigNumber(D.sol.price, '', 80, 470, t, function (v) { return '$' + v.toFixed(2); });
      var ch = D.sol.ch24, col = ch >= 0 ? UP : DOWN, label = sgn(ch) + ' in 24 hours';
      ctx.font = '800 30px ' + DISP; var w = ctx.measureText(label).width + 40;
      ctx.fillStyle = col; ctx.globalAlpha = a * 0.18; rr(80, 520, w, 54, 27); ctx.fill(); ctx.globalAlpha = a;
      text(label, 100, 557, '800 30px ' + DISP, col);
    }
    text('A 60 second recap of the Solana market', 80, 640, '500 24px ' + BODY, MUTED);
    ctx.globalAlpha = 1;
  } });
  if (D.gainers && D.gainers.length) {
    slides.push({ name: 'Gainers', dur: 7, draw: function (t) {
      title('Biggest gainers, 24 hours', 'Up the most on Solana', ease(t / 0.5));
      barList(D.gainers.slice(0, 5).map(function (c) { return [c.symbol, c.name + ' · ' + usd(c.mcap), c.ch24, sgn(c.ch24), UP]; }), t, { color: function () { return UP; } });
    } });
  }
  if (D.losers && D.losers.length) {
    slides.push({ name: 'Losers', dur: 7, draw: function (t) {
      title('Biggest losers, 24 hours', 'Down the most on Solana', ease(t / 0.5));
      barList(D.losers.slice(0, 5).map(function (c) { return [c.symbol, c.name + ' · ' + usd(c.mcap), c.ch24, sgn(c.ch24), DOWN]; }), t, { color: function () { return DOWN; } });
    } });
  }
  if (D.volume && D.volume.leaders && D.volume.leaders.length) {
    slides.push({ name: 'Volume', dur: 7, draw: function (t) {
      title('Where the volume went', usd(D.volume.total) + ' traded across ' + int(D.volume.coins) + ' tokens', ease(t / 0.5));
      barList(D.volume.leaders.slice(0, 5).map(function (c, i) { return [c.symbol, sgn(c.ch24) + ' on the day', c.vol, usd(c.vol), SERIES[i % SERIES.length]]; }), t);
    } });
  }
  if (D.sectors && D.sectors.length) {
    slides.push({ name: 'Sectors', dur: 7, draw: function (t) {
      title('Sectors over the day', 'Market cap change by sector', ease(t / 0.5));
      var rows = D.sectors.slice(0, 8), max = 0; rows.forEach(function (s) { max = Math.max(max, Math.abs(s.ret24)); }); max = max || 1;
      var cx = 760, half = 300, y0 = 236, rh = 52;
      ctx.strokeStyle = LINE; ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(cx, y0 - 10); ctx.lineTo(cx, y0 + rows.length * rh); ctx.stroke();
      rows.forEach(function (s, i) {
        var k = ease((t - 0.3 - i * 0.08) / 0.8), y = y0 + i * rh, w = half * Math.abs(s.ret24) / max * k, up = s.ret24 >= 0;
        ctx.globalAlpha = Math.min(1, k * 1.6);
        text(fit(s.name, '650 24px ' + BODY, 330), 80, y + 30, '650 24px ' + BODY, INK);
        ctx.fillStyle = up ? UP : DOWN; rr(up ? cx : cx - w, y + 10, Math.max(6, w), 26, 6); ctx.fill();
        text(sgn(s.ret24 * 100), up ? cx + w + 14 : cx - w - 14, y + 32, '800 24px ' + DISP, up ? UP : DOWN, up ? 'left' : 'right');
        ctx.globalAlpha = 1;
      });
    } });
  }
  if (D.launches) {
    slides.push({ name: 'Launches', dur: 8, draw: function (t) {
      var L = D.launches;
      title('New launches today', 'Every launchpad token, read two hours in', ease(t / 0.5));
      bigNumber(L.n, 'tokens launched so far today (UTC)', 80, 380, t, int);
      var k = ease((t - 1.2) / 0.8);
      ctx.globalAlpha = k;
      var lines = [];
      lines.push('About ' + int(L.per_hour) + ' an hour' + (L.yesterday_per_hour ? ', ' + int(L.yesterday_per_hour) + ' an hour yesterday' : ''));
      if (L.second_hour !== null) lines.push(Math.round(L.second_hour * 1000) / 10 + '% still traded in their second hour');
      if (L.top) lines.push('Busiest: ' + L.top.name + ', ' + usd(L.top.vol) + ' by ' + int(L.top.traders) + ' wallets');
      lines.forEach(function (l, i) { text(fit(l, '600 28px ' + BODY, W - 160), 80, 500 + i * 46, '600 28px ' + BODY, i === 1 ? DOWN : INK); });
      ctx.globalAlpha = 1;
    } });
  }
  if (D.graduations) {
    slides.push({ name: 'Graduations', dur: 7, draw: function (t) {
      var G = D.graduations;
      title('Graduations', G.n !== null ? int(G.n) + ' graduated on ' + new Date(G.day + 'T00:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' }) : 'The newest graduates', ease(t / 0.5));
      barList((G.top || []).slice(0, 4).map(function (g, i) { return [g.symbol || g.name, (g.dest || 'graduated') + ' · FDV ' + usd(g.fdv), g.vol24 || 0, usd(g.vol24), SERIES[(i + 2) % SERIES.length]]; }), t);
    } });
  }
  if (D.treasury) {
    slides.push({ name: 'Treasuries', dur: 7, draw: function (t) {
      var T = D.treasury;
      title('Treasury companies', (T.holdings / 1e6).toFixed(1) + 'M SOL held by ' + T.companies + ' public companies', ease(t / 0.5));
      bigNumber(T.under, 'of ' + T.known + ' are under water at today\'s SOL price', 80, 390, t, function (v) { return String(Math.round(v)); }, T.under ? DOWN : UP);
      var k = ease((t - 1.2) / 0.8); ctx.globalAlpha = k;
      if (T.avg_cost && D.sol) {
        var x0 = 80, x1 = W - 80, max = Math.max(T.avg_cost, D.sol.price) * 1.25, y = 560;
        ctx.fillStyle = LINE; rr(x0, y, x1 - x0, 14, 7); ctx.fill();
        var px = x0 + (x1 - x0) * D.sol.price / max, cx2 = x0 + (x1 - x0) * T.avg_cost / max;
        ctx.fillStyle = DOWN; ctx.globalAlpha = k * 0.4; rr(Math.min(px, cx2), y, Math.abs(cx2 - px), 14, 7); ctx.fill(); ctx.globalAlpha = k;
        ctx.fillStyle = INK; ctx.beginPath(); ctx.arc(px, y + 7, 12, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = DOWN; ctx.beginPath(); ctx.arc(cx2, y + 7, 12, 0, Math.PI * 2); ctx.fill();
        text('SOL ' + usd(D.sol.price), px, y - 18, '700 22px ' + BODY, INK, 'center');
        text('Their average cost ' + usd(T.avg_cost), cx2, y + 52, '700 22px ' + BODY, DOWN, 'center');
      }
      ctx.globalAlpha = 1;
    } });
  }
  var used = slides.reduce(function (s, x) { return s + x.dur; }, 0);
  slides.push({ name: 'More', dur: Math.max(4, 60 - used), draw: function (t) {
    var a = ease(t / 0.6); ctx.globalAlpha = a;
    text('The full recap, with every number', 80, 250, '700 30px ' + BODY, ACC);
    var lines = wrap(D.host || location.host + '/recap', '800 64px ' + DISP, W - 160);
    lines.forEach(function (l, i) { text(l, 80, 340 + i * 74, '800 64px ' + DISP, INK); });
    text('Sector rotation, treasury companies, launch survival and a live board.', 80, 480 + (lines.length - 1) * 74, '500 26px ' + BODY, MUTED);
    text('Data provided by Coingecko. Not financial advice.', 80, 540 + (lines.length - 1) * 74, '500 26px ' + BODY, MUTED);
    ctx.globalAlpha = 1;
  } });
  var TOTAL = slides.reduce(function (s, x) { return s + x.dur; }, 0);
  var starts = []; slides.reduce(function (acc, s) { starts.push(acc); return acc + s.dur; }, 0);

  function frame(T) {
    T = Math.max(0, Math.min(TOTAL - 0.001, T));
    var i = 0; while (i < slides.length - 1 && T >= starts[i + 1]) i++;
    var local = T - starts[i], s = slides[i];
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.fillStyle = BG; ctx.fillRect(0, 0, W, H);
    // soft panel and brand
    // Brand mark (assets/brand, bold small geometry): survival steps and the green survivor dot.
    var k = 30 / 48, ox = W - 230, oy = 40;
    ctx.fillStyle = INK; rr(ox, oy, 30, 30, 10 * k); ctx.fill();
    ctx.strokeStyle = BG; ctx.lineWidth = 5.4 * k; ctx.lineJoin = 'miter'; ctx.lineCap = 'butt'; ctx.beginPath();
    [[8, 12], [17, 12], [17, 25], [26, 25], [26, 32], [36, 32]].forEach(function (p, j) { var X = ox + p[0] * k, Y = oy + p[1] * k; if (j) ctx.lineTo(X, Y); else ctx.moveTo(X, Y); }); ctx.stroke();
    ctx.fillStyle = '#54c57a'; ctx.beginPath(); ctx.arc(ox + 36 * k, oy + 32 * k, 5.2 * k, 0, Math.PI * 2); ctx.fill();
    text('Aftermint', W - 190, 64, '750 24px ' + DISP, INK);
    // slide, with fade out at the end
    var fade = Math.min(1, (s.dur - local) / 0.35);
    ctx.save(); ctx.globalAlpha = 1; s.draw(local); ctx.restore();
    if (fade < 1) { ctx.fillStyle = 'rgba(14,19,28,' + (1 - fade) + ')'; ctx.fillRect(0, 0, W, H); }
    // progress
    ctx.fillStyle = LINE; ctx.fillRect(0, H - 6, W, 6);
    ctx.fillStyle = ACC; ctx.fillRect(0, H - 6, W * T / TOTAL, 6);
    text(slides.map(function (x, j) { return j === i ? x.name : ''; }).join(''), 80, H - 30, '600 18px ' + BODY, MUTED);
    text('Data: Coingecko', W - 80, H - 30, '600 18px ' + BODY, MUTED, 'right');
    return i;
  }

  // ---------- player ----------
  var playing = false, t0 = 0, pos = 0, raf = 0, recorder = null;
  var btn = document.querySelector('[data-recap-toggle]'), big = document.querySelector('[data-recap-play]');
  var restartBtn = document.querySelector('[data-recap-restart]'), recBtn = document.querySelector('[data-recap-record]');
  var timeEl = document.querySelector('[data-recap-time]'), chapters = document.querySelector('[data-recap-chapters]'), note = document.querySelector('[data-recap-note]');
  function mmss(s) { s = Math.floor(s); return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }
  slides.forEach(function (s, i) {
    var b = document.createElement('button'); b.type = 'button'; b.textContent = s.name; b.setAttribute('data-i', i);
    b.addEventListener('click', function () { if (recorder) return; seek(starts[i]); if (!playing) play(); });
    var li = document.createElement('li'); li.appendChild(b); chapters.appendChild(li);
  });
  var chapterBtns = chapters.querySelectorAll('button');
  function paint(poster) {
    var i = frame(poster ? 2.2 : pos);
    timeEl.textContent = mmss(pos) + ' / ' + mmss(TOTAL);
    for (var j = 0; j < chapterBtns.length; j++) chapterBtns[j].setAttribute('aria-current', j === i ? 'true' : 'false');
  }
  function setLabel() {
    btn.querySelector('span').textContent = playing ? 'Pause' : (pos > 0 && pos < TOTAL - 0.05 ? 'Resume' : 'Play');
    stage.classList.toggle('is-playing', playing);
  }
  function tick(now) {
    if (!playing) return;
    pos = (now - t0) / 1000;
    if (pos >= TOTAL) { pos = TOTAL - 0.001; paint(); stop(); if (recorder) recorder.stop(); return; }
    paint();
    raf = requestAnimationFrame(tick);
  }
  function play() { if (pos >= TOTAL - 0.05) pos = 0; playing = true; t0 = performance.now() - pos * 1000; setLabel(); raf = requestAnimationFrame(tick); }
  function stop() { playing = false; cancelAnimationFrame(raf); setLabel(); }
  function seek(s) { pos = s; t0 = performance.now() - pos * 1000; paint(); }
  btn.addEventListener('click', function () { if (recorder) return; if (playing) stop(); else play(); });
  big.addEventListener('click', function () { if (!playing) play(); });
  restartBtn.addEventListener('click', function () { if (recorder) return; seek(0); if (!playing) play(); });

  // ---------- recording ----------
  var canRecord = !!(window.MediaRecorder && cv.captureStream);
  var types = ['video/mp4;codecs=avc1.42E01E', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'];
  var mime = null;
  if (canRecord) for (var q = 0; q < types.length; q++) { if (MediaRecorder.isTypeSupported(types[q])) { mime = types[q]; break; } }
  if (!canRecord || !mime) {
    recBtn.disabled = true; recBtn.title = 'This browser cannot record a canvas to video';
    note.textContent = 'This browser can play the recap but not save it as a video file. Chrome, Edge, Firefox and Safari 14.1 or newer can.';
  }
  recBtn.addEventListener('click', function () {
    if (recorder || !mime) return;
    var chunks = [], stream = cv.captureStream(30);
    try { recorder = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: 6000000 }); } catch (e) { recorder = null; return; }
    recorder.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
    recorder.onstop = function () {
      var ext = mime.indexOf('mp4') >= 0 ? 'mp4' : 'webm';
      var blob = new Blob(chunks, { type: mime.split(';')[0] });
      var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'aftermint-solana-recap-' + D.date + '.' + ext;
      document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 2000);
      recorder = null; recBtn.removeAttribute('aria-busy'); recBtn.disabled = false; recBtn.querySelector('span').textContent = 'Download video';
      stage.classList.remove('is-recording');
      note.textContent = 'Saved as ' + ext.toUpperCase() + ', 1280 x 720, ' + Math.round(TOTAL) + ' seconds. Ready to post.';
    };
    recBtn.setAttribute('aria-busy', 'true'); recBtn.disabled = true; recBtn.querySelector('span').textContent = 'Recording...';
    stage.classList.add('is-recording');
    note.textContent = 'Recording. Keep this tab open and visible until the minute is up.';
    stop(); seek(0); recorder.start(1000); play();
  });

  var fontsReady = document.fonts && document.fonts.load ? Promise.all([document.fonts.load('800 52px "Red Hat Display"'), document.fonts.load('600 24px "Red Hat Text"')]) : Promise.resolve();
  fontsReady.catch(function () {}).then(function () { pos = 0; paint(true); stage.classList.remove('is-loading'); setLabel(); });
  document.addEventListener('visibilitychange', function () { if (document.hidden && playing && !recorder) stop(); });
})();
