@extends('layouts.root')
@section('content')
@guest
@php
    $mbBase = rtrim(config('app.url', '/wlibrary'), '/');
    $mbNeedsInst = config('app.multi_inst', '') && !session()->has('lib_inst');
    $mbLogin = $mbNeedsInst ? route('login_clear') : route('login');
    $mbBrowse = $mbNeedsInst ? $mbLogin : $mbBase.'/book';
    $mbAI = $mbNeedsInst ? $mbLogin : $mbBase.'/recommend';
@endphp
<div class="mb-welcome">
    <div class="container py-4 py-md-5">
        <section class="mb-hero" aria-labelledby="mb-welcome-title">
            <div class="mb-hero-art" aria-hidden="true" style="background-image:url('{{ $mbBase }}/image/wallpaper.png?nocache=4')"></div>
            <div class="mb-hero-content">
                <span class="mb-eyebrow">{{ __('Mind-Bridger AI Library') }}</span>
                <h1 id="mb-welcome-title">{{ __('Open a book.') }}<br>{{ __('Open a world.') }}</h1>
                <p>{{ __('Discover new ideas, explore inspiring stories and find your next great read with Mind-Bridger.') }}</p>
                <div class="mb-actions">
                    <a class="mb-action mb-primary" href="{{ $mbBrowse }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v14M3 4h4a5 5 0 0 1 5 3 5 5 0 0 1 5-3h4v16h-4a5 5 0 0 0-5 2 5 5 0 0 0-5-2H3z"/></svg>
                        {{ $mbNeedsInst ? __('Inst') : __('Explore Books') }}
                    </a>
                    @if(!$mbNeedsInst)
                    <a class="mb-action mb-secondary" href="{{ $mbLogin }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M15 3h5a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1h-5"/></svg>{{ __('Login') }}
                    </a>
                    @endif
                </div>
            </div>
        </section>
        <section class="mb-discover" aria-labelledby="mb-discover-title">
            <div class="mb-section-heading">
                <h2 id="mb-discover-title">{{ __('Your next adventure starts here') }}</h2>
                <p>{{ __('Read, discover and build your own library.') }}</p>
            </div>
            <div class="mb-feature-grid">
                <a class="mb-feature" href="{{ $mbBrowse }}">
                    <span class="mb-feature-icon mb-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v14M3 4h4a5 5 0 0 1 5 3 5 5 0 0 1 5-3h4v16h-4a5 5 0 0 0-5 2 5 5 0 0 0-5-2H3z"/></svg></span>
                    <h3>{{ __('Explore Books') }}</h3><p>{{ __('Browse our collection and discover something new.') }}</p><span class="mb-feature-link">{{ __('Resources') }} <span aria-hidden="true">→</span></span>
                </a>
                <a class="mb-feature" href="{{ $mbAI }}">
                    <span class="mb-feature-icon mb-purple"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3zM19 3v4m-2-2h4"/></svg></span>
                    <h3>{{ __('AI Recommendations') }}</h3><p>{{ __('Find books that match your interests with AI.') }}</p><span class="mb-feature-link">{{ __('Discover Books') }} <span aria-hidden="true">→</span></span>
                </a>
                <a class="mb-feature" href="{{ $mbLogin }}">
                    <span class="mb-feature-icon mb-green"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16v18H4zM8 3v18M12 7h4M12 11h4"/></svg></span>
                    <h3>{{ __('My e-Shelf') }}</h3><p>{{ __('Sign in to save your favorite books and manage your reading collection.') }}</p><span class="mb-feature-link">{{ $mbNeedsInst ? __('Inst') : __('Login') }} <span aria-hidden="true">→</span></span>
                </a>
            </div>
        </section>
        <section class="mb-reading-note">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c-5 5-5 13 0 18 5-5 5-13 0-18z"/></svg>
            <div><h2>{{ __('Connecting minds through reading') }}</h2><p>{{ __('Explore stories, discover different perspectives and learn beyond borders.') }}</p></div>
        </section>
    </div>
</div>
<style>
.mb-welcome{background:#f3f6fb;color:#18324f;overflow:hidden}
.mb-welcome *{box-sizing:border-box}
.mb-welcome svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
.mb-hero{position:relative;isolation:isolate;overflow:hidden;border-radius:24px;background:#102e50;min-height:390px;display:flex;align-items:center;box-shadow:0 16px 42px rgba(16,46,80,.16)}
.mb-hero-art{position:absolute;inset:0;z-index:-2;background-position:right center;background-size:cover;opacity:.66}
.mb-hero:before{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,#102e50 5%,rgba(16,46,80,.96) 32%,rgba(16,46,80,.72) 62%,rgba(16,46,80,.18) 100%)}
.mb-hero-content{padding:clamp(24px,5vw,64px);max-width:700px;color:#fff}
.mb-eyebrow{display:inline-block;color:#bce1ff;font-size:.83rem;font-weight:700;letter-spacing:.09em;margin-bottom:18px}
.mb-hero h1{font-size:clamp(2.3rem,5vw,4.1rem);font-weight:800;line-height:1.08;letter-spacing:-.035em;margin:0 0 20px;color:#fff;overflow-wrap:anywhere}
.mb-hero p{font-size:1.1rem;line-height:1.65;color:#e0ecf8;max-width:510px;margin:0 0 26px}
.mb-actions{display:flex;flex-wrap:wrap;gap:12px}
.mb-action{display:inline-flex;gap:10px;align-items:center;justify-content:center;padding:13px 20px;min-height:48px;border-radius:10px;font-weight:700;text-decoration:none!important;transition:background .2s,color .2s}
.mb-primary{background:#fbd376;color:#18324f;border:1px solid #fbd376}.mb-primary:hover{background:#ffe4a6;color:#18324f}
.mb-secondary{background:rgba(255,255,255,.08);color:#fff;border:1px solid #b8cce0}.mb-secondary:hover{background:#fff;color:#18324f}
.mb-discover{margin-top:42px}.mb-section-heading{margin-bottom:22px}.mb-section-heading h2{font-size:clamp(1.45rem,3vw,2rem);font-weight:750;margin:0 0 8px}.mb-section-heading p{color:#51657b;margin:0}
.mb-feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
.mb-feature{display:flex;flex-direction:column;align-items:flex-start;padding:24px;background:#fff;border:1px solid #dce5ef;border-radius:16px;color:#18324f;text-decoration:none!important;box-shadow:0 4px 14px rgba(16,46,80,.05);transition:transform .2s,box-shadow .2s;min-width:0;overflow-wrap:anywhere}
.mb-feature:hover{transform:translateY(-4px);box-shadow:0 12px 24px rgba(16,46,80,.12);color:#18324f}
.mb-feature-icon{display:grid;place-items:center;width:54px;height:54px;border-radius:14px;margin-bottom:18px}.mb-feature-icon svg{width:29px;height:29px}.mb-blue{background:#e5efff;color:#2457a7}.mb-purple{background:#f0e8ff;color:#6b40a3}.mb-green{background:#e0f3ed;color:#23745d}
.mb-feature h3{font-size:1.17rem;font-weight:700;margin:0 0 9px}.mb-feature p{color:#51657b;line-height:1.55;margin:0 0 20px}.mb-feature-link{margin-top:auto;color:#2457a7;font-weight:700;font-size:.93rem}
.mb-reading-note{display:flex;align-items:center;gap:18px;border-top:1px solid #d5e0ed;margin-top:32px;padding:24px 4px 0}.mb-reading-note>svg{width:38px;height:38px;color:#2457a7}.mb-reading-note h2{font-size:1.1rem;font-weight:700;margin:0 0 5px}.mb-reading-note p{color:#51657b;margin:0;line-height:1.55}
.mb-welcome a:focus-visible{outline:3px solid #3278d1;outline-offset:4px}
@media(max-width:767.98px){.mb-hero{min-height:340px;border-radius:16px}.mb-hero:before{background:linear-gradient(90deg,rgba(16,46,80,.97),rgba(16,46,80,.77))}.mb-feature-grid{grid-template-columns:1fr;gap:12px}.mb-feature{padding:20px}.mb-discover{margin-top:30px}}
@media(max-width:360px){.mb-action{width:100%}}
@media(prefers-reduced-motion:reduce){.mb-welcome *{transition:none!important}.mb-feature:hover{transform:none}}
</style>
@else
<?PHP
if(!isset($numRentals)) {
    $numRentals=App\Models\Rental::num('RENTED',Auth::user()->id);
}

if(!isset($numBooks)) {
    $numBooks=App\Models\Book::where('inst',session('lib_inst', config('app.inst')))->count();
}

if(!isset($numCopies)) {
    $numCopies=App\Models\Book_copy::where('inst',session('lib_inst', config('app.inst')))->count();
}
$numFavorites = $numFavorites ?? 0;
$numEshelf = $numEshelf ?? 0;
?>

<img class="d-block" style="width: 100vw; height: 400px; margin-top: 0px; object-fit: cover;" src="image/wallpaper.png?nocache=4"/>    
    <div class="container mt-5">
        <div class="row">
            <!-- Resources start -->
            <div class="col-md-3 mb-4">					  
                <div class="dashboard-card h-100">
                    <div class="card-body text-center p-4">
                        <div class="icon-wrapper mb-3">
                            <a href="{{config('app.url','/wlibrary')}}/book" class="text-decoration-none">
                                <div class="rental-count">{{$numBooks}}/{{$numCopies}}</div>
                                <img class="dashboard-icon" src="image/book.png?nocache=4" alt="Resources">
                            </a>
                        </div>
                        <h5 class="card-title mb-2">{{__('Resources')}}</h5>
                        <p class="card-text text-muted small">{{__('Browse our collection')}}</p>
                    </div>
                </div>
            </div>
            <!-- Resources end -->
            
            <!-- Rentals start -->
            <div class="col-md-3 mb-4">					  
                <div class="dashboard-card h-100">
                    <div class="card-body text-center p-4">
                        <div class="icon-wrapper mb-3">
                            <a href="{{config('app.url','/wlibrary')}}/rental" class="text-decoration-none">
                                <div class="rental-count">{{$numRentals}}</div>
                                <img class="dashboard-icon" src="image/rental3.png?nocache=1" alt="Rentals">
                            </a>
                        </div>
                        <h5 class="card-title mb-2">{{__('Rentals')}}</h5>
                        <p class="card-text text-muted small">{{__('Your borrowed items')}}</p>
                    </div>
                </div>
            </div>
            <!-- Rentals end -->
            
            <!-- Favorites start -->
            <div class="col-md-3 mb-4">					  
                <div class="dashboard-card h-100">
                    <div class="card-body text-center p-4">
                        <div class="icon-wrapper mb-3">
                            <a href="{{config('app.url','/wlibrary')}}/favorite" class="text-decoration-none">
                                <div class="favorite-count">{{$numFavorites}}</div>
                                <img class="dashboard-icon" src="image/favorite1.png?nocache=1" alt="Favorites">
                            </a>
                        </div>
                        <h5 class="card-title mb-2">{{__('Favorites')}}</h5>
                        <p class="card-text text-muted small">{{__('Your saved items')}}</p>
                    </div>
                </div>
            </div>
            <!-- Favorites end -->
            
            <!-- e-Shelf start -->
            <div class="col-md-3 mb-4">					  
                <div class="dashboard-card h-100">
                    <div class="card-body text-center p-4">
                        <div class="icon-wrapper mb-3">
                            <a href="{{config('app.url','/wlibrary')}}/eshelf" class="text-decoration-none">
                                <div class="eshelf-count">{{$numEshelf}}</div>
                                <img class="dashboard-icon" src="image/shelf.png?nocache=1" alt="e-Shelf">
                            </a>
                        </div>
                        <h5 class="card-title mb-2">{{__('e-Shelf')}}</h5>
                        <p class="card-text text-muted small">{{__('Your personal shelf')}}</p>
                    </div>
                </div>
            </div>
            <!-- e-Shelf end -->
        </div>
    </div>
    
    <style>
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
        }
        
        .dashboard-card:hover .dashboard-icon {
            transform: scale(1.1);
        }
        
        .rental-count, .favorite-count, .eshelf-count {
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
    </style>
    <div class='mt-3'>
        @include('root.carousel')
    </div>
@endguest
@endsection
