// Resolve the original before enabling Play. No external language service.
const sourceReader = (() => {
  const known = {
    en:'English', ko:'Korean', id:'Indonesian', ar:'Arabic', bn:'Bengali',
    zh:'Chinese', fr:'French', de:'German', hi:'Hindi', it:'Italian', ja:'Japanese',
    jv:'Javanese', ms:'Malay', mn:'Mongolian', pa:'Punjabi', pt:'Portuguese',
    ru:'Russian', es:'Spanish', ta:'Tamil', te:'Telugu', tr:'Turkish', ur:'Urdu', vi:'Vietnamese'
  };
  const locales = {'en': 'en-US', 'ko': 'ko-KR', 'id': 'id-ID', 'ar': 'ar-SA', 'bn': 'bn-BD', 'zh': 'zh-CN', 'fr': 'fr-FR', 'de': 'de-DE', 'hi': 'hi-IN', 'it': 'it-IT', 'ja': 'ja-JP', 'jv': 'jv-ID', 'ms': 'ms-MY', 'mn': 'mn-MN', 'pa': 'pa-IN', 'pt': 'pt-BR', 'ru': 'ru-RU', 'es': 'es-ES', 'ta': 'ta-IN', 'te': 'te-IN', 'tr': 'tr-TR', 'ur': 'ur-PK', 'vi': 'vi-VN'};
  const code = raw => {
    const key = String(raw || '').trim().toLowerCase().split(/[-_]/)[0];
    return Object.hasOwnProperty.call(known,key) ? key : 'auto';
  };
  const catalog = code(config.sourceLang);
  const metadata = new WeakMap();
  function guess(sample) {
    const text = sample.replace(/[\uFB50-\uFDFF\uFE70-\uFEFC]/gu, c=>c.normalize('NFKC'))
      .normalize('NFC').toLowerCase();
    const scripts = [
      ['ko',/[가-힣]/gu],['ja',/[ぁ-ヿ]/gu],['bn',/[\u0980-\u09ff]/gu],
      ['ta',/[\u0b80-\u0bff]/gu],['te',/[\u0c00-\u0c7f]/gu],['pa',/[\u0a00-\u0a7f]/gu],
      ['hi',/[\u0900-\u097f]/gu],['mn',/[\u1820-\u18aa]/gu]
    ];
    const count = re => (text.match(re)||[]).length;
    const letters = count(/\p{L}/gu);
    if (letters < 2) return 'auto';
    const majority = letters / 2;
    const han = count(/[一-鿿]/gu), kana = count(/[ぁ-ヿ]/gu);
    if (kana && han + kana > majority) return 'ja';
    for (const [lang,re] of scripts) if (count(re) > majority) return lang;
    if (han > majority) return 'zh';
    if (count(/[а-яёөү]/gu) > majority) {
      if (/[өү]/u.test(text) || /(?:^|[^\p{L}])(сайн|байна|байгаа|болон|бид|хүн|монгол|юм|гэж|гэсэн|бөгөөд|тэр|тэд|энэ|өөрийн|манай|бүх|тухай)(?=$|[^\p{L}])/u.test(text)) return 'mn';
      if (/(?:^|[^\p{L}])(это|который|которая|был|была|что|чтобы|здесь|очень|потому|сегодня|русский|россия)(?=$|[^\p{L}])/u.test(text)) return 'ru';
      // Shared Cyrillic without distinctive words: consult PDF/catalog metadata.
      return 'auto';
    }
    if (count(/(?=\p{L})\p{Script=Arabic}/gu) > majority) return /[ٹڈڑںھۓے]/u.test(text) ? 'ur' : 'ar';
    if (count(/\p{Script=Latin}/gu) <= majority) return 'auto';
    const words = new Set(text.match(/\p{L}+/gu) || []);
    const clues = {
      en:'the and that this with from for once upon there was were have had his her just like me you of is are to in hello my name we our they a book story about',
      id:'yang dan untuk adalah dengan dari dalam ini itu tidak saya mereka sebuah ada di ke anak pada akan kita sebagai juga dia seorang suatu hari buku bahasa indonesia selamat pagi terima kasih bisa karena sangat sedang membaca bersama belajar kami pergi sekolah aku rumah cerita apa kabar kamu orang ingin sudah semua waktu',
      ms:'ialah kerana boleh daripada malaysia kanak sekolahnya kereta hendak mereka itu dengan ini saya yang dan tidak',
      jv:'aku kowe dheweke iki kuwi lan ing kanggo sing ana ora karo sawijining bocah padha',
      es:'el los las una que para con del por como está pero más',
      fr:'le les une des dans pour avec est pas vous sur aux',
      de:'der die das und ein eine nicht mit ist sich von den',
      it:'il gli della che una con per sono era alla nella',
      pt:'os uma não com para por são dos das mais você',
      vi:'của và là một những trong người không có được này',
      tr:'bir ve bu için ile olan değil gibi çok daha'
    };
    if (['kerana','ialah','malaysia','daripada','hendak'].some(w=>words.has(w)) && !words.has('indonesia')) return 'ms';
    const scores = Object.entries(clues).map(([lang,hints]) =>
      [lang,hints.split(' ').filter(w => words.has(w)).length]).sort((a,b)=>b[1]-a[1]);
    return scores[0][1] >= 2 && scores[0][1] > scores[1][1] ? scores[0][0] : 'auto';
  }
  async function detect(pdf,segments) {
    const sample = segments.join(' ').slice(0,10000);
    const detected = guess(sample);
    if (detected !== 'auto') return detected;
    if (!metadata.has(pdf)) {
      metadata.set(pdf,(async () => {
        try {
          const m = await pdf.getMetadata();
          return code(m.info?.Language || m.info?.Lang || m.metadata?.get('dc:language'));
        } catch (_) { return 'auto'; }
      })());
    }
    const tag = await metadata.get(pdf);
    return fallback(sample, tag !== 'auto' ? tag : catalog);
  }
  function fallback(text, hint) {
    const letters = text.match(/\p{L}/gu) || [];
    if (letters.length >= 4 && letters.every(c=>/\p{Script=Latin}/u.test(c)) &&
        !['en','id','ms','jv','fr','de','it','pt','es','tr','vi'].includes(hint)) return 'auto';
    if (!['mn','ru'].includes(hint) && letters.length >= 4 &&
        letters.every(c=>/\p{Script=Cyrillic}/u.test(c))) return 'auto';
    return hint;
  }
  const detectedRows = new WeakMap();
  function original(row) {
    if (!row) return config.sourceLang;
    const text = row.querySelector('.original').textContent;
    const hint = code(row.dataset.sourceLang || config.sourceLang);
    if (detectedRows.get(row)?.text !== text) detectedRows.set(row,{text,lang:guess(text)});
    const {lang} = detectedRows.get(row);
    if ((lang === 'zh' && hint === 'ja' && !/[ぁ-ヿ]/u.test(text)) ||
        (lang === 'ar' && hint === 'ur')) return hint;
    return lang === 'auto' ? fallback(text,hint) : lang;
  }
  function label(lang = original()) { return known[lang] || 'Auto'; }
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
  return {detect,label,display,catalog,original,known,locales};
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
  const language = (run,row) => run.side ? run.target : sourceReader.original(row);
  // Server-issued keys are available to authenticated readers. The server
  // remains authoritative for access, cached audio, readiness and quota.
  const canRequestAI = row => /^[a-f0-9]{64}$/i.test(row?.dataset.audioKey || '') && !!config.translationUrl;
  const failedVoices = new Set();
  const voiceId = v => v.voiceURI || v.name + ':' + v.lang;
  const aiToggle = document.createElement('button');
  aiToggle.type = 'button';
  aiToggle.className = 'btn btn-sm btn-outline-secondary';
  aiToggle.textContent = 'TTS first · Energy saving';
  aiToggle.setAttribute('aria-pressed','false');
  aiToggle.title = 'Switch between device-first automatic playback and AI voice';
  status.before(aiToggle);
  let preferAI = false;
  const themeStyle = document.createElement('style');
  themeStyle.textContent = `
    #bilingualReaderModal[data-mb-audio-mode="tts"] {
      --mb-reader-bg:#edf8ee; --mb-reader-head:#e3f3e6;
      --mb-reader-border:#bbdfc3; --mb-reader-ink:#166534;
      --mb-reader-light:#d9f0df; --mb-reader-active:#237346;
    }
    #bilingualReaderModal[data-mb-audio-mode="ai"] {
      --mb-reader-bg:#fff0f5; --mb-reader-head:#fce4ed;
      --mb-reader-border:#efbfd2; --mb-reader-ink:#9d174d;
      --mb-reader-light:#fbd6e5; --mb-reader-active:#b4235d;
    }
    #bilingualReaderModal[data-mb-audio-mode],
    #bilingualReaderModal[data-mb-audio-mode] .modal-body,
    #bilingualReaderModal[data-mb-audio-mode] .mb-reader-scroll,
    #bilingualReaderModal[data-mb-audio-mode] > .modal-dialog > .modal-content {
      background:var(--mb-reader-bg);
    }
    #bilingualReaderModal[data-mb-audio-mode] .modal-header,
    #bilingualReaderModal[data-mb-audio-mode] .mb-reader-header {
      background:var(--mb-reader-head); border-color:var(--mb-reader-border);
    }
    #bilingualReaderModal[data-mb-audio-mode] .pair {border-color:var(--mb-reader-border)}
    #bilingualReaderModal[data-mb-audio-mode] .page {border-color:var(--mb-reader-border)}
    #bilingualReaderModal[data-mb-audio-mode] [data-narrate],
    #bilingualReaderModal[data-mb-audio-mode] .mb-voice-mode {
      background:var(--mb-reader-light); color:var(--mb-reader-ink);
      border:1px solid var(--mb-reader-border);
    }
    #bilingualReaderModal[data-mb-audio-mode] [data-narrate][aria-pressed="true"],
    #bilingualReaderModal[data-mb-audio-mode] .mb-voice-mode[aria-pressed="true"] {
      background:var(--mb-reader-active); color:white; border-color:var(--mb-reader-active);
    }
    @media print {
      #bilingualReaderModal[data-mb-audio-mode],
      #bilingualReaderModal[data-mb-audio-mode] .modal-body,
      #bilingualReaderModal[data-mb-audio-mode] .mb-reader-scroll,
      #bilingualReaderModal[data-mb-audio-mode] > .modal-dialog > .modal-content {
        background:white;
      }
    }
  `;
  document.head.appendChild(themeStyle);
  aiToggle.classList.add('mb-voice-mode');
  function setTheme(engine) {
    root.dataset.mbAudioMode = engine;
  }
  setTheme('tts');
  aiToggle.addEventListener('click', () => {
    if (current && !current.paused) pause();
    preferAI = !preferAI;
    if (current?.paused) { current.buffer = null; current.offset = 0; }
    aiToggle.textContent = preferAI ? 'AI Reading · Expressive' : 'TTS first · Energy saving';
    setTheme(preferAI ? 'ai' : 'tts');
    aiToggle.setAttribute('aria-pressed', String(preferAI));
    status.textContent = preferAI ? 'AI voice preferred when available.' : 'Device voice first, AI fallback.';
  });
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
    el.style.backgroundColor = playing ? 'var(--mb-reader-active)' : '';
    el.style.color = playing ? '#ffffff' : '';
    el.style.boxShadow = playing ? '0 0 0 3px var(--mb-reader-active)' : '';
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
      if (i === 0) button.textContent += ' · ' + sourceReader.label(sourceReader.original(list[positions[0]]));
      button.hidden = i === 1 && targetLang === 'original';
      button.style.display = button.hidden ? 'none' : '';
      button.disabled = button.hidden || !list.length;
      button.setAttribute('aria-pressed', String(!!active && !current.paused));
    });
    list.forEach(row => sides.forEach((name,i) => {
      const el = cell(row,i);
      if (el && i === 0) {
        const lang = sourceReader.original(row);
        el.lang = sourceReader.locales[lang] || '';
        el.dir = lang === 'ar' ? 'rtl' : 'auto';
      }
      if (!el || el.dataset.mbAction === (marking() ? 'mark' : 'play')) return;
      el.dataset.mbAction = marking() ? 'mark' : 'play';
      el.tabIndex = 0;
      el.setAttribute('role','button');
      el.style.cursor = 'pointer';
      el.title = marking() ? 'Toggle yellow highlight' : 'Play or pause from here · ' + labels[i];
      paint(el);
    }));
    // New translated batches may arrive while the current sentence plays.
    if (current?.aiPipeline) prefetch(current);
  }

  function stop(message = '') {
    const run = current;
    current = null;
    if (run) {
      clearTimeout(run.timer);
      clearTimeout(run.speechTimer);
      run.abort.abort();
      cancelPrepared(run);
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
    setTheme(preferAI ? 'ai' : 'tts');
    positions = [0,0];
    mode(false);
  }

  // Resolve errors as values so an unused preload never triggers an unhandled rejection.
  async function load(run,row,signal = run.abort.signal) {
    try {
      for (let attempt = 0; attempt < 28 && !signal.aborted; attempt++) {
        const r = await fetch(config.translationUrl, {
          method:'POST', credentials:'same-origin', signal,
          headers:{'Content-Type':'application/json', Accept:'application/json','X-CSRF-TOKEN':config.csrf},
          body:JSON.stringify({action:'read_audio',side:sides[run.side],segment:row.dataset.audioKey,
            source_lang:row.dataset.sourceLang || 'auto',original_only:run.target === 'original',
            playback_lang:language(run,row),
            source:cell(row,0).textContent})
        });
        console.info('[MB audio] HTTP', r.status, 'language', language(run,row), 'trace', r.headers.get('X-MB-Audio-Trace'));
        if (r.status === 409) {
          await new Promise(resolve => setTimeout(resolve, 1000));
          continue;
        }
        if (r.redirected || [401,403,404,419].includes(r.status)) return {denied:true, status:r.status};
        if (!r.ok || !r.headers.get('content-type')?.startsWith('audio/')) return {status:r.status};
        const bytes = await r.arrayBuffer();
        if (signal.aborted) return {cancelled:true};
        const buffer = await context.decodeAudioData(bytes);
        return signal.aborted ? {cancelled:true} : {buffer};
      }
    } catch (error) { if (!signal.aborted) console.warn('[MB audio] network/decode', error.name); return {error:'Network or audio decoding failure'}; }
    return {error:'Audio preparation timed out'};
  }
  // Each playback run owns its queue. At most the current sentence plus two
  // upcoming sentences are requested; the server still checks signed keys,
  // preview authorization, cache and usage limits for every request.
  const LOOKAHEAD = 2;
  function cancelPrepared(run) {
    run.aiPipeline = false;
    run.preloadAbort?.abort();
    run.prepared?.clear();
  }
  function beginPipeline(run,lang) {
    if (!run.preloadAbort || run.preloadAbort.signal.aborted) {
      run.preloadAbort = new AbortController();
      run.prepared = new Map();
    }
    run.aiPipeline = true;
    run.aiLang = lang;
  }
  function prepare(run,row) {
    if (!run.prepared.has(row)) {
      const promise = load(run,row,run.preloadAbort.signal);
      run.prepared.set(row,promise);
    }
    return run.prepared.get(row);
  }
  function prefetch(run) {
    if (current !== run || run.paused || !run.aiPipeline || !context) return;
    const list = rows();
    const index = positions[run.side];
    for (let n = 1; n <= LOOKAHEAD; n++) {
      const row = list[index+n];
      if (!row || !cell(row,run.side) || !canRequestAI(row)) break;
      // In TTS-first mode, avoid generating audio in other languages that may
      // have a usable device voice. Explicit AI mode can prefetch either side.
      if (!preferAI && (language(run,row) !== run.aiLang || hasDeviceVoice(language(run,row)))) break;
      prepare(run,row);
    }
  }
  const voiceTag = v => String(v.lang || '').toLowerCase().replace(/_/g,'-').replace(/^in(-|$)/,'id$1');
  function hasDeviceVoice(lang) {
    try {
      return !!window.speechSynthesis?.getVoices().some(v => voiceTag(v).split('-')[0] === lang && !failedVoices.has(voiceId(v)));
    } catch (_) { return false; }
  }
  async function findVoice(run,lang) {
    const synth = window.speechSynthesis;
    const locale = sourceReader.locales[lang];
    if (!synth || !window.SpeechSynthesisUtterance || !locale) return null;
    for (let retry=0; retry<=10; retry++) {
      if (current !== run || run.paused) return null;
      const matches = synth.getVoices().filter(v => voiceTag(v).split('-')[0] === lang && !failedVoices.has(voiceId(v)));
      if (matches.length) return matches.find(v=>v.localService && voiceTag(v) === locale.toLowerCase()) ||
        matches.find(v=>v.localService) || matches.find(v=>voiceTag(v) === locale.toLowerCase()) || matches[0];
      if (retry<10 && !synth.getVoices().length) await new Promise(resolve=>setTimeout(resolve,100));
      else break;
    }
    return null;
  }
  async function device(run,text,lang,done) {
    let voice;
    try { voice = await findVoice(run,lang); } catch (_) { return false; }
    if (!voice || current !== run || run.paused) return false;
    try {
      return await new Promise(resolve => {
        let settled = false, started = false;
        const synth = window.speechSynthesis;
        const utterance = new SpeechSynthesisUtterance(text);
        const finish = (ok, failed = false) => {
          if (settled) return;
          settled = true;
          clearTimeout(run.speechTimer);
          run.abort.signal.removeEventListener('abort', cancel);
          utterance.onend = utterance.onerror = utterance.onstart = null;
          if (run.speech === utterance) run.speech = null;
          if (failed) failedVoices.add(voiceId(voice));
          resolve(ok);
        };
        const cancel = () => { finish(false); try { synth.cancel(); } catch (_) {} };
        const fail = () => { finish(false,true); try { synth.cancel(); } catch (_) {} };
        utterance.voice = voice;
        utterance.lang = voice.lang;
        run.speech = utterance;
        run.abort.signal.addEventListener('abort',cancel,{once:true});
        utterance.onstart = () => {
          started = true;
          clearTimeout(run.speechTimer);
          // A broken engine may start but never deliver an end event.
          run.speechTimer = setTimeout(fail, Math.max(30000, text.length * 250));
        };
        utterance.onend = () => {
          if (!started) { fail(); return; }
          finish(true); done();
        };
        utterance.onerror = fail;
        cancelPrepared(run);
        setTheme('tts');
        status.textContent = 'TTS Reading · ' + voice.lang;
        run.speechTimer = setTimeout(fail,5000);
        try { synth.speak(utterance); } catch (_) { fail(); }
      });
    } catch (_) { return false; }
  }
  function aiFailure(result,lang) {
    const prefix = 'AI narration · ' + sourceReader.label(lang) + ': ';
    if (result.denied) return prefix + 'Sign in or reopen the book to check access.';
    const messages = {422:'Reading block or language rejected. Reopen this section.',
      429:'Audio usage limit reached.', 503:'Server audio unavailable. Check audio diagnostics.',
      500:'Server audio generation failed. Check Laravel log.', 502:'Audio provider unavailable.'};
    return prefix + (messages[result.status] || result.error ||
      (result.status ? 'HTTP ' + result.status + ' — audio not returned.' : 'Playback failed. Please retry.'));
  }
  async function next(run) {
    if (current !== run || run.paused) return;
    const side = run.side;
    const row = rows()[positions[side]];
    if (!row) {
      if (loading) {
        status.textContent = 'Waiting for more text…';
        run.timer = setTimeout(() => advance(run),250);
      } else {
        positions[side] = 0;
        stop('Finished · ' + labels[side]);
      }
      return;
    }
    const el = cell(row,side);
    if (!side) buttons[0].textContent = 'Ⅱ Pause · Original · ' + sourceReader.label(language(run,row));
    select(el);
    if (!run.clicked) el.scrollIntoView({block:'nearest',behavior:'auto'});
    run.clicked = false;
    const done = () => {
      if (current !== run || run.paused) return;
      run.node = run.speech = run.buffer = null;
      run.offset = 0;
      positions[side]++;
      select(null);
      run.prepared?.delete(row);
      // AI buffers are already decoded; don't insert a fixed 250 ms pause.
      if (run.aiPipeline) advance(run);
      else run.timer = setTimeout(() => advance(run), 250);
    };
    const lang = language(run,row);
    const allowed = canRequestAI(row);
    const aiFirst = preferAI && allowed;
    console.info('[MB audio] selection', {language:lang, aiPreferred:preferAI, aiAllowed:allowed, audioMember:!!config.audioMember, context:context?.state || 'unavailable'});
    const queuedAI = run.aiPipeline && run.prepared?.has(row) && !hasDeviceVoice(lang);
    if (!run.buffer && !aiFirst && !queuedAI) {
      status.textContent = 'Checking device voice…';
      if (await device(run,el.textContent,lang,done)) return;
      if (current !== run || run.paused) return;
    }
    if (!allowed) return stop('No usable device voice · ' + sourceReader.label(lang) + '. Sign in or reopen the section for AI narration.');
    let result = {error:'Web Audio unavailable in this browser'};
    if (context) {
      setTheme('ai');
      beginPipeline(run,lang);
      status.textContent = 'Preparing AI narration · ' + sourceReader.label(lang) + '…';
      const pending = run.buffer ? Promise.resolve({buffer:run.buffer}) : prepare(run,row);
      prefetch(run);
      result = await pending;
      if (current !== run || run.paused) return;
      if (result.buffer) {
        try {
          await context.resume();
          if (current !== run || run.paused) return;
          if (context.state !== 'running') throw new Error('Audio context suspended');
          const node = context.createBufferSource();
          run.buffer = node.buffer = result.buffer;
          node.connect(context.destination);
          node.onended = done;
          run.started = context.currentTime;
          node.start(0,run.offset);
          run.node = node;
          status.textContent = 'AI Reading · ' + sourceReader.label(lang);
          return;
        } catch (_) { run.buffer = null; run.offset = 0; result = {error:'Browser could not start AI audio. Tap Play to retry.'}; }
      }
    }
    // Explicit AI preference is not a dead end if a device voice works.
    if ((aiFirst || queuedAI) && !run.buffer) {
      cancelPrepared(run);
      if (await device(run,el.textContent,lang,done)) return;
      if (current !== run || run.paused) return;
    }
    stop(aiFailure(result,lang));
  }

  function advance(run) {
    next(run).catch(() => { if (current === run) stop('Audio playback failed. Please retry.'); });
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
    setTheme(preferAI ? 'ai' : 'tts');
    const run = current = {side,clicked,target:targetLang,abort:new AbortController(),
      buffer:saved?.buffer,offset:saved?.offset || 0};
    render();
    try {
      if (Array.from(rows()).some(canRequestAI)) {
        context = context || new (window.AudioContext || window.webkitAudioContext)();
        context.resume().catch(() => {});
      }
    } catch (_) { /* Device TTS remains available. */ }
    advance(run);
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
