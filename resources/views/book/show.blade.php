<?php
    // Pre-loading the code values for performance
    $field_arr=array();
    \vwmldbm\code\get_field_name_all('book',$field_arr);

    $field_arr2=array();
    \vwmldbm\code\get_field_name_all('book_copy',$field_arr2);

    $c_rstatus_arr=array();
    \vwmldbm\code\get_code_name_all($c_rstatus_arr,'code_c_rstatus');
    
    $perm['R'] ='Y'; // Read permission
	$isAdmin = (Auth::check() && Auth::user()->isAdmin()) ? true : false;
    $canManageBook = Auth::check() && Auth::user()->canManageBook($book);
    $isEresource = ($book->files ? true : false);
    $canReadEresource = $book->canReadEresource();

 // if the normal user logged in, and has reading history use it otherwise use book's auto_toc
    $tocOrigin = null; // ToC(Table of Contents) from either book or reading history
    $bookTocMode = false;
    $historyTocMode = false;

    if(!Auth::check() || $isAdmin) { // guest mode or admin
        if(!empty($book->auto_toc)) {
            $tocOrigin = $book->auto_toc;
            $bookTocMode = true;
        } 
    } 


// Bilingual Reader: precompute values before Blade's @json directive.
// @json's argument parser should not receive nested functions with commas.
$readerAiIconUrl = config('app.url', '/mindbridger') . '/image/ai-assistant.png';
$readerSourceLang = config('book_audio.languages', [])[(string) $book->c_lang] ?? 'auto';
$readerTranslationUrl = route('book.bilingual.translate', ['book' => $book->id]);
$readerStoredFiles = array_values(array_filter(explode(';', (string) $book->rfiles), 'strlen'));
$readerPdfFileUrl = !empty($readerStoredFiles)
    ? route('book.ebooks.file', ['rid' => $book->rid, 'rf' => $readerStoredFiles[0]])
    : null;
$readerPdfWorkerUrl = config('app.url', '/mindbridger') . '/lib/pdf.js/build/pdf.worker.js';
$readerCurrentLocale = app()->getLocale();
$readerManagedLang = \vwmldbm\code\manage_lang($readerCurrentLocale, 'ccode');

// book share link: In multi-inst mode, inst_uname is needed
    $bookShareLink = config('app.url','/mindbridger').'/book/'.$book->id; // default

    if(config('app.multi_inst') && !empty(config('app.inst_uname'))) {
        $bookShareLink = config('app.url','/mindbridger').'/book/inst/'.config('app.inst_uname').'/{$book->id}';
    }  
?>

@extends('layouts.root')
@section('content')
@php
    $mbViewName = 'Book';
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


@php
// url for PDFviewer. Ensure the PDF URL is correctly formed
    $rfiles=explode(';',$book->rfiles);
@endphp

{{-- Also load PDF.js here to fall back to direct reading if the guest iframe is slow. --}}
<script src="{{ config('app.url', '/mindbridger') }}/lib/pdf.js/build/pdf.js"></script>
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


  // Navigate the book ToC without closing the PDF modal.
  // Keep navigation in DOM/ToC order, including single-page and multi-page entries.
  let mbActiveTocButton = null;
  function mbTocEntries() {
    return Array.from(document.querySelectorAll('#tocAccordion button[onclick="goToPage(this)"]')).filter(button => {
      const start = Number(button.getAttribute('data-start') || button.getAttribute('data-page'));
      const end = Number(button.getAttribute('data-end') || start);
      return Number.isInteger(start) && start > 0 && Number.isInteger(end) && end >= start;
    });
  }
  function mbAdjacentToc(delta) {
    const entries = mbTocEntries();
    const index = entries.indexOf(mbActiveTocButton);
    return index < 0 ? null : entries[index + delta] || null;
  }
  function mbUpdateTocControls() {
    const previous = document.getElementById('mbPrevToc');
    const next = document.getElementById('mbNextToc');
    if (previous) previous.disabled = !mbAdjacentToc(-1);
    if (next) next.disabled = !mbAdjacentToc(1);
  }
  function mbMoveToc(delta) {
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
    mbActiveTocButton = button;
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
    $('#fullscreenModal').data({ idx:idx, page: page, start: start, end: end, rf: rf, rid: rid, status: status });

    const $readerModal = $('#fullscreenModal');
    function renderActiveToc() {
        var data = $readerModal.data();
        var viewerUrl = buildViewerUrl(data.rf, data.rid, data.start, data.end);

        const frame = document.getElementById('pdfIframe');
        frame.dataset.mbLoading = '1';
        frame.onload = function () { delete frame.dataset.mbLoading; };
        frame.src = viewerUrl;
        // Build header controls with DOM APIs (avoid injecting page values into HTML).
        const heading = document.getElementById('fullscreenModalLabel');
        heading.textContent = Number(data.start) === Number(data.end)
          ? (@json(__('Page')) + ' ' + data.start)
          : (@json(__('Pages')) + ' ' + data.start + '–' + data.end);

        // Preserve the AI Assistant button (Basic / Advanced notes and quiz).
        const aiIcon = document.createElement('img');
        aiIcon.src = @json($readerAiIconUrl);
        aiIcon.className = 'zoom img-icon-pointer ml-2';
        aiIcon.alt = @json(__('AI Assistant'));
        aiIcon.title = @json(__('AI summary and quiz'));
        aiIcon.style.cursor = 'pointer';
        aiIcon.setAttribute('data-toggle', 'modal');
        aiIcon.setAttribute('data-target', '#aiModal');
        aiIcon.dataset.rid = @json($book->rid);
        aiIcon.dataset.start = data.start;
        aiIcon.dataset.end = data.end;
        heading.appendChild(aiIcon);

        // The separate bilingual reader opens when a language is selected.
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

            
        mbAddTocControls();
        $readerModal[0].dispatchEvent(new Event('mb-reader-section'));
    }
    $readerModal.off('shown.bs.modal.pdf hidden.bs.modal.pdf')
      .on('shown.bs.modal.pdf', renderActiveToc)
      .on('hidden.bs.modal.pdf', function () {
        mbActiveTocButton = null;
        document.getElementById('pdfIframe').src = 'about:blank';
      });
    if ($readerModal.hasClass('show')) renderActiveToc();
    else $readerModal.modal('show');
  }

// change the section's status of the reading history
  function section_status_change(st) {
    var data = $('#fullscreenModal').data();
    $.ajax({
        url: "{{ route('reading_history.section_set_status', ['book' => $book->id]) }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            idx: data.idx,              // ToC index
            status: st,          // New status
        },
        success: function (response) {
            console.log("Status updated:", response);
            if(st == 'completed') window.location.href = window.location.pathname; // don't have to reload the page
            else {
                window.location.href = window.location.pathname + "?idx=" + data.idx;
            }
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            alert("Error updating section status.");
        }
    });
  }

</script>

<script>
  // this is to reopne the full screen section reading window after changing the section reading status
    window.addEventListener("load", function() {
        // Parse URL params
        let params = new URLSearchParams(window.location.search);
        let idx = params.get("idx");

        if (idx) {
            // Find button with that idx
            let btn = Array.from(document.querySelectorAll('#tocAccordion button[onclick="goToPage(this)"]')).find(b => b.getAttribute('data-idx') === idx);
            if (btn) {
                goToPage(btn);  // or btn.click()
            }

            // Optionally clear the param (so reload again won't repeat)
            // history.replaceState(null, "", window.location.pathname);
        }
    });

</script>

<!-- top icons and buttons -->
<div class="container mt-0">
    <div class="row">
        <div class="col-12">
            <div class="book-content-wrapper">
                <div class="book-header d-flex justify-content-start align-items-center">
                @if($canManageBook)
                    <span class="action-icon-wrapper">
                        <i class="fas fa-cog zoom img-icon-pointer" onClick="window.location='{{config('app.url','/mindbridger')."/book/".$book->id}}/edit'" style="cursor:pointer; font-size: 24px; color: #6c757d;"></i>
                    </span>
                @endif
                    <span class="action-icon-wrapper">
                        <i class="fas fa-share-alt zoom img-icon-pointer" onClick="openSharePopup()" style="cursor:pointer; font-size: 24px; color: #6c757d;"></i>
                    </span>
                    <script>
                        function openSharePopup() {
                            const shareUrl = '<?=$bookShareLink?>';
                            const shareTitle = '<?=addslashes($book->title)?>';
                            const shareText = '<?=addslashes($book->author)?> - <?=addslashes($book->title)?>';
                            
                            // Create share popup
                            const popup = document.createElement('div');
                            popup.className = 'share-popup-overlay';
                            popup.innerHTML = `
                                <div class="share-popup">
                                    <div class="share-popup-header">
                                        <h5 class="mb-0">{{__("Share this resource")}}</h5>
                                        <button type="button" class="close-btn" onclick="closeSharePopup()">&times;</button>
                                    </div>
                                    <div class="share-popup-body">
                                        <div class="share-options">
                                            <button class="share-btn share-facebook" onclick="shareToFacebook('${shareUrl}', '${shareTitle}')">
                                                <i class="fab fa-facebook-f"></i>
                                                Facebook
                                            </button>
                                            <button class="share-btn share-twitter" onclick="shareToTwitter('${shareUrl}', '${shareText}')">
                                                <i class="fab fa-twitter"></i>
                                                Twitter
                                            </button>
                                            <button class="share-btn share-linkedin" onclick="shareToLinkedIn('${shareUrl}', '${shareTitle}', '${shareText}')">
                                                <i class="fab fa-linkedin-in"></i>
                                                LinkedIn
                                            </button>
                                            <button class="share-btn share-email" onclick="shareToEmail('${shareUrl}', '${shareTitle}', '${shareText}')">
                                                <i class="fas fa-envelope"></i>
                                                Email
                                            </button>
                                        </div>
                                        <div class="share-url-section">
                                            <label for="share-url" class="form-label">{{__("Or copy the link")}}:</label>
                                            <div class="input-group">
                                                <input type="text" id="share-url" class="form-control" value="${shareUrl}" readonly>
                                                <div class="input-group-append">
                                                    <button class="btn btn-outline-secondary" type="button" onclick="copyShareUrl()">
                                                        {{__("Copy")}}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                            
                            document.body.appendChild(popup);
                            document.body.style.overflow = 'hidden';
                        }
                        
                        function closeSharePopup() {
                            const popup = document.querySelector('.share-popup-overlay');
                            if (popup) {
                                popup.remove();
                                document.body.style.overflow = 'auto';
                            }
                        }
                        
                        function shareToFacebook(url, title) {
                            const shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
                            window.open(shareUrl, '_blank', 'width=600,height=400');
                        }
                        
                        function shareToTwitter(url, text) {
                            const shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(url)}`;
                            window.open(shareUrl, '_blank', 'width=600,height=400');
                        }
                        
                        function shareToLinkedIn(url, title, text) {
                            const shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`;
                            window.open(shareUrl, '_blank', 'width=600,height=400');
                        }
                        
                        function shareToEmail(url, title, text) {
                            const subject = encodeURIComponent(title);
                            const body = encodeURIComponent(`${text}\n\n${url}`);
                            const mailtoUrl = `mailto:?subject=${subject}&body=${body}`;
                            window.location.href = mailtoUrl;
                        }
                        
                        function copyShareUrl() {
                            const urlInput = document.getElementById('share-url');
                            urlInput.select();
                            urlInput.setSelectionRange(0, 99999);
                            navigator.clipboard.writeText(urlInput.value)
                                .then(() => {
                                    const copyBtn = urlInput.nextElementSibling.querySelector('button');
                                    const originalText = copyBtn.textContent;
                                    copyBtn.textContent = '{{__("Copied!")}}';
                                    copyBtn.classList.add('btn-success');
                                    setTimeout(() => {
                                        copyBtn.textContent = originalText;
                                        copyBtn.classList.remove('btn-success');
                                    }, 2000);
                                })
                                .catch((error) => {
                                    alert(`{{__("Copy failed!")}} ${error}`);
                                });
                        }
                    </script>

                @if(Auth::check() && !$isAdmin)
                    <span class="action-icon-wrapper">
                        <!-- Favorite Checkbox with Heart Icon -->
                        <label style="cursor:pointer;" class="mb-0">
                            <input type="checkbox" id="favorite-checkbox" style="display:none;" onchange="toggleFavorite(this)">
                            <i id="favorite-icon" class="fa-heart zoom img-icon-pointer far" style="cursor:pointer; font-size: 24px; color: #dc3545;"></i>
                        </label>
                    </span>
                    <span class="action-icon-wrapper">
                        <label style="cursor:pointer;">
                                <input type="checkbox" id="eshelf-checkbox" style="display:none;" onchange="toggleEshelf(this)">
                            <i id="eshelf-icon" class="far fa-bookmark zoom img-icon-pointer" 
                                style="font-size: 24px; color:#28a745;"></i>
                        </label>
                    </span>            
                    <!-- Reading Time Information -->
                    <div id="reading-time-info" class="mt-2" style="display: none;">
                        <small class="text-muted">
                            <i class="fas fa-clock mr-1"></i>
                            <span id="start-time-text"></span>
                            <span id="end-time-text"></span>
                        </small>
                    </div>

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

                      </label>
                      @if(!empty($readingHistory) && $readingHistory->status == 'completed')
                      <label>     
                        <span class="badge badge-success">
                            {{ __('Finished') }}
                        </span>
                      </label>
                      @endif
                    
                      <!-- My Reading History Button and Modal -->
                      @if(!empty($readingHistory))
                        <label>
                            <a href="{{ route('reading.history.show', ['book' => $book->id]) }}" class="resource-link">
                                <button type="button" id="myReadingButton"
                                    class="btn btn-sm btn-primary ml-2">
                                    {{ __('Go to my Reading History') }}
                                </button>
                            </a>
                        </label>
                      @endif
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
                                                document.getElementById('eshelf-checkbox').checked=true;
                                                toggleEshelf(document.getElementById('eshelf-checkbox'));
                      
                                                // window.location.href = window.location.pathname; // clear section window qeury 
                                                window.location.href = "{{ route('reading.history.show', ['book' => $book->id]) }}";
                                                
                                                /* alert("Let's start reading!"); */
                                            } else {
                                                console.warn("Unexpected response:", response);
                                                document.getElementById('startReadingButton').style.display = 'inline';
                                                alert("Failed to update status.");
                                            }
                                        },
                                        error: function (xhr) {
                                            console.error("Error:", xhr.responseText);
                                            document.getElementById('startReadingButton').style.display = 'inline';
                                            alert("Something went wrong!");
                                        }
                                    });
                                } else {
                                    return false; // User cancelled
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
          <!-- Favorite Small Modal -->
            <div class="modal fade" id="favModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
                    <div class="modal-content text-center">
                    <div class="modal-body">
                        <p id='fav_small_p' class="mb-0 text-success">{{ __('Added to your favorite list') }}</p>
                    </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="favModalD" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
                    <div class="modal-content text-center">
                    <div class="modal-body">
                        <p id='fav_small_p' class="mb-0 text-info">{{ __('Removed from your favorite list') }}</p>
                    </div>
                    </div>
                </div>
            </div>
          <!-- End of Favorite Small Modal -->

          <!-- Eshelf Small Modal -->
            <div class="modal fade" id="eshelfModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
                    <div class="modal-content text-center">
                    <div class="modal-body">
                        <p id='fav_small_p' class="mb-0 text-success">{{ __('Added to your e-Shelf list') }}</p>
                    </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="eshelfModalD" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
                    <div class="modal-content text-center">
                        <div class="modal-body">
                            <p id='fav_small_p' class="mb-0 text-info">{{ __('Removed from your e-Shelf list') }}</p>
                        </div>
                    </div>
                </div>
            </div>
          <!-- End of Eshelf Small Modal -->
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

            @if(filled($book->creator))
            <div class="form-group row">
                <label for="creator" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Creator") }}</label>
                <div class="col-md-9">
                    <div class="form-control border-0">{{ $book->creator }}</div>
                </div>
            </div>
            @endif

            
            <!-- ToC Display: Accordion -->
            <?php
                $userToC = !empty($tocOrigin) ? true : false; // whether ToC data exists from user's reading history
                $bookToC = !empty($book->auto_toc) ? true : false; 

                $theToC = $userToC ? $tocOrigin : ($bookToC ? $book->auto_toc : null);
            ?>

            @if($canReadEresource && ($userToC || $bookToC))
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

                            foreach ($toc as $item) {
                                $item = [
                                    'idx' => $item['idx'] ?? 0,
                                    'title' => $item['title'] ?? 'Untitled',
                                    'page'  => $item['page'] ?? ($item['start'] ?? null),   // legacy single page
                                    'start' => $item['start'] ?? ($item['page'] ?? null),
                                    'end'   => $item['end']   ?? ($item['page'] ?? null),
                                    'level' => $item['level'] ?? 1
                                ];

                                if ($item['level'] <= 1) {
                                    if ($current) $chapters[] = $current;

                                    $current = [
                                        'idx' =>    $item['idx'],
                                        'title'    => $item['title'],
                                        'page'     => $item['page'] ?? ($item['start'] ?? null),
                                        'start'    => $item['start'],
                                        'end'      => $item['end'],
                                        'children' => []
                                    ];
                                } else {
                                    if (!$current) { // in case JSON starts with > level 1
                                        $current = [
                                            'idx' => $item['idx'],
                                            'title'    => 'Chapter',
                                            'page'     => null,
                                            'start'    => null,
                                            'end'      => null,
                                            'children' => []
                                        ];
                                    }
                                    $current['children'][] = $item;
                                }
                            }
                            if ($current) $chapters[] = $current;
                            @endphp
                        </div> <!-- end of accordion -->
                        
                        <!-- Fullscreen Modal: For the section of book -->
                        <!-- Large Close button for the PARENT PDF viewer (not the bilingual reader). -->
                        <style>

/* Compact reader toolbar; wrap only when the available width requires it. */
#fullscreenModalLabel { flex:1; min-width:0; display:flex; flex-wrap:wrap; align-items:center; gap:5px; font-size:1rem; }
#fullscreenModalLabel > * { flex-shrink:0; }
#fullscreenModalLabel > .ml-2 { margin-left:0 !important; }
#fullscreenModalLabel .mb-toc-title { flex:0 1 auto; min-width:0; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
#fullscreenModalLabel #mbSectionTimes { white-space:nowrap; }
#fullscreenModalLabel #mbPrevToc, #fullscreenModalLabel #mbNextToc { min-width:38px; font-weight:700; }
#fullscreenModal .modal-header { align-items:center; gap:6px; padding:4px 8px !important; }

                          #fullscreenModal .mb-pdf-close {
                            display: inline-flex; align-items: center; justify-content: center;
                            gap: 6px; flex-shrink: 0; min-height: 36px; min-width: 90px;
                            padding: 5px 10px; border: 2px solid #334E68;
                            border-radius: 9px; background: #334E68; color: #fff;
                            font-size: 1.06rem; font-weight: 700; line-height: 1.2;
                            cursor: pointer;
                          }
                          #fullscreenModal .mb-pdf-close .mb-pdf-close-x {
                            font-size: 1.5rem; font-weight: 800; line-height: 1;
                          }
                          #fullscreenModal .mb-pdf-close:hover,
                          #fullscreenModal .mb-pdf-close:focus {
                            background: #334E68; border-color: #334E68; color: #fff;
                          }
                          #fullscreenModal .mb-pdf-close:focus-visible {
                            outline: 3px solid #2563eb; outline-offset: 2px;
                          }
                          @media (max-width: 680px) {
                            #fullscreenModal .mb-pdf-close {
                              min-height: 44px; min-width: 100px; padding: 8px 12px;
                              gap: 6px; font-size: .96rem;
                            }
                          }
                        </style>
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
                                        <button type="button" class="mb-pdf-close ml-2" data-dismiss="modal"
                                                aria-label="Close PDF viewer">
                                            <span>{{ __('Close') }}</span>
                                            <span class="mb-pdf-close-x" aria-hidden="true">&times;</span>
                                        </button>
                                    </div>

                                    <div class="modal-body p-0">
                                        <!-- PDF.js iframe -->
                                        <iframe id="pdfIframe" title="PDF Viewer"
                                            style="width:100%; height:100%; border:0;" allow="fullscreen">
                                        </iframe>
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
                                    $hasChildren = !empty($ch['children']);
                                @endphp

                                <div class="card">
                                  <div class="card-header" id="{{ $headingId }}">
                                    <h5 class="mb-0 d-flex align-items-center justify-content-between">                      
                                        {{-- If chapter has children, make title clickable to expand --}}
                                        @if($hasChildren)
                                            <button class="btn btn-link" type="button"  
                                                data-idx="{{ $ch['idx'] }}"
                                                data-toggle="collapse"
                                                data-target="#{{ $collapseId }}" 
                                                aria-expanded="false" 
                                                aria-controls="{{ $collapseId }}"
                                                data-start="{{ $startPage }}"
                                                data-end="{{ $endPage }}"
                                                data-rf="{{ e($rfiles[0]) }}"
                                                data-rid="{{ e($book->rid) }}"
                                            >

                                                {{ $ch['title'] }}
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
                                            <span class="btn" style="pointer-events: none; cursor: default;">
                                                {{ $ch['title'] }}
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
                                                onclick="goToPage(this)"
                                            >
                                                {{ __('Go to page') }}
                                            </button>
                                        @endif
                                    </h5>
                                  </div>
                                
                                {{-- Only render collapsible body if children exist --}}
                                @if($hasChildren)
                                  <div id="{{ $collapseId }}" class="collapse" aria-labelledby="{{ $headingId }}" data-parent="#tocAccordion">
                                    <div class="card-body p-0">
                                        <ul class="list-group list-group-flush">
                                        @foreach($ch['children'] as $child)
                                            @php
                                                $cStart = $child['start'] ?? $child['page'];
                                                $cEnd   = $child['end'] ?? $child['page'];

                                            @endphp
                                            <li class="list-group-item d-flex align-items-center justify-content-between">
                                            <span>
                                                @if(($child['level'] ?? 2) > 2)
                                                    <span class="text-muted mr-2" style="display:inline-block; width: {{ (($child['level']-2)*14) }}px;"></span>
                                                @endif
                                                    {{ $child['title'] }}
                                            </span>

                                            @if(!is_null($child['page']))
                                                <button type="button"
                                                    class="btn btn-outline-secondary btn-sm"
                                                    data-idx="{{ $child['idx'] }}"
                                                    data-start="{{ $cStart }}"
                                                    data-end="{{ $cEnd }}"
                                                    data-rf="{{ e($rfiles[0]) }}"
                                                    data-rid="{{ e($book->rid) }}"                                                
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
                    <script>
                        $(document).ready(function () {
                            // Expand all accordion panels
                            $('#tocAccordion .collapse').each(function () {
                                $(this).collapse('show');
                            });

                        });
                    </script>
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
                @auth
                    <?PHP
                        $video_txt=show_list_videos($book,$perm,$book->rid);
                    ?>
                    @if($video_txt!='')
                        <div class="form-group row">
                            <label for="video" class="col-md-3 col-form-label text-md-right font-weight-bold">{{__('Video') }}</label>
                            <div class="col-md-9">                                     
                                <?=$video_txt?>                                                         
                            </div>
                        </div>
                    @endif
                @endauth
                
                <div class="form-group row">
                    <label for="e-Resources" class="col-md-3 col-form-label text-md-right font-weight-bold">
                        {{ __('e-Resources') }}                               
                    </label>
                    @if($canReadEresource) 
                    <div class="col-md-9">
                        <?PHP 
                            echo show_list_old_files($book,$perm,$book->rid);                                
                        ?>
                        <ol id='fileList'></ol>                               
                                                    
                    </div>
                    @else
                        <div class="col-md-9">
                        <span style='color:magenta;'>
                            {{__("Log in required")}}
                        </span>
                        </div>
                    @endif
                </div>
            @endif


            <div class="form-group row">
                <label for="rtype" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Type") }}</label>

                <div class="col-md-9">
                    <div class='form-control border-0'><?=\vwmldbm\code\get_c_name('code_c_rtype',$book->c_rtype)?></div>
                </div>
            </div>

            @if(\vwmldbm\code\is_code_usable('code_c_genre'))    
            <div class="form-group row">
                <label for="c_genre" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Genre") }}</label>

                <div class="col-md-9">
                    <div class='form-control border-0'><?=\vwmldbm\code\get_c_name('code_c_genre',$book->c_genre)?></div>
                </div>
            </div>
            @endif

            @if(\vwmldbm\code\is_code_usable('code_c_grade'))
                <div class="form-group row">
                    <label for="c_grade" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Grade") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'><?=\vwmldbm\code\get_c_name('code_c_grade',$book->c_grade)?></div>
                    </div>
                </div>
            @endif

            @if(\vwmldbm\code\is_code_usable('code_c_category'))
                <div class="form-group row">
                    <label for="c_category" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Category") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'><?=\vwmldbm\code\get_c_name('code_c_category',$book->c_category)?></div>
                    </div>
                </div>
            @endif
            
            @if(\vwmldbm\code\is_code_usable('code_c_category2'))
                <div class="form-group row">
                    <label for="c_category2" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Category2") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'><?=\vwmldbm\code\get_c_name('code_c_category2',$book->c_category2)?></div>
                    </div>
                </div>
            @endif

                <div class="form-group row">
                    <label for="c_lang" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Language") }}</label>

                    <div class="col-md-9">
                        <span class='form-control border-0'>
                            <?=\vwmldbm\code\print_code('vwmldbm_c_lang',$book->c_lang,'c_lang',null,null,null,'RD_ONLY',null,"class='form-control'");?>
                        </span>
                    </div>
                </div>
                

                <div class="form-group row">
                    <label for="e_resource_yn" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("e-Resource") }}</label>
                    <div class="col-md-9">
                        <div class='form-control border-0'>                            
                            <?PHP
                            echo \vwmldbm\code\print_c_yn('e_resource_yn',$book->e_resource_yn,null,'RD_ONLY',null,'Y_BLUE');
                            ?>
                        </div>                             
                    </div>
                </div>                                    

                <div class="form-group row">
                    <label for="desc" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Description") }}</label>

                    <div class="col-md-9">
                        <div class='form-control-static overflow-auto' style='max-height:600px;min-height:100px;'>
                            {{ stripslashes((string) $book->desc) }}
                        </div>                         
                    </div>
                </div>

                <div class="form-group row">
                    <label for="publisher" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Publisher") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'>{{ $book->publisher }}</div>
                    </div>
                </div>
                
                <div class="form-group row">
                    <label for="publisher" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("URL") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'><a href='{{ $book->url }}' target='_blank'>{{ $book->url }}</a></div>
                    </div>
                </div>

                <div class="form-group row">
                    <label for="pub_date" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Pub Date") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'>{{ $book->pub_date }}</div>
                    </div>
                </div>
                
                <div class="form-group row">
                    <label for="isbn" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("ISBN") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'>{{ $book->isbn }}</div>
                    </div>
                </div>

                <div class="form-group row">
                    <label for="eisbn" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("eISBN") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'>{{ $book->eisbn }}</div>
                    </div>
                </div>

                <div class="form-group row">
                    <label for="keywords" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Keywords") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'>{{ $book->keywords }}</div>                               
                    </div>
                </div>

                <div class="form-group row">
                    <label for="price" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Price") }}</label>

                    <div class="col-md-9">
                        <div class='form-control border-0'>{{ $book->price }}</div>                               
                    </div>
                </div>

                <div class="form-group row">
                    <label for="cover_image" class="col-md-3 col-form-label text-md-right font-weight-bold">{{ __("Cover Image") }}</label>
                    <div class="col-md-9">
                        @if($book->cover_image)
                            <img onClick='open_cover_img(this)' style='cursor:pointer;' src='{{config('app.url','/nwlibrary')}}/storage/cover_images/{{$_SESSION['lib_inst']}}/{{$book->cover_image}}' height='200'>
                            <script>  
                                $(document).ready(function (){
                                    $( "#dialog" ).dialog({
                                        width:'auto',
                                        height:'auto',
                                        maxWidth:'400',
                                        autoOpen: false,
                                        position: {
                                            my: 'middle',
                                            at: 'top',
                                            of: this,
                                        }
                                    });
                                });

                                function open_cover_img(obj) {
                                    $('#dialog').dialog('open');    
                                    $('#dialog_img').attr("src",obj.src);                                            
                                }
                            </script>

                            <div id="dialog" title="" style="display:none; align-top;">
                                <img id='dialog_img' width='100%'>
                            </div>    
                        @endif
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
<div class="row mt-4">
        <div class="col-12">
            <table class="table table-striped table-responsive-md">
                <tr>
                    <th> </th>
                            <th>{{__("barcode")}}</th>
                            <th>{{__("call_no")}}</th>
                            <th>{{__("location")}}</th>
                            <th>{{__("c_rstatus")}}</th>
                </tr>
                <?PHP $cnt=1; ?>
            @foreach($book_copy as $bc)                  
                <tr>
                    <td>{{$cnt++}}</td> 
                    <td>{{$bc['barcode']}}</td>
                    <td>{{$bc['call_no']}}</td>
                    <td>{{$bc['location']}}</td>
                    <td>
                        <?PHP
                            if(isset($c_rstatus_arr[$bc['c_rstatus']])) echo $c_rstatus_arr[$bc['c_rstatus']];
                        ?>
                    </td>
                </tr>
            @endforeach
            </table>
        </div>
    </div>
</div>

<!-- AI Assistant Modal -->
<div class="modal fade" id="aiModal" tabindex="-1" role="dialog" aria-labelledby="aiModalLabel" aria-hidden="true">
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

    $('#aiModal').on('show.bs.modal', function(event) {
        const trigger = $(event.relatedTarget);
        $(this).data('start', trigger.data('start'));
        $(this).data('end', trigger.data('end'));
        $('#aiAssistantMode').val('basic');
        fetchAiData();
    }).on('hidden.bs.modal', function() {
        cancelAiAssistantRequest();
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

<!-- Full-screen bilingual reader overlay (inside the SAME browser tab).
     A custom overlay is used instead of stacking a second Bootstrap modal above the PDF modal. -->
<style>
  #bilingualReaderModal.mb-reader-overlay { display:none; position:fixed; inset:0; z-index:2000;
    background:#f7f9fc; color:#1e293b; flex-direction:column; font-family:system-ui,-apple-system,'Segoe UI',Arial,sans-serif;
    font-size:16px; line-height:1.65; }
  #bilingualReaderModal.mb-reader-overlay.is-open { display:flex; }
  #bilingualReaderModal .mb-reader-header { flex:none; padding:12px 22px 10px;
    background:#fff; border-bottom:1px solid #dce4ee; box-shadow:0 1px 6px rgba(15,23,42,.04); }
  #bilingualReaderModal .mb-reader-topline { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px; }
  #bilingualReaderModal #bilingualBookTitle { font-size:1.25rem; font-weight:650; line-height:1.35; margin:0; }
  #bilingualReaderModal #bilingualSubtitle { font-size:.9rem; color:#64748b; margin-top:2px; }
  /* Large, high-contrast Close × button at the upper-right, like the PDF viewer. */
  #bilingualReaderModal .mb-reader-close { flex:none; display:inline-flex; align-items:center; justify-content:center;
    gap:10px; white-space:nowrap; min-width:138px; min-height:52px; padding:10px 22px;
    border:2px solid #81864a; border-radius:10px; background:#81864a;
    color:white; font-size:1.08rem; line-height:1.2; font-weight:700; cursor:pointer;
    box-shadow:0 2px 6px rgba(128,128,0,.18); }
  #bilingualReaderModal .mb-reader-close .close-x { font-size:1.5rem; line-height:1; font-weight:800; }
  #bilingualReaderModal .mb-reader-close:hover { background:#81864a; border-color:#991b1b; color:white; }
  #bilingualReaderModal .mb-reader-close:active { background:#81864a; }
  #bilingualReaderModal .mb-reader-close:focus-visible { outline:3px solid #3b82f6; outline-offset:3px; }
  #bilingualReaderModal .mb-reader-scroll { flex:1; min-height:0; overflow-y:auto; overscroll-behavior:contain; }
  #bilingualReaderModal .mb-reader-main { max-width:980px; padding:8px 18px 45px; margin:0 auto; }
  #bilingualReaderModal .page { margin:28px 0 10px; font-size:1.03rem; color:#334155;
    border-bottom:2px solid #cbd5e1; padding-bottom:8px; }
  #bilingualReaderModal .mb-audio-bar {display:flex;flex-wrap:wrap;gap:6px;width:100%;align-items:center;margin-top:4px}
#bilingualReaderModal [data-narrate] {border:1px solid #bfd3ed;border-radius:8px;background:#eef5ff;color:#174985;padding:7px 10px;min-height:38px;font:600 14px/1.3 system-ui;cursor:pointer}
#bilingualReaderModal [data-narrate="translation"] {color:#115e59;background:#e6faf4;border-color:#a9dfd4}
#bilingualReaderModal [data-narrate][aria-pressed="true"] {background:#164e63;color:white}
#bilingualReaderModal [data-narrate]:disabled {opacity:.55;cursor:default}
#bilingualReaderModal .mb-audio-status {font:500 12px/1.3 system-ui;color:#475569}
#bilingualReaderModal .mb-speaking {background:#fef3b6;border-radius:4px;box-shadow:0 0 0 3px #fef3b6}
@media print {#bilingualReaderModal .mb-audio-bar {display:none}}
#bilingualReaderModal .language-head { font-weight:700; color:#475569; padding:10px 2px; }
  #bilingualReaderModal .pair { background:white; border:1px solid #e2e8f0; border-radius:9px;
    padding:12px 16px; margin:14px 0; break-inside:avoid; }
  #bilingualReaderModal .original { display:block; white-space:pre-wrap; font-weight:600; color:#1e293b; }
  #bilingualReaderModal .translation { display:block; white-space:pre-wrap; margin-top:3px; color:#0f766e; }
  #bilingualReaderModal .pair [dir="rtl"],
  #bilingualReaderModal .pair [dir="auto"] { text-align:start; unicode-bidi:isolate; }
  #bilingualReaderModal .pair :lang(ar) { line-height:1.95; letter-spacing:normal; }
  #bilingualReaderModal .muted { color:#64748b; }
  #bilingualReaderModal .error { color:#b91c1c; }
  #bilingualReaderModal .notice { margin:14px 0; }
  #bilingualReaderModal .signin-card { margin:26px auto; max-width:620px; padding:26px;
    background:white; border:1px solid #cbd5e1; border-radius:12px; text-align:center;
    box-shadow:0 3px 14px rgba(15,23,42,.05); }
  #bilingualReaderModal .signin-card p { font-size:1.07rem; font-weight:600; color:#334155; }
  #bilingualReaderModal .signin-link { display:inline-block; margin-top:8px; padding:10px 24px;
    border-radius:8px; text-decoration:none; background:#2563eb; color:white; font-weight:600; }
  #bilingualReaderModal .signin-link:hover { background:#1d4ed8; color:white; }
  #bilingualReaderModal .loading-indicator { display:flex; align-items:center; gap:10px;
    padding:7px 12px; margin-top:8px; border-radius:8px; background:#eff6ff;
    color:#1d4ed8; font-size:.9rem; font-weight:600; }
  #bilingualReaderModal .loading-indicator.done { background:#f0fdf4; color:#166534; }
  #bilingualReaderModal .loading-indicator.failed { background:#fef2f2; color:#b91c1c; }
  #bilingualReaderModal .loading-indicator.login-required { background:#eff6ff; color:#1d4ed8; }
  #bilingualReaderModal .spinner { display:inline-block; flex:none; width:20px; height:20px;
    border:3px solid #bfdbfe; border-top-color:#2563eb; border-radius:50%;
    animation:mb-reader-spin .8s linear infinite; }
  @keyframes mb-reader-spin { to { transform:rotate(360deg); } }
  #bilingualReaderModal .loading-indicator.done .spinner,
  #bilingualReaderModal .loading-indicator.failed .spinner { display:none; }
  #bilingualReaderModal .loading-placeholder { padding:42px 15px; text-align:center; color:#475569;
    background:white; border:1px dashed #cbd5e1; border-radius:10px; margin-top:18px; }
  #bilingualReaderModal .loading-placeholder .spinner { width:34px; height:34px;
    border-width:4px; vertical-align:middle; margin-right:10px; }
  #bilingualReaderModal .loading-placeholder[hidden] { display:none; }
  @media(max-width:680px) {
    #bilingualReaderModal .mb-reader-header { padding:10px 12px; }
    #bilingualReaderModal .mb-reader-close { min-width:108px; min-height:46px; padding:8px 12px; font-size:1rem; gap:6px; }
    #bilingualReaderModal .mb-reader-close .close-x { font-size:1.3rem; }
    #bilingualReaderModal .mb-reader-main { padding:4px 10px 28px; }
    #bilingualReaderModal .pair { padding:10px 12px; }
    #bilingualReaderModal #bilingualBookTitle { font-size:1.05rem; }
  }
  @media print {
    #bilingualReaderModal .mb-reader-header { position:static; }
    #bilingualReaderModal .mb-reader-close, #bilingualReaderModal .loading-indicator,
    #bilingualReaderModal .loading-placeholder { display:none; }
  }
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
<div id="bilingualReaderModal" class="mb-reader-overlay" role="dialog" aria-modal="true"
     aria-hidden="true" aria-labelledby="bilingualBookTitle" aria-describedby="bilingualSubtitle">
  <div class="mb-reader-header">
    <div class="mb-reader-topline">
      <div><h2 id="bilingualBookTitle"></h2><div id="bilingualSubtitle"></div></div>
      <div class="mb-bilingual-actions">
<div class="btn-group mb-bilingual-nav" role="group" aria-label="Section navigation">
        <button type="button" id="mbBilingualPrev" class="btn btn-outline-primary" title="{{ __('Previous Section') }}" aria-label="{{ __('Previous Section') }}">&lt;&lt;</button>
        <button type="button" id="mbBilingualNext" class="btn btn-outline-primary" title="{{ __('Next Section') }}" aria-label="{{ __('Next Section') }}">&gt;&gt;</button>
      </div>
      <button type="button" id="bilingualCloseButton" class="mb-reader-close" aria-label="Close bilingual reader">
        <span>{{ __('Close') }}</span><span class="close-x" aria-hidden="true">&times;</span>
      </button>
</div>
    </div>
    <div id="bilingualLoadingIndicator" class="loading-indicator" role="status" aria-live="polite">
      <span class="spinner" aria-hidden="true"></span><span id="bilingualProgress">Preparing PDF text…</span>
    </div>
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
  <div id="bilingualReaderScroll" class="mb-reader-scroll" tabindex="-1">
    <main class="mb-reader-main">
      <div class="language-head"><span class="mb-source-name"></span><span id="bilingualTargetHeading"></span></div>
      <div id="bilingualLoadingPlaceholder" class="loading-placeholder" role="status">
        <span class="spinner" aria-hidden="true"></span><span>Reading PDF text…</span>
      </div>
      <div id="bilingualReaderContent"></div>
    </main>
  </div>
</div>

<!-- Bilingual Reader: uses PDF.js selectable text from the opened section. -->
<script>
(function() {
  'use strict';

  const config = {
    bookTitle: @json($book->title),
    translationUrl: @json($readerTranslationUrl),
    audioMember: @json(Auth::check()),
    sourceLang: @json($readerSourceLang),
    pdfFileUrl: @json($readerPdfFileUrl),
    pdfWorkerUrl: @json($readerPdfWorkerUrl),
    csrf: @json(csrf_token()),
    // Guest users may translate the first selected page only; members get the full section.
    isAuthenticated: @json(Auth::check()),
    signInUrl: @json(route('login')),
    bookPageUrl: @json(route('book.show', ['book' => $book->id])),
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
  let returnReaderState = null;

  // Return to this exact book and section after authentication, for all
  // supported target languages (no state stored in client localStorage).
  function buildReaderSignInUrl() {
    const login = new URL(config.signInUrl, window.location.href);
    if (!returnReaderState) return login.toString();
    const book = new URL(config.bookPageUrl, window.location.href);
    book.searchParams.set('mb_reader', '1');
    book.searchParams.set('mb_idx', returnReaderState.idx);
    book.searchParams.set('mb_start', String(returnReaderState.start));
    book.searchParams.set('mb_end', String(returnReaderState.end));
    book.searchParams.set('mb_lang', returnReaderState.target);
    book.searchParams.set('mb_resume', String(returnReaderState.resumePage));
    // The target is a relative local URL. The server validates it before
    // saving Laravel's `url.intended` in the session.
    login.searchParams.set('return_to', book.pathname + book.search);
    return login.toString();
  }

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
  let currentAbortController = null;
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
    if (currentAbortController) currentAbortController.abort();
    currentAbortController = null;
    loadedKey = null;
    failed = false;
    narration.stop();
    readerModal.querySelector('#bilingualReaderContent').replaceChildren();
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
    document.getElementById('mbBilingualPrev').disabled = !mbAdjacentToc(-1);
    document.getElementById('mbBilingualNext').disabled = !mbAdjacentToc(1);
  }
  function moveBilingualSection(delta) {
    if (!bilingualTarget || !(isReaderOpen())) return;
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

    const container = doc.getElementById('bilingualReaderContent');
    container.replaceChildren(); // no stale text or CTA from an earlier section
    doc.getElementById('bilingualBookTitle').textContent = config.bookTitle;
    doc.getElementById('bilingualSubtitle').textContent = 'MindBridger · ' + @json(__('Pages')) + ' ' + start + '–' + end;
    doc.getElementById('bilingualTargetHeading').textContent = target === 'original' ? '' : ' / ' + targetNames[target] + ' · AI translation';
    const loader = doc.getElementById('bilingualLoadingIndicator');
    loader.classList.remove('done', 'failed', 'login-required');
    doc.getElementById('bilingualProgress').textContent = 'Preparing PDF text…';
    doc.getElementById('bilingualLoadingPlaceholder').hidden = false;
    doc.getElementById('bilingualReaderScroll').scrollTop = 0;
    switchView(1);
    return doc;
  }

  function readerStatus(doc, message, state='loading') {
    if (state === 'failed') failed = true;
    const status = doc.getElementById('bilingualLoadingIndicator');
    status.classList.toggle('done', state === 'done');
    status.classList.toggle('failed', state === 'failed');
    doc.getElementById('bilingualProgress').textContent = message;
    if (state !== 'loading') {
      doc.getElementById('bilingualLoadingPlaceholder').hidden = true;
    }
  }

  function addNotice(doc, container, text, className='notice muted') {
    container.appendChild(popupElement(doc, 'p', className, text));
  }

  function showSignInPrompt(doc, container, previewCompleted=false) {
    readerStatus(doc, previewCompleted ? 'Free preview complete · Sign in for the full section'
                                       : 'Sign in required for the full section', 'done');
    doc.getElementById('bilingualLoadingIndicator').classList.add('login-required');
    doc.getElementById('bilingualLoadingPlaceholder').hidden = true;
    if (container.querySelector('.signin-card')) return;
    const card = popupElement(doc, 'div', 'signin-card');
    card.appendChild(popupElement(doc, 'p', '',
      previewCompleted ? 'You have read your free preview page.'
                       : 'Your free preview is already used for this book.'));
    card.appendChild(popupElement(doc, 'p', '',
      'To see the full section, please'));
    const link = popupElement(doc, 'a', 'signin-link', 'Sign in');
    link.href = buildReaderSignInUrl();
    // Navigate in this tab after the reader shows the preview.
    card.appendChild(link);
    container.appendChild(card);
  }

  const fullSourceDocuments = new WeakSet();
  async function getPDFDocument() {
    const iframe = document.getElementById('pdfIframe');
    // Prefer the existing PDF.js viewer when ready. The fallback below uses
    // the same authorized Laravel file endpoint and works for public guests.
    for (let attempt = 0; attempt < 30; attempt++) {
      try {
        const app = iframe && iframe.contentWindow && iframe.contentWindow.PDFViewerApplication;
        if (!iframe.dataset.mbLoading && app && app.pdfDocument) return app.pdfDocument;
      } catch (error) {
        console.warn('Could not access the PDF viewer frame; using file fallback.', error);
        break;
      }
      await new Promise(resolve => setTimeout(resolve, 500));
    }

    const lib = window.pdfjsLib || window['pdfjs-dist/build/pdf'] || window.PDFJS;
    if (!config.pdfFileUrl || !lib || typeof lib.getDocument !== 'function') {
      throw new Error('PDF.js is not ready. Please reload the book and retry.');
    }
    lib.GlobalWorkerOptions.workerSrc = config.pdfWorkerUrl;
    try {
      const pdf = await lib.getDocument({url: config.pdfFileUrl, withCredentials: true}).promise;
      fullSourceDocuments.add(pdf);
      return pdf;
    } catch (error) {
      throw new Error('Unable to load the e-book PDF (' + (error.message || 'file access error') + ').');
    }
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

  function delayWithAbort(ms, signal) {
    return new Promise((resolve, reject) => {
      if (signal.aborted) return reject(new DOMException('Reader closed', 'AbortError'));
      const timer = setTimeout(() => {
        signal.removeEventListener('abort', cancel);
        resolve();
      }, ms);
      function cancel() {
        clearTimeout(timer);
        reject(new DOMException('Reader closed', 'AbortError'));
      }
      signal.addEventListener('abort', cancel, {once:true});
    });
  }

  async function translateBatch(batch, target, start, end, onRetry, signal) {
    // One guest may require many API batches to translate a full section.
    // Wait after HTTP 429 (rate limiting), and retry brief server errors.
    // No completed sentences are discarded when a batch is retried.
    let throttledRetries = 0;
    let transientRetries = 0;
    for (;;) {
      let response;
      try {
        response = await fetch(config.translationUrl, {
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
      } catch (error) {
        if (signal.aborted) throw error;
        if (++transientRetries > 4) throw error;
        const seconds = Math.min(30, 3 * Math.pow(2, transientRetries - 1));
        if (onRetry) onRetry('Network issue · retrying in ' + seconds + ' seconds…');
        await delayWithAbort(seconds * 1000, signal);
        continue;
      }

      const data = await response.json().catch(() => ({}));
      // If the session expires or a guest preview limit is reached, show CTA.
      if (response.status === 401) {
        // A guest 401 normally means an old, auth-protected route is still
        // active, not that the free preview was successfully consumed.
        if (!config.isAuthenticated) {
          throw new Error('Guest preview blocked (HTTP 401). Verify that the bilingual translation route has no auth middleware and clear Laravel route cache.');
        }
        const error = new Error('Your login session has expired. Please sign in again.');
        error.signInRequired = true;
        throw error;
      }
      if (response.status === 403 && data.sign_in_required) {
        const error = new Error(data.message || 'To see the full section, please Sign in.');
        error.signInRequired = true;
        throw error;
      }
      if (response.status === 429 && throttledRetries++ < 30) {
        const headerSeconds = Number(response.headers.get('Retry-After'));
        const delaySeconds = Math.max(1, Math.min(120, Number.isFinite(headerSeconds) && headerSeconds > 0
          ? headerSeconds + 1 : Number(data.retry_after) || 60));
        if (onRetry) onRetry('Guest translation limit reached · continuing in ' +
          delaySeconds + ' seconds…');
        await delayWithAbort(delaySeconds * 1000, signal);
        continue;
      }
      if ([502, 503, 504].includes(response.status) && ++transientRetries <= 4) {
        const seconds = Math.min(40, 4 * Math.pow(2, transientRetries - 1));
        if (onRetry) onRetry('Translation service busy · retrying in ' + seconds + ' seconds…');
        await delayWithAbort(seconds * 1000, signal);
        continue;
      }
      if (response.status === 419) {
        throw new Error('Session expired. Reload the page and try again.');
      }
      if (response.redirected && !Array.isArray(data.translations)) {
        throw new Error('The translation route redirected. Ensure the route is outside auth middleware.');
      }
      if (!response.ok) {
        throw new Error(data.message || data.error || ('Translation request failed (HTTP ' + response.status + ')'));
      }
      if (!Array.isArray(data.translations) || data.translations.length !== batch.length) {
        throw new Error('The translation response did not match the requested sentences.');
      }
      return data.translations.map((item, i) => ({...item, audioKey:(data.audio_keys || [])[i] || ''}));
    }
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
    const matchesViewerRange = viewerStart === start && viewerEnd === end && !fullSourceDocuments.has(pdf);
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
    if (config.isAuthenticated && matchesViewerRange && total <= requested.length) {
      return {pages: requested.slice(0, total).map((n, i) => ({bookPage: n, pdfPage: i + 1})),
        note: 'Page numbering does not match. Translating the available loaded excerpt; displayed book page numbers are approximate.'};
    }
    throw new Error('No available pages overlap this ToC range. Check the PDF or select another section.');
  }

  async function openBilingualReader(start, end, target, options={}) {
    // Reusing the same full-screen modal keeps the reader on the current page.
    const currentSection = $('#fullscreenModal').data();
    returnReaderState = {
      idx: currentSection.idx == null ? '' : String(currentSection.idx),
      start, end, target,
      resumePage: end > start ? start + 1 : start
    };
    if (currentAbortController) currentAbortController.abort();
    const myRun = ++activeRun;
    currentAbortController = new AbortController();
    const signal = currentAbortController.signal;
    const doc = buildModal(target, start, end);
    sourceReader.display(sourceReader.catalog);
    narration.reset(target);
    const container = doc.getElementById('bilingualReaderContent');
    const placeholder = doc.getElementById('bilingualLoadingPlaceholder');
    let translatedCount = 0;

    // Guests get the FIRST page of the currently selected ToC section. The
    // server independently verifies that this is a valid section-opening page.
    try {
      readerStatus(doc, 'Loading PDF text…');
      const pdf = await getPDFDocument();
      if (myRun !== activeRun || !isReaderOpen()) return;
      const mapping = await resolveSectionPages(pdf, start, end);
      if (myRun !== activeRun || !isReaderOpen()) return;
      if (mapping.note) addNotice(doc, container, mapping.note, 'notice muted');
      let skippedCount = 0;
      const selectedPages = config.isAuthenticated ? mapping.pages : mapping.pages.slice(0, 1);
      for (const {bookPage, pdfPage} of selectedPages) {
        if (myRun !== activeRun || !isReaderOpen()) return;
        readerStatus(doc, 'Extracting text from book page ' + bookPage + '…');
        const lines = await extractLines(pdf, pdfPage);
        if (myRun !== activeRun || !isReaderOpen()) return;
        const segments = sentencesFromLines(lines);
        if (segments.length) {
          const detected = await sourceReader.detect(pdf,segments);
          if (myRun !== activeRun || signal.aborted || !isReaderOpen()) return;
          sourceReader.display(detected);
        }
        const pageHeading = popupElement(doc, 'h2', 'page', @json(__('Page')) + ' ' + bookPage);
        container.appendChild(pageHeading);
        // After login, resume at the first unread page when it becomes available.
        // Initial preview page content is still translated and available above.
        if (config.isAuthenticated && options.resumePage === bookPage) {
          requestAnimationFrame(() => {
            if (myRun === activeRun && isReaderOpen()) {
              pageHeading.scrollIntoView({block: 'start', behavior: 'auto'});
            }
          });
        }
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
          const translations = await translateBatch(batch, target, bookPage, bookPage,
            message => { if (myRun === activeRun && isReaderOpen()) readerStatus(doc, message); }, signal);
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
          if (!config.audioMember && translatedCount) showSignInPrompt(doc, container, true);
          return;
        }
        if (!config.isAuthenticated) {
          // Show the invitation only AFTER a real bilingual preview appears.
          if (translatedCount > 0) {
            showSignInPrompt(doc, container, true);
          } else {
            readerStatus(doc, 'No bilingual sentences were available on this preview page.', 'done');
          }
        } else {
          readerStatus(doc, 'Completed · ' + translatedCount + ' bilingual sentences · ' + skippedCount + ' skipped OCR fragments · AI translation (review for accuracy)', 'done');
        }
      }
    } catch (error) {
      if (myRun !== activeRun || !isReaderOpen()) return;
      if (error.signInRequired) {
        showSignInPrompt(doc, container, translatedCount > 0);
        return;
      }
      // Show the actionable reason rather than an unexplained generic message.
      readerStatus(doc, (target === 'original' ? 'Reading stopped: ' : 'Translation stopped: ') + (error.message || 'Unknown error'), 'failed');
      addNotice(doc, container, 'Completed pages remain available above. Retry this section after resolving the error.', 'notice muted');
      console.error('MindBridger bilingual reader:', error);
    } finally {
      if (myRun === activeRun) { currentAbortController = null; narration.finish(); }
    }
  }

  // One-time restore after login. Uses ToC buttons to validate the section
  // instead of trusting arbitrary page numbers from the URL.
  function restoreBilingualReaderAfterLogin() {
    if (!config.isAuthenticated) return;
    const params = new URLSearchParams(window.location.search);
    if (params.get('mb_reader') !== '1') return;
    const idx = params.get('mb_idx');
    const start = Number(params.get('mb_start'));
    const end = Number(params.get('mb_end'));
    const target = params.get('mb_lang');
    const resume = Number(params.get('mb_resume'));
    if (!idx || !target || !Number.isInteger(start) || !Number.isInteger(end)
        || start < 1 || end < start || end - start >= 40) return;

    // Exact section match matters when a book has several ToC entries.
    const goButtons = Array.from(document.querySelectorAll('#tocAccordion button[data-idx]'))
      .filter(button => (button.getAttribute('onclick') || '').includes('goToPage(this)'));
    const button = goButtons.find(b => b.getAttribute('data-idx') === idx &&
      Number(b.getAttribute('data-start')) === start &&
      Number(b.getAttribute('data-end')) === end);
    if (!button) return; // The ToC may have changed since the guest preview.

    // Validate language against the currently supported selection list.
    const languageLabels = {
      original:'Original', id:'Indonesian', ko:'Korean', en:'English', ar:'Arabic', bn:'Bengali', zh:'Chinese',
      fr:'French', de:'German', hi:'Hindi', it:'Italian', ja:'Japanese', jv:'Javanese',
      ms:'Malay', mn:'Mongolian', pa:'Punjabi', pt:'Portuguese', ru:'Russian',
      es:'Spanish', ta:'Tamil', te:'Telugu', tr:'Turkish', ur:'Urdu', vi:'Vietnamese'
    };
    if (!Object.prototype.hasOwnProperty.call(languageLabels, target)) return;
    targetNames[target] = languageLabels[target];

    // The PDF viewer initializes its iframe in its own 'shown' handler.
    // Schedule the reader for the following tick, after that handler runs.
    $('#fullscreenModal').one('shown.bs.modal.mbLoginResume', function() {
      setTimeout(() => {
        if ($('#fullscreenModal').hasClass('show')) {
          openBilingualReader(start, end, target, {
            resumePage: Number.isInteger(resume) && resume >= start && resume <= end
              ? resume : start
          });
        }
      }, 0);
    });
    // Clear only the one-time reader parameters, preserving other book queries.
    const cleaned = new URL(window.location.href);
    ['mb_reader','mb_idx','mb_start','mb_end','mb_lang','mb_resume']
      .forEach(key => cleaned.searchParams.delete(key));
    window.history.replaceState(window.history.state, '', cleaned.pathname + cleaned.search + cleaned.hash);
    goToPage(button);
  }
  window.addEventListener('load', restoreBilingualReaderAfterLogin);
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