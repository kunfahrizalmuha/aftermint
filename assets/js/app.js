/* Aftermint client. Plain ES2017, no framework, no build step. */
(function () {
  'use strict';

  var BASE = (document.querySelector('meta[name="am-base"]') || {}).content || '';
  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var MINUS = '-';

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function url(p) { return BASE + p; }
  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        var v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'text') n.textContent = v;
        else if (k === 'html') n.innerHTML = v;
        else if (k === 'class') n.className = v;
        else if (k === 'style') n.setAttribute('style', v);
        else if (k.indexOf('on') === 0) n.addEventListener(k.slice(2), v);
        else n.setAttribute(k, v === true ? '' : v);
      });
    }
    (kids || []).forEach(function (c) { if (c !== null && c !== undefined) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  var SVGNS = 'http://www.w3.org/2000/svg';
  function sv(tag, attrs) {
    var n = document.createElementNS(SVGNS, tag);
    Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    return n;
  }

  // ---------- formatting (mirrors app/helpers.php) ----------
  // Ages of a week or more in the unit people use ("3.9 years", "5 months", "12 days"); null below a week. The same
  // rule as am_long_age() in app/helpers.php, so the server and the browser say the same thing.
  function longAge(s) {
    var d = Math.floor(s / 86400);
    if (d >= 365) return (s / 31557600).toFixed(1) + ' years';
    if (d >= 60) return Math.floor(s / 2629800) + ' months';
    if (d >= 7) return d + ' days';
    return null;
  }

  // Coingecko gives trading sites as ids ("raydium-clmm", "meteora-damm-v2"): show them as names.
  function dexName(id) {
    if (!id) return '';
    return String(id).split('-').map(function (w) {
      if (/^(clmm|cpmm|amm|dlmm|dbc|damm|v\d|cp)$/i.test(w)) return w.toUpperCase();
      return w.charAt(0).toUpperCase() + w.slice(1);
    }).join(' ').replace(/^Pump Fun\b/, 'Pump.fun').replace(/^Pumpswap\b/, 'PumpSwap');
  }

  // Chart spacing in plain words: "one point a day" instead of "daily candles".
  function frameWords(f) {
    var m = { '1 minute candles': 'one point a minute', '5 minute candles': 'one point every 5 minutes', '15 minute candles': 'one point every 15 minutes',
      'hourly candles': 'one point an hour', '4 hour candles': 'one point every 4 hours', 'daily candles': 'one point a day' };
    var s = m[f] || f || '';
    return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
  }

  var F = {
    int: function (n) { return n === null || n === undefined ? 'none' : Math.round(n).toLocaleString('en-US'); },
    hl: function (r) {
      if (!r) return 'pending';
      if (r.half_life !== null && r.half_life !== undefined) return F.dur(r.half_life);
      if (r.half_life_over) return 'over ' + F.dur(r.half_life_over);
      return 'pending';
    },
    pct: function (p, d) {
      if (p === null || p === undefined || isNaN(p)) return 'pending';
      d = d === undefined ? 1 : d;
      var v = p * 100;
      if (v > 0 && v < 0.1 && d < 2) return '<0.1%';
      return v.toFixed(d) + '%';
    },
    usd: function (v) {
      if (v === null || v === undefined || isNaN(v)) return 'not listed';
      var a = Math.abs(v), s = v < 0 ? MINUS : '';
      if (a >= 1e9) return s + '$' + (a / 1e9).toFixed(2) + 'B';
      if (a >= 1e6) return s + '$' + (a / 1e6).toFixed(2) + 'M';
      if (a >= 1e4) return s + '$' + (a / 1e3).toFixed(1) + 'K';
      if (a >= 1) return s + '$' + a.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      if (a === 0) return '$0';
      return s + '$' + a.toPrecision(3).replace(/\.?0+$/, '');
    },
    price: function (v) {
      if (v === null || v === undefined || isNaN(v)) return 'not listed';
      if (v >= 1) return '$' + v.toLocaleString('en-US', { maximumFractionDigits: 4 });
      if (v === 0) return '$0';
      return '$' + v.toPrecision(4);
    },
    usdc: function (v) {
      if (v === null || v === undefined || isNaN(v)) return 'not listed';
      var a = Math.abs(v);
      if (a >= 1e9) return '$' + (a / 1e9).toFixed(1) + 'B';
      if (a >= 1e6) return '$' + (a / 1e6).toFixed(1) + 'M';
      if (a >= 1e3) return '$' + (a / 1e3).toFixed(1) + 'K';
      return '$' + Math.round(a);
    },
    signedUsd: function (v) {
      if (v === null || v === undefined || isNaN(v)) return 'not listed';
      return (v > 0 ? '+' : '') + F.usd(v);
    },
    dur: function (s) {
      if (s === null || s === undefined || isNaN(s)) return 'pending';
      s = Math.max(0, s);
      if (s < 60) return Math.round(s) + ' sec';
      var one = function (v) { return v < 10 ? v.toFixed(1).replace(/\.0$/, '') : String(Math.round(v)); };
      if (s < 3600) return one(s / 60) + ' min';
      if (s < 172800) return one(s / 3600) + ' h';
      return longAge(s) || one(s / 86400) + ' days';
    },
    durShort: function (s) {
      if (s < 60) return Math.round(s) + 's';
      if (s < 3600) return Math.round(s / 60) + 'm';
      if (s < 86400) return Math.round(s / 3600) + 'h';
      return Math.round(s / 86400) + 'd';
    },
    ago: function (ts) {
      var d = Math.max(0, Date.now() / 1000 - ts);
      if (d < 60) return Math.round(d) + ' sec ago';
      if (d < 3600) return Math.floor(d / 60) + ' min ago';
      if (d < 86400) return Math.floor(d / 3600) + ' h ago';
      var days = Math.floor(d / 86400);
      return days === 1 ? '1 day ago' : days + ' days ago';
    },
    date: function (ts) { return new Date(ts * 1000).toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' }); },
    dateTime: function (ts) { return new Date(ts * 1000).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'UTC' }) + ' UTC'; },
    // A time of day as the rest of the site writes it: 24 hour clock, UTC, said so.
    clock: function (ts) { return new Date(ts * 1000).toISOString().slice(11, 19) + ' UTC'; },
    short: function (a) { return a && a.length > 10 ? a.slice(0, 4) + '...' + a.slice(-4) : a; }
  };

  // Whole numbers only, for the token page: no decimals anywhere.
  var W = {
    usd: function (v) {
      if (v === null || v === undefined || isNaN(v)) return 'not listed';
      if (Math.abs(v) < 1) return v === 0 ? '$0' : '<$1';
      return (v < 0 ? MINUS : '') + '$' + Math.round(Math.abs(v)).toLocaleString('en-US');
    },
    axis: function (v) {
      var a = Math.abs(v);
      if (a >= 1e9) return '$' + Math.round(a / 1e9) + 'B';
      if (a >= 1e6) return '$' + Math.round(a / 1e6) + 'M';
      if (a >= 1e3) return '$' + Math.round(a / 1e3) + 'K';
      return '$' + Math.round(a);
    },
    pct: function (p) {
      if (p === null || p === undefined || isNaN(p)) return 'pending';
      var v = p * 100;
      if (v > 0 && v < 1) return '<1%';
      return Math.round(v) + '%';
    },
    dur: function (sec) {
      if (sec === null || sec === undefined || isNaN(sec)) return 'pending';
      sec = Math.max(0, Math.round(sec));
      if (sec < 60) return sec + ' sec';
      if (sec < 3600) return Math.floor(sec / 60) + ' min';
      if (sec < 86400) { var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60); return h + ' h' + (m ? ' ' + m + ' min' : ''); }
      var long = longAge(sec);
      if (long) return long;
      var d = Math.floor(sec / 86400), hh = Math.floor((sec % 86400) / 3600);
      return d + (d === 1 ? ' day' : ' days') + (hh ? ' ' + hh + ' h' : '');
    },
    // Memecoin prices are tiny; quoting the price of one million tokens keeps it whole and comparable.
    price: function (v) {
      if (v === null || v === undefined || isNaN(v)) return 'not listed';
      if (v >= 1) return W.usd(v);
      var m = v * 1e6;
      return m >= 1 ? W.usd(m) + ' per 1M tokens' : '<$1 per 1M tokens';
    }
  };

  // Token logos: a spinner while the image loads, a colored initial when there is none or it fails.
  function letterColor(str) {
    var h = 0; str = String(str || '?');
    for (var i = 0; i < str.length; i++) h = (h * 31 + str.charCodeAt(i)) % 360;
    return 'oklch(0.62 0.13 ' + h + ')';
  }
  function avatarEl(c, size, extraClass) {
    var label = (c.symbol || c.name || '?').replace(/[^A-Za-z0-9]/g, '').charAt(0).toUpperCase() || '?';
    var wrap = el('span', { class: 'avatar' + (extraClass ? ' ' + extraClass : ''), style: 'width:' + size + 'px;height:' + size + 'px;--av:' + letterColor(c.address || c.name), 'data-letter': label, 'aria-hidden': 'true' });
    if (c.image && /^https:\/\//i.test(c.image)) { // Coingecko sends a bare "missing_small.png" when there is none
      wrap.appendChild(el('img', { src: c.image, alt: '', width: size, height: size, loading: 'lazy', decoding: 'async', referrerpolicy: 'no-referrer' }));
    } else {
      wrap.classList.add('is-letter');
      wrap.appendChild(el('span', { class: 'letter', text: label }));
    }
    return wrap;
  }
  function avatarDone(img, ok) {
    var wrap = img.parentNode;
    if (!wrap || !wrap.classList || !wrap.classList.contains('avatar')) return;
    if (ok) { wrap.classList.add('is-loaded'); return; }
    wrap.classList.add('is-letter');
    img.remove();
    wrap.appendChild(el('span', { class: 'letter', text: wrap.getAttribute('data-letter') || '?' }));
  }
  function initAvatars() {
    // load and error do not bubble, so listen in the capture phase for every avatar on the page.
    document.addEventListener('load', function (e) { if (e.target && e.target.tagName === 'IMG') avatarDone(e.target, true); }, true);
    document.addEventListener('error', function (e) { if (e.target && e.target.tagName === 'IMG') avatarDone(e.target, false); }, true);
    $$('.avatar img').forEach(function (img) { if (img.complete) avatarDone(img, img.naturalWidth > 0); });
  }

  var ICONS = (function () {
    var p = {
      clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
      pulse: '<path d="M3 12h4l2.5-6 5 12 2.5-6h4"/>',
      bars: '<path d="M5 20V11M12 20V4M19 20v-7"/>',
      trophy: '<path d="M8 4h8v5a4 4 0 0 1-8 0V4ZM8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M8 20h8"/>',
      coin: '<circle cx="12" cy="12" r="9"/><path d="M14.6 9.6c-.5-1-1.5-1.6-2.6-1.6-1.7 0-2.8 1-2.8 2.1 0 2.6 5.6 1.4 5.6 4 0 1.2-1.2 2-2.8 2-1.2 0-2.2-.6-2.7-1.5M12 6.5V8M12 16v1.5"/>',
      users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
      check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
      alert: '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
      download: '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
      copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
      share: '<path d="M12 15V4M8 8l4-4 4 4M5 13v6a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-6"/>'
    };
    var out = {};
    Object.keys(p).forEach(function (k) { out[k] = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p[k] + '</svg>'; });
    return out;
  })();

  // ---------- share images (1200 x 675 PNG, drawn in the browser) ----------
  var SHARE_COLORS = { 'var(--s1)': '#257de0', 'var(--s2)': '#f47230', 'var(--s3)': '#00b894', 'var(--s4)': '#f2a600', 'var(--s5)': '#ee7fac', 'var(--s6)': '#008a17', 'var(--s7)': '#6a4ce2', 'var(--s8)': '#ec4647', 'var(--text)': '#1b2029', 'var(--dead)': '#a7acb6', 'var(--alive)': '#1f9d55', 'var(--grad)': '#7b4fd6', 'var(--danger)': '#d64545', 'var(--warn)': '#b7791f' };
  function shareColor(c) { return SHARE_COLORS[c] || (c && c.charAt(0) === '#' ? c : '#1b2029'); }
  function wrapText(ctx, text, maxW) {
    var words = String(text).split(' '), lines = [], line = '';
    words.forEach(function (w) {
      var t = line ? line + ' ' + w : w;
      if (ctx.measureText(t).width > maxW && line) { lines.push(line); line = w; } else line = t;
    });
    if (line) lines.push(line);
    return lines;
  }
  function drawShare(spec) {
    var W0 = 1200, H0 = 675, cv = document.createElement('canvas');
    cv.width = W0 * 2; cv.height = H0 * 2;
    var ctx = cv.getContext('2d');
    ctx.scale(2, 2);
    var DARK = spec.theme === 'dark';
    var BG = DARK ? '#0f141c' : '#f9fafc', MID = DARK ? '#3d475a' : '#b8bec8', BARBG = DARK ? '#1d2533' : '#eceef2';
    var INK = DARK ? '#f2f4f8' : '#1b2029', MUTED = DARK ? '#9aa3b2' : '#5b6372', LINE = DARK ? '#273142' : '#e3e6eb', DISP = '"Red Hat Display", system-ui, sans-serif', BODY = '"Red Hat Text", system-ui, sans-serif';
    ctx.fillStyle = BG; ctx.fillRect(0, 0, W0, H0);
    function col(c) { return c === 'var(--text)' ? INK : shareColor(c); }
    // logo and name
    drawBrandMark(ctx, 64, 52, 44, INK, BG, DARK ? '#54c57a' : '#0a924b');
    ctx.fillStyle = INK; ctx.font = '750 30px ' + DISP; ctx.textBaseline = 'alphabetic'; ctx.fillText('Aftermint', 122, 86);
    if (spec.kicker) { ctx.font = '600 20px ' + BODY; ctx.fillStyle = MUTED; ctx.textAlign = 'right'; ctx.fillText(spec.kicker, W0 - 64, 84); ctx.textAlign = 'left'; }
    var hasVisual = (spec.curves && spec.curves.length) || (spec.line && spec.line.length > 1) || (spec.bars && spec.bars.length);
    var colW = hasVisual ? 560 : W0 - 128;
    // title
    // Shrink the headline until it fits: four lines, or three when a big figure sits under it.
    ctx.fillStyle = INK;
    var maxLines = spec.big ? 3 : 4, size = 46, lines = [];
    for (; size >= 28; size -= 4) {
      ctx.font = '800 ' + size + 'px ' + DISP;
      lines = wrapText(ctx, spec.title || '', colW);
      if (lines.length <= maxLines) break;
    }
    lines = lines.slice(0, maxLines);
    var y = 170, lh = Math.round(size * 1.18);
    lines.forEach(function (l) { ctx.fillText(l, 64, y); y += lh; });
    // big figure
    if (spec.big) {
      y += 70; ctx.font = '800 92px ' + DISP; ctx.fillText(spec.big, 64, y);
      if (spec.bigLabel) { ctx.font = '500 22px ' + BODY; ctx.fillStyle = MUTED; ctx.fillText(spec.bigLabel, 64, y + 34); ctx.fillStyle = INK; }
    }
    // stats row
    var stats = (spec.stats || []).slice(0, 4);
    if (stats.length) {
      var sy = 548, sw = (W0 - 128) / stats.length;
      ctx.strokeStyle = LINE; ctx.lineWidth = 1; ctx.beginPath(); ctx.moveTo(64, sy - 46); ctx.lineTo(W0 - 64, sy - 46); ctx.stroke();
      stats.forEach(function (st, i) {
        ctx.fillStyle = INK; ctx.font = '700 36px ' + DISP; ctx.fillText(st[0], 64 + i * sw, sy);
        ctx.fillStyle = MUTED; ctx.font = '500 17px ' + BODY; ctx.fillText(String(st[1]).slice(0, 34), 64 + i * sw, sy + 26);
      });
    }
    // visual on the right
    var vx = 680, vy = 140, vw = W0 - 64 - vx, vh = (stats.length ? 296 : 420);
    if (spec.curves && spec.curves.length) {
      var lx0 = Math.log(10), lx1 = Math.log(259200);
      var X = function (t) { return vx + 40 + (Math.log(Math.max(10, Math.min(259200, t))) - lx0) / (lx1 - lx0) * (vw - 40); };
      var Y = function (v) { return vy + (1 - v) * (vh - 30); };
      ctx.font = '500 14px ' + BODY; ctx.fillStyle = MUTED;
      [0, 0.5, 1].forEach(function (v) { ctx.strokeStyle = v === 0.5 ? MID : LINE; ctx.setLineDash(v === 0.5 ? [6, 6] : []); ctx.beginPath(); ctx.moveTo(vx + 40, Y(v)); ctx.lineTo(vx + vw, Y(v)); ctx.stroke(); ctx.setLineDash([]); ctx.fillText(Math.round(v * 100) + '%', vx, Y(v) + 5); });
      [[60, '1 min'], [3600, '1 h'], [86400, '1 day']].forEach(function (tk) { ctx.fillText(tk[1], X(tk[0]) - 14, vy + vh - 6); });
      spec.curves.slice().reverse().forEach(function (c) {
        ctx.strokeStyle = col(c.color); ctx.lineWidth = c.main ? 4 : 3; ctx.beginPath();
        ctx.moveTo(X(10), Y(1));
        c.curve.forEach(function (p, i) { if (i === 0 || p[0] > 259200) return; ctx.lineTo(X(p[0]), ctx.__lastY === undefined ? Y(1) : ctx.__lastY); ctx.lineTo(X(p[0]), Y(p[1])); ctx.__lastY = Y(p[1]); });
        ctx.stroke(); ctx.__lastY = undefined;
      });
      // legend
      var ly = vy + vh + 22, lx = vx + 40;
      ctx.font = '600 15px ' + BODY;
      spec.curves.slice(0, 5).forEach(function (c) {
        var wdt = ctx.measureText(c.name).width + 48;
        if (lx + wdt > W0 - 40 && lx > vx + 40) { lx = vx + 40; ly += 24; }
        ctx.fillStyle = col(c.color); ctx.fillRect(lx, ly - 10, 18, 4); ctx.fillStyle = INK; ctx.fillText(c.name, lx + 24, ly - 3); lx += wdt;
      });
    } else if (spec.line && spec.line.length > 1) {
      var pts = spec.line, xs = pts.map(function (p) { return p[0]; }), ys = pts.map(function (p) { return p[1]; });
      var x0 = Math.min.apply(null, xs), x1 = Math.max.apply(null, xs), y1 = Math.max.apply(null, ys) * 1.1 || 1;
      var LX = function (v) { return vx + (x1 === x0 ? vw / 2 : (v - x0) / (x1 - x0) * vw); };
      var LY = function (v) { return vy + (1 - v / y1) * vh; };
      ctx.fillStyle = DARK ? 'rgba(47,207,134,0.16)' : 'rgba(31,157,85,0.12)'; ctx.beginPath(); ctx.moveTo(LX(x0), LY(0)); pts.forEach(function (p) { ctx.lineTo(LX(p[0]), LY(p[1])); }); ctx.lineTo(LX(x1), LY(0)); ctx.closePath(); ctx.fill();
      ctx.strokeStyle = col(spec.lineColor || 'var(--alive)'); ctx.lineWidth = 4; ctx.beginPath(); pts.forEach(function (p, i) { if (i) ctx.lineTo(LX(p[0]), LY(p[1])); else ctx.moveTo(LX(p[0]), LY(p[1])); }); ctx.stroke();
      ctx.font = '600 16px ' + BODY; ctx.fillStyle = MUTED; ctx.fillText(spec.lineLabel || '', vx, vy - 14);
    } else if (spec.bars && spec.bars.length) {
      var bars = spec.bars.slice().sort(function (a, b2) { return b2[1] - a[1]; });
      var bmax = Math.max.apply(null, bars.map(function (b) { return b[1]; }).concat([1]));
      bars.slice(0, 6).forEach(function (b, i) {
        var by = vy + 20 + i * 56;
        ctx.fillStyle = INK; ctx.font = '600 18px ' + BODY; ctx.fillText(b[0], vx, by);
        ctx.fillStyle = BARBG; roundRect(ctx, vx, by + 10, vw, 14, 7); ctx.fill();
        ctx.fillStyle = col(b[2]); roundRect(ctx, vx, by + 10, Math.max(14, b[1] / bmax * vw), 14, 7); ctx.fill();
        ctx.fillStyle = MUTED; ctx.font = '600 16px ' + BODY; ctx.textAlign = 'right'; ctx.fillText(b[3] || F.int(b[1]), vx + vw, by); ctx.textAlign = 'left';
      });
    }
    // footer
    ctx.strokeStyle = LINE; ctx.beginPath(); ctx.moveTo(64, H0 - 64); ctx.lineTo(W0 - 64, H0 - 64); ctx.stroke();
    ctx.fillStyle = MUTED; ctx.font = '500 17px ' + BODY; ctx.fillText('Data provided by Coingecko. Base rates, not advice.', 64, H0 - 32);
    ctx.textAlign = 'right'; ctx.fillStyle = INK; ctx.font = '700 17px ' + BODY;
    var link = (spec.url || location.host).replace(/^https?:\/\//, '');
    while (ctx.measureText(link).width > 560 && link.length > 20) link = link.slice(0, Math.floor(link.length / 2) - 2) + '...' + link.slice(Math.floor(link.length / 2) + 2);
    ctx.fillText(link, W0 - 64, H0 - 32); ctx.textAlign = 'left';
    return cv;
  }
  function roundRect(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
  function downloadShare(spec, btn) {
    if (btn) { btn.setAttribute('aria-busy', 'true'); btn.disabled = true; }
    var ready = document.fonts && document.fonts.load ? Promise.all([document.fonts.load('800 46px "Red Hat Display"'), document.fonts.load('600 18px "Red Hat Text"')]) : Promise.resolve();
    ready.catch(function () {}).then(function () {
      var cv = drawShare(spec);
      cv.toBlob(function (blob) {
        var a = el('a', { href: URL.createObjectURL(blob), download: (spec.file || 'aftermint') + '.png' });
        document.body.appendChild(a); a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
        toast('Image saved. Ready to post.');
        if (btn) { btn.removeAttribute('aria-busy'); btn.disabled = false; }
      }, 'image/png');
    });
  }
  // ---------- share image preview ----------
  // "Download image" opens a preview first: the 1200 x 675 PNG as it will be posted, light or dark, then
  // download, copy to the clipboard, or share (phones). The PNG is drawn in the browser; nothing is uploaded.
  var SP = null;
  function sharePreview(spec, opener) {
    if (!SP) {
      var root = el('div', { class: 'sp-backdrop' });
      root.hidden = true;
      root.innerHTML = '<div class="sp-dialog" role="dialog" aria-modal="true" aria-labelledby="sp-title" tabindex="-1">'
        + '<div class="sp-head"><div><h2 id="sp-title">Image preview</h2><p class="sp-meta" data-sp-meta>Drawing the image...</p></div>'
        + '<button class="icon-btn sp-x" type="button" data-sp-close aria-label="Close the preview"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>'
        + '<div class="sp-stage is-loading" data-sp-stage><img alt="" data-sp-img></div>'
        + '<div class="sp-bar"><div class="seg" role="group" aria-label="Image colors"><button type="button" data-sp-theme="light" aria-pressed="true">Light</button><button type="button" data-sp-theme="dark" aria-pressed="false">Dark</button></div>'
        + '<div class="sp-actions"><button class="btn" type="button" data-sp-download>' + ICONS.download + 'Download PNG</button>'
        + '<button class="btn btn-ghost" type="button" data-sp-copy>' + ICONS.copy + 'Copy image</button>'
        + '<button class="btn btn-ghost" type="button" data-sp-share hidden>' + ICONS.share + 'Share</button></div></div>'
        + '<p class="sp-foot">1200 x 675, the size X, Telegram and Discord show in full. Drawn in your browser from the numbers on this page.</p></div>';
      document.body.appendChild(root);
      SP = { root: root, dialog: $('.sp-dialog', root), img: $('[data-sp-img]', root), stage: $('[data-sp-stage]', root), meta: $('[data-sp-meta]', root),
        dl: $('[data-sp-download]', root), copy: $('[data-sp-copy]', root), share: $('[data-sp-share]', root), themes: $$('[data-sp-theme]', root),
        spec: null, theme: 'light', blob: null, url: null, opener: null, seq: 0 };
      if (!(navigator.clipboard && window.ClipboardItem)) SP.copy.hidden = true;
      $('[data-sp-close]', root).addEventListener('click', closePreview);
      root.addEventListener('click', function (e) { if (e.target === root) closePreview(); });
      root.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); closePreview(); return; }
        if (e.key === 'Tab') {
          var f = $$('button:not([hidden]):not([disabled])', SP.dialog);
          if (!f.length) return;
          var first = f[0], last = f[f.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
      });
      SP.themes.forEach(function (b) {
        b.addEventListener('click', function () {
          SP.theme = b.getAttribute('data-sp-theme');
          SP.themes.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
          renderPreview();
        });
      });
      SP.dl.addEventListener('click', function () {
        if (!SP.blob) return;
        var a = el('a', { href: SP.url, download: fileName() });
        document.body.appendChild(a); a.click(); a.remove();
        toast('Image saved. Ready to post.');
      });
      SP.copy.addEventListener('click', function () {
        if (!SP.blob) return;
        navigator.clipboard.write([new window.ClipboardItem({ 'image/png': SP.blob })]).then(function () { toast('Image copied. Paste it into your post.'); }, function () { toast('This browser blocked copying images. Use Download PNG.'); });
      });
      SP.share.addEventListener('click', function () {
        if (!SP.blob) return;
        var file = new File([SP.blob], fileName(), { type: 'image/png' });
        navigator.share({ files: [file], title: SP.spec.title || 'Aftermint', text: (SP.spec.title || '') + ' ' + (SP.spec.url || location.href) }).catch(function () {});
      });
    }
    SP.spec = spec;
    SP.opener = opener || null;
    SP.theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    SP.themes.forEach(function (x) { x.setAttribute('aria-pressed', x.getAttribute('data-sp-theme') === SP.theme ? 'true' : 'false'); });
    $('#sp-title', SP.root).textContent = spec.kicker ? spec.kicker + ': image preview' : 'Image preview';
    SP.img.alt = 'Preview of the image: ' + (spec.title || '');
    SP.root.hidden = false;
    document.documentElement.classList.add('sp-open');
    SP.dialog.focus();
    renderPreview();
  }
  function fileName() { return (SP.spec.file || 'aftermint') + (SP.theme === 'dark' ? '-dark' : '') + '.png'; }
  function renderPreview() {
    var seq = ++SP.seq;
    SP.stage.classList.add('is-loading');
    SP.dl.disabled = true; SP.copy.disabled = true; SP.share.disabled = true;
    SP.meta.textContent = 'Drawing the image...';
    var ready = document.fonts && document.fonts.load ? Promise.all([document.fonts.load('800 46px "Red Hat Display"'), document.fonts.load('600 18px "Red Hat Text"')]) : Promise.resolve();
    ready.catch(function () {}).then(function () {
      var spec = {}; for (var k in SP.spec) spec[k] = SP.spec[k];
      spec.theme = SP.theme;
      var cv = drawShare(spec);
      cv.toBlob(function (blob) {
        if (seq !== SP.seq || !blob) return;
        if (SP.url) URL.revokeObjectURL(SP.url);
        SP.blob = blob; SP.url = URL.createObjectURL(blob);
        SP.img.onload = function () { SP.stage.classList.remove('is-loading'); };
        SP.img.src = SP.url;
        SP.meta.textContent = '1200 x 675 PNG, ' + Math.max(1, Math.round(blob.size / 1024)) + ' KB, ' + (SP.theme === 'dark' ? 'dark' : 'light') + ' colors';
        SP.dl.disabled = false; SP.copy.disabled = false; SP.share.disabled = false;
        if (document.activeElement === SP.dialog || document.activeElement === document.body) SP.dl.focus();
        try { SP.share.hidden = !(navigator.canShare && navigator.canShare({ files: [new File([blob], fileName(), { type: 'image/png' })] })); } catch (e) { SP.share.hidden = true; }
      }, 'image/png');
    });
  }
  function closePreview() {
    if (!SP || SP.root.hidden) return;
    SP.root.hidden = true;
    SP.seq++;
    document.documentElement.classList.remove('sp-open');
    if (SP.url) { URL.revokeObjectURL(SP.url); SP.url = null; }
    SP.blob = null; SP.img.removeAttribute('src');
    if (SP.opener && SP.opener.focus) SP.opener.focus();
  }
  function initShareImages() {
    document.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('[data-share-image]') : null;
      if (!b) return;
      var spec = null;
      try { spec = JSON.parse(b.getAttribute('data-share-image')); } catch (err) { spec = null; }
      if (spec) sharePreview(spec, b);
    });
  }

  // ---------- progress bar and fetch ----------
  var pending = 0, progTimer = null;
  function progStart() {
    var bar = $('#progress'); if (!bar) return;
    pending++;
    if (pending > 1) return;
    var span = bar.firstElementChild;
    bar.classList.add('on');
    span.style.transition = 'none'; span.style.transform = 'scaleX(0)';
    void span.offsetWidth;
    span.style.transition = '';
    var p = 0.15;
    span.style.transform = 'scaleX(' + p + ')';
    clearInterval(progTimer);
    progTimer = setInterval(function () { p = p + (0.9 - p) * 0.12; span.style.transform = 'scaleX(' + p.toFixed(3) + ')'; }, 300);
  }
  function progDone() {
    var bar = $('#progress'); if (!bar) return;
    pending = Math.max(0, pending - 1);
    if (pending > 0) return;
    clearInterval(progTimer);
    bar.firstElementChild.style.transform = 'scaleX(1)';
    setTimeout(function () { bar.classList.remove('on'); }, 250);
  }

  function api(path, opts) {
    opts = opts || {};
    var ctrl = window.AbortController ? new AbortController() : null;
    var timeout = setTimeout(function () { if (ctrl) ctrl.abort(); }, opts.timeout || 45000);
    if (!opts.silent) progStart();
    return fetch(url(path), { signal: ctrl ? ctrl.signal : undefined, headers: { accept: 'application/json' } })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (j) {
          if (!r.ok) {
            var err = new Error(j.message || j.error || ('Request failed with status ' + r.status));
            err.status = r.status; err.body = j; throw err;
          }
          return j;
        });
      })
      .catch(function (e) {
        if (e.name === 'AbortError') { var t = new Error('The request took too long. Coingecko may be busy; try again.'); t.status = 408; throw t; }
        if (!e.status) { var n = new Error('Network error. Check your connection and try again.'); n.status = 0; throw n; }
        throw e;
      })
      .finally(function () { clearTimeout(timeout); if (!opts.silent) progDone(); });
  }

  function toast(msg) {
    var wrap = $('#toasts'); if (!wrap) return;
    var t = el('div', { class: 'toast', role: 'status', text: msg });
    wrap.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; t.style.transition = 'opacity 160ms'; setTimeout(function () { t.remove(); }, 200); }, 2600);
  }

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = el('textarea', { style: 'position:fixed;top:-1000px;opacity:0' });
      ta.value = text; document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
      ta.remove();
    });
  }

  function isAddress(s) { return /^[1-9A-HJ-NP-Za-km-z]{32,44}$/.test(s); }
  // ---------- phone sheets and the Back gesture ----------
  // Opening the menu or the Ask sheet adds one history entry, so the phone's Back gesture closes the sheet instead of
  // leaving the page. Closing it with its own button removes that entry again, and a link followed from inside the
  // sheet replaces it, so Back from the next page still returns here in one step.
  var SHEET = { name: null, el: null, close: null, skipPop: false };
  function sheetOnTop() { try { return !!(window.history.state && window.history.state.amSheet); } catch (e) { return false; } }
  function sheetOpened(name, elm, closeFn) {
    if (SHEET.name && SHEET.name !== name && SHEET.close) SHEET.close(true);
    SHEET.name = name; SHEET.el = elm; SHEET.close = closeFn;
    try {
      if (sheetOnTop()) window.history.replaceState({ amSheet: name }, '');
      else window.history.pushState({ amSheet: name }, '');
    } catch (e) { /* history blocked: the sheet still works, Back just leaves */ }
  }
  function sheetClosed(name, fromBack) {
    if (SHEET.name !== name) return;
    SHEET.name = null; SHEET.el = null; SHEET.close = null;
    if (!fromBack && sheetOnTop()) { SHEET.skipPop = true; window.history.back(); }
  }
  function sheetOwns(node) { return !!(SHEET.name && SHEET.el && SHEET.el.contains(node) && sheetOnTop()); }
  function navigate(u) { if (SHEET.name && sheetOnTop()) location.replace(u); else location.href = u; }
  window.addEventListener('popstate', function () {
    if (SHEET.skipPop) { SHEET.skipPop = false; return; }
    if (SHEET.name && SHEET.close) SHEET.close(true);
  });
  document.addEventListener('click', function (e) {
    if (!SHEET.name || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || !sheetOwns(a) || a.target === '_blank' || a.hasAttribute('download') || a.origin !== location.origin) return;
    if (a.pathname === location.pathname && a.search === location.search && a.hash) return;
    e.preventDefault(); navigate(a.href);
  });
  // A page restored from the back-forward cache with a sheet entry on top but no sheet open: drop the stale entry.
  window.addEventListener('pageshow', function () { if (!SHEET.name && sheetOnTop()) { try { window.history.replaceState(null, ''); } catch (e) { /* ignore */ } } });

  // A symbol as a cashtag: "$BONK", never "$$BONK" when the symbol already starts with a dollar.
  function cashtag(sym) { sym = String(sym || '').trim().replace(/^\$+/, ''); return sym ? '$' + sym : ''; }

  // ---------- shell: theme, menu, search, copy ----------
  function initShell() {
    $$('[data-theme-toggle]').forEach(function (b) {
      b.addEventListener('click', function () {
        var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', cur);
        try { localStorage.setItem('am-theme', cur); } catch (e) { /* private mode */ }
        document.dispatchEvent(new CustomEvent('am:theme'));
      });
    });

    // Footer: the full page list is folded on phones and open on wider screens, where there is room for it.
    var footAll = $('[data-foot-all]');
    if (footAll && window.matchMedia && matchMedia('(min-width: 900px)').matches) footAll.open = true;

    var sheet = $('#menu'), opener = $('[data-menu-open]');
    function openMenu() {
      sheet.hidden = false; document.body.classList.add('menu-open');
      if (opener) opener.setAttribute('aria-expanded', 'true');
      var f = $('[data-menu-close]', sheet); if (f) f.focus();
      sheetOpened('menu', sheet, closeMenu);
    }
    function closeMenu(fromBack) {
      if (sheet.hidden) return;
      sheet.hidden = true; document.body.classList.remove('menu-open');
      if (opener) { opener.setAttribute('aria-expanded', 'false'); opener.focus(); }
      sheetClosed('menu', fromBack === true);
    }
    if (sheet && opener) {
      opener.addEventListener('click', openMenu);
      $$('[data-menu-close]', sheet).forEach(function (b) { b.addEventListener('click', function () { closeMenu(); }); });
      document.addEventListener('keydown', function (e) {
        if (sheet.hidden) return;
        if (e.key === 'Escape') closeMenu();
        if (e.key === 'Tab') {
          var f = $$('a, button, input, summary', sheet).filter(function (x) { return x.offsetParent !== null; });
          if (!f.length) return;
          if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
          else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
        }
      });
    }

    // Address forms: validate before leaving the page, show progress while the server routes.
    $$('form.search-form').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        var input = $('input[name="q"], input[name="address"]', form);
        if (!input) return;
        var v = input.value.trim();
        input.value = v;
        // Search boxes take words too: quick search handles anything that is not an address.
        if (input.hasAttribute('data-qs') && !isAddress(v)) return;
        var err = form.parentNode.querySelector('.field-error[data-for="' + input.id + '"]');
        if (!isAddress(v)) {
          e.preventDefault();
          input.setAttribute('aria-invalid', 'true');
          if (!err) {
            err = el('p', { class: 'field-error', 'data-for': input.id, role: 'alert' });
            form.parentNode.insertBefore(err, form.nextSibling);
          }
          err.textContent = 'Paste a Solana address: 32 to 44 letters and numbers, no spaces.';
          input.focus();
          return;
        }
        input.removeAttribute('aria-invalid');
        if (err) err.remove();
        var btn = $('button[type="submit"]', form);
        if (btn) { btn.setAttribute('aria-busy', 'true'); btn.disabled = true; }
        progStart();
        // A form with data-path opens its page directly (/wallet/ADDRESS), without the address repeated as ?q=.
        var path = form.getAttribute('data-path');
        if (path) { e.preventDefault(); navigate(url(path + encodeURIComponent(v))); return; }
        // A search inside an open phone sheet replaces the sheet's history entry, so Back still leaves in one step.
        if (sheetOwns(form)) { e.preventDefault(); navigate(form.action + (form.action.indexOf('?') < 0 ? '?' : '&') + new URLSearchParams(new FormData(form)).toString()); }
      });
    });

    document.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('[data-copy]') : null;
      if (!b) return;
      copyText(b.getAttribute('data-copy')).then(function () { toast(b.getAttribute('data-copy-msg') || 'Copied'); }, function () { toast('Copy failed. Select the text and copy it manually.'); });
    });

    // A link to a slow server-rendered page gets the progress bar too.
    document.addEventListener('click', function (e) {
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || a.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey || a.hasAttribute('download')) return;
      var href = a.getAttribute('href');
      if (!href || href.charAt(0) === '#' || /^https?:\/\//.test(href) && href.indexOf(location.host) === -1) return;
      progStart();
    });
    window.addEventListener('pageshow', function () { pending = 1; progDone(); $$('button[aria-busy="true"]').forEach(function (b) { b.removeAttribute('aria-busy'); b.disabled = false; }); });
  }

  // ---------- tooltip ----------
  function tipFor(container) {
    var tip = $('.tip', container);
    if (!tip) { tip = el('div', { class: 'tip', role: 'presentation' }); container.appendChild(tip); }
    return tip;
  }
  function showTip(container, tip, x, y, title, rows) {
    tip.textContent = '';
    tip.appendChild(el('div', { class: 'tip-title', text: title }));
    rows.forEach(function (r) {
      var k = el('span', { class: 'k' }, [el('span', { class: 'key', style: 'background:' + r.color }), document.createTextNode(r.label)]);
      tip.appendChild(el('div', { class: 'tip-row' }, [k, el('b', { text: r.value })]));
    });
    var cw = container.clientWidth, tw = tip.offsetWidth || 180, th = tip.offsetHeight || 60;
    var left = x + 14; if (left + tw > cw) left = Math.max(0, x - tw - 14);
    var top = Math.max(0, y - th - 8);
    tip.style.left = left + 'px'; tip.style.top = top + 'px';
    tip.classList.add('on');
  }
  function hideTip(tip) { if (tip) tip.classList.remove('on'); }

  // ---------- survival chart (log time axis, step curves) ----------
  var X_TICKS = [[60, '1 min'], [300, '5 min'], [900, '15 min'], [3600, '1 h'], [21600, '6 h'], [86400, '1 day'], [259200, '3 days'], [604800, '7 days'], [1209600, '14 d'], [2592000, '30 d']];

  function stepAt(curve, t) {
    var v = null, n = null;
    for (var i = 0; i < curve.length; i++) {
      if (curve[i][0] <= t) { v = curve[i][1]; n = curve[i][2]; } else break;
    }
    var last = curve[curve.length - 1];
    if (last && last[1] <= 0 && last[0] < t) return { s: 0, n: 0 };
    if (last && last[2] <= 0 && last[0] < t && t <= 259200) return { s: last[1], n: 0 };
    if (last && last[0] < t) return null;
    return v === null ? null : { s: v, n: n };
  }

  function survivalChart(container, series, opts) {
    opts = opts || {};
    var hidden = opts.hidden || {};
    var visible = series.filter(function (s) { return !hidden[s.key]; });
    var W = Math.max(280, container.clientWidth || 600);
    var narrow = W < 520;
    var H = opts.height || (narrow ? 250 : 330);
    var m = { l: 42, r: 14, t: 10, b: 28 };
    var iw = W - m.l - m.r, ih = H - m.t - m.b;
    var tMin = 10, tMax = 259200;
    series.forEach(function (s) { var last = s.curve[s.curve.length - 1]; if (last && last[0] > tMax) tMax = last[0]; });
    var lx0 = Math.log(tMin), lx1 = Math.log(tMax);
    function x(t) { return m.l + (Math.log(Math.max(tMin, t)) - lx0) / (lx1 - lx0) * iw; }
    function y(s) { return m.t + (1 - s) * ih; }
    function tAt(px) { return Math.exp(lx0 + (px - m.l) / iw * (lx1 - lx0)); }

    var svg = sv('svg', { viewBox: '0 0 ' + W + ' ' + H, width: W, height: H, 'aria-hidden': 'true', focusable: 'false' });
    [0, 0.25, 0.5, 0.75, 1].forEach(function (v) {
      svg.appendChild(sv('line', { x1: m.l, x2: W - m.r, y1: y(v), y2: y(v), class: v === 0 ? 'axis' : (v === 0.5 ? 'ref50' : 'gridline') }));
      var t = sv('text', { x: m.l - 8, y: y(v) + 4, 'text-anchor': 'end' }); t.textContent = Math.round(v * 100) + '%'; svg.appendChild(t);
    });
    var lastTickX = -1e9;
    X_TICKS.forEach(function (tk) {
      if (tk[0] < tMin || tk[0] > tMax) return;
      var xx = x(tk[0]);
      if (xx - lastTickX < (narrow ? 52 : 60)) return;
      lastTickX = xx;
      svg.appendChild(sv('line', { x1: xx, x2: xx, y1: m.t, y2: H - m.b, class: 'gridline' }));
      var t = sv('text', { x: xx, y: H - m.b + 18, 'text-anchor': 'middle' }); t.textContent = tk[1]; svg.appendChild(t);
    });

    var paths = [];
    visible.slice().sort(function (a, b) { return (a.main ? 1 : 0) - (b.main ? 1 : 0); }).forEach(function (s) {
      var c = s.curve; if (!c.length) return;
      var d = 'M' + x(tMin).toFixed(1) + ',' + y(1).toFixed(1);
      var prev = 1;
      for (var i = 1; i < c.length; i++) {
        var xx = x(c[i][0]).toFixed(1);
        d += 'H' + xx + 'V' + y(c[i][1]).toFixed(1);
        prev = c[i][1];
      }
      var p = sv('path', { d: d, class: 'series' + (s.main ? ' series-main' : ''), style: s.main ? '' : 'stroke:' + s.color });
      svg.appendChild(p); paths.push(p);
      var last = c[c.length - 1];
      svg.appendChild(sv('circle', { cx: x(last[0]), cy: y(last[1]), r: 4, class: 'dot-ring', style: 'stroke:' + (s.main ? 'var(--text)' : s.color) }));
      svg.appendChild(sv('circle', { cx: x(last[0]), cy: y(last[1]), r: 4, class: 'dot-end', fill: s.main ? 'var(--text)' : s.color, stroke: 'var(--bg)', 'stroke-width': 2 }));
    });
    // Mark where the main curve crosses 50%: the half-life, the one number the page is about.
    visible.forEach(function (s) {
      if (!s.main) return;
      var c = s.curve, prev = null;
      for (var i = 0; i < c.length; i++) {
        if (c[i][1] <= 0.5) {
          var t = c[i][0];
          if (prev && prev[0] > 0 && prev[1] !== c[i][1]) {
            var f = (prev[1] - 0.5) / (prev[1] - c[i][1]);
            t = Math.exp(Math.log(prev[0]) + f * (Math.log(c[i][0]) - Math.log(prev[0])));
          }
          var hx = x(t), hy = y(0.5);
          svg.appendChild(sv('line', { x1: hx, x2: hx, y1: hy, y2: H - m.b, class: 'hl-drop' }));
          svg.appendChild(sv('circle', { cx: hx, cy: hy, r: 6, class: 'dot-ring dot-ring-hl' }));
          svg.appendChild(sv('circle', { cx: hx, cy: hy, r: 6, class: 'hl-dot' }));
          var lbl = sv('text', { x: hx + 10, y: hy - 10, class: 'hl-label', 'text-anchor': hx > W * 0.7 ? 'end' : 'start' });
          if (hx > W * 0.7) lbl.setAttribute('x', hx - 10);
          lbl.textContent = 'Half gone after ' + F.dur(t);
          svg.appendChild(lbl);
          break;
        }
        prev = c[i];
      }
    });
    var cross = sv('line', { x1: 0, x2: 0, y1: m.t, y2: H - m.b, class: 'crosshair', visibility: 'hidden' });
    svg.appendChild(cross);
    var dots = visible.map(function (s) { var c = sv('circle', { r: 4, fill: s.main ? 'var(--text)' : s.color, stroke: 'var(--bg)', 'stroke-width': 2, visibility: 'hidden' }); svg.appendChild(c); return c; });
    var hit = sv('rect', { x: m.l, y: m.t, width: iw, height: ih, class: 'hit' });
    svg.appendChild(hit);

    container.textContent = '';
    container.setAttribute('role', 'img');
    container.appendChild(svg);
    var tip = tipFor(container);

    if (!REDUCED && opts.animate) {
      paths.forEach(function (p) {
        try { var len = Math.ceil(p.getTotalLength()); p.style.setProperty('--len', len); p.classList.add('draw-in'); } catch (e) { /* old engines */ }
      });
    }

    function showAt(t) {
      var xx = x(t);
      cross.setAttribute('x1', xx); cross.setAttribute('x2', xx); cross.setAttribute('visibility', 'visible');
      var rows = [];
      visible.forEach(function (s, i) {
        var v = stepAt(s.curve, t);
        if (v) {
          dots[i].setAttribute('cx', xx); dots[i].setAttribute('cy', y(v.s)); dots[i].setAttribute('visibility', 'visible');
          rows.push({ color: s.main ? 'var(--text)' : s.color, label: s.name, value: F.pct(v.s) + ' (' + F.int(v.n) + ')' });
        } else {
          dots[i].setAttribute('visibility', 'hidden');
          rows.push({ color: s.main ? 'var(--text)' : s.color, label: s.name, value: 'too few' });
        }
      });
      showTip(container, tip, xx * container.clientWidth / W, y(0.5) * container.clientHeight / H, F.dur(t) + ' after launch: still trading', rows);
    }
    function hide() { cross.setAttribute('visibility', 'hidden'); dots.forEach(function (d) { d.setAttribute('visibility', 'hidden'); }); hideTip(tip); }
    function px(evt) { var r = svg.getBoundingClientRect(); return (evt.clientX - r.left) * W / r.width; }
    hit.addEventListener('pointermove', function (e) { showAt(tAt(Math.min(W - m.r, Math.max(m.l, px(e))))); });
    hit.addEventListener('pointerleave', hide);
    hit.addEventListener('pointerdown', function (e) { showAt(tAt(Math.min(W - m.r, Math.max(m.l, px(e))))); });

    // Keyboard: arrow keys step through checkpoints.
    var stops = X_TICKS.map(function (k) { return k[0]; }).filter(function (t) { return t >= tMin && t <= tMax; });
    var si = -1;
    container.tabIndex = 0;
    container.onkeydown = function (e) {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        si = Math.max(0, Math.min(stops.length - 1, si + (e.key === 'ArrowRight' ? 1 : -1)));
        showAt(stops[si]);
      } else if (e.key === 'Escape') { hide(); }
    };
    container.onblur = hide;
  }

  function renderLegend(holder, series, hidden, onToggle) {
    holder.textContent = '';
    series.forEach(function (s) {
      var b = el('button', { type: 'button', 'aria-pressed': hidden[s.key] ? 'false' : 'true' }, [
        el('span', { class: 'key', style: 'background:' + (s.main ? 'var(--text)' : s.color) }),
        document.createTextNode(s.name + (s.n ? ' (' + F.int(s.n) + ')' : ''))
      ]);
      b.addEventListener('click', function () {
        var visibleCount = series.filter(function (x) { return !hidden[x.key]; }).length;
        if (!hidden[s.key] && visibleCount === 1) { toast('Keep at least one line on the chart.'); return; }
        hidden[s.key] = !hidden[s.key];
        onToggle();
      });
      holder.appendChild(b);
    });
  }

  function renderAtRisk(holder, series, checkpoints, hidden) {
    var cps = checkpoints.slice(0, 7);
    var table = el('table');
    table.appendChild(el('caption', { text: 'How many tokens were still trading at each moment' }));
    var thead = el('thead'), hr = el('tr');
    hr.appendChild(el('th', { scope: 'col' }, [el('span', { class: 'sr-only', text: 'Series' })]));
    cps.forEach(function (c) { hr.appendChild(el('th', { scope: 'col', text: c[1] })); });
    thead.appendChild(hr); table.appendChild(thead);
    var tb = el('tbody');
    series.forEach(function (s) {
      if (hidden[s.key]) return;
      var tr = el('tr');
      tr.appendChild(el('th', { scope: 'row' }, [el('span', { class: 'lp-cell' }, [el('span', { class: 'key', style: 'background:' + (s.main ? 'var(--text)' : s.color) }), document.createTextNode(s.name)])]));
      cps.forEach(function (c) {
        var v = c[0] === 0 ? { n: s.curve[0][2] } : stepAt(s.curve, c[0]);
        tr.appendChild(el('td', v ? { text: F.int(v.n) } : { class: 'muted', title: 'Fewer than 10 tokens observed this long', text: '<10' }));
      });
      tb.appendChild(tr);
    });
    table.appendChild(tb);
    holder.textContent = '';
    holder.appendChild(table);
  }

  /** Wires a survival figure: chart, legend, at-risk row, range switch. */
  /** Loads one picked range (census day or early-read day) once, then keeps it. */
  function loadRange(data, key) {
    if (data.ranges[key]) return Promise.resolve(data.ranges[key]);
    var date = key.slice(2);
    var q = '/api/range/' + date + '?view=' + encodeURIComponent(data.view || 'home') + (data.slug ? '&lp=' + encodeURIComponent(data.slug) : '');
    return api(q, { timeout: 30000 }).then(function (j) { data.ranges[key] = j; return j; });
  }

  function earlyPanel(container, r) {
    container.textContent = '';
    container.setAttribute('role', 'region');
    var when = F.date(r.final_on) + ', ' + new Date(r.final_on * 1000).toISOString().slice(11, 16) + ' UTC';
    var box = el('div', { class: 'early-panel' });
    box.appendChild(el('span', { class: 'chip chip-warn', text: 'Early read' }));
    if (r.empty) {
      box.appendChild(el('p', { class: 'early-big', text: r.today ? 'Today\'s first launches are read about two hours after they happen.' : 'No launches read for this day yet.' }));
    } else {
      var big = el('p', { class: 'early-big' });
      big.appendChild(el('b', { text: F.int(r.lp_n !== undefined ? r.lp_n : r.n) }));
      big.appendChild(document.createTextNode(' tokens launched ' + (r.today ? 'so far today' : (r.label === 'Yesterday' ? 'yesterday' : 'on ' + r.label))));
      box.appendChild(big);
      if (r.second_hour !== null && r.second_hour !== undefined) box.appendChild(el('p', { class: 'muted', text: F.pct(r.second_hour) + ' traded on their launch pool in their second hour (' + r.windows + ' of 96 launch windows read).' }));
      var bars = el('ul', { class: 'list-plain early-bars' });
      var max = Math.max.apply(null, (r.rows || []).map(function (x) { return x.n; }).concat([1]));
      (r.rows || []).slice(0, 5).forEach(function (x) {
        bars.appendChild(el('li', null, [el('span', { class: 'lp-cell' }, [el('span', { class: 'key key-sq', style: 'background:' + x.color }), document.createTextNode(x.name)]), el('span', { class: 'track' }, [el('i', { style: 'width:' + Math.max(1, x.n / max * 100).toFixed(1) + '%;background:' + x.color })]), el('b', { text: F.int(x.n) })]));
      });
      box.appendChild(bars);
    }
    box.appendChild(el('p', { class: 'small muted', text: 'Survival curves need every launch to be three days old. This day\'s curve lands on ' + when + '.' }));
    box.appendChild(el('a', { class: 'btn btn-sm', href: r.url, text: r.today ? 'Read today\'s note' : 'Read the note for this day' }));
    container.appendChild(box);
  }

  function survivalFigure(cfg) {
    var data = cfg.data, state = { range: cfg.range || 'day', hidden: {}, drawn: false };
    var chart = $(cfg.chart), legend = $(cfg.legend), atrisk = $(cfg.atrisk), cov = cfg.coverage ? $(cfg.coverage) : null;
    function draw() {
      var r = data.ranges[state.range];
      if (!r || !chart) return;
      if (r.early) {
        earlyPanel(chart, r);
        if (legend) legend.textContent = '';
        if (atrisk) atrisk.textContent = '';
        if (cov) cov.textContent = r.label + ': early read. Final census numbers arrive three days after the day ends.';
      } else {
        survivalChart(chart, r.series, { hidden: state.hidden, animate: !state.drawn });
        state.drawn = true;
        if (legend) renderLegend(legend, r.series, state.hidden, draw);
        if (atrisk) renderAtRisk(atrisk, r.series, data.checkpoints, state.hidden);
        if (cov) cov.textContent = r.label + ' launches, ' + r.slices + ' of ' + r.expected + ' fifteen-minute windows measured.';
      }
      if (cfg.onRange) cfg.onRange(state.range, r);
    }
    $$(cfg.switcher + ' [data-range]').forEach(function (b) {
      b.addEventListener('click', function () {
        var key = b.getAttribute('data-range');
        $$(cfg.switcher + ' [data-range]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        state.range = key;
        if (chart) chart.classList.add('is-loading');
        b.setAttribute('aria-busy', 'true');
        loadRange(data, key).then(function () {
          if (state.range !== key) return;
          state.drawn = false;
          draw();
        }).catch(function (e) {
          if (chart) errorBox(chart, e, function () { b.click(); });
        }).then(function () {
          b.removeAttribute('aria-busy');
          if (chart) chart.classList.remove('is-loading');
        });
      });
    });
    draw();
    var lastW = chart ? chart.clientWidth : 0, rt = null;
    window.addEventListener('resize', function () {
      clearTimeout(rt);
      rt = setTimeout(function () { if (chart && Math.abs(chart.clientWidth - lastW) > 8) { lastW = chart.clientWidth; draw(); } }, 150);
    });
    document.addEventListener('am:theme', draw);
    return state;
  }

  // ---------- generic line chart (linear time) ----------
  function lineChart(container, pts, opts) {
    opts = opts || {};
    // No line to draw: the note takes only its own height, not the chart's reserved 200 px.
    container.classList.toggle('is-empty', !pts || pts.length < 2);
    if (!pts || pts.length < 2) {
      container.textContent = '';
      container.appendChild(el('p', { class: 'muted small', text: opts.empty || 'Not enough data points yet.' }));
      return;
    }
    var W = Math.max(280, container.clientWidth || 600), H = opts.height || (W < 520 ? 200 : 240);
    var m = { l: 54, r: 14, t: 10, b: 28 };
    var xs = pts.map(function (p) { return p[0]; }), ys = pts.map(function (p) { return p[1]; });
    var x0 = Math.min.apply(null, xs), x1 = Math.max.apply(null, xs);
    var y0 = opts.zero ? 0 : Math.min.apply(null, ys), y1 = Math.max.apply(null, ys);
    if (y0 === y1) { y1 = y0 + (Math.abs(y0) || 1); }
    var pad = (y1 - y0) * 0.08; if (!opts.zero) y0 -= pad; y1 += pad;
    if ((opts.zero || Math.min.apply(null, ys) >= 0) && y0 < 0) y0 = 0;
    // Round the axis to a nice step (1, 2, 2.5 or 5 times a power of ten) so ticks read 0, 25, 50, 75, 100.
    var raw = (y1 - y0) / 4, mag = Math.pow(10, Math.floor(Math.log10(raw || 1))), stepN = raw / mag;
    var nice = (stepN <= 1 ? 1 : stepN <= 2 ? 2 : stepN <= 2.5 ? 2.5 : stepN <= 5 ? 5 : 10) * mag;
    y0 = Math.floor(y0 / nice) * nice; y1 = y0 + nice * Math.max(4, Math.ceil((y1 - y0) / nice));
    var fmt = opts.format || function (v) { return v.toFixed(2); };
    // Left margin follows the widest axis label, so long prices are never clipped.
    var widest = 0;
    for (var q = 0; q <= 8; q++) widest = Math.max(widest, String(fmt(y0 + (y1 - y0) * q / 8, true)).length);
    m.l = Math.max(42, Math.round(widest * 6.8) + 14);
    var iw = W - m.l - m.r, ih = H - m.t - m.b;
    function x(v) { return m.l + (x1 === x0 ? iw / 2 : (v - x0) / (x1 - x0) * iw); }
    function y(v) { return m.t + (1 - (v - y0) / (y1 - y0)) * ih; }
    var color = opts.color || 'var(--text)';
    var svg = sv('svg', { viewBox: '0 0 ' + W + ' ' + H, width: W, height: H, 'aria-hidden': 'true', focusable: 'false' });
    var nTicks = Math.round((y1 - y0) / nice);
    for (var i = 0; i <= nTicks; i++) {
      var v = y0 + nice * i;
      svg.appendChild(sv('line', { x1: m.l, x2: W - m.r, y1: y(v), y2: y(v), class: i === 0 ? 'axis' : 'gridline' }));
      var t = sv('text', { x: m.l - 8, y: y(v) + 4, 'text-anchor': 'end' }); t.textContent = fmt(v, true); svg.appendChild(t);
    }
    var nT = W < 520 ? 3 : 5;
    // Under two days of data, the axis reads in hours and minutes (UTC) instead of repeating the same date; when the
    // ticks are under a minute apart it adds seconds, and a label equal to the one before it is not repeated.
    var spanX = pts.length > 1 ? pts[pts.length - 1][0] - pts[0][0] : 0;
    var clock = opts.autoTime && spanX < 172800, secs = clock && (x1 - x0) / nT < 60, prevLabel = null;
    for (var j = 0; j <= nT; j++) {
      var tv = x0 + (x1 - x0) * j / nT;
      var label = clock ? new Date(tv * 1000).toISOString().slice(11, secs ? 19 : 16) : (opts.xfmt ? opts.xfmt(tv) : F.date(tv));
      if (label === prevLabel) continue;
      prevLabel = label;
      if (clock && j === nT) label += ' UTC';
      var tt = sv('text', { x: x(tv), y: H - m.b + 18, 'text-anchor': j === 0 ? 'start' : (j === nT ? 'end' : 'middle') });
      tt.textContent = label; svg.appendChild(tt);
    }
    // A point with p[2] set starts a new segment: the line breaks there (data left out) instead of bridging the gap.
    var segs = [[]];
    pts.forEach(function (p, k) { if (k && p[2]) segs.push([]); segs[segs.length - 1].push(p); });
    var d = '', a = '';
    segs.forEach(function (s) {
      var part = '';
      s.forEach(function (p, k) { part += (k ? 'L' : 'M') + x(p[0]).toFixed(1) + ',' + y(p[1]).toFixed(1); });
      d += part;
      if (s.length) a += part + 'L' + x(s[s.length - 1][0]).toFixed(1) + ',' + y(y0).toFixed(1) + 'L' + x(s[0][0]).toFixed(1) + ',' + y(y0).toFixed(1) + 'Z';
    });
    if (opts.area) {
      svg.appendChild(sv('path', { d: a, fill: color, opacity: 0.1, stroke: 'none' }));
    }
    svg.appendChild(sv('path', { d: d, class: 'series', style: 'stroke:' + color }));
    if (opts.markers && pts.length <= 40) pts.forEach(function (p, k) { svg.appendChild(sv('circle', { cx: x(p[0]), cy: y(p[1]), r: 4, class: 'dot-pop', style: '--i:' + k, fill: color, stroke: 'var(--bg)', 'stroke-width': 2 })); });
    var lastP = pts[pts.length - 1];
    svg.appendChild(sv('circle', { cx: x(lastP[0]), cy: y(lastP[1]), r: 4, class: 'dot-ring', style: 'stroke:' + color }));
    svg.appendChild(sv('circle', { cx: x(lastP[0]), cy: y(lastP[1]), r: 4, class: 'dot-end', fill: color, stroke: 'var(--bg)', 'stroke-width': 2 }));
    var cross = sv('line', { y1: m.t, y2: H - m.b, class: 'crosshair', visibility: 'hidden' }); svg.appendChild(cross);
    var dot = sv('circle', { r: 4, fill: color, stroke: 'var(--bg)', 'stroke-width': 2, visibility: 'hidden' }); svg.appendChild(dot);
    var hit = sv('rect', { x: m.l, y: m.t, width: iw, height: ih, class: 'hit' }); svg.appendChild(hit);
    container.textContent = ''; container.appendChild(svg);
    var tip = tipFor(container);
    function near(evt) {
      var r = svg.getBoundingClientRect(), px = (evt.clientX - r.left) * W / r.width;
      var best = pts[0], bd = Infinity;
      pts.forEach(function (p) { var dd = Math.abs(x(p[0]) - px); if (dd < bd) { bd = dd; best = p; } });
      return best;
    }
    function show(p) {
      cross.setAttribute('x1', x(p[0])); cross.setAttribute('x2', x(p[0])); cross.setAttribute('visibility', 'visible');
      dot.setAttribute('cx', x(p[0])); dot.setAttribute('cy', y(p[1])); dot.setAttribute('visibility', 'visible');
      showTip(container, tip, x(p[0]) * container.clientWidth / W, y(p[1]) * container.clientHeight / H, opts.tfmt ? opts.tfmt(p[0]) : F.dateTime(p[0]), [{ color: color, label: opts.label || 'Value', value: fmt(p[1]) }]);
    }
    hit.addEventListener('pointermove', function (e) { show(near(e)); });
    hit.addEventListener('pointerdown', function (e) { show(near(e)); });
    hit.addEventListener('pointerleave', function () { cross.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); hideTip(tip); });
  }

  // ---------- heatmap of launch hours ----------
  function heatmap(holder, hours, key) {
    holder.textContent = '';
    if (!hours) { holder.appendChild(el('p', { class: 'muted small', text: 'No launches in this range.' })); return; }
    var vals = hours.map(function (h) { return h.n >= 30 ? h[key] / h.n : null; });
    var present = vals.filter(function (v) { return v !== null; });
    var lo = present.length ? Math.min.apply(null, present) : 0, hi = present.length ? Math.max.apply(null, present) : 1;
    var ramp = ['#cce3fd', '#9dc8f7', '#6aabf1', '#338ced', '#2370cd', '#1757ac', '#0e3d7e'];
    var grid = el('div', { class: 'heat', role: 'list' });
    hours.forEach(function (h, i) {
      var v = vals[i];
      var idx = v === null ? -1 : Math.min(ramp.length - 1, Math.floor((hi === lo ? 0.5 : (v - lo) / (hi - lo)) * (ramp.length - 1) + 0.0001));
      var label = (i < 10 ? '0' : '') + i + ':00 UTC: ' + (v === null ? 'fewer than 30 launches' : F.pct(v) + ' of ' + F.int(h.n) + ' launches traded past ' + (key === 'l1h' ? 'one hour' : 'five minutes'));
      var b = el('button', { type: 'button', role: 'listitem', 'aria-label': label, title: label, style: 'background:' + (idx < 0 ? 'var(--surface)' : ramp[idx]) + ';color:' + (idx >= 3 ? '#fff' : '#0b0b0b') }, [document.createTextNode(String(i))]);
      grid.appendChild(b);
    });
    holder.appendChild(grid);
    var scale = el('div', { class: 'heat-scale' }, [document.createTextNode(F.pct(lo) + ' ')]);
    ramp.forEach(function (c) { scale.appendChild(el('i', { style: 'background:' + c })); });
    scale.appendChild(document.createTextNode(' ' + F.pct(hi) + ' traded past ' + (key === 'l1h' ? 'one hour' : 'five minutes') + '. Hour of launch in UTC.'));
    holder.appendChild(scale);
  }

  // ---------- league table ----------
  function lpRowHtml(r) {
    var tr = el('tr');
    var nameCell = el('td', { class: 'left sticky-col' });
    var cell = el('span', { class: 'lp-cell' }, [el('span', { class: 'key key-sq', style: 'background:' + r.color })]);
    cell.appendChild(r.slug ? el('a', { class: 'row-link', href: url('/launchpad/' + r.slug), text: r.name }) : document.createTextNode(r.name));
    nameCell.appendChild(cell);
    if (r.n < 100) { nameCell.appendChild(document.createTextNode(' ')); nameCell.appendChild(el('span', { class: 'chip chip-plain', title: 'Fewer than 100 launches in this range', text: 'small sample' })); }
    if (r.batch_share >= 0.1) { nameCell.appendChild(document.createTextNode(' ')); nameCell.appendChild(el('span', { class: 'chip chip-warn', title: F.pct(r.batch_share) + ' of its tokens made their last trade in a batch, so its lifespans are upper bounds', text: 'batch trades' })); }
    tr.appendChild(nameCell);
    tr.appendChild(el('td', { text: F.int(r.n) }));
    tr.appendChild(el('td', { text: F.hl(r) }));
    tr.appendChild(el('td', { text: F.pct(r.s1m) }));
    tr.appendChild(el('td', { text: F.pct(r.s1h) }));
    tr.appendChild(el('td', { text: F.pct(r.s24h) }));
    var g = el('td', { text: F.pct(r.grad_rate) });
    if (r.instant_grad) g.appendChild(el('span', { class: 'note-mark', title: 'Most pools migrate within seconds by configuration', text: '*' }));
    tr.appendChild(g);
    tr.appendChild(el('td', { text: F.pct(r.alive_rate) }));
    tr.appendChild(el('td', { text: F.pct(r.liquid_rate) }));
    return tr;
  }
  function lpTable(table, rows) {
    var state = { key: 'n', dir: -1 };
    function render() {
      var sorted = rows.slice().sort(function (a, b) {
        var x = a[state.key], y = b[state.key];
        if (x === null || x === undefined) return 1;
        if (y === null || y === undefined) return -1;
        return (x - y) * state.dir;
      });
      var tb = $('tbody', table); tb.textContent = '';
      sorted.forEach(function (r) { tb.appendChild(lpRowHtml(r)); });
      $$('thead th', table).forEach(function (th) {
        var b = $('button', th); if (!b) return;
        if (b.getAttribute('data-sort') === state.key) th.setAttribute('aria-sort', state.dir < 0 ? 'descending' : 'ascending');
        else th.removeAttribute('aria-sort');
      });
    }
    $$('thead button[data-sort]', table).forEach(function (b) {
      b.onclick = function () {
        var k = b.getAttribute('data-sort');
        if (state.key === k) state.dir = -state.dir; else { state.key = k; state.dir = -1; }
        render();
      };
    });
    return { set: function (r) { rows = r; render(); }, render: render };
  }

  function tokenCellEl(t, link) {
    var img = avatarEl(t, 28);
    var meta = el('span', t.symbol ? { class: 'has-sym' } : null);
    if (t.symbol) { meta.appendChild(el('span', { class: 'sym', text: t.symbol })); meta.appendChild(document.createTextNode(' ')); }
    meta.appendChild(el('span', { class: 'mono', text: F.short(t.address) }));
    var inner = [img, el('span', { class: 't' }, [el('b', { text: t.name }), meta])];
    return link === false ? el('span', { class: 'token-cell' }, inner) : el('a', { class: 'token-cell row-link', href: url('/token/' + t.address) }, inner);
  }

  function errorBox(holder, err, retry) {
    holder.textContent = '';
    var box = el('div', { class: 'notice notice-error', role: 'alert' });
    box.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/></svg>';
    var body = el('div', null, [el('p', { text: err.message || 'Something failed.' })]);
    if (retry) {
      var b = el('button', { class: 'btn btn-ghost btn-sm', type: 'button', style: 'margin-top:10px', text: 'Try again' });
      b.addEventListener('click', retry);
      body.appendChild(b);
    }
    box.appendChild(body);
    holder.appendChild(box);
  }

  function readData() {
    var n = $('#am-data');
    if (!n) return null;
    try { return JSON.parse(n.textContent); } catch (e) { return null; }
  }

  // ---------- live cards (home feed and live board) ----------
  function ageShort(ts) {
    var d = Math.max(0, Date.now() / 1000 - ts);
    if (d < 60) return Math.floor(d) + 's';
    if (d < 3600) return Math.floor(d / 60) + 'm';
    if (d < 86400) return Math.floor(d / 3600) + 'h';
    return Math.floor(d / 86400) + 'd';
  }
  function liveCard(c, col, compact) {
    var li = el('li', { class: 'live-card', 'data-addr': c.address, 'data-lp': c.lp || '', style: '--lpc:' + (c.color || 'var(--border)') });
    li.appendChild(avatarEl(c, compact ? 40 : 40, 'av'));
    var nm = el('div', { class: 'nm' });
    nm.appendChild(el('a', { href: url('/token/' + c.address), text: c.name, title: 'Open the survival check for ' + c.name }));
    if (c.lookalike) nm.appendChild(el('span', { class: 'chip chip-warn chip-xs', title: 'Its name or symbol uses letters from other alphabets that look like Latin ones, a common way to imitate a known token', text: 'lookalike name' }));
    var sub = el('div', { class: 'sub' });
    if (c.symbol) sub.appendChild(el('span', { class: 'sym', text: c.symbol }));
    var ageSuffix = col === 'graduated' ? ' since graduating' : ' old';
    sub.appendChild(el('span', { 'data-age': col === 'graduated' && c.graduated_at ? c.graduated_at : c.created, 'data-age-suffix': ageSuffix, text: ageShort(col === 'graduated' && c.graduated_at ? c.graduated_at : c.created) + ageSuffix }));
    if (c.lp_name) sub.appendChild(el('span', { text: 'on ' + c.lp_name }));
    else if (c.dest) sub.appendChild(el('span', { text: 'now on ' + c.dest }));
    nm.appendChild(sub);
    li.appendChild(nm);
    li.appendChild(el('div', { class: 'mc' }, [el('b', { text: F.usdc(c.fdv) }), document.createTextNode('market cap')]));
    if (!compact && col !== 'graduated' && c.grad_pct !== null && c.grad_pct !== undefined && c.grad_pct >= 100) {
      li.appendChild(el('div', { class: 'curve' }, [el('span', { class: 'grad-tag', text: 'Migrated at launch' })]));
    } else if (!compact && col !== 'graduated' && c.grad_pct !== null && c.grad_pct !== undefined) {
      var gp = Math.min(100, Math.max(0, c.grad_pct));
      li.appendChild(el('div', { class: 'curve', title: 'How far it is on the way to graduating: when the launch curve fills, it moves to a normal trading pool' }, [el('span', { class: 'track' }, [el('i', { style: 'width:' + Math.max(1, gp).toFixed(1) + '%' })]), document.createTextNode(gp.toFixed(1) + '% to graduation')]));
    }
    var row = el('div', { class: 'row2' });
    if (c.odds) {
      var cls = c.odds.p === null ? 'low' : (col === 'almost' ? 'grad' : (c.odds.p < 0.15 ? 'low' : ''));
      row.appendChild(el('span', { class: 'odds-chip ' + cls, title: c.odds.text, tabindex: '0', text: (c.odds.p === null ? 'odds soon' : F.pct(c.odds.p, 0) + ' ' + c.odds.short) }));
    }
    var tx = (c.buys_h1 || 0) + (c.sells_h1 || 0);
    var bs = el('span', { class: 'stat', title: c.buys_h1 + ' buys, ' + c.sells_h1 + ' sells in the last hour' }, [el('b', { text: F.int(tx) }), document.createTextNode(tx === 1 ? 'trade in 1 h' : 'trades in 1 h')]);
    row.appendChild(bs);
    if (!compact) {
      if (tx > 0) row.appendChild(el('span', { class: 'bs', title: Math.round(c.buys_h1 / tx * 100) + '% buys' }, [el('i', { style: 'width:' + Math.round(c.buys_h1 / tx * 100) + '%' })]));
      row.appendChild(el('span', { class: 'stat' }, [el('b', { text: F.usdc(c.vol_h1) }), document.createTextNode('traded in 1 h')]));
      if (c.traders_h1 !== null && c.traders_h1 !== undefined) row.appendChild(el('span', { class: 'stat opt' }, [el('b', { text: F.int(c.traders_h1) }), document.createTextNode(c.traders_h1 === 1 ? 'trader' : 'traders')]));
      row.appendChild(el('span', { class: 'stat opt' }, [el('b', { text: F.usdc(c.liquidity) }), document.createTextNode('in the pool')]));
    }
    li.appendChild(row);
    return li;
  }
  function tickAges(root) {
    $$('[data-age]', root).forEach(function (n) {
      var t = +n.getAttribute('data-age');
      var suf = n.getAttribute('data-age-suffix');
      n.textContent = ageShort(t) + (suf !== null ? suf : (n.textContent.indexOf('since graduating') > -1 ? ' since graduating' : ''));
    });
  }

  function liveFeed() {
    var feed = $('#live-feed'), meta = $('#live-meta');
    if (!feed) return;
    var fails = 0, timer = null;
    function schedule(ms) { clearTimeout(timer); timer = setTimeout(load, ms); }
    function load() {
      if (document.hidden) { schedule(5000); return; }
      api('/api/live', { silent: true, timeout: 25000 }).then(function (j) {
        fails = 0;
        feed.setAttribute('aria-busy', 'false');
        var list = (j.pools || []).slice(0, 6);
        if (list.length) {
          feed.textContent = '';
          list.forEach(function (c) { feed.appendChild(liveCard(c, 'new', true)); });
        }
        if (meta) meta.textContent = (j.stale ? 'Showing the last good update; Coingecko is slow right now. ' : 'Updated ' + F.clock(j.fetched || Date.now() / 1000) + '. ') + 'Refreshes every 30 seconds. Data provided by Coingecko.';
        schedule(30000);
      }).catch(function () {
        fails++;
        feed.setAttribute('aria-busy', 'false');
        var wait = Math.min(60, 5 * fails);
        if (meta) meta.textContent = 'Coingecko is slow to answer. Retrying in ' + wait + ' seconds.';
        if (!feed.querySelector('.live-card:not(.is-skeleton)')) {
          feed.textContent = '';
          feed.appendChild(el('li', { class: 'live-empty', text: 'Waiting for the newest launches. This retries on its own.' }));
        }
        schedule(wait * 1000);
      });
    }
    load();
    setInterval(function () { tickAges(feed); }, 1000);
  }

  // ---------- glossary popovers ----------
  var GLOSSARY = {
    'half-life': ['Half-life', 'The time from launch until half of the tokens have made their last trade: the median lifespan.'],
    'dead': ['Dead', 'No trade on any pool for 24 hours. A sample of dead tokens is re-checked later to count revivals.'],
    'graduated': ['Graduated', 'The bonding curve filled and the token moved to a regular AMM pool, for example from Pump.fun to PumpSwap.'],
    'bonding': ['Bonding curve', 'The launchpad\'s built-in market. Price rises as people buy; when it fills, the token graduates.'],
    'at-risk': ['Number at risk', 'Tokens still trading and still observed at each point. Where it falls below 10, the curve stops.']
  };
  function initTerms() {
    var pop = null, owner = null;
    function close() { if (pop) { pop.remove(); pop = null; } if (owner) owner.setAttribute('aria-expanded', 'false'); owner = null; }
    function open(b) {
      close();
      var g = GLOSSARY[b.getAttribute('data-term')]; if (!g) return;
      owner = b; b.setAttribute('aria-expanded', 'true');
      pop = el('div', { class: 'term-pop', role: 'tooltip', id: 'term-pop' }, [el('b', { text: g[0] }), document.createTextNode(g[1])]);
      document.body.appendChild(pop);
      b.setAttribute('aria-describedby', 'term-pop');
      var r = b.getBoundingClientRect(), pw = pop.offsetWidth;
      var left = Math.min(window.scrollX + r.left, window.scrollX + document.documentElement.clientWidth - pw - 12);
      pop.style.left = Math.max(12, left) + 'px';
      pop.style.top = (window.scrollY + r.bottom + 8) + 'px';
    }
    var termPinned = false;
    document.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('.term') : null;
      if (b) { e.preventDefault(); if (owner === b && termPinned) { close(); termPinned = false; } else { if (owner !== b) open(b); termPinned = true; } return; }
      if (pop && !pop.contains(e.target)) { close(); termPinned = false; }
    });
    if (HOVER) {
      document.addEventListener('mouseover', function (e) {
        var b = e.target.closest ? e.target.closest('.term') : null;
        if (b && owner !== b && !termPinned) open(b);
      });
      document.addEventListener('mouseout', function (e) {
        var b = e.target.closest ? e.target.closest('.term') : null;
        if (b && !termPinned && !(e.relatedTarget && b.contains(e.relatedTarget))) close();
      });
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    window.addEventListener('scroll', close, { passive: true });
  }

  // ---------- instant info bubbles ----------
  // Every title attribute and SVG <title> on the site becomes a bubble that appears the moment the cursor reaches
  // it and follows the cursor. The native browser tooltip (slow, plain) is suppressed by moving the text to data-tip.
  var HOVER = !!(window.matchMedia && window.matchMedia('(hover: hover)').matches);
  function initBubbles() {
    var tip = el('div', { class: 'bubble', role: 'tooltip', id: 'am-bubble' });
    tip.hidden = true;
    document.body.appendChild(tip);
    var cur = null;
    var SVGNS = 'http://www.w3.org/2000/svg';
    function claim(node) {
      // Text cut off with an ellipsis shows its full text.
      for (var m = node, depth = 0; m && m.nodeType === 1 && depth < 3; m = m.parentNode, depth++) {
        if (!m.hasAttribute('data-tip') && !m.hasAttribute('title') && m.scrollWidth > m.clientWidth + 1 && getComputedStyle(m).textOverflow === 'ellipsis') {
          m.setAttribute('data-tip', (m.textContent || '').trim());
          return m;
        }
      }
      for (var n = node; n && n.nodeType === 1 && n !== document.body; n = n.parentNode) {
        if (n.hasAttribute('data-tip')) return n.getAttribute('data-tip') ? n : null;
        if (n.hasAttribute('title') && n.tagName !== 'IFRAME') {
          var t = n.getAttribute('title');
          n.removeAttribute('title');
          if (t) {
            n.setAttribute('data-tip', t);
            if (!n.getAttribute('aria-label') && !(n.textContent || '').trim()) n.setAttribute('aria-label', t);
            return n;
          }
        }
        if (n.namespaceURI === SVGNS) {
          for (var c = n.firstElementChild; c; c = c.nextElementSibling) {
            if (String(c.tagName).toLowerCase() === 'title') {
              n.setAttribute('data-tip', c.textContent);
              c.parentNode.removeChild(c);
              return n;
            }
          }
        }
      }
      return null;
    }
    function place(x, y) {
      var w = tip.offsetWidth, h = tip.offsetHeight, vw = document.documentElement.clientWidth, vh = window.innerHeight;
      var left = x + 14, top = y + 18;
      if (left + w > vw - 8) left = Math.max(8, x - w - 12);
      if (top + h > vh - 8) top = Math.max(8, y - h - 12);
      tip.style.transform = 'translate3d(' + Math.round(left) + 'px,' + Math.round(top) + 'px,0)';
    }
    function show(n, x, y) {
      if (cur && cur !== n) cur.removeAttribute('aria-describedby');
      cur = n;
      tip.textContent = n.getAttribute('data-tip');
      tip.hidden = false;
      n.setAttribute('aria-describedby', 'am-bubble');
      place(x, y);
    }
    function hide() {
      if (cur) cur.removeAttribute('aria-describedby');
      cur = null;
      tip.hidden = true;
    }
    function anchor(n) { var r = n.getBoundingClientRect(); return [r.left + Math.min(r.width / 2, 60), r.bottom - 10]; }
    document.addEventListener('mouseover', function (e) {
      var n = claim(e.target);
      if (n) show(n, e.clientX, e.clientY); else if (cur) hide();
    });
    document.addEventListener('mousemove', function (e) { if (cur) place(e.clientX, e.clientY); }, { passive: true });
    document.addEventListener('mouseout', function (e) { if (cur && !(e.relatedTarget && cur.contains(e.relatedTarget))) hide(); });
    document.addEventListener('focusin', function (e) { var n = claim(e.target); if (n) { var a = anchor(n); show(n, a[0], a[1]); } });
    document.addEventListener('focusout', function () { if (cur) hide(); });
    // Touch screens: a tap on a non-link element with info shows its bubble; the next tap or a scroll hides it.
    document.addEventListener('click', function (e) {
      if (HOVER) return;
      var n = claim(e.target);
      if (n && !(e.target.closest && e.target.closest('a,button,input,select,summary,label'))) { var a = anchor(n); show(n, a[0], a[1]); }
      else if (cur && n !== cur) hide();
    });
    window.addEventListener('scroll', function () { if (cur && !HOVER) hide(); }, { passive: true });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && cur) hide(); });
  }

  // The Aftermint mark (assets/brand): a survival step curve ending in the one token still trading.
  function drawBrandMark(ctx, x, y, size, ink, bg, alive) {
    var k = size / 48;
    ctx.save();
    ctx.fillStyle = ink; roundRect(ctx, x, y, size, size, 10 * k); ctx.fill();
    ctx.strokeStyle = bg; ctx.lineWidth = 3.4 * k; ctx.lineJoin = 'miter'; ctx.lineCap = 'butt';
    ctx.beginPath();
    [[8, 12], [15, 12], [15, 24], [22, 24], [22, 30], [28, 30], [28, 33], [37.5, 33]].forEach(function (p, n) { if (n) ctx.lineTo(x + p[0] * k, y + p[1] * k); else ctx.moveTo(x + p[0] * k, y + p[1] * k); });
    ctx.stroke();
    ctx.fillStyle = alive; ctx.beginPath(); ctx.arc(x + 37.5 * k, y + 33 * k, 4.2 * k, 0, Math.PI * 2); ctx.fill();
    ctx.restore();
  }

  // ---------- quick search: pages, coins, census tokens, terms and addresses (header, menu, home) ----------
  var QS_TYPE = { page: 'Page', coin: 'Coin', token: 'Launch', term: 'Term', address: 'Address' };
  function initQuickSearch() {
    $$('input[data-qs]').forEach(function (inp) {
      var form = inp.form; if (!form) return;
      var box = el('div', { class: 'qs-pop', role: 'listbox', id: inp.id + '-qs', 'aria-label': 'Search results' });
      box.hidden = true;
      form.classList.add('qs-form'); form.appendChild(box);
      inp.setAttribute('role', 'combobox'); inp.setAttribute('aria-autocomplete', 'list'); inp.setAttribute('aria-controls', box.id); inp.setAttribute('aria-expanded', 'false');
      var items = [], active = -1, timer = null, seq = 0;
      function close() { box.hidden = true; inp.setAttribute('aria-expanded', 'false'); active = -1; inp.removeAttribute('aria-activedescendant'); }
      function setActive(i) {
        active = i;
        $$('.qs-item', box).forEach(function (a, k) { a.classList.toggle('is-active', k === i); a.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
        if (i >= 0) { inp.setAttribute('aria-activedescendant', box.id + '-' + i); var a = $('#' + box.id + '-' + i); if (a && a.scrollIntoView) a.scrollIntoView({ block: 'nearest' }); }
      }
      function go(r) { close(); progStart(); navigate(url(r.url)); }
      function render(res, q) {
        box.textContent = ''; items = res; active = -1;
        if (!res.length) box.appendChild(el('p', { class: 'qs-empty', text: 'No match for "' + q + '". Try a coin symbol, a page name, or paste an address.' }));
        res.forEach(function (r, i) {
          var a = el('a', { class: 'qs-item', role: 'option', id: box.id + '-' + i, href: url(r.url), 'aria-selected': 'false' }, [
            el('span', { class: 'qs-type', text: QS_TYPE[r.type] || r.type }),
            el('span', { class: 'qs-txt' }, [el('b', { text: r.title }), r.sub ? el('small', { text: r.sub }) : null])
          ]);
          a.addEventListener('mousedown', function (e) { e.preventDefault(); });
          a.addEventListener('click', function (e) { e.preventDefault(); go(r); });
          box.appendChild(a);
        });
        // Open right under the field, not under the whole form: on a phone the button sits below the field, and the
        // list would land behind the keyboard.
        box.style.top = (inp.offsetTop + inp.offsetHeight + 6) + 'px';
        // With the keyboard up, the list ends above it and scrolls inside.
        var vv = window.visualViewport;
        if (vv) { var room = vv.offsetTop + vv.height - inp.getBoundingClientRect().bottom - 12; box.style.maxHeight = room > 140 ? Math.min(460, room) + 'px' : ''; }
        box.hidden = false; inp.setAttribute('aria-expanded', 'true');
      }
      function fetchFor(q) {
        var my = ++seq;
        return api('/api/search?q=' + encodeURIComponent(q), { silent: true, timeout: 8000 }).then(function (d) {
          if (my === seq && inp.value.trim() === q) render(d.results || [], q);
          return d.results || [];
        });
      }
      inp.addEventListener('input', function () {
        var q = inp.value.trim(); clearTimeout(timer);
        inp.removeAttribute('aria-invalid');
        if (q.length < 2) { close(); return; }
        timer = setTimeout(function () { fetchFor(q).catch(function () {}); }, 160);
      });
      inp.addEventListener('keydown', function (e) {
        if (box.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(Math.min(items.length - 1, active + 1)); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(-1, active - 1)); }
        else if (e.key === 'Escape') { e.preventDefault(); close(); }
        else if (e.key === 'Enter' && active >= 0 && items[active]) { e.preventDefault(); go(items[active]); }
      });
      inp.addEventListener('blur', function () { setTimeout(close, 120); });
      form.addEventListener('submit', function (e) {
        var q = inp.value.trim();
        if (isAddress(q)) return; // the address check takes it from here
        e.preventDefault();
        if (q.length < 2) { inp.focus(); return; }
        if (items.length && !box.hidden) { go(items[active >= 0 ? active : 0]); return; }
        fetchFor(q).then(function (res) { if (res.length) go(res[0]); }).catch(function () { toast('Search did not answer. Try again.'); });
      });
    });
    // Ctrl+K or Cmd+K: jump to search from anywhere.
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
        e.preventDefault();
        var hq = $('#hq');
        if (hq && hq.offsetParent !== null) { hq.focus(); hq.select(); return; }
        var mb = $('[data-menu-open]'); if (mb) { mb.click(); setTimeout(function () { var mq = $('#mq'); if (mq) mq.focus(); }, 80); }
      }
    });
  }

  // ---------- threads for X: post buttons, New thread, one statement at a time ----------
  function postToX(text) {
    window.open('https://x.com/intent/post?text=' + encodeURIComponent(text), '_blank', 'noopener');
  }
  function threadFill(box, t) {
    var list = $('[data-tb-posts]', box), n = t.posts.length;
    list.textContent = '';
    t.posts.forEach(function (p, i) {
      var src = t.sources[i] || {};
      var count = el('span', { class: 'count' }, ['Post ' + (i + 1) + ' of ' + n + ', ' + Array.from(p).length + ' characters']);
      if (src.id && src.id !== 'source') {
        count.appendChild(document.createTextNode(', '));
        count.appendChild(el('a', { href: url(src.page), text: 'source' }));
      }
      list.appendChild(el('li', { class: 'thread-post' }, [p, count]));
    });
    var v = $('[data-tb-version]', box); if (v) v.textContent = 'Version ' + t.version;
    var c = $('[data-tb-count]', box); if (c) c.textContent = n + ' posts';
    var cp = $('[data-tb-copy]', box); if (cp) cp.setAttribute('data-copy', t.posts.join('\n\n'));
    var x = $('[data-tb-x]', box); if (x) x.setAttribute('data-post-x', t.posts[0]);
    var ln = $('[data-tb-link]', box); if (ln) ln.setAttribute('data-copy', t.share_url);
    if (document.body.getAttribute('data-page') === 'threads' && window.history && history.replaceState) {
      var q = '?topic=' + encodeURIComponent(t.topic) + (t.date ? '&date=' + encodeURIComponent(t.date) : '') + '&v=' + t.version;
      history.replaceState(null, '', location.pathname + q);
    }
  }
  function initThreads() {
    // One handler for every "Post on X" button, including ones a thread refresh rewrites.
    document.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('[data-post-x]') : null;
      if (!b) return;
      e.preventDefault();
      postToX(b.getAttribute('data-post-x'));
    });
    $$('select[data-autosubmit]').forEach(function (s) {
      s.addEventListener('change', function () {
        var sb = $('button[type="submit"]', s.form); if (sb) sb.setAttribute('aria-busy', 'true');
        s.form.submit();
      });
    });
    $$('[data-thread]').forEach(function (box) {
      var btn = $('[data-tb-new]', box), list = $('[data-tb-posts]', box);
      if (!btn || !list) return;
      btn.addEventListener('click', function () {
        var q = '/api/thread?topic=' + encodeURIComponent(box.getAttribute('data-topic') || 'mix');
        var d = box.getAttribute('data-date');
        if (d) q += '&date=' + encodeURIComponent(d);
        btn.disabled = true; btn.setAttribute('aria-busy', 'true'); box.setAttribute('aria-busy', 'true'); list.classList.add('is-stale');
        api(q, { timeout: 20000 }).then(function (t) {
          threadFill(box, t);
          toast('New thread, version ' + t.version);
        }, function (err) {
          toast(err.message || 'Could not write a new thread. Try again.');
        }).then(function () {
          btn.disabled = false; btn.removeAttribute('aria-busy'); box.setAttribute('aria-busy', 'false'); list.classList.remove('is-stale');
        });
      });
    });
    // The homepage statement card: another true statement on each press.
    $$('[data-statement]').forEach(function (box) {
      var btn = $('[data-st-next]', box), text = $('[data-st-text]', box), src = $('[data-st-src]', box);
      if (!btn || !text) return;
      btn.addEventListener('click', function () {
        btn.disabled = true; btn.setAttribute('aria-busy', 'true'); text.classList.add('is-stale');
        api('/api/statement?topic=mix', { timeout: 15000 }).then(function (s) {
          text.textContent = s.text;
          if (src) { src.textContent = s.page; src.setAttribute('href', url(s.page)); }
          $$('[data-st-post]', box).forEach(function (b) { b.setAttribute('data-post-x', s.post); });
          $$('[data-st-copy]', box).forEach(function (b) { b.setAttribute('data-copy', s.text); });
        }, function (err) {
          toast(err.message || 'Could not load another statement.');
        }).then(function () { btn.disabled = false; btn.removeAttribute('aria-busy'); text.classList.remove('is-stale'); });
      });
    });
  }

  // ---------- abbreviations, spelled out ----------
  // Every short form on the site ("24 h", "2.4 min", "$1.2M", "1.5x", "OI", "FDV", "ATH", ...) is wrapped in <abbr>
  // with its full meaning, shown instantly by the info bubble on hover, focus or tap. Runs on load and on every
  // part of the page added later (live board, screener, Ask replies).
  var ABBR_WORDS = {
    'OI': 'open interest: the value of open futures positions',
    'FDV': 'fully diluted valuation: the market cap if every token that can exist were circulating',
    'mNAV': 'market value of the company divided by the value of the crypto it holds',
    'ATH': 'all-time high', 'ATL': 'all-time low', 'MC': 'market cap',
    'LST': 'liquid staking token: staked SOL you can still trade', 'LSTs': 'liquid staking tokens: staked SOL you can still trade',
    'DEX': 'decentralized exchange', 'DEXes': 'decentralized exchanges', 'CEX': 'centralized exchange', 'CEXes': 'centralized exchanges',
    'APY': 'annual percentage yield', 'RWA': 'real-world assets: stocks, bonds, gold and credit as tokens',
    'DePIN': 'decentralized physical infrastructure networks', 'DeFi': 'decentralized finance',
    'NFT': 'non-fungible token', 'NFTs': 'non-fungible tokens', 'AI': 'artificial intelligence',
    'UTC': 'Coordinated Universal Time (WIB is UTC+7)', 'PnL': 'profit and loss', 'KB': 'kilobytes', 'MB': 'megabytes',
    'CSV': 'comma-separated values, opens in any spreadsheet', 'API': 'application programming interface: data for your own code',
    'MCP': 'Model Context Protocol: lets AI assistants query the data', 'RSS': 'a feed format that readers and newsletter tools subscribe to',
    'JSON': 'a data format for code', 'AMM': 'automated market maker: a pool that sets prices by formula', 'DBC': 'Dynamic Bonding Curve (Meteora)',
    'LP': 'liquidity pool', 'TVL': 'total value locked', 'PNG': 'image file', 'MP4': 'video file', 'WebM': 'video file',
    'pts': 'percentage points', 'vs': 'versus', 'avg': 'average', 'Avg': 'average', 'Vol': 'volume', 'BTC': 'Bitcoin', 'ETH': 'Ether',
    'USD': 'US dollars', 'SPL': 'Solana Program Library token standard', 'L1': 'layer 1: a base blockchain', 'TL;DR': 'too long; did not read: the short version'
  };
  var ABBR_UNITS = { sec: 'second', min: 'minute', h: 'hour', hr: 'hour', d: 'day', w: 'week', wk: 'week', mo: 'month', y: 'year', yr: 'year' };
  var ABBR_MONEY = { K: 'thousand', M: 'million', B: 'billion', T: 'trillion' };
  var ABBR_RE = new RegExp(
    '(\\$?)(\\d[\\d,]*(?:\\.\\d+)?)(K|M|B|T)(?![A-Za-z0-9])' +          // 1-3 money: $1.2M, 18.8M
    '|(\\d[\\d,]*(?:\\.\\d+)?)(?:\\s?)(sec|min|hr|yr|wk|mo|h|d|w|y)(?![A-Za-z0-9])' + // 4-5 durations: 24 h, 2.4 min, 7d
    '|(\\d[\\d,]*)\\/(h|d)(?![A-Za-z0-9])' +                              // 6-7 per hour, per day
    '|(\\d+(?:\\.\\d+)?)x(?![A-Za-z0-9])' +                               // 8 times: 1.5x
    '|\\b(' + Object.keys(ABBR_WORDS).sort(function (a, b) { return b.length - a.length; }).join('|') + ')(?![A-Za-z0-9\\-])', 'g'); // 9 words
  function abbrTitle(m) {
    if (m[3]) return (m[1] ? '$' : '') + m[2] + ' ' + ABBR_MONEY[m[3]];
    if (m[5]) { var n = parseFloat(String(m[4]).replace(/,/g, '')), u = ABBR_UNITS[m[5]]; return m[4] + ' ' + u + (n === 1 ? '' : 's'); }
    if (m[7]) return m[6] + ' per ' + ABBR_UNITS[m[7]];
    if (m[8]) return m[8] + ' times';
    if (m[9]) return ABBR_WORDS[m[9]];
    return null;
  }
  var ABBR_SKIP = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, INPUT: 1, SELECT: 1, OPTION: 1, CODE: 1, PRE: 1, ABBR: 1, TITLE: 1, NOSCRIPT: 1, BUTTON: 0 };
  function abbrScan(root) {
    if (!root || root.nodeType !== 1) return;
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (t) {
        if (!t.nodeValue || !/[0-9A-Za-z]/.test(t.nodeValue)) return NodeFilter.FILTER_REJECT;
        for (var p = t.parentNode; p && p !== document.body; p = p.parentNode) {
          if (p.nodeType !== 1) continue;
          if (ABBR_SKIP[p.tagName] || p.namespaceURI === 'http://www.w3.org/2000/svg' || (p.hasAttribute && (p.hasAttribute('data-no-abbr') || p.isContentEditable)) || p.id === 'am-bubble' || (p.classList && (p.classList.contains('code') || p.classList.contains('sr-only') || p.classList.contains('mono')))) return NodeFilter.FILTER_REJECT;
        }
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(function (t) {
      var text = t.nodeValue, m, last = 0, frag = null;
      ABBR_RE.lastIndex = 0;
      while ((m = ABBR_RE.exec(text))) {
        var title = abbrTitle(m);
        if (!title) continue;
        var start = m.index, whole = m[0];
        // Inside a longer word or an address ("x9d7"), digits are not a quantity; a word must start on a boundary.
        if (start > 0 && /[A-Za-z0-9_.]/.test(text.charAt(start - 1)) && !(m[1] === '$' && /[\s(]/.test(text.charAt(start - 1)))) continue;
        // A leading separator matched by the word rule is not part of the abbreviation.
        if (m[9] && whole !== m[9]) { start += whole.indexOf(m[9]); whole = m[9]; }
        if (!frag) frag = document.createDocumentFragment();
        if (start > last) frag.appendChild(document.createTextNode(text.slice(last, start)));
        var ab = document.createElement('abbr');
        ab.className = 'ab';
        ab.setAttribute('data-tip', title);
        ab.textContent = whole;
        frag.appendChild(ab);
        last = start + whole.length;
      }
      if (frag) {
        if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
        // In a flex or grid box every text run becomes its own item and the spaces around it collapse
        // ("DEX share" would read "DEXshare"), so keep the rewritten text together in one inline element.
        var par = t.parentNode, disp = window.getComputedStyle ? getComputedStyle(par).display : '';
        if (/flex|grid/.test(disp)) {
          var wrap = document.createElement('am-t');
          wrap.appendChild(frag);
          par.replaceChild(wrap, t);
        } else {
          par.replaceChild(frag, t);
        }
      }
    });
  }
  function initAbbr() {
    abbrScan(document.body);
    if (!window.MutationObserver) return;
    var pending = [], timer = null;
    new MutationObserver(function (list) {
      list.forEach(function (r) { r.addedNodes && Array.prototype.forEach.call(r.addedNodes, function (n) { if (n.nodeType === 1 && n.id !== 'am-bubble' && n.tagName !== 'AM-T' && !(n.classList && n.classList.contains('ab'))) pending.push(n); }); });
      if (!timer) timer = setTimeout(function () { var p = pending; pending = []; timer = null; p.forEach(function (n) { if (document.body.contains(n)) abbrScan(n); }); }, 60);
    }).observe(document.body, { childList: true, subtree: true });
  }

  // ---------- live holders and trades ----------
  // Top 25 holders (every minute) and the newest buys and sells (every 8 seconds) for one token, from our own API,
  // which reads Coingecko's onchain top_holders and trades. Polling pauses while the tab is hidden.
  function agoWords(ts) {
    var d = Math.max(0, Math.round(Date.now() / 1000 - ts));
    if (d < 5) return 'just now';
    if (d < 60) return d + ' seconds ago';
    var m = Math.floor(d / 60);
    if (m < 60) return m + (m === 1 ? ' minute ago' : ' minutes ago');
    var h = Math.floor(m / 60);
    return h + (h === 1 ? ' hour ago' : ' hours ago');
  }
  function tokAmt(v) {
    if (v === null || v === undefined || isNaN(v)) return '';
    var a = Math.abs(v);
    if (a >= 1e12) return (v / 1e12).toFixed(2) + 'T';
    if (a >= 1e9) return (v / 1e9).toFixed(2) + 'B';
    if (a >= 1e6) return (v / 1e6).toFixed(2) + 'M';
    if (a >= 1e4) return (v / 1e3).toFixed(1) + 'K';
    if (a >= 1) return v.toLocaleString('en-US', { maximumFractionDigits: 2 });
    return v.toPrecision(3);
  }
  function walletLink(addr, label) {
    return el('a', { class: 'fw-wallet', href: url('/wallet/' + addr), 'data-tip': (label ? label + ': ' : '') + addr + '. Open the wallet check.' }, [
      el('span', { class: 'mono', text: F.short(addr) }),
      label ? el('span', { class: 'fw-label', text: label }) : null
    ]);
  }
  function scanLink(kind, id, text) {
    return el('a', { class: 'fw-ext', href: 'https://solscan.io/' + kind + '/' + id, target: '_blank', rel: 'noopener', 'data-tip': 'Open on Solscan, the Solana explorer', text: text });
  }
  function flowSymbol(card) {
    var sec = card.closest('[data-flow]');
    var s = sec ? sec.getAttribute('data-symbol') : '';
    return s && s !== 'this token' ? s : '';
  }

  function flowHolders(card) {
    var mint = card.getAttribute('data-flow-holders'), list = $('[data-fh-list]', card), meta = $('[data-fh-meta]', card), sum = $('[data-fh-sum]', card);
    var last = '', fetched = 0;
    function render(d) {
      var key = JSON.stringify(d.holders);
      fetched = d.fetched;
      if (key === last) return;
      last = key;
      list.textContent = '';
      list.removeAttribute('aria-busy');
      if (!d.holders.length) {
        list.appendChild(el('li', { class: 'flow-empty', text: 'Coingecko has not indexed the holders of this token yet. Very new tokens usually appear within a few hours; this panel checks again every minute. Meanwhile, the most active wallets in the newest trades are listed with the trades.' }));
        sum.textContent = '';
        return;
      }
      var max = d.holders[0].share || 0.0001;
      d.holders.forEach(function (h) {
        list.appendChild(el('li', { class: 'hl-row' }, [
          el('b', { class: 'hl-rank', text: String(h.rank) }),
          walletLink(h.address, h.label),
          el('span', { class: 'hl-bar', 'aria-hidden': 'true' }, [el('i', { style: 'width:' + Math.max(1, Math.round((h.share || 0) / max * 100)) + '%' })]),
          el('span', { class: 'hl-share', text: F.pct(h.share, 2) }),
          el('span', { class: 'hl-val' }, [el('b', { text: F.usd(h.value) }), el('small', { text: tokAmt(h.amount) + (flowSymbol(card) ? ' ' + flowSymbol(card) : '') })]),
          scanLink('account', h.address, 'Solscan')
        ]));
      });
      sum.textContent = '';
      var t10 = d.top10_share || 0, t25 = d.top25_share || 0;
      sum.appendChild(el('div', { class: 'fs-line' }, [
        el('span', {}, ['Top 10 hold ', el('b', { text: F.pct(t10) }), ', top 25 hold ', el('b', { text: F.pct(t25) }), ' of the supply.']),
        el('span', { class: 'muted', text: t10 >= 0.5 ? 'Concentrated: a few wallets can move the price.' : (t10 >= 0.3 ? 'Moderately concentrated.' : 'Widely held.') })
      ]));
      sum.appendChild(el('div', { class: 'split-bar', role: 'img', 'aria-label': 'Top 10 wallets ' + F.pct(t10) + ', wallets 11 to 25 ' + F.pct(t25 - t10) + ', everyone else ' + F.pct(1 - t25) }, [
        el('i', { class: 'sb-a', style: 'width:' + (t10 * 100).toFixed(1) + '%', 'data-tip': 'Top 10 wallets: ' + F.pct(t10) }),
        el('i', { class: 'sb-b', style: 'width:' + ((t25 - t10) * 100).toFixed(1) + '%', 'data-tip': 'Wallets 11 to 25: ' + F.pct(t25 - t10) }),
        el('i', { class: 'sb-c', style: 'width:' + ((1 - t25) * 100).toFixed(1) + '%', 'data-tip': 'Everyone else: ' + F.pct(1 - t25) })
      ]));
      // Every part of the bar named, so small parts are readable without a tap.
      sum.appendChild(el('ul', { class: 'legend mix-legend', style: 'margin-top:6px' }, [['sb-a', 'Top 10 wallets', t10], ['sb-b', 'Wallets 11 to 25', t25 - t10], ['sb-c', 'Everyone else', 1 - t25]].map(function (x) {
        return el('li', null, [el('span', { class: 'key key-sq ' + x[0] }), x[1] + ' ' + F.pct(x[2])]);
      })));
    }
    function load() {
      if (document.hidden) return;
      api('/api/top-holders/' + mint, { silent: true, timeout: 30000 }).then(render).catch(function (e) {
        if (!last) { list.textContent = ''; list.removeAttribute('aria-busy'); list.appendChild(el('li', { class: 'flow-empty', text: e.message })); }
      });
    }
    setInterval(function () { if (fetched) meta.textContent = 'Updated ' + agoWords(fetched); }, 1000);
    load();
    setInterval(load, 60000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && Date.now() / 1000 - fetched > 60) load(); });
  }

  function flowTrades(card) {
    var mint = card.getAttribute('data-flow-trades'), list = $('[data-ft-list]', card), sum = $('[data-ft-sum]', card), status = $('[data-ft-status]', card);
    var sec = card.closest('[data-flow]'), pill = sec ? $('[data-flow-live]', sec) : null, pauseBtn = $('[data-ft-pause]', card);
    var min = 10, side = 'all', paused = false, seen = {}, first = true, data = null, fetched = 0, timer = null, delay = 8000, failing = false, busy = false;
    function setPressed(group, attr, val) { $$('button', group).forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute(attr) === String(val) ? 'true' : 'false'); }); }
    function renderList() {
      if (!data) return;
      var sym = flowSymbol(card);
      var rows = data.trades.filter(function (t) { return side === 'all' || t.side === side; }).slice(0, 40);
      list.textContent = '';
      list.removeAttribute('aria-busy');
      if (!rows.length) {
        list.appendChild(el('li', { class: 'flow-empty', text: data.trades.length ? 'No ' + side + 's in the latest trades.' : 'No trades of ' + (min ? '$' + min + ' or more' : 'any size') + ' in the last 24 hours.' + (min ? ' Try All.' : '') }));
        return;
      }
      rows.forEach(function (t) {
        var isNew = !first && !seen[t.id];
        list.appendChild(el('li', { class: 'tr-row side-' + t.side + (isNew ? ' is-new' : '') + (t.anomalous ? ' is-odd' : '') }, [
          el('span', { class: 'tr-side', text: t.side === 'buy' ? 'Buy' : 'Sell' }),
          el('span', { class: 'tr-amt', 'data-tip': (t.side === 'buy' ? 'Bought ' : 'Sold ') + tokAmt(t.amount) + (sym ? ' ' + sym : '') + ' at ' + F.price(t.price) + ' each' + (t.paid_with !== 'token' ? ', paid in ' + t.paid_with : '') }, [el('b', { text: F.usd(t.usd) }), el('small', { text: tokAmt(t.amount) + (sym ? ' ' + sym : '') })]),
          walletLink(t.wallet, null),
          el('span', { class: 'tr-dex', text: t.dex ? t.dex.replace(/-/g, ' ') : '' }),
          el('span', { class: 'tr-time', 'data-ts': String(t.ts), 'data-no-abbr': '', text: agoWords(t.ts) }),
          scanLink('tx', t.tx, 'Tx')
        ]));
      });
      data.trades.forEach(function (t) { seen[t.id] = true; });
      first = false;
    }
    function renderSum() {
      var w = data.window;
      sum.textContent = '';
      if (!w.trades) return;
      var mins = Math.max(1, Math.round(w.seconds / 60)), tot = (w.buy_usd + w.sell_usd) || 1;
      sum.appendChild(el('div', { class: 'fs-line' }, [
        el('span', {}, ['Last ' + (mins >= 120 ? Math.round(mins / 60) + ' hours' : mins + (mins === 1 ? ' minute' : ' minutes')) + ': ',
          el('b', { class: 'is-up', text: F.int(w.buys) + (w.buys === 1 ? ' buy' : ' buys') }), ' (' + F.usd(w.buy_usd) + ') against ',
          el('b', { class: 'is-down', text: F.int(w.sells) + (w.sells === 1 ? ' sell' : ' sells') }), ' (' + F.usd(w.sell_usd) + ').']),
        el('span', { class: 'muted' }, ['Net ', el('b', { class: w.net_usd >= 0 ? 'is-up' : 'is-down', text: F.signedUsd(w.net_usd) }), ', ' + F.int(w.wallets) + (w.wallets === 1 ? ' wallet' : ' wallets') + (w.per_min !== null ? ', ' + w.per_min + (w.per_min === 1 ? ' trade a minute.' : ' trades a minute.') : '.')])
      ]));
      sum.appendChild(el('div', { class: 'split-bar', role: 'img', 'aria-label': 'Buy volume against sell volume' }, [
        el('i', { class: 'sb-buy', style: 'width:' + (w.buy_usd / tot * 100).toFixed(1) + '%', 'data-tip': 'Bought: ' + F.usd(w.buy_usd) }),
        el('i', { class: 'sb-sell', style: 'width:' + (w.sell_usd / tot * 100).toFixed(1) + '%', 'data-tip': 'Sold: ' + F.usd(w.sell_usd) })
      ]));
      if (data.thin_hidden) {
        sum.appendChild(el('p', { class: 'small muted', style: 'margin:0', 'data-tip': 'Pools with under $500 of liquidity, often created by bots right after launch, trade at prices far from the real market. Their trades are left out of this list and of the totals.', text: F.int(data.thin_hidden) + ' trades in near-empty pools left out: their prices are not the market\'s.' }));
      }
      if (data.active && data.active.length) {
        var act = el('details', { class: 'fs-active' }, [el('summary', { text: 'Most active wallets in this window (' + data.active.length + ')' })]);
        var ol = el('ol', { class: 'mini-list' });
        data.active.forEach(function (a) {
          ol.appendChild(el('li', {}, [walletLink(a.wallet, null), el('span', { class: 'muted', text: a.trades + (a.trades === 1 ? ' trade' : ' trades') }),
            el('b', { class: a.net_usd >= 0 ? 'is-up' : 'is-down', 'data-tip': 'Bought ' + F.usd(a.buy_usd) + ', sold ' + F.usd(a.sell_usd), text: (a.net_usd >= 0 ? 'net buy ' : 'net sell ') + F.usd(Math.abs(a.net_usd)) })]));
        });
        act.appendChild(ol);
        sum.appendChild(act);
      }
    }
    function setLive(state) {
      if (!pill) return;
      pill.className = 'live-pill' + (state === 'live' ? '' : ' is-' + state);
      pill.lastChild.textContent = state === 'live' ? 'Live' : (state === 'paused' ? 'Paused' : 'Reconnecting');
    }
    function schedule() { clearTimeout(timer); if (!paused) timer = setTimeout(load, delay); }
    function load() {
      if (paused || busy) return;
      if (document.hidden) { schedule(); return; }
      busy = true;
      var want = min;
      api('/api/trades/' + mint + '?min=' + want, { silent: true, timeout: 20000 }).then(function (d) {
        if (want !== min) return;
        data = d; fetched = d.fetched; failing = false; delay = 8000;
        renderSum(); renderList(); setLive('live');
      }).catch(function (e) {
        failing = true; delay = Math.min(60000, delay * 2);
        if (!data) { list.textContent = ''; list.removeAttribute('aria-busy'); list.appendChild(el('li', { class: 'flow-empty', text: e.message })); }
        setLive('error');
      }).then(function () { busy = false; schedule(); });
    }
    $('[data-ft-min]', card).addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      min = +b.getAttribute('data-min'); setPressed(this, 'data-min', min);
      first = true; seen = {}; data = null;
      list.setAttribute('aria-busy', 'true');
      busy = false; load();
    });
    $('[data-ft-side]', card).addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      side = b.getAttribute('data-side'); setPressed(this, 'data-side', side);
      renderList();
    });
    pauseBtn.addEventListener('click', function () {
      paused = !paused;
      pauseBtn.textContent = paused ? 'Resume' : 'Pause';
      pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      setLive(paused ? 'paused' : 'live');
      if (paused) clearTimeout(timer); else load();
    });
    setInterval(function () {
      $$('.tr-time', list).forEach(function (n) { n.textContent = agoWords(+n.getAttribute('data-ts')); });
      if (!fetched) return;
      status.textContent = paused ? 'Paused. Press Resume for live trades.' : (failing ? 'Coingecko is slow, retrying.' : 'Updated ' + agoWords(fetched) + '. New trades every 8 seconds.');
    }, 1000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && !paused) { busy = false; load(); } });
    load();
  }

  function initFlow() {
    $$('[data-flow-holders]').forEach(flowHolders);
    $$('[data-flow-trades]').forEach(flowTrades);
  }

  // ---------- glossary search ----------
  function initGlossary() {
    var q = document.querySelector('[data-gloss-q]');
    if (!q) return;
    var items = document.querySelectorAll('[data-gloss]'), secs = document.querySelectorAll('.gloss-sec'), empty = document.querySelector('[data-gloss-empty]');
    function run() {
      var v = q.value.trim().toLowerCase(), shown = 0;
      Array.prototype.forEach.call(items, function (it) { var ok = !v || it.getAttribute('data-gloss').indexOf(v) !== -1; it.hidden = !ok; if (ok) shown++; });
      Array.prototype.forEach.call(secs, function (sec) { sec.hidden = !sec.querySelector('[data-gloss]:not([hidden])'); });
      if (empty) empty.hidden = shown > 0;
    }
    q.addEventListener('input', run);
  }

  // ---------- waffle reveal ----------
  function initWaffle() {
    var w = $('#waffle');
    if (!w) return;
    if (!REDUCED && 'IntersectionObserver' in window) {
      w.classList.add('will-animate');
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { w.classList.add('is-in'); io.disconnect(); } });
      }, { threshold: 0.3 });
      io.observe(w);
    }
    var data = null;
    try { data = JSON.parse($('#fate-data').textContent); } catch (e) { data = null; }
    if (!data) return;
    var pop = $('#waffle-pop'), panel = $('#fate-panel'), wrap = w.parentNode, current = null;

    function lifeText(t) {
      if (t.alive) return 'Still trading when measured' + (t.vol ? ', ' + W.usd(t.vol) + ' of volume in 24 h' : '');
      if (!t.life) return 'Never traded again after launch';
      return 'Last trade ' + W.dur(t.life) + ' after launch';
    }
    function lifeShort(t) { return t.alive ? (t.vol ? W.usd(t.vol) + ' / 24 h' : 'trading') : (t.life ? W.dur(t.life) : '0 sec'); }
    function tokenLink(t) {
      return el('a', { class: 'fate-tok', href: url('/token/' + t.address) }, [
        avatarEl(t, 32),
        el('span', { class: 't' }, [el('b', { text: t.name }), el('span', { text: (t.symbol ? t.symbol + ', ' : '') + t.lp })]),
        el('span', { class: 'fate-life', text: lifeShort(t) })
      ]);
    }
    var pinned = false;
    function closePop() { pop.hidden = true; pinned = false; pop.classList.remove('is-preview'); if (current) current.classList.remove('is-picked'); current = null; }
    function openPop(b, preview) {
      var t = (data.groups[b.getAttribute('data-g')] || [])[+b.getAttribute('data-j')];
      if (!t) return;
      if (current) current.classList.remove('is-picked');
      current = b; b.classList.add('is-picked');
      pop.textContent = '';
      var x = el('button', { class: 'icon-btn pop-x', type: 'button', 'aria-label': 'Close', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>' });
      x.addEventListener('click', closePop);
      pop.appendChild(x);
      pop.appendChild(el('div', { class: 'pop-head' }, [avatarEl(t, 44), el('div', null, [el('b', { text: t.name }), el('span', { class: 'muted small', text: (t.symbol ? t.symbol + ', ' : '') + t.lp })])]));
      pop.appendChild(el('span', { class: 'chip ' + (t.alive ? 'chip-alive' : 'chip-dead'), text: data.labels[b.getAttribute('data-g')] }));
      pop.appendChild(el('p', { text: lifeText(t) + '.' }));
      pop.appendChild(el('p', { class: 'tiny muted', text: 'Launched ' + F.dateTime(t.created) + (t.grad ? '. Graduated from its bonding curve.' : '.') }));
      pop.appendChild(preview ? el('p', { class: 'tiny muted pop-hint', text: 'Tap or click the square to keep this open.' }) : el('a', { class: 'btn btn-sm', href: url('/token/' + t.address), text: 'Open the token check' }));
      pop.classList.toggle('is-preview', !!preview);
      pop.hidden = false;
      var left = b.offsetLeft + b.offsetWidth / 2 - pop.offsetWidth / 2;
      left = Math.max(0, Math.min(wrap.clientWidth - pop.offsetWidth, left));
      var top = b.offsetTop + b.offsetHeight + 10;
      if (top + pop.offsetHeight > wrap.clientHeight + 120) top = Math.max(0, b.offsetTop - pop.offsetHeight - 10);
      pop.style.left = left + 'px'; pop.style.top = top + 'px';
      if (!preview) x.focus();
    }
    w.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('.wsq') : null;
      if (!b) return;
      if (current === b && pinned) { closePop(); return; }
      openPop(b, false);
      pinned = true;
    });
    if (HOVER) {
      w.addEventListener('mouseover', function (e) {
        var b = e.target.closest ? e.target.closest('.wsq') : null;
        if (b && !pinned && b !== current) openPop(b, true);
      });
      w.addEventListener('mouseleave', function () { if (!pinned) closePop(); });
    }
    document.addEventListener('click', function (e) {
      if (!pop.hidden && !pop.contains(e.target) && !(e.target.closest && e.target.closest('.wsq'))) closePop();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { var c = current; closePop(); if (c) c.focus(); } });

    // Legend rows filter the squares and list the tokens of that group.
    $$('.fate-btn').forEach(function (b) {
      b.addEventListener('click', function () {
        var g = b.getAttribute('data-g'), on = b.getAttribute('aria-pressed') !== 'true';
        $$('.fate-btn').forEach(function (x) { x.setAttribute('aria-pressed', x === b && on ? 'true' : 'false'); });
        closePop();
        w.classList.toggle('filtering', on);
        $$('.wsq', w).forEach(function (q) { q.classList.toggle('on', on && q.getAttribute('data-g') === g); });
        if (!on) { panel.hidden = true; return; }
        var list = data.groups[g] || [];
        panel.textContent = '';
        panel.appendChild(el('p', { class: 'small muted', text: g === 'f6' ? 'The busiest tokens from that day still doing $1,000 a day when measured:' : 'Tokens from this group (a random sample):' }));
        if (!list.length) panel.appendChild(el('p', { class: 'muted', text: 'No token from that day falls in this group.' }));
        list.slice(0, 8).forEach(function (t) { panel.appendChild(tokenLink(t)); });
        panel.hidden = false;
      });
    });
  }

  // ---------- tabs ([data-tabs]) ----------
  function initTabs() {
    $$('[data-tabs]').forEach(function (box) {
      var btns = $$('[data-tab-btn]', box), panels = $$('[data-tab-panel]', box);
      btns.forEach(function (b) {
        b.addEventListener('click', function () {
          var k = b.getAttribute('data-tab-btn');
          btns.forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
          panels.forEach(function (pn) { pn.hidden = pn.getAttribute('data-tab-panel') !== k; });
        });
      });
    });
  }

  // ---------- Ask bubble ----------
  function fmtReply(text) {
    // Escape first, then allow a tiny markdown subset: **bold**, `code`, [label](/path), "- " lists, paragraphs.
    var esc = String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    esc = esc.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/`([^`]+)`/g, '<code>$1</code>');
    // Links only to this site's own pages or a few known sites: a token name cannot slip a link of its own into an answer.
    var LINK_HOSTS = /^(www\.)?(coingecko\.com|geckoterminal\.com|solscan\.io|explorer\.solana\.com)$/;
    esc = esc.replace(/\[([^\]]+)\]\(((?:https:\/\/|\/)[^\s)]*)\)/g, function (m0, label, href) {
      var ext = /^https:/.test(href);
      // A backslash reads as a slash in browsers ("/\evil.io" leaves the site), and so do control characters.
      if (/[\\\u0000-\u001f]/.test(href)) return label;
      if (ext) {
        var u = null;
        try { u = new URL(href); } catch (e) { return label; }
        var own = u.hostname === location.hostname;
        var bot = u.hostname === 't.me' && /^\/aftermintbot(\/|$)/i.test(u.pathname);
        if (u.username || u.password || (!own && !bot && !LINK_HOSTS.test(u.hostname))) return label;
      } else if (!/^\/[A-Za-z0-9]/.test(href)) {
        return label;
      }
      return '<a href="' + href.replace(/"/g, '%22') + '"' + (ext ? ' target="_blank" rel="noopener"' : '') + '>' + label + '</a>';
    });
    var out = [], list = [];
    esc.split(/\n/).forEach(function (line) {
      if (/^\s*[-\u2022]\s+/.test(line) || /^\s*\d+\.\s+/.test(line)) { list.push('<li>' + line.replace(/^\s*([-\u2022]|\d+\.)\s+/, '') + '</li>'); return; }
      if (list.length) { out.push('<ul>' + list.join('') + '</ul>'); list = []; }
      if (line.trim()) out.push('<p>' + line + '</p>');
    });
    if (list.length) out.push('<ul>' + list.join('') + '</ul>');
    return out.join('');
  }
  function initAsk() {
    var root = $('#ask'); if (!root) return;
    var fab = $('[data-ask-open]', root), panel = $('#ask-panel'), log = $('.ask-log', panel), form = $('.ask-form', panel);
    var input = $('#ask-input'), send = $('.ask-send', panel), sugg = $('.ask-suggest', panel);
    var KEY = 'am-ask-v1', busy = false, history = [];
    try { history = JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { history = []; }
    var START = ['How long do Pump.fun tokens last?', 'Which sectors are taking share?', 'Biggest movers today', 'Who holds SOL and are they under water?', 'What is launching right now?'];
    function save() { try { sessionStorage.setItem(KEY, JSON.stringify(history.slice(-20))); } catch (e) { /* private mode */ } }
    function bubble(m) {
      var li = el('li', { class: 'msg ' + (m.role === 'user' ? 'user' : 'bot') });
      li.appendChild(el('span', { class: 'who', text: m.role === 'user' ? 'You' : 'Aftermint' }));
      if (m.role === 'user') li.appendChild(el('p', { text: m.text }));
      else {
        var body = el('div'); body.innerHTML = fmtReply(m.text); li.appendChild(body);
        if (m.links && m.links.length) {
          var lk = el('div', { class: 'msg-links' });
          m.links.forEach(function (l) { lk.appendChild(el('a', { href: l.url, text: l.label })); });
          li.appendChild(lk);
        }
      }
      log.appendChild(li);
      log.scrollTop = log.scrollHeight;
    }
    function suggestions(list) {
      sugg.textContent = '';
      (list || []).forEach(function (q) {
        var b = el('button', { type: 'button', text: q });
        b.addEventListener('click', function () { ask(q); });
        sugg.appendChild(b);
      });
    }
    function render() {
      log.textContent = '';
      if (!history.length) {
        bubble({ role: 'assistant', text: 'Hi. Ask me about Solana launches: how long tokens last, which launchpad does best, survival odds at a given age, or what is moving right now. You can also paste a token or wallet address.' });
        suggestions(START);
      } else {
        history.forEach(bubble);
      }
    }
    // On a phone (narrow, or short in landscape) the panel is a sheet over the page, so Back closes it.
    var asSheet = window.matchMedia ? matchMedia('(max-width: 640px), (max-height: 500px)') : null;
    function openPanel() {
      var was = !panel.hidden;
      panel.hidden = false; fab.setAttribute('aria-expanded', 'true'); document.body.classList.add('ask-open');
      if (!log.children.length) render();
      setTimeout(function () { input.focus(); }, 50);
      if (!was && asSheet && asSheet.matches) sheetOpened('ask', panel, closePanel);
    }
    function closePanel(fromBack) {
      if (panel.hidden) return;
      panel.hidden = true; fab.setAttribute('aria-expanded', 'false'); document.body.classList.remove('ask-open'); fab.focus();
      sheetClosed('ask', fromBack === true);
    }
    function ask(text) {
      text = (text || '').trim();
      if (!text || busy) return;
      busy = true;
      var m = { role: 'user', text: text.slice(0, 1200) };
      history.push(m); bubble(m); save();
      input.value = ''; grow();
      sugg.textContent = '';
      send.setAttribute('aria-busy', 'true'); send.disabled = true;
      var typing = el('li', { class: 'msg bot typing', 'aria-label': 'Aftermint is typing' }, [el('i'), el('i'), el('i')]);
      log.appendChild(typing); log.scrollTop = log.scrollHeight;
      var payload = history.slice(-12).map(function (x) { return { role: x.role, text: x.text }; });
      var ctrl = window.AbortController ? new AbortController() : null;
      var to = setTimeout(function () { if (ctrl) ctrl.abort(); }, 75000);
      fetch(url('/api/agent'), { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json' }, body: JSON.stringify({ messages: payload }), signal: ctrl ? ctrl.signal : undefined })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'The assistant is unavailable right now.'); return j; }); })
        .then(function (j) {
          var a = { role: 'assistant', text: j.reply, links: j.links || [] };
          history.push(a); save(); typing.remove(); bubble(a); suggestions(j.suggestions);
        })
        .catch(function (e) {
          typing.remove();
          bubble({ role: 'assistant', text: e.name === 'AbortError' ? 'That took too long. Try again in a moment.' : (e.message || 'Something failed. Try again.') });
          suggestions(START);
        })
        .finally(function () { clearTimeout(to); busy = false; send.removeAttribute('aria-busy'); send.disabled = false; input.focus(); });
    }
    function grow() { input.style.height = 'auto'; input.style.height = Math.min(120, input.scrollHeight) + 'px'; }
    // The round button sits at the bottom right. While a form or a page's key numbers are in that strip of the screen
    // and under the button, it steps aside, and comes back once they scroll away.
    var avoid = $$('main form, main .figures, main .odds, main .verdict, [data-ask-avoid]');
    if (avoid.length && window.IntersectionObserver) {
      var io = null, BAND = 150;
      var watch = function () {
        if (io) io.disconnect();
        io = new IntersectionObserver(function (entries) {
          var f = fab.getBoundingClientRect();
          entries.forEach(function (en) {
            var r = en.boundingClientRect;
            en.target.__askHit = en.isIntersecting && r.right > f.left - 8 && r.left < f.right + 8;
          });
          root.classList.toggle('ask-away', avoid.some(function (n) { return n.__askHit; }));
        }, { rootMargin: '-' + Math.max(0, window.innerHeight - BAND) + 'px 0px 0px 0px' });
        avoid.forEach(function (n) { io.observe(n); });
      };
      watch();
      var wt = null;
      window.addEventListener('resize', function () { clearTimeout(wt); wt = setTimeout(watch, 200); });
    }
    fab.addEventListener('click', function () { if (panel.hidden) openPanel(); else closePanel(); });
    $('[data-ask-close]', panel).addEventListener('click', function () { closePanel(); });
    $('[data-ask-reset]', panel).addEventListener('click', function () { history = []; save(); log.textContent = ''; render(); input.focus(); });
    form.addEventListener('submit', function (e) { e.preventDefault(); ask(input.value); });
    input.addEventListener('input', grow);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); ask(input.value); } });
    panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePanel(); });
    // Any element with data-ask="question" opens the bubble with that question.
    document.addEventListener('click', function (e) {
      var t = e.target.closest ? e.target.closest('[data-ask]') : null;
      if (!t) return;
      e.preventDefault(); openPanel(); ask(t.getAttribute('data-ask'));
    });
  }

  // ---------- pages ----------
  var pages = {};

  pages.home = function () {
    var data = readData(); if (!data) return;
    var table = lpTable($('#lp-table'), data.ranges.day.rows);
    survivalFigure({
      data: data, chart: '#survival-chart', legend: '#survival-legend', atrisk: '#survival-atrisk',
      coverage: '#survival-coverage', switcher: '[data-range-switch]',
      onRange: function (rk, r) { table.set(r.rows); }
    });
    liveFeed();
  };

  pages.live = function () {
    var cols = { 'new': $('#col-new .live-list'), almost: $('#col-almost .live-list'), graduated: $('#col-graduated .live-list') };
    var status = $('#live-status'), pauseBtn = $('#live-pause'), search = $('#live-search');
    var state = { paused: false, lp: '', q: '', seen: {}, first: true, data: null, fails: 0, timer: null, last: 0 };
    $$('.live-tabs [data-tab]').forEach(function (b) {
      b.addEventListener('click', function () {
        var k = b.getAttribute('data-tab');
        $$('.live-tabs [data-tab]').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
        $$('.live-col').forEach(function (c) { c.classList.toggle('is-active', c.getAttribute('data-col') === k); });
      });
    });
    $$('#lp-filter [data-lp]').forEach(function (b) {
      b.addEventListener('click', function () {
        state.lp = b.getAttribute('data-lp');
        $$('#lp-filter [data-lp]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        draw();
      });
    });
    search.addEventListener('input', function () { state.q = search.value.trim().toLowerCase(); draw(); });
    pauseBtn.addEventListener('click', function () {
      state.paused = !state.paused;
      pauseBtn.setAttribute('aria-pressed', state.paused ? 'true' : 'false');
      $('span', pauseBtn).textContent = state.paused ? 'Resume' : 'Pause';
      if (!state.paused) load(); else setStatus();
    });
    function setStatus(msg) {
      if (msg) { status.textContent = msg; return; }
      var ago = state.last ? Math.round(Date.now() / 1000 - state.last) : null;
      status.textContent = state.paused ? 'Paused. Cards stay as they are.' : (ago === null ? 'Connecting...' : 'Updated ' + ago + 's ago, refreshes every 15s');
    }
    function draw() {
      if (!state.data) return;
      Object.keys(cols).forEach(function (k) {
        var c = state.data.columns[k], list = cols[k];
        if (!c || !list) return;
        var cards = (c.cards || []).filter(function (x) {
          if (state.lp && String(x.lp) !== state.lp) return false;
          if (state.q && (x.name + ' ' + (x.symbol || '')).toLowerCase().indexOf(state.q) === -1) return false;
          return true;
        });
        list.setAttribute('aria-busy', 'false');
        var keepTop = list.scrollTop;
        list.textContent = '';
        if (!cards.length) {
          list.appendChild(el('li', { class: 'live-empty', text: c.error ? 'Coingecko did not answer for this column. Retrying on its own.' : (state.lp || state.q ? 'No cards match this filter right now.' : 'Nothing here right now.') }));
        }
        cards.forEach(function (x) {
          var card = liveCard(x, k, false);
          if (!state.first && !state.seen[k + x.address] && !REDUCED) { card.classList.add('is-new'); setTimeout(function () { card.classList.remove('is-new'); }, 1600); }
          list.appendChild(card);
        });
        if (cards.length) list.appendChild(el('li', { class: 'live-more', text: cards.length + ' tokens. The list refreshes on its own.' }));
        list.scrollTop = keepTop;
        $$('[data-count="' + k + '"]').forEach(function (n) { n.textContent = cards.length ? '(' + cards.length + ')' : ''; });
      });
      Object.keys(cols).forEach(function (k) { ((state.data.columns[k] || {}).cards || []).forEach(function (x) { state.seen[k + x.address] = true; }); });
      state.first = false;
    }
    function schedule(ms) { clearTimeout(state.timer); state.timer = setTimeout(load, ms); }
    function load() {
      if (state.paused) return;
      if (document.hidden) { schedule(5000); return; }
      api('/api/trenches', { silent: !state.first, timeout: 30000 }).then(function (j) {
        state.fails = 0; state.data = j; state.last = j.now || Date.now() / 1000;
        draw(); setStatus(); schedule(15000);
      }).catch(function () {
        state.fails++;
        var wait = Math.min(60, 5 * state.fails);
        setStatus('Coingecko is slow to answer. Retrying in ' + wait + 's.');
        if (!state.data) Object.keys(cols).forEach(function (k) { cols[k].textContent = ''; cols[k].appendChild(el('li', { class: 'live-empty', text: 'Waiting for Coingecko. This retries on its own.' })); });
        schedule(wait * 1000);
      });
    }
    load();
    setInterval(function () { $$('.live-list').forEach(tickAges); if (!state.paused && state.last) setStatus(); }, 1000);
  };

  pages.launchpads = function () {
    var data = readData(); if (!data) return;
    var table = lpTable($('#lp-table'), data.ranges.day.rows);
    survivalFigure({
      data: data, chart: '#survival-chart', legend: '#survival-legend', atrisk: '#survival-atrisk',
      coverage: '#survival-coverage', switcher: '[data-range-switch]',
      onRange: function (rk, r) { table.set(r.rows); }
    });
  };

  pages.launchpad = function () {
    var data = readData(); if (!data) return;
    survivalFigure({
      data: data, chart: '#survival-chart', legend: '#survival-legend', atrisk: '#survival-atrisk',
      coverage: '#survival-coverage', switcher: '[data-range-switch]', range: data.default_range,
      onRange: function (rk, r) {
        var lp = r.lp;
        $$('[data-fig]').forEach(function (n) {
          var k = n.getAttribute('data-fig');
          if (!lp) { n.textContent = k === 'n' ? '0' : 'no launches'; return; }
          if (lp.early) { n.textContent = k === 'n' ? F.int(lp.n) : 'pending'; return; }
          if (k === 'half_life') n.textContent = F.hl(lp);
          else if (k === 'n') n.textContent = F.int(lp.n);
          else if (k === 'born') n.textContent = F.pct(1 - lp.s1m);
          else if (k === 'grad_median') n.textContent = lp.grad_median === null ? 'none graduated' : F.dur(lp.grad_median);
          else n.textContent = F.pct(lp[k]);
        });
        var funnel = $('#funnel');
        if (funnel && lp && lp.early) {
          funnel.textContent = '';
          funnel.appendChild(el('tr', null, [el('td', { colspan: 3, class: 'left muted', text: 'Bonding curve positions come with the final census, three days after this day.' })]));
        } else if (funnel && lp) {
          var steps = [['Launched', lp.n], ['At 25% or more of the curve', lp.p25], ['At 50% or more', lp.p50], ['At 75% or more', lp.p75], ['Graduated', lp.grad]];
          funnel.textContent = '';
          steps.forEach(function (s) {
            var share = lp.n ? s[1] / lp.n : 0;
            var tr = el('tr');
            tr.appendChild(el('td', { class: 'left', text: s[0] }));
            tr.appendChild(el('td', { text: F.int(s[1]) }));
            var bar = el('span', { class: 'bar-cell' }, [el('i', { style: 'width:' + Math.max(2, Math.round(share * 160)) + 'px;background:var(--text)' }), document.createTextNode(F.pct(share))]);
            tr.appendChild(el('td', null, [bar]));
            funnel.appendChild(tr);
          });
        }
        var hm = $('#heatmap'); if (hm) heatmap(hm, r.hours, 'l1h');
        var lbl = $('#range-label'); if (lbl) lbl.textContent = r.label;
      }
    });
    var trend = $('#trend-chart');
    if (trend) {
      var pts = (data.daily || []).filter(function (d) { return d.half_life !== null; }).map(function (d) { return [Date.parse(d.date + 'T00:00:00Z') / 1000, d.half_life / 60]; });
      lineChart(trend, pts, { label: 'Half-life', format: function (v) { return v.toFixed(1) + ' min'; }, xfmt: F.date, tfmt: function (t) { return F.date(t) + ' launches'; }, markers: true, zero: true, empty: 'The daily trend appears once two full launch days are measured.' });
      var trend2 = $('#launch-chart');
      if (trend2) {
        var pts2 = (data.daily || []).map(function (d) { return [Date.parse(d.date + 'T00:00:00Z') / 1000, d.n]; });
        lineChart(trend2, pts2, { label: 'Launches', format: function (v) { return F.int(v); }, xfmt: F.date, tfmt: function (t) { return F.date(t); }, markers: true, zero: true, color: 'var(--s1)', empty: 'The daily trend appears once two full launch days are measured.' });
      }
    }
    cohortExplorer(data.slug);
  };

  function cohortExplorer(slug) {
    var form = $('#cohort-form'); if (!form) return;
    var out = $('#cohort-out'), more = $('#cohort-more'), info = $('#cohort-info');
    var state = { page: 1 };
    function load(reset) {
      if (reset) { state.page = 1; out.textContent = ''; }
      var date = $('#cohort-date').value, status = $('#cohort-status').value;
      more.hidden = true;
      var sk = el('tr', null, [el('td', { colspan: 6 }, [el('div', { class: 'sk sk-line', style: 'width:100%' }), el('div', { class: 'sk sk-line', style: 'width:80%' })])]);
      out.appendChild(sk);
      info.textContent = 'Loading tokens from the census...';
      api('/api/cohort?lp=' + encodeURIComponent(slug) + '&date=' + encodeURIComponent(date) + '&status=' + encodeURIComponent(status) + '&page=' + state.page)
        .then(function (j) {
          sk.remove();
          if (!j.rows.length && state.page === 1) {
            out.appendChild(el('tr', null, [el('td', { colspan: 6, class: 'left muted', text: 'No tokens match this filter on this day.' })]));
          }
          j.rows.forEach(function (t) {
            var tr = el('tr');
            tr.appendChild(el('td', { class: 'left sticky-col' }, [tokenCellEl(t)]));
            tr.appendChild(el('td', { text: new Date(t.created * 1000).toISOString().slice(11, 16) + ' UTC' }));
            tr.appendChild(el('td', { text: F.dur(t.lifespan) }));
            tr.appendChild(el('td', { text: F.usd(t.vol24) }));
            tr.appendChild(el('td', { class: 'left', text: t.theme }));
            var st = el('td', { class: 'left' }, [el('span', { class: 'chip ' + (t.alive ? 'chip-alive' : 'chip-dead'), text: t.alive ? 'Trading' : 'Dead' })]);
            if (t.graduated) { st.appendChild(document.createTextNode(' ')); st.appendChild(el('span', { class: 'chip chip-grad', text: 'Graduated' })); }
            tr.appendChild(st);
            out.appendChild(tr);
          });
          var shown = Math.min(j.total, j.page * j.per_page);
          info.textContent = 'Showing ' + F.int(shown) + ' of ' + F.int(j.total) + ' tokens.';
          more.hidden = shown >= j.total;
        })
        .catch(function (e) { sk.remove(); info.textContent = ''; errorBox(info, e, function () { load(true); }); });
    }
    form.addEventListener('submit', function (e) { e.preventDefault(); load(true); });
    $('#cohort-status').addEventListener('change', function () { load(true); });
    $('#cohort-date').addEventListener('change', function () { load(true); });
    more.addEventListener('click', function () { state.page++; load(false); });
    load(true);
  }

  pages.themes = function () {
    var data = readData(); if (!data) return;
    var tb = $('#theme-rows'), cov = $('#theme-range');
    var state = { range: 'week', key: 's1h' };
    function render() {
      var r = data.ranges[state.range];
      var rows = r.rows.slice().filter(function (x) { return x.n > 0; }).sort(function (a, b) { return b.n - a.n; });
      var maxShare = Math.max.apply(null, rows.map(function (x) { return x.share; }).concat([0.0001]));
      tb.textContent = '';
      rows.forEach(function (t) {
        var tr = el('tr');
        tr.appendChild(el('td', { class: 'left sticky-col', text: t.name }));
        tr.appendChild(el('td', { text: F.int(t.n) }));
        tr.appendChild(el('td', null, [el('span', { class: 'bar-cell' }, [el('i', { style: 'width:' + Math.max(2, Math.round(t.share / maxShare * 120)) + 'px;background:var(--s1)' }), document.createTextNode(F.pct(t.share))])]));
        tr.appendChild(el('td', { text: F.hl(t) }));
        tr.appendChild(el('td', { text: F.pct(t.s5m) }));
        tr.appendChild(el('td', null, [el('span', { class: 'bar-cell' }, [el('i', { style: 'width:' + Math.max(2, Math.round((t.s1h || 0) * 300)) + 'px' }), document.createTextNode(F.pct(t.s1h))])]));
        tr.appendChild(el('td', { text: F.pct(t.s24h) }));
        tr.appendChild(el('td', { text: F.pct(t.grad_rate) }));
        if (t.n < 150) tr.style.opacity = '0.7';
        tb.appendChild(tr);
      });
      if (cov) cov.textContent = r.label + ', ' + F.int(r.all.n) + ' launches.';
    }
    $$('[data-range-switch] [data-range]').forEach(function (b) {
      b.addEventListener('click', function () {
        var key = b.getAttribute('data-range');
        state.range = key;
        $$('[data-range-switch] [data-range]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        tb.style.opacity = '0.5';
        loadRange(data, key).then(function () { if (state.range === key) render(); }).catch(function (e) { toast(e.message); }).then(function () { tb.style.opacity = ''; });
      });
    });
    render();
  };

  pages.daily = function () {
    var dd = readData();
    if (dd && dd.rows && $('#lp-table')) lpTable($('#lp-table'), dd.rows).render();
    var ctx = $('#market-context');
    if (!ctx) return;
    function load() {
      ctx.setAttribute('aria-busy', 'true');
      api('/api/market', { timeout: 20000 }).then(function (j) {
        ctx.textContent = '';
        ctx.setAttribute('aria-busy', 'false');
        var dl = el('dl', { class: 'kv' });
        function row(k, v) { dl.appendChild(el('dt', { text: k })); dl.appendChild(el('dd', { text: v })); }
        if (j.sol) row('SOL price', F.price(j.sol.usd) + ' (' + (j.sol.change24h >= 0 ? '+' : MINUS) + Math.abs(j.sol.change24h).toFixed(1) + '% in 24 h)');
        if (j.meme) row('Solana Meme category market cap', F.usd(j.meme.market_cap) + ' (' + (j.meme.change24h >= 0 ? '+' : MINUS) + Math.abs(j.meme.change24h).toFixed(1) + '% in 24 h)');
        if (j.meme) row('Solana Meme category 24 h volume', F.usd(j.meme.volume24h));
        ctx.appendChild(dl);
        if (j.trending && j.trending.length) {
          ctx.appendChild(el('h3', { text: 'Trending Solana pools right now', style: 'margin:24px 0 8px;font-size:17px' }));
          var ul = el('ul', { class: 'list-plain feed' });
          j.trending.slice(0, 6).forEach(function (p) {
            var li = el('li', null, [tokenCellEl(p), el('span', { class: 'grow' }), el('span', { class: 'age', text: 'launched ' + F.ago(p.created) }), el('span', { class: 'chip ' + (p.change24h >= 0 ? 'chip-plain' : 'chip-plain'), text: (p.change24h >= 0 ? '+' : MINUS) + Math.abs(p.change24h || 0).toFixed(1) + '% 24 h' })]);
            ul.appendChild(li);
          });
          ctx.appendChild(ul);
        }
        ctx.appendChild(el('p', { class: 'tiny muted', style: 'margin-top:8px', text: 'Live values at ' + F.clock(j.fetched) + '. Data provided by Coingecko.' }));
      }).catch(function (e) { ctx.setAttribute('aria-busy', 'false'); errorBox(ctx, e, load); });
    }
    load();
  };

  // Token page ---------------------------------------------------------------
  function steps(holder, list) {
    holder.textContent = '';
    var ul = el('ul', { class: 'loading-steps', 'aria-live': 'polite' });
    var items = list.map(function (s, i) { var li = el('li', { class: i === 0 ? '' : 'wait' }, [el('span', { class: 'ic' }, i === 0 ? [el('span', { class: 'spin' })] : []), document.createTextNode(s)]); ul.appendChild(li); return li; });
    holder.appendChild(ul);
    var cur = 0;
    var timer = setInterval(function () {
      if (cur < items.length - 1) { mark(cur, 'done'); cur++; mark(cur, 'active'); }
    }, 900);
    function mark(i, st) {
      var li = items[i]; var ic = $('.ic', li); ic.textContent = '';
      li.className = st === 'done' ? 'done' : (st === 'fail' ? 'fail' : '');
      if (st === 'active') ic.appendChild(el('span', { class: 'spin' }));
    }
    return {
      done: function () { clearInterval(timer); items.forEach(function (_, i) { mark(i, 'done'); }); },
      fail: function () { clearInterval(timer); mark(cur, 'fail'); }
    };
  }

  pages.token = function () {
    var root = $('#token-root'); if (!root) return;
    var addr = root.getAttribute('data-address');
    var stage = $('#token-stage'), out = $('#token-out');
    function load() {
      out.hidden = true;
      stage.hidden = false; stage.setAttribute('aria-busy', 'true');
      var st = steps($('#token-steps'), ['Reading token data from Coingecko', 'Finding the launch pool and launchpad', 'Checking holders and security flags', 'Comparing with the census curve']);
      api('/api/token/' + addr, { timeout: 60000 }).then(function (t) {
        st.done();
        // Show the result first so charts measure their real width.
        stage.hidden = true; out.hidden = false;
        renderToken(t);
        document.title = (t.symbol || t.name) + ' survival check | Aftermint';
      }).catch(function (e) {
        st.fail(); stage.setAttribute('aria-busy', 'false');
        var box = $('#token-error');
        if (e.status === 404) {
          box.textContent = '';
          box.appendChild(el('div', { class: 'notice', role: 'alert' }, [el('div', null, [
            el('p', { text: e.message }),
            el('p', { style: 'margin-top:10px' }, [el('a', { class: 'btn btn-ghost btn-sm', href: url('/wallet/' + addr), text: 'Open the wallet check' })])
          ])]));
        } else {
          errorBox(box, e, function () { box.textContent = ''; load(); });
        }
      });
    }
    load();
  };

  // Risk read: the score, its band and every point with its reason.
  function renderRisk(r) {
    var box = $('#token-risk'); if (!box || !r) return;
    box.textContent = '';
    box.appendChild(el('div', { class: 'risk-head' }, [
      el('b', { class: 'risk-score', text: String(r.score) }), el('span', { class: 'risk-of', text: 'of 100' }),
      el('span', { class: 'chip ' + (r.score >= 50 ? 'chip-warn' : 'chip-plain'), text: r.label + ' risk' })
    ]));
    box.appendChild(el('div', { class: 'risk-bar', 'aria-hidden': 'true' }, [el('i', { style: 'width:' + Math.max(2, r.score) + '%' })]));
    var ul = el('ul', { class: 'risk-list' });
    r.factors.forEach(function (f) {
      ul.appendChild(el('li', null, [el('span', { class: 'risk-pts' + (f.points ? ' is-on' : ''), text: f.points ? '+' + f.points : '0' }), el('span', null, [el('b', { text: f.label + '. ' }), document.createTextNode(f.why)])]));
    });
    box.appendChild(ul);
    box.appendChild(el('p', { class: 'tiny muted', text: r.note }));
  }

  // Creator: who made it, what they hold, and their other launches Coingecko confirms.
  function loadCreator(addr) {
    var box = $('#token-creator'); if (!box) return;
    api('/api/creator/' + addr, { timeout: 60000, silent: true }).then(function (c) {
      box.setAttribute('aria-busy', 'false'); box.textContent = '';
      if (!c.developer) { box.appendChild(el('p', { class: 'muted', text: c.verdict })); return; }
      box.appendChild(el('p', { class: 'addr-row' }, [el('a', { class: 'mono', href: url('/wallet/' + c.developer), text: c.developer.slice(0, 6) + '...' + c.developer.slice(-6) }), el('button', { class: 'copy-btn', type: 'button', 'data-copy': c.developer, 'data-copy-msg': 'Creator address copied', text: 'Copy' })]));
      box.appendChild(el('p', { text: c.verdict }));
      if (c.created && c.created.length) {
        var ul = el('ul', { class: 'creator-list' });
        c.created.slice(0, 8).forEach(function (x) {
          ul.appendChild(el('li', null, [el('span', { class: 'chip ' + (x.status === 'alive' ? 'chip-alive' : (x.status === 'dead' ? 'chip-dead' : 'chip-plain')), text: x.status === 'alive' ? 'Trading' : (x.status === 'dead' ? 'Dead' : 'Unknown') }), el('a', { href: url('/token/' + x.address), text: (x.symbol ? cashtag(x.symbol) : x.name) }), el('span', { class: 'muted', text: x.launchpad || '' })]));
        });
        box.appendChild(ul);
      }
      if (c.wallet) box.appendChild(el('p', { class: 'tiny muted', text: 'From the creator wallet\'s trading history on Coingecko (' + F.int(c.wallet.analyzed) + ' tokens read). Only tokens whose Coingecko record names this wallet as creator are counted.' }));
    }).catch(function (e) {
      box.setAttribute('aria-busy', 'false'); box.textContent = '';
      box.appendChild(el('p', { class: 'muted', text: 'The creator lookup did not finish: ' + (e.message || 'try again in a minute') + '.' }));
    });
  }

  function renderToken(t) {
    var sym = t.symbol || t.name || '';
    if (sym) {
      $$('[data-flow-sym]').forEach(function (n) { n.textContent = sym; });
      var fl = $('[data-flow]'); if (fl) fl.setAttribute('data-symbol', sym);
    }
    var head = $('#token-head');
    head.textContent = '';
    var chips = el('div', { class: 'chip-row' }, [el('span', { class: 'chip ' + (t.alive ? 'chip-alive' : 'chip-dead'), text: t.alive ? 'Trading' : 'Dead' })]);
    if (t.graduated) chips.appendChild(el('span', { class: 'chip chip-grad', text: 'Graduated' }));
    if (t.launchpad) chips.appendChild(el('a', { class: 'chip chip-plain', href: url('/launchpad/' + t.launchpad.slug), text: t.launchpad.name }));
    if (t.in_census) chips.appendChild(el('span', { class: 'chip chip-plain', text: 'In the census' }));
    head.appendChild(avatarEl(t, 64, 'avatar-lg'));
    head.appendChild(el('div', { class: 't' }, [
      el('h1', { text: t.name + (t.symbol ? ' (' + t.symbol + ')' : '') }),
      el('div', { class: 'addr-row' }, [el('span', { class: 'mono', text: t.address }), el('button', { class: 'copy-btn', type: 'button', 'data-copy': t.address, 'data-copy-msg': 'Address copied', 'aria-label': 'Copy token address', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h8"/></svg>Copy' })]),
      chips
    ]));
    $('#token-verdict').textContent = t.verdict;

    // Four figures that exist for this token: census odds first, then what the token itself has done.
    var odds = $('#token-odds'); odds.textContent = '';
    var cells = [];
    if (t.age !== null) cells.push(['Age', W.dur(t.age), 'clock']);
    cells.push(['Last trade', t.last_trade ? F.ago(t.last_trade).replace(/(\d+)\.\d+/, '$1') : 'none on record', 'pulse']);
    (t.odds || []).forEach(function (o) { if (o.p !== null) cells.push([o.label, W.pct(o.p), 'bars']); });
    if (t.outlived !== null && t.outlived !== undefined) cells.push(['of ' + t.curve_name + ' tokens it has outlived', W.pct(t.outlived), 'trophy']);
    if (t.fdv !== null && t.fdv !== undefined) cells.push(['Market cap', W.usd(t.fdv), 'coin']);
    if (t.holders !== null && t.holders !== undefined) cells.push(['Holders', F.int(t.holders), 'users']);
    cells.slice(0, 4).forEach(function (c) { odds.appendChild(el('div', null, [el('span', { class: 'odds-ic', html: ICONS[c[2]] || '' }), el('b', { text: c[1] }), el('span', { text: c[0] })])); });
    var oddsNote = $('#token-odds-note');
    var hasOdds = (t.odds || []).some(function (o) { return o.p !== null; });
    oddsNote.hidden = !hasOdds;
    $('#token-odds-text').textContent = hasOdds ? 'Of ' + t.curve_name + ' tokens that were still trading this long after launch, the share that kept trading. It comes from the Aftermint census and describes tokens like this one, not a forecast for this token.' : '';

    function marketRows() {
      var kv = $('#token-market'); kv.textContent = '';
      [['Price', t.price !== null ? W.price(t.price) : null], ['FDV', t.fdv !== null ? W.usd(t.fdv) : null], ['Market cap', t.market_cap !== null && t.market_cap !== undefined ? W.usd(t.market_cap) : null],
        ['Price from', t.price_source === 'last trade' ? 'its last trade' : t.price_source === 'migrated' && t.chart_pool_dex ? 'the pool it graduated into (' + dexName(t.chart_pool_dex) + ')' : (t.price_source === 'pool' && t.chart_pool_dex ? 'its busiest pool (' + dexName(t.chart_pool_dex) + ')' : null)],
        ['Pool it graduated into', t.migration ? W.usd(t.migration.reserve) + ' of liquidity now' + (t.migration.drop !== null && t.migration.drop < -0.5 ? ', price ' + F.pct(-t.migration.drop, 2) + ' below the bonding curve' : '') : null],
        ['Liquidity across pools', t.liquidity !== null ? W.usd(t.liquidity) : null], ['24 h volume', t.vol24 !== null ? W.usd(t.vol24) : null],
        ['Holders', t.holders !== null ? F.int(t.holders) : 'not published by Coingecko yet'], ['Launched', t.created ? F.dateTime(t.created) : null],
        ['Bonding curve', t.graduated ? 'Graduated ' + (t.graduated_at ? F.ago(t.graduated_at).replace(/(\d+)\.\d+/, '$1') : '') : (t.graduation_pct !== null ? Math.round(Math.max(0, t.graduation_pct)) + '% filled' : null)]].forEach(function (r) {
        if (r[1] === null) return;
        kv.appendChild(el('dt', { text: r[0] }));
        kv.appendChild(el('dd', r[0] === 'Price from' ? { text: r[1], 'data-tip': 'Coingecko prices this token from another pool that disagrees with where it trades, so the price, FDV and chart come from the pool with the most trading.' } : { text: r[1] }));
      });
    }
    marketRows();

    var flags = $('#token-flags'); flags.textContent = '';
    if (!t.flags.length) flags.appendChild(el('p', { class: 'muted', text: 'Coingecko has no security data for this token yet.' }));
    t.flags.forEach(function (f) {
      flags.appendChild(el('li', { class: 'flag-row' }, [el('span', { class: 'flag-ic ' + (f.ok ? 'ok' : 'warn'), html: f.ok ? ICONS.check : ICONS.alert }), el('span', { class: 'grow', text: f.label }), el('span', { class: 'chip ' + (f.ok ? 'chip-plain' : 'chip-warn'), text: f.value })]));
    });
    if (t.gt_score !== null) flags.appendChild(el('li', { class: 'tiny muted', style: 'padding-top:8px', text: 'GeckoTerminal score: ' + Math.round(t.gt_score) + ' of 100. Coingecko\'s own check of this token\'s pools, trading, age, holders and details; higher is better.' }));
    renderRisk(t.risk);
    loadCreator(t.address);

    // Market cap by default (whole dollars), price per one million tokens as the alternative.
    var pc = $('#token-price'), modeBox = $('#chart-mode'), title = $('#chart-title'), sub = $('#chart-sub');
    var canMc = t.supply && t.supply > 0;
    var curMode = canMc ? 'mc' : 'price';
    function drawChart(mode) {
      curMode = mode;
      var mc = mode === 'mc' && canMc;
      var pts = t.chart.map(function (c) { return [c[0], mc ? c[1] * t.supply : (t.price >= 1 ? c[1] : c[1] * 1e6), c[3] ? 1 : 0]; });
      title.textContent = mc ? 'Value since launch (FDV)' : 'Price since launch';
      sub.textContent = (mc ? 'The price times every token that exists, in dollars.' : (t.price >= 1 ? 'The price of one token, in dollars.' : 'The price of one million tokens, in dollars.'))
        + (t.chart_frame ? ' ' + frameWords(t.chart_frame) + (t.migration ? '.' : (t.chart_pool_dex ? ', from the pool where it trades most (' + dexName(t.chart_pool_dex) + ').' : '.')) : '');
      lineChart(pc, pts, { label: mc ? 'FDV' : (t.price >= 1 ? 'Price' : 'Price per 1M tokens'), format: function (v, axis) { return axis ? W.axis(v) : W.usd(v); }, area: true, zero: true, autoTime: true, color: t.alive ? 'var(--alive)' : 'var(--dead)',
        empty: t.chart.length === 1 ? 'One trade so far, at ' + W.price(t.chart[0][1]) + '. The line starts with the second trade; this chart refreshes every 30 seconds.' : (t.chart_pool ? 'No trades in its pools yet. This chart refreshes every 30 seconds.' : 'Coingecko lists no pool for this token.') });
    }
    if (modeBox) {
      $$('[data-chart-mode]', modeBox).forEach(function (b) {
        b.hidden = b.getAttribute('data-chart-mode') === 'mc' && !canMc;
        if (b.getAttribute('data-chart-mode') === 'mc') b.textContent = 'FDV';
        b.onclick = function () {
          $$('[data-chart-mode]', modeBox).forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
          drawChart(b.getAttribute('data-chart-mode'));
        };
        b.setAttribute('aria-pressed', (b.getAttribute('data-chart-mode') === 'mc') === !!canMc ? 'true' : 'false');
      });
    }
    drawChart(curMode);
    // Live: fresh candles, price and FDV every 30 seconds while the tab is open.
    clearInterval(window.__amTokenChart);
    window.__amTokenChart = setInterval(function () {
      if (document.hidden) return;
      api('/api/candles/' + t.address, { silent: true, timeout: 20000 }).then(function (d) {
        if (d.chart && d.chart.length) t.chart = d.chart;
        ['price', 'fdv', 'market_cap', 'supply', 'vol24', 'chart_pool', 'chart_pool_dex', 'chart_frame', 'price_source', 'migration'].forEach(function (k) { if (d[k] !== null && d[k] !== undefined) t[k] = d[k]; });
        canMc = t.supply && t.supply > 0;
        drawChart(curMode);
        marketRows();
        var f = $('#token-fetched'); if (f) f.textContent = 'Live, updated ' + F.clock(d.fetched) + '.';
      }).catch(function () {});
    }, 30000);
    var hc = $('#token-holders');
    var hh = t.holders_history || [];
    lineChart(hc, hh, { label: 'Holders', format: function (v) { return F.int(v); }, xfmt: F.date, tfmt: F.dateTime, markers: true, zero: true, area: true, autoTime: true, color: 'var(--s1)',
      empty: t.holders === null ? 'Coingecko has not published holder counts for this token yet. New tokens usually appear within an hour; the top holders panel below checks every minute.' : (hh.length === 1 ? 'One reading so far: ' + F.int(hh[0][1]) + ' holders. The chart starts with the second reading.' : 'No holder history yet.') });
    var hsub = $('#holders-sub');
    if (hsub && t.holders_history && t.holders_history.length) {
      var h0 = t.holders_history[0], hN = t.holders_history[t.holders_history.length - 1];
      hsub.textContent = F.int(h0[1]) + ' on ' + F.date(h0[0]) + ', ' + F.int(hN[1]) + ' now. Every few minutes for the last 7 days, daily before that, ending with the live count.';
    }

    var pools = $('#token-pools'); pools.textContent = '';
    t.pools.forEach(function (p) {
      var tr = el('tr');
      tr.appendChild(el('td', { class: 'left', text: p.name }));
      tr.appendChild(el('td', { class: 'left', text: dexName(p.dex) }));
      tr.appendChild(el('td', { text: p.created ? F.dateTime(p.created) : 'not listed' }));
      tr.appendChild(el('td', { text: W.usd(p.reserve) }));
      tr.appendChild(el('td', { text: W.usd(p.vol24) }));
      tr.appendChild(el('td', null, [el('a', { href: 'https://www.geckoterminal.com/solana/pools/' + p.address, target: '_blank', rel: 'noopener', text: 'GeckoTerminal' })]));
      pools.appendChild(tr);
    });

    var emb = $('#token-embed');
    if (emb) {
      var code = '<iframe src="' + location.origin + url('/widget/token/' + t.address) + '" width="360" height="230" style="border:0" loading="lazy" title="Aftermint token survival card"></iframe>';
      emb.setAttribute('data-copy', code);
    }
    var share = $('#token-share');
    if (share) {
      var text = (t.symbol ? cashtag(t.symbol) : t.name) + ': ' + t.verdict + ' Survival check by Aftermint:';
      share.onclick = function () { window.open('https://x.com/intent/post?text=' + encodeURIComponent(text) + '&url=' + encodeURIComponent(location.href), '_blank', 'noopener'); };
    }
    var fetched = $('#token-fetched'); if (fetched) fetched.textContent = 'Fetched ' + F.clock(t.fetched) + '.';
    var img = $('#token-image');
    if (img) {
      var odd = (t.odds || []).filter(function (o) { return o.p !== null; })[0];
      img.setAttribute('data-share-image', JSON.stringify({
        kicker: 'Token survival check', title: t.name + (t.symbol ? ' ($' + t.symbol + ')' : '') + ': ' + t.verdict,
        stats: cells.slice(0, 4).map(function (c) { return [c[1], c[0]]; }),
        line: canMc ? t.chart.map(function (c) { return [c[0], c[1] * t.supply]; }) : t.chart.map(function (c) { return [c[0], c[1]]; }),
        lineLabel: canMc ? 'Market cap since launch' : 'Price since launch', lineColor: t.alive ? 'var(--alive)' : 'var(--dead)',
        file: 'aftermint-' + (t.symbol || 'token').replace(/[^A-Za-z0-9]/g, '').toLowerCase(), url: location.href.split('?')[0]
      }));
    }
  }

  // ---------- Solana wallets: Wallet Standard (Phantom, Solflare, Backpack and the rest), no library ----------
  var B58 = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
  function b58(bytes) {
    var d = [], out = '', i, j, c;
    for (i = 0; i < bytes.length; i++) {
      c = bytes[i];
      for (j = 0; j < d.length; j++) { c += d[j] << 8; d[j] = c % 58; c = (c / 58) | 0; }
      while (c) { d.push(c % 58); c = (c / 58) | 0; }
    }
    for (i = 0; i < bytes.length && bytes[i] === 0; i++) out += '1';
    for (j = d.length - 1; j >= 0; j--) out += B58[d[j]];
    return out;
  }
  function fromB64(str) { var bin = atob(str), u = new Uint8Array(bin.length); for (var i = 0; i < bin.length; i++) u[i] = bin.charCodeAt(i); return u; }
  function shortAddr(a) { return a ? a.slice(0, 4) + '...' + a.slice(-4) : ''; }
  function fmtSol(x) { var t = x >= 0.01 ? x.toFixed(4) : x.toFixed(6); return t.replace(/0+$/, '').replace(/\.$/, ''); }
  // Wallet errors in plain words, with what to do next. Wallets answer with a code and often a vague text
  // ("Unexpected error" is Phantom's catch-all, code -32603); the wallet's own words stay in brackets for support.
  function walletErr(e, prefix) {
    var m = (e && (e.message || (typeof e === 'string' ? e : ''))) || '';
    var code = e && (e.code !== undefined ? e.code : (e.error && e.error.code));
    var said = m ? ' (the wallet said: ' + m + ')' : '';
    if (code === 4001 || /reject|declin|denied|cancel/i.test(m)) return 'Declined in the wallet. Nothing was sent.';
    if (code === -32002 || /already (pending|open)|request.*pending/i.test(m)) return 'Your wallet already has a request open. Finish or close it in the wallet, then try again.';
    if (code === 4100 || /unauthori[sz]ed|not been authori[sz]ed/i.test(m)) return 'The wallet has not connected this site yet. Connect it again, then try again.';
    if (code === 4900 || /disconnected/i.test(m)) return 'The wallet lost its connection to Solana. Check your internet, then try again.';
    if (/blockhash|expired|block height exceeded/i.test(m)) return 'The transaction expired before it was approved. Press the button again for a fresh one. Nothing was sent.';
    if (/insufficient|debit an account|no record of a prior credit|not enough sol/i.test(m)) return 'This wallet needs a little SOL (about 0.00002) to pay the network fee. Add some, then try again. Nothing was sent.';
    if (/too large|too big|size/i.test(m)) return 'The wallet could not fit the transaction. Press the button again; it builds a smaller one. Nothing was sent.' + said;
    if (code === -32603 || code === -32003 || /unexpected|internal error|something went wrong/i.test(m)) return 'Your wallet could not finish this transaction' + said + '. Press the button again: it builds a fresh one. If it keeps failing, update the wallet app or try another wallet.';
    return prefix + ': ' + (m || 'unknown error');
  }

  var AMW = (function () {
    var std = [], listeners = [], state = null;
    try { state = JSON.parse(localStorage.getItem('am-wallet') || 'null'); } catch (e) { state = null; }
    if (state && !isAddress(state.address || '')) state = null;
    function emit(kind) { listeners.forEach(function (f) { try { f(kind, state); } catch (e) {} }); }
    var reg = { register: function () { for (var i = 0; i < arguments.length; i++) { var w = arguments[i]; if (w && std.indexOf(w) < 0) std.push(w); } emit('wallets'); return function () {}; } };
    try {
      window.addEventListener('wallet-standard:register-wallet', function (e) { try { e.detail(reg); } catch (x) {} });
      window.dispatchEvent(new CustomEvent('wallet-standard:app-ready', { detail: reg }));
    } catch (e) {}
    function isSolana(w) { return w && w.features && w.features['standard:connect'] && (w.chains || []).some(function (c) { return String(c).indexOf('solana:') === 0; }); }
    function legacy() {
      var out = [];
      var ph = window.phantom && window.phantom.solana;
      if (ph && ph.isPhantom) out.push({ name: 'Phantom', p: ph });
      if (window.solflare && window.solflare.isSolflare) out.push({ name: 'Solflare', p: window.solflare });
      var bp = window.backpack && (window.backpack.solana || window.backpack);
      if (bp && bp.connect) out.push({ name: 'Backpack', p: bp });
      if (!out.length && window.solana && window.solana.connect) out.push({ name: 'Solana wallet', p: window.solana });
      return out;
    }
    function list() {
      var out = std.filter(isSolana).map(function (w) { return { name: w.name, icon: w.icon, std: w }; });
      legacy().forEach(function (l) {
        if (!out.some(function (o) { return o.name.toLowerCase() === l.name.toLowerCase(); })) out.push({ name: l.name, icon: null, legacy: l.p });
      });
      return out;
    }
    function find(name) { return list().filter(function (w) { return w.name === name; })[0] || null; }
    function save(next) {
      var changed = (next && next.address) !== (state && state.address);
      state = next;
      try { if (next) localStorage.setItem('am-wallet', JSON.stringify(next)); else localStorage.removeItem('am-wallet'); } catch (e) {}
      emit(changed ? 'account' : 'same');
    }
    function accountOf(w, addr) {
      var accs = (w.std && w.std.accounts) || [];
      return accs.filter(function (a) { return !addr || a.address === addr; })[0] || null;
    }
    function connect(w, silent) {
      if (w.std) {
        var had = accountOf(w);
        if (had && silent) return Promise.resolve(had.address);
        return Promise.resolve(w.std.features['standard:connect'].connect(silent ? { silent: true } : undefined)).then(function (r) {
          var a = (r && r.accounts && r.accounts[0]) || accountOf(w);
          if (!a) throw new Error(silent ? 'not connected yet' : 'The wallet did not share an account.');
          save({ name: w.name, address: a.address });
          return a.address;
        });
      }
      return Promise.resolve(w.legacy.connect(silent ? { onlyIfTrusted: true } : undefined)).then(function (r) {
        var pk = (r && r.publicKey) || w.legacy.publicKey, a = pk && pk.toString ? pk.toString() : '';
        if (!isAddress(a)) throw new Error('The wallet did not share an account.');
        save({ name: w.name, address: a });
        return a;
      });
    }
    function disconnect() {
      var w = state && find(state.name);
      try {
        if (w && w.std && w.std.features['standard:disconnect']) w.std.features['standard:disconnect'].disconnect();
        else if (w && w.legacy && w.legacy.disconnect) w.legacy.disconnect();
      } catch (e) {}
      save(null);
    }
    // Signs and sends a serialized transaction built by the server. Resolves with the base58 signature.
    function signAndSend(bytes) {
      if (!state) return Promise.reject(new Error('Connect a wallet first.'));
      var w = find(state.name);
      if (!w) return Promise.reject(new Error(state.name + ' is not available in this browser. Connect a wallet again.'));
      return connect(w, true).catch(function () { return connect(w, false); }).then(function (addr) {
        if (addr !== state.address) throw new Error('The wallet switched accounts. Scan again for this account.');
        if (w.std && w.std.features['solana:signAndSendTransaction']) {
          return w.std.features['solana:signAndSendTransaction'].signAndSendTransaction({ account: accountOf(w, addr), chain: 'solana:mainnet', transaction: bytes, options: { preflightCommitment: 'confirmed' } })
            .then(function (out) { var o = Array.isArray(out) ? out[0] : out; return b58(o.signature); });
        }
        if (w.legacy && w.legacy.request) {
          // Older injected providers take the message bytes (after the one empty signature slot) in base58.
          return w.legacy.request({ method: 'signAndSendTransaction', params: { message: b58(bytes.slice(65)) } }).then(function (r) { return r.signature; });
        }
        throw new Error('This wallet cannot sign from a web page. Open the Blink link instead.');
      });
    }
    return { list: list, connect: connect, disconnect: disconnect, signAndSend: signAndSend, state: function () { return state; }, on: function (f) { listeners.push(f); } };
  })();

  // Wallet buttons for a box: one per detected wallet, or install and open-in-wallet links.
  function walletChoices(box, onDone) {
    var holder = el('div', { class: 'wallet-buttons' }), note = el('p', { class: 'small muted wallet-note' });
    box.appendChild(holder); box.appendChild(note);
    function draw() {
      holder.textContent = '';
      var ws = AMW.list();
      if (ws.length) {
        ws.forEach(function (w) {
          var b = el('button', { class: 'btn wallet-choice', type: 'button' }, [el('span', { class: 'spin', 'aria-hidden': 'true' }), w.icon ? el('img', { src: w.icon, alt: '', width: '20', height: '20' }) : null, document.createTextNode(w.name)]);
          b.addEventListener('click', function () {
            b.setAttribute('aria-busy', 'true'); b.disabled = true;
            AMW.connect(w, false).then(function (a) {
              toast('Connected ' + shortAddr(a));
              if (onDone) onDone(a);
            }).catch(function (e) { toast(walletErr(e, 'Could not connect')); }).then(function () { b.removeAttribute('aria-busy'); b.disabled = false; });
          });
          holder.appendChild(b);
        });
        note.textContent = 'Connecting shares only your public address. Aftermint asks for a signature only when you press Reclaim, and your wallet shows the transaction first.';
      } else if (/iPhone|iPad|iPod|Android/i.test(navigator.userAgent)) {
        var here = location.href, ref = location.origin;
        holder.appendChild(el('a', { class: 'btn', href: 'https://phantom.app/ul/browse/' + encodeURIComponent(here) + '?ref=' + encodeURIComponent(ref), text: 'Open in Phantom' }));
        holder.appendChild(el('a', { class: 'btn btn-ghost', href: 'https://solflare.com/ul/v1/browse/' + encodeURIComponent(here) + '?ref=' + encodeURIComponent(ref), text: 'Open in Solflare' }));
        note.textContent = 'On a phone, wallets connect inside their own browser. These buttons reopen this page there.';
      } else {
        holder.appendChild(el('a', { class: 'btn btn-ghost', href: 'https://phantom.app/download', target: '_blank', rel: 'noopener', text: 'Get Phantom' }));
        holder.appendChild(el('a', { class: 'btn btn-ghost', href: 'https://solflare.com/download', target: '_blank', rel: 'noopener', text: 'Get Solflare' }));
        note.textContent = 'No Solana wallet found in this browser. Install one, then reload this page.';
      }
    }
    draw();
    AMW.on(function (kind) { if (kind === 'wallets' && holder.isConnected) draw(); });
    setTimeout(function () { if (holder.isConnected) draw(); }, 900);
  }

  // Header: Connect button and its small panel, on every page.
  function initWalletButton() {
    var btn = $('[data-wallet-open]'), pop = $('#wallet-pop');
    if (!btn || !pop) return;
    function label() {
      var st = AMW.state();
      $('[data-wallet-label]', btn).textContent = st ? shortAddr(st.address) : 'Wallet';
      btn.classList.toggle('is-connected', !!st);
      btn.setAttribute('aria-label', st ? 'Wallet ' + shortAddr(st.address) + ': open the wallet menu' : 'Connect a Solana wallet');
    }
    function render() {
      pop.textContent = '';
      var st = AMW.state();
      if (st) {
        pop.appendChild(el('p', { class: 'wp-h', text: 'Connected with ' + st.name }));
        pop.appendChild(el('p', { class: 'wp-addr mono', text: st.address }));
        pop.appendChild(el('div', { class: 'wp-links' }, [
          el('a', { class: 'btn btn-sm', href: url('/reclaim'), text: 'Reclaim SOL' }),
          el('a', { class: 'btn btn-ghost btn-sm', href: url('/wallet/' + st.address), text: 'My wallet report' }),
          el('button', { class: 'btn btn-ghost btn-sm', type: 'button', 'data-copy': st.address, 'data-copy-msg': 'Address copied', text: 'Copy address' }),
          el('button', { class: 'btn btn-ghost btn-sm', type: 'button', text: 'Disconnect', onclick: function () { AMW.disconnect(); close(); toast('Wallet disconnected'); } })
        ]));
      } else {
        pop.appendChild(el('p', { class: 'wp-h', text: 'Connect a Solana wallet' }));
        walletChoices(pop, function () { render(); });
      }
    }
    function open() { render(); pop.hidden = false; btn.setAttribute('aria-expanded', 'true'); var f = $('button, a', pop); if (f) f.focus(); }
    function close() { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); }
    btn.addEventListener('click', function (e) { e.stopPropagation(); if (pop.hidden) open(); else close(); });
    document.addEventListener('click', function (e) { if (!pop.hidden && !pop.contains(e.target) && !btn.contains(e.target)) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { close(); btn.focus(); } });
    AMW.on(function (kind) { label(); if (kind === 'account' && !pop.hidden) render(); });
    label();
  }

  // Reclaim page: scan the connected wallet, build the transaction on the server, sign it in the wallet.
  pages.reclaim = function () {
    var box = $('#rc-state'); if (!box) return;
    var shown = null;
    function draw() {
      var st = AMW.state();
      shown = st ? st.address : null;
      box.textContent = '';
      if (!st) {
        box.appendChild(el('p', { class: 'rc-lead', text: 'Connect the wallet you want to clean up.' }));
        walletChoices(box);
        var f = el('form', { class: 'search-form rc-paste' });
        // The hint sits above the field, so a phone never cuts it off the way a long placeholder was.
        box.appendChild(el('p', { class: 'small muted rc-or', text: 'Or paste any address to see what it has locked. Read-only: nothing is signed.' }));
        var inp = el('input', { class: 'input', id: 'rc-q', type: 'text', autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', placeholder: 'Solana address', minlength: '32', maxlength: '44', required: true });
        f.appendChild(el('label', { class: 'sr-only', for: 'rc-q', text: 'Solana address to check, read-only' }));
        f.appendChild(inp);
        f.appendChild(el('button', { class: 'btn btn-ghost', type: 'submit', text: 'Check' }));
        f.addEventListener('submit', function (e) {
          e.preventDefault();
          var a = inp.value.trim();
          if (!isAddress(a)) { toast('That is not a valid Solana address.'); return; }
          var old = $('.rc-res', box); if (old) old.remove();
          var res = el('div', { class: 'rc-res', 'aria-busy': 'true' });
          box.appendChild(res);
          scan(a, res, false, false);
        });
        box.appendChild(f);
        return;
      }
      box.appendChild(el('div', { class: 'rc-acct' }, [
        el('span', { class: 'chip chip-plain', text: st.name }),
        el('span', { class: 'mono', text: shortAddr(st.address) }),
        el('button', { class: 'btn btn-ghost btn-sm', type: 'button', text: 'Use another wallet', onclick: function () { AMW.disconnect(); } })
      ]));
      box.appendChild(el('div', { class: 'rc-done', 'aria-live': 'polite' }));
      var res = el('div', { class: 'rc-res', 'aria-busy': 'true' });
      box.appendChild(res);
      scan(st.address, res, true, false);
    }
    function loading(res) {
      res.setAttribute('aria-busy', 'true'); res.textContent = '';
      res.appendChild(el('p', { class: 'muted' }, [el('span', { class: 'spin', 'aria-hidden': 'true' }), ' Reading token accounts from Solana...']));
    }
    function scan(addr, res, canSign, fresh) {
      loading(res);
      api('/api/reclaim/' + addr + (fresh ? '?fresh=1' : ''), { timeout: 30000 }).then(function (d) {
        res.setAttribute('aria-busy', 'false'); res.textContent = '';
        if (!d.accounts) {
          res.appendChild(el('p', { class: 'rc-big' }, [el('b', { text: 'Nothing to reclaim.' })]));
          res.appendChild(el('p', { class: 'muted', text: 'This wallet has no empty token accounts. Every account it owns still holds tokens.' }));
          // Testers with a fresh wallet still get to see what Reclaim would ask them to sign.
          res.appendChild(el('p', { class: 'small muted' }, [document.createTextNode('Want to see what a Reclaim transaction contains? '),
            el('a', { href: url('/api/reclaim/preview/' + addr), target: '_blank', rel: 'noopener', text: 'Open an example, decoded and checked' }),
            document.createTextNode(', or '), el('a', { href: 'https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe', target: '_blank', rel: 'noopener', text: 'one confirmed on Solana' }), document.createTextNode('.')]));
          return;
        }
        res.appendChild(el('p', { class: 'rc-big' }, [el('b', { text: fmtSol(d.sol) + ' SOL' }), document.createTextNode(' locked in ' + F.int(d.accounts) + ' empty token account' + (d.accounts === 1 ? '' : 's') + '.')]));
        if (d.in_census) res.appendChild(el('p', { class: 'small muted', text: F.int(d.in_census) + ' of them held launchpad tokens that are in the Aftermint census.' }));
        if (canSign) {
          var btn = el('button', { class: 'btn rc-go', type: 'button' }, [el('span', { class: 'spin', 'aria-hidden': 'true' }), document.createTextNode('Reclaim ' + fmtSol(d.next_batch_sol) + ' SOL' + (d.batches > 1 ? ' from the first ' + d.next_batch + ' accounts' : ''))]);
          var log = el('p', { class: 'rc-log small', 'aria-live': 'polite' });
          res.appendChild(btn); res.appendChild(log);
          if (d.batches > 1) res.appendChild(el('p', { class: 'small muted', text: 'One transaction closes up to ' + (d.per_tx || 12) + ' accounts, so your wallet has room for its own safety checks. Press it ' + d.batches + ' times to close all ' + F.int(d.accounts) + '.' }));
          btn.addEventListener('click', function () { go(addr, btn, log, res); });
        } else {
          res.appendChild(el('p', { class: 'small muted', text: 'This is a read-only check. Connect this wallet above to reclaim it.' }));
        }
        var ul = el('ul', { class: 'rc-list' });
        d.list.forEach(function (x) {
          ul.appendChild(el('li', null, [
            el('span', { class: 'mono', text: shortAddr(x.account) }),
            el('span', { class: 'rc-what', text: x.symbol ? cashtag(x.symbol) + (x.launchpad ? ', ' + x.launchpad : '') : 'mint ' + shortAddr(x.mint) + (x.program === 'token-2022' ? ', Token-2022' : '') }),
            el('b', { text: fmtSol(x.sol) + ' SOL' })
          ]));
        });
        res.appendChild(el('details', { class: 'acc rc-acc' }, [el('summary', { text: 'See the accounts' + (d.accounts > d.list.length ? ' (first ' + d.list.length + ' of ' + F.int(d.accounts) + ')' : ' (' + d.accounts + ')') }), el('div', { class: 'acc-body' }, [ul])]));
      }).catch(function (e) {
        res.setAttribute('aria-busy', 'false'); res.textContent = '';
        errorBox(res, e, function () { scan(addr, res, canSign, fresh); });
      });
    }
    function confirmSig(sig, n) {
      return api('/api/solana/status?sig=' + encodeURIComponent(sig), { silent: true, timeout: 15000 }).then(function (r) { return r.status; }, function () { return 'pending'; }).then(function (status) {
        if (status === 'confirmed' || status === 'finalized' || status === 'failed') return status;
        if (n >= 30) return 'unknown';
        return new Promise(function (r) { setTimeout(r, 2000); }).then(function () { return confirmSig(sig, n + 1); });
      });
    }
    function go(addr, btn, log, res) {
      btn.disabled = true; btn.setAttribute('aria-busy', 'true');
      log.textContent = 'Building the transaction and simulating it on Solana...';
      var info = null;
      fetch(url('/api/actions/reclaim'), { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json' }, body: JSON.stringify({ account: addr }) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || 'Could not build the transaction.'); return j; }); })
        .then(function (j) {
          info = j;
          log.textContent = j.message + ' Approve it in your wallet.';
          return AMW.signAndSend(fromB64(j.transaction));
        })
        .then(function (sig) {
          var link = el('a', { href: 'https://solscan.io/tx/' + sig, target: '_blank', rel: 'noopener', text: 'View the transaction' });
          log.textContent = ''; log.appendChild(document.createTextNode('Sent. Waiting for Solana to confirm... ')); log.appendChild(link);
          return confirmSig(sig, 0).then(function (status) {
            var done = $('.rc-done', box);
            if (status === 'failed') throw new Error('The transaction failed on Solana. Only the network fee was spent.');
            var msg = status === 'unknown'
              ? 'Sent, but Solana has not confirmed it yet. Check the transaction link.'
              : 'Done: ' + info.closes + ' account' + (info.closes === 1 ? '' : 's') + ' closed, ' + fmtSol(info.sol) + ' SOL back in your wallet.';
            if (done) { done.textContent = ''; done.appendChild(el('p', { class: 'rc-ok' }, [el('b', { text: msg + ' ' }), el('a', { href: 'https://solscan.io/tx/' + sig, target: '_blank', rel: 'noopener', text: 'Transaction' })])); }
            toast(status === 'unknown' ? 'Sent, still confirming' : 'Reclaimed ' + fmtSol(info.sol) + ' SOL');
            setTimeout(function () { scan(addr, res, true, true); }, 1500);
          });
        })
        .catch(function (e) { log.textContent = walletErr(e, 'Not sent'); btn.disabled = false; btn.removeAttribute('aria-busy'); });
    }
    draw();
    AMW.on(function (kind, st) { if ((st ? st.address : null) !== shown) draw(); });
  };

  // Blink page: our Solana Action drawn as a card. The button asks the Action for a transaction (POST {account}),
  // the visitor's wallet signs and sends it, and the page waits for Solana to confirm.
  pages.blink = function () {
    var card = $('#blink-card'); if (!card) return;
    var log = $('#blink-log', card), done = $('#blink-done', card), walletBox = $('#blink-wallet', card);
    function status(sig, n) {
      return api('/api/solana/status?sig=' + encodeURIComponent(sig), { silent: true, timeout: 15000 }).then(function (r) { return r.status; }, function () { return 'pending'; }).then(function (s) {
        if (s === 'confirmed' || s === 'finalized' || s === 'failed') return s;
        if (n >= 30) return 'unknown';
        return new Promise(function (r) { setTimeout(r, 2000); }).then(function () { return status(sig, n + 1); });
      });
    }
    function run(btn) {
      var st = AMW.state();
      if (!st) {
        walletBox.textContent = ''; walletBox.hidden = false;
        walletBox.appendChild(el('p', { class: 'small', text: 'Connect the wallet that should sign:' }));
        walletChoices(walletBox, function () { walletBox.hidden = true; run(btn); });
        return;
      }
      btn.disabled = true; btn.setAttribute('aria-busy', 'true'); done.textContent = '';
      log.textContent = 'Building the transaction for ' + shortAddr(st.address) + ' and simulating it on Solana...';
      var info = null;
      fetch(btn.getAttribute('data-blink-href'), { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json' }, body: JSON.stringify({ account: st.address }) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || 'Could not build the transaction.'); return j; }); })
        .then(function (j) { info = j; log.textContent = j.message + ' Approve it in your wallet.'; return AMW.signAndSend(fromB64(j.transaction)); })
        .then(function (sig) {
          log.textContent = ''; log.appendChild(document.createTextNode('Sent. Waiting for Solana to confirm... '));
          log.appendChild(el('a', { href: 'https://solscan.io/tx/' + sig, target: '_blank', rel: 'noopener', text: 'View the transaction' }));
          return status(sig, 0).then(function (s) {
            if (s === 'failed') throw new Error('The transaction failed on Solana. Only the network fee was spent.');
            var msg = s === 'unknown' ? 'Sent, but Solana has not confirmed it yet. Check the transaction link.' : 'Done: ' + info.closes + ' account' + (info.closes === 1 ? '' : 's') + ' closed, ' + fmtSol(info.sol) + ' SOL back in your wallet.';
            done.textContent = '';
            done.appendChild(el('p', { class: 'rc-ok' }, [el('b', { text: msg + ' ' }), el('a', { href: 'https://solscan.io/tx/' + sig, target: '_blank', rel: 'noopener', text: 'Transaction' })]));
            log.textContent = '';
            toast(s === 'unknown' ? 'Sent, still confirming' : 'Done');
          });
        })
        .catch(function (e) { log.textContent = walletErr(e, 'Not sent'); })
        .then(function () { btn.disabled = false; btn.removeAttribute('aria-busy'); });
    }
    $$('[data-blink-href]', card).forEach(function (b) { b.addEventListener('click', function () { run(b); }); });
  };

  // Telegram bot emulator on /alerts: the bot's real screens, run in the page. A button edits its own message,
  // as in Telegram; typed text adds a message, like a chat.
  pages.alerts = function () {
    var box = $('[data-tgemu]'); if (!box) return;
    var chat = $('#tg-chat', box), form = $('#tg-form', box), inp = $('#tg-q', box);
    function fill(msg, d) {
      msg.textContent = '';
      var txt = el('div', { class: 'tg-text' });
      if (d.banner) txt.appendChild(el('img', { class: 'tg-banner', src: d.banner, alt: 'Aftermint on Telegram: will this Solana token last?', width: '1280', height: '640', decoding: 'async' }));
      txt.insertAdjacentHTML('beforeend', d.html);
      $$('a', txt).forEach(function (a) { a.target = '_blank'; a.rel = 'noopener'; });
      msg.appendChild(txt);
      if (d.keyboard && d.keyboard.length) {
        var kb = el('div', { class: 'tg-kb' });
        d.keyboard.forEach(function (row) {
          var r = el('div', { class: 'tg-row' });
          row.forEach(function (b) {
            if (b.url) { r.appendChild(el('a', { class: 'tg-btn tg-url', href: b.url, target: '_blank', rel: 'noopener', text: b.text })); return; }
            r.appendChild(el('button', { class: 'tg-btn', type: 'button', text: b.text, onclick: function () { press(msg, b.data); } }));
          });
          kb.appendChild(r);
        });
        msg.appendChild(kb);
      }
    }
    function busy(msg, on) {
      msg.classList.toggle('is-loading', on);
      msg.setAttribute('aria-busy', on ? 'true' : 'false');
      $$('button', msg).forEach(function (b) { b.disabled = on; });
    }
    function press(msg, data) {
      busy(msg, true);
      api('/api/bot?d=' + encodeURIComponent(data), { timeout: 120000 }).then(function (d) {
        busy(msg, false);
        if (d.toast) toast(d.toast);
        if (d.keep) return;
        fill(msg, d);
        chat.scrollTop = Math.max(0, msg.offsetTop - chat.offsetTop - 8);
      }).catch(function (e) { busy(msg, false); toast(e.message || 'The bot did not answer. Try again.'); });
    }
    function add(cls) {
      var m = el('div', { class: 'tg-msg ' + cls });
      chat.appendChild(m);
      while (chat.children.length > 14) chat.removeChild(chat.firstChild);
      return m;
    }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = inp.value.trim();
      if (!q) { inp.focus(); return; }
      inp.value = '';
      add('tg-me').appendChild(el('div', { class: 'tg-text', text: q }));
      var msg = add('tg-bot');
      msg.appendChild(el('div', { class: 'tg-text', text: '\u23f3 Reading live data from Coingecko...' }));
      busy(msg, true);
      chat.scrollTop = chat.scrollHeight;
      api('/api/bot?q=' + encodeURIComponent(q), { timeout: 120000 }).then(function (d) {
        busy(msg, false);
        if (d.toast) toast(d.toast);
        fill(msg, d);
        chat.scrollTop = Math.max(0, msg.offsetTop - chat.offsetTop - 8);
      }).catch(function (err) {
        busy(msg, false);
        msg.textContent = '';
        msg.appendChild(el('div', { class: 'tg-text', text: err.message || 'The bot did not answer. Try again.' }));
      });
    });
    var first = $('.tg-msg', chat);
    api('/api/bot?d=m', { timeout: 60000, silent: true }).then(function (d) { busy(first, false); fill(first, d); }).catch(function () {
      busy(first, false);
      first.textContent = '';
      first.appendChild(el('div', { class: 'tg-text', text: 'The bot did not answer. Reload the page to try again.' }));
    });
  };

  // Survivor holders: built on first visit of a day, so it loads after the page.
  pages.survivors = function () {
    var root = $('#sv-root'); if (!root) return;
    var stage = $('#sv-stage'), out = $('#sv-out');
    var st = steps($('#sv-steps'), ['Finding the survivors in the census', 'Reading the top 25 holders of 60 survivors from Coingecko', 'Removing pools and program accounts', 'Counting wallets that repeat']);
    api('/api/survivor-holders', { timeout: 90000 }).then(function (d) {
      st.done(); stage.hidden = true; out.hidden = false;
      var figs = $('#sv-figs'); figs.textContent = '';
      [[F.int(d.survivors), 'of ' + F.int(d.launched) + ' launches still traded at day 3'], [F.int(d.checked), 'survivors read, the busiest by volume'], [F.int(d.programs_dropped || 0), 'pool and program accounts removed'], [F.int(d.repeat_wallets || 0), 'wallets among the top holders of two or more']].forEach(function (f) {
        figs.appendChild(el('div', null, [el('b', { class: 'num', text: f[0] }), el('span', { text: f[1] })]));
      });
      var tb = $('#sv-rows'); tb.textContent = '';
      if (!d.wallets.length) { tb.appendChild(el('tr', null, [el('td', { colspan: '4', class: 'left muted', text: 'No wallet appears among the top holders of more than one survivor.' })])); return; }
      d.wallets.forEach(function (w) {
        var toks = el('span', { class: 'sv-toks' });
        w.tokens.slice(0, 6).forEach(function (t) { toks.appendChild(el('a', { class: 'chip chip-plain', href: url('/token/' + t.address), text: t.symbol ? cashtag(t.symbol) : (t.name || shortAddr(t.address)) })); });
        if (w.tokens.length > 6) toks.appendChild(el('span', { class: 'muted small', text: '+' + (w.tokens.length - 6) }));
        tb.appendChild(el('tr', null, [
          el('td', { class: 'left' }, [el('a', { class: 'mono', href: url('/wallet/' + w.address), text: w.address.slice(0, 5) + '...' + w.address.slice(-5) }), w.label ? el('span', { class: 'chip chip-plain', style: 'margin-left:6px', text: w.label }) : null]),
          el('td', { text: String(w.count) }),
          el('td', { class: 'left' }, [toks]),
          el('td', { text: F.usd(w.value) })
        ]));
      });
    }).catch(function (e) { st.fail(); errorBox($('#sv-error'), e, function () { location.reload(); }); });
  };

  // Wallet page --------------------------------------------------------------
  pages.wallet = function () {
    var root = $('#wallet-root'); if (!root) return;
    var addr = root.getAttribute('data-address');
    var connectBox = $('#wallet-connect');
    if (connectBox) setupConnect(connectBox);
    if (addr) loadWallet(addr);
  };

  function setupConnect(box) {
    var holder = $('#wallet-buttons'), note = $('#wallet-note');
    holder.textContent = '';
    if (note) note.remove();
    var st = AMW.state();
    if (st) holder.appendChild(el('a', { class: 'btn', href: url('/wallet/' + st.address), text: 'Check my wallet ' + shortAddr(st.address) }));
    walletChoices(holder, function (a) { progStart(); location.href = url('/wallet/' + a); });
  }

  function loadWallet(addr) {
    var stage = $('#wallet-stage'), out = $('#wallet-out'), errBox = $('#wallet-error');
    stage.hidden = false; out.hidden = true; errBox.textContent = '';
    var st = steps($('#wallet-steps'), ['Reading trading PnL from Coingecko', 'Reading current balances', 'Checking the last trade of every token', 'Counting token accounts on Solana', 'Writing the summary']);
    stage.setAttribute('aria-busy', 'true');
    api('/api/wallet/' + addr, { timeout: 90000 }).then(function (w) {
      st.done(); stage.setAttribute('aria-busy', 'false'); stage.hidden = true; out.hidden = false; renderWallet(w);
    }).catch(function (e) {
      st.fail(); stage.setAttribute('aria-busy', 'false');
      if (e.status === 404) {
        errBox.appendChild(el('div', { class: 'notice', role: 'alert' }, [el('div', null, [el('p', { text: e.message }), el('p', { style: 'margin-top:10px' }, [el('a', { class: 'btn btn-ghost btn-sm', href: url('/token/' + addr), text: 'Check it as a token instead' })])])]));
      } else {
        errorBox(errBox, e, function () { loadWallet(addr); });
      }
    });
  }

  function renderWallet(w) {
    var known = w.alive + w.dead;
    $('#w-headline').textContent = known
      ? F.pct(w.dead / known, 0) + ' of the tokens this wallet traded are dead.'
      : 'This wallet has no tradable token history beyond SOL and stablecoins.';
    var sub = [];
    if (known) sub.push(F.int(w.dead) + ' of ' + F.int(known) + ' tokens have not traded in 24 hours.');
    if (w.baseline_alive_rate !== null && known) sub.push('Across the census, ' + F.pct(w.baseline_alive_rate) + ' of launchpad tokens still trade three days after launch; ' + F.pct(w.alive_rate) + ' of this wallet\'s picks still trade today.');
    $('#w-sub').textContent = sub.join(' ');

    var figs = $('#w-figs'); figs.textContent = '';
    [[F.signedUsd(w.pnl_dead), 'PnL on tokens that are now dead'], [F.signedUsd(w.pnl_alive), 'PnL on tokens still trading'], [F.usd(w.stuck_value), 'held in dead or illiquid tokens (' + F.int(w.stuck_count) + ')'], (w.rpc && !w.rpc.error) ? [w.rpc.empty_sol.toFixed(4) + ' SOL', 'rent you can reclaim now from ' + F.int(w.rpc.empty) + ' empty token accounts'] : [F.int(w.tokens.length), 'tokens analyzed (Solana RPC busy, rent count on refresh)']].forEach(function (f) {
      figs.appendChild(el('div', null, [el('b', { text: f[0] }), el('span', { text: f[1] })]));
    });

    var rpc = $('#w-rpc'); rpc.textContent = '';
    if (w.rpc && w.rpc.error) rpc.appendChild(el('p', { class: 'muted', text: w.rpc.error }));
    else if (w.rpc) {
      rpc.appendChild(el('p', { text: 'This wallet owns ' + F.int(w.rpc.accounts) + ' token accounts on Solana. ' + F.int(w.rpc.empty) + ' are empty and can be closed today for ' + w.rpc.empty_sol.toFixed(4) + ' SOL of rent. Another ' + F.int(w.rpc.dead) + ' hold tokens that have stopped trading; burning those and closing the accounts would free about ' + w.rpc.dead_sol.toFixed(4) + ' SOL more.' }));
      if (w.rpc.empty) {
        // One transaction closes Solana::MAX_CLOSE accounts: the server counts the transactions, and the page carries
        // the same limit for results cached before it did.
        var perTx = w.rpc.per_tx || parseInt(($('#wallet-root') || document.body).getAttribute('data-per-tx'), 10) || 12;
        var txs = w.rpc.batches || Math.ceil(w.rpc.empty / perTx);
        rpc.appendChild(el('p', { style: 'margin-top:12px' }, [el('a', { class: 'btn', href: url('/reclaim'), text: 'Reclaim ' + w.rpc.empty_sol.toFixed(4) + ' SOL ' + (txs > 1 ? 'in ' + F.int(txs) + ' transactions' : 'in one transaction') })]));
        if (txs > 1) rpc.appendChild(el('p', { class: 'small muted', style: 'margin-top:8px', text: 'One transaction closes up to ' + perTx + ' accounts, so your wallet keeps room for its own safety checks.' }));
      }
      rpc.appendChild(el('p', { class: 'tiny muted', style: 'margin-top:8px', text: 'Read directly from Solana with getTokenAccountsByOwner (Token and Token-2022 programs). Reclaim closes the empty ones in transactions you sign in your own wallet; Aftermint never moves funds on its own.' }));
    }

    var lps = $('#w-lps'); lps.textContent = '';
    if (w.launchpads.length) {
      var inCensus = w.launchpads.reduce(function (a, x) { return a + x.n; }, 0);
      lps.appendChild(document.createTextNode(F.int(inCensus) + (inCensus === 1 ? ' of these tokens is' : ' of these tokens are') + ' in the Aftermint census: ' + w.launchpads.map(function (x) { return x.name + ' ' + x.n; }).join(', ') + '.'));
    }

    var tb = $('#w-rows'); tb.textContent = '';
    var filter = $('#w-filter') ? $('#w-filter').value : 'all';
    var list = w.tokens.filter(function (t) { return filter === 'all' || t.status === filter; });
    var limit = w._limit || 50;
    var more = $('#w-more');
    if (more) {
      more.hidden = list.length <= limit;
      more.textContent = 'Show ' + Math.min(50, list.length - limit) + ' more';
      more.onclick = function () { w._limit = limit + 50; renderWallet(w); };
    }
    list.slice(0, limit).forEach(function (t) {
      var tr = el('tr');
      tr.appendChild(el('td', { class: 'left sticky-col' }, [tokenCellEl(t)]));
      var st = el('td', { class: 'left' }, [el('span', { class: 'chip ' + (t.status === 'alive' ? 'chip-alive' : (t.status === 'dead' ? 'chip-dead' : 'chip-plain')), text: t.status === 'alive' ? 'Trading' : (t.status === 'dead' ? 'Dead' : 'Unknown') })]);
      tr.appendChild(st);
      // PnL comes before the last trade, so the money is on screen on a phone without swiping.
      tr.appendChild(el('td', { text: F.signedUsd((t.realized || 0) + (t.unrealized || 0)) }));
      tr.appendChild(el('td', { text: t.last_trade ? F.ago(t.last_trade) : 'none on record' }));
      tr.appendChild(el('td', { text: F.usd(t.bought) }));
      tr.appendChild(el('td', { text: t.buys + ' / ' + t.sells }));
      tr.appendChild(el('td', { class: 'left', text: t.launchpad || '' }));
      tb.appendChild(tr);
    });
    var f = $('#w-filter');
    if (f && !f._wired) { f._wired = true; f.addEventListener('change', function () { w._limit = 50; renderWallet(w); }); }
    $('#w-count').textContent = 'Analyzed ' + F.int(w.analyzed) + ' of ' + F.int(w.traded) + ' tokens traded (Coingecko returns up to 300). SOL, USDC and USDT are left out.';

    var share = $('#w-share');
    if (share && known) {
      var text = F.pct(w.dead / known, 0) + ' of the Solana tokens I traded are dead. ' + F.int(w.dead) + ' of ' + F.int(known) + '. Check your own graveyard:';
      share.onclick = function () { window.open('https://x.com/intent/post?text=' + encodeURIComponent(text) + '&url=' + encodeURIComponent(location.origin + url('/wallet')), '_blank', 'noopener'); };
    }
  }

  // Embed builder ------------------------------------------------------------
  pages.embed = function () {
    var form = $('#embed-form'); if (!form) return;
    var frame = $('#embed-frame'), code = $('#embed-code'), copy = $('#embed-copy');
    var HEIGHT = { curve: 380, chart: 300, launchpad: 250, token: 230, census: 250, season: 250, sectors: 300, heatmap: 330, stablecoins: 280, treasury: 300, statement: 230 };
    function update() {
      var type = $('#embed-type').value, theme = $('#embed-theme').value, lp = $('#embed-lp').value, tok = $('#embed-token').value.trim();
      var metric = $('#embed-metric').value, range = $('#embed-range').value;
      $('#embed-lp-field').hidden = type !== 'launchpad' && type !== 'curve';
      $('#embed-range-field').hidden = type !== 'curve';
      $('#embed-token-field').hidden = type !== 'token' && type !== 'chart';
      $('#embed-metric-field').hidden = type !== 'chart';
      // "All launchpads" only makes sense for the curve.
      var allOpt = $('#embed-lp option[value="all"]');
      if (allOpt) allOpt.hidden = type !== 'curve';
      if (type === 'launchpad' && lp === 'all') { $('#embed-lp').value = 'pump-fun'; lp = 'pump-fun'; }
      var needsToken = type === 'token' || type === 'chart';
      if (needsToken && !isAddress(tok)) { code.textContent = 'Paste a token address to get the code.'; copy.setAttribute('data-copy', ''); return; }
      var path = type === 'curve' ? '/widget/curve/' + lp + '?range=' + range
        : type === 'chart' ? '/widget/chart/' + tok + '?metric=' + metric
        : type === 'launchpad' ? '/widget/launchpad/' + lp
        : type === 'token' ? '/widget/token/' + tok
        : ['season', 'sectors', 'heatmap', 'stablecoins', 'treasury', 'statement'].indexOf(type) > -1 ? '/widget/' + type
        : '/widget/census/all';
      var src = location.origin + url(path) + (path.indexOf('?') > -1 ? '&' : '?') + 'theme=' + theme;
      var h = HEIGHT[type] || 260;
      var snippet = '<iframe src="' + src + '" width="380" height="' + h + '" style="border:0;max-width:100%" loading="lazy" title="Aftermint live embed"></iframe>';
      code.textContent = snippet;
      copy.setAttribute('data-copy', snippet);
      frame.setAttribute('height', h);
      if (frame.getAttribute('src') !== src) {
        frame.parentNode.classList.add('is-loading');
        frame.onload = function () { frame.parentNode.classList.remove('is-loading'); };
        frame.setAttribute('src', src);
      }
    }
    form.addEventListener('change', update);
    form.addEventListener('input', function (e) { if (e.target.id === 'embed-token') update(); });
    form.addEventListener('submit', function (e) { e.preventDefault(); update(); });
    update();
  };

  // ---------- boot ----------
  function initNavDrops() {
    var drops = $$('[data-nav-drop]');
    if (!drops.length) return;
    drops.forEach(function (d) {
      d.addEventListener('toggle', function () { if (d.open) drops.forEach(function (o) { if (o !== d) o.open = false; }); });
    });
    document.addEventListener('click', function (e) { drops.forEach(function (d) { if (d.open && !d.contains(e.target)) d.open = false; }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') drops.forEach(function (d) { if (d.open) { d.open = false; $('summary', d).focus(); } }); });
  }

  // ---------- screener ----------
  pages.screener = function () {
    var data = readData(); if (!data) return;
    var rows = data.rows, body = $('#scr-body'), count = $('#scr-count'), state = { key: 'mcap', dir: -1 };
    var f = { q: $('#scr-q'), sector: $('#scr-sector'), mcap: $('#scr-mcap'), beat: $('#scr-beat'), float: $('#scr-float'), near: $('#scr-near'), perps: $('#scr-perps') };
    function pct(v, d) { if (v === null || v === undefined) return '-'; var x = v * 100; var t = Math.abs(x) < 10 && d ? Math.abs(x).toFixed(1) : Math.round(Math.abs(x)); return (x > 0.0001 ? '+' : x < -0.0001 ? '-' : '') + t + '%'; }
    function plain(v) { return v === null || v === undefined ? '-' : Math.round(v * 100) + '%'; }
    function tone(v) { return v === null || v === undefined || Math.abs(v) < 0.0005 ? '' : (v > 0 ? 'is-up' : 'is-down'); }
    function filtered() {
      var q = f.q.value.trim().toLowerCase(), sec = f.sector.value, min = parseFloat(f.mcap.value) || 0;
      return rows.filter(function (r) {
        if (q && (r.symbol + ' ' + r.name).toLowerCase().indexOf(q) < 0) return false;
        if (sec && r.sector !== sec) return false;
        if (r.mcap < min) return false;
        if (f.beat.checked && !(r.vs_sol30 > 0)) return false;
        if (f.float.checked && !(r.float !== null && r.float < 0.5)) return false;
        if (f.near.checked && !(r.ath !== null && r.ath > -0.5)) return false;
        if (f.perps.checked && !r.oi) return false;
        return true;
      });
    }
    function render() {
      var list = filtered().sort(function (a, b) {
        var x = a[state.key], y = b[state.key];
        if (x === null || x === undefined) return 1;
        if (y === null || y === undefined) return -1;
        if (typeof x === 'string') return x.localeCompare(y) * state.dir;
        return (x - y) * state.dir;
      });
      body.textContent = '';
      var frag = document.createDocumentFragment();
      list.slice(0, 400).forEach(function (r) {
        var tr = el('tr');
        var a = el('a', { class: 'tok-cell', href: url('/coin/' + encodeURIComponent(r.id)) }, [avatarEl(r, 24), el('span', null, [el('b', { text: r.symbol }), el('small', { text: r.name })])]);
        tr.appendChild(el('td', { class: 'left sticky-col' }, [a]));
        tr.appendChild(el('td', { class: 'left small' }, [el('span', { class: 'key key-sq', style: 'background:' + r.color }), document.createTextNode(' ' + r.sector)]));
        tr.appendChild(el('td', { text: F.usd(r.price) }));
        ['ch24', 'ch7', 'ch30', 'vs_sol30'].forEach(function (k) { tr.appendChild(el('td', { class: tone(r[k]), text: pct(r[k], k === 'ch24') })); });
        tr.appendChild(el('td', { text: F.usd(r.mcap) }));
        tr.appendChild(el('td', { text: plain(r.float) }));
        tr.appendChild(el('td', { text: r.turnover === null ? '-' : (r.turnover * 100).toFixed(r.turnover < 0.1 ? 1 : 0) + '%' }));
        tr.appendChild(el('td', { class: tone(r.ath), text: pct(r.ath) }));
        tr.appendChild(el('td', { text: r.beta === null ? '-' : r.beta.toFixed(2) }));
        tr.appendChild(el('td', { text: plain(r.top10) }));
        tr.appendChild(el('td', { text: r.oi ? F.usd(r.oi) : '-' }));
        frag.appendChild(tr);
      });
      body.appendChild(frag);
      if (!list.length) body.appendChild(el('tr', null, [el('td', { colspan: 14, class: 'left muted', text: 'No token matches these filters. Loosen one of them.' })]));
      count.textContent = list.length + ' of ' + rows.length + ' tokens';
      $$('#scr-table thead th').forEach(function (th) {
        var b = $('button', th); if (!b) return;
        if (b.getAttribute('data-sort') === state.key) th.setAttribute('aria-sort', state.dir < 0 ? 'descending' : 'ascending'); else th.removeAttribute('aria-sort');
      });
    }
    $$('#scr-table thead button[data-sort]').forEach(function (b) {
      b.addEventListener('click', function () { var k = b.getAttribute('data-sort'); if (state.key === k) state.dir = -state.dir; else { state.key = k; state.dir = (k === 'symbol' || k === 'sector') ? 1 : -1; } render(); });
    });
    Object.keys(f).forEach(function (k) { f[k].addEventListener(f[k].type === 'checkbox' || f[k].tagName === 'SELECT' ? 'change' : 'input', render); });
    $('#scr-reset').addEventListener('click', function () { f.q.value = ''; f.sector.value = ''; f.mcap.value = '0'; ['beat', 'float', 'near', 'perps'].forEach(function (k) { f[k].checked = false; }); render(); });
    $('#scr-csv').addEventListener('click', function () {
      var cols = ['symbol', 'name', 'id', 'sector', 'price', 'ch24', 'ch7', 'ch30', 'vs_sol30', 'mcap', 'fdv', 'vol', 'float', 'turnover', 'ath', 'beta', 'top10', 'oi'];
      var lines = [cols.join(',')];
      filtered().forEach(function (r) { lines.push(cols.map(function (c) { var v = r[c]; if (v === null || v === undefined) return ''; v = String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join(',')); });
      lines.push('');
      lines.push('"Data provided by Coingecko, analysis by Aftermint"');
      var a = el('a', { href: URL.createObjectURL(new Blob([lines.join('\n')], { type: 'text/csv' })), download: 'aftermint-solana-screener.csv' });
      document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
      toast('CSV saved.');
    });
    render();
  };

  // ---------- token picker (compare and watchlist) ----------
  function pickId(input, listId) {
    var v = input.value.trim(); if (!v) return null;
    var opts = $$('#' + listId + ' option');
    for (var i = 0; i < opts.length; i++) { if (opts[i].value === v) return opts[i].getAttribute('data-id'); }
    var low = v.toLowerCase();
    for (var j = 0; j < opts.length; j++) { if (opts[j].value.toLowerCase().indexOf(low) === 0) return opts[j].getAttribute('data-id'); }
    return null;
  }
  pages.compare = function () {
    var form = $('#cmp-form'); if (!form) return;
    var input = $('#cmp-add'), ids = $('#cmp-ids');
    function go(list) { location.href = url('/compare') + '?ids=' + encodeURIComponent(list.join(',')); }
    function current() { return ids.value ? ids.value.split(',').filter(Boolean) : []; }
    input.addEventListener('change', function () {
      var id = pickId(input, 'cmp-list'); if (!id) return;
      var list = current(); if (list.indexOf(id) < 0 && list.length < 4) list.push(id);
      input.disabled = true; go(list);
    });
    $$('[data-cmp-remove]').forEach(function (b) { b.addEventListener('click', function () { go(current().filter(function (x) { return x !== b.getAttribute('data-cmp-remove'); })); }); });
  };

  // ---------- watchlist ----------
  pages.watchlist = function () {
    var data = readData(); if (!data) return;
    var KEY = 'am-watchlist', grid = $('#wl-grid'), input = $('#wl-add'), note = $('#wl-note');
    function load() { try { var v = JSON.parse(localStorage.getItem(KEY) || 'null'); return Array.isArray(v) ? v : null; } catch (e) { return null; } }
    function save(list) { try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {} }
    var list = load() || ['solana', 'jupiter-exchange-solana', 'bonk'];
    function pct(v) { if (v === null || v === undefined) return 'pending'; var x = Math.round(v * 100); return (x > 0 ? '+' : x < 0 ? '-' : '') + Math.abs(x) + '%'; }
    function tone(v) { return v === null || v === undefined || Math.abs(v) < 0.005 ? '' : (v > 0 ? 'is-up' : 'is-down'); }
    function spark(series) {
      if (!series || series.length < 2) return null;
      var w = 220, h = 44, vals = series.map(function (p) { return p[1]; }), lo = Math.min.apply(null, vals), hi = Math.max.apply(null, vals) || 1, d = '';
      series.forEach(function (p, i) { var x = i / (series.length - 1) * w, y = h - 2 - (p[1] - lo) / ((hi - lo) || 1) * (h - 4); d += (i ? 'L' : 'M') + x.toFixed(1) + ' ' + y.toFixed(1); });
      var up = vals[vals.length - 1] >= vals[0];
      return '<svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none" class="wl-spark" aria-hidden="true"><path d="' + d + '" fill="none" stroke="' + (up ? 'var(--alive)' : 'var(--danger)') + '" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>';
    }
    function insight(c) {
      var vs = c.ch30 !== null && data.sol30 !== null && c.id !== 'solana' ? (1 + c.ch30) / (1 + data.sol30) - 1 : null;
      var parts = [];
      if (vs !== null) parts.push(vs >= 0 ? 'Beat SOL by ' + pct(vs).replace('+', '') + ' over 30 days' : 'Lagged SOL by ' + pct(-vs).replace('+', '') + ' over 30 days');
      if (c.ath_chg !== null && c.ath_chg < -0.5) parts.push('needs ' + pct(1 / (1 + c.ath_chg) - 1) + ' to reach its high again');
      else if (c.ath_chg !== null && c.ath_chg > -0.1) parts.push('within 10% of its all-time high');
      return parts.length ? parts.join('; ') + '.' : '';
    }
    function card(id) {
      var box = el('article', { class: 'wl-card is-loading', 'data-id': id }, [el('div', { class: 'sk sk-line', style: 'width:60%' }), el('div', { class: 'sk sk-line', style: 'width:40%' }), el('div', { class: 'sk', style: 'height:44px;margin-top:8px' })]);
      api('/api/coin/' + encodeURIComponent(id), { silent: true, timeout: 30000 }).then(function (c) {
        box.classList.remove('is-loading'); box.textContent = '';
        var head = el('a', { class: 'tok-cell', href: url('/coin/' + encodeURIComponent(id)) }, [avatarEl({ image: c.image, name: c.name, symbol: c.symbol }, 32), el('span', null, [el('b', { text: c.symbol }), el('small', { text: c.name })])]);
        var rm = el('button', { class: 'icon-btn wl-x', type: 'button', 'aria-label': 'Remove ' + c.symbol, html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>' });
        rm.addEventListener('click', function () { list = list.filter(function (x) { return x !== id; }); save(list); box.remove(); status(); });
        box.appendChild(el('div', { class: 'wl-head' }, [head, rm]));
        box.appendChild(el('div', { class: 'wl-price' }, [el('b', { class: 'num', text: F.usd(c.price) }), el('span', { class: tone(c.ch24), text: pct(c.ch24) + ' 24 h' })]));
        var sp = spark(c.price_series); if (sp) box.appendChild(el('div', { class: 'wl-sp', html: sp }));
        box.appendChild(el('dl', { class: 'wl-kv' }, [el('dt', { text: '30 days' }), el('dd', { class: tone(c.ch30), text: pct(c.ch30) }), el('dt', { text: 'From high' }), el('dd', { class: tone(c.ath_chg), text: pct(c.ath_chg) }), el('dt', { text: 'Market cap' }), el('dd', { text: F.usd(c.mcap) })]));
        var ins = insight(c); if (ins) box.appendChild(el('p', { class: 'wl-ins', text: ins }));
      }).catch(function () { box.classList.remove('is-loading'); box.textContent = ''; box.appendChild(el('p', { class: 'muted small', text: 'Could not load ' + id + ' right now. It retries when you reload.' })); });
      return box;
    }
    function status() { note.textContent = list.length ? list.length + ' token' + (list.length > 1 ? 's' : '') + ' on your list.' : 'Your list is empty. Add a token above.'; }
    function renderAll() { grid.textContent = ''; list.forEach(function (id) { grid.appendChild(card(id)); }); status(); }
    function add() {
      var id = pickId(input, 'wl-list');
      if (!id) { toast('Pick a token from the list.'); return; }
      if (list.indexOf(id) >= 0) { toast('Already on your list.'); input.value = ''; return; }
      list.unshift(id); save(list); grid.insertBefore(card(id), grid.firstChild); input.value = ''; status();
    }
    $('#wl-add-btn').addEventListener('click', add);
    input.addEventListener('change', function () { if (pickId(input, 'wl-list')) add(); });
    renderAll();
  };

  // ---------- homepage ----------
  pages.hub = function () {
    liveFeed();
  };

  // ---------- treasury break-even slider ----------
  pages.treasuries = function () {
    var box = $('[data-be]'); if (!box) return;
    var max = parseFloat(box.getAttribute('data-max')), today = parseFloat(box.getAttribute('data-price'));
    var input = $('#be-price', box), rowsBox = $('.be-rows', box), rows = $$('.be-row', box);
    var outP = $('[data-be-price]', box), outS = $('[data-be-summary]', box), presets = $$('[data-be-set]', box);
    function pos(v) { return Math.max(0, Math.min(100, v / max * 100)); }
    function money(v) { return '$' + (v >= 100 ? Math.round(v).toLocaleString('en-US') : v.toFixed(2)); }
    function set(price, fromPreset) {
      rowsBox.style.setProperty('--px', pos(price) + '%');
      var under = 0, solUnder = 0;
      rows.forEach(function (r) {
        var avg = parseFloat(r.getAttribute('data-avg')), hold = parseFloat(r.getAttribute('data-hold')), u = price < avg;
        var gap = $('.be-gap', r), dot = $('.be-dot', r), need = $('[data-be-need]', r);
        gap.style.left = Math.min(pos(avg), pos(price)) + '%'; gap.style.width = Math.abs(pos(avg) - pos(price)) + '%';
        gap.className = 'be-gap ' + (u ? 'neg' : 'pos'); dot.className = 'be-dot ' + (u ? 'neg' : 'pos');
        need.textContent = u ? 'needs +' + Math.round((avg / price - 1) * 100) + '%' : 'cushion ' + Math.round((1 - avg / price) * 100) + '%';
        if (u) { under++; solUnder += hold; }
      });
      outP.textContent = money(price) + (Math.abs(price - today) < 0.5 ? ' (today)' : ' (' + (price > today ? '+' : '-') + Math.round(Math.abs(price / today - 1) * 100) + '% from today)');
      outS.textContent = under + ' of ' + rows.length + ' companies under water, holding ' + (solUnder / 1e6).toFixed(2) + 'M SOL';
      if (!fromPreset) presets.forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
    }
    input.addEventListener('input', function () { set(parseFloat(input.value)); });
    presets.forEach(function (b) {
      b.addEventListener('click', function () {
        var v = parseFloat(b.getAttribute('data-be-set'));
        input.value = Math.round(v);
        presets.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        set(v, true);
      });
    });
    set(today, true);
  };

  // ---------- wide tables: a fade at the right edge and a line that says the table scrolls ----------
  // Tables can be drawn later by a page (wallet, pools, trades), so new ones are picked up as they appear.
  var CUE_SEL = '.table-wrap, .at-risk, .corr-box, [data-scroll-cue]';
  var CUE_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M4 12h15M14 7l5 5-5 5"/></svg>';
  function cueBox(box) {
    if (box.__cue) return;
    box.__cue = true;
    var hint = null, moved = false;
    var touch = window.matchMedia && matchMedia('(pointer: coarse)').matches;
    function update() {
      var can = box.scrollWidth > box.clientWidth + 2;
      var end = box.scrollLeft + box.clientWidth >= box.scrollWidth - 2;
      box.classList.toggle('cue-more', can && !end);
      if (can && !hint && box.classList.contains('table-wrap')) {
        hint = el('p', { class: 'cue-hint' }, [touch ? 'Swipe the table for more columns' : 'Scroll the table sideways for more columns']);
        hint.insertAdjacentHTML('beforeend', CUE_ICON);
        box.parentNode.insertBefore(hint, box);
      }
      if (hint) hint.hidden = !can || moved;
    }
    box.addEventListener('scroll', function () { if (box.scrollLeft > 8) moved = true; update(); }, { passive: true });
    if (window.ResizeObserver) new ResizeObserver(update).observe(box);
    else window.addEventListener('resize', update);
    update();
  }
  function initScrollCues() {
    $$(CUE_SEL).forEach(cueBox);
    if (!window.MutationObserver) return;
    var queued = false;
    new MutationObserver(function () {
      if (queued) return;
      queued = true;
      requestAnimationFrame(function () {
        queued = false;
        $$(CUE_SEL).forEach(function (b) { if (b.__cue) { b.dispatchEvent(new Event('scroll')); } else cueBox(b); });
      });
    }).observe(document.getElementById('main') || document.body, { childList: true, subtree: true });
  }

  function boot() {
    initShell();
    // Scroll each date picker so the selected day is in view (they scroll sideways on phones).
    $$('.range-picker').forEach(function (picker) {
      var sel = $('[aria-pressed="true"], [aria-current="page"]', picker);
      if (sel && picker.scrollWidth > picker.clientWidth) picker.scrollLeft = Math.max(0, sel.offsetLeft - picker.offsetLeft - picker.clientWidth / 2 + sel.offsetWidth / 2);
    });
    initAvatars();
    initShareImages();
    initBubbles();
    initAbbr();
    initGlossary();
    initThreads();
    initWalletButton();
    initQuickSearch();
    initFlow();
    initTerms();
    initTabs();
    initWaffle();
    try { initAsk(); } catch (e) { if (window.console) console.error(e); }
    initNavDrops();
    var page = document.body.getAttribute('data-page');
    if (pages[page]) {
      try { pages[page](); } catch (e) { if (window.console) console.error(e); }
    }
    try { initScrollCues(); } catch (e) { if (window.console) console.error(e); }
    // Keep the census moving on hosts without a scheduler. The server runs at most one small step per 15 minutes.
    // Where a scheduler runs the collector (the page says so), there is nothing to start, so no request is sent.
    var sched = document.querySelector('meta[name="am-scheduler"]');
    if (!sched) setTimeout(function () { api('/api/tick', { silent: true, timeout: 120000 }).catch(function () {}); }, 4000);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
