@extends('layouts.app')

@section('content')
    <section class="bg-[#040e2d] relative min-h-[90vh] flex flex-col lg:flex-row items-center px-6 lg:px-[8%] pt-4 pb-16 lg:py-0 overflow-hidden font-sans">
        
        <style>
            @keyframes slowFloat {
                0%, 100% { transform: translateY(0) scale(1); }
                50% { transform: translateY(-15px) scale(1.02); }
            }
            @keyframes floatHorizontal {
                0%, 100% { transform: translateX(0); }
                50% { transform: translateX(10px); }
            }
            .anim-bg-waves { animation: slowFloat 15s ease-in-out infinite; }
            .anim-float-h { animation: floatHorizontal 5s ease-in-out infinite; }
        </style>

        <!-- Wavy Topographic Background Pattern (Faded on left) -->
        <svg width="100%" height="100%" class="absolute inset-0 z-0 opacity-[0.35] pointer-events-none anim-bg-waves origin-center" style="-webkit-mask-image: linear-gradient(to right, transparent 10%, black 60%); mask-image: linear-gradient(to right, transparent 10%, black 60%);" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="topo" width="600" height="200" patternUnits="userSpaceOnUse">
                    <path d="M0,10 C100,30 200,-10 300,10 C400,30 500,-10 600,10" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,20 C100,45 200,-5 300,20 C400,45 500,-5 600,20" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,30 C100,65 200,5 300,30 C400,65 500,5 600,30" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,40 C100,85 200,15 300,40 C400,85 500,15 600,40" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,50 C100,100 200,30 300,50 C400,100 500,30 600,50" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,60 C100,110 200,45 300,60 C400,110 500,45 600,60" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,70 C100,115 200,60 300,70 C400,115 500,60 600,70" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,80 C100,110 200,75 300,80 C400,110 500,75 600,80" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,90 C100,100 200,90 300,90 C400,100 500,90 600,90" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,100 C100,85 200,105 300,100 C400,85 500,105 600,100" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,110 C100,70 200,120 300,110 C400,70 500,120 600,110" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,120 C100,55 200,135 300,120 C400,55 500,135 600,120" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,130 C100,40 200,150 300,130 C400,40 500,150 600,130" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,140 C100,30 200,165 300,140 C400,30 500,165 600,140" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,150 C100,20 200,180 300,150 C400,20 500,180 600,150" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,160 C100,10 200,190 300,160 C400,10 500,190 600,160" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,170 C100,5 200,195 300,170 C400,5 500,195 600,170" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,180 C100,-5 200,200 300,180 C400,-5 500,200 600,180" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,190 C100,-10 200,205 300,190 C400,-10 500,205 600,190" fill="none" stroke="white" stroke-width="0.5"/>
                    <path d="M0,200 C100,-10 200,210 300,200 C400,-10 500,210 600,200" fill="none" stroke="white" stroke-width="0.5"/>
                </pattern>
            </defs>
            <rect x="0" y="0" width="100%" height="100%" fill="url(#topo)"/>
        </svg>

        <!-- Decorative Background Elements -->
        <!-- Top Left Yellow Diagonal Stripes Circle -->
        <div class="absolute -top-[5%] left-[-5%] w-[250px] h-[250px] rounded-full z-0 opacity-[0.4] pointer-events-none overflow-hidden mix-blend-screen hidden lg:block animate-[spin_40s_linear_infinite]">
            <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="diagonal-stripes" width="12" height="12" patternTransform="rotate(45)" patternUnits="userSpaceOnUse">
                        <line x1="0" y1="0" x2="0" y2="12" stroke="#ffb800" stroke-width="2" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#diagonal-stripes)" />
            </svg>
        </div>

        <!-- Decorative Background Elements -->
        <!-- Top Right White Hollow Circle -->
        <div class="absolute top-[8%] right-[12%] w-[45px] h-[45px] border-[4px] border-white rounded-full z-0 hidden lg:block opacity-90 shadow-md animate-[bounce_4s_ease-in-out_infinite]"></div>
        
        <!-- Right Middle ZigZag Line -->
        <div class="absolute top-[52%] right-[2%] w-[80px] h-[10px] z-0 hidden lg:block opacity-90 shadow-md anim-float-h">
            <svg viewBox="0 0 80 10" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="0,5 5,0 15,10 25,0 35,10 45,0 55,10 65,0 75,10 80,5"/>
            </svg>
        </div>

        <!-- Left Content -->
        <div class="flex-1 relative z-10 w-full lg:pr-12 flex flex-col items-start text-left mb-8 lg:mb-0 pt-4 lg:pt-10">
            <h1 id="hero-title" class="text-4xl lg:text-[54px] font-extrabold leading-[1.1] mb-6 text-white tracking-tight drop-shadow-md relative z-10 transition-all duration-[600ms] ease-in-out">
                Get placed in top<br>schools across india
            </h1>
            
            <p id="hero-subtitle" class="text-[15px] lg:text-[17px] font-light max-w-[480px] leading-relaxed mb-4 lg:mb-8 text-white/90 relative z-10 transition-all duration-[600ms] ease-in-out">
                step into the right opportunity with trusted schools that value your talent
            </p>

            <a href="{{ route('candidate.register') }}" id="hero-cta-btn" class="bg-[#ffb800] text-slate-900 px-7 py-3 rounded-full font-bold text-[15px] inline-flex items-center gap-4 transition-transform hover:scale-105 shadow-[0_4px_15px_rgba(255,184,0,0.3)] mb-6 lg:mb-12 relative z-10">
                <span id="cta-text">Job Seeker</span> 
                <span class="bg-white w-7 h-7 rounded-full flex items-center justify-center text-slate-900 text-sm shadow-sm">
                    <i class="fas fa-chevron-right"></i>
                </span>
            </a>

            <div class="hidden lg:block w-full relative z-10">
                <h3 class="text-[22px] font-bold mb-3 text-white drop-shadow-sm">I am a</h3>
                <div class="bg-white inline-flex rounded-xl p-1.5 shadow-xl w-full max-w-[400px]">
                    <button id="btn-seeker" onclick="toggleRole('seeker')" class="role-btn flex-1 py-3.5 rounded-lg text-[15px] font-extrabold flex items-center justify-center gap-2.5 transition-all duration-300 bg-gradient-to-r from-[#2196f3] to-[#00bcd4] text-white shadow-md">
                        <i class="fas fa-user-tie text-[17px]"></i> Job Seeker
                    </button>
                    <button id="btn-employer" onclick="toggleRole('employer')" class="role-btn flex-1 py-3.5 rounded-lg text-[15px] font-extrabold text-slate-800 flex items-center justify-center gap-2.5 transition-all duration-300 bg-transparent hover:bg-slate-50">
                        <i class="fas fa-building text-[17px]"></i> Employer
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Content (Image & Graphics) -->
        <div class="flex-1 relative z-10 flex justify-center items-center min-h-[400px] lg:min-h-[650px] w-full lg:mt-0">
            
            <div class="relative w-[340px] h-[340px] lg:w-[400px] lg:h-[400px] flex justify-center items-center">
                <!-- Large White Background Circle -->
                <div class="absolute inset-0 bg-white rounded-full z-0 shadow-2xl"></div>
                
                <!-- SVG Arcs for perfect rounded caps and exact circle tracing -->
                <div class="absolute z-0 pointer-events-none flex justify-center items-center">
                   
                    <svg id="hero-svg-rings" class="w-[480px] h-[480px] lg:w-[580px] lg:h-[580px] drop-shadow-xl transition-transform duration-1000 ease-in-out" viewBox="0 0 700 700">
                        <!-- Yellow Arch (Top Right, slightly longer) -->
                        <circle cx="350" cy="350" r="290" fill="none" stroke="#ffb800" stroke-width="4" stroke-linecap="round" stroke-dasharray="450 2000" transform="rotate(-110 350 350)" />
                        
                        <!-- White Arch (Top Right) -->
                        <circle cx="350" cy="350" r="275" fill="none" stroke="white" stroke-width="4" stroke-linecap="round" stroke-dasharray="400 2000" transform="rotate(-100 350 350)" />

                        <!-- Thick Blue Arch Top Right -->
                        <circle cx="350" cy="350" r="235" fill="none" stroke="#2196f3" stroke-width="45" stroke-linecap="round" stroke-dasharray="310 2000" transform="rotate(-90 350 350)" />

                        <!-- Thick Blue Arch Bottom Left -->
                        <circle cx="350" cy="350" r="235" fill="none" stroke="#2196f3" stroke-width="45" stroke-linecap="round" stroke-dasharray="310 2000" transform="rotate(90 350 350)" />
                    </svg>
                </div>

                <!-- Main Image container -->
                <div class="relative z-10 w-[300px] h-[300px] lg:w-[360px] lg:h-[360px] rounded-full overflow-hidden shadow-inner">
                    <!-- Using the same unspash image -->
                    <img id="hero-img" src="{{ asset('images/1.jpeg') }}" alt="Professional" class="w-full h-full object-cover relative z-10 transition-all duration-1000 ease-in-out">
                </div>

                <!-- Floating Card 1 (Top Left) -->
                <div id="fc-1" class="absolute z-30 top-[5%] lg:top-[10%] -left-[10%] lg:-left-[15%] cursor-pointer group transition-all duration-[600ms] ease-in-out">
                    <div class="bg-white rounded-[14px] p-5 shadow-2xl flex flex-col items-center min-w-[130px] animate-float group-hover:animate-none group-hover:scale-105 group-hover:rotate-3 transition-transform duration-300">
                        <div id="fc-1-icon-wrap" class="bg-[#ffb800] w-12 h-12 rounded-xl flex items-center justify-center text-white text-xl mb-3 shadow-md border border-[#ffb800]/50 transition-colors duration-300">
                            <i id="fc-1-icon" class="fas fa-briefcase"></i>
                        </div>
                        <h4 id="fc-1-title" class="text-slate-800 font-extrabold text-[16px] mb-0.5">{{ number_format($totalJobs ?? 0) }}</h4>
                        <p id="fc-1-desc" class="text-[9px] text-slate-500 font-bold uppercase tracking-wide">Live Openings</p>
                    </div>
                </div>

                <!-- Floating Card 2 (Bottom Right) -->
                <div id="fc-2" class="absolute z-30 bottom-[0%] lg:bottom-[5%] -right-[5%] lg:-right-[10%] cursor-pointer group transition-all duration-[600ms] ease-in-out">
                    <div class="bg-white rounded-[14px] p-5 shadow-2xl flex flex-col items-center min-w-[130px] animate-float group-hover:animate-none group-hover:scale-105 group-hover:-rotate-3 transition-transform duration-300" style="animation-delay: 1.5s;">
                        <h4 id="fc-2-title" class="text-slate-800 font-extrabold text-[14px] mb-1">{{ number_format(($totalCandidates ?? 0) + ($totalEmployers ?? 0)) }}+</h4>
                        <p id="fc-2-desc" class="text-[10px] text-slate-500 font-bold mb-3">Registered Users</p>
                        <div id="fc-2-avatars" class="flex items-center">
                            <img src="https://i.pravatar.cc/100?img=11" alt="User" class="w-8 h-8 rounded-full border-2 border-white first:ml-0 shadow-md relative z-10">
                            <img src="https://i.pravatar.cc/100?img=32" alt="User" class="w-8 h-8 rounded-full border-2 border-white -ml-3 shadow-md relative z-20">
                            <img src="https://i.pravatar.cc/100?img=44" alt="User" class="w-8 h-8 rounded-full border-2 border-white -ml-3 shadow-md relative z-30">
                            <img src="https://i.pravatar.cc/100?img=55" alt="User" class="w-8 h-8 rounded-full border-2 border-white -ml-3 shadow-md relative z-40">
                            <div class="w-8 h-8 rounded-full bg-[#ffb800] text-white flex items-center justify-center font-bold border-2 border-white -ml-3 text-[11px] shadow-md relative z-50">+</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Mobile Toggle Button -->
        <div class="block lg:hidden w-full relative z-10 mt-8 mb-4">
            <h3 class="text-[22px] font-bold mb-3 text-white drop-shadow-sm">I am a</h3>
            <div class="bg-white inline-flex rounded-xl p-1.5 shadow-xl w-full max-w-[400px]">
                <button id="btn-seeker-mobile" onclick="toggleRole('seeker')" class="role-btn flex-1 py-3.5 rounded-lg text-[15px] font-extrabold flex items-center justify-center gap-2.5 transition-all duration-300 bg-gradient-to-r from-[#2196f3] to-[#00bcd4] text-white shadow-md">
                    <i class="fas fa-user-tie text-[17px]"></i> Job Seeker
                </button>
                <button id="btn-employer-mobile" onclick="toggleRole('employer')" class="role-btn flex-1 py-3.5 rounded-lg text-[15px] font-extrabold text-slate-800 flex items-center justify-center gap-2.5 transition-all duration-300 bg-transparent hover:bg-slate-50">
                    <i class="fas fa-building text-[17px]"></i> Employer
                </button>
            </div>
        </div>
    </section>
    <!-- Welcome & Statistics Section -->
    <section class="relative bg-cover bg-center bg-no-repeat bg-fixed py-16 px-6 lg:px-[8%]" style="background-image: url('https://images.unsplash.com/photo-1497366216548-37526070297c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=100');">
        <!-- Top Smooth Fade Transition -->
        <div class="absolute top-0 left-0 w-full h-48 z-10 pointer-events-none" style="background: linear-gradient(to bottom, #040e2d 0%, rgba(4, 14, 45, 0) 100%);"></div>
        
        <!-- Glassmorphism Card -->
        <div class="relative z-20 flex flex-col md:flex-row rounded-3xl overflow-hidden mt-8 border border-white/60 shadow-[0_8px_32px_rgba(0,0,0,0.1)]" style="background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);">
            <div class="md:w-1/2 p-10 lg:p-16 flex flex-col justify-center">
                <h4 class="text-[#ffb800] text-xl lg:text-2xl font-black tracking-wider uppercase mb-3">Welcome</h4>
                <h2 class="text-3xl lg:text-5xl font-bold leading-tight mb-2 text-slate-900">Vedanta Placement<br>Agency<sup>&reg;</sup></h2>
            </div>
            <div class="md:w-1/2 p-10 lg:p-16 text-slate-900 text-sm leading-relaxed flex flex-col justify-center relative border-t md:border-t-0 md:border-l border-white/40">
                <p class="mb-5 text-[15px] font-medium">Vedanta Placement Agency® is an ISO-certified and government-registered education recruitment consultancy operating at a national level across India. We provide structured, compliance-driven, and outcome-focused hiring solutions to schools, colleges, and educational institutions.</p>
                <p class="mb-8 text-[15px] font-medium">With a strong operational presence and an extensive talent network across multiple states, we support institutions in building high-performing academic and administrative teams. Our recruitment methodology is aligned with national education standards, institutional governance requirements, and best practices followed by leading recruitment consultancies in India.</p>
                <a href="{{ route('about') }}" class="text-[#129aef] font-bold text-base inline-flex items-center gap-2 hover:text-[#031b4e] transition-colors w-fit">Know More <i class="fas fa-chevron-right text-[10px] bg-[#129aef] text-white rounded-full w-5 h-5 flex items-center justify-center ml-1"></i></a>
                
                <!-- Wavy line decoration -->
                <svg class="absolute right-0 top-1/2 text-[#129aef] opacity-30 w-32 h-32 -mr-8 pointer-events-none" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0 50 Q 12.5 30 25 50 T 50 50 T 75 50 T 100 50" stroke="currentColor" stroke-width="4" stroke-linecap="round" fill="none"/>
                </svg>
            </div>
        </div>
    </section>

    <section class="bg-gradient-to-r from-[#129aef] to-[#031b4e] py-12 px-6 lg:px-[5%] text-white">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center divide-x divide-white/20">
            <div>
                <h3 class="text-4xl lg:text-6xl font-bold mb-2"><span class="stat-counter" data-count="{{ (int) ($totalJobs ?? 0) }}">{{ number_format($totalJobs ?? 0) }}</span></h3>
                <p class="text-sm font-medium text-white/80 uppercase tracking-wide mt-3">Current Openings</p>
            </div>
            <div>
                <h3 class="text-4xl lg:text-6xl font-bold mb-2"><span class="stat-counter" data-count="95">95</span><span class="text-[#ffb800]">%</span></h3>
                <p class="text-sm font-medium text-white/80 uppercase tracking-wide mt-3">Jobs Fulfillment Rate</p>
            </div>
            <div>
                 <h3 class="text-4xl lg:text-6xl font-bold mb-2"><span class="stat-counter" data-count="{{ (int) ($totalApplications ?? 0) }}">{{ number_format($totalApplications ?? 0) }}</span><span class="text-[#ffb800]">+</span></h3>
                <p class="text-sm font-medium text-white/80 uppercase tracking-wide mt-3">Jobs Applied</p>
            </div>
            <div>
                <h3 class="text-4xl lg:text-6xl font-bold mb-2"><span class="stat-counter" data-count="{{ (int) ($totalEmployers ?? 0) }}">{{ number_format($totalEmployers ?? 0) }}</span><span class="text-[#ffb800]">+</span></h3>
                <p class="text-sm font-medium text-white/80 uppercase tracking-wide mt-3">Satisfied Schools</p>
            </div>
        </div>
    </section>

<!-- Categories Section -->
    <section id="job-categories" class="scroll-mt-28 py-16 lg:py-20 px-6 lg:px-[5%] relative bg-gradient-to-b from-slate-50 via-white to-slate-50 overflow-hidden">
        <!-- Subtle ambient accents matching brand palette -->
        <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[#129aef]/[0.06] blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#ffb800]/[0.08] blur-3xl"></div>

        <!-- Section Header -->
        <div class="relative z-10 flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 reveal">
            <div>
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#129aef]/10 text-[#031b4e] border border-[#129aef]/20 text-[11px] font-bold uppercase tracking-widest mb-3">
                    <span class="w-2 h-2 rounded-full bg-[#ffb800]"></span>
                    Academic &amp; School Departments
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-[#031b4e] tracking-tight leading-tight">
                    Explore Jobs by <span class="text-[#129aef]">Category</span>
                </h2>
                <p class="text-sm text-slate-500 mt-1.5 max-w-2xl">
                    Discover verified faculty, leadership, and institutional roles tailored to your qualification and experience.
                </p>
            </div>
            <a href="{{ route('jobs') }}"
               class="inline-flex items-center gap-2.5 self-start md:self-auto px-5 py-2.5 rounded-full bg-[#031b4e] hover:bg-[#129aef] text-white text-xs sm:text-sm font-bold shadow-sm transition-all duration-300 group shrink-0 no-underline">
                <span>View All Openings</span>
                <span class="w-6 h-6 rounded-full bg-[#ffb800] text-[#031b4e] flex items-center justify-center text-[10px] group-hover:translate-x-0.5 transition-transform">
                    <i class="fas fa-arrow-right"></i>
                </span>
            </a>
        </div>

        @php
            $resolveCategoryIcon = static function (string $name): string {
                $n = strtolower(trim($name));
                return match (true) {
                    str_contains($n, 'pprt') || str_contains($n, 'pre') => 'fas fa-shapes',
                    str_contains($n, 'prt') || str_contains($n, 'primary') => 'fas fa-book-reader',
                    str_contains($n, 'tgt') => 'fas fa-chalkboard-teacher',
                    str_contains($n, 'pgt') => 'fas fa-graduation-cap',
                    str_contains($n, 'leader') || str_contains($n, 'principal') || str_contains($n, 'head') => 'fas fa-user-tie',
                    str_contains($n, 'admin') || str_contains($n, 'office') => 'fas fa-landmark',
                    str_contains($n, 'it') || str_contains($n, 'tech') || str_contains($n, 'computer') => 'fas fa-laptop-code',
                    str_contains($n, 'librar') => 'fas fa-book-open',
                    str_contains($n, 'art') || str_contains($n, 'music') || str_contains($n, 'perform') => 'fas fa-music',
                    str_contains($n, 'hostel') || str_contains($n, 'warden') => 'fas fa-bed',
                    str_contains($n, 'sport') || str_contains($n, 'physical') => 'fas fa-medal',
                    str_contains($n, 'counsel') => 'fas fa-hands-helping',
                    default => 'fas fa-briefcase',
                };
            };
        @endphp

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 lg:gap-5 relative z-10">
            @foreach($categories as $index => $category)
            @php
                $catIcon = $resolveCategoryIcon((string) $category->name);
                $hasJobs = (int) ($category->jobs_count ?? 0) > 0;
            @endphp
            <a href="{{ route('category.jobs', $category->id) }}"
                class="relative overflow-hidden bg-white border-2 border-[#ffb800] rounded-2xl p-6 text-center transition-all duration-300 hover:-translate-y-2 hover:shadow-[0_22px_45px_-12px_rgba(3,27,78,0.18)] ring-1 ring-[#ffb800]/20 hover:ring-4 hover:ring-[#ffb800]/30 cursor-pointer group reveal reveal-delay-{{ ($index % 4) + 1 }} shadow-[0_8px_24px_-10px_rgba(3,27,78,0.10)] flex flex-col items-center justify-between no-underline">

                <!-- Top Gradient Hairline Bar -->
                <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#031b4e] via-[#129aef] to-[#ffb800]"></span>

                <!-- Soft Corner Glow on Hover -->
                <span class="pointer-events-none absolute -right-10 -top-10 w-28 h-28 rounded-full bg-gradient-to-br from-[#129aef]/15 to-[#ffb800]/20 blur-xl opacity-0 group-hover:opacity-100 transition-opacity duration-500"></span>

                <!-- Layered Icon Medallion -->
                <div class="relative z-10 w-14 h-14 rounded-2xl bg-gradient-to-br from-[#129aef] to-[#031b4e] text-white flex items-center justify-center text-2xl mb-4 shadow-[0_10px_22px_-6px_rgba(18,154,239,0.55)] ring-4 ring-[#129aef]/10 group-hover:scale-110 group-hover:-rotate-3 group-hover:ring-[#ffb800]/30 transition-all duration-300">
                    <i class="{{ $catIcon }}"></i>
                </div>

                <!-- Category Name -->
                <h3 class="relative z-10 text-sm sm:text-[15px] font-extrabold text-[#031b4e] group-hover:text-[#129aef] transition-colors leading-snug mb-4">
                    {{ $category->name }}
                </h3>

                <!-- Active Jobs Badge -->
                <div class="relative z-10 mt-auto inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold border transition-all duration-300 shadow-xs {{ $hasJobs ? 'bg-[#129aef]/10 text-[#031b4e] border-[#129aef]/25 group-hover:bg-[#129aef] group-hover:text-white group-hover:border-[#129aef]' : 'bg-slate-100 text-slate-500 border-slate-200 group-hover:bg-[#031b4e] group-hover:text-white group-hover:border-[#031b4e]' }}">
                    @if($hasJobs)
                        <span class="w-2 h-2 rounded-full bg-emerald-500 group-hover:bg-[#ffb800] shrink-0"></span>
                    @endif
                    <span>{{ $category->jobs_count }} Active Jobs</span>
                    <i class="fas fa-arrow-right text-[10px] opacity-65 group-hover:translate-x-0.5 group-hover:opacity-100 transition-all"></i>
                </div>
            </a>
            @endforeach
        </div>
    </section>


    

    <!-- Services Section -->
    <section class="py-20 px-6 lg:px-[5%] bg-[#031b4e] text-white text-center relative overflow-hidden">
        <div
            class="absolute top-5 right-[5%] opacity-[0.02] text-7xl md:text-[100px] font-extrabold uppercase pointer-events-none select-none tracking-wider">
            VEDANTA</div>
        <div class="mb-12 relative z-10 reveal">
            <h4 class="text-accent-blue text-base font-medium mb-1.5 uppercase tracking-wider">Providing Everything You
                Need</h4>
            <h2 class="text-4xl lg:text-5xl font-bold text-white">Our Services</h2>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 relative z-10">
            @forelse($services as $index => $service)
            <div class="relative bg-slate-50 border border-transparent p-8 rounded-3xl transition-all duration-300 hover:-translate-y-6 hover:scale-110 hover:shadow-[0_40px_80px_rgba(0,0,0,0.2)] hover:border-[#129aef]/30 hover:z-50 group flex flex-col items-center text-center reveal overflow-hidden z-10 reveal-delay-{{ ($index % 4) + 1 }}">
                
                <!-- Animated Background Blob -->
                <div class="absolute top-0 right-0 w-32 h-32 bg-[#129aef] rounded-bl-full opacity-0 group-hover:opacity-10 transition-all duration-700 group-hover:scale-[2.5] origin-top-right z-0 pointer-events-none"></div>

                <!-- Icon Box with Advanced Animation -->
                <div class="relative z-10 w-20 h-20 rounded-3xl bg-[#129aef] text-white flex items-center justify-center text-3xl mb-5 transition-all duration-500 group-hover:-translate-y-4 group-hover:scale-110 group-hover:shadow-[0_20px_40px_rgba(18,154,239,0.5)] group-hover:rotate-12">
                    <i class="{{ $service->icon }} transition-transform duration-500 group-hover:-rotate-12 group-hover:scale-110"></i>
                </div>
                
                <!-- Title -->
                <h3 class="relative z-10 text-slate-900 font-extrabold text-lg mb-5 transition-colors duration-300 group-hover:text-[#129aef]">{{ $service->title }}</h3>
                
                <!-- Read More Link with split animation -->
                <a href="{{ route('service.details', $service->slug) }}" class="relative z-10 inline-flex items-center gap-3 text-[#129aef] font-semibold text-[14px] mt-auto overflow-visible">
                    <span class="transition-transform duration-500 group-hover:-translate-x-1">Read More</span>
                    <div class="bg-[#ffb800] text-slate-900 w-7 h-7 rounded-full flex items-center justify-center transition-all duration-500 group-hover:translate-x-3 group-hover:bg-[#129aef] group-hover:text-white group-hover:shadow-lg group-hover:scale-110">
                        <i class="fas fa-chevron-right text-[10px] transition-transform duration-500 group-hover:translate-x-0.5"></i>
                    </div>
                </a>
            </div>
            @empty
            <div class="col-span-full text-center py-10 opacity-60">
                <p>No services currently available.</p>
            </div>
            @endforelse
        </div>
    </section>

<!-- Our Clients / Featured Schools Hiring Now -->
    @php
        $showHiringClients = ($totalJobs ?? 0) > 0 && isset($featuredSchools) && $featuredSchools->isNotEmpty();
    @endphp
    <section class="bg-white py-14 overflow-hidden border-b border-slate-100">
        <div class="text-center mb-8 px-6 lg:px-[5%] reveal">
            @if($showHiringClients)
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-extrabold uppercase tracking-wider mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Featured Schools Hiring Now
                </span>
            @endif
            <h2 class="text-3xl font-bold text-slate-800">Our Clients</h2>
            @if($showHiringClients)
                <p class="text-xs sm:text-sm text-slate-500 mt-1.5">Click any partner school card below to view active openings.</p>
            @endif
        </div>
        <div class="swiper marquee-swiper reveal">
            <div class="swiper-wrapper items-center py-2">
                @if($showHiringClients)
                    @foreach($featuredSchools as $school)
                    <div class="swiper-slide w-auto">
                        <a href="{{ $school->jobs_url }}"
                           class="bg-white border border-slate-200 px-5 py-3.5 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.08)] flex flex-col justify-between min-w-[220px] max-w-[250px] transition-all duration-300 hover:-translate-y-1.5 hover:border-[#129aef]/60 hover:shadow-[0_10px_28px_rgba(18,154,239,0.18)] cursor-pointer group overflow-hidden no-underline">
                            <div class="h-14 w-full flex items-center justify-center mb-2.5">
                                <img src="{{ Storage::url($school->logo_path) }}"
                                     alt="{{ $school->name }}"
                                     draggable="false"
                                     class="max-h-12 max-w-[165px] object-contain transition-transform duration-300 group-hover:scale-105"
                                     onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                                <span class="hidden text-[#129aef] text-2xl"><i class="fas fa-school"></i></span>
                            </div>
                            <div class="border-t border-slate-100 pt-2.5 flex items-center justify-between gap-2 w-full">
                                <span class="text-xs font-extrabold text-[#040e2d] group-hover:text-[#129aef] transition-colors truncate" title="{{ $school->name }}">
                                    {{ $school->name }}
                                </span>
                                <span class="text-[11px] font-bold text-[#129aef] group-hover:text-[#040e2d] whitespace-nowrap inline-flex items-center gap-1 shrink-0">
                                    <span>View Jobs</span>
                                    <i class="fas fa-arrow-right text-[9px] transition-transform group-hover:translate-x-0.5"></i>
                                </span>
                            </div>
                        </a>
                    </div>
                    @endforeach
                @else
                    @forelse($clients as $client)
                    <div class="swiper-slide w-auto">
                        <div class="bg-white border border-slate-200 px-6 py-3 rounded-2xl shadow-[0_4px_24px_rgba(0,0,0,0.2)] flex items-center justify-center min-w-[180px] h-20 transition-all duration-300 hover:-translate-y-1.5 hover:bg-white/60 hover:border-accent-blue/50 hover:shadow-[0_8px_32px_rgba(18,154,239,0.2)] cursor-grab active:cursor-grabbing group overflow-hidden">
                            <img src="{{ Storage::url($client->logo_path) }}" alt="{{ $client->name }}" class="max-h-12 max-w-full object-contain transition-all duration-300">
                        </div>
                    </div>
                    @empty
                    <div class="w-full text-center text-slate-500 py-4 italic">
                        Our trusted clients will appear here.
                    </div>
                    @endforelse
                @endif
            </div>
        </div>
    </section>

    <!-- Available On Section -->
    <section class="py-16 bg-white overflow-hidden border-b border-slate-100">
        <div class="text-center reveal mb-10 px-6 lg:px-[5%]">
            <h2 class="text-3xl font-bold text-slate-800">We are available on</h2>
        </div>

        <style>
            @keyframes marqueeLeftAvailable {
                0% { transform: translateX(0); }
                100% { transform: translateX(-50%); }
            }
            .animate-marquee-available {
                animation: marqueeLeftAvailable 30s linear infinite reverse;
                display: flex;
                width: max-content;
            }
            .animate-marquee-available:hover {
                animation-play-state: paused;
            }
            .available-card {
                flex-shrink: 0;
            }
            .fade-edges-available {
                -webkit-mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
                mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
            }
        </style>

        <div class="overflow-hidden w-full relative z-10 fade-edges-available reveal">
            <div class="animate-marquee-available flex gap-6 px-3">
                @for($i = 0; $i < 3; $i++)
                <div class="flex gap-6">
                    <!-- Card 1: Naukri -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="text-2xl tracking-tight font-sans"><span class="font-black" style="color: #031b4e;">naukri</span><span class="font-bold" style="color: #129aef;">.com</span></span>
                    </div>
                    <!-- Card 2: Job Hai -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <div class="font-black text-xl leading-tight text-center font-sans tracking-tight" style="color: #00c853;">JOB<span style="color: #16a34a;" class="text-lg ml-1">✓</span><br><span style="color: #1e293b;">hai</span></div>
                    </div>
                    <!-- Card 3: Justdial -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="text-2xl tracking-tighter font-black font-sans"><span style="color: #005fb8;">Just</span><span style="color: #ff5e00;">dial</span></span>
                    </div>
                    <!-- Card 4: LinkedIn -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="font-bold text-2xl flex items-center gap-1.5 font-sans tracking-tight" style="color: #0a66c2;">Linked<i class="fab fa-linkedin"></i></span>
                    </div>
                    <!-- Card 5: Indeed -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="font-black text-2xl tracking-tighter font-sans flex items-center gap-1" style="color: #2164f3;">indeed</span>
                    </div>
                    <!-- Card 6: Glassdoor -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="font-black text-xl tracking-tight font-sans" style="color: #0caa41;">glassdoor</span>
                    </div>
                    <!-- Card 7: foundit -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="font-black text-xl tracking-tight font-sans" style="color: #6c2da5;">foundit</span>
                    </div>
                    <!-- Card 8: Shine -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="text-xl tracking-tight font-sans"><span class="font-black" style="color: #154696;">Shine</span><span class="font-bold" style="color: #ff9800;">.com</span></span>
                    </div>
                    <!-- Card 9: Apna -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="font-black text-2xl tracking-tighter font-sans" style="color: #00a650;">apna</span>
                    </div>
                    <!-- Card 10: TeacherOn -->
                    <div class="available-card bg-white border border-slate-200 rounded-xl px-8 py-5 flex items-center justify-center min-w-[180px] shadow-sm hover:shadow-md transition-all hover:-translate-y-1">
                        <span class="text-2xl tracking-tighter font-black font-sans"><span style="color: #1e293b;">Teacher</span><span style="color: #f15a29;">On</span></span>
                    </div>
                </div>
                @endfor
            </div>
        </div>
    </section>

    <!-- Latest Jobs Section -->
    <section class="py-20 px-6 lg:px-[5%] bg-[#031b4e] text-white relative">
        <div class="text-center mb-12 reveal">
            <h4 class="text-accent-blue text-base font-medium mb-1.5 uppercase tracking-wider">Latest Jobs</h4>
            <h2 class="text-white text-3xl lg:text-4xl font-bold mb-4">Explore Recent Opportunities</h2>
            <div class="zigzag-divider w-16 h-2 mx-auto"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mt-8">
            @forelse($recentJobs as $job)
            @php
                $isJobUnlocked = $job->canUserViewProtectedDetails();
            @endphp
            <a href="{{ route('jobs.show', $job->id) }}"
                class="block bg-white border border-slate-200 rounded-2xl p-6 sm:p-7 text-slate-800 transition-all duration-300 hover:-translate-y-1.5 shadow-lg hover:shadow-[0_20px_40px_rgba(18,154,239,0.15)] hover:border-[#129aef]/40 flex flex-col justify-between group reveal cursor-pointer relative">
                
                <div>
                    <!-- Top ID & Status Badge -->
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-[#129aef] text-[11px] font-black tracking-wider">
                            {{ $job->job_code }}
                        </span>
                        @php $vacancyMeta = $job->vacancyStatusMeta(); @endphp
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-[10px] font-bold border {{ $vacancyMeta['light_badge_class'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $vacancyMeta['dot_class'] }}"></span>
                            {{ $vacancyMeta['label'] }}
                        </span>
                    </div>

                    <h3 class="text-lg sm:text-xl font-bold mb-2 text-slate-900 group-hover:text-[#129aef] transition-colors line-clamp-1">
                        {{ $job->title ?? 'Job Requirement' }}
                    </h3>

                    <!-- Location & Date -->
                    <p class="text-xs text-slate-500 mb-3.5 flex items-center gap-3 font-medium">
                        <span class="text-slate-600 flex items-center gap-1">
                            <i class="fas fa-map-marker-alt text-rose-500 text-[11px]"></i> 
                            {{ $job->getMaskedLocation() }}
                        </span>
                        <span>•</span>
                        <span><i class="far fa-calendar-alt mr-0.5"></i> {{ $job->created_at->format('d M Y') }}</span>
                    </p>

                    <!-- Criteria Pills -->
                    <div class="flex flex-wrap gap-1.5 mb-4">
                        @if($job->category)
                        <span class="bg-blue-50 text-[#129aef] px-2.5 py-0.5 rounded-md text-[11px] font-bold">
                            {{ $job->category->name }}
                        </span>
                        @endif
                        @if($job->subject)
                        <span class="bg-indigo-50 text-indigo-700 px-2.5 py-0.5 rounded-md text-[11px] font-bold">
                            {{ $job->subject->name }}
                        </span>
                        @endif
                        @if($job->qualification)
                        <span class="bg-purple-50 text-purple-700 px-2.5 py-0.5 rounded-md text-[11px] font-bold">
                            {{ $job->qualification->name }}
                        </span>
                        @endif
                    </div>

                    <p class="text-xs sm:text-[13px] text-slate-600 leading-relaxed mb-4 line-clamp-2">
                        {{ Str::limit(strip_tags($job->description), 110) ?: 'Explore verified opportunities from top schools across India with Vedanta Placement Agency.' }}
                    </p>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between mt-auto">
                    <div>
                        <span class="text-sm sm:text-base font-black text-[#040e2d]">
                            {{ $job->formatted_salary }}
                        </span>
                    </div>

                    <div class="text-[#129aef] font-extrabold text-xs inline-flex items-center gap-1.5 group-hover:gap-2.5 transition-all">
                        <span>View Details</span>
                        <span class="w-5 h-5 rounded-full bg-amber-400 text-slate-950 flex items-center justify-center text-[8px] font-black transition-transform group-hover:scale-110">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </div>
            </a>
            @empty
            <div class="col-span-full text-center py-10 opacity-60">
                <p>No recent job openings available at the moment.</p>
            </div>
            @endforelse
        </div>


        <div class="text-center mt-12 reveal">
            <a href="{{ route('jobs') }}" class="inline-flex items-center justify-center gap-3 bg-[#129aef] text-white font-bold text-[15px] px-8 py-3.5 rounded-full hover:bg-[#031b4e] hover:-translate-y-1 transition-all duration-300 shadow-lg hover:shadow-xl group">
                View All Jobs 
                <i class="fas fa-arrow-right transition-transform group-hover:translate-x-1"></i>
            </a>
        </div>

        @include('partials.whatsapp-channel-card', ['variant' => 'banner-dark'])
    </section>

    <!-- Refer & Earn Showcase Section -->
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&display=swap" rel="stylesheet">
    <style>
        .font-script {
            font-family: 'Caveat', cursive;
        }
    </style>
    <section class="pt-16 pb-28 px-4 sm:px-6 lg:px-[5%] relative overflow-hidden bg-[#030e2c] text-white selection:bg-amber-400 selection:text-slate-900">
        <!-- Top Seamless Luminous Boundary -->
        <div class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-cyan-400/40 via-amber-400/40 to-transparent"></div>
        
        <!-- Top Center Illumination Beam -->
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-4xl h-44 bg-gradient-to-b from-sky-500/15 via-amber-400/10 to-transparent blur-3xl pointer-events-none"></div>

        <!-- Tech Dot-Matrix Texture Overlay -->
        <div class="absolute inset-0 opacity-[0.14] pointer-events-none" 
             style="background-image: radial-gradient(rgba(255,255,255,0.22) 1.2px, transparent 1.2px); background-size: 28px 28px; -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, black 40%, transparent 95%); mask-image: radial-gradient(ellipse 80% 60% at 50% 50%, black 40%, transparent 95%);">
        </div>

        <!-- Ambient Mesh Glows -->
        <div class="absolute top-1/4 -left-28 w-[500px] h-[500px] bg-sky-500/15 rounded-full blur-[140px] pointer-events-none"></div>
        <div class="absolute top-1/3 -right-28 w-[520px] h-[520px] bg-indigo-600/15 rounded-full blur-[140px] pointer-events-none"></div>
        <div class="absolute bottom-24 left-1/2 -translate-x-1/2 w-[650px] h-[320px] bg-amber-500/10 rounded-full blur-[150px] pointer-events-none"></div>

        <div class="max-w-[1360px] mx-auto relative z-10">
            <!-- Top Hero Row: Left Content & Right Teachers Image -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center mb-10 lg:mb-12">
                <!-- Left Hero Content -->
                <div class="lg:col-span-7 flex flex-col items-start text-left">
                    <!-- Pill Badge -->
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#0a1b46] border border-amber-400/60 shadow-[0_0_15px_rgba(245,158,11,0.2)] mb-4">
                        <i class="fas fa-gift text-amber-400 text-xs"></i>
                        <span class="text-amber-400 font-extrabold text-[11px] sm:text-xs tracking-wider uppercase">REFER & EARN PROGRAM</span>
                    </div>

                    <!-- Main Title -->
                    <h2 class="text-3xl sm:text-4xl lg:text-[46px] font-black tracking-tight leading-[1.15] mb-4 text-white">
                        Invite Fellow Educators,<br>
                        <span class="text-[#ffb800] drop-shadow-[0_2px_15px_rgba(255,184,0,0.35)]">Earn Amazing Rewards!</span>
                    </h2>

                    <!-- Subtitle Description -->
                    <p class="text-slate-300 text-sm sm:text-[15px] leading-relaxed max-w-xl mb-6 font-normal">
                        Know a passionate teacher looking for their dream school? Refer them to Vedanta Placement Agency® and earn reward points at every stage of their onboarding and placement!
                    </p>

                    <!-- 3 Feature Bullets Row -->
                    <div class="flex flex-wrap items-center gap-6 sm:gap-8 pt-1">
                        <!-- Feature 1: Support Educators -->
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-[#1877f2] text-white flex-shrink-0 flex items-center justify-center text-base shadow-[0_0_15px_rgba(24,119,242,0.45)]">
                                <i class="fas fa-user-group"></i>
                            </div>
                            <div class="text-left">
                                <span class="text-white font-bold text-xs sm:text-[13px] leading-tight block">Support Educators</span>
                                <span class="text-slate-300 text-[11px] leading-tight block mt-0.5">Build Their Careers</span>
                            </div>
                        </div>

                        <!-- Feature 2: Earn Reward Points -->
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-[#ff3366] text-white flex-shrink-0 flex items-center justify-center text-base shadow-[0_0_15px_rgba(255,51,102,0.45)]">
                                <i class="fas fa-gift"></i>
                            </div>
                            <div class="text-left">
                                <span class="text-white font-bold text-xs sm:text-[13px] leading-tight block">Earn Reward Points</span>
                                <span class="text-slate-300 text-[11px] leading-tight block mt-0.5">at Every Stage</span>
                            </div>
                        </div>

                        <!-- Feature 3: Bigger Network -->
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-[#ffb800] text-slate-950 flex-shrink-0 flex items-center justify-center text-base shadow-[0_0_15px_rgba(255,184,0,0.45)]">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="text-left">
                                <span class="text-white font-bold text-xs sm:text-[13px] leading-tight block">Bigger Network</span>
                                <span class="text-slate-300 text-[11px] leading-tight block mt-0.5">Stronger Community</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Hero: Teachers Photo & Floating Badges -->
                <div class="lg:col-span-5 relative flex items-center justify-center lg:justify-end mt-4 lg:mt-0">
                    <div class="relative w-full max-w-[500px]">
                        <!-- Tilted Handwritten Script Text on Left -->
                        <div class="absolute -top-3 sm:top-2 -left-4 sm:-left-8 z-20 -rotate-[14deg] pointer-events-none select-none">
                            <span class="font-script text-sky-300 text-2xl sm:text-3xl lg:text-[32px] font-bold leading-[1.05] block drop-shadow-[0_2px_10px_rgba(0,0,0,0.9)]">
                                Better<br>Teachers<br>Brighter<br>Futures!
                            </span>
                        </div>

                        <!-- Teachers Image Container -->
                        <div class="relative rounded-3xl overflow-hidden shadow-[0_20px_50px_rgba(0,0,0,0.6)] border border-sky-500/20 bg-[#061539]">
                            <img src="{{ asset('images/referral_teachers.jpg') }}" alt="Vedanta Educators" class="w-full h-auto object-cover block">
                            <!-- Bottom subtle blend -->
                            <div class="absolute inset-0 bg-gradient-to-t from-[#030e2c]/50 via-transparent to-transparent pointer-events-none"></div>
                        </div>

                        <!-- Floating Stat Badge (900+ Educators Placed) at Bottom Right -->
                        <div class="absolute -bottom-4 right-2 sm:right-4 z-20 bg-[#071f54]/95 border border-sky-400/50 backdrop-blur-md px-4 py-2.5 rounded-2xl shadow-[0_10px_30px_rgba(0,0,0,0.6)] flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-sky-500/20 border border-sky-400/40 text-sky-400 flex items-center justify-center text-sm shadow-[0_0_10px_rgba(14,165,233,0.3)]">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <div class="text-lg sm:text-xl font-black text-amber-300 leading-none">900+</div>
                                <div class="text-[11px] text-sky-100 font-medium leading-tight mt-0.5">Educators Placed</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cards Grid: Left 8 Cols (Step 1, Step 2, Milestone Card) & Right 4 Cols (Step 3, CTA Card) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6">
                <!-- LEFT COLUMN (8 cols) -->
                <div class="lg:col-span-8 flex flex-col gap-5 lg:gap-6">
                    <!-- Top Row: Step 01 & Step 02 Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 lg:gap-6">
                        <!-- Step 01 Card -->
                        <div class="bg-[#061842]/90 border border-[#163a78] hover:border-amber-400/50 transition-all duration-300 rounded-2xl p-5 sm:p-6 flex items-center justify-between gap-4 shadow-lg group relative overflow-hidden">
                            <!-- Icon Left -->
                            <div class="w-14 h-14 rounded-full bg-[#ff5722]/15 border border-[#ff5722]/40 text-[#ff7043] flex-shrink-0 flex items-center justify-center text-xl shadow-[0_0_20px_rgba(255,87,34,0.3)] group-hover:scale-105 transition-transform">
                                <i class="fas fa-share-nodes"></i>
                            </div>
                            <!-- Content Center -->
                            <div class="flex-1 min-w-0">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black text-amber-300 border border-amber-400/40 bg-amber-400/10 mb-1">01</span>
                                <h3 class="text-white font-bold text-base sm:text-lg mb-1 leading-snug group-hover:text-amber-300 transition-colors">Share Your Link</h3>
                                <p class="text-slate-300 text-xs sm:text-[13px] leading-relaxed">
                                    Get your unique referral link and invite fellow teachers via WhatsApp, email, or social media.
                                </p>
                            </div>
                            <!-- Arrow Right -->
                            <div class="w-8 h-8 rounded-full bg-[#082255] border border-sky-500/30 text-sky-400 flex-shrink-0 flex items-center justify-center text-xs group-hover:bg-sky-500 group-hover:text-white transition-all">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>

                        <!-- Step 02 Card -->
                        <div class="bg-[#061842]/90 border border-[#163a78] hover:border-sky-400/50 transition-all duration-300 rounded-2xl p-5 sm:p-6 flex items-center justify-between gap-4 shadow-lg group relative overflow-hidden">
                            <!-- Icon Left -->
                            <div class="w-14 h-14 rounded-full bg-[#00bcd4]/15 border border-[#00bcd4]/40 text-[#26c6da] flex-shrink-0 flex items-center justify-center text-xl shadow-[0_0_20px_rgba(0,188,212,0.3)] group-hover:scale-105 transition-transform">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <!-- Content Center -->
                            <div class="flex-1 min-w-0">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black text-amber-300 border border-amber-400/40 bg-amber-400/10 mb-1">02</span>
                                <h3 class="text-white font-bold text-base sm:text-lg mb-1 leading-snug group-hover:text-sky-300 transition-colors">Friend Joins Vedanta</h3>
                                <p class="text-slate-300 text-xs sm:text-[13px] leading-relaxed">
                                    Your friend registers, completes their teacher profile, gets verified, and secures a teaching position.
                                </p>
                            </div>
                            <!-- Arrow Right -->
                            <div class="w-8 h-8 rounded-full bg-[#082255] border border-sky-500/30 text-sky-400 flex-shrink-0 flex items-center justify-center text-xs group-hover:bg-sky-500 group-hover:text-white transition-all">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Card: Points Earned at Every Stage -->
                    <div class="bg-[#061842]/90 border border-[#163a78] rounded-2xl p-5 sm:p-6 shadow-xl relative overflow-hidden">
                        <!-- Subtle glow -->
                        <div class="absolute -top-12 -right-12 w-48 h-48 bg-amber-400/10 rounded-full blur-3xl pointer-events-none"></div>

                        <!-- Header -->
                        <div class="flex items-center gap-2 mb-1 text-amber-400">
                            <i class="fas fa-trophy text-sm"></i>
                            <span class="text-[11px] sm:text-xs font-black uppercase tracking-wider">POINTS EARNED AT EVERY STAGE</span>
                        </div>
                        <h3 class="text-xl sm:text-2xl font-black text-white tracking-tight mb-1">
                            Earn Up to <span class="text-amber-400">900 Reward Points (₹450)</span> Per Friend
                        </h3>
                        <p class="text-slate-300 text-xs sm:text-[13px] leading-relaxed">
                            You receive rewards incrementally as your friend progresses through registration, profile verification, interview, and placement.
                        </p>

                        <!-- 6 Milestone Boxes -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 mt-5">
                            <!-- 1. Registration -->
                            <div class="p-3 rounded-xl bg-[#040e2c] border border-white/10 hover:border-sky-400/40 transition-all text-center flex flex-col items-center justify-between min-h-[95px] group">
                                <i class="fas fa-file-lines text-sky-400 text-lg mb-1 group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <span class="text-[11px] text-slate-400 font-medium block">Registration</span>
                                    <span class="text-xs sm:text-sm font-black text-sky-400 block mt-1">+50 Pts</span>
                                </div>
                            </div>
                            <!-- 2. Profile Verified -->
                            <div class="p-3 rounded-xl bg-[#040e2c] border border-white/10 hover:border-cyan-400/40 transition-all text-center flex flex-col items-center justify-between min-h-[95px] group">
                                <i class="fas fa-shield-halved text-cyan-400 text-lg mb-1 group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <span class="text-[11px] text-slate-400 font-medium block">Profile Verified</span>
                                    <span class="text-xs sm:text-sm font-black text-cyan-400 block mt-1">+200 Pts</span>
                                </div>
                            </div>
                            <!-- 3. Interview Done -->
                            <div class="p-3 rounded-xl bg-[#040e2c] border border-white/10 hover:border-purple-400/40 transition-all text-center flex flex-col items-center justify-between min-h-[95px] group">
                                <i class="fas fa-user-group text-purple-400 text-lg mb-1 group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <span class="text-[11px] text-slate-400 font-medium block">Interview Done</span>
                                    <span class="text-xs sm:text-sm font-black text-purple-400 block mt-1">+150 Pts</span>
                                </div>
                            </div>
                            <!-- 4. Joined School -->
                            <div class="p-3 rounded-xl bg-[#040e2c] border border-white/10 hover:border-emerald-400/40 transition-all text-center flex flex-col items-center justify-between min-h-[95px] group">
                                <i class="fas fa-school text-emerald-400 text-lg mb-1 group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <span class="text-[11px] text-slate-400 font-medium block">Joined School</span>
                                    <span class="text-xs sm:text-sm font-black text-emerald-400 block mt-1">+500 Pts</span>
                                </div>
                            </div>
                            <!-- 5. Friend's Bonus -->
                            <div class="p-3 rounded-xl bg-[#040e2c] border border-white/10 hover:border-pink-400/40 transition-all text-center flex flex-col items-center justify-between min-h-[95px] group">
                                <i class="fas fa-gift text-pink-400 text-lg mb-1 group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <span class="text-[11px] text-pink-300 font-medium block">Friend's Bonus</span>
                                    <span class="text-xs sm:text-sm font-black text-pink-400 block mt-1">100 Welcome Pts</span>
                                </div>
                            </div>
                            <!-- 6. Milestone Bonus -->
                            <div class="p-3 rounded-xl bg-gradient-to-b from-[#1c1d3b] to-[#040e2c] border border-amber-400/30 hover:border-amber-400 transition-all text-center flex flex-col items-center justify-between min-h-[95px] group shadow-sm">
                                <i class="fas fa-trophy text-amber-400 text-lg mb-1 group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <span class="text-[11px] text-amber-300 font-bold block">Milestone Bonus</span>
                                    <span class="text-xs sm:text-sm font-black text-amber-400 block mt-1">Up to +5,000 Pts</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN (4 cols) -->
                <div class="lg:col-span-4 flex flex-col gap-5 lg:gap-6">
                    <!-- Step 03 Card (Distinctive Teal / Emerald Accent as in screenshot) -->
                    <div class="bg-gradient-to-br from-[#052b36]/90 via-[#052136]/90 to-[#061842]/90 border border-teal-500/40 hover:border-teal-400 transition-all duration-300 rounded-2xl p-5 sm:p-6 flex items-center justify-between gap-4 shadow-[0_4px_25px_rgba(20,184,166,0.15)] group relative overflow-hidden">
                        <!-- Icon Left -->
                        <div class="w-14 h-14 rounded-full bg-[#00bfa5]/15 border border-[#00bfa5]/40 text-[#1de9b6] flex-shrink-0 flex items-center justify-center text-xl shadow-[0_0_20px_rgba(0,191,165,0.3)] group-hover:scale-105 transition-transform">
                            <i class="fas fa-coins"></i>
                        </div>
                        <!-- Content Center -->
                        <div class="flex-1 min-w-0">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black text-amber-300 border border-amber-400/40 bg-amber-400/10 mb-1">03</span>
                            <h3 class="text-white font-bold text-base sm:text-lg mb-1 leading-snug group-hover:text-teal-300 transition-colors">Earn & Save 30%</h3>
                            <p class="text-slate-300 text-xs sm:text-[13px] leading-relaxed">
                                Earn up to 900+ points per placement and redeem your reward points against Vedanta service charges.
                            </p>
                        </div>
                        <!-- Arrow Right -->
                        <div class="w-8 h-8 rounded-full bg-[#073042] border border-teal-400/40 text-teal-300 flex-shrink-0 flex items-center justify-center text-xs group-hover:bg-teal-400 group-hover:text-slate-950 transition-all">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>

                    <!-- Bottom Card: Start Earning Rewards Today CTA -->
                    <div class="bg-[#061842]/90 border border-[#163a78] rounded-2xl p-5 sm:p-6 shadow-xl relative overflow-hidden flex flex-col justify-between flex-1">
                        <div>
                            <div class="flex items-start gap-3.5 mb-4">
                                <div class="w-12 h-12 rounded-2xl bg-amber-400/15 border border-amber-400/40 text-amber-400 flex-shrink-0 flex items-center justify-center text-xl shadow-[0_0_20px_rgba(245,158,11,0.25)]">
                                    <i class="fas fa-gift"></i>
                                </div>
                                <div>
                                    <h4 class="text-base sm:text-lg font-black text-white leading-snug">Start Earning Rewards Today</h4>
                                    <p class="text-slate-300 text-xs leading-relaxed mt-1">
                                        Sign up or log in as a candidate to access your referral code, shareable links, and track your wallet balance in real-time.
                                    </p>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="pt-1 space-y-2.5">
                                @auth
                                    @if(auth()->user()->role === 'candidate')
                                        <a href="{{ route('candidate.referral.index') }}" 
                                           class="w-full py-3 px-4 rounded-xl bg-[#ffb800] hover:bg-[#ffa000] text-slate-950 font-black text-xs sm:text-sm shadow-[0_4px_15px_rgba(255,184,0,0.3)] transition-all flex items-center justify-center gap-2 hover:scale-[1.01]">
                                            <i class="fas fa-wallet"></i>
                                            <span>Open My Referral Hub</span>
                                        </a>
                                    @else
                                        <a href="{{ route('candidate.dashboard') }}" 
                                           class="w-full py-3 px-4 rounded-xl bg-[#ffb800] hover:bg-[#ffa000] text-slate-950 font-black text-xs sm:text-sm shadow-[0_4px_15px_rgba(255,184,0,0.3)] transition-all flex items-center justify-center gap-2 hover:scale-[1.01]">
                                            <span>Go to Dashboard</span>
                                        </a>
                                    @endif
                                @else
                                    <button type="button" onclick="openAuthChoiceModal('register')" 
                                            class="w-full py-3 px-4 rounded-xl bg-[#ffb800] hover:bg-[#ffa000] text-slate-950 font-black text-xs sm:text-sm shadow-[0_4px_15px_rgba(255,184,0,0.3)] transition-all flex items-center justify-center gap-2 hover:scale-[1.01]">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Register & Refer</span>
                                    </button>
                                    <button type="button" onclick="openAuthChoiceModal('login')" 
                                            class="w-full py-2.5 px-4 rounded-xl bg-[#040e2c] hover:bg-white/10 border border-white/20 text-white font-bold text-xs sm:text-sm transition-all flex items-center justify-center gap-2">
                                        <i class="fas fa-arrow-right-to-bracket"></i>
                                        <span>Login</span>
                                    </button>
                                @endauth
                            </div>
                        </div>

                        <!-- Footer Trust Badges -->
                        <div class="flex items-center justify-between pt-4 mt-4 border-t border-white/10 text-[10px] sm:text-[11px] text-slate-300 font-medium">
                            <div class="flex items-center gap-1.5">
                                <i class="fas fa-lock text-sky-400 text-xs"></i>
                                <span>100% Secure</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <i class="fas fa-chart-line text-sky-400 text-xs"></i>
                                <span>Track in Real-Time</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <i class="fas fa-star text-amber-400 text-xs"></i>
                                <span>Use Points to Save</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Elegant Smooth Wave to Testimonial Section (slate-50) -->
        <div class="absolute bottom-0 inset-x-0 w-full overflow-hidden leading-none pointer-events-none z-10">
            <svg class="relative block w-full h-8 sm:h-12 text-slate-50" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M0,0 C150,90 350,-40 500,40 C650,120 900,10 1200,40 L1200,120 L0,120 Z" fill="currentColor"></path>
            </svg>
        </div>
    </section>

    <!-- Testimonial Section -->
    <section class="py-20 px-6 lg:px-[5%] text-center relative bg-slate-50">
        
        <div class="mb-8 relative z-10 reveal">
            <h4 class="text-accent-yellow text-base font-medium mb-1.5 uppercase tracking-wider">Testimonial</h4>
            <h2 class="text-slate-800 text-3xl lg:text-4xl font-bold mb-4">What Our Clients Has To Say About Us</h2>
            <p class="max-w-2xl mx-auto text-[13px] text-slate-600 leading-relaxed">
                Discover first hand experiences as our satisfied clients share their testimonials about the exceptional
                recruitment services we provide. Hear what they have to say about our commitment to finding the right
                talent.
            </p>
        </div>

        @if(isset($testimonials) && count($testimonials) > 0)
        <style>
            @keyframes marqueeLeft {
                0% { transform: translateX(0); }
                100% { transform: translateX(-50%); }
            }
            @keyframes marqueeRight {
                0% { transform: translateX(-50%); }
                100% { transform: translateX(0); }
            }
            .animate-marquee-left {
                animation: marqueeLeft 35s linear infinite;
                display: flex;
                width: max-content;
            }
            .animate-marquee-right {
                animation: marqueeRight 35s linear infinite;
                display: flex;
                width: max-content;
            }
            .animate-marquee-left:hover, .animate-marquee-right:hover {
                animation-play-state: paused;
            }
            .testimonial-card-w {
                width: 380px;
                flex-shrink: 0;
                white-space: normal;
            }
            .fade-edges {
                -webkit-mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
                mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
            }
        </style>

        <!-- Marquee Row 1 (Right to Left) -->
        <div class="overflow-hidden w-full relative z-10 mt-8 mb-4 fade-edges reveal">
            <div class="animate-marquee-left flex" style="padding-top: 35px; padding-bottom: 10px;">
                @for($i = 0; $i < 2; $i++)
                <div class="flex gap-6 px-3">
                    @foreach($testimonials as $testimonial)
                    <div class="testimonial-card-w border border-blue-100 rounded-2xl p-8 pt-6 relative shadow-[0_8px_30px_rgba(0,0,0,0.06)] hover:-translate-y-2 hover:shadow-[0_20px_40px_rgba(18,154,239,0.15)] transition-all duration-300" style="background-color: #f0f8ff;">
                        <div class="absolute top-6 right-6 text-[#129aef]/10 text-4xl"><i class="fas fa-quote-right"></i></div>
                        <div class="w-16 h-16 rounded-full -mt-[60px] mx-auto mb-4 border-4 border-white relative overflow-hidden shadow-md flex items-center justify-center" style="background-color: #1e9af0;">
                            @if($testimonial->image_path)
                                <img src="{{ Storage::url($testimonial->image_path) }}" alt="{{ $testimonial->name }}" class="w-full h-full object-cover bg-white">
                            @else
                                <span class="text-xl font-bold text-white">{{ substr($testimonial->name, 0, 1) }}</span>
                            @endif
                        </div>
                        <p class="text-[13px] text-slate-600 leading-relaxed mb-5 italic line-clamp-4 relative z-10">"{{ $testimonial->message }}"</p>
                        <div class="flex justify-center gap-1 text-accent-yellow text-[12px] mb-3 relative z-10">
                            @for($stars=0; $stars<$testimonial->rating; $stars++) <i class="fas fa-star"></i> @endfor
                            @for($stars=0; $stars<(5-$testimonial->rating); $stars++) <i class="far fa-star text-slate-300"></i> @endfor
                        </div>
                        <h4 class="text-slate-800 text-base font-extrabold mb-0.5 text-center relative z-10">{{ $testimonial->name }}</h4>
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider font-bold text-center relative z-10">{{ $testimonial->role }}</p>
                    </div>
                    @endforeach
                </div>
                @endfor
            </div>
        </div>

        <!-- Marquee Row 2 (Left to Right) -->
        <div class="overflow-hidden w-full relative z-10 mb-8 fade-edges reveal reveal-delay-1">
            <div class="animate-marquee-right flex" style="padding-top: 35px; padding-bottom: 10px;">
                @for($i = 0; $i < 2; $i++)
                <div class="flex gap-6 px-3">
                    @foreach($testimonials->reverse() as $testimonial)
                    <div class="testimonial-card-w border border-blue-100 rounded-2xl p-8 pt-6 relative shadow-[0_8px_30px_rgba(0,0,0,0.06)] hover:-translate-y-2 hover:shadow-[0_20px_40px_rgba(18,154,239,0.15)] transition-all duration-300" style="background-color: #f0f8ff;">
                        <div class="absolute top-6 right-6 text-[#129aef]/10 text-4xl"><i class="fas fa-quote-right"></i></div>
                        <div class="w-16 h-16 rounded-full -mt-[60px] mx-auto mb-4 border-4 border-white relative overflow-hidden shadow-md flex items-center justify-center" style="background-color: #1e9af0;">
                            @if($testimonial->image_path)
                                <img src="{{ Storage::url($testimonial->image_path) }}" alt="{{ $testimonial->name }}" class="w-full h-full object-cover bg-white">
                            @else
                                <span class="text-xl font-bold text-white">{{ substr($testimonial->name, 0, 1) }}</span>
                            @endif
                        </div>
                        <p class="text-[13px] text-slate-600 leading-relaxed mb-5 italic line-clamp-4 relative z-10">"{{ $testimonial->message }}"</p>
                        <div class="flex justify-center gap-1 text-accent-yellow text-[12px] mb-3 relative z-10">
                            @for($stars=0; $stars<$testimonial->rating; $stars++) <i class="fas fa-star"></i> @endfor
                            @for($stars=0; $stars<(5-$testimonial->rating); $stars++) <i class="far fa-star text-slate-300"></i> @endfor
                        </div>
                        <h4 class="text-slate-800 text-base font-extrabold mb-0.5 text-center relative z-10">{{ $testimonial->name }}</h4>
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider font-bold text-center relative z-10">{{ $testimonial->role }}</p>
                    </div>
                    @endforeach
                </div>
                @endfor
            </div>
        </div>
        @else
        <div class="text-center py-10 opacity-60 text-slate-800 relative z-10">
            <p>No testimonials available.</p>
        </div>
        @endif
    </section>

    <!-- Get In Touch Section (CTA Banner) -->
    <section class="py-12 px-6 lg:px-[5%] bg-slate-50" id="contact-section">
        <div class="flex flex-col lg:flex-row relative p-10 lg:p-14 text-white shadow-xl reveal group perspective-[1000px] min-h-[320px] overflow-hidden" style="background-color: #1e9af0; border-radius: 2.5rem;">
            <!-- Woven Isometric Background Pattern -->
            <div class="absolute inset-0 z-0 opacity-10 pointer-events-none mix-blend-overlay">
                <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <g id="cube-pattern" stroke="white" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Cube Outlines -->
                            <path d="M30,0 L60,17.32 L60,51.96 L30,69.28 L0,51.96 L0,17.32 Z" />
                            <path d="M0,17.32 L30,34.64 L60,17.32 M30,34.64 L30,69.28" />
                            <!-- Woven Stripes -->
                            <path d="M10,11.54 L40,28.86 M20,5.77 L50,23.09" />
                            <path d="M10,23.09 L10,57.73 M20,28.86 L20,63.5" />
                            <path d="M40,28.86 L40,63.5 M50,23.09 L50,57.73" />
                        </g>
                        <pattern id="woven-cubes" width="60" height="103.923" patternUnits="userSpaceOnUse" patternTransform="scale(1.2)">
                            <use href="#cube-pattern" x="0" y="0" />
                            <use href="#cube-pattern" x="-30" y="51.9615" />
                            <use href="#cube-pattern" x="30" y="51.9615" />
                            <use href="#cube-pattern" x="-30" y="-51.9615" />
                            <use href="#cube-pattern" x="30" y="-51.9615" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#woven-cubes)" />
                </svg>
            </div>

            <!-- Decorative Elements -->
            <div class="absolute top-12 opacity-80 hidden lg:block anim-float-h" style="left: 55%;">
                <svg width="60" height="15" viewBox="0 0 60 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2 7.5L10 2L18 7.5L26 2L34 7.5L42 2L50 7.5L58 2" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="absolute bottom-10 opacity-60 hidden lg:block anim-bg-waves" style="left: 55%; animation-duration: 8s;">
                <div class="grid grid-cols-4 gap-3">
                    @for($i=0; $i<12; $i++)
                        <div class="w-1.5 h-1.5 bg-white rounded-full"></div>
                    @endfor
                </div>
            </div>
            <div class="absolute top-1/2 right-[5%] opacity-40 hidden lg:block -translate-y-1/2 anim-float-h" style="animation-duration: 6s; animation-direction: reverse;">
                <div class="grid grid-cols-3 gap-3">
                    @for($i=0; $i<9; $i++)
                        <div class="w-1.5 h-1.5 bg-white rounded-full"></div>
                    @endfor
                </div>
            </div>

            <!-- Additional Decorative Patterns -->
            <div class="absolute top-[20%] right-[30%] opacity-40 hidden lg:block anim-bg-waves" style="animation-duration: 12s;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round">
                    <path d="M12 2v20M2 12h20"/>
                </svg>
            </div>
            <div class="absolute bottom-[15%] left-[45%] opacity-30 hidden lg:block anim-float-h" style="animation-duration: 9s;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round">
                    <path d="M12 2v20M2 12h20"/>
                </svg>
            </div>
            <div class="absolute bottom-[20%] left-[8%] w-[40px] h-[40px] border-[3px] border-white/30 rounded-full z-0 hidden lg:block anim-bg-waves" style="animation-duration: 7s;"></div>
            
            <div class="absolute -bottom-16 -right-16 w-80 h-80 border-[1px] border-white/20 rounded-full z-0 pointer-events-none hidden lg:block"></div>

            <!-- Content -->
            <div class="w-full lg:w-[55%] z-20 relative text-center lg:text-left my-auto mb-8 lg:mb-0">
                <h2 class="text-3xl lg:text-4xl font-bold mb-3 tracking-wide">Get In Touch With Us</h2>
                <p class="text-[14px] lg:text-sm leading-relaxed mb-6 opacity-90 max-w-xl mx-auto lg:mx-0 font-medium">Have any queries or want to follow up? Fill out the form and our team will get back to you shortly.</p>
                
                <div id="form-messages" class="mb-4">
                    @if(session('success'))
                        <div class="bg-green-500/20 border border-green-500/50 text-slate-800 px-4 py-3 rounded text-sm text-left">
                            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="bg-red-500/20 border border-red-500/50 text-slate-800 px-4 py-3 rounded text-sm text-left">
                            <ul class="list-disc pl-5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <form id="ajaxContactForm" action="{{ route('contact.store') }}" method="POST" class="text-left space-y-4 max-w-md mx-auto lg:mx-0">
                    @csrf
                    <div>
                        <input type="text" name="name" placeholder="Your Name" required class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 transition-colors">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <input type="email" name="email" placeholder="Email Address" class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 transition-colors">
                        <input type="text" name="phone" placeholder="Phone Number" required class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 transition-colors">
                    </div>
                    <div>
                        <textarea name="message" rows="3" placeholder="How can we help you?" required class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-blue-400 transition-colors"></textarea>
                    </div>
                    <button type="submit" id="submitBtn" class="text-slate-900 px-8 py-3 rounded-full font-bold text-sm hover:-translate-y-1 transition-all duration-300 shadow-lg hover:shadow-xl w-full md:w-auto flex justify-center items-center gap-2" style="background-color: #ffcc00;">
                        <span>Submit Query</span> <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>

            <!-- Absolute Image clipped to the box size -->
            <div class="absolute bottom-0 -right-4 lg:-right-8 z-30 hidden md:block transition-transform duration-700 ease-out transform group-hover:scale-105 origin-bottom pointer-events-none">
                <img src="{{ asset('images/pic.png') }}"
                    alt="Contact Support"
                    class="w-auto h-[400px] lg:h-[500px] object-contain object-bottom transition-all duration-700">
            </div>
        </div>
    </section>


    <!-- Certifications We Have Section -->
    <section class="py-16 px-6 lg:px-[5%] bg-slate-50 text-center border-t border-slate-200">
        <div class="mb-10 reveal">
            <h2 class="text-slate-800 text-2xl lg:text-3xl font-bold mb-2 tracking-wide uppercase">Certifications We
                Have</h2>
            <p class="text-slate-500 text-xs">Verified standards empowering educational careers worldwide.</p>
        </div>
        <style>
            @media (min-width: 768px) {
                .cert-step-1 { margin-top: 0px !important; }
                .cert-step-2 { margin-top: 40px !important; }
                .cert-step-3 { margin-top: 80px !important; }
                .cert-step-4 { margin-top: 40px !important; }
                .cert-step-5 { margin-top: 0px !important; }
            }
            .cert-card-hover {
                transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                border: 2px solid transparent;
            }
            .cert-card-hover:hover {
                transform: translateY(-12px);
                box-shadow: 0 20px 40px rgba(30, 154, 240, 0.15);
                border-color: #1e9af0;
            }
            .cert-card-hover img {
                transition: transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            }
            .cert-card-hover:hover img {
                transform: scale(1.15);
            }
            .cert-card-hover .badge-verified {
                transition: all 0.3s ease;
            }
            .cert-card-hover:hover .badge-verified {
                background-color: #1e9af0;
                color: white;
            }
        </style>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 lg:gap-6 items-start pb-20">
            <!-- Card 1 -->
            <div
                class="bg-white rounded-xl p-6 flex flex-col items-center shadow-md reveal reveal-delay-1 cert-step-1 cert-card-hover group">
                <div class="h-16 mb-4 flex items-center justify-center">
                    <img src="{{ asset('/certification/msme.jpg') }}" class="max-h-full max-w-full object-contain" alt="MSME">
                </div>
                <h3 class="font-bold text-sm mb-3 text-slate-800">MSME</h3>
                <div
                    class="bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[10px] font-semibold flex items-center gap-1 badge-verified">
                    <i class="fas fa-check-circle"></i> Verified
                </div>
            </div>
            <!-- Card 2 -->
            <div
                class="bg-white rounded-xl p-6 flex flex-col items-center shadow-md reveal reveal-delay-2 cert-step-2 cert-card-hover group">
                <div class="h-16 mb-4 flex items-center justify-center">
                    <img src="{{ asset('/certification/ncs.jpg') }}" class="max-h-full max-w-full object-contain" alt="NCS">
                </div>
                <h3 class="font-bold text-sm mb-3 text-slate-800">NCS</h3>
                <div
                    class="bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[10px] font-semibold flex items-center gap-1 badge-verified">
                    <i class="fas fa-check-circle"></i> Verified
                </div>
            </div>
            <!-- Card 3 -->
            <div
                class="bg-white rounded-xl p-6 flex flex-col items-center shadow-md reveal reveal-delay-3 cert-step-3 cert-card-hover group">
                <div class="h-16 mb-4 flex items-center justify-center">
                    <img src="{{ asset('/certification/iso.png') }}" class="max-h-full max-w-full object-contain" alt="ISO">
                </div>
                <h3 class="font-bold text-sm mb-3 text-slate-800">ISO</h3>
                <div
                    class="bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[10px] font-semibold flex items-center gap-1 badge-verified">
                    <i class="fas fa-check-circle"></i> Verified
                </div>
            </div>
            <!-- Card 4 -->
            <div
                class="bg-white rounded-xl p-6 flex flex-col items-center shadow-md reveal reveal-delay-4 cert-step-4 cert-card-hover group">
                <div class="h-16 mb-4 flex items-center justify-center">
                    <img src="{{ asset('/certification/iec.png') }}" class="max-h-full max-w-full object-contain" alt="IEC">
                </div>
                <h3 class="font-bold text-sm mb-3 text-slate-800">IEC</h3>
                <div
                    class="bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[10px] font-semibold flex items-center gap-1 badge-verified">
                    <i class="fas fa-check-circle"></i> Verified
                </div>
            </div>
            <!-- Card 5 -->
            <div
                class="bg-white rounded-xl p-6 flex flex-col items-center shadow-md reveal reveal-delay-1 cert-step-5 cert-card-hover group col-span-2 md:col-span-1 w-[calc(50%-0.5rem)] md:w-full mx-auto">
                <div class="h-16 mb-4 flex items-center justify-center">
                    <img src="{{ asset('/certification/startupindia.jpg') }}" class="max-h-full max-w-full object-contain" alt="START UP INDIA">
                </div>
                <h3 class="font-bold text-sm mb-3 text-slate-800">START UP INDIA</h3>
                <div
                    class="bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[10px] font-semibold flex items-center gap-1 badge-verified">
                    <i class="fas fa-check-circle"></i> Verified
                </div>
            </div>
        </div>
    </section>

    @include('partials.job-registration-popup')
    @include('partials.school-details-modal')

    @endsection

@push('scripts')
<script>
    document.getElementById('ajaxContactForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        let form = this;
        let submitBtn = document.getElementById('submitBtn');
        let originalBtnText = submitBtn.innerHTML;
        let msgContainer = document.getElementById('form-messages');
        let formData = new FormData(form);

        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        submitBtn.disabled = true;

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;

            if (data.success || data.message) {
                let msg = data.message || 'Thank you! Your message has been sent.';
                msgContainer.innerHTML = `<div class="bg-green-500/20 border border-green-500/50 text-slate-800 px-4 py-3 rounded text-sm text-left animate-fade-in"><i class="fas fa-check-circle mr-2"></i> ${msg}</div>`;
                form.reset();
                setTimeout(() => { msgContainer.innerHTML = ''; }, 5000);
            } else if (data.errors) {
                let errorsHtml = '<ul class="list-disc pl-5">';
                for(let key in data.errors) {
                    errorsHtml += `<li>${data.errors[key][0]}</li>`;
                }
                errorsHtml += '</ul>';
                msgContainer.innerHTML = `<div class="bg-red-500/20 border border-red-500/50 text-slate-800 px-4 py-3 rounded text-sm text-left animate-fade-in">${errorsHtml}</div>`;
            }
        })
        .catch(error => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            msgContainer.innerHTML = `<div class="bg-red-500/20 border border-red-500/50 text-slate-800 px-4 py-3 rounded text-sm text-left animate-fade-in"><i class="fas fa-exclamation-triangle mr-2"></i> Something went wrong. Please try again.</div>`;
            console.error('Error:', error);
        });
    });

    // Statistics Counter Animation
    document.addEventListener('DOMContentLoaded', () => {
        const counters = document.querySelectorAll('.stat-counter');
        const speed = 40; 

        const animateCounters = (entries, observer) => {
            entries.forEach(entry => {
                const counter = entry.target;
                if (entry.isIntersecting) {
                    if(counter.dataset.isAnimating === 'true') return;
                    counter.dataset.isAnimating = 'true';
                    counter.innerText = '0';
                    
                    const updateCount = () => {
                        if(counter.dataset.isAnimating !== 'true') return;
                        
                        const target = +counter.getAttribute('data-count');
                        const count = +(counter.innerText.replace(/,/g, '')) || 0;
                        const inc = target / speed;

                        if (count < target) {
                            const next = Math.ceil(count + inc);
                            counter.innerText = (next > target ? target : next).toLocaleString();
                            counter.timeoutId = setTimeout(updateCount, 40);
                        } else {
                            counter.innerText = target.toLocaleString();
                            counter.dataset.isAnimating = 'false';
                        }
                    };
                    updateCount();
                } else {
                    counter.dataset.isAnimating = 'false';
                    if(counter.timeoutId) clearTimeout(counter.timeoutId);
                    counter.innerText = '0';
                }
            });
        };

        const observer = new IntersectionObserver(animateCounters, {
            threshold: 0.1
        });

        counters.forEach(counter => {
            observer.observe(counter);
        });
    });
</script>
@endpush
