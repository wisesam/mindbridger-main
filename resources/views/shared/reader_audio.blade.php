// Resolve the original before enabling Play. No external language service.
const sourceReader = (() => {
  const known = {
    en:'English', ko:'Korean', id:'Indonesian', ar:'Arabic', bn:'Bengali',
    zh:'Chinese', fr:'French', de:'German', hi:'Hindi', it:'Italian', ja:'Japanese',
    jv:'Javanese', ms:'Malay', mn:'Mongolian', pa:'Punjabi', pt:'Portuguese',
    ru:'Russian', es:'Spanish', ta:'Tamil', te:'Telugu', tr:'Turkish', ur:'Urdu', vi:'Vietnamese'
  };
  const code = raw => {
    const key = String(raw || '').trim().toLowerCase().split(/[-_]/)[0];
    return Object.hasOwnProperty.call(known,key) ? key : 'auto';
  };
  const catalog = code(config.sourceLang);
  const metadata = new WeakMap();
  function guess(sample) {
    const text = sample.normalize('NFC').toLowerCase();
    const scripts = [
      ['ko',/[가-힣]/gu],['ja',/[ぁ-ヿ]/gu],['bn',/[\u0980-\u09ff]/gu],
      ['ta',/[\u0b80-\u0bff]/gu],['te',/[\u0c00-\u0c7f]/gu],['pa',/[\u0a00-\u0a7f]/gu],
      ['hi',/[\u0900-\u097f]/gu],['mn',/[\u1820-\u18aa]/gu]
    ];
    for (const [lang,re] of scripts) if ((text.match(re)||[]).length >= 2) return lang;
    if (/[一-鿿]{2}/u.test(text)) return 'zh';
    if (/[а-яёөү]{2}/u.test(text)) return /[өү]|\s(байна|болон|бид|хүн)\s/u.test(text) ? 'mn' : 'ru';
    if (/[\u0600-\u06ff]{2}/u.test(text)) return /[ٹڈڑںھۓے]/u.test(text) ? 'ur' : 'ar';
    const words = new Set(text.match(/\p{L}+/gu) || []);
    const clues = {
      en:'the and that this with from for once upon there was were have had his her just like me you of is are to in',
      id:'yang dan untuk adalah dengan dari dalam ini itu tidak saya mereka sebuah ada di ke anak pada akan kita sebagai juga dia',
      es:'el los las una que para con del por como está pero más',
      fr:'le les une des dans pour avec est pas vous sur aux',
      de:'der die das und ein eine nicht mit ist sich von den',
      it:'il gli della che una con per sono era alla nella',
      pt:'os uma não com para por são dos das mais você',
      vi:'của và là một những trong người không có được này',
      tr:'bir ve bu için ile olan değil gibi çok daha'
    };
    const scores = Object.entries(clues).map(([lang,hints]) =>
      [lang,hints.split(' ').filter(w => words.has(w)).length]).sort((a,b)=>b[1]-a[1]);
    return scores[0][1] >= 2 && scores[0][1] > scores[1][1] ? scores[0][0] : 'auto';
  }
  async function detect(pdf,segments) {
    if (catalog !== 'auto') return catalog;
    if (!metadata.has(pdf)) {
      metadata.set(pdf,(async () => {
        try {
          const m = await pdf.getMetadata();
          return code(m.info?.Language || m.info?.Lang || m.metadata?.get('dc:language'));
        } catch (_) { return 'auto'; }
      })());
    }
    const tag = await metadata.get(pdf);
    return tag === 'auto' ? guess(segments.join(' ').slice(0,5000)) : tag;
  }
  function label() {
    return known[config.sourceLang] || 'Auto';
  }
  function display(lang) {
    config.sourceLang = lang;
    const heading = document.querySelector('#bilingualReaderModal .language-head');
    if (heading) {
      let title = heading.querySelector('.mb-source-name');
      if (!title) {
        title = document.createElement('span');
        title.className = 'mb-source-name';
        heading.prepend(title);
      }
      title.textContent = 'Original · ' + label() + ' ';
    }
  }
  return {detect,label,display,catalog};
})();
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
    // Restore the existing yellow marker or normal text when playback moves on.
    const playing = el === marked;
    el.style.backgroundColor = playing ? '#6b713b' : '';
    el.style.color = playing ? '#ffffff' : '';
    el.style.boxShadow = playing ? '0 0 0 3px #6b713b' : '';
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
      if (i === 0) button.textContent += ' · ' + sourceReader.label();
      button.hidden = i === 1 && targetLang === 'original';
      button.style.display = button.hidden ? 'none' : '';
      button.disabled = button.hidden || !list.length;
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
            source_lang:row.dataset.sourceLang || 'auto',original_only:targetLang === 'original',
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
    device(run,el.textContent,side ? targetLang : (row.dataset.sourceLang || config.sourceLang),done);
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
    if (side === 1 && targetLang === 'original') return;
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
