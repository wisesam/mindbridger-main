<?php
    \vwmldbm\code\manage_lang(app()->getLocale(),'ccode'); // if changed, apply
    if(!isset($search_word)) $search_word=null; // search
    if(!isset($search_target)) $search_target=null; // search
    $mode=Request::segment(2); 
?>
<style>
    @keyframes shake {
        0% { transform: translate(1px, 1px) rotate(0deg); }
        10% { transform: translate(-1px, -2px) rotate(-1deg); }
        20% { transform: translate(-3px, 0px) rotate(1deg); }
        30% { transform: translate(3px, 2px) rotate(0deg); }
        40% { transform: translate(1px, -1px) rotate(1deg); }
        50% { transform: translate(-1px, 2px) rotate(-1deg); }
        60% { transform: translate(-3px, 1px) rotate(0deg); }
        70% { transform: translate(3px, 1px) rotate(-1deg); }
        80% { transform: translate(-1px, -1px) rotate(1deg); }
        90% { transform: translate(1px, 2px) rotate(0deg); }
        100% { transform: translate(1px, -2px) rotate(-1deg); }
    }

    .shake {
        animation: shake 3s infinite; /* slowed down */
    }
</style>
@if($mode!='choose_list')     
    <!-- <div class="container text-center" id='wlibrary_back_btt' style='display:none;'>
        <button type='button' class='btn btn-success'  onClick="window.history.back();">{{__("Go back")}}</button>
    </div>  -->
    <nav class="navbar navbar-light flex-direction: column" id='wlibrary_navbar'>
        <script>
            $(document).ready(function() {                
             // This is a trick to hide the navigation bar from inner iframes
              if(window.parent.location != window.location) { 
                  document.getElementById('wlibrary_navbar').style.display='none'; 
                  document.getElementById('wlibrary_back_btt').style.display='';                
              }             
            });
        </script>
        
        <div class="d-flex justify-content-between align-items-center w-100">
            <div class="d-flex align-items-center logo-section">
                <div style="width:150px;height:70px;">
                    <a href="{{config('app.url','/mindbridger')}}">
                        <img class="d-block" src="{{config('app.url','/mindbridger')}}/image/logo2.png?nocache=7"  width='100%' height='100%'>
                    </a>
                </div>
                
                <!-- Search and AI inline on larger screens -->
                <div class="d-none d-md-flex align-items-center ml-4">
                    <form class="form-inline" action='{{config('app.url')}}/book' name='form1'>        
                        <div class="input-group">    
                            <input class="form-control" type="search" name='search_word' placeholder="{{__("Search Resource")}}" value='{{$search_word}}' aria-label="Search">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="search" id="button-addon2">
                                    <img class="d-block" src="{{config('app.url','/mindbridger')}}/image/search_black.png?nocache=7"  width='100%' height='100%' />
                                </button>
                                <button class="btn btn-outline-dark ml-1" style="white-space: nowrap;color:purple;" onClick="window.location.href='{{ route('book.asearch') }}'" type="button">
                                    {{__("Advanced")}}
                                </button>
                              </div>
                        </div>
                    </form>
                    <button class="btn btn-primary ml-2" onClick="window.location.href='{{config('app.url','/mindbridger')}}/recommend'" type="button" style="width: 38px; height: 38px; padding: 0; background: linear-gradient(135deg, #007bff, #0056b3); border: none; box-shadow: 0 2px 8px rgba(0,123,255,0.3);">
                        <img class="d-block mx-auto" src="{{config('app.url','/mindbridger')}}/image/ai.png?nocache=7" width="30" height="30" alt="AI" style="filter: invert(1);" />
                    </button>
                </div>
            </div>

            <!-- Right side elements grouped together -->
            <div class="d-flex align-items-center">
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar" style="margin-left: 1rem;">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>
        </div>

        <!-- Search and AI section - responsive layout -->
        <div class="search-ai-section mt-3 w-100">
            <div class="d-flex justify-content-end align-items-center w-100">
                <form class="form-inline" action='{{config('app.url')}}/book' name='form1'>        
                    <div class="input-group">    
                        <input class="form-control" type="search" name='search_word' placeholder="{{__("Search Resource")}}" value='{{$search_word}}' aria-label="Search">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="search" id="button-addon2">
                                <img class="d-block" src="{{config('app.url','/mindbridger')}}/image/search_black.png?nocache=7"  width='100%' height='100%' />
                            </button>
                          </div>
                    </div>
                </form>
                {{-- Detailed Button --}}
                {{-- <button class="btn btn-outline-dark ml-1" onClick="window.location.href='{{config('app.url')}}/asearch/'" type="button">{{__("Advanced")}}</button> --}}
                <button class="btn btn-primary ml-2" onClick="window.location.href='{{config('app.url','/mindbridger')}}/recommend'" type="button" style="width: 38px; height: 38px; padding: 0; background: linear-gradient(135deg, #007bff, #0056b3); border: none; box-shadow: 0 2px 8px rgba(0,123,255,0.3);">
                    <img class="d-block mx-auto" src="{{config('app.url','/mindbridger')}}/image/ai.png?nocache=7" width="30" height="30" alt="AI" style="filter: invert(1);" />
                </button>
            </div>
        </div>
        
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            <!-- Links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="{{config('app.url','/mindbridger')}}/"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg> <span>{{__('Home')}}</span></a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link" href="{{config('app.url','/mindbridger')}}/book"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v16M3 4h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5v15h-5a4 4 0 0 0-4 2 4 4 0 0 0-4-2H3z"/></svg> <span>{{__('Resources')}}</span></a>
                </li>

               @if(Auth::check() && !Auth::user()->isAdmin())
                <li class="nav-item">
                    <a class="nav-link" href="{{config('app.url','/mindbridger')}}/rental"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 2v4m8-4v4M4 9h16m-12 5h8m-4-3 4 3-4 3"/></svg> <span>{{__('Rentals')}}</span></a>
                </li>
                @if(false)
                <li class="nav-item">
                    <a class="nav-link disabled" href="#"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 21-8-8a5 5 0 0 1 8-6 5 5 0 0 1 8 6z"/></svg> <span>{{__('Favorites')}}</span></a>
                </li>
                @endif
               @endif

                <!-- Dropdown -->              
                <li class="nav-item dropdown"> 
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownAbout" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m10 8 6 4-6 4z"/></svg> <span>{{__("Library / Videos")}}</span> 
                    </a>                  
                    <div class="dropdown-menu" aria-labelledby="navbarDropdownAbout">
                        <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/about"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/></svg> <span>{{__('About Library')}}</span></a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item disabled " target='_blank' style='color:grey'><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m10 8 6 4-6 4z"/></svg> <span>{{__("Intro Videos")}}</span></a>
                        @auth
                            @if(false || Auth::user()->isAdmin())
                                <a class="dropdown-item disabled " target='_blank' style='color:grey'><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m10 8 6 4-6 4z"/></svg> <span>{{__("Admin Tutorials")}}</span></a> 
                            @endif    
                        @endauth
                    </div>
                </li>

                <!-- <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        {{__("Announcement / BBS")}} 
                    </a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/announcement">{{__("Announcement")}}</a>                        
                    </div>
                </li> -->
                @auth
                    @if(Auth::user()->isAdmin())
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownAdmin" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6zM9 12l2 2 4-4"/></svg> <span>{{__('Admin')}}</span> 
                        </a>
                        <div class="dropdown-menu" aria-labelledby="navbarDropdownAdmin">
                            <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/users/list"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m2-16a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5v2"/></svg> <span>{{__("Users")}}</span> </a>
                            <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/book"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v16M3 4h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5v15h-5a4 4 0 0 0-4 2 4 4 0 0 0-4-2H3z"/></svg> <span>{{__("Resources")}}</span></a>                    
                            <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/book_copy"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="7" y="7" width="13" height="14" rx="2"/><path d="M16 7V3H3v14h4"/></svg> <span>{{__("Resource Copies")}}</span></a>                    
                            <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/rental"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 2v4m8-4v4M4 9h16m-12 5h8m-4-3 4 3-4 3"/></svg> <span>{{__("Rentals")}}</span></a>                    
                            <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/vwmldbm" target="_blank"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/></svg> <span>VWMLDBM</span></a>                    
                            <a class="dropdown-item" href="{{config('app.url','/mindbridger')}}/vwmldbm/batch" target="_blank"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 4h16v16H4zM4 9h16M4 14h16M10 4v16"/></svg> <span>{{__("Batch Data")}}</span></a>                    
                        </div>
                    </li>
                    @endif
                @endauth 

                <!-- Login/Auth Section -->
                <li class="nav-item">
                    <hr class="my-2">
                </li>
                
                @guest                   
                    @if(config('app.multi_inst',''))
                        @if(session()->has('lib_inst'))
                            <li class="nav-item">
                                <a class="nav-link account-link" href="{{route('login')}}"><span class="account-avatar"><svg class="account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M3 12h13m-5-5 5 5-5 5"/></svg></span><span class="account-name">{{__('Login')}}</span></a>
                            </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link" href="{{route('login_clear')}}"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 9 9-6 9 6M5 10h14M6 10v9m6-9v9m6-9v9M3 21h18"/></svg> <span>{{__('Inst')}}</span></a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link account-link" href="{{route('login')}}"><span class="account-avatar"><svg class="account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M3 12h13m-5-5 5 5-5 5"/></svg></span><span class="account-name">{{__('Login')}}</span></a>
                        </li>
                    @endif         
                @else 
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle account-link" href="#" id="navbarDropdown2" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="account-avatar"><svg class="account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></span>
                            <span class="account-name">{{ Auth::user()->name }}</span>
                        </a>

                        <div class="dropdown-menu account-dropdown" aria-labelledby="navbarDropdown2">
                            <a class="dropdown-item" href="{{ auto_url(route('users.edit', Auth::user()->id),[], false) }}">
                                <svg class="account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg> {{ __('My Profile') }}
                            </a>

                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item account-logout" href="{{ auto_url('logout') }}"
                                onclick="event.preventDefault();
                                            document.getElementById('logout-form').submit();">
                                <svg class="account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4m0-9h12m-5-5 5 5-5 5"/></svg> {{ __('Logout') }}
                            </a>

                            <form id="logout-form" action="{{ auto_url('logout') }}" method="POST" style="display: none;">
                                @csrf
                            </form>
                        </div>
                    </li>
                @endauth

                <!-- Language Selector -->
                <li class="nav-item">
                    <hr class="my-2">
                    <div class="language-panel">
                        <label class="language-label" for="navbar-language"><svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/></svg> <span>{{ __('Language') }}</span></label>
                        <div class="language-control">
                            <?PHP            
                                echo \wlibrary\code\print_lang(null,app()->getLocale()," id='navbar-language' class='form-control language-select'  onChange=\"window.location='".config('app.url','/mindbridger')."/locale/'+this.value;\"");
                            ?>
                        </div>
                    </div>
                </li>
            </ul>       
        </div>        
    </nav>
    
    <style>
        /* Responsive navbar layout */
        .search-ai-section {
            display: block;
            width: 100%;
        }

        /* On medium devices and larger (768px and up) */
        @media (min-width: 768px) {
            .search-ai-section {
                display: none;
            }
        }

        /* On small devices (below 768px) */
        @media (max-width: 767.98px) {
            .search-ai-section {
                display: block;
                margin-top: 1rem;
                width: 100%;
            }
            
            .search-ai-section .d-flex {
                width: 100%;
                justify-content: flex-end;
            }
            
            .search-ai-section .form-inline {
                margin-right: 0;
            }
            
            .search-ai-section .input-group {
                min-width: 250px;
            }
        }

        /* Simple navbar improvements */
        .navbar-nav .nav-link {
            padding: 0.5rem 1rem;
            transition: all 0.2s ease;
            border-radius: 6px;
            margin: 0.25rem 0.5rem;
        }

        .navbar-nav .nav-link:hover {
            color: #007bff;
            background-color: #f8f9fa;
            transform: translateX(3px);
        }

        /* Consistent navigation icons and responsive language control */
        #wlibrary_navbar .navbar-nav .nav-link:not(.account-link),
        #wlibrary_navbar .navbar-nav .dropdown-item {
            display: flex;
            align-items: center;
            gap: .7rem;
            min-height: 44px;
            white-space: normal;
        }

        #wlibrary_navbar .menu-icon {
            width: 21px;
            height: 21px;
            flex: 0 0 21px;
            color: #526b86;
        }

        #wlibrary_navbar .nav-link:hover .menu-icon,
        #wlibrary_navbar .dropdown-item:hover .menu-icon {
            color: #2457a7;
        }

        #wlibrary_navbar .nav-link.dropdown-toggle:not(.account-link)::after {
            margin-left: auto;
            flex-shrink: 0;
        }

        #wlibrary_navbar .dropdown-item .menu-icon {
            width: 18px;
            height: 18px;
            flex-basis: 18px;
        }

        #wlibrary_navbar .language-panel {
            margin: .5rem;
            padding: .8rem 1rem;
            background: #f4f6f9;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        #wlibrary_navbar .language-label {
            display: flex;
            align-items: center;
            gap: .65rem;
            color: #334155;
            font-weight: 600;
            margin-bottom: .6rem;
        }

        #wlibrary_navbar .language-control {
            width: 100%;
            max-width: 420px;
        }

        #wlibrary_navbar .language-select {
            width: 100%;
            max-width: 100%;
            min-height: 44px;
            height: auto;
            font-size: 1rem;
            padding: .55rem .75rem;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            color: #334155;
            background-color: #fff;
        }

        #wlibrary_navbar .language-select:focus {
            border-color: #2457a7;
            box-shadow: 0 0 0 3px rgba(36,87,167,.15);
        }

        /* Account navigation: shared by Login and signed-in user */
        #wlibrary_navbar .navbar-nav .account-link {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            min-height: 48px;
            color: #194785;
            background-color: #e8f0fe;
            border: 1px solid #c9daf5;
            border-radius: 10px;
            font-weight: 600;
        }

        #wlibrary_navbar .navbar-nav .account-link:hover,
        #wlibrary_navbar .navbar-nav .account-link:focus,
        #wlibrary_navbar .navbar-nav .show > .account-link {
            color: #14396e;
            background-color: #d8e6fc;
            transform: none;
        }

        #wlibrary_navbar .account-link:focus-visible {
            outline: 2px solid #2457a7;
            outline-offset: 2px;
        }

        #wlibrary_navbar .account-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            color: #fff;
            background-color: #2457a7;
        }

        #wlibrary_navbar .account-icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        #wlibrary_navbar .account-name {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        #wlibrary_navbar .account-link.dropdown-toggle::after {
            margin-left: auto;
            flex-shrink: 0;
        }

        #wlibrary_navbar .account-dropdown .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            min-height: 44px;
        }

        #wlibrary_navbar .account-dropdown .account-logout {
            color: #b42318;
        }

        #wlibrary_navbar .account-dropdown .account-logout:hover,
        #wlibrary_navbar .account-dropdown .account-logout:focus {
            background-color: #fff1f0;
        }

        /* Institution selection remains distinct from account login. */
        #wlibrary_navbar .navbar-nav .nav-link[href*="login_clear"] {
            color: #b94720;
            font-weight: 600;
        }

        .navbar-nav hr {
            border-color: #e9ecef;
            margin: 0.5rem 1rem;
        }

        .navbar-nav .dropdown-menu {
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        .navbar-nav .dropdown-item {
            padding: 0.5rem 1rem;
            transition: background-color 0.2s ease;
        }

        .navbar-nav .dropdown-item:hover {
            background-color: #f8f9fa;
        }
    </style>
    
@endif
