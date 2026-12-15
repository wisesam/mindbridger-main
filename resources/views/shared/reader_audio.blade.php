const narration = (() => {
  const root = document.getElementById('bilingualReaderModal');
  if (!root) {
    const noop = () => {};
    return {reset:noop, stop:noop, render:noop, finish:noop};
  }
  const buttons = Array.from(root.querySelectorAll('[data-narrate]'));
  const status = root.querySelector('.mb-audio-status');
  if (!status || buttons.length !== 2) {
    const noop = () => {};
    return {reset:noop, stop:noop, render:noop, finish:noop};
  }
  const sides = ['original', 'translation'];
  let labels, targetLang, current, context, marked, loading;
  let positions = [0, 0];
  const rows = () => root.querySelectorAll('.pair[data-audio-key]');
  function render() {
    buttons.forEach((button, i) => {
      const active = current && current.side === i;
      const action = active ? (current.paused ? 'Resume' : 'Pause') : 'Play';
      button.textContent = (action === 'Pause' ? 'Ⅱ ' : '▶ ') + action + ' · ' + labels[i];
      button.disabled = !rows().length;
      button.setAttribute('aria-pressed', String(!!active && !current.paused));
    });
  }
  function stop(message = '') {
    const old = current;
    current = null;
    if (old) {
      old.abort.abort();
      if (old.node) old.node.stop();
      if (old.speech) window.speechSynthesis.cancel();
    }
    if (marked) marked.classList.remove('mb-speaking');
    marked = null;
    status.textContent = message;
    if (labels) render();
  }
  function reset(lang) {
    stop();
    labels = ['Original', targetNames[lang] || lang];
    targetLang = lang;
    loading = true;
    positions = [0, 0];
    render();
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
        setTimeout(() => next(run), 350);
      } else {
        positions[side] = 0;
        stop('Finished · ' + labels[side]);
      }
      return;
    }
    if (marked) marked.classList.remove('mb-speaking');
    marked = row.querySelector('.' + sides[side]);
    marked.classList.add('mb-speaking');
    marked.scrollIntoView({block:'center', behavior:'auto'});
    const text = marked.textContent;
    const done = () => {
      if (current !== run) return;
      run.node = run.speech = null;
      positions[side]++;
      next(run);
    };
    if (!run.local) {
      status.textContent = 'Preparing AI narration…';
      try {
        let response;
        for (let retry = 0; retry < 28; retry++) {
          if (current !== run || run.paused) return;
          response = await fetch(config.translationUrl, {
            method:'POST', credentials:'same-origin', signal:run.abort.signal,
            headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':config.csrf},
            body:JSON.stringify({action:'read_audio', side:sides[side], segment:row.dataset.audioKey,
              source:row.querySelector('.original').textContent})
          });
          if (response.status !== 409) break;
          await new Promise(resolve => setTimeout(resolve, 2000));
        }
        if (current !== run) return;
        if ([401,403,404,419].includes(response.status) || response.redirected) {
          stop('Please reopen the book and check your access.');
          return;
        }
        if (!response.ok || !response.headers.get('content-type')?.startsWith('audio/')) throw Error();
        const buffer = await context.decodeAudioData(await response.arrayBuffer());
        if (current !== run || run.paused) return;
        const node = context.createBufferSource();
        node.buffer = buffer;
        node.connect(context.destination);
        node.onended = done;
        run.node = node;
        status.textContent = 'AI-generated voice · ' + labels[side];
        node.start();
        return;
      } catch (error) {
        if (current !== run || run.paused) return;
        run.local = true;
      }
    }
    device(run, text, side ? targetLang : config.sourceLang, done);
  }
  buttons.forEach((button, side) => button.addEventListener('click', () => {
    if (current && current.side === side && !current.paused) {
      // Cancel pending work or device speech. Resume the same sentence on the next tap.
      const run = current;
      current = null;
      run.abort.abort();
      if (run.node) { run.node.onended = null; run.node.stop(); }
      if (run.speech) window.speechSynthesis.cancel();
      current = {side, paused:true, abort:new AbortController()};
      status.textContent = 'Paused · ' + labels[side];
      render();
      return;
    }
    stop();
    const run = current = {side, abort:new AbortController(), local:!config.audioMember};
    render();
    try {
      if (!run.local) {
        context = context || new (window.AudioContext || window.webkitAudioContext)();
        context.resume().catch(() => { if (current === run) stop('Tap Play to enable sound.'); });
      }
    } catch (_) { run.local = true; }
    next(run);
  }));
  window.addEventListener('pagehide', () => stop());
  return {reset, stop, render, finish() { loading = false; render(); }};
})();
