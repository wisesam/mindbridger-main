const narration = (() => {
  const root = document.getElementById('bilingualReaderModal');
  const noop = () => {};
  const buttons = Array.from(root?.querySelectorAll('[data-narrate]') || []);
  const status = root?.querySelector('.mb-audio-status');
  if (!status || buttons.length !== 2) return {reset:noop, stop:noop, render:noop, finish:noop};

  const sides = ['original','translation'];
  const rows = () => root.querySelectorAll('.pair[data-audio-key]');
  const cell = (row, side) => row.querySelector('.' + sides[side]);
  let context, current, marked, loading, targetLang, labels, positions = [0,0];
  const highlights = new Set();
  const toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'btn btn-sm btn-outline-secondary';
  toggle.textContent = 'Highlight only';
  toggle.setAttribute('aria-pressed','false');
  toggle.title = 'Click text to add or remove a yellow highlight without playing it';
  status.before(toggle);
  const marking = () => toggle.getAttribute('aria-pressed') === 'true';
  function paint(el) {
    if (!el) return;
    el.classList.toggle('mb-speaking', el === marked || highlights.has(el));
    el.setAttribute('aria-pressed', String(marking() ? highlights.has(el) : el === marked));
  }
  function select(el) {
    const old = marked;
    marked = el;
    paint(old);
    paint(el);
  }
  function render() {
    const list = rows();
    buttons.forEach((button, i) => {
      const active = current && current.side === i;
      const action = active ? (current.paused ? 'Resume' : 'Pause') : 'Play';
      button.textContent = (action === 'Pause' ? 'Ⅱ ' : '▶ ') + action + ' · ' + labels[i];
      button.disabled = !list.length;
      button.setAttribute('aria-pressed', String(!!active && !current.paused));
    });
    list.forEach(row => sides.forEach((name,i) => {
      const el = cell(row,i);
      if (!el || el.dataset.mbAction === (marking() ? 'mark' : 'play')) return;
      el.dataset.mbAction = marking() ? 'mark' : 'play';
      el.tabIndex = 0;
      el.setAttribute('role','button');
      el.style.cursor = 'pointer';
      el.title = marking() ? 'Toggle yellow highlight' : 'Play or pause from here · ' + labels[i];
      paint(el);
    }));
    if (current?.node && !current.paused) preload(current);
  }

  function stop(message = '') {
    const run = current;
    current = null;
    if (run) {
      clearTimeout(run.timer);
      run.abort.abort();
      if (run.node) { run.node.onended = null; run.node.stop(); }
      if (run.speech) window.speechSynthesis.cancel();
    }
    select(null);
    status.textContent = message;
    if (labels) render();
  }
  function mode(on) {
    toggle.setAttribute('aria-pressed', String(on));
    toggle.classList.toggle('active', on);
    toggle.style.backgroundColor = on ? '#ffe583' : '';
    toggle.style.color = on ? '#332900' : '';
    if (labels) render();
  }
  toggle.addEventListener('click', () => {
    const on = !marking();
    if (on && current && !current.paused) pause();
    mode(on);
    status.textContent = on ? 'Click text to mark or unmark it.' : (current?.paused ? 'Paused' : '');
  });
  function reset(lang) {
    stop();
    const old = Array.from(highlights);
    highlights.clear();
    old.forEach(paint);
    labels = ['Original', targetNames[lang] || lang];
    targetLang = lang;
    loading = true;
    positions = [0,0];
    mode(false);
  }

  // Resolve errors as values so an unused preload never triggers an unhandled rejection.
  async function load(run,row) {
    const signal = run.abort.signal;
    try {
      for (let attempt = 0; attempt < 28 && !signal.aborted; attempt++) {
        const r = await fetch(config.translationUrl, {
          method:'POST', credentials:'same-origin', signal,
          headers:{'Content-Type':'application/json', Accept:'application/json','X-CSRF-TOKEN':config.csrf},
          body:JSON.stringify({action:'read_audio',side:sides[run.side],segment:row.dataset.audioKey,
            source:cell(row,0).textContent})
        });
        if (r.status === 409) {
          await new Promise(resolve => setTimeout(resolve, 1000));
          continue;
        }
        if (r.redirected || [401,403,404,419].includes(r.status)) return {denied:true};
        if (!r.ok || !r.headers.get('content-type')?.startsWith('audio/')) return {};
        const buffer = await context.decodeAudioData(await r.arrayBuffer());
        return {buffer};
      }
    } catch (_) { /* Device fallback only when this row becomes current. */ }
    return {};
  }
  function preload(run) {
    if (run !== current || run.local || run.paused || run.ahead) return;
    const row = rows()[positions[run.side]+1];
    if (row) run.ahead = {row, promise:load(run,row)};
  }
  function device(run, text, lang, done) {
    if (!window.speechSynthesis || !window.SpeechSynthesisUtterance) {
      stop('Audio unavailable on this device. Please retry later.');
      return;
    }
    if (lang === 'auto') {
      lang = /[가-힣]/.test(text) ? 'ko' : /[ぁ-ヿ]/.test(text) ? 'ja' :
        /[一-鿿]/.test(text) ? 'zh' : /[؀-ۿ]/.test(text) ? 'ar' : '';
    }
    const utterance = new SpeechSynthesisUtterance(text);
    if (lang) utterance.lang = lang;
    run.speech = utterance;
    utterance.onend = done;
    utterance.onerror = () => {
      if (current === run) stop('Device voice unavailable. Check installed voices.');
    };
    status.textContent = 'Device voice · ' + labels[run.side];
    window.speechSynthesis.speak(utterance);
  }
  async function next(run) {
    if (current !== run || run.paused) return;
    const side = run.side;
    const row = rows()[positions[side]];
    if (!row) {
      if (loading) {
        status.textContent = 'Waiting for more text…';
        run.timer = setTimeout(() => next(run),250);
      } else {
        positions[side] = 0;
        stop('Finished · ' + labels[side]);
      }
      return;
    }
    const el = cell(row,side);
    select(el);
    if (!run.clicked) el.scrollIntoView({block:'nearest',behavior:'auto'});
    run.clicked = false;
    const done = () => {
      if (current !== run || run.paused) return;
      run.node = run.speech = run.buffer = null;
      run.offset = 0;
      positions[side]++;
      select(null);
      run.timer = setTimeout(() => next(run), 250);
    };
    if (!run.local) {
      status.textContent = 'Preparing AI narration…';
      const pending = run.ahead;
      run.ahead = null;
      const result = run.buffer ? {buffer:run.buffer} :
        await (pending?.row === row ? pending.promise : load(run,row));
      if (current !== run || run.paused) return;
      if (result.denied) return stop('Please reopen the book and check your access.');
      if (result.buffer) {
        try {
          const node = context.createBufferSource();
          run.buffer = node.buffer = result.buffer;
          node.connect(context.destination);
          node.onended = done;
          run.started = context.currentTime;
          node.start(0,run.offset);
          run.node = node;
          status.textContent = 'AI-generated voice · ' + labels[side];
          preload(run);
          return;
        } catch (_) { run.buffer = null; }
      }
      run.local = true;
    }
    device(run,el.textContent,side ? targetLang : config.sourceLang,done);
  }
  function pause() {
    const old = current;
    const offset = old.node ? old.offset + context.currentTime - old.started : 0;
    const buffer = old.node && offset < old.buffer.duration ? old.buffer : null;
    const side = old.side;
    stop('Paused · ' + labels[side]);
    current = {side, paused:true, abort:new AbortController(),buffer,offset:buffer ? offset : 0};
    render();
  }
  function play(side,index) {
    const clicked = index !== undefined;
    if (marking()) mode(false);
    const same = current?.side === side && (!clicked || (positions[side] === index && (current.paused || marked)));
    if (same && !current.paused) return pause();
    const saved = same ? current : null;
    stop();
    if (clicked) positions[side] = index;
    const run = current = {side,clicked,abort:new AbortController(),local:!config.audioMember,
      buffer:saved?.buffer,offset:saved?.offset || 0};
    render();
    try {
      if (!run.local) {
        context = context || new (window.AudioContext || window.webkitAudioContext)();
        context.resume().catch(() => { if (current === run) stop('Tap Play to enable sound.'); });
      }
    } catch (_) { run.local = true; }
    next(run);
  }
  buttons.forEach((button,side) => button.addEventListener('click',() => play(side)));
  function activate(event) {
    const el = event.target.closest?.('.original, .translation');
    const row = el?.closest('.pair[data-audio-key]');
    if (!row || !root.contains(row)) return;
    if (event.type === 'keydown') {
      if (event.repeat || !['Enter',' '].includes(event.key)) return;
      event.preventDefault();
    } else if (window.getSelection()?.isCollapsed === false) return;
    if (marking()) {
      if (highlights.has(el)) highlights.delete(el); else highlights.add(el);
      paint(el);
      return;
    }
    const index = Array.prototype.indexOf.call(rows(),row);
    if (index >= 0) play(el === cell(row,0) ? 0 : 1,index);
  }
  root.addEventListener('click',activate);
  root.addEventListener('keydown',activate);
  window.addEventListener('pagehide',() => stop());
  return {reset,stop,render,finish() { loading = false; render(); }};
})();
