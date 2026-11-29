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

@php
    $mbMemberBase = rtrim(config('app.url', '/wlibrary'), '/');
    $mbMemberCards = [
        ['book', 'Resources', 'Browse our collection', $numBooks.'/'.$numCopies, 'blue', 'M12 7v14M3 4h4a5 5 0 0 1 5 3 5 5 0 0 1 5-3h4v16h-4a5 5 0 0 0-5 2 5 5 0 0 0-5-2H3z'],
        ['rental', 'Rentals', 'Your borrowed items', $numRentals, 'teal', 'M4 19h16M5 15V5h4v10M12 15V3h4v12M17 6l4 9'],
        ['favorite', 'Favorites', 'Your saved items', $numFavorites, 'rose', 'M20.8 8.6c0 4-8.8 10-8.8 10S3.2 12.6 3.2 8.6a4.6 4.6 0 0 1 8.8-2 4.6 4.6 0 0 1 8.8 2z'],
        ['eshelf', 'e-Shelf', 'Your personal shelf', $numEshelf, 'violet', 'M4 3v18M20 3v18M4 12h16M4 20h16M7 5h4v7M14 6h3v6M7 15h6v5'],
    ];
@endphp
<div class="mb-member">
    <div class="container mb-member-container">
        <section class="mb-member-banner" aria-label="{{ __('Mind-Bridger AI Library') }}">
            <div class="mb-member-welcome">
                <span>{{ __('Mind-Bridger AI Library') }}</span>
                <h1>{{ Auth::user()->name }}</h1>
                <p>{{ __('Connecting Minds across Borders.') }}</p>
            </div>
            <a class="mb-member-explore" href="{{ $mbMemberBase }}/book">{{ __('Explore Books') }} <span aria-hidden="true">→</span></a>
        </section>
        <div class="mb-member-grid">
            @foreach($mbMemberCards as $card)
                <a class="mb-member-card mb-member-{{ $card[4] }}" href="{{ $mbMemberBase }}/{{ $card[0] }}">
                    <div class="mb-member-card-top">
                        <span class="mb-member-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $card[5] }}"/></svg></span>
                        <span class="mb-member-count">{{ $card[3] }}</span>
                    </div>
                    <h2>{{ __($card[1]) }}</h2>
                    <p>{{ __($card[2]) }}</p>
                </a>
            @endforeach
        </div>
        <section class="mb-member-books" aria-labelledby="mb-member-books-title">
            <div class="mb-member-heading">
                <h2 id="mb-member-books-title">{{ __('Discover Books') }}</h2>
                <a href="{{ $mbMemberBase }}/book">{{ __('Resources') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="mb-member-carousel">
                @include('root.carousel')
            </div>
        </section>
    </div>
</div>
<style>
.mb-member{background:#f4f7fa;color:#18324f;padding:20px 0 32px}
.mb-member .mb-member-container{margin-top:0}
.mb-member-banner{position:relative;display:flex;align-items:flex-end;justify-content:space-between;gap:18px;flex-wrap:wrap;min-height:210px;padding:32px;border-radius:16px;background:#173b55;background-image:linear-gradient(90deg,rgba(13,39,59,.94),rgba(13,39,59,.50)),url("{{ auto_asset('/image/wallpaper.png') }}");background-size:cover;background-position:center 45%;color:#fff}
.mb-member-welcome{min-width:0;max-width:100%;overflow-wrap:anywhere}.mb-member-welcome>span{color:#ffe09a;font-size:.85rem;font-weight:600}.mb-member-welcome h1{font-size:clamp(1.65rem,3vw,2.6rem);font-weight:700;margin:8px 0;color:#fff}.mb-member-welcome p{margin:0;color:#eef5fc;font-size:1rem}
.mb-member-explore{display:inline-flex;align-items:center;gap:10px;background:#ffe09a;color:#18324f!important;padding:12px 18px;border-radius:8px;font-weight:700;text-decoration:none!important;min-height:44px}
.mb-member-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin:22px 0 28px}
.mb-member-card{--mb-accent:#2457a7;--mb-tint:#e8f0fe;display:flex;flex-direction:column;min-width:0;padding:18px;background:white;border:1px solid #dce5ef;border-radius:13px;color:#18324f!important;text-decoration:none!important;box-shadow:0 3px 10px rgba(16,46,80,.04);transition:transform .18s,box-shadow .18s;overflow-wrap:anywhere}
.mb-member-teal{--mb-accent:#23745d;--mb-tint:#e0f3ed}.mb-member-rose{--mb-accent:#a63d55;--mb-tint:#fbeaf0}.mb-member-violet{--mb-accent:#6941a5;--mb-tint:#eee7fc}
.mb-member-card:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(16,46,80,.12);border-color:var(--mb-accent)}
.mb-member-card-top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:15px}.mb-member-icon{display:grid;place-items:center;width:44px;height:44px;border-radius:11px;background:var(--mb-tint);color:var(--mb-accent);flex-shrink:0}.mb-member-icon svg{width:25px;height:25px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.mb-member-count{font-size:1.35rem;font-weight:700;color:var(--mb-accent);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}.mb-member-card h2{font-size:1.05rem;font-weight:700;margin:0 0 6px}.mb-member-card p{font-size:.85rem;color:#526579;line-height:1.5;margin:0}
.mb-member-books{background:#fff;border:1px solid #dce5ef;border-radius:14px;padding:20px;min-width:0}.mb-member-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.mb-member-heading h2{font-size:1.25rem;font-weight:700;margin:0}.mb-member-heading a{color:#2457a7;font-weight:600;font-size:.9rem}
.mb-member-carousel{width:100%;min-width:0;overflow:hidden}.mb-member-carousel .carousel{width:100%!important;max-width:100%!important;margin:0 auto;padding-top:14px}.mb-member-carousel .container,.mb-member-carousel .container-fluid{width:100%;max-width:100%;margin-top:0;padding-left:0;padding-right:0}.mb-member-carousel .carousel-inner{max-width:100%}.mb-member-carousel .carousel-control-prev,.mb-member-carousel .carousel-control-next{width:32px}.mb-member-carousel .carousel-control-prev-icon,.mb-member-carousel .carousel-control-next-icon{background-color:#18324f;border-radius:5px;background-size:65%;width:28px;height:36px}.mb-member-carousel img{max-width:100%;object-fit:contain}.mb-member a:focus-visible{outline:3px solid #3278d1;outline-offset:3px}
@media(max-width:767.98px){.mb-member-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.mb-member-card{padding:14px}.mb-member-banner{padding:22px;min-height:180px}.mb-member-books{padding:12px}.mb-member-count{font-size:1.15rem}}
@media(prefers-reduced-motion:reduce){.mb-member-card{transition:none}.mb-member-card:hover{transform:none}}
</style>
@endguest
@endsection
