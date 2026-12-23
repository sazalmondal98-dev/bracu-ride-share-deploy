<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bracu Ride Share — Safe, Non-Profit Campus Carpooling</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/theme/bracu-crest.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .stage-3d {
            perspective: 1400px;
            transform-style: preserve-3d;
        }
        .hero-layer {
            transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.7s ease, filter 0.7s ease;
            transform-origin: center center;
            will-change: transform, opacity;
        }
        .login-layer {
            transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.7s ease;
            transform-origin: center bottom;
            will-change: transform, opacity;
        }
        /* State 0: Hero Active */
        body[data-scene="hero"] .hero-text-layer {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
            pointer-events: auto;
        }
        body[data-scene="hero"] .hero-iso-layer {
            opacity: 1;
            transform: translate3d(0, 0, 0) rotateX(0deg) rotateY(0deg) scale(1);
            filter: blur(0px);
            pointer-events: auto;
        }
        body[data-scene="hero"] .login-layer {
            opacity: 0;
            transform: translate3d(0, 110px, -160px) rotateX(12deg) scale(0.94);
            pointer-events: none;
        }

        /* State 1: Login Revealed */
        body[data-scene="login"] .hero-text-layer {
            opacity: 0;
            transform: translate3d(0, -90px, -80px) scale(0.95);
            pointer-events: none;
        }
        body[data-scene="login"] .hero-iso-layer {
            opacity: 0.14;
            transform: translate3d(0, -140px, -260px) rotateX(18deg) scale(0.84);
            filter: blur(3px);
            pointer-events: none;
        }
        body[data-scene="login"] .login-layer {
            opacity: 1;
            transform: translate3d(0, 0, 0) rotateX(0deg) scale(1);
            pointer-events: auto;
        }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        @keyframes dashTravel {
            to { stroke-dashoffset: -36; }
        }
        @keyframes scrollWheel {
            0% { transform: translateY(0); opacity: 1; }
            75% { transform: translateY(9px); opacity: 0.15; }
            100% { transform: translateY(0); opacity: 1; }
        }
        @keyframes pulseRing {
            0% { transform: scale(0.85); opacity: 0.7; }
            100% { transform: scale(1.7); opacity: 0; }
        }
        .animate-float-slow { animation: floatSlow 5.5s ease-in-out infinite; }
        .animate-dash-travel { animation: dashTravel 1.6s linear infinite; }
        .animate-scroll-wheel { animation: scrollWheel 1.8s ease-in-out infinite; }
        .animate-pulse-ring { animation: pulseRing 2s cubic-bezier(0.2, 0.7, 0.4, 1) infinite; }
    </style>
</head>
<body class="min-h-screen bg-[#0B1E3D] text-white overflow-x-hidden selection:bg-amber-400 selection:text-[#0B1E3D]"
      data-scene="{{ ($errors->any() || session('error') || session('success') || session('status')) ? 'login' : 'hero' }}">

    {{-- Ambient Navy & Amber Glowing Backdrop --}}
    <div class="fixed inset-0 pointer-events-none overflow-hidden -z-10">
        <div class="absolute -top-32 -left-32 w-[520px] h-[520px] rounded-full bg-[#1D4ED8]/25 blur-[120px]"></div>
        <div class="absolute top-1/3 -right-24 w-[460px] h-[460px] rounded-full bg-amber-500/15 blur-[120px]"></div>
        <div class="absolute -bottom-40 left-1/3 w-[560px] h-[560px] rounded-full bg-emerald-500/10 blur-[130px]"></div>
        <div class="absolute inset-0 opacity-[0.07]"
             style="background-image: radial-gradient(rgba(255,255,255,0.8) 1px, transparent 1px); background-size: 28px 28px;"></div>
    </div>

    {{-- Top Navigation Bar --}}
    <header class="fixed top-0 inset-x-0 z-40 border-b border-white/10 bg-[#0B1E3D]/75 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('images/theme/bracu-crest.svg') }}" alt="BRACU Crest" class="w-9 h-9 rounded-lg bg-white/10 p-1">
                <div>
                    <span class="text-lg font-bold tracking-tight text-white group-hover:text-amber-300 transition-colors block leading-tight">Bracu Ride Share</span>
                    <span class="text-[11px] font-medium text-amber-400/90 hidden sm:block leading-none">Merul Badda Campus Carpool</span>
                </div>
            </a>

            <nav class="flex items-center gap-2 sm:gap-4 text-sm font-medium">
                <button type="button" data-go-scene="hero"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-slate-200 hover:text-white hover:bg-white/10 transition cursor-pointer">
                    <span>Overview</span>
                </button>
                <a href="{{ route('register') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-slate-200 hover:text-white hover:bg-white/10 transition">
                    <i class="bi bi-person-plus"></i>
                    <span>Register</span>
                </a>
                <button type="button" data-go-scene="login"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl font-semibold bg-amber-400 hover:bg-amber-300 text-[#0B1E3D] shadow-sm transition cursor-pointer">
                    <span>Sign In</span>
                    <i class="bi bi-arrow-down-short text-base"></i>
                </button>
            </nav>
        </div>
    </header>

    {{-- Main 3D Interactive Stage --}}
    <main class="relative min-h-screen w-full pt-[72px] flex items-center justify-center stage-3d overflow-hidden">

        {{-- SECTION 1: 3D ISOMETRIC HERO VIEW --}}
        <section id="heroSection" class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-0">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                {{-- Left Hero Copy --}}
                <div class="lg:col-span-6 hero-layer hero-text-layer space-y-6 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-300 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>BRAC University Verified Student Network</span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12] text-white">
                        Safe, Non-Profit Campus Carpooling —
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-amber-400 to-yellow-200">
                            Split Fuel &amp; Travel with Verified Peers
                        </span>
                    </h1>

                    <p class="text-[16px] text-slate-300 leading-relaxed max-w-xl mx-auto lg:mx-0">
                        Commute to and from BRACU Merul Badda with verified classmates, split real fuel &amp; toll costs with 0% profit, and track rides with Carpool Squads &amp; Trust Scores.
                    </p>

                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3.5 pt-1">
                        <button type="button" data-go-scene="login"
                                class="inline-flex items-center justify-center gap-2 min-h-[50px] px-7 py-3 rounded-2xl font-bold text-base bg-amber-400 hover:bg-amber-300 text-[#0B1E3D] shadow-lg shadow-amber-500/20 hover:-translate-y-0.5 transition-all cursor-pointer">
                            <span>Get Started</span>
                            <i class="bi bi-arrow-right-circle-fill text-lg"></i>
                        </button>
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center justify-center gap-2 min-h-[50px] px-6 py-3 rounded-2xl font-semibold text-base border border-white/20 bg-white/5 hover:bg-white/15 text-white transition-all">
                            <span>Create Student Account</span>
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-3 max-w-md mx-auto lg:mx-0 pt-2">
                        <div class="rounded-xl bg-white/5 border border-white/10 px-3 py-2.5">
                            <div class="text-lg font-extrabold text-amber-300">0%</div>
                            <div class="text-xs text-slate-300">Profit Margin</div>
                        </div>
                        <div class="rounded-xl bg-white/5 border border-white/10 px-3 py-2.5">
                            <div class="text-lg font-extrabold text-emerald-300">100%</div>
                            <div class="text-xs text-slate-300">BRACU IDs</div>
                        </div>
                        <div class="rounded-xl bg-white/5 border border-white/10 px-3 py-2.5">
                            <div class="text-lg font-extrabold text-sky-300">Live</div>
                            <div class="text-xs text-slate-300">Safety Share</div>
                        </div>
                    </div>
                </div>

                {{-- Right 3D Isometric Campus & Route Visual --}}
                <div class="lg:col-span-6 hero-layer hero-iso-layer">
                    <div id="isoParallaxCard" class="relative mx-auto max-w-xl transition-transform duration-200 ease-out" style="transform-style: preserve-3d;">
                        <div class="rounded-3xl bg-gradient-to-br from-white/12 to-white/5 border border-white/15 p-4 sm:p-6 shadow-2xl backdrop-blur-md">
                            {{-- 3D Isometric SVG: Merul Badda Campus, Bridge, Route Pins & Moving Car --}}
                            <svg viewBox="0 0 560 400" class="w-full h-auto drop-shadow-2xl" role="img" aria-label="3D Isometric BRACU Merul Badda Campus and Carpool Route">
                                <defs>
                                    <linearGradient id="isoBaseGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#132F5C"/>
                                        <stop offset="100%" stop-color="#091833"/>
                                    </linearGradient>
                                    <linearGradient id="waterGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#0EA5E9" stop-opacity="0.35"/>
                                        <stop offset="100%" stop-color="#38BDF8" stop-opacity="0.18"/>
                                    </linearGradient>
                                    <linearGradient id="campusTop" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#F8FAFC"/>
                                        <stop offset="100%" stop-color="#CBD5E1"/>
                                    </linearGradient>
                                    <linearGradient id="campusLeft" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" stop-color="#94A3B8"/>
                                        <stop offset="100%" stop-color="#64748B"/>
                                    </linearGradient>
                                    <linearGradient id="campusRight" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" stop-color="#64748B"/>
                                        <stop offset="100%" stop-color="#334155"/>
                                    </linearGradient>
                                    <linearGradient id="amberGlow" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FBBF24"/>
                                        <stop offset="100%" stop-color="#F59E0B"/>
                                    </linearGradient>
                                </defs>

                                {{-- Isometric Platform Base --}}
                                <polygon points="280,46 520,176 280,306 40,176" fill="url(#isoBaseGrad)" stroke="rgba(255,255,255,0.18)" stroke-width="1.5"/>
                                <polygon points="40,176 280,306 280,328 40,198" fill="#071329"/>
                                <polygon points="520,176 280,306 280,328 520,198" fill="#0B1E3D"/>

                                {{-- Subtle Isometric Grid Lines --}}
                                <g stroke="rgba(255,255,255,0.06)" stroke-width="1">
                                    <line x1="160" y1="111" x2="400" y2="241"/>
                                    <line x1="100" y1="144" x2="340" y2="274"/>
                                    <line x1="400" y1="111" x2="160" y2="241"/>
                                    <line x1="460" y1="144" x2="220" y2="274"/>
                                </g>

                                {{-- Hatirjheel / Lake Channel & Bridge --}}
                                <polygon points="150,236 330,138 370,160 190,258" fill="url(#waterGrad)"/>
                                {{-- Bridge Deck --}}
                                <polygon points="205,190 278,150 302,163 229,203" fill="#475569" stroke="#CBD5E1" stroke-width="1"/>
                                <line x1="215" y1="184" x2="288" y2="144" stroke="#F59E0B" stroke-width="2" stroke-linecap="round"/>

                                {{-- 3D BRACU Merul Badda Campus Complex (Upper-Right) --}}
                                <g transform="translate(0,-6)">
                                    {{-- Main Tower --}}
                                    <polygon points="360,104 426,140 360,176 294,140" fill="url(#campusTop)"/>
                                    <polygon points="294,140 360,176 360,224 294,188" fill="url(#campusLeft)"/>
                                    <polygon points="426,140 360,176 360,224 426,188" fill="url(#campusRight)"/>
                                    {{-- Green Rooftop Terrace --}}
                                    <polygon points="360,114 410,141 360,168 310,141" fill="#10B981" opacity="0.88"/>
                                    {{-- Windows --}}
                                    <g fill="#0B1E3D" opacity="0.45">
                                        <polygon points="306,154 322,163 322,175 306,166"/>
                                        <polygon points="330,167 346,176 346,188 330,179"/>
                                        <polygon points="374,176 390,167 390,179 374,188"/>
                                        <polygon points="398,163 414,154 414,166 398,175"/>
                                    </g>
                                    {{-- Campus Label Pill --}}
                                    <rect x="302" y="74" width="122" height="24" rx="12" fill="#0B1E3D" stroke="#10B981" stroke-width="1.5"/>
                                    <text x="363" y="90" text-anchor="middle" fill="#ECFDF5" font-size="10.5" font-weight="700" font-family="Plus Jakarta Sans, sans-serif">BRACU Merul Badda</text>
                                </g>

                                {{-- Dotted Carpool Route Path --}}
                                <path d="M 118 228 Q 205 210 254 176 T 356 154"
                                      fill="none" stroke="rgba(245,158,11,0.28)" stroke-width="8" stroke-linecap="round"/>
                                <path d="M 118 228 Q 205 210 254 176 T 356 154"
                                      fill="none" stroke="#F59E0B" stroke-width="3" stroke-dasharray="8 6" stroke-linecap="round"
                                      class="animate-dash-travel"/>

                                {{-- Origin Pickup Pin (Dhanmondi / Banani) --}}
                                <g class="animate-float-slow">
                                    <circle cx="118" cy="228" r="14" fill="rgba(245,158,11,0.22)"/>
                                    <path d="M118 192c-9.4 0-17 7.4-17 16.6 0 11.4 17 26.4 17 26.4s17-15 17-26.4c0-9.2-7.6-16.6-17-16.6z" fill="url(#amberGlow)" stroke="#FFFFFF" stroke-width="2"/>
                                    <circle cx="118" cy="208" r="5" fill="#0B1E3D"/>
                                    <rect x="66" y="246" width="106" height="22" rx="11" fill="#0B1E3D" stroke="#F59E0B" stroke-width="1.2"/>
                                    <text x="119" y="261" text-anchor="middle" fill="#FDE68A" font-size="10" font-weight="700" font-family="Plus Jakarta Sans, sans-serif">Pickup Point</text>
                                </g>

                                {{-- 3D Car Graphic Traveling on Route --}}
                                <g transform="translate(216,158)">
                                    {{-- Car shadow --}}
                                    <ellipse cx="26" cy="30" rx="22" ry="9" fill="rgba(0,0,0,0.4)"/>
                                    {{-- Car body --}}
                                    <polygon points="8,18 26,8 46,18 28,28" fill="#FBBF24"/>
                                    <polygon points="8,18 28,28 28,35 8,25" fill="#D97706"/>
                                    <polygon points="46,18 28,28 28,35 46,25" fill="#B45309"/>
                                    {{-- Car cabin --}}
                                    <polygon points="15,15 26,9 38,15 27,21" fill="#FFFFFF"/>
                                    <polygon points="15,15 27,21 27,25 15,19" fill="#CBD5E1"/>
                                    {{-- Wheels --}}
                                    <circle cx="15" cy="28" r="3.5" fill="#0F172A" stroke="#94A3B8" stroke-width="1"/>
                                    <circle cx="37" cy="28" r="3.5" fill="#0F172A" stroke="#94A3B8" stroke-width="1"/>
                                </g>

                                {{-- Destination Campus Pin --}}
                                <circle cx="356" cy="154" r="10" fill="rgba(16,185,129,0.28)"/>
                                <circle cx="356" cy="154" r="5" fill="#10B981" stroke="#FFFFFF" stroke-width="2"/>
                            </svg>

                            {{-- Floating Bottom Status Strip --}}
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 rounded-2xl bg-[#0B1E3D]/70 border border-white/10 text-xs text-slate-200">
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="bi bi-geo-alt-fill text-amber-400"></i>
                                    <span>Banani / Dhanmondi &rarr; BRACU Gate 1</span>
                                </span>
                                <span class="inline-flex items-center gap-1 font-semibold text-emerald-300">
                                    <i class="bi bi-shield-fill-check"></i>
                                    <span>Equal Fuel Split</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Center Bottom: Animated 3D Mouse Scroll Prompt --}}
            <div class="hero-layer hero-text-layer mt-8 lg:mt-10 flex justify-center">
                <button type="button" data-go-scene="login"
                        class="group inline-flex flex-col items-center gap-2.5 text-slate-200 hover:text-amber-300 transition cursor-pointer">
                    <div class="relative flex items-center justify-center">
                        <span class="absolute w-10 h-10 rounded-full border border-amber-400/50 animate-pulse-ring"></span>
                        <div class="w-7 h-11 rounded-full border-2 border-white/50 group-hover:border-amber-300 flex justify-center pt-2 bg-white/5 backdrop-blur-xs">
                            <span class="w-1.5 h-2.5 rounded-full bg-amber-400 animate-scroll-wheel"></span>
                        </div>
                    </div>
                    <span class="text-xs font-semibold uppercase tracking-widest text-amber-300/95">
                        Scroll down to Login &darr;
                    </span>
                </button>
            </div>
        </section>

        {{-- SECTION 2: REVEALED LOGIN VIEW --}}
        <section id="loginSection" class="login-layer fixed inset-x-0 top-[72px] bottom-0 z-30 flex items-center justify-center px-4 py-6 overflow-y-auto">
            <div class="w-full max-w-md my-auto space-y-4">
                {{-- Scroll Back Up Pill --}}
                <div class="flex justify-center">
                    <button type="button" data-go-scene="hero"
                            class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white/10 hover:bg-white/20 text-slate-200 border border-white/15 backdrop-blur-sm transition cursor-pointer">
                        <i class="bi bi-arrow-up-short text-base"></i>
                        <span>Scroll back up for Info &uarr;</span>
                    </button>
                </div>

                {{-- Flash / Validation Status --}}
                @if(session('success'))
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium flex items-center gap-2.5 shadow-lg">
                        <i class="bi bi-check-circle-fill text-emerald-600 text-base"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm font-medium flex items-center gap-2.5 shadow-lg">
                        <i class="bi bi-exclamation-octagon-fill text-rose-600 text-base"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                {{-- Crisp White Login Card --}}
                <div class="bg-white text-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 p-7 sm:p-8">
                    <div class="text-center mb-6">
                        <div class="w-12 h-12 rounded-2xl bg-[#0B1E3D] text-amber-400 flex items-center justify-center mx-auto mb-3 shadow-sm">
                            <i class="bi bi-car-front-fill text-xl"></i>
                        </div>
                        <h2 class="text-[26px] font-extrabold text-[#0B1E3D] tracking-tight">Welcome Back</h2>
                        <p class="text-[15px] text-slate-500 mt-1">Sign in with your BRAC University account</p>
                    </div>

                    <form method="POST" action="{{ route('login') }}" id="loginForm" class="space-y-4">
                        @csrf
                        <div>
                            <label for="loginEmail" class="form-label-base">University Email</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" id="loginEmail" name="email" value="{{ old('email') }}"
                                       class="form-input-base min-h-[48px] pl-10 @error('email') border-rose-400 @enderror"
                                       placeholder="name@g.bracu.ac.bd" required>
                            </div>
                            @error('email')
                                <p class="text-sm text-rose-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loginPassword" class="form-label-base">Password</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" id="loginPassword" name="password"
                                       class="form-input-base min-h-[48px] pl-10 @error('password') border-rose-400 @enderror"
                                       placeholder="Enter your password" required>
                            </div>
                            @error('password')
                                <p class="text-sm text-rose-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-between text-sm pt-0.5">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-slate-600">
                                <input type="checkbox" name="remember" id="remember" class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D] focus:ring-amber-500">
                                <span>Keep me logged in</span>
                            </label>
                            <button type="button" id="forgotPasswordBtn" class="font-medium text-slate-500 hover:text-[#0B1E3D] cursor-pointer">
                                Forgot Password?
                            </button>
                        </div>

                        <p id="forgotPasswordHint" class="hidden text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                            Please contact your BRACU Ride Share administrator to reset your student account password.
                        </p>

                        <button type="submit"
                                class="w-full min-h-[48px] px-5 py-3 rounded-xl font-bold text-base text-white bg-[#0B1E3D] hover:bg-amber-500 hover:text-[#0B1E3D] shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
                            <span>Login to Bracu Ride Share</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>

                    <p class="text-[15px] text-slate-600 mt-5 text-center">
                        New student?
                        <a href="{{ route('register') }}" class="font-semibold text-[#0B1E3D] hover:text-amber-600 underline underline-offset-4">Create an account</a>
                    </p>
                </div>

                {{-- Collapsible Floating Quick Demo Accounts Drawer --}}
                <div class="rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md overflow-hidden">
                    <button type="button" id="demoDrawerToggle"
                            aria-expanded="false"
                            class="w-full px-4 py-3 flex items-center justify-between text-sm font-semibold text-amber-300 hover:bg-white/5 transition cursor-pointer">
                        <span class="inline-flex items-center gap-2">
                            <i class="bi bi-lightning-charge-fill"></i>
                            <span>Quick Demo Accounts</span>
                            <span class="text-xs font-normal text-slate-300">(1-click autofill)</span>
                        </span>
                        <i id="demoDrawerChevron" class="bi bi-chevron-up transition-transform"></i>
                    </button>

                    <div id="demoDrawerBody" class="hidden px-4 pb-4 pt-1">
                        <p class="text-xs text-slate-300 mb-2.5">Password for all demo accounts: <code class="text-amber-300">password123</code></p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" data-demo-email="admin@bracu.ac.bd"
                                    class="demo-fill-btn text-left p-2.5 rounded-xl bg-white/95 hover:bg-amber-50 text-slate-900 transition cursor-pointer">
                                <div class="text-[11px] font-bold uppercase text-[#0B1E3D]">Admin</div>
                                <div class="text-xs text-slate-600 truncate">admin@bracu.ac.bd</div>
                            </button>
                            <button type="button" data-demo-email="sazal.driver@g.bracu.ac.bd"
                                    class="demo-fill-btn text-left p-2.5 rounded-xl bg-white/95 hover:bg-emerald-50 text-slate-900 transition cursor-pointer">
                                <div class="text-[11px] font-bold uppercase text-emerald-700">Approved Driver</div>
                                <div class="text-xs text-slate-600 truncate">sazal.driver@g.bracu.ac.bd</div>
                            </button>
                            <button type="button" data-demo-email="nafis.driver@g.bracu.ac.bd"
                                    class="demo-fill-btn text-left p-2.5 rounded-xl bg-white/95 hover:bg-amber-50 text-slate-900 transition cursor-pointer">
                                <div class="text-[11px] font-bold uppercase text-amber-700">Pending Driver</div>
                                <div class="text-xs text-slate-600 truncate">nafis.driver@g.bracu.ac.bd</div>
                            </button>
                            <button type="button" data-demo-email="lamisa.rider@g.bracu.ac.bd"
                                    class="demo-fill-btn text-left p-2.5 rounded-xl bg-white/95 hover:bg-slate-100 text-slate-900 transition cursor-pointer">
                                <div class="text-[11px] font-bold uppercase text-slate-700">Rider</div>
                                <div class="text-xs text-slate-600 truncate">lamisa.rider@g.bracu.ac.bd</div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
    (() => {
        const body = document.body;
        const loginSection = document.getElementById('loginSection');
        const isoCard = document.getElementById('isoParallaxCard');
        let lockUntil = 0;

        function setScene(scene) {
            body.dataset.scene = scene;
            if (scene === 'login') {
                setTimeout(() => {
                    const email = document.getElementById('loginEmail');
                    if (email && !email.value) email.focus({ preventScroll: true });
                }, 420);
            }
        }

        document.querySelectorAll('[data-go-scene]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setScene(btn.dataset.goScene);
            });
        });

        // Wheel & Touch snap between Hero and Login
        window.addEventListener('wheel', (e) => {
            const now = Date.now();
            if (now < lockUntil) return;
            if (Math.abs(e.deltaY) < 18) return;

            if (e.deltaY > 0 && body.dataset.scene === 'hero') {
                lockUntil = now + 700;
                setScene('login');
            } else if (e.deltaY < 0 && body.dataset.scene === 'login' && loginSection.scrollTop <= 2) {
                lockUntil = now + 700;
                setScene('hero');
            }
        }, { passive: true });

        let touchStartY = null;
        window.addEventListener('touchstart', (e) => {
            touchStartY = e.touches[0]?.clientY ?? null;
        }, { passive: true });

        window.addEventListener('touchend', (e) => {
            if (touchStartY === null) return;
            const endY = e.changedTouches[0]?.clientY ?? touchStartY;
            const diff = touchStartY - endY;
            touchStartY = null;
            if (Math.abs(diff) < 42) return;

            if (diff > 0 && body.dataset.scene === 'hero') {
                setScene('login');
            } else if (diff < 0 && body.dataset.scene === 'login' && loginSection.scrollTop <= 2) {
                setScene('hero');
            }
        }, { passive: true });

        window.addEventListener('keydown', (e) => {
            if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
            if ((e.key === 'ArrowDown' || e.key === 'PageDown') && body.dataset.scene === 'hero') {
                setScene('login');
            } else if ((e.key === 'ArrowUp' || e.key === 'PageUp') && body.dataset.scene === 'login') {
                setScene('hero');
            }
        });

        // Subtle mouse-move 3D tilt on the isometric campus card
        if (isoCard && window.matchMedia('(pointer: fine)').matches) {
            window.addEventListener('mousemove', (e) => {
                if (body.dataset.scene !== 'hero') return;
                const rx = ((e.clientY / window.innerHeight) - 0.5) * -8;
                const ry = ((e.clientX / window.innerWidth) - 0.5) * 10;
                isoCard.style.transform = `rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
            });
        }

        // Collapsible Quick Demo Accounts Drawer
        const demoToggle = document.getElementById('demoDrawerToggle');
        const demoBody = document.getElementById('demoDrawerBody');
        const demoChevron = document.getElementById('demoDrawerChevron');
        demoToggle?.addEventListener('click', () => {
            const isHidden = demoBody.classList.toggle('hidden');
            demoToggle.setAttribute('aria-expanded', String(!isHidden));
            demoChevron?.classList.toggle('rotate-180', !isHidden);
        });

        // 1-click Demo Autofill
        document.querySelectorAll('.demo-fill-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const emailInput = document.getElementById('loginEmail');
                const passInput = document.getElementById('loginPassword');
                if (emailInput) emailInput.value = btn.dataset.demoEmail || '';
                if (passInput) passInput.value = 'password123';
                emailInput?.focus();
            });
        });

        // Forgot Password hint
        document.getElementById('forgotPasswordBtn')?.addEventListener('click', () => {
            document.getElementById('forgotPasswordHint')?.classList.toggle('hidden');
        });
    })();
    </script>
</body>
</html>
