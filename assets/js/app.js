/* ==========================================================================
   CBT System — client-side behaviour (vanilla JS, no dependencies)
   ========================================================================== */
(function () {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const csrf = () => ($('meta[name="csrf-token"]') || {}).content || '';

  /* ---------- Toast ---------- */
  let toastTimer;
  function toast(message, kind) {
    let el = $('#toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'toast';
      el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    el.className = 'toast' + (kind ? ' ' + kind : '');
    el.textContent = message;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, 3200);
  }

  /* ---------- Confirmation modal ---------- */
  const modal = $('#confirm-modal');
  let onConfirm = null;
  let lastFocus = null;

  function openConfirm({ title, text, ok, danger }, cb) {
    if (!modal) { if (window.confirm(text)) cb(); return; }
    $('#confirm-title').textContent = title || 'Are you sure?';
    $('#confirm-text').textContent = text || '';
    const okBtn = $('#confirm-ok');
    okBtn.textContent = ok || 'Confirm';
    okBtn.className = 'btn ' + (danger ? 'btn-danger' : 'btn-primary');
    onConfirm = cb;
    lastFocus = document.activeElement;
    modal.hidden = false;
    okBtn.focus();
  }
  function closeConfirm() {
    if (!modal) return;
    modal.hidden = true;
    onConfirm = null;
    if (lastFocus) lastFocus.focus();
  }
  if (modal) {
    $('#confirm-ok').addEventListener('click', () => { const cb = onConfirm; closeConfirm(); if (cb) cb(); });
    $$('[data-modal-cancel]', modal).forEach((b) => b.addEventListener('click', closeConfirm));
    modal.addEventListener('click', (e) => { if (e.target === modal) closeConfirm(); });
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (modal && !modal.hidden) closeConfirm();
      $$('.modal[data-dismissable]').forEach((m) => { m.hidden = true; });
    }
  });

  // Forms with data-confirm ask before submitting.
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
    e.preventDefault();
    openConfirm({
      title: form.dataset.confirmTitle,
      text: form.dataset.confirm,
      ok: form.dataset.confirmOk,
      danger: form.dataset.confirmDanger === '1',
    }, () => { form.dataset.confirmed = '1'; form.submit(); });
  });

  /* ---------- Sidebar (mobile/tablet) ---------- */
  const sidebar = $('#sidebar');
  $$('[data-open-sidebar]').forEach((b) => b.addEventListener('click', () => sidebar && sidebar.classList.add('is-open')));
  $$('[data-close-sidebar]').forEach((b) => b.addEventListener('click', () => sidebar && sidebar.classList.remove('is-open')));

  /* ---------- Dismissable alerts ---------- */
  document.addEventListener('click', (e) => {
    const d = e.target.closest('[data-dismiss]');
    if (d) d.closest('.alert').remove();
  });

  /* ---------- Generic modal openers (e.g. Start Exam) ---------- */
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open-modal]');
    if (opener) {
      const m = document.getElementById(opener.dataset.openModal);
      if (m) { m.hidden = false; const f = $('[autofocus], .btn-primary', m); if (f) f.focus(); }
    }
    const closer = e.target.closest('[data-close-modal]');
    if (closer) closer.closest('.modal').hidden = true;
    if (e.target.classList && e.target.classList.contains('modal') && e.target.hasAttribute('data-dismissable')) {
      e.target.hidden = true;
    }
  });

  /* ---------- Auto-submit filter selects ---------- */
  $$('select[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  /* ---------- Demo credential fill (login page) ---------- */
  $$('[data-fill-login]').forEach((b) => b.addEventListener('click', () => {
    const [u, p] = b.dataset.fillLogin.split('|');
    $('#username').value = u;
    $('#password').value = p;
    $('#password').focus();
  }));

  /* ---------- Create exam: live check of available questions ---------- */
  const subjectSel = $('#exam-subject');
  const numInput = $('#num_questions');
  if (subjectSel && numInput) {
    const hint = $('#num-hint');
    const update = () => {
      const opt = subjectSel.selectedOptions[0];
      const max = opt ? parseInt(opt.dataset.count || '0', 10) : 0;
      if (!subjectSel.value) { hint.textContent = 'Select a subject to see how many questions are available.'; numInput.removeAttribute('max'); return; }
      numInput.max = max;
      const n = parseInt(numInput.value || '0', 10);
      hint.textContent = max + ' question' + (max === 1 ? '' : 's') + ' available in this subject.';
      hint.classList.toggle('field-error', n > max);
      hint.classList.toggle('hint', !(n > max));
      if (n > max) hint.textContent += ' Reduce the number to ' + max + ' or fewer.';
    };
    subjectSel.addEventListener('change', update);
    numInput.addEventListener('input', update);
    update();
  }

  /* ---------- Bulk upload dropzone ---------- */
  const dz = $('#dropzone');
  if (dz) {
    const input = $('#csv_file');
    const show = () => {
      const f = input.files[0];
      dz.classList.toggle('has-file', !!f);
      $('#dz-title').textContent = f ? f.name : 'Choose a CSV file or drag it here';
      $('#dz-sub').textContent = f ? (f.size / 1024).toFixed(1) + ' KB · click to choose a different file' : 'CSV files only';
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach((ev) => dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach((ev) => dz.addEventListener(ev, () => dz.classList.remove('is-over')));
    dz.addEventListener('drop', (e) => {
      e.preventDefault();
      if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(); }
    });
  }

  /* ---------- Result ring animation ---------- */
  $$('.score-ring .bar').forEach((bar) => {
    const target = bar.dataset.offset;
    requestAnimationFrame(() => requestAnimationFrame(() => { bar.style.strokeDashoffset = target; }));
  });

  /* ======================================================================
     Exam-taking interface
     ====================================================================== */
  const app = $('#exam-app');
  if (!app) return;

  const cfg = JSON.parse($('#exam-data').textContent);
  const questions = cfg.questions;        // [{id, text, options:{A,B,C,D}, selected}]
  const total = questions.length;
  const storeKey = 'cbt-visited-' + cfg.attemptId;
  let visited = new Set(JSON.parse(sessionStorage.getItem(storeKey) || '[]'));
  let current = Math.min(parseInt(sessionStorage.getItem(storeKey + '-cur') || '0', 10) || 0, total - 1);
  let submitting = false;
  let pendingSaves = 0;

  const els = {
    panel: $('#question-panel'),
    review: $('#review-panel'),
    index: $('#q-index'),
    text: $('#q-text'),
    options: $('#q-options'),
    prev: $('#btn-prev'),
    next: $('#btn-next'),
    clear: $('#btn-clear'),
    nav: $('#qnav'),
    answeredCount: $('#answered-count'),
    progressBar: $('#progress-bar'),
    timer: $('#timer'),
    timerText: $('#timer-text'),
    save: $('#save-state'),
    saveText: $('#save-text'),
    form: $('#submit-form'),
  };

  /* --- Anti-cheat basics --- */
  document.addEventListener('contextmenu', (e) => e.preventDefault());
  ['copy', 'cut', 'paste'].forEach((ev) => document.addEventListener(ev, (e) => e.preventDefault()));
  let blurCount = 0;
  const onLeave = () => {
    if (submitting) return;
    blurCount += 1;
    console.warn('[CBT] Candidate left the exam window (' + blurCount + ')');
    $('#blur-count').value = blurCount;
  };
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) onLeave();
    else if (blurCount > 0) toast('You left the exam window. This has been noted. Please stay on this page.', 'warn');
  });
  /* --- Full-screen mode: exam is covered until the candidate enters full screen --- */
  const gate = $('#fs-gate');
  const rootEl = document.documentElement;
  const fsSupported = !!(document.fullscreenEnabled || document.webkitFullscreenEnabled);
  const inFullscreen = () => !!(document.fullscreenElement || document.webkitFullscreenElement);
  function showGate(returning) {
    if (!gate || submitting) return;
    gate.classList.toggle('is-warning', returning);
    $('#fs-title').textContent = returning ? 'You left full screen' : 'This exam runs in full screen';
    $('#fs-text').textContent = returning
      ? 'Leaving full screen has been recorded. Return to full screen to continue your exam.'
      : 'Your exam will open in full screen. Do not leave full screen or switch tabs until you submit — every exit is recorded.';
    $('#fs-btn-text').textContent = returning ? 'Return to full screen' : 'Enter full screen and begin';
    gate.hidden = false;
    $('#btn-fullscreen').focus();
  }
  function hideGate() { if (gate) gate.hidden = true; }
  function enterFullscreen() {
    const req = rootEl.requestFullscreen || rootEl.webkitRequestFullscreen;
    let p;
    try { p = req.call(rootEl, { navigationUI: 'hide' }); } catch (err) { p = Promise.reject(err); }
    if (p && typeof p.catch === 'function') {
      p.catch(() => {
        hideGate();
        toast('Your browser blocked full screen. Continue, but stay on this page.', 'warn');
      });
    }
  }
  function onFullscreenChange() {
    if (inFullscreen()) { hideGate(); return; }
    if (submitting) return;
    if (!document.hidden) onLeave(); // a tab switch is already counted by visibilitychange
    showGate(true);
  }
  if (fsSupported && gate) {
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);
    $('#btn-fullscreen').addEventListener('click', enterFullscreen);
    if (!inFullscreen()) showGate(false);
  }

  window.addEventListener('beforeunload', (e) => {
    if (!submitting && pendingSaves > 0) { e.preventDefault(); e.returnValue = ''; }
  });

  /* --- Navigation grid --- */
  els.nav.innerHTML = questions.map((q, i) =>
    '<button type="button" class="qbtn" data-go="' + i + '" aria-label="Question ' + (i + 1) + '">' + (i + 1) + '</button>'
  ).join('');
  els.nav.addEventListener('click', (e) => {
    const b = e.target.closest('[data-go]');
    if (b) go(parseInt(b.dataset.go, 10));
  });

  function answeredCount() { return questions.filter((q) => q.selected).length; }

  function paintNav() {
    $$('.qbtn', els.nav).forEach((b, i) => {
      const q = questions[i];
      b.className = 'qbtn' +
        (i === current && els.review.hidden ? ' is-current' :
          q.selected ? ' is-answered' :
          visited.has(i) ? ' is-skipped' : '');
      b.setAttribute('aria-current', i === current && els.review.hidden ? 'step' : 'false');
    });
    const a = answeredCount();
    els.answeredCount.textContent = a + ' / ' + total;
    els.progressBar.style.width = (a / total * 100) + '%';
  }

  function render() {
    const q = questions[current];
    els.index.textContent = 'Question ' + (current + 1) + ' of ' + total;
    els.text.textContent = q.text;
    els.options.innerHTML = '';
    ['A', 'B', 'C', 'D'].forEach((letter) => {
      const label = document.createElement('label');
      label.className = 'option' + (q.selected === letter ? ' is-selected' : '');
      label.innerHTML =
        '<input type="radio" name="answer" value="' + letter + '"' + (q.selected === letter ? ' checked' : '') + '>' +
        '<span class="letter">' + letter + '</span><span class="opt-text"></span>';
      label.querySelector('.opt-text').textContent = q.options[letter];
      label.querySelector('input').addEventListener('change', () => choose(letter));
      els.options.appendChild(label);
    });
    els.prev.disabled = current === 0;
    els.next.innerHTML = current === total - 1
      ? 'Review &amp; Submit'
      : 'Next <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>';
    els.clear.hidden = !q.selected;
    paintNav();
  }

  function go(i) {
    if (i < 0 || i >= total) return;
    visited.add(current);
    current = i;
    visited.add(current);
    sessionStorage.setItem(storeKey, JSON.stringify([...visited]));
    sessionStorage.setItem(storeKey + '-cur', String(current));
    els.review.hidden = true;
    els.panel.hidden = false;
    render();
    // Keep the active question visible in the mobile strip.
    const btn = els.nav.children[current];
    if (btn && btn.scrollIntoView) btn.scrollIntoView({ block: 'nearest', inline: 'center' });
    window.scrollTo({ top: 0 });
  }

  function showReview() {
    visited.add(current);
    sessionStorage.setItem(storeKey, JSON.stringify([...visited]));
    els.panel.hidden = true;
    els.review.hidden = false;
    const a = answeredCount();
    const missing = questions.map((q, i) => (q.selected ? null : i)).filter((i) => i !== null);
    $('#rv-total').textContent = total;
    $('#rv-answered').textContent = a;
    $('#rv-unanswered').textContent = missing.length;
    const list = $('#rv-list');
    const box = $('#rv-missing');
    const done = $('#rv-done');
    if (missing.length) {
      box.hidden = false; done.hidden = true;
      list.innerHTML = missing.map((i) => '<button type="button" class="qbtn" data-go="' + i + '">' + (i + 1) + '</button>').join('');
    } else {
      box.hidden = true; done.hidden = false;
    }
    paintNav();
  }
  $('#rv-list').addEventListener('click', (e) => {
    const b = e.target.closest('[data-go]');
    if (b) go(parseInt(b.dataset.go, 10));
  });
  $('#btn-back-to-questions').addEventListener('click', () => go(current));

  els.prev.addEventListener('click', () => go(current - 1));
  els.next.addEventListener('click', () => (current === total - 1 ? showReview() : go(current + 1)));
  $('#btn-open-review').addEventListener('click', showReview);

  /* --- Answer saving (AJAX, immediate) --- */
  function setSave(state, text) {
    els.save.className = 'save-state ' + state;
    els.saveText.textContent = text;
  }

  function choose(letter) {
    const q = questions[current];
    q.selected = letter;
    render();
    persist(q.id, letter);
  }

  els.clear.addEventListener('click', () => {
    const q = questions[current];
    q.selected = null;
    render();
    persist(q.id, '');
  });

  // One in-flight request per question; the latest choice always wins.
  const queue = {};
  function persist(questionId, letter, attempt = 0) {
    queue[questionId] = letter;
    pendingSaves += 1;
    setSave('saving', 'Saving…');
    const body = new URLSearchParams({ attempt_id: cfg.attemptId, question_id: questionId, selected_answer: letter });
    fetch(cfg.saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrf() },
      body,
      credentials: 'same-origin',
    })
      .then((r) => r.json().then((j) => ({ ok: r.ok, j })))
      .then(({ ok, j }) => {
        if (ok && j.status === 'saved') {
          pendingSaves -= 1;
          if (pendingSaves === 0) setSave('', 'All answers saved');
        } else if (j.status === 'expired' || j.status === 'submitted') {
          pendingSaves -= 1;
          autoSubmit();
        } else {
          throw new Error(j.message || 'Save failed');
        }
      })
      .catch(() => {
        pendingSaves = Math.max(0, pendingSaves - 1);
        setSave('error', 'Not saved — retrying…');
        if (attempt < 5 && queue[questionId] === letter) {
          setTimeout(() => persist(questionId, letter, attempt + 1), 1500 * (attempt + 1));
        } else {
          setSave('error', 'Connection problem — answers will be retried');
        }
      });
  }

  /* --- Submission --- */
  function submitNow() {
    if (submitting) return;
    submitting = true;
    sessionStorage.removeItem(storeKey);
    sessionStorage.removeItem(storeKey + '-cur');
    els.form.submit();
  }
  function autoSubmit() {
    if (submitting) return;
    toast('Time is up. Submitting your exam…');
    // Give any in-flight save a brief moment to land.
    setTimeout(submitNow, pendingSaves > 0 ? 1200 : 300);
  }
  $('#btn-submit').addEventListener('click', () => {
    const missing = total - answeredCount();
    openConfirm({
      title: 'Submit exam?',
      text: missing
        ? 'You have ' + missing + ' unanswered question' + (missing === 1 ? '' : 's') + '. Once submitted, you cannot change your answers.'
        : 'You have answered all ' + total + ' questions. Once submitted, you cannot change your answers.',
      ok: 'Submit exam',
    }, submitNow);
  });

  /* --- Timer (server provides remaining seconds; JS only counts down) --- */
  const deadline = Date.now() + cfg.remaining * 1000;
  function tick() {
    const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
    const m = Math.floor(left / 60);
    const s = left % 60;
    els.timerText.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    els.timer.classList.toggle('is-warning', left < 300 && left >= 60);
    els.timer.classList.toggle('is-critical', left < 60);
    if (left === 300) toast('5 minutes remaining.', 'warn');
    if (left <= 0) { autoSubmit(); return; }
    setTimeout(tick, 1000 - (Date.now() % 1000) + 5);
  }

  /* --- Keyboard shortcuts --- */
  document.addEventListener('keydown', (e) => {
    if ((modal && !modal.hidden) || !els.review.hidden || (gate && !gate.hidden)) return;
    const k = e.key.toUpperCase();
    if (['A', 'B', 'C', 'D'].includes(k) && !e.metaKey && !e.ctrlKey) choose(k);
    else if (e.key === 'ArrowRight') els.next.click();
    else if (e.key === 'ArrowLeft' && current > 0) go(current - 1);
  });

  visited.add(current);
  render();
  tick();
})();
