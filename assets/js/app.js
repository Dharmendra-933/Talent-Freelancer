/* Talent Freelancer – UI interactions & 3D effects (no dependencies) */
(function () {
  'use strict';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(pointer: fine)').matches;

  // Mobile nav
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.querySelector('.main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Scroll chat to newest message
  var chat = document.getElementById('chat-body');
  if (chat) chat.scrollTop = chat.scrollHeight;

  // Ctrl/Cmd + Enter sends chat
  var chatForm = document.querySelector('.chat-form');
  if (chatForm) {
    chatForm.querySelector('textarea').addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) chatForm.submit();
    });
  }

  // Scroll reveal
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en, i) {
        if (en.isIntersecting) {
          var el = en.target;
          setTimeout(function () { el.classList.add('in'); }, (i % 6) * 70);
          io.unobserve(el);
        }
      });
    }, { threshold: 0.12 });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  // Animated counters
  var counters = document.querySelectorAll('[data-count]');
  counters.forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduceMotion || target === 0) { el.textContent = target.toLocaleString(); return; }
    var start = null, dur = 1600;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * eased).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  });

  // ===== LinkedIn-style repeatable entries (experience / education) =====
  var monthFmt = function (v) {
    if (!/^\d{4}-\d{2}$/.test(v)) return '';
    var m = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][parseInt(v.slice(5), 10) - 1];
    return m + ' ' + v.slice(0, 4);
  };
  function refreshSummary(entry) {
    var val = function (k) { var el = entry.querySelector('[data-in="' + k + '"]'); return el ? (el.type === 'checkbox' ? el.checked : el.value.trim()) : ''; };
    var set = function (k, t) { var el = entry.querySelector('[data-sum="' + k + '"]'); if (el) el.textContent = t; };
    if (entry.getAttribute('data-kind') === 'exp') {
      set('title', val('title') || 'New experience');
      set('sub', [val('company'), val('type')].filter(Boolean).join(' · '));
      var from = monthFmt(val('start')), to = val('current') ? 'Present' : monthFmt(val('end'));
      set('dates', from || to ? (from + ' – ' + to) : '');
    } else {
      set('institution', val('institution') || 'New education');
      set('sub', [val('degree'), val('field')].filter(Boolean).join(', '));
      var a = val('start_year'), b = val('end_year');
      set('years', a && b ? a + ' – ' + b : (a || b));
    }
  }
  function wireEntry(entry, repeater) {
    entry.addEventListener('input', function () { refreshSummary(entry); });
    entry.addEventListener('change', function (e) {
      if (e.target.matches('[data-in="current"]')) {
        var end = entry.querySelector('[data-in="end"]');
        if (end) { end.disabled = e.target.checked; if (e.target.checked) end.value = ''; }
      }
      refreshSummary(entry);
    });
    entry.querySelectorAll('[data-edit]').forEach(function (b) {
      b.addEventListener('click', function () { entry.classList.add('editing'); var f = entry.querySelector('.entry-edit input'); if (f) f.focus(); });
    });
    entry.querySelectorAll('[data-done]').forEach(function (b) {
      b.addEventListener('click', function () { refreshSummary(entry); entry.classList.remove('editing'); });
    });
    entry.querySelectorAll('[data-remove]').forEach(function (b) {
      b.addEventListener('click', function () {
        if (!confirm('Delete this entry? (It will be removed when you save your profile.)')) return;
        entry.classList.add('removing');
        setTimeout(function () { entry.remove(); toggleEmpty(repeater); }, 250);
      });
    });
    refreshSummary(entry);
  }
  function toggleEmpty(repeater) {
    var empty = repeater.querySelector('[data-empty]');
    if (empty) empty.hidden = repeater.querySelectorAll('[data-list] [data-entry]').length > 0;
  }
  var entryCounter = 0;
  document.querySelectorAll('[data-repeater]').forEach(function (rep) {
    rep.querySelectorAll('[data-list] [data-entry]').forEach(function (en) { wireEntry(en, rep); });
    rep.querySelector('[data-add]').addEventListener('click', function () {
      var tpl = rep.querySelector('template[data-template]');
      var html = tpl.innerHTML.replace(/__i__/g, 'n' + (++entryCounter) + Date.now());
      var wrap = document.createElement('div');
      wrap.innerHTML = html.trim();
      var en = wrap.firstChild;
      rep.querySelector('[data-list]').appendChild(en);
      wireEntry(en, rep);
      toggleEmpty(rep);
      en.scrollIntoView({ behavior: 'smooth', block: 'center' });
      var first = en.querySelector('.entry-edit input');
      if (first) setTimeout(function () { first.focus(); }, 300);
    });
  });

  // Show / hide password
  document.querySelectorAll('[data-toggle-pass]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = document.getElementById(b.getAttribute('data-toggle-pass'));
      inp.type = inp.type === 'password' ? 'text' : 'password';
      b.classList.toggle('on', inp.type === 'text');
      inp.focus();
    });
  });
  // Login button loading state
  var lf = document.getElementById('login-form');
  if (lf) lf.addEventListener('submit', function () { var b = lf.querySelector('.lf-submit'); b.classList.add('loading'); b.disabled = true; });

  // PWA: register service worker + install button
  if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
  }
  var deferredPrompt = null, installBtn = document.getElementById('install-app');
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferredPrompt = e; if (installBtn) installBtn.hidden = false; });
  if (installBtn) installBtn.addEventListener('click', function () {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    deferredPrompt.userChoice.finally(function () { deferredPrompt = null; installBtn.hidden = true; });
  });

  // Copy-link share button
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = b.getAttribute('data-copy');
      var done = function () { var t = b.textContent; b.textContent = '✔ Copied'; setTimeout(function () { b.textContent = t; }, 1500); };
      if (navigator.share && /Mobi/i.test(navigator.userAgent)) { navigator.share({ url: url }).catch(function () {}); return; }
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(done); else { prompt('Copy this link:', url); }
    });
  });

  // Header turns solid on scroll (home page)
  var header = document.getElementById('site-header');
  if (header && document.body.classList.contains('home')) {
    var onScroll = function () { header.classList.toggle('scrolled', window.scrollY > 40); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Hero search tabs (jobs / talent / companies)
  var hs = document.getElementById('hero-search');
  if (hs) {
    hs.querySelectorAll('.x-search-tabs button').forEach(function (b) {
      b.addEventListener('click', function () {
        hs.querySelectorAll('.x-search-tabs button').forEach(function (o) { o.classList.remove('on'); });
        b.classList.add('on');
        hs.action = b.getAttribute('data-action');
        var inp = hs.querySelector('input[name=q]');
        inp.placeholder = b.getAttribute('data-ph');
        inp.focus();
      });
    });
  }

  // How-it-works tabs
  document.querySelectorAll('[data-tabs]').forEach(function (tabs) {
    tabs.querySelectorAll('button').forEach(function (b) {
      b.addEventListener('click', function () {
        tabs.querySelectorAll('button').forEach(function (o) { o.classList.remove('on'); });
        b.classList.add('on');
        var root = tabs.parentNode;
        root.querySelectorAll('[data-pane]').forEach(function (p) {
          var show = p.getAttribute('data-pane') === b.getAttribute('data-tab');
          p.hidden = !show;
          if (show) p.querySelectorAll('.reveal').forEach(function (r) { r.classList.add('in'); });
        });
      });
    });
  });

  if (reduceMotion) return;

  // Rotating headline words
  document.querySelectorAll('.rotator').forEach(function (rot) {
    var words = (rot.getAttribute('data-words') || '').split('|');
    var el = rot.querySelector('.rot-word');
    var i = 0;
    if (words.length < 2 || !el) return;
    setInterval(function () {
      el.classList.add('out');
      setTimeout(function () {
        i = (i + 1) % words.length;
        el.textContent = words[i];
        el.classList.remove('out');
        el.classList.add('in');
        requestAnimationFrame(function () { requestAnimationFrame(function () { el.classList.remove('in'); }); });
      }, 350);
    }, 2600);
  });

  // Spotlight that follows the cursor on cards
  if (finePointer) {
    document.querySelectorAll('.spot, .x-cat').forEach(function (c) {
      c.addEventListener('mousemove', function (e) {
        var r = c.getBoundingClientRect();
        c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        c.style.setProperty('--my', (e.clientY - r.top) + 'px');
      });
    });
  }

  // 3D tilt on cards
  if (finePointer) {
    document.querySelectorAll('.tilt').forEach(function (card) {
      card.addEventListener('mousemove', function (e) {
        var r = card.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width;
        var y = (e.clientY - r.top) / r.height;
        card.style.transition = 'transform .08s';
        card.style.transform = 'perspective(800px) rotateX(' + ((0.5 - y) * 14) + 'deg) rotateY(' + ((x - 0.5) * 16) + 'deg) translateZ(10px)';
        
      });
      card.addEventListener('mouseleave', function () {
        card.style.transition = 'transform .5s cubic-bezier(.2,.7,.2,1)';
        card.style.transform = '';
      });
    });
  }

  // Hero 3D stage follows the mouse
  var stage = document.getElementById('stage');
  var hero = document.querySelector('.x-hero');
  if (stage && hero && finePointer) {
    var tx = -10, ty = 6, cx = tx, cy = ty;
    hero.addEventListener('mousemove', function (e) {
      var r = hero.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - 0.5;
      var y = (e.clientY - r.top) / r.height - 0.5;
      tx = -10 + x * 26;
      ty = 6 - y * 18;
    });
    hero.addEventListener('mouseleave', function () { tx = -10; ty = 6; });
    (function loop() {
      cx += (tx - cx) * 0.08;
      cy += (ty - cy) * 0.08;
      stage.style.transform = 'rotateX(' + cy.toFixed(2) + 'deg) rotateY(' + cx.toFixed(2) + 'deg)';
      requestAnimationFrame(loop);
    })();
  }

  // Particle constellation in hero background
  var canvas = document.getElementById('particles');
  if (canvas && canvas.getContext) {
    var ctx = canvas.getContext('2d');
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var W, H, pts = [];
    function resize() {
      W = canvas.clientWidth; H = canvas.clientHeight;
      canvas.width = W * dpr; canvas.height = H * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var count = Math.min(70, Math.floor(W * H / 16000));
      pts = [];
      for (var i = 0; i < count; i++) {
        pts.push({ x: Math.random() * W, y: Math.random() * H, z: Math.random() * 0.8 + 0.2,
                   vx: (Math.random() - 0.5) * 0.3, vy: (Math.random() - 0.5) * 0.3 });
      }
    }
    resize();
    window.addEventListener('resize', resize);
    var visible = true;
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(canvas);
    }
    (function draw() {
      requestAnimationFrame(draw);
      if (!visible) return;
      ctx.clearRect(0, 0, W, H);
      for (var i = 0; i < pts.length; i++) {
        var p = pts[i];
        p.x += p.vx * p.z; p.y += p.vy * p.z;
        if (p.x < 0 || p.x > W) p.vx *= -1;
        if (p.y < 0 || p.y > H) p.vy *= -1;
        ctx.beginPath();
        ctx.arc(p.x, p.y, 1.6 * p.z + 0.4, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(143,227,255,' + (0.35 + p.z * 0.5) + ')';
        ctx.fill();
        for (var j = i + 1; j < pts.length; j++) {
          var q = pts[j], dx = p.x - q.x, dy = p.y - q.y, d = dx * dx + dy * dy;
          if (d < 13000) {
            ctx.strokeStyle = 'rgba(95,212,255,' + (0.18 * (1 - d / 13000)) + ')';
            ctx.lineWidth = 1;
            ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y); ctx.stroke();
          }
        }
      }
    })();
  }
})();
