<?php
    $isAdmin = (Auth::check() && Auth::user()->isAdmin()) ? true : false;
    $perm['R'] ='Y'; // Read permission
    $isEresource = ($book->files ? true : false);
    
    // if the normal user logged in, and has reading history use it otherwise use book's auto_toc
    $tocOrigin = null; // ToC(Table of Contents) from either book or reading history
    $bookTocMode = false;
    $historyTocMode = false;

    if(!Auth::check() || $isAdmin) { // guest mode or admin
        if(!empty($book->auto_toc)) {
            $tocOrigin = $book->auto_toc;
            $bookTocMode = true;
        } 
    } else if(Auth::check() && !$isAdmin && !empty($readingHistory->historyData)) { // normal user with reading history
        $tocOrigin = $readingHistory->historyData;
        $historyTocMode = true;
    }

    // The User model uses email as its authentication key. ReadingHistory.user_id
    // stores users.id, so Auth::id() must not be used for this comparison.
    $mbRememberToc = $historyTocMode && isset($readingHistory)
        && (string) $readingHistory->user_id === (string) Auth::user()->id;
    $mbResumeIdx = null;
    $mbPositionUrl = $mbRememberToc ? route('reading_history.position', ['book' => $book->id]) : null;
    if ($mbRememberToc) {
        $mbSavedIdx = $readingHistory->last_toc_idx;
        $mbLatestActivity = '';
        $mbLatestIdx = null;
        $mbLastReadingIdx = null;
        $mbLastCompletedIdx = null;
        $mbHistorySections = $readingHistory->historyData;
        if (is_string($mbHistorySections)) $mbHistorySections = json_decode($mbHistorySections, true);

        foreach (is_array($mbHistorySections) ? $mbHistorySections : [] as $key => $section) {
            if (!is_array($section)) continue;
            $start = (int) ($section['start'] ?? $section['page'] ?? 0);
            $end = (int) ($section['end'] ?? $section['page'] ?? $start);
            if ($start < 1 || $end < $start) continue;

            $idx = $section['idx'] ?? $key;
            if ($mbSavedIdx !== null && (string) $mbSavedIdx === (string) $idx) {
                $mbResumeIdx = $idx;
            }

            // Legacy histories may have status but no timestamps.
            $sectionStatus = $section['status'] ?? 'none';
            if ($sectionStatus === 'in_progress') $mbLastReadingIdx = $idx;
            if ($sectionStatus === 'completed') $mbLastCompletedIdx = $idx;
            if (!in_array($sectionStatus, ['in_progress', 'completed', 'suspended'], true)) continue;

            $activity = max((string) ($section['start_time'] ?? ''), (string) ($section['end_time'] ?? ''));
            if ($activity !== '' && $activity >= $mbLatestActivity) {
                $mbLatestActivity = $activity;
                $mbLatestIdx = $idx;
            }
        }

        // Prefer the exact bookmark. For older books, restore the latest reading
        // activity, or the last in-progress/completed ToC row if times are absent.
        $mbResumeIdx = $mbResumeIdx ?? $mbLatestIdx ?? $mbLastReadingIdx ?? $mbLastCompletedIdx;
    }

// Bilingual Reader: share the same endpoint as the working Book page.
$readerSourceLang = config('book_audio.languages', [])[(string) $book->c_lang] ?? 'auto';
$readerTranslationUrl = route('book.bilingual.translate', ['book' => $book->id]);
$readerCurrentLocale = app()->getLocale();
$readerManagedLang = \vwmldbm\code\manage_lang($readerCurrentLocale, 'ccode');
?>

@extends('layouts.root')
@section('content')
@php
    $mbViewName = 'Reading History';
    $mbAudioReady = \App\Support\BookAudioAvailability::ready();
    $mbExpand = !$mbAudioReady || request()->query('audio_debug') === '1';
    $mbReport = null;
    if ($isAdmin && $mbExpand) {
        try {
            $mbReport = \App\Support\BookAudioAvailability::diagnostics();
        } catch (\Throwable $e) {
            $mbReport = ['ready' => false, 'checks' => []];
        }
    }
@endphp
<div class="container my-2" id="mbAudioCheckPage">
    @include('shared.book_audio_check')
</div>

<!-- FontAwesome CDN -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Book Show CSS -->
<link rel="stylesheet" href="{{ auto_asset('css/book.css') }}">

<style>
.reading-title {
    font-family: 'Georgia', 'Times New Roman', serif; /* elegant serif font */
    font-size: 1.2rem;
    font-weight: bold;
    color: #333;

    background-color: #fff8dc;     /* light golden background */
    border: 2px solid #c9a600;     /* dark yellow frame */
    border-radius: 8px;            /* rounded corners */
    padding: 12px 20px;

    display: inline-block;         /* shrink frame around text */
    margin: 0 auto;                /* center horizontally */
    box-shadow: 2px 2px 6px rgba(0,0,0,0.2); /* subtle shadow */
}

</style>

<style>
/* For summary button and modal */
/* Olive button */
.btn-olive {
  background-color: #6b8e23; /* olive drab */
  border-color: #6b8e23;
  color: #fff;
}
.btn-olive:hover,
.btn-olive:focus {
  background-color: #5f801f;
  border-color: #5f801f;
  color: #fff;
}

/* Bottom sheet inside the fullscreen modal */
#summarySheetBackdrop {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,.35);
  display: none;
  z-index: 1059; /* just under the sheet itself */
}

#summarySheet {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 50vh;       /* half the fullscreen modal */
  max-height: 65vh;   /* safety cap */
  background: #fff;
  border-top-left-radius: 14px;
  border-top-right-radius: 14px;
  box-shadow: 0 -8px 24px rgba(0,0,0,.25);
  transform: translateY(100%);
  transition: transform .28s ease;
  z-index: 1060; /* above iframe/body inside modal */
  display: flex;
  flex-direction: column;
}

#summarySheet.show {
  transform: translateY(0);
}

#summarySheet .sheet-handle {
  width: 48px;
  height: 5px;
  border-radius: 999px;
  background: #ddd;
  margin: 10px auto 6px;
}

#summarySheetHeader {
  padding: 6px 14px 8px;
  border-bottom: 1px solid #eee;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

#summarySheetBody {
  padding: 12px 14px;
  overflow: auto;
}

#summaryText {
  width: 100%;
  min-height: 28vh;
  resize: vertical;
}

#summarySheetFooter {
  padding: 10px 14px 14px;
  border-top: 1px solid #f1f1f1;
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

/* for summary
/* Bootstrap 4-safe custom badge color */
.badge.badge-olive {
  background-color: #6b8e23 !important;
  color: #fff !important;
  /* Optional: ensure it's visually like other badges */
  border: none !important;
}

/* If the badge is ever a link */
a.badge.badge-olive:hover,
a.badge.badge-olive:focus {
  color: #fff !important;
}


</style>


@php
// url for PDFviewer. Ensure the PDF URL is correctly formed
    $rfiles=explode(';',$book->rfiles);
@endphp

<script>
  // Base path to PDF.js viewer page
  var viewerBase = @json(config('app.url') . '/lib/pdf.js/web/');

  function buildViewerUrl(rf, rid, start, end) {
    // If you need to pass the actual PDF file, set ?file=<encoded-pdf-url>
    // Your app seems to use rf/rid to resolve the file server-side.
    var q = '?file='
          + '&rf=' + encodeURIComponent(rf)
          + '&rid=' + encodeURIComponent(rid)
          + '&start=' + encodeURIComponent(start)
          + '&end=' + encodeURIComponent(end);

    // Tell PDF.js which page to start on via hash
    var hash = '#page=' + encodeURIComponent(start);

    return viewerBase + q + hash;
  }


  // The saved history is keyed by ToC idx, not by a physical PDF page.
  // Keep navigation in DOM/ToC order, including single-page and multi-page entries.
  let mbActiveTocButton = null;
  function mbTocEntries() {
    return Array.from(document.querySelectorAll('#tocAccordion button[onclick="goToPage(this)"]')).filter(button => {
      const start = Number(button.getAttribute('data-start') || button.getAttribute('data-page'));
      const end = Number(button.getAttribute('data-end') || start);
      return Number.isInteger(start) && start > 0 && Number.isInteger(end) && end >= start;
    });
  }
  @if($mbRememberToc)
  const mbPositionUrl = @json($mbPositionUrl);
  const mbPositionCsrf = @json(csrf_token());
  let mbResumeButton = null;
  let mbPositionQueue = Promise.resolve();

  function mbMarkResume(button, scroll = false) {
    if (!button || !mbTocEntries().includes(button)) return;
    document.querySelectorAll('#tocAccordion .mb-resume-row').forEach(row => row.classList.remove('mb-resume-row'));
    document.querySelectorAll('#tocAccordion .mb-resume-badge').forEach(badge => badge.remove());
    mbResumeButton = button;
    const row = button.closest('.list-group-item, .card-header');
    if (!row) return;
    row.classList.add('mb-resume-row');
    const badge = document.createElement('span');
    badge.className = 'badge badge-info ml-1 mb-resume-badge';
    badge.textContent = @json(__('Last opened'));
    const label = row.matches('.card-header') ? row.querySelector('h5').firstElementChild : row.firstElementChild;
    if (label) label.appendChild(badge);
    if (scroll) {
      const collapse = row.closest('.collapse');
      if (collapse && !collapse.classList.contains('show')) {
        $(collapse).one('shown.bs.collapse', () => row.scrollIntoView({block:'center'})).collapse('show');
      } else {
        row.scrollIntoView({block:'center'});
      }
    }
  }

  function mbSaveResume(button) {
    if (!mbTocEntries().includes(button)) return;
    mbMarkResume(button);
    const idx = Number(button.dataset.idx);
    if (!Number.isInteger(idx) || idx < 0) return;
    // Serialize rapid previous/next clicks so the last selected section wins.
    mbPositionQueue = mbPositionQueue.then(() => fetch(mbPositionUrl, {
      method: 'POST', credentials: 'same-origin', keepalive: true,
      headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':mbPositionCsrf},
      body: JSON.stringify({idx: idx})
    })).then(response => {
      if (!response.ok || response.redirected) throw new Error('HTTP ' + response.status);
    }).catch(error => console.warn('Unable to save reading position:', error));
  }
  @endif

  function mbAdjacentToc(delta) {
    const entries = mbTocEntries();
    const index = entries.indexOf(mbActiveTocButton);
    return index < 0 ? null : entries[index + delta] || null;
  }
  function mbUpdateTocControls() {
    const previous = document.getElementById('mbPrevToc');
    const next = document.getElementById('mbNextToc');
    if (previous) previous.disabled = mbStatusPending || !mbAdjacentToc(-1);
    if (next) next.disabled = mbStatusPending || !mbAdjacentToc(1);
  }
  function mbMoveToc(delta) {
    if (mbStatusPending || $('#summarySheet').hasClass('show')) return;
    const target = mbAdjacentToc(delta);
    if (!target) return;
    goToPage(target);
  }
  function mbAddTocControls() {
    const group = document.createElement('span');
    group.className = 'btn-group btn-group-sm ml-2 align-items-center';
    const previous = document.createElement('button');
    previous.type = 'button'; previous.id = 'mbPrevToc';
    previous.className = 'btn btn-outline-primary';
    previous.textContent = '<<';
    previous.title = @json(__('Previous Section'));
    previous.setAttribute('aria-label', previous.title);
    previous.onclick = () => mbMoveToc(-1);
    const next = document.createElement('button');
    next.type = 'button'; next.id = 'mbNextToc';
    next.className = 'btn btn-outline-primary';
    next.textContent = '>>';
    next.title = @json(__('Next Section'));
    next.setAttribute('aria-label', next.title);
    next.onclick = () => mbMoveToc(1);
    group.append(previous, next);
    document.getElementById('fullscreenModalLabel').appendChild(group);
    mbUpdateTocControls();
  }

  function goToPage(button) {
    if (mbStatusPending) return;
    mbActiveTocButton = button;
    @if($mbRememberToc)
    mbSaveResume(button);
    @endif
    // Read attributes
    var idx = button.getAttribute('data-idx');
    var page  = button.getAttribute('data-page');   // single anchor page
    var start = button.getAttribute('data-start') || page;
    var end   = button.getAttribute('data-end')   || page;
    var rf    = button.getAttribute('data-rf');
    var rid   = button.getAttribute('data-rid');
    var start_time   = button.getAttribute('data-start_time');
    var end_time   = button.getAttribute('data-end_time');
    var status   = button.getAttribute('data-status');

    // console.log("Go to page:", "idx", idx, "Page:", page, "Start:", start, "End:", end, "RF:", rf, "RID:", rid, "Status:", status, "start_time", start_time, "end_time", end_time); // debugging

    // Keep values on the modal instance for the lifecycle
    $('#fullscreenModal').appendTo(document.body).data({ idx:idx, page: page, start: start, end: end, rf: rf, rid: rid, status: status, start_time: start_time, end_time: end_time });

    const $readerModal = $('#fullscreenModal');
    function renderActiveToc() {
        var data = $readerModal.data();
        var viewerUrl = buildViewerUrl(data.rf, data.rid, data.start, data.end);

        const frame = document.getElementById('pdfIframe');
        frame.dataset.mbLoading = '1';
        frame.onload = function () { delete frame.dataset.mbLoading; };
        frame.src = viewerUrl;
        document.getElementById('fullscreenModalLabel').textContent =
          (data.start === data.end)
            ? (@json(__('Page')) + ' ' + data.start)
            : (@json(__('Pages')) + ' ' + data.start + '–' + data.end);

        const entryTitle = button.getAttribute('data-mb-toc-title');
        if (entryTitle) {
          const title = document.createElement('span');
          title.className = 'small text-muted mb-toc-title';
          title.title = entryTitle;
          title.textContent = entryTitle;
          document.getElementById('fullscreenModalLabel').appendChild(title);
        }
        document.getElementById('fullscreenModalLabel').innerHTML +=
            " <img src='{{ config('app.url','/mindbridger') }}/image/ai-assistant.png' " +
            " class='zoom img-icon-pointer ml-2' alt='{{ __('AI Assistant') }}' " +
            " data-toggle='modal' data-target='#aiModal' " +
            " data-rid='{{ $book->rid }}' data-start='" + start +"' data-end='" + end + "'> ";
        
            
      @if($historyTocMode)
        document.getElementById('fullscreenModalLabel').innerHTML +=
            " <button id='startButton' type='button' class='btn btn-sm btn-primary ml-2' onClick=section_status_change('in_progress')>{{ __('Start Reading') }}</button>";
        document.getElementById('fullscreenModalLabel').innerHTML +=
            " <button id='finishButton' type='button' class='btn btn-sm btn-warning ml-2' onClick=section_status_change('completed')>{{ __('Finish') }}</button>";
        
        document.getElementById('fullscreenModalLabel').innerHTML +=
            " <button id='resetButton' type='button' class='btn btn-sm btn-danger ml-2' style='display:none;' onClick=section_status_change('none')>{{ __('Reset') }}</button>";

        document.getElementById('fullscreenModalLabel').innerHTML +=
            " <span id='mbSectionTimes' class='small ml-2'></span>";
        mbRenderSectionStatus();

        document.getElementById('fullscreenModalLabel').innerHTML +=
            " <button id='openSummaryBtn' type='button' class='btn btn-olive btn-sm ml-2' onclick='openSummarySheet()'>" +
            "   <i class=\"fas fa-pen mr-1\"></i>{{ __('Write Summary') }}" +
            " </button>";

      @endif

        // Add the v4 bilingual selector next to the existing AI icon only after
        // the Start/Finish/Reset/Summary buttons have been rendered. This avoids
        // losing the selector when the legacy code uses innerHTML +=.
        const aiTrigger = document.querySelector('#fullscreenModalLabel img[data-target="#aiModal"]');
        if (aiTrigger) {
        const langSelect = document.createElement('select');
        langSelect.id = 'bilingualTargetLanguage';
        langSelect.className = 'custom-select custom-select-sm ml-2';
        langSelect.style.cssText = 'width:132px;max-width:100%;min-width:0;vertical-align:middle;font-size:0.8rem;text-overflow:ellipsis;';
        langSelect.setAttribute('aria-label', @json(__('Choose bilingual translation language')));
        const languageChoices = [
            ['', '🌐 ' + @json(__('Bilingual read…'))],
            ['id', 'Indonesian / Bahasa Indonesia'],
            ['ko', 'Korean / 한국어'],
            ['en', 'English'],
            ['ar', 'Arabic / العربية'],
            ['bn', 'Bengali / বাংলা'],
            ['zh', 'Chinese / 中文'],
            ['fr', 'French / Français'],
            ['de', 'German / Deutsch'],
            ['hi', 'Hindi / हिन्दी'],
            ['it', 'Italian / Italiano'],
            ['ja', 'Japanese / 日本語'],
            ['jv', 'Javanese / ꦧꦱꦗꦮ'],
            ['ms', 'Malay / Bahasa Melayu'],
            ['mn', 'Mongolian / Монгол'],
            ['pt', 'Portuguese / Português'],
            ['pa', 'Punjabi / ਪੰਜਾਬੀ'],
            ['ru', 'Russian / Русский'],
            ['es', 'Spanish / Español'],
            ['ta', 'Tamil / தமிழ்'],
            ['te', 'Telugu / తెలుగు'],
            ['tr', 'Turkish / Türkçe'],
            ['ur', 'Urdu / اردو'],
            ['vi', 'Vietnamese / Tiếng Việt']
        ];
        languageChoices.forEach(([code, label]) => {
          const option = document.createElement('option');
          option.value = code;
          option.textContent = label;
          langSelect.appendChild(option);
        });
        // Put the current display language first, but do not preselect it:
        // selecting Indonesian must still fire "change" when the UI is Indonesian.
        const currentUiLang = String(@json($readerCurrentLocale)).toLowerCase().split(/[-_]/)[0];
        const preferredOption = Array.from(langSelect.options).find(o => o.value === currentUiLang);
        if (preferredOption) langSelect.insertBefore(preferredOption, langSelect.options[1]);
        langSelect.title = @json(__('Choose bilingual translation language')) + ' (' + currentUiLang + ')';
        langSelect.options[0].textContent = @json(__('Original only'));
        langSelect.options[0].value = 'original';
        langSelect.value = 'original';
        document.getElementById('mbTabLanguage').replaceChildren(langSelect);
        }
        @if($historyTocMode)
        mbRenderSectionStatus();
        @endif
        mbAddTocControls();
        $readerModal[0].dispatchEvent(new Event('mb-reader-section'));
    }
    $readerModal.off('shown.bs.modal.pdf hidden.bs.modal.pdf')
      .on('shown.bs.modal.pdf', renderActiveToc)
      .on('hidden.bs.modal.pdf', function () {
        mbActiveTocButton = null;
        document.getElementById('pdfIframe').src = 'about:blank'; // free resources
        @if($mbRememberToc)
        if (mbResumeButton) mbMarkResume(mbResumeButton, true);
        @endif
      });
    // Switching entries loads only the new PDF range, keeping the modal open.
    if ($readerModal.hasClass('show')) {
        $('#summaryText').removeData('fetch-token');
        renderActiveToc();
    } else {
        $readerModal.modal('show');
    }
  }

// Update the modal controls and ToC from the authoritative saved JSON.
  let mbStatusPending = false;
  // Count calendar days in the Laravel application's timezone. For a completed
  // section, freeze the count at its saved completion date.
  function mbDateDay(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''));
    if (!match) return null;
    const date = new Date(Date.UTC(+match[1], +match[2] - 1, +match[3]));
    if (date.getUTCFullYear() !== +match[1] || date.getUTCMonth() !== +match[2] - 1 || date.getUTCDate() !== +match[3]) return null;
    return date.getTime() / 86400000;
  }
  function mbTodayDay() {
    const timezone = @json(config('app.timezone'));
    try {
      const parts = new Intl.DateTimeFormat('en-CA', {timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit'}).formatToParts(new Date());
      const get = type => parts.find(part => part.type === type).value;
      return mbDateDay(get('year') + '-' + get('month') + '-' + get('day'));
    } catch (error) {
      const now = new Date();
      return Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()) / 86400000;
    }
  }
  function mbRenderSectionStatus() {
    const data = $('#fullscreenModal').data();
    const status = data.status || 'none';
    $('#startButton').toggle(status === 'none');
    $('#finishButton').toggle(status === 'in_progress');
    $('#resetButton').toggle(status === 'completed');
    const start = mbDateDay(data.start_time);
    const end = status === 'completed' ? mbDateDay(data.end_time) : mbTodayDay();
    const days = start === null || end === null ? null : Math.max(0, end - start);
    $('#mbSectionTimes').text(status !== 'none' && days !== null
        ? @json(__('Elapsed days: :days')).replace(':days', String(days)) : '')
      .attr('title', [data.start_time, data.end_time].filter(Boolean).join(' – '));
    $('#startButton, #finishButton, #resetButton').prop('disabled', mbStatusPending);
    mbUpdateTocControls();
  }
  function mbApplySectionStatus(idx, section) {
    const state = {
      status: section.status || 'none',
      start_time: section.start_time || '',
      end_time: section.end_time || ''
    };
    $('#tocAccordion button[data-idx]').filter(function () {
      return String(this.getAttribute('data-idx')) === String(idx);
    }).each(function () {
      Object.keys(state).forEach(key => {
        $(this).attr('data-' + key, state[key]).data(key, state[key]);
      });
    });
    $('#tocAccordion [data-mb-status-idx]').filter(function () {
      return String(this.getAttribute('data-mb-status-idx')) === String(idx);
    }).each(function () {
      $(this).removeClass('badge-warning badge-success')
        .addClass(state.status === 'in_progress' ? 'badge-warning' : state.status === 'completed' ? 'badge-success' : '')
        .text(state.status === 'in_progress' ? @json(__('Reading..')) : state.status === 'completed' ? @json(__('Done :)')) : '');
    });
    const $modal = $('#fullscreenModal');
    if (String($modal.data('idx')) === String(idx)) {
      $modal.data(state);
      mbRenderSectionStatus();
    }
  }
  function section_status_change(st) {
    if (mbStatusPending) return;
    const idx = $('#fullscreenModal').data('idx');
    if (idx == null || idx === '') return;
    if (st === 'none' && !confirm(@json(__('Do you want to reset the section status?')))) return;
    mbStatusPending = true;
    mbRenderSectionStatus();
    $.ajax({
      url: "{{ route('reading_history.section_set_status', ['book' => $book->id]) }}",
      type: 'POST',
      dataType: 'json',
      data: { _token: @json(csrf_token()), idx: idx, status: st },
      success: function (response) {
        let history = response.history && response.history.historyData;
        if (typeof history === 'string') {
          try { history = JSON.parse(history); } catch (error) { history = null; }
        }
        const section = history && history[idx];
        if (!response.success || !section || section.status !== st) {
          alert(@json(__('Error updating section status.')));
          return;
        }
        mbApplySectionStatus(idx, section);
      },
      error: function (xhr) {
        console.error(xhr.responseText);
        alert(@json(__('Error updating section status.')));
      },
      complete: function () {
        mbStatusPending = false;
        mbRenderSectionStatus();
      }
    });
  }
</script>

<script>
  // Restore the ToC as soon as the document is ready, independently of slow
  // cover images, external fonts, or other resources. Explicit idx links still
  // open the reader, while ordinary returns only scroll to the saved row.
  (function () {
    let userInteracted = false;
    let resumeTarget = null;
    let initialized = false;
    const afterLayout = fn => requestAnimationFrame(() => requestAnimationFrame(fn));
    const markInteraction = () => { userInteracted = true; };
    ['pointerdown', 'touchstart', 'wheel', 'keydown'].forEach(type => {
      window.addEventListener(type, markInteraction, {once: true, passive: true});
    });

    function restore() {
      if (initialized) return;
      initialized = true;
      const explicitIdx = new URLSearchParams(window.location.search).get('idx');
      if (explicitIdx !== null) {
        const button = mbTocEntries().find(b => b.dataset.idx === explicitIdx);
        if (button) { goToPage(button); return; }
      }

      @if($mbRememberToc)
      const savedIdx = @json($mbResumeIdx);
      if (savedIdx === null || userInteracted) return;
      resumeTarget = mbTocEntries().find(b => b.dataset.idx === String(savedIdx)) || null;
      if (resumeTarget) {
        afterLayout(() => {
          if (!userInteracted && !mbActiveTocButton) mbMarkResume(resumeTarget, true);
        });
      }
      @endif
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', restore, {once: true});
    } else {
      restore();
    }

    @if($mbRememberToc)
    // Re-align after late-loading assets or browser scroll restoration, without
    // overriding intentional scrolling or opening the PDF/bilingual modal.
    window.addEventListener('pageshow', event => {
      if (event.persisted || !resumeTarget) return;
      afterLayout(() => {
        if (!userInteracted && !mbActiveTocButton && resumeTarget) {
          const row = resumeTarget.closest('.list-group-item, .card-header');
          const rect = row && row.getBoundingClientRect();
          if (rect && (rect.top < 0 || rect.bottom > window.innerHeight)) {
            mbMarkResume(resumeTarget, true);
          }
        }
      });
    });
    @endif
  })();
</script>

<script>
  // For summary bottom sheet
  // Open the sheet: pulls current start/end from the fullscreenModal data set in goToPage()
  function openSummarySheet() {
    const $modal = $('#fullscreenModal');
    const data   = $modal.data() || {};
    const start  = data.start || data.page || '';
    const end    = data.end   || data.page || '';
    const rid    = data.rid;

    // label
    const rangeText = (String(start) === String(end)) ? ('p. ' + start) : ('pp. ' + start + '–' + end);
    document.getElementById('summaryPageRange').textContent = rangeText;

    const key = summaryKey(rid, start, end);
    const cached = summaryCache.get(key);

    // If we have a cached draft (dirty or not), use it and don't fetch (unless marked stale and not dirty)
    if (cached) {
      $('#summaryText').val(cached.text || '');
      // If stale but not dirty, refresh from server in the background and only replace if user hasn't typed meanwhile.
      if (cached.stale && !cached.dirty) {
        const token = Date.now().toString();
        $('#summaryText').data('fetch-token', token);

        $.get("{{ route('reading_history.section_summary.get', ['book' => $book->id]) }}", { start, end })
          .done(function(res){
            const txt = (res && typeof res.summary === 'string') ? res.summary : '';
            const current = summaryCache.get(key) || { text:'', dirty:false, stale:false };
            // Only update if still not dirty and token matches (user didn't type)
            if (!current.dirty && $('#summaryText').data('fetch-token') === token) {
              summaryCache.set(key, { text: txt, dirty: false, stale: false });
              $('#summaryText').val(txt);
            }
          })
          .always(function(){
            $('#summaryText').removeData('fetch-token');
          });
      }

      showSummarySheetUI();
      return;
    }

    // No cache: set empty while fetching first time
    $('#summaryText').val('');
    const token = Date.now().toString();
    $('#summaryText').data('fetch-token', token);

    $.get("{{ route('reading_history.section_summary.get', ['book' => $book->id]) }}", { start, end })
      .done(function(res){
        const txt = (res && typeof res.summary === 'string') ? res.summary : '';
        // set as fresh (not dirty, not stale)
        summaryCache.set(key, { text: txt, dirty: false, stale: false });
        // only write if same request
        if ($('#summaryText').data('fetch-token') === token) {
          $('#summaryText').val(txt);
        }
      })
      .fail(function(){
        summaryCache.set(key, { text: '', dirty: false, stale: false });
      })
      .always(function(){
        $('#summaryText').removeData('fetch-token');
      });

    showSummarySheetUI();

    function showSummarySheetUI() {
      document.getElementById('summarySheetBackdrop').style.display = 'block';
      document.getElementById('summarySheet').classList.add('show');
      document.getElementById('summarySheet').setAttribute('aria-hidden', 'false');
      setTimeout(() => document.getElementById('summaryText').focus(), 120);
    }
  }

  function closeSummarySheet() {
    document.getElementById('summarySheet').classList.remove('show');
    document.getElementById('summarySheet').setAttribute('aria-hidden', 'true');
    document.getElementById('summarySheetBackdrop').style.display = 'none';
    // NOTE: we DO NOT clear textarea here; cache already holds the current text (dirty)
  }

  // Simple draft saver (front-end only). Wire to your API later.
  function saveSummaryDraft() {
    var $modal = $('#fullscreenModal');
    var data = $modal.data() || {};
    var start = data.start || data.page || '';
    var end   = data.end   || data.page || '';
    var text  = $('#summaryText').val().trim();

    $.post("{{ route('reading_history.section_summary.store', ['book' => $book->id]) }}", {
        _token: "{{ csrf_token() }}",
        start: start,
        end: end,
        summary: text
    }).done(function(res){
        // toast/feedback here...
        closeSummarySheet();
    }).fail(function(xhr){
        alert('Failed to save summary: ' + (xhr.responseJSON?.error || xhr.statusText));
    });
  }


  // Optional helper if you want per-section caching
  function summaryCacheKey(rid, start, end) {
    return 'summary:' + (rid || 'rid') + ':' + (start || 's') + '-' + (end || 'e');
  }

  // Ensure sheet closes when the fullscreen modal closes
  $(document).on('hidden.bs.modal', '#fullscreenModal', function () {
    closeSummarySheet();
  });


  // Per-section cache: key => { text: string, stale: boolean }
  const summaryCache = new Map();
  function summaryKey(rid, start, end) {
    return `${rid || 'rid'}:${start || 's'}-${end || 'e'}`;
  }
  

    // Attach once
  $(document).ready(function () {
    $('#summaryText').on('input', function () {
      const $modal = $('#fullscreenModal');
      const data   = $modal.data() || {};
      const rid    = data.rid;
      const start  = data.start || data.page || '';
      const end    = data.end   || data.page || '';
      const key    = summaryKey(rid, start, end);

      const existing = summaryCache.get(key) || { text: '', dirty: false, stale: false };
      summaryCache.set(key, { text: this.value, dirty: true, stale: existing.stale });
    });
  });

   // Called by the summary badge
  function openSectionAndSummary(btn) {
    // mark this click as "also open the summary editor"
    btn.setAttribute('data-open-summary', '1');
    goToPage(btn);
  }
</script>

<!-- top icons and buttons -->
<div class="container mt-0">
    <div class="row">
        <div class="col-12">
            <div class="book-content-wrapper">
                <div class="book-header d-flex justify-content-start align-items-center">

                @if(Auth::check() && !$isAdmin)
                    <!-- Reading Time Information -->
                    @if($isEresource)
                      <label>
                        @php
                            if(empty($readingHistory) || $readingHistory->startable()) {
                                $sButtonDisplay="inline";
                                $sButtonEnalbed = "";
                            }
                            else {
                                $sButtonDisplay="none";
                                $sButtonEnalbed = "disabled";
                            }
                        @endphp       
                        
                        <button type="button" style="display:{{$sButtonDisplay}};" id="startReadingButton" {{$sButtonEnalbed}}
                            class="btn btn-sm btn-warning ml-2">
                            {{ __('Start Reading') }}
                        </button>

                        @php
                            if(!empty($readingHistory) && $readingHistory->finishable())
                                $fButtonDisplay="inline";
                            else $fButtonDisplay="none";
                        @endphp
                        <span class="badge badge-info" style="display:{{$fButtonDisplay}};">
                            {{ __('In Progress') }}
                        </span>
                        <button type="button" style="display:{{$fButtonDisplay}};" id="finishReadingButton"
                                class="btn btn-sm btn-danger ml-2">
                            {{ __('Finish Reading') }}
                        </button>

                      </label>
                      @if(!empty($readingHistory) && $readingHistory->status == 'completed')
                      <label>     
                        <span class="badge badge-success">
                            {{ __('Finished') }}
                        </span>
                      </label>
                      <label>
                        <button type="button" id="resetReadingButton"
                                class="btn btn-sm btn-danger ml-2">
                            {{ __('Reset') }}
                        </button>
                      </label>
                      @endif
                    
                      <!-- My Reading History Button and Modal -->
                      <label>
                        <a href="{{ route('book.show', ['book' => $book->id]) }}" class="resource-link">
                            <button type="button" id="myReadingButton"
                                class="btn btn-sm btn-primary ml-2" style="background-color: #F0F; color: #fff;">
                                {{ __('Back to Book Main Page') }}
                            </button>
                        </a>
                      </label>

                      <label>
                        <img src='{{ config('app.url','/mindbridger') }}/image/ai-assistant.png' 
                            class='zoom img-icon-pointer ml-2' alt='AI Assistant' style='margine-left:10px;'
                            data-toggle="modal"
                            data-target="#metaModal"
                            data-book-id="{{ $book->id }}" title="{{ __('Book Info (AI)') }}"> 
                      </label>
                      
                      <script>
                        let auto_toc_exist = false;
                        @if(!empty($book->auto_toc))
                            auto_toc_exist = true;
                        @endif
                        $(document).ready(function () {
                            $('#startReadingButton').on('click', function () {
                                if(!auto_toc_exist) {
                                    alert("{{__('Table of Contents is not available for this book. Please generate one first.')}}");
                                    return false; // Prevent further action
                                }
                                if(confirm("{{__("Do you want to start reading this book?")}}")) {
                                    $.ajax({
                                        url: "{{ route('reading_history.set_status', ['book' => $book->id]) }}",
                                        type: "POST",
                                        data: {
                                            status: "in_progress",
                                            operation: "create_history",
                                            book_id: "{{ $book->id }}",
                                            _token: "{{ csrf_token() }}"
                                        },
                                        success: function (response) {
                                            if (response.success) {
                                                console.log("Success:", response);
                                                document.getElementById('startReadingButton').style.display = 'none';
                                                document.getElementById('finishReadingButton').style.display = 'inline';
                                                document.getElementById('eshelf-checkbox').checked=true;
                                                toggleEshelf(document.getElementById('eshelf-checkbox'));
                      
                                                window.location.href = window.location.pathname; // clear section window qeury 
                                            
                                                /* alert("Let's start reading!"); */
                                            } else {
                                                console.warn("Unexpected response:", response);
                                                document.getElementById('startReadingButton').style.display = 'inline';
                                                document.getElementById('finishReadingButton').style.display = 'none';
                                                alert("Failed to update status.");
                                            }
                                        },
                                        error: function (xhr) {
                                            console.error("Error:", xhr.responseText);
                                            document.getElementById('startReadingButton').style.display = 'inline';
                                            document.getElementById('finishReadingButton').style.display = 'none';
                                            alert("Something went wrong!");
                                        }
                                    });
                                } else {
                                    return false; // User cancelled
                                }
                            });

                            $('#finishReadingButton').on('click', function () {
                                if(confirm("{{__("Do you want to finish reading this book?")}}")) {
                                    $.ajax({
                                        url: "{{ route('reading_history.set_status', ['book' => $book->id]) }}",
                                        type: "POST",
                                        data: {
                                            status: "completed",
                                            book_id: "{{ $book->id }}",
                                            _token: "{{ csrf_token() }}"
                                        },
                                        success: function (response) {
                                            if (response.success) {
                                                console.log("Success:", response);
                                                document.getElementById('finishReadingButton').style.display = 'none';
                                                /* alert("Reading finished!"); */
                                                window.location.href = window.location.pathname; // clear section window qeury 
                                            } else {
                                                console.warn("Unexpected response:", response);
                                                document.getElementById('finishReadingButton').style.display = 'inline';
                                                alert("Failed to update status.");
                                            }
                                        },
                                        error: function (xhr) {
                                            console.error("Error:", xhr.responseText);
                                            document.getElementById('finishReadingButton').style.display = 'inline';
                                            alert("Something went wrong!");
                                        }
                                    });
                                }
                            });


                            $('#resetReadingButton').on('click', function () {
                                if(confirm("{{__("Do you want to reset reading history of the book? All reading history except summary will be lost!")}}")) {
                                    $.ajax({
                                        url: "{{ route('reading_history.reset', ['book' => $book->id]) }}",
                                        type: "POST",
                                        data: {
                                            book_id: "{{ $book->id }}",
                                            _token: "{{ csrf_token() }}"
                                        },
                                        success: function (response) {
                                            if (response.success) {
                                                console.log("Success:", response);
                                                document.getElementById('resetReadingButton').style.display = 'none';
                                                /* alert("Reading finished!"); */
                                                window.location.href = window.location.pathname; // clear section window qeury 
                                            } else {
                                                console.warn("Unexpected response:", response);
                                                document.getElementById('resetReadingButton').style.display = 'inline';
                                                alert("Failed to update status.");
                                            }
                                        },
                                        error: function (xhr) {
                                            console.error("Error:", xhr.responseText);
                                            document.getElementById('resetReadingButton').style.display = 'inline';
                                            alert("Something went wrong!");
                                        }
                                    });
                                }
                            });
                        });

                      </script>
                    @endif  

                    <script>
                        let isFavorited = false;
                        let isEshelfOn = false;

                        $.get("{{ route('book.favorite.check', ['book' => $book->id]) }}")
                            .done(function (response) {
                                if (response.favorited) {
                                    isFavorited = true;
                                $('#favorite-icon').removeClass('far').addClass('fas'); // filled
                                    $('#favorite-checkbox').prop('checked', true);
                                }
                        });

                        $(document).ready(function () {
                            if (isFavorited) {
                                $('#favorite-checkbox').prop('checked', true);
                            $('#favorite-icon').removeClass('far').addClass('fas'); // filled
                        } else {
                            $('#favorite-checkbox').prop('checked', false);
                            $('#favorite-icon').removeClass('fas').addClass('far'); // outline
                            }
                        });

                        // For My E-Shelf
                        $.get("{{ route('book.eshelf.check', ['book' => $book->id]) }}")
                            .done(function (response) {
                                if (response.isMyEshelf) {
                                    $('#eshelf-checkbox').prop('checked', true);
                            $('#eshelf-icon').removeClass('far').addClass('fas');
                        } else {
                            $('#eshelf-checkbox').prop('checked', false);
                            $('#eshelf-icon').removeClass('fas').addClass('far');
                                }
                            });

                        $(document).ready(function () {
                            if (isEshelfOn) {
                                $('#eshelf-checkbox').prop('checked', true);
                            $('#eshelf-icon').removeClass('far').addClass('fas');
                        } else {
                            $('#eshelf-checkbox').prop('checked', false);
                            $('#eshelf-icon').removeClass('fas').addClass('far');
                            }
                        });

                        function toggleFavorite(checkbox) {
                            let isChecked = checkbox.checked;
                            let icon = $('#favorite-icon');

                            if (isChecked) { // add favorite
                                icon.removeClass('far').addClass('fas'); // solid heart
                                    $.post("{{ route('book.favorite.store', ['book' => $book->id]) }}", {
                                        _token: '{{ csrf_token() }}'
                                    });

                                $('#favModal').modal('show');
                                setTimeout(() => {
                                    $('#favModal').modal('hide');
                                }, 1000); // auto-hide after 2s

                            } else { // remove favorite
                                icon.removeClass('fas').addClass('far'); // outline heart
                                    $.ajax({
                                        url: "{{ route('book.favorite.remove', ['book' => $book->id]) }}",
                                        type: 'DELETE',
                                        data: { _token: '{{ csrf_token() }}' }
                                    });

                                $('#favModalD').modal('show');
                                setTimeout(() => {
                                    $('#favModalD').modal('hide');
                                }, 1000); // auto-hide after 2s
                            }
                        }  

                        function toggleEshelf(checkbox) {
                            let icon = $('#eshelf-icon');
                            
                            if (checkbox.checked) { // add to e-shelf
                                icon.removeClass('far fa-bookmark').addClass('fas fa-bookmark'); // solid bookmark
                                $.post("{{ route('book.eshelf.store', ['book' => $book->id]) }}", {
                                    _token: '{{ csrf_token() }}'
                                });
                                $('#eshelfModal').modal('show');
                                setTimeout(() => {
                                    $('#eshelfModal').modal('hide');
                                }, 1000);
                            } else { // remove from e-shelf
                                icon.removeClass('fas fa-bookmark').addClass('far fa-bookmark'); // outline bookmark
                                $.ajax({
                                    url: "{{ route('book.eshelf.remove', ['book' => $book->id]) }}",
                                    type: 'DELETE',
                                    data: { _token: '{{ csrf_token() }}' }
                                });
                                $('#eshelfModalD').modal('show');
                                setTimeout(() => {
                                    $('#eshelfModalD').modal('hide');
                                }, 1000);
                            }
                        }
                    </script>

                @endif
            </div> <!-- end of <div class="book-content-wrapper"> -->
        </div> 
    </div>
</div>
<!-- end of top icons and buttons -->

<!-- Small Modals -->  
<div class="container mt-0">
    <div class="row">
        <div class="col-12">     
          <!-- Reset Warning Modal -->
            <div class="modal fade" id="resetWarningModal" tabindex="-1" role="dialog" aria-labelledby="resetWarningModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="resetWarningModalLabel">
                                <i class="fas fa-exclamation-triangle text-warning mr-2"></i>경고
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body text-center">
                            <p class="mb-0">
                                <i class="fas fa-exclamation-triangle text-warning" style="font-size: 3rem;"></i>
                            </p>
                            <h5 class="mt-3 text-warning">{{__("All reading history will be deleted")}}</h5>
                            <p class="text-muted">모든 독서 기록이 삭제됩니다. 계속하시겠습니까?</p>
                        </div>
                        <div class="modal-footer justify-content-center">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">취소</button>
                            <button type="button" class="btn btn-danger" onclick="resetReading()">
                                <i class="fas fa-trash mr-1"></i>삭제
                            </button>
                        </div>
                    </div>
                </div>
            </div>
          <!-- End of Reset Warning Modal -->
        </div>
    </div>
</div>
<!-- End of Small Modals -->

<!-- Book Body -->
<div class="container mt-0">
  <form method="POST" name='form1' id='pform' action="{{config('app.url','/mindbridger')."/book/".$book->id}}" enctype="multipart/form-data">
    @csrf 
    <input type='hidden' name='_method' value='PUT'>
    <input type='hidden' name="progress_up_flag">                   
    <input type='hidden' name="id" value='{{$book->id}}'>
    <input type='hidden' name="del_file">  
    <div class="book-body">
        <div class="card-body col-12">
            <div class="d-flex justify-content-center">
                <h2 class="reading-title mb-4">{{__("My Reading History")}}</h2>
            </div>
            <div class="form-group row">
                <label for="title" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Title") }}</label>

                <div class="col-md-9">
                    <div class='container border-0 mt-0'>{{ $book->title }}</div>
                </div>
            </div>

            <div class="form-group row">
                <label for="author" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Author") }}</label>

                <div class="col-md-9">
                    <div class='form-control border-0'>{{ $book->author }}</div>
                </div>
            </div>

            <!-- ToC Display: Accordion -->
            <?php
                $userToC = !empty($tocOrigin) ? true : false; // whether ToC data exists from user's reading history
                $bookToC = !empty($book->auto_toc) ? true : false; 

                $theToC = $userToC ? $tocOrigin : ($bookToC ? $book->auto_toc : null);
            ?>

            @if($userToC || $bookToC)
            <?php // if there is ToC data of the user's reading history?>

                <div class="form-group row">
                    <label for="rtype" class="col-md-3 col-form-label text-md-right font-weight-bold">
                        {{ __("Table of Contents") }}
                    </label>

                    <div class="col-md-9">
                        <div class="accordion">
                            @php
                            // Get ToC from old input or model
                                $tocJson = $theToC ?? [];

                            $toc = is_array($tocJson) ? $tocJson : json_decode($tocJson, true) ?? [];

                            // Group: level 1 = chapters; attach following items with level > 1 as children until next level 1
                            $chapters = [];
                            $current = null;

                            foreach ($toc as $tocKey => $item) {
                                $item = [
                                    'idx' => $item['idx'] ?? $tocKey,
                                    'title' => $item['title'] ?? 'Untitled',
                                    'page'  => $item['page'] ?? ($item['start'] ?? null),   // legacy single page
                                    'start' => $item['start'] ?? ($item['page'] ?? null),
                                    'end'   => $item['end']   ?? ($item['page'] ?? null),
                                    'level' => $item['level'] ?? 1,
                                    'status' => $item['status'] ?? '',
                                    'start_time' => $item['start_time'] ?? '',
                                    'end_time' => $item['end_time'] ?? '',
                                    'summary' => $item['summary'] ?? '',
                                ];

                                if ($item['level'] <= 1) {
                                    if ($current) $chapters[] = $current;

                                    $current = [
                                        'idx' =>    $item['idx'],
                                        'title'    => $item['title'],
                                        'page'     => $item['page'] ?? ($item['start'] ?? null),
                                        'start'    => $item['start'],
                                        'end'      => $item['end'],
                                        'status' => $item['status'] ?? '',
                                        'start_time' => $item['start_time'] ?? '',
                                        'end_time' => $item['end_time'] ?? '',
                                        'children' => [],
                                        'summary' => $item['summary'] ?? '',
                                    ];
                                } else {
                                    if (!$current) { // in case JSON starts with > level 1
                                        $current = [
                                            'idx' => $item['idx'],
                                            'title'    => 'Chapter',
                                            'page'     => null,
                                            'start'    => null,
                                            'end'      => null,
                                            'status' => $item['status'] ?? '',
                                            'start_time' => $item['start_time'] ?? '',
                                            'end_time' => $item['end_time'] ?? '',
                                            'children' => [],
                                        ];
                                    }
                                    $current['children'][] = $item;
                                }
                            }
                            if ($current) $chapters[] = $current;

                            // Initially open only the chapter containing the selected
                            // ToC row. With no reading history, keep every chapter closed.
                            // Explicit idx links take priority over the saved bookmark.
                            $mbInitialChapter = null;
                            $mbExplicitIdx = request()->query('idx');
                            foreach ([$mbExplicitIdx, $mbResumeIdx] as $mbCandidateIdx) {
                                if (!is_string($mbCandidateIdx) && !is_int($mbCandidateIdx)) continue;
                                foreach ($chapters as $mbChapterKey => $mbChapter) {
                                    foreach (array_merge([$mbChapter], $mbChapter['children']) as $mbEntry) {
                                        if ((string) ($mbEntry['idx'] ?? '') !== (string) $mbCandidateIdx) continue;
                                        $mbEntryStart = (int) ($mbEntry['start'] ?? $mbEntry['page'] ?? 0);
                                        $mbEntryEnd = (int) ($mbEntry['end'] ?? $mbEntry['page'] ?? $mbEntryStart);
                                        if ($mbEntryStart < 1 || $mbEntryEnd < $mbEntryStart) continue;
                                        $mbInitialChapter = $mbChapterKey;
                                        break 3;
                                    }
                                }
                            }
                            @endphp
                        </div> <!-- end of accordion -->
                        
                        <!-- Fullscreen Modal: For the section of book -->
                        <div class="modal fade edge-to-edge" id="fullscreenModal" tabindex="-1" role="dialog"
                            aria-labelledby="fullscreenModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-fullscreen" role="document">
                                <div class="modal-content">
                                    <div class="mb-tabs-bar">
  <div role="tablist" aria-label="Reading view" class="mb-tabs">
    <button type="button" id="mbPdfTab" role="tab" aria-selected="true" aria-controls="mbPdfPanel">PDF</button>
    <button type="button" id="mbTextTab" role="tab" aria-selected="false" aria-controls="bilingualReaderModal" tabindex="-1">{{ __('Bilingual') }} <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px"><path d="M3 9h4l5-4v14l-5-4H3z" fill="currentColor"/><path d="M16 8a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14"/></svg><span class="sr-only"> + Audio</span></button>
  </div>
  <div id="mbTabLanguage"></div>
  <button type="button" class="mb-tabs-close" data-dismiss="modal" aria-label="{{ __('Close') }}">
    <span>{{ __('Close') }}</span><span class="mb-tabs-close-x" aria-hidden="true">&times;</span>
  </button>
</div>
<div id="mbPdfPanel" role="tabpanel" aria-labelledby="mbPdfTab">
<div class="modal-header py-2">
                                        <h5 class="modal-title" id="fullscreenModalLabel">Document Viewer</h5>
                                        <button type="button" class="mb-reader-close-btn" data-dismiss="modal" aria-label="Close PDF viewer">
                                            <span>{{ __('Close') }}</span><span class="close-x" aria-hidden="true">&times;</span>
                                        </button>
                                    </div>

                                    <div class="modal-body p-0">
                                        <!-- PDF.js iframe -->
                                        <iframe id="pdfIframe" title="PDF Viewer"
                                            style="width:100%; height:100%; border:0;" allow="fullscreen">
                                        </iframe>

                                        <!-- Bottom-sheet summary editor (lives inside fullscreenModal) -->
                                        <div id="summarySheetBackdrop" onclick="closeSummarySheet()"></div>

                                        <div id="summarySheet" aria-hidden="true">
                                            <div class="sheet-handle" role="presentation"></div>

                                            <div id="summarySheetHeader">
                                                <div>
                                                    <i class="fas fa-pen mr-2 text-muted"></i>
                                                    <strong>{{ __('Page Summary') }}</strong>
                                                    <small id="summaryPageRange" class="text-muted ml-2"></small>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="closeSummarySheet()">
                                                    {{ __('Close') }}
                                                </button>
                                            </div>

                                            <div id="summarySheetBody">
                                                <label for="summaryText" class="sr-only">{{ __('Write summary') }}</label>
                                                <textarea id="summaryText" class="form-control" placeholder="{{ __('Write a brief summary for this section/page...') }}"></textarea>
                                                <small id="summaryHelper" class="form-text text-muted mt-1">
                                                {{ __('Tip: Capture the main idea, key terms, and 1–2 insights.') }}
                                                </small>
                                            </div>

                                            <div id="summarySheetFooter">
                                                <button type="button" class="btn btn-light" onclick="closeSummarySheet()">{{ __('Cancel') }}</button>
                                                <button type="button" class="btn btn-success" onclick="saveSummaryDraft()">
                                                <i class="fas fa-save mr-1"></i>{{ __('Save Draft') }}
                                                </button>
                                            </div>
                                        </div>
                                        <!-- End of Bottom-sheet summary editor (lives inside fullscreenModal) -->                          
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                        <!-- End Fullscreen Modal: For the section of book -->

                        <div id="tocAccordion">
                            @foreach($chapters as $idx => $ch)
                                @php
                                    $collapseId = "tocCollapse{$idx}";
                                    $headingId  = "tocHeading{$idx}";
                                    $startPage  = $ch['start'] ?? $ch['page'];
                                    $endPage    = $ch['end'] ?? $ch['page'];
                                    $status    = $ch['status'] ?? '';
                                    $start_time  = $ch['start_time'] ?? '';
                                    $end_time    = $ch['end_time'] ?? '';
                                    $hasChildren = !empty($ch['children']);
                                    $mbChapterExpanded = $hasChildren && $mbInitialChapter === $idx;
                                    $summary = !empty($ch['summary']);
                                @endphp

                                <div class="card">
                                  <div class="card-header" id="{{ $headingId }}">
                                    <h5 class="mb-0 d-flex align-items-center justify-content-between">                      
                                        {{-- If chapter has children, make title clickable to expand --}}
                                        @if($hasChildren)
                                            <button class="btn btn-link{{ $mbChapterExpanded ? '' : ' collapsed' }}" type="button"  
                                                data-idx="{{ $ch['idx'] }}"
                                                data-toggle="collapse"
                                                data-target="#{{ $collapseId }}" 
                                                aria-expanded="{{ $mbChapterExpanded ? 'true' : 'false' }}" 
                                                aria-controls="{{ $collapseId }}"
                                                data-start="{{ $startPage }}"
                                                data-end="{{ $endPage }}"
                                                data-rf="{{ e($rfiles[0]) }}"
                                                data-rid="{{ e($book->rid) }}"
                                                data-status="{{ $status }}"
                                                data-start_time="{{ $start_time }}"
                                                data-end_time="{{ $end_time }}"
                                                data-summary="{{ $summary }}"
                                            >

                                                <span data-mb-status-idx="{{ $ch['idx'] }}" class="badge {{ $ch['status'] === 'in_progress' ? 'badge-warning' : ($ch['status'] === 'completed' ? 'badge-success' : '') }}">{{ $ch['status'] === 'in_progress' ? __('Reading..') : ($ch['status'] === 'completed' ? __('Done :)') : '') }}</span> {{ $ch['title'] }}
                                                <span class="badge badge-secondary ml-2">
                                                    @if($startPage !== $endPage)
                                                        pp. {{ $startPage }}–{{ $endPage }}
                                                    @else
                                                        p. {{ $startPage }}
                                                    @endif
                                                </span>
                                            </button>
                                        @else
                                            {{-- No children: plain text title, no toggle --}}
                                            <?php
                                           $summaryBadge = (!empty($ch['summary']))
                                            ? "<span class='badge badge-olive mr-1' data-toggle='tooltip' title='".__('Summary')."'>
                                                <i class='fas fa-file-lines'></i>
                                                <span class='sr-only'>".__('Summary')."</span>
                                                </span>"
                                            : "";

                                            if($ch['status'] == 'in_progress') {
                                                $badge = "<span class='badge badge-warning'>".__("Reading..")."</span>";
                                            } else if($ch['status'] == 'completed') {
                                                $badge = "<span class='badge badge-success'>".__("Done :)")."</span>";
                                            } else {
                                                $badge ="";
                                            }
                                            ?>
                                            <span class="btn" style="pointer-events: none; cursor: default;">
                                                {!! $summaryBadge !!} <span data-mb-status-idx="{{ $ch['idx'] }}" class="badge {{ $ch['status'] === 'in_progress' ? 'badge-warning' : ($ch['status'] === 'completed' ? 'badge-success' : '') }}">{{ $ch['status'] === 'in_progress' ? __('Reading..') : ($ch['status'] === 'completed' ? __('Done :)') : '') }}</span> {{ $ch['title'] }}
                                                <span class="badge badge-secondary ml-2">
                                                    @if($startPage !== $endPage)
                                                        pp. {{ $startPage }}–{{ $endPage }}
                                                    @else
                                                        p. {{ $startPage }}
                                                    @endif
                                                </span>
                                            </span>
                                        @endif

                                        {{-- Go to page button always available --}}
                                    
                                        @if(!is_null($ch['page']))
                                            <button type="button"
                                                class="btn btn-sm btn-primary ml-2"
                                                data-idx="{{ $ch['idx'] }}"
                                                data-start="{{ $startPage }}"
                                                data-end="{{ $endPage }}"
                                                data-rf="{{ e($rfiles[0]) }}"
                                                data-rid="{{ e($book->rid) }}"
                                                data-status="{{ $status }}"
                                                data-start_time="{{ $start_time }}"
                                                data-end_time="{{ $end_time }}"
                                                data-summary="{{ $summary }}"
                                                data-mb-toc-title="{{ $ch['title'] }}"
                                                onclick="goToPage(this)"
                                            >
                                                {{ __('Go to page') }}
                                            </button>
                                        @endif
                                    </h5>
                                  </div>
                                
                                {{-- Only render collapsible body if children exist --}}
                                @if($hasChildren)
                                  <div id="{{ $collapseId }}" class="collapse{{ $mbChapterExpanded ? ' show' : '' }}" aria-labelledby="{{ $headingId }}">
                                    <div class="card-body p-0">
                                        <ul class="list-group list-group-flush">
                                        @foreach($ch['children'] as $child)
                                            @php
                                            $cStart = $child['start'] ?? $child['page'];
                                            $cEnd   = $child['end'] ?? $child['page'];

                                            $summaryBadge = (!empty($child['summary']))
                                                ? "<span class='badge badge-olive mr-1' data-toggle='tooltip' title='".__('Summary')."'>
                                                    <i class='fas fa-file-lines'></i>
                                                    <span class='sr-only'>".__('Summary')."</span>
                                                    </span>"
                                                : "";
                                                
                                            if($child['status'] == 'in_progress') {
                                                $badge = "<span class='badge badge-warning'>".__("Reading..")."</span>";
                                            } else if($child['status'] == 'completed') {
                                                $badge = "<span class='badge badge-success'>".__("Done :)")."</span>";
                                            } else $badge ="";
                                            @endphp

                                            <li class="list-group-item d-flex align-items-center justify-content-between">
                                            <span>
                                                @if(($child['level'] ?? 2) > 2)
                                                <span class="text-muted mr-2" style="display:inline-block; width: {{ (($child['level']-2)*14) }}px;"></span>
                                                @endif
                                                {!! $summaryBadge !!} <span data-mb-status-idx="{{ $child['idx'] }}" class="badge {{ $child['status'] === 'in_progress' ? 'badge-warning' : ($child['status'] === 'completed' ? 'badge-success' : '') }}">{{ $child['status'] === 'in_progress' ? __('Reading..') : ($child['status'] === 'completed' ? __('Done :)') : '') }}</span> {{ $child['title'] }}
                                            </span>

                                            @if(!is_null($child['page']))
                                                <button type="button"
                                                    class="btn btn-outline-secondary btn-sm"
                                                    data-idx="{{ $child['idx'] }}"
                                                    data-start="{{ $cStart }}"
                                                    data-end="{{ $cEnd }}"
                                                    data-rf="{{ e($rfiles[0]) }}"
                                                    data-rid="{{ e($book->rid) }}"
                                                    data-status="{{ $child['status'] }}"
                                                    data-start_time="{{ $child['start_time'] }}"
                                                    data-end_time="{{ $child['end_time'] }}"
                                                    data-summary="{{ $child['summary'] }}"
                                                    data-mb-toc-title="{{ $child['title'] }}"
                                                    onclick="goToPage(this)"
                                                >
                                                @if($cStart !== $cEnd)
                                                    pp. {{ $cStart }}–{{ $cEnd }}
                                                @else
                                                    p. {{ $cStart }}
                                                @endif
                                                </button>
                                            @endif
                                            </li>
                                        @endforeach
                                        </ul>
                                    </div>
                                  </div>
                                @endif

                            </div>
                            @endforeach

                        </div>
                    </div>

                </div>

                @elseif(!empty($book->auto_toc))
                
                <?php // if there is ToC data of book?>
                <div class="form-group row">
                    <label for="rtype" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Table of Contents") }}</label>
                    <div class="col-md-9">
                        {{ __("Book ToC.") }}
                    </div>
                </div>
               
                <?php // end of if there is ToC data of book?>

                @else  <?php // no ToC?>
                
                <div class="form-group row">
                    <label for="rtype" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Table of Contents") }}</label>
                    <div class="col-md-9">
                        {{ __("No Table of Contents available.") }}
                    </div>
                </div>
            @endif
            <!-- End ToC Display: Accordion -->                          

            @if($isEresource)                
                <div class="form-group row">
                    <label for="e-Resources" class="col-md-3 col-form-label text-md-right font-weight-bold">
                        {{ __('e-Resources') }}                               
                    </label>
                    @if(Auth::check() || $book->e_res_af_login_yn!='Y') 
                    <div class="col-md-9">
                        <?PHP 
                            echo show_list_old_files($book,$perm,$book->rid);                                
                        ?>
                        <ol id='fileList'></ol>                               
                                                    
                    </div>
                    @elseif($book->e_resource_yn=='Y' && $book->e_res_af_login_yn=='Y')
                        <div class="col-md-9">
                        <span style='color:magenta;'>
                            {{__("Log in required")}}
                        </span>
                        </div>
                    @endif
                </div>
            @endif


                <div class="form-group row">
                    <label for="desc" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Description") }}</label>

                    <div class="col-md-9">
                        <div class='form-control-static overflow-auto' style='max-height:600px;min-height:100px;'>
                            <?=stripslashes($book->desc)?>
                        </div>                         
                    </div>
                </div>

                <div class="form-group row mb-0">
                    <div class="col-md-9 offset-md-4">                               
                        <button type="button" class="btn btn-success" onClick="window.history.back();">
                            {{ __('Go Back') }}
                        </button>
                    </div>                          
                </div>                                           
            </div>
        </div>
    </div>
  </form>

<style>
    #tocAccordion .mb-resume-row { background-color: #e8f4ff; box-shadow: inset 3px 0 #2581c4; }
    #tocAccordion .mb-resume-badge { white-space: nowrap; font-size: .75rem; }
</style>

<!-- AI Assistant Modal -->
<style>
    #aiModal { z-index: 2100; }
</style>
<div class="modal fade" id="aiModal" data-backdrop="false" tabindex="-1" role="dialog" aria-labelledby="aiModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-fullscreen" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="aiModalLabel">{{__("AI Assistant Notes")}}</h5>
        <button type="button" 
                class="btn btn-warning rounded-circle" 
                style="font-size: 1rem; padding: 0.25rem 0.5rem;" 
                data-dismiss="modal" 
                aria-label="{{ __('Close') }}">
        {{ __("Close") }}
        </button>
      </div>

      <div class="border-bottom bg-light px-3 py-2 d-flex flex-wrap align-items-center" style="gap: 10px;">
        <label for="aiAssistantMode" class="mb-0 font-weight-bold">{{ __('Mode') }}</label>
        <select id="aiAssistantMode" class="form-control form-control-sm" style="width: auto; min-width: 190px;">
          <option value="basic" selected>{{ __('Basic Mode') }} ({{ __(':count questions', ['count' => 5]) }})</option>
          <option value="advanced">{{ __('Advanced Mode') }} ({{ __(':count questions', ['count' => 10]) }})</option>
        </select>
      </div>

      <div class="modal-body" id="aiModalBody" aria-live="polite">
        <p class="text-muted">{{ __('Loading AI explanation...') }}</p>
      </div>

      <!-- ✅ Centered Refresh Button -->
      <div class="modal-footer d-flex justify-content-center">
        <button id="refreshAiBtn" class="btn btn-sm btn-outline-primary">
          ↻ {{ __("Refresh") }}
        </button>
        <button id="saveAiBtn" class="btn btn-sm btn-success" style="margin-left:10px;" disabled>
            💾 {{__("Save")}}
        </button>

        <button type="button" class="btn btn-sm btn-warning" data-dismiss="modal" style="margin-left:10px;">
            {{__("Close")}}
        </button>
      </div>
    </div>
  </div>
</div>

<script>
    // Keep the child modal above the fullscreen PDF reader.
    const $aiModal = $('#aiModal').appendTo(document.body);

    // AI Assistant: separate in-page cache by page range AND mode.
    const aiAssistantCache = new Map();
    let aiAssistantRequest = null;
    let aiAssistantGeneration = 0;
    let aiAssistantQuestions = [];

    function escapeAIText(value) {
        return $('<div>').text(String(value ?? '')).html();
    }

    function cancelAiAssistantRequest() {
        aiAssistantGeneration++;
        if (aiAssistantRequest) {
            aiAssistantRequest.abort();
            aiAssistantRequest = null;
        }
    }

    function renderAiAssistant(meta, mode) {
        const expected = mode === 'advanced' ? 10 : 5;
        if (!meta || !meta.explanation || !Array.isArray(meta.questions)
            || meta.questions.length !== expected
            || !meta.questions.every(q => q && typeof q.q === 'string' && typeof q.answer === 'boolean')) {
            $('#aiModalBody').html("<p class='text-danger'>" + escapeAIText(@json(__('AI returned incomplete notes. Please refresh and try again.'))) + "</p>");
            return false;
        }

        let explanation = `
            <div class="p-3">
                <h5 class="mb-3"><i class="fas fa-robot text-primary mr-2"></i>${escapeAIText(@json(__('AI explanation')))}</h5>
                <div class="border rounded p-3 bg-light mb-4">
                    <p style="white-space: pre-wrap;" class="mb-0">${escapeAIText(meta.explanation)}</p>
                </div>
            </div>`;
        let questionsHtml = `<h5>${escapeAIText(@json(__('True/False Questions')))} (${expected})</h5><ol>`;
        meta.questions.forEach((q, i) => {
            questionsHtml += `
                <li class="mb-3">
                    <span>${escapeAIText(q.q)}</span><br>
                    <button type="button" class="btn btn-sm btn-outline-success mr-2" onclick="checkAnswer(${i}, true)">${escapeAIText(@json(__('True')))}</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="checkAnswer(${i}, false)">${escapeAIText(@json(__('False')))}</button>
                    <div id="answerBox-${i}" class="mt-2" style="display:none;" role="status"></div>
                </li>`;
        });
        $('#aiModalBody').html(explanation + questionsHtml + "</ol>");
        aiAssistantQuestions = meta.questions;
        window.correctAnswers = meta.questions.map(q => q.answer);
        $('#saveAiBtn').prop('disabled', false);
        return true;
    }

    function fetchAiData(forceRefresh = false) {
        const $modal = $('#aiModal');
        const $body = $('#aiModalBody');
        const start = $modal.data('start');
        const end = $modal.data('end');
        const mode = $('#aiAssistantMode').val() === 'advanced' ? 'advanced' : 'basic';
        const key = `${start}:${end}:${mode}`;

        cancelAiAssistantRequest();
        const generation = aiAssistantGeneration;
        aiAssistantQuestions = [];
        window.correctAnswers = [];
        $('#saveAiBtn').prop('disabled', true);
        $('#refreshAiBtn').prop('disabled', false);

        if (!Number.isInteger(Number(start)) || !Number.isInteger(Number(end)) || Number(start) < 1 || Number(end) < Number(start)) {
            $body.html("<p class='text-danger'>" + escapeAIText(@json(__('Invalid page range.'))) + "</p>");
            return;
        }
        if (forceRefresh) aiAssistantCache.delete(key);
        if (aiAssistantCache.has(key) && renderAiAssistant(aiAssistantCache.get(key), mode)) return;

        $('#refreshAiBtn').prop('disabled', true);
        $body.html(`<div class="text-center text-muted py-4" role="status">
            <span class="spinner-border spinner-border-sm mr-2" aria-hidden="true"></span>
            ${escapeAIText(mode === 'advanced' ? @json(__('Generating detailed AI explanation and 10 questions...')) : @json(__('Generating AI explanation and 5 questions...')))}
        </div>`);

        aiAssistantRequest = $.ajax({
            url: "{{ route('reading_history.section_ai', $book->id) }}",
            type: 'POST',
            timeout: mode === 'advanced' ? 135000 : 105000,
            data: {
                _token: '{{ csrf_token() }}',
                start_page: start,
                end_page: end,
                mode: mode
            },
            success: function(response) {
                if (generation !== aiAssistantGeneration) return;
                if (!response || response.mode !== mode) {
                    $body.html("<p class='text-danger'>" + escapeAIText(@json(__('Unable to load the selected AI mode. Please refresh.'))) + "</p>");
                    return;
                }
                if (renderAiAssistant(response.meta_data, mode)) {
                    if (aiAssistantCache.size >= 12) {
                        aiAssistantCache.delete(aiAssistantCache.keys().next().value);
                    }
                    aiAssistantCache.set(key, response.meta_data);
                }
            },
            error: function(xhr, status) {
                if (generation !== aiAssistantGeneration || status === 'abort') return;
                const errors = {
                    ai_source_missing: @json(__('PDF Text is not available.')),
                    ai_configuration: @json(__('AI service configuration error. Please contact the administrator.')),
                    ai_model_unavailable: @json(__('The selected AI model is unavailable. Please contact the administrator.')),
                    ai_rate_limit: @json(__('AI request limit reached. Please try again later.')),
                    ai_quota: @json(__('AI service quota exhausted. Please contact the administrator.')),
                    ai_invalid_request: @json(__('AI service rejected the request. Please contact the administrator.')),
                    ai_connection: @json(__('AI connection failed or timed out. Please try again.')),
                    ai_incomplete: @json(__('AI returned incomplete notes. Please refresh and try again.')),
                    ai_refused: @json(__('AI could not generate notes for this passage.')),
                    ai_unavailable: @json(__('AI service is temporarily unavailable. Please try again later.'))
                };
                const code = xhr.responseJSON?.error_code;
                const message = (Object.prototype.hasOwnProperty.call(errors, code) ? errors[code] : null)
                    || (status === 'timeout' ? @json(__('AI request timed out. Please refresh and try again.'))
                    : xhr.status === 404 ? @json(__('PDF Text is not available.'))
                    : xhr.status === 403 ? @json(__('You do not have permission to read this resource.'))
                    : xhr.status === 422 ? @json(__('Invalid page range or AI mode.'))
                    : xhr.status === 429 ? errors.ai_rate_limit
                    : xhr.status === 503 || xhr.status === 502 ? errors.ai_unavailable
                    : xhr.status === 504 ? errors.ai_connection
                    : @json(__('Failed to load AI explanation. Please refresh and try again.')));
                $body.empty().append($('<p class="text-danger">').text(message));
            },
            complete: function() {
                if (generation !== aiAssistantGeneration) return;
                aiAssistantRequest = null;
                $('#refreshAiBtn').prop('disabled', false);
            }
        });
    }

    $aiModal.on('show.bs.modal', function(event) {
        const trigger = $(event.relatedTarget);
        const $parent = $('#fullscreenModal');
        // Use the clicked section; fall back to the active viewer for programmatic opens.
        $(this).data('start', trigger.data('start') ?? $parent.data('start'));
        $(this).data('end', trigger.data('end') ?? $parent.data('end'));
        $('#aiAssistantMode').val('basic');
        fetchAiData();
    }).on('hidden.bs.modal', function() {
        cancelAiAssistantRequest();
        // Restore the parent reader's Bootstrap focus and scroll state.
        const $parent = $('#fullscreenModal');
        if ($parent.hasClass('show')) {
            document.body.classList.add('modal-open');
            const parent = $parent.data('bs.modal');
            if (parent && typeof parent._enforceFocus === 'function') {
                parent._enforceFocus();
            }
            $parent.trigger('focus');
        }
    });

    $('#aiAssistantMode').on('change', function() {
        fetchAiData();
    });

    $('#refreshAiBtn').on('click', function() {
        fetchAiData(true);
    });

    function checkAnswer(index, choice) {
        const question = aiAssistantQuestions[index];
        const box = document.getElementById(`answerBox-${index}`);
        if (!question || !box) return;
        if (choice === question.answer) {
            box.className = "alert alert-success mt-2 p-2";
            box.innerText = "✅ " + @json(__('Correct!')) + (question.rationale ? "\n" + question.rationale : "");
        } else {
            box.className = "alert alert-danger mt-2 p-2";
            box.innerText = "❌ " + @json(__('Incorrect. Try again.'));
        }
        box.style.display = "block";
        box.style.whiteSpace = "pre-wrap";
    }
</script>


<style>
#fullscreenModal, #bilingualReaderModal { padding:0 !important; }
#fullscreenModal > .modal-dialog, #bilingualReaderModal > .modal-dialog {
  width:100%; max-width:none; height:100%; margin:0;
}
#fullscreenModal > .modal-dialog > .modal-content,
#bilingualReaderModal > .modal-dialog > .modal-content {
  height:100%; border:0; border-radius:0; display:flex; flex-direction:column;
}
#fullscreenModal .modal-header, #bilingualReaderModal .modal-header { flex:0 0 auto; gap:10px; align-items:flex-start; }

/* Compact reader toolbar; wrap only when the available width requires it. */
#fullscreenModalLabel { flex:1; min-width:0; display:flex; flex-wrap:wrap; align-items:center; gap:5px; font-size:1rem; }
#fullscreenModalLabel > * { flex-shrink:0; }
#fullscreenModalLabel > .ml-2 { margin-left:0 !important; }
#fullscreenModalLabel .mb-toc-title { flex:0 1 auto; min-width:0; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
#fullscreenModalLabel #mbSectionTimes { white-space:nowrap; }
#fullscreenModalLabel #mbPrevToc, #fullscreenModalLabel #mbNextToc { min-width:38px; font-weight:700; }
#fullscreenModal .modal-header { align-items:center; gap:6px; padding:4px 8px !important; }

#fullscreenModal > .modal-dialog > .modal-content > .modal-body { flex:1; min-height:0; overflow:hidden; position:relative; }
#pdfIframe { display:block; }
.mb-reader-close-btn { display:inline-flex; align-items:center; justify-content:center; gap:10px; flex-shrink:0;
  min-width:138px; min-height:52px; padding:10px 18px; border:2px solid transparent; border-radius:9px;
  color:#fff; font-size:1.08rem; font-weight:700; line-height:1.2; cursor:pointer; white-space:nowrap; }
#fullscreenModal .mb-reader-close-btn { background:#334e68; min-width:90px; min-height:36px; padding:5px 10px; font-size:.9rem; }
#bilingualReaderModal .mb-reader-close-btn { background:#6b713b; }
.mb-reader-close-btn .close-x { font-size:1.6rem; line-height:1; }
.mb-reader-close-btn:focus-visible { outline:3px solid #2563eb; outline-offset:2px; }
#bilingualReaderModal { z-index:2000; }
#bilingualReaderModal .modal-body { flex:1; min-height:0; overflow-y:auto; background:#f7f9fc; color:#1e293b; line-height:1.65; }
#bilingualReaderModal .modal-header { background:white; flex-wrap:wrap; }
#bilingualReaderModal .reader-heading { flex:1; min-width:0; }
#bilingualReaderModal #bookTitle { font-size:1.25rem; overflow-wrap:anywhere; }
#bilingualReaderModal #subtitle { font-size:.9rem; color:#64748b; }
#bilingualReaderModal main { max-width:980px; margin:0 auto; padding:0 18px 45px; }
#bilingualReaderModal .page { margin:28px 0 10px; font-size:1.03rem; color:#334155; border-bottom:2px solid #cbd5e1; padding-bottom:8px; }
#bilingualReaderModal .mb-audio-bar {display:flex;flex-wrap:wrap;gap:6px;width:100%;align-items:center;margin-top:4px}
#bilingualReaderModal [data-narrate] {border:1px solid #bfd3ed;border-radius:8px;background:#eef5ff;color:#174985;padding:7px 10px;min-height:38px;font:600 14px/1.3 system-ui;cursor:pointer}
#bilingualReaderModal [data-narrate="translation"] {color:#115e59;background:#e6faf4;border-color:#a9dfd4}
#bilingualReaderModal [data-narrate][aria-pressed="true"] {background:#164e63;color:white}
#bilingualReaderModal [data-narrate]:disabled {opacity:.55;cursor:default}
#bilingualReaderModal .mb-audio-status {font:500 12px/1.3 system-ui;color:#475569}
#bilingualReaderModal .mb-speaking {background:#fef3b6;border-radius:4px;box-shadow:0 0 0 3px #fef3b6}
@media print {#bilingualReaderModal .mb-audio-bar {display:none}}
#bilingualReaderModal .language-head { font-weight:700; color:#475569; padding:10px 2px; }
#bilingualReaderModal .pair { background:white; border:1px solid #e2e8f0; border-radius:9px; padding:12px 16px; margin:14px 0; break-inside:avoid; }
#bilingualReaderModal .original { display:block; white-space:pre-wrap; font-weight:600; }
#bilingualReaderModal .translation { display:block; white-space:pre-wrap; margin-top:3px; color:#0f766e; }
#bilingualReaderModal .pair [dir="rtl"],
#bilingualReaderModal .pair [dir="auto"] { text-align:start; unicode-bidi:isolate; }
#bilingualReaderModal .pair :lang(ar) { line-height:1.95; letter-spacing:normal; }
#bilingualReaderModal .muted { color:#64748b; } #bilingualReaderModal .error { color:#b91c1c; }
#bilingualReaderModal .notice { margin:14px 0; }
#bilingualReaderModal .loading-indicator { width:100%; display:flex; align-items:center; gap:10px; padding:9px 12px; background:#eff6ff; border-radius:8px; color:#1d4ed8; font-weight:600; }
#bilingualReaderModal .loading-indicator.done { background:#f0fdf4; color:#166534; }
#bilingualReaderModal .loading-indicator.failed { background:#fef2f2; color:#b91c1c; }
#bilingualReaderModal .spinner { display:inline-block; flex:none; width:20px; height:20px; border:3px solid #bfdbfe; border-top-color:#2563eb; border-radius:50%; animation:rh-reader-spin .8s linear infinite; }
@keyframes rh-reader-spin { to { transform:rotate(360deg); } }
#bilingualReaderModal .done .spinner, #bilingualReaderModal .failed .spinner { display:none; }
#bilingualReaderModal .loading-placeholder { padding:42px 15px; text-align:center; background:white; border:1px dashed #cbd5e1; border-radius:10px; }
#bilingualReaderModal .loading-placeholder[hidden] { display:none; }
@media(max-width:680px) { .mb-reader-close-btn { min-width:105px; min-height:46px; padding:8px 12px; font-size:1rem; } #bilingualReaderModal main { padding:0 4px 28px; } }
</style>

<style>
#bilingualReaderModal .mb-bilingual-actions {
    display: inline-flex;
    align-items: stretch;
    align-self: center;
    gap: 10px;
    flex: 0 0 auto;
}
#bilingualReaderModal .mb-bilingual-nav {
    display: inline-flex;
    align-items: stretch;
    margin: 0;
}
#bilingualReaderModal .mb-bilingual-nav > .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 54px;
    padding: 8px 14px;
    font-size: 1.1rem;
    font-weight: 700;
    line-height: 1;
}
@media (max-width: 680px) {
    #bilingualReaderModal .mb-bilingual-actions { gap: 6px; }
    #bilingualReaderModal .mb-bilingual-nav > .btn { min-width: 44px; padding: 6px 10px; }
}
</style>
<style>
/* One Bootstrap dialog. Inactive panels keep their layout and scroll state. */
#fullscreenModal > .modal-dialog > .modal-content.mb-tabs-host > #bilingualReaderModal {max-height:100%}
#fullscreenModal > .modal-dialog {width:100%;max-width:none;height:100%;margin:0}
#fullscreenModal > .modal-dialog > .modal-content.mb-tabs-host {
 display:grid!important;grid-template-columns:minmax(0,1fr);grid-template-rows:auto minmax(0,1fr);
 height:100%;min-height:0;overflow:hidden;border:0;border-radius:0;
}
#fullscreenModal .mb-tabs-bar {display:flex;align-items:center;gap:8px;padding:5px 10px;background:#fff;border-bottom:1px solid #dce4ee}
#fullscreenModal .mb-tabs {display:flex;background:#edf2f7;border-radius:9px;padding:3px}
#fullscreenModal .mb-tabs button {border:0;background:transparent;color:#35516b;font:600 14px/1.2 system-ui;padding:8px 14px;border-radius:7px;cursor:pointer}
#fullscreenModal .mb-tabs button[aria-selected="true"] {background:#174b70;color:white}
#fullscreenModal .mb-tabs-close {
  display:inline-flex;align-items:center;justify-content:center;gap:8px;
  flex:0 0 auto;min-height:44px;min-width:112px;padding:7px 16px;margin-left:auto;
  border:2px solid #6b713b;border-radius:9px;background:#6b713b;color:#fff;
  font:700 16px/1.2 system-ui;white-space:nowrap;cursor:pointer;
}
#fullscreenModal .mb-tabs-close .mb-tabs-close-x {font-size:24px;line-height:1}
#fullscreenModal .mb-tabs-close:hover,#fullscreenModal .mb-tabs-close:focus {background:#565d2e;border-color:#565d2e;color:#fff}
#fullscreenModal .mb-tabs-bar button:focus-visible {outline:3px solid #3799ed;outline-offset:1px}
#mbTabLanguage {min-width:0;flex:0 1 164px}
#mbTabLanguage select {width:100%!important;margin:0!important}
#fullscreenModal #mbPdfPanel,#fullscreenModal #bilingualReaderModal {
 grid-area:2 / 1;position:relative;inset:auto;display:flex;flex-direction:column;min-height:0;min-width:0;
 width:100%;height:100%;overflow:hidden;z-index:auto;pointer-events:auto;
}
#fullscreenModal .mb-tabs-host > [aria-hidden="true"] {visibility:hidden!important;pointer-events:none!important}
#fullscreenModal #mbPdfPanel > .modal-body {flex:1;min-height:0;overflow:hidden;position:relative}
#mbPdfPanel .modal-header {flex:none}
#fullscreenModal #mbPdfPanel .modal-header > [data-dismiss="modal"],
#fullscreenModal #bilingualReaderModal [aria-label="Close bilingual reader"] {display:none!important}
#fullscreenModal #bilingualReaderModal > .modal-dialog {margin:0;width:100%;max-width:none;height:100%;min-height:0;transform:none}
#fullscreenModal #bilingualReaderModal > .modal-dialog > .modal-content {min-height:0;height:100%;border:none}
#fullscreenModal #bilingualReaderModal .mb-reader-header,#fullscreenModal #bilingualReaderModal .modal-header {
 max-height:52%;overflow:auto;flex:none;
}
#fullscreenModal #bilingualReaderModal.mb-await-language > *:not(.mb-language-note) {display:none!important}
#fullscreenModal .mb-language-note {margin:auto;padding:24px;text-align:center;color:#334e68;font-size:1rem}
#fullscreenModal .mb-language-note[hidden] {display:none}
@media(max-width:520px) {
 #fullscreenModal .mb-tabs-bar {padding:4px;gap:4px}
 #fullscreenModal .mb-tabs button {font-size:13px;padding:8px 6px;white-space:nowrap}
 #fullscreenModal .mb-tabs-close {min-width:0;min-height:44px;padding:6px 9px;gap:5px;font-size:14px}
 #fullscreenModal #bilingualReaderModal .mb-reader-header {padding:6px 10px}
}
</style>
<div class="modal" id="bilingualReaderModal" tabindex="-1" role="dialog" aria-labelledby="bookTitle" aria-hidden="true">
 <div class="modal-dialog modal-fullscreen" role="document"><div class="modal-content">
  <div class="modal-header">
   <div class="reader-heading"><h2 id="bookTitle" class="mb-1"></h2><div id="subtitle"></div></div>
      <div class="mb-bilingual-actions">
<div class="btn-group mb-bilingual-nav" role="group" aria-label="Section navigation">
        <button type="button" id="mbBilingualPrev" class="btn btn-outline-primary" title="{{ __('Previous Section') }}" aria-label="{{ __('Previous Section') }}">&lt;&lt;</button>
        <button type="button" id="mbBilingualNext" class="btn btn-outline-primary" title="{{ __('Next Section') }}" aria-label="{{ __('Next Section') }}">&gt;&gt;</button>
      </div>
   <button type="button" class="mb-reader-close-btn" data-dismiss="modal" aria-label="Close bilingual reader"><span>{{ __('Close') }}</span><span class="close-x" aria-hidden="true">&times;</span></button>
</div>
   <div id="loadingIndicator" class="loading-indicator" role="status" aria-live="polite"><span class="spinner" aria-hidden="true"></span><span id="progress">Preparing PDF text…</span></div>
@if ($isAdmin)
<div style="width:100%">
    @include('shared.book_audio_check', ['mbExpand' => false])
</div>
@endif
@if ($mbAudioReady)
   <div class="mb-audio-bar" role="group" aria-label="Read aloud">
    <button type="button" data-narrate="original" disabled>▶ Play · Original</button>
    <button type="button" data-narrate="translation" disabled>▶ Play · Translation</button>
    <span class="mb-audio-status" role="status" aria-live="polite"></span>
   </div>
   @endif
  </div>
  <div class="modal-body"><main><div class="language-head"><span class="mb-source-name"></span><span id="targetHeading"></span></div>
   <div id="loadingPlaceholder" class="loading-placeholder" role="status"><span class="spinner" aria-hidden="true"></span> Reading PDF text…</div><div id="readerContent"></div>
  </main></div>
 </div></div>
</div>
<!-- Bilingual Reader: same-tab Bootstrap modal. -->
<script>
(function() {
  'use strict';

  const config = {
    bookTitle: @json($book->title),
    translationUrl: @json($readerTranslationUrl),
    audioMember: @json(Auth::check()),
    sourceLang: @json($readerSourceLang),
    csrf: @json(csrf_token()),
    // The project's language helper returns the ccode. The `&& !session('refreshed')`
    // expression is a boolean and is therefore NOT a suitable language-code value.
    uiLanguage: @json($readerCurrentLocale),
    managedLanguage: @json($readerManagedLang),
  };

  const targetNames = {
    id: 'Indonesian', ko: 'Korean', en: 'English', ar: 'Arabic',
    fr: 'French', es: 'Spanish', vi: 'Vietnamese', ru: 'Russian'
  };

  @include('shared.reader_audio')
  let activeRun = 0;

  // Select is recreated each time the PDF fullscreen modal is shown.
  
  function popupElement(doc, tag, className, value) {
    const el = doc.createElement(tag);
    if (className) el.className = className;
    if (value != null) el.textContent = String(value);
    return el;
  }

  const viewer = document.getElementById('fullscreenModal');
  const pdfPanel = document.getElementById('mbPdfPanel');
  if (!viewer || !pdfPanel) return;
  const readerModal = document.getElementById('bilingualReaderModal');
  const controls = ['mbPdfTab','mbTextTab'].map(id => document.getElementById(id));
  const languageSlot = document.getElementById('mbTabLanguage');
  const note = document.createElement('p');
  note.className = 'mb-language-note';
  note.textContent = @json(__('Preparing the original text…'));
  readerModal.appendChild(note);
  readerModal.classList.remove('modal','fade');
  readerModal.setAttribute('role','tabpanel');
  readerModal.removeAttribute('aria-modal');
  readerModal.setAttribute('aria-labelledby','mbTextTab');
  const host = pdfPanel.parentElement;
  host.classList.add('mb-tabs-host');
  host.appendChild(readerModal);
  let bilingualTarget = null, loadedKey = null, failed = false;
  let controller = null;
  const picker = () => document.getElementById('bilingualTargetLanguage');
  function sectionKey(lang) {
    const d = $(viewer).data();
    return JSON.stringify([d.rid,d.rf,d.idx,Number(d.start),Number(d.end),lang]);
  }
  // A background translation stays valid while the same section is visible in PDF.
  function isReaderOpen() {
    return loadedKey !== null && loadedKey === sectionKey(bilingualTarget);
  }
  function switchView(index, focus = true) {
    // Keep narration running while the reader views the PDF.
    controls.forEach((tab,i) => {
      tab.setAttribute('aria-selected',String(index === i));
      tab.tabIndex = index === i ? 0 : -1;
    });
    if (focus) controls[index].focus({preventScroll:true});
    [pdfPanel,readerModal].forEach((panel,i) => {
      panel.setAttribute('aria-hidden',String(index !== i));
      panel.toggleAttribute('inert',index !== i);
    });
    note.hidden = loadedKey !== null;
    readerModal.classList.toggle('mb-await-language',!note.hidden);
  }
  function invalidateSection() {
    ++activeRun;
    if (controller) controller.abort();
    controller = null;
    loadedKey = null;
    failed = false;
    narration.stop();
    readerModal.querySelector('#readerContent').replaceChildren();
  }
  function chooseView(index) {
    if (!index) { switchView(0); return; }
    if (loadedKey && !failed && isReaderOpen()) { switchView(1); return; }
    const target = picker()?.value || bilingualTarget || 'original';
    const d = $(viewer).data();
    openBilingualReader(Number(d.start),Number(d.end),target);
  }
  controls.forEach((tab,i) => {
    tab.addEventListener('click',() => chooseView(i));
    tab.addEventListener('keydown',e => {
      if (!['ArrowLeft','ArrowRight','Home','End'].includes(e.key)) return;
      e.preventDefault();
      chooseView(e.key === 'Home' ? 0 : e.key === 'End' ? 1 : 1-i);
    });
  });
  languageSlot.addEventListener('change',event => {
    const menu = event.target;
    if (menu !== picker() || !menu.value) return;
    targetNames[menu.value] = menu.options[menu.selectedIndex].textContent.split(' / ')[0].trim();
    if (!failed && loadedKey === sectionKey(menu.value)) { switchView(1); return; }
    const d = $(viewer).data();
    openBilingualReader(Number(d.start),Number(d.end),menu.value);
  });
  viewer.addEventListener('mb-reader-section',() => {
    if (loadedKey && !isReaderOpen()) {
      invalidateSection();
      switchView(0,false);
    }
    if (picker()) picker().value = bilingualTarget || 'original';
  });
  $(viewer).on('hide.bs.modal.mbTabs',event => {
    if (event.target !== viewer) return;
    invalidateSection();
    bilingualTarget = null;
    if (picker()) picker().value = 'original';
    switchView(0,false);
  });
  switchView(0,false);
  function updateBilingualNavigation() {
    document.getElementById('mbBilingualPrev').disabled = mbStatusPending || !mbAdjacentToc(-1);
    document.getElementById('mbBilingualNext').disabled = mbStatusPending || !mbAdjacentToc(1);
  }
  function moveBilingualSection(delta) {
    if (!bilingualTarget || mbStatusPending || !(isReaderOpen())) return;
    const next = mbAdjacentToc(delta);
    if (!next) return;
    goToPage(next);
    const section = $('#fullscreenModal').data();
    openBilingualReader(Number(section.start), Number(section.end), bilingualTarget);
  }
  document.getElementById('mbBilingualPrev').onclick = () => moveBilingualSection(-1);
  document.getElementById('mbBilingualNext').onclick = () => moveBilingualSection(1);

  function buildModal(target, start, end) {
    bilingualTarget = target;
    loadedKey = sectionKey(target);
    failed = false;
    if (picker()) picker().value = target;
    updateBilingualNavigation();
    const doc = document;

    doc.getElementById('readerContent').replaceChildren();
    doc.getElementById('bookTitle').textContent = config.bookTitle;
    doc.getElementById('subtitle').textContent = 'MindBridger · ' + @json(__('Pages')) + ' ' + start + '–' + end;
    doc.getElementById('targetHeading').textContent = target === 'original' ? '' : ' / ' + targetNames[target] + ' · AI translation';
    doc.getElementById('loadingPlaceholder').hidden = false;
    readerStatus(doc, 'Preparing PDF text…');
    readerModal.querySelector('.modal-body').scrollTop = 0;
    switchView(1);
    return doc;
  }

  function readerStatus(doc, message, state='loading') {
    if (state === 'failed') failed = true;
    const status = doc.getElementById('loadingIndicator');
    status.classList.toggle('done', state === 'done');
    status.classList.toggle('failed', state === 'failed');
    doc.getElementById('progress').textContent = message;
    if (state !== 'loading') {
      doc.getElementById('loadingPlaceholder').hidden = true;
    }
  }

  function addNotice(doc, container, text, className='notice muted') {
    container.appendChild(popupElement(doc, 'p', className, text));
  }

  async function getPDFDocument() {
    const iframe = document.getElementById('pdfIframe');
    // Works only if PDF.js viewer is served from the same origin as MindBridger.
    for (let attempt = 0; attempt < 40; attempt++) {
      const app = iframe.contentWindow && iframe.contentWindow.PDFViewerApplication;
      if (!iframe.dataset.mbLoading && app && app.pdfDocument) return app.pdfDocument;
      await new Promise(resolve => setTimeout(resolve, 250));
    }
    throw new Error('PDF.js text is not ready. Open the PDF and wait for it to finish loading.');
  }

  async function extractLines(pdf, pageNumber) {
    // MindBridger PDF spacing v2. A PDF.js item boundary is not a word boundary.
    const page = await pdf.getPage(pageNumber);
    const {items} = await page.getTextContent();
    const lines = [];
    let current = '', previous = null;

    function flush() {
      lines.push(current.normalize('NFC').trim());
      current = '';
      previous = null;
    }

    function gapInEm(a, b) {
      if (!a || (a.dir === 'rtl') !== (b.dir === 'rtl') || a.dir === 'ttb' || b.dir === 'ttb') return null;
      const t = a.transform, u = b.transform;
      if (!t || !u || !Number.isFinite(a.width) || a.width <= 0) return null;
      const len = Math.hypot(t[0], t[1]);
      const nextLen = Math.hypot(u[0], u[1]);
      const em = Math.min(Math.hypot(t[2], t[3]), Math.hypot(u[2], u[3]));
      if (!(len > 0 && nextLen > 0 && em > 0)) return null;
      const x = t[0] / len, y = t[1] / len;
      const dx = u[4] - t[4], dy = u[5] - t[5];
      if ((x * u[0] + y * u[1]) / nextLen < 0.98 ||
          Math.abs(dx * y - dy * x) > 0.35 * em) return null;
      const advance = dx * x + dy * y;
      const gap = (a.dir === 'rtl' ? -advance - b.width : advance - a.width) / em;
      return Number.isFinite(gap) && gap >= -0.35 ? gap : null;
    }

    // PDF.js already orders characters inside each run. Correct only adjacent
    // Arabic runs emitted left-to-right on a single horizontal baseline.
    function* logicalRuns() {
      for (let i=0; i<items.length; i++) {
        const first = items[i], t = first.transform;
        const rtl = item => item.dir === 'rtl' && /\p{Script=Arabic}/u.test(item.str);
        let end = i;
        if (rtl(first) && t && t[0] > 0 && !t[1]) {
          while (!items[end].hasEOL && end+1 < items.length) {
            const next = items[end+1], u = next.transform, prev = items[end];
            if (!rtl(next) || !u || u[0] <= 0 || u[1] ||
                Math.abs(u[5]-t[5]) > 0.3*Math.abs(t[3]) ||
                !(u[4] > prev.transform[4]) ||
                u[4]-prev.transform[4]-prev.width > 2*Math.abs(t[3])) break;
            end++;
          }
        }
        if (end === i) yield first;
        else {
          for (let k=end; k>=i; k--) yield {...items[k],hasEOL:k===i && items[end].hasEOL};
          i=end;
        }
      }
    }
    for (const item of logicalRuns()) {
      const part = String(item.str || '').replace(/[\u200B\uFEFF\u061C\u200E\u200F]/gu, '')
        .replace(/[\uFB50-\uFDFF\uFE70-\uFEFC]/gu, c=>c.normalize('NFKC'));
      if (part) {
        // Keep explicit whitespace. Only infer missing separators between runs.
        if (current && !/\s$/u.test(current) && !/^\s/u.test(part) &&
            !/^[،؛؟۔,.;:!?%)\]”、。！？：；，」』】）\p{M}]/u.test(part) &&
            !/[(\[“「『【（]$/u.test(current)) {
          const gap = gapInEm(previous, item);
          const korean = /\p{Script=Hangul}$/u.test(current) && /^\p{Script=Hangul}/u.test(part);
          // With no reliable coordinates retain the legacy separator.
          if (gap === null || gap >= (korean ? 0.17 : 0.125)) current += ' ';
        }
        current += part;
        previous = item;
      }
      if (item.hasEOL) flush();
    }
    if (current.trim()) flush();
    return lines;
  }

  // Reassemble headings and discard only HIGH-CONFIDENCE OCR/diagram noise
  // before sending text to the translation API. Visual PDF lines are not sentences.
  function isLikelyPdfNoise(text) {
    const s = String(text || '').trim();
    if (s.length < 35) return false; // Leave short fragments to AI for context.
    const chars = Array.from(s);
    const punctuation = chars.filter(ch => /[^\p{L}\p{M}\p{N}\s]/u.test(ch)).length;
    const words = chars.filter(ch => /[\p{L}\p{M}\p{N}]/u.test(ch)).length;
    const singles = (s.match(/(?:^|[^A-Za-z])[A-Za-z](?=$|[^A-Za-z])/g) || []).length;
    const punctRate = punctuation / chars.length;
    const textRate = words / chars.length;

    // Typical corrupt diagram text: scattered one-letter fragments and punctuation.
    if (singles >= 7 && punctuation >= 12 && punctRate >= 0.20) return true;
    // Especially broken OCR glyph streams, but not ordinary prose or clean captions.
    if (s.length >= 65 && punctuation >= 22 && punctRate > 0.38 && textRate < 0.43) return true;
    if ((s.match(/\uFFFD/g) || []).length >= 4 && punctuation >= 10) return true;
    return false;
  }

  function sentencesFromLines(lines) {
    const paragraphs = [];
    let current = '';
    let pendingMarker = '';
    const flush = () => {
      if (current.trim()) paragraphs.push(current.trim());
      current = '';
    };
    // Roman numeral / alphabet / list markers are chapter labels, not sentences.
    // Only recognize a bare marker on its OWN PDF line.
    const standaloneMarker = /^(?:\(?[IVXLCDM]{1,8}\)?|[A-Z]|\d{1,2})(?:[.)])?$/u;
    const inlineHeading = /^(?:\(?[IVXLCDM]{1,8}\)?|[A-Z]|\d{1,2})[.)]\s+\S/u;
    const conventionalHeading = /^(?:chapter|unit|lesson|section)\s+\d+\b/i;

    lines.forEach(raw => {
      const line = String(raw || '').replace(/\s+/g, ' ').trim();
      if (!line) { flush(); return; }
      if (isLikelyPdfNoise(line)) {
        // Discard noise without attaching it to neighboring prose.
        flush();
        return;
      }
      if (standaloneMarker.test(line)) {
        flush();
        pendingMarker = line;
        return;
      }
      if (pendingMarker) {
        flush();
        // Join 'II.' followed by '근원적 종교개혁' as ONE title segment.
        // A marker lacking a usable next line is not translated on its own.
        paragraphs.push(pendingMarker + ' ' + line);
        pendingMarker = '';
        return;
      }
      const isHeading = line.length <= 130 && (
        inlineHeading.test(line) || conventionalHeading.test(line) ||
        /^[A-Z][A-Z\d \t:,-]{5,}$/.test(line)
      );
      if (isHeading) {
        flush();
        paragraphs.push(line);
        return;
      }
      // Rejoin a word hyphenated only because it wrapped in the PDF.
      if (current.endsWith('-') && /^[a-z]/.test(line)) {
        current = current.slice(0, -1) + line;
      } else {
        current = current ? current + ' ' + line : line;
      }
    });
    flush();

    const segments = [];
    paragraphs.forEach(paragraph => {
      if (isLikelyPdfNoise(paragraph)) return;
      // A heading is displayed/translated as a whole, never split at 'II.'.
      const isHeading = paragraph.length <= 130 && (
        inlineHeading.test(paragraph) || conventionalHeading.test(paragraph) ||
        /^[A-Z][A-Z\d \t:,-]{5,}$/.test(paragraph)
      );
      if (isHeading) {
        segments.push(paragraph);
        return;
      }
      let parts;
      if (typeof Intl !== 'undefined' && typeof Intl.Segmenter === 'function') {
        parts = [...new Intl.Segmenter(/\p{Script=Arabic}/u.test(paragraph) ? 'ar' : 'en', {granularity: 'sentence'}).segment(paragraph)]
          .map(item => item.segment.trim()).filter(Boolean);
      } else {
        parts = paragraph.split(/(?<=[.!?؟۔。！？]["'”’)?\]]?)\s+(?=[^\s])/u).filter(Boolean);
      }
      const sentences = [];
      let pending = '';
      parts.forEach(part => {
        pending = pending ? pending + ' ' + part : part;
        if (/\b(?:Mr|Mrs|Ms|Dr|Prof|Sr|Jr|St|Rev|Gen|Col|Capt|Lt|Mt|No|Fig)\.$/i.test(pending)) return;
        sentences.push(pending);
        pending = '';
      });
      if (pending) sentences.push(pending);

      sentences.forEach(sentence => {
        if (isLikelyPdfNoise(sentence)) return;
        while (sentence.length > 1000) {
          let cut = sentence.lastIndexOf(' ', 1000);
          if (cut < 500) cut = 1000;
          segments.push(sentence.slice(0, cut).trim());
          sentence = sentence.slice(cut).trim();
        }
        if (sentence) segments.push(sentence);
      });
    });
    return segments;
  }

  function batchSegments(segments) {
    const batches = [];
    let batch = [], length = 0;
    segments.forEach(text => {
      if (batch.length >= 24 || (length + text.length > 4000 && batch.length)) {
        batches.push(batch); batch = []; length = 0;
      }
      batch.push(text); length += text.length;
    });
    if (batch.length) batches.push(batch);
    return batches;
  }

  async function translateBatch(batch, target, start, end, signal) {
    const response = await fetch(config.translationUrl, {
      method: 'POST',
      signal,
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': config.csrf
      },
      body: JSON.stringify({
        target_language: target, start_page: start, end_page: end, segments: batch
      })
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || data.error || ('Translation request failed (' + response.status + ')'));
    if (!Array.isArray(data.translations) || data.translations.length !== batch.length) {
      throw new Error('The translation response did not match the requested sentences.');
    }
    return data.translations.map((item, i) => ({...item, audioKey:(data.audio_keys || [])[i] || ''}));
  }

  // This request only checks book/preview access and prepares source keys.
  async function prepareOriginal(batch, page, signal) {
    const response = await fetch(config.translationUrl, {
      method:'POST', credentials:'same-origin', signal,
      headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':config.csrf},
      body:JSON.stringify({action:'prepare_original',target_language:'original',
        start_page:page,end_page:page,source_lang:config.sourceLang,segments:batch})
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.original_only || !Array.isArray(data.audio_keys) ||
        (config.audioMember && data.audio_keys.length !== batch.length)) {
      const error = new Error(data.message || 'Unable to prepare original text. Check the reader controller.');
      error.signInRequired = !!data.sign_in_required || response.status === 401;
      throw error;
    }
    return data.audio_keys;
  }

  function appendRows(doc, container, sourceSegments, translations, target) {
    let displayed = 0;
    sourceSegments.forEach((source, index) => {
      const translated = translations[index] || {};
      // AI flags illegible OCR/diagram fragments. Do not render either side.
      if (translated.skip === true) return;
      const targetText = translated.already_target ? source : (translated.translated || '');
      if (!String(targetText).trim()) return;
      const row = popupElement(doc, 'div', 'pair');
      row.dataset.audioKey = translated.audioKey || '';
      row.dataset.sourceLang = config.sourceLang;
      const original = popupElement(doc, 'div', 'original', source);
      original.dir = 'auto';
      row.appendChild(original);
      const translation = popupElement(doc, 'div', 'translation', targetText);
      translation.setAttribute('lang', target);
      translation.dir = target === 'ar' ? 'rtl' : 'auto';
      row.appendChild(translation);
      container.appendChild(row);
      displayed++;
    });
    narration.render();
    return displayed;
  }

  // The ToC can use logical/printed page numbers, while PDF.js always uses
  // 1-based physical page indices. Some customized viewers also expose only
  // the requested PDF excerpt. Resolve the mapping before extracting text.
  async function resolveSectionPages(pdf, start, end) {
    if (!Number.isInteger(start) || !Number.isInteger(end) || start < 1 || end < start) {
      throw new Error('Invalid Table of Contents page numbers: ' + start + '–' + end + '.');
    }
    if (end - start + 1 > 40) {
      throw new Error('Select a section of at most 40 pages to limit processing and translation costs.');
    }

    const total = Number(pdf.numPages);
    if (!Number.isInteger(total) || total < 1) {
      throw new Error('PDF.js did not report a valid page count. Check that the PDF finished loading.');
    }
    console.info('MindBridger bilingual page mapping', {requestedStart: start, requestedEnd: end, pdfPages: total});

    const requested = Array.from({length: end - start + 1}, (_, i) => start + i);
    if (end <= total) {
      return {pages: requested.map(n => ({bookPage: n, pdfPage: n})), note: null};
    }

    // PDF page labels can be different from physical page indices.
    // Example: a one-page PDF whose printed page label is "35".
    let labels = null;
    try {
      if (typeof pdf.getPageLabels === 'function') labels = await pdf.getPageLabels();
    } catch (e) {
      console.warn('Could not retrieve PDF page labels:', e);
    }
    if (Array.isArray(labels) && labels.length === total) {
      const matches = requested.map(n => labels.findIndex(label => {
        const normalized = String(label || '').trim();
        return normalized === String(n) ||
          new RegExp('^(?:page\\s*)?0*' + n + '$', 'i').test(normalized);
      }));
      if (matches.every((index, i) => index >= 0 && (i === 0 || index > matches[i - 1]))) {
        return {
          pages: requested.map((n, i) => ({bookPage: n, pdfPage: matches[i] + 1})),
          note: 'Using PDF page labels to match the book’s printed page numbering.'
        };
      }
    }

    // Some customized PDF.js deployments load an excerpt consisting only of
    // the selected pages. Only use an excerpt mapping when the iframe URL
    // explicitly carries this exact requested start/end and page counts match.
    const iframe = document.getElementById('pdfIframe');
    const viewerUrl = new URL(iframe.getAttribute('src') || iframe.src, window.location.href);
    const viewerStart = Number(viewerUrl.searchParams.get('start'));
    const viewerEnd = Number(viewerUrl.searchParams.get('end'));
    const matchesViewerRange = viewerStart === start && viewerEnd === end;
    // A section PDF can contain exactly end-start+1 local pages, even when
    // the original start page is less than the local page count.
    if (matchesViewerRange && total === requested.length) {
      return {
        pages: requested.map((n, i) => ({bookPage: n, pdfPage: i + 1})),
        note: 'Translating the loaded section PDF (' + total + ' pages). Original page numbering is inferred from the selected ToC range.'
      };
    }
    // If there is a usable intersection, continue rather than reject the entire section.
    const available = requested.filter(n => n <= total);
    if (available.length) {
      return {pages: available.map(n => ({bookPage: n, pdfPage: n})),
        note: 'ToC range ' + start + '–' + end + ' exceeds the loaded PDF. Translating available pages ' + available[0] + '–' + available[available.length-1] + '; numbering may differ.'};
    }
    // When no original page number overlaps, an authenticated reader may
    // still translate the loaded excerpt, with an explicit numbering warning.
    if (true && matchesViewerRange && total <= requested.length) {
      return {pages: requested.slice(0, total).map((n, i) => ({bookPage: n, pdfPage: i + 1})),
        note: 'Page numbering does not match. Translating the available loaded excerpt; displayed book page numbers are approximate.'};
    }
    throw new Error('No available pages overlap this ToC range. Check the PDF or select another section.');
  }

  async function openBilingualReader(start, end, target) {
    if (controller) controller.abort();
    controller = new AbortController();
    const signal = controller.signal;
    const doc = buildModal(target, start, end);
    sourceReader.display(sourceReader.catalog);
    narration.reset(target);
    const container = doc.getElementById('readerContent');
    const placeholder = doc.getElementById('loadingPlaceholder');
    const myRun = ++activeRun;

    try {
      readerStatus(doc, 'Loading PDF text…');
      const pdf = await getPDFDocument();
      if (myRun !== activeRun || signal.aborted) return;
      const mapping = await resolveSectionPages(pdf, start, end);
      if (myRun !== activeRun || signal.aborted) return;
      if (mapping.note) addNotice(doc, container, mapping.note, 'notice muted');
      let translatedCount = 0;
      let skippedCount = 0;
      for (const {bookPage, pdfPage} of mapping.pages) {
        if (myRun !== activeRun || !isReaderOpen()) return;
        readerStatus(doc, 'Extracting text from book page ' + bookPage + '…');
        const lines = await extractLines(pdf, pdfPage);
        if (myRun !== activeRun || signal.aborted) return;
        const segments = sentencesFromLines(lines);
        if (segments.length) {
          const detected = await sourceReader.detect(pdf,segments);
          if (myRun !== activeRun || signal.aborted || !isReaderOpen()) return;
          sourceReader.display(detected);
        }
        container.appendChild(popupElement(doc, 'h2', 'page', @json(__('Page')) + ' ' + bookPage));
        if (!segments.length) {
          addNotice(doc, container, 'No selectable text found on this page (scanned PDFs require OCR).');
          continue;
        }
        let completedOnPage = 0;
        for (const batch of batchSegments(segments)) {
          if (myRun !== activeRun || !isReaderOpen()) return;
          if (target === 'original') {
            const keys = await prepareOriginal(batch, bookPage, signal);
            if (myRun !== activeRun || signal.aborted || !isReaderOpen()) return;
            batch.forEach((source,i) => {
              const row = popupElement(doc,'div','pair');
              row.dataset.audioKey = keys[i] || '';
              row.dataset.sourceLang = config.sourceLang;
              const text = popupElement(doc,'div','original',source);
              text.dir = 'auto';
              if (config.sourceLang !== 'auto') text.lang = config.sourceLang;
              row.appendChild(text);
              container.appendChild(row);
            });
            placeholder.hidden = true;
            translatedCount += batch.length;
            narration.render();
            continue;
          }
          readerStatus(doc, 'Translating page ' + bookPage + ' · ' + completedOnPage +
            ' of ' + segments.length + ' sentences translated…');
          const translations = await translateBatch(batch, target, bookPage, bookPage, signal);
          if (myRun !== activeRun || !isReaderOpen()) return;
          const shown = appendRows(doc, container, batch, translations, target);
          placeholder.hidden = true; // Original/translation sentence pairs now visible.
          translatedCount += shown;
          skippedCount += batch.length - shown;
          completedOnPage += batch.length;
          readerStatus(doc, 'Translating page ' + bookPage + ' · ' + completedOnPage +
            ' of ' + segments.length + ' sentences translated…');
        }
      }
      if (myRun === activeRun && isReaderOpen()) {
        if (target === 'original') {
          readerStatus(doc, translatedCount ? 'Original · ' + sourceReader.label() +
            ' · Select a language to translate' : 'No selectable text found. Scanned pages require OCR.', 'done');
          return;
        }
        readerStatus(doc, 'Completed · ' + translatedCount + ' bilingual sentences · ' + skippedCount + ' skipped OCR fragments · AI translation (review for accuracy)', 'done');
      }
    } catch (error) {
      if (myRun !== activeRun || !isReaderOpen()) return;
      readerStatus(doc, 'Could not complete the bilingual reading.', 'failed');
      addNotice(doc, container, error.message || 'Unknown error', 'notice error');
      console.error('MindBridger bilingual reader:', error);
    } finally { if (myRun === activeRun) narration.finish(); }
  }
})();
</script>

<!-- Book Meta Modal -->
<div class="modal fade" id="metaModal" tabindex="-1" role="dialog" aria-labelledby="metaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="metaModalLabel">{{__("Book Information (AI)")}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" id="metaModalBody">
                <p class="text-muted">Loading meta info...</p>
            </div>
        </div>
    </div>
</div>

<script>
$('#metaModal').on('show.bs.modal', function (event) {
    let trigger = $(event.relatedTarget);
    let bookId  = trigger.data('book-id');
    let $body   = $('#metaModalBody');

    $body.html("<p class='text-muted'>Fetching book meta...</p>");

    $.ajax({
        url: "{{ route('get_meta', ':id') }}".replace(':id', bookId),
        type: 'POST',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.message) {
                // Show big centered message
                $('#metaModalBody').html(`
                    <div class="alert alert-warning text-center">
                        ${response.message}
                    </div>
                `);
                return;
            }
            console.log(response);
            let metaHtml = `
            <ul class="list-group text-left">
                <li class="list-group-item"><strong>Title:</strong> ${response.title || '-'}</li>
                <li class="list-group-item"><strong>Author:</strong> ${response.author || '-'}</li>
                <li class="list-group-item"><strong>Genre:</strong> ${response.genre || '-'}</li>
                <li class="list-group-item"><strong>Category:</strong> ${response.category || '-'}</li>
                <li class="list-group-item"><strong>Difficulty:</strong> ${response.difficulty || '-'}</li>
                <li class="list-group-item"><strong>Theme:</strong> ${response.theme || '-'}</li>
            </ul>
            <div class="mt-3">
                <h6>Summary</h6>
                <p style="white-space: pre-wrap;">${response.summary || '-'}</p>
            </div>
            `;
            $('#metaModalBody').html(metaHtml);
        },
        error: function(xhr) {
            if (xhr.status === 404) {
                $('#metaModalBody').html("<p class='text-danger'>{{__("No meta data found for this book.")}}</p>");
            } else {
                $('#metaModalBody').html("<p class='text-danger'>{{__("Failed to load meta data.")}}</p>");
            }
        }
    });
});
</script>

@endsection