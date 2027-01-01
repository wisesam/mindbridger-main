<?PHP
// [SJH] Multi-lang change if there is any
    if(!session()->has('refreshed'))  session(['refreshed' => false]);  // to prevent infinite refreshing
    if(\vwmldbm\code\manage_lang(app()->getLocale(),'ccode') && ! session('refreshed')) { // if changed, apply
        session(['refreshed' => true]);
        die("<script>location.reload();</script>"); // to reload the vwmldbm/config.php
    }
    else session(['refreshed' => false]);

    // Only decorate the public landing page, not login or book detail pages.
    $mbBase = rtrim(config('app.url', '/mindbridger'), '/');
    $mbRootPath = trim((string) parse_url($mbBase, PHP_URL_PATH), '/');
    $mbGuestLanding = Auth::guest() && (trim((string) parse_url(request()->url(), PHP_URL_PATH), '/') === $mbRootPath || request()->path() === '/');
    $mbNeedsInst = config('app.multi_inst', '') && !session()->has('lib_inst');
    if ($mbGuestLanding) {
        $mbLogin = $mbNeedsInst ? route('login_clear') : route('login');
        $mbBrowse = $mbNeedsInst ? $mbLogin : $mbBase.'/book';
    }

    if(session()->has('lib_inst')) {
        $about_hf=App\Models\About::where('inst',session('lib_inst'))->first();
    }
?>
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <script src="{{ auto_asset('/lib/js/popper.1.16.0.min.js') }}"></script>
    <script src="{{ auto_asset('/lib/jquery/jquery-3.4.1.min.js') }}"></script>
    <script src="{{ auto_asset('/lib/jquery/ui/1.12.1/jquery-ui.min.js') }}"></script>
    <script src="{{ auto_asset('/lib/bootstrap-4.6.2-dist/js/bootstrap.js') }}"></script>

    <script src="{{ auto_asset('/lib/js/util.js') }}?v=20250810"></script>

    @if(isset($frontHome))
        <script src="{{ auto_asset('/lib/bootstrap-3.4.1/dist/js/bootstrap.min.js') }}"></script>
        <!--script src="{{ asset('/lib/jquery.mobile-1.4.5/jquery-3.4.1.min.js') }}"></script-->
    @endif
    
    @if(isset($frontHome))        
        <link href="{{ auto_asset('/lib/bootstrap-4.6.2-dist/css/bootstrap.min.css?nocache') }}" rel="stylesheet">
        <link href="{{ auto_asset('/lib/bootstrap-3.4.1/dist/css/bootstrap_carousel_only.css?nocache=7') }}" rel="stylesheet">
    @else <link href="{{ auto_asset('/lib/bootstrap-4.6.2-dist/css/bootstrap.min.css') }}" rel="stylesheet">
    @endif

    @if(isset($aboutPage))   
        <link href="{{ auto_asset('/lib/open-iconic-master/font/css/open-iconic.css') }}" rel="stylesheet">
    @endif

    <link href="{{ auto_asset('/lib/jquery/ui/1.12.1/jquery-ui.min.css') }}" rel="stylesheet">
    <link href="{{ auto_asset('/lib/css/common.css') }}" rel="stylesheet">
    <title>{{config('app.name','WISE Lib Sys')}}</title>

    <style>
        .dashboardbox {
            height: 100%;
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.05);
            padding: 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .dashboardbox:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
            border-color: rgba(0, 123, 255, 0.2);
        }

        body {
            padding-top: 0px;
        }

        .carousel {
            padding-top: 20px;
            width: 100%;
        }

        .slide-box {
            display: flex;
            justify-content: space-between;
        }

       /* Small devices (landscape phones and up) */
        @media (min-width: 576px) and (max-width: 767.98px) {
            .slide-box img {
                -ms-flex: 0 0 50%;
                flex: 0 0 50%;
                max-width: 50%;
            }
        }

        /* Medium devices (tablets and up) */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .slide-box img {
                -ms-flex: 0 0 33.3333%;
                flex: 0 0 33.3333%;
                max-width: 33.3333%;
            }
        }

        /* Desktops */
        @media (min-width: 992px) {
            .slide-box img {
                -ms-flex: 0 0 25%;
                flex: 0 0 25%;
                max-width: 18%;
            }
        }

        .carousel-caption {
            background-color: rgba(0, 0, 0, 0.5);
            padding: 20px;
            border-radius: .5rem;
        }

        .container {
            margin-top: 30px;
        }

        .nav-header {
            width: 100%;
        }

        .dashb {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 1.5rem;
            font-variant: normal;
        }

        .dashb_num {
            font-weight: bold;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }

        .dropdownb{
            position: relative;
            border: 3px solid #73AD21;
        }

        .zoom:hover {
            transition: transform .5s;
            transform: scale(1.5);
        }

        /* Modern dashboard card styles for backward compatibility */
        .dashboard-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .dashboard-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
            border-color: rgba(0, 123, 255, 0.2);
        }
        
        .icon-wrapper {
            position: relative;
            display: inline-block;
        }
        
        .dashboard-icon {
            width: 64px;
            height: 64px;
            object-fit: contain;
            transition: transform 0.3s ease;
            transform-origin: center;
        }
        
        .dashboard-card:hover .dashboard-icon {
            transform: scale(1.1);
        }
        
        .user-count, .book-count, .rental-count, .reserve-count, .favorite-count, .eshelf-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(255, 107, 107, 0.3);
            z-index: 10;
            transform: scale(1);
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover .user-count,
        .dashboard-card:hover .book-count,
        .dashboard-card:hover .rental-count,
        .dashboard-card:hover .reserve-count,
        .dashboard-card:hover .favorite-count,
        .dashboard-card:hover .eshelf-count {
            transform: scale(1.1);
        }
        
        .card-title {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .card-text {
            font-size: 13px;
            line-height: 1.4;
        }
        
        .dashboard-card .card-body {
            padding: 2rem 1.5rem;
        }
        
        @media (max-width: 768px) {
            .dashboard-card .card-body {
                padding: 1.5rem 1rem;
            }
            
            .dashboard-icon {
                width: 48px;
                height: 48px;
            }
        }

        /* Book language selection 2026.09.23 */

        /* Book language select */
        .book-language-select {
            display: block;
            width: 100%;
            height: 54px;

            margin-top: 0;

            padding: 0 46px 0 20px;

            font-family: inherit;
            font-size: 1.1rem;
            font-weight: 400;
            line-height: 54px;

            color: #495057;
            background-color: #fff;

            border: 2px solid #e9ecef;
            border-radius: 50%;

            box-sizing: border-box;

            appearance: auto;
            -webkit-appearance: auto;

            transition:
                border-color 0.2s ease,
                box-shadow 0.2s ease;
        }

        .book-language-select:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.20);
        }

        .book-language-select {
            width: 100%;
            height: 54px;
            padding: 0.75rem 1.25rem;
            font-size: 1.1rem;
            border: 2px solid #e9ecef;
            border-radius: 50%;
            color: #495057;
            background-color: #fff;
        }

        .book-language-select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }


        /* Public landing page only; leave shared dashboard styles intact. */
        .mb-public {padding:clamp(16px,3vw,38px) 0 24px;background:#f4f7fb;color:#18324f;}
        .mb-public .container {margin-top:0;}
        /* Public language switcher: visible before reading the welcome message. */
        .mb-public-language {display:flex;justify-content:center;align-items:center;flex-wrap:wrap;gap:12px 18px;margin:0 auto 20px;padding:18px 20px;border:1px solid #afc6e4;border-radius:14px;background:#e8f0fa;box-shadow:0 3px 10px rgba(16,46,80,.06);}
        .mb-public-language label {display:flex;align-items:center;gap:8px;margin:0;color:#183e6b;font-weight:700;font-size:1.05rem;}
        .mb-public-language label svg {width:38px;height:38px;padding:9px;border-radius:50%;background:#2457a7;color:#fff;flex-shrink:0;}
        .mb-public-language-control {width:380px;max-width:100%;min-width:0;}
        .mb-public-language-control select {width:100%;max-width:100%;height:auto;min-height:44px;padding:.55rem .75rem;font-size:1rem;border:2px solid #709acb;border-radius:8px;background-color:#fff;color:#18324f;box-shadow:none;}
        .mb-public-language-control select:focus {outline:2px solid #2457a7;outline-offset:3px;box-shadow:none;}
        @media(max-width:575.98px) {.mb-public-language-control {width:100%;} .mb-public-language {gap:8px;}}

        .mb-public-hero {position:relative;overflow:hidden;isolation:isolate;border-radius:24px;padding:clamp(24px,5vw,64px);background:linear-gradient(120deg,#102e50,#194e78 70%,#176e83);color:#fff;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:center;gap:24px;box-shadow:0 12px 35px rgba(16,46,80,.16);}
        .mb-public-hero:before {content:'';position:absolute;z-index:-1;width:380px;height:380px;border:1px solid rgba(255,255,255,.14);border-radius:50%;right:-80px;top:-160px;box-shadow:0 0 0 45px rgba(255,255,255,.035),0 0 0 90px rgba(255,255,255,.025);pointer-events:none;}
        .mb-public-kicker {display:inline-flex;align-items:center;gap:8px;color:#ffe09a;font-weight:700;font-size:.84rem;letter-spacing:.07em;margin-bottom:16px;}
        .mb-public h1 {font-size:clamp(1.85rem,3.5vw,3rem);line-height:1.12;font-weight:800;letter-spacing:-.025em;margin:0 0 16px;color:#fff;}
        .mb-public h1 span {color:#ffe09a;}
        .mb-public-hero p {color:#e0edf7;font-size:clamp(1rem,1.5vw,1.15rem);line-height:1.65;max-width:38rem;margin-bottom:24px;}
        .mb-public-actions {display:flex;flex-wrap:wrap;gap:10px;}
        .mb-public-btn {display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:48px;padding:12px 20px;border-radius:10px;font-weight:700;text-decoration:none!important;transition:background .2s,transform .2s;}
        .mb-public-primary {background:#ffe09a;color:#18324f;}
        .mb-public-primary:hover {background:#ffedc0;color:#18324f;}
        .mb-public-secondary {border:1px solid #b6d2e5;color:#fff;background:rgba(255,255,255,.07);}
        .mb-public-secondary:hover {background:rgba(255,255,255,.17);color:#fff;}
        .mb-public-icon {width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex:none;}
        .mb-public-art {width:100%;max-width:760px;justify-self:center;height:auto;display:block;}
        .mb-public-heading {margin:30px 0 16px;font-size:1.4rem;font-weight:750;}
        .mb-public-grid {display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;}
        .mb-public-card {display:flex;flex-direction:column;align-items:flex-start;gap:10px;padding:22px;background:white;border:1px solid #dfe8f1;border-radius:16px;color:#18324f;text-decoration:none!important;box-shadow:0 4px 16px rgba(16,46,80,.05);transition:transform .2s,box-shadow .2s;}
        .mb-public-card:hover {color:#18324f;transform:translateY(-3px);box-shadow:0 8px 24px rgba(16,46,80,.11);}
        .mb-public-card h3 {font-size:1.12rem;font-weight:700;margin:0;}
        .mb-public-card p {font-size:.94rem;line-height:1.55;color:#526579;margin:0;}
        .mb-public-card strong {color:#2457a7;margin-top:auto;font-size:.9rem;}
        .mb-public-tile {display:grid;place-items:center;width:48px;height:48px;border-radius:13px;background:#e8f0fe;color:#2457a7;}
        .mb-public-tile.purple {background:#eee7fc;color:#6941a5;}
        .mb-public-tile.green {background:#e0f3ed;color:#23745d;}
        .mb-public a:focus-visible {outline:3px solid #d49d29;outline-offset:4px;}
        .mb-public-footer {background:#102e50;color:#dce9f7;padding:24px 15px;text-align:center;margin-top:24px;}
        .mb-public-footer strong {display:block;color:#fff;font-size:1.05rem;margin-bottom:5px;}
        .mb-public-footer small {color:#dce9f7;}
        @media(max-width:767.98px) {.mb-public-hero {grid-template-columns:1fr;gap:10px;} .mb-public-art {max-width:440px;grid-row:1;} .mb-public-grid {grid-template-columns:1fr;} .mb-public-card {padding:18px;} }
        @media(prefers-reduced-motion:reduce) {.mb-public * {transition:none!important;} .mb-public-card:hover {transform:none;} }


        /* Match the guest carousel to the Bootstrap container's inner width. */
        .mb-guest-content .carousel {
            width: calc(100% - 30px);
            margin-left: auto;
            margin-right: auto;
            padding-top: 20px;
        }
        @media (min-width: 576px) { .mb-guest-content .carousel { max-width: 510px; } }
        @media (min-width: 768px) { .mb-guest-content .carousel { max-width: 690px; } }
        @media (min-width: 992px) { .mb-guest-content .carousel { max-width: 930px; } }
        @media (min-width: 1200px) { .mb-guest-content .carousel { max-width: 1110px; } }
    </style>
</head>
<body>
    <div>
        <div class="sticky-top border-bottom bg-white">
            <div class="container" style="margin-top: 0px;">
                @include('include.navbar')        
            </div>
        </div>

        <div class="container" style='width:100%; margin-top: 0px;'>
            @include('include.messages')
        </div>

        @if($mbGuestLanding && !$__env->hasSection('mb_owns_guest_home'))
        <div class="mb-public">
            <div class="container">
                <div class="mb-public-language">
                    <label for="mb-home-language">
                        <svg class="mb-public-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/></svg>
                        {{ __('Choose your language') }}
                    </label>
                    <div class="mb-public-language-control" id="mb-home-language-control" data-locale-base="{{ $mbBase }}/locale/">
                        <?php
                            echo \wlibrary\code\print_lang(null, app()->getLocale(), " id='mb-home-language' class='form-control'");
                        ?>
                    </div>
                </div>
                <script>
                    (function () {
                        var control = document.getElementById('mb-home-language-control');
                        var select = control && control.querySelector('select');
                        if (!select) return;
                        select.id = 'mb-home-language';
                        select.addEventListener('change', function () {
                            if (this.value) window.location.href = control.getAttribute('data-locale-base') + encodeURIComponent(this.value);
                        });
                    })();
                </script>
                <section class="mb-public-hero" aria-labelledby="mb-public-title">
                    <div>
                        <div class="mb-public-kicker"><svg class="mb-public-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5z"/></svg>{{ __('Mind-Bridger AI Library') }}</div>
                        <h1 id="mb-public-title">{{ __('Connecting Minds across Borders.') }}<br><span>{{ __('Bridging Stories. Growing Empathy.') }}</span></h1>
                        <p>{{ __('Books and real-life stories that bring young people closer, helping them understand different lives, cultures, and perspectives — and build a more empathetic world together.') }}</p>
                        <div class="mb-public-actions">
                            <a class="mb-public-btn mb-public-primary" href="{{ $mbBrowse }}">{{ $mbNeedsInst ? __('Inst') : __('Explore Books & Resources') }} <span aria-hidden="true">→</span></a>
                            @if(!$mbNeedsInst)
                            <a class="mb-public-btn mb-public-secondary" href="{{ $mbLogin }}"><svg class="mb-public-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h12m-5-5 5 5-5 5M15 3h5v18h-5"/></svg>{{ __('Login') }}</a>
                            @endif
                        </div>
                    </div>
                    <img class="mb-public-art" src="{{ auto_asset('/image/mindbridger-empathy.png') }}" alt="{{ __('Young people from different cultures connecting through books and stories') }}" width="728" height="544" fetchpriority="high">
                </section>
                <h2 class="mb-public-heading">{{ __('Read, share and understand one another') }}</h2>
                <div class="mb-public-grid">
                    <a class="mb-public-card" href="{{ $mbBrowse }}">
                        <span class="mb-public-tile"><svg class="mb-public-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6v15M3 4h4a5 5 0 0 1 5 3 5 5 0 0 1 5-3h4v16h-4a5 5 0 0 0-5 2 5 5 0 0 0-5-2H3z"/></svg></span>
                        <h3>{{ __('Explore Books') }}</h3><p>{{ __('Browse our collection and discover something new.') }}</p><strong>{{ __('Resources') }} →</strong>
                    </a>
                    <a class="mb-public-card" href="{{ $mbNeedsInst ? $mbLogin : $mbBase.'/recommend' }}">
                        <span class="mb-public-tile purple"><svg class="mb-public-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5zM20 2v4m-2-2h4"/></svg></span>
                        <h3>{{ __('AI Recommendations') }}</h3><p>{{ __('Find books that match your interests with AI.') }}</p><strong>{{ __('Discover Books') }} →</strong>
                    </a>
                    <a class="mb-public-card" href="{{ $mbLogin }}">
                        <span class="mb-public-tile green"><svg class="mb-public-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16v18H4zM8 3v18M12 7h4M12 11h4"/></svg></span>
                        <h3>{{ __('My e-Shelf') }}</h3><p>{{ __('Sign in to build your personal reading collection.') }}</p><strong>{{ $mbNeedsInst ? __('Inst') : __('Login') }} →</strong>
                    </a>
                </div>
            </div>
        </div>
        @endif

        @if($mbGuestLanding)
        <div class="mb-guest-content">
            @yield('content')
        </div>
        @else
            @yield('content')
        @endif

        <div class="container text-center mt-0">
            <?PHP
                if(isset($about_hf->footer)) echo $about_hf->footer;
            ?>
        </div>

        @if($mbGuestLanding)
        <footer class="mb-public-footer">
            <strong>{{ __('Connecting minds through reading') }}</strong>
            <small>&copy; {{ date('Y') }} {{ __('Mindbridger Open Source Project') }}</small>
        </footer>
        @else
        <div class="container text-center my-4">
            <?=date ("Y") ;?>  {{__("Mindbridger Open Source Project")}}
        </div>
        @endif
    </div>


    <script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    </script>
</body>
</html>