@php
    // The book list and both detail pages use the same page-weighted helper.
    // Never use another reader's history or the replacement PDF for an archive.
    $mbProgressOwner = Auth::check() && isset($readingHistory)
        && (string) $readingHistory->user_id === (string) Auth::user()->id;
    $mbProgressHistoryView = $mbProgressHistoryView ?? false;
    // My Reading History can show the signed-in owner's saved progress even
    // when their role or the availability of the original PDF has changed.
    $mbProgressCanShow = Auth::check() && (
        ($mbProgressHistoryView && $mbProgressOwner)
        || (!$isAdmin && ($mbProgressOwner || $book->canReadEresource()))
    );
    $mbProgressArchived = $mbProgressOwner && ($mbProgressArchived ?? false);
    $mbProgressOverall = $mbProgressOwner ? ($readingHistory->status ?? 'none') : 'none';
    $mbDetailProgress = $mbProgressCanShow
        ? \App\Support\ReadingProgress::calculate(
            $mbProgressOwner ? $readingHistory->historyData : null,
            $mbProgressArchived ? null : $book->auto_toc,
            $mbProgressOverall
        ) : null;
@endphp
@if($mbDetailProgress !== null)
<style>
    .mb-detail-progress-track {
        display:block;
        width:100%;
        height:11px;
        background-color:#e4ebf0;
        border-radius:6px;
        overflow:hidden;
        border:1px solid #cad6df;
    }
    .mb-detail-progress-fill {
        display:block;
        height:100%;
        border-radius:5px;
        transition:width .2s ease;
    }
    #mbHistoryProgressDock {
        position:fixed;
        bottom:calc(12px + env(safe-area-inset-bottom, 0px));
        left:50%;
        transform:translateX(-50%);
        width:420px;
        max-width:calc(100vw - 24px);
        z-index:1020;
        background:#fff;
        border:1px solid #c6d3dd;
        border-radius:9px;
        padding:9px 12px;
        box-shadow:0 3px 14px rgba(35,55,70,.13);
        color:#344b60;
        pointer-events:none;
        box-sizing:border-box;
    }
    #mbHistoryProgressDock[hidden], body.modal-open #mbHistoryProgressDock {display:none!important;}
    #mbHistoryProgressDock .mb-detail-progress-track {height:7px;}
    @media(prefers-reduced-motion: reduce) {.mb-detail-progress-fill {transition:none;}}
</style>
<div id="mbDetailReadingProgress" class="form-group row align-items-center"
     data-overall-status="{{ $mbProgressOverall }}"
     data-archived="{{ $mbProgressArchived ? '1' : '0' }}"
     data-total-pages="{{ $mbDetailProgress['total_pages'] }}"
     @if($mbDetailProgress['percent'] === null && !$mbProgressHistoryView) hidden style="display:none!important" @endif>
    <div class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __('Reading progress') }}</div>
    <div class="col-md-9">
        <div class="d-flex align-items-center justify-content-between mb-1">
            <small class="text-muted" data-mb-progress-count>
                @if($mbDetailProgress['total_pages'] > 0)
                    {{ number_format($mbDetailProgress['completed_pages']) }} / {{ number_format($mbDetailProgress['total_pages']) }} {{ __('Pages completed') }}
                @elseif($mbDetailProgress['percent'] === null)
                    {{ __('Not Available') }}
                @endif
            </small>
            <strong data-mb-progress-value>{{ $mbDetailProgress['percent'] !== null ? $mbDetailProgress['percent'] . '%' : '—' }}</strong>
        </div>
        <div class="mb-detail-progress-track"
             role="progressbar" aria-label="{{ __('Reading progress') }}"
             aria-valuemin="0" aria-valuemax="100"
             @if($mbDetailProgress['percent'] !== null) aria-valuenow="{{ $mbDetailProgress['percent'] }}" @else aria-valuetext="{{ __('Not Available') }}" @endif>
            <div data-mb-progress-fill class="mb-detail-progress-fill"
                 style="width:{{ $mbDetailProgress['percent'] ?? 0 }}%;background-color:{{ $mbProgressArchived ? '#85929e' : ($mbDetailProgress['percent'] === 100 ? '#38865c' : '#43899a') }};">
            </div>
        </div>
    </div>
</div>
@if($mbProgressHistoryView)
<div id="mbHistoryProgressDock" hidden aria-hidden="true">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <small class="font-weight-bold">{{ __('Reading progress') }}</small>
        <strong data-mb-dock-value>{{ $mbDetailProgress['percent'] !== null ? $mbDetailProgress['percent'] . '%' : '—' }}</strong>
    </div>
    <div class="mb-detail-progress-track">
        <div data-mb-dock-fill class="mb-detail-progress-fill"
             style="width:{{ $mbDetailProgress['percent'] ?? 0 }}%;background-color:{{ $mbProgressArchived ? '#85929e' : ($mbDetailProgress['percent'] === 100 ? '#38865c' : '#43899a') }};"></div>
    </div>
</div>
@endif
<script>
(function () {
  const mainProgress = document.getElementById('mbDetailReadingProgress');
  const dock = document.getElementById('mbHistoryProgressDock');
  // The restored ToC bookmark can be hundreds of rows below the main bar.
  // Keep a compact indicator visible only while that main bar is off-screen.
  function refreshDockVisibility() {
    if (!mainProgress || !dock) return;
    const rect = mainProgress.getBoundingClientRect();
    dock.hidden = mainProgress.hidden || (rect.height > 0 && rect.top >= 0 && rect.bottom <= window.innerHeight);
  }
  if (mainProgress && dock) {
    document.body.appendChild(dock);
    if (typeof IntersectionObserver === 'function') {
      const observer = new IntersectionObserver(refreshDockVisibility, {threshold:[0,1]});
      observer.observe(mainProgress);
    } else {
      window.addEventListener('scroll', refreshDockVisibility, {passive:true});
    }
    window.addEventListener('resize', refreshDockVisibility, {passive:true});
    window.addEventListener('pageshow', refreshDockVisibility);
    refreshDockVisibility();
  }

  // Recompute from the complete history returned by the existing status API.
  // Include navigation-only parent ranges as well as readable children.
  // Merge overlapping page intervals instead of counting sections or pages twice.
  function countDistinct(ranges) {
    if (!ranges.length) return 0;
    ranges.sort((a,b) => a[0] - b[0] || a[1] - b[1]);
    let [start,end] = ranges[0], count = 0;
    for (let i = 1; i < ranges.length; i++) {
      const [a,b] = ranges[i];
      if (a <= end) end = Math.max(end,b);
      else { count += end - start + 1; start = a; end = b; }
    }
    return count + end - start + 1;
  }
  function pageNumber(value) {
    if (typeof value !== 'number' && typeof value !== 'string') return null;
    if (typeof value === 'string' && !/^[+-]?\d+$/.test(value.trim())) return null;
    const n = Number(value);
    return Number.isSafeInteger(n) && n >= 1 ? n : null;
  }
  window.mbRefreshReadingProgress = function(history, overallStatus) {
    const root = document.getElementById('mbDetailReadingProgress');
    if (!root || root.dataset.archived === '1') return;
    if (typeof history === 'string') {
      try { history = JSON.parse(history); } catch (_) { return; }
    }
    if (!history || typeof history !== 'object') return;
    const all = [], done = [];
    for (const section of Object.values(history)) {
      if (!section || typeof section !== 'object') continue;
      const start = pageNumber(section.start ?? section.page);
      const end = pageNumber(section.end ?? section.page ?? start);
      if (start === null || end === null || end < start) continue;
      all.push([start,end]);
      if (section.status === 'completed') done.push([start,end]);
    }
    const status = typeof overallStatus === 'string' ? overallStatus : root.dataset.overallStatus;
    root.dataset.overallStatus = status || 'none';
    const total = countDistinct(all) || Number(root.dataset.totalPages || 0);
    let completed = Math.min(total,countDistinct(done));
    if (status === 'completed') completed = total;
    const percent = status === 'completed' ? 100 : total === 0 ? null :
        completed === total ? 100 : Math.min(99,Math.floor((completed / total) * 100));
    if (percent === null) return;
    root.hidden = false;
    root.style.removeProperty('display');
    root.dataset.totalPages = String(total);
    const count = root.querySelector('[data-mb-progress-count]');
    const value = root.querySelector('[data-mb-progress-value]');
    const fill = root.querySelector('[data-mb-progress-fill]');
    const track = root.querySelector('[role="progressbar"]');
    count.textContent = total > 0 ? completed.toLocaleString() + ' / ' + total.toLocaleString() + ' ' + @json(__('Pages completed')) : '';
    value.textContent = percent + '%';
    fill.style.width = percent + '%';
    fill.style.backgroundColor = percent === 100 ? '#38865c' : '#43899a';
    track.setAttribute('aria-valuenow',String(percent));
    track.removeAttribute('aria-valuetext');
    if (dock) {
      dock.querySelector('[data-mb-dock-value]').textContent = value.textContent;
      const dockFill = dock.querySelector('[data-mb-dock-fill]');
      dockFill.style.width = fill.style.width;
      dockFill.style.backgroundColor = fill.style.backgroundColor;
      refreshDockVisibility();
    }
  };
})();
</script>
@endif
