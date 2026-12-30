<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Vedanta Placement Agency</title>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        :root {
            /* Override Tailwind Theme Variables for Admin Light Mode */
            --theme-primary-bg: #f8fafc;
            --theme-secondary-bg: #f1f5f9;
            --theme-accent-blue: #3b82f6;
            --theme-accent-blue-hover: #3f76edff;
            --theme-accent-yellow: #f59e0b;
            --theme-text-dark: #64748b;
            /* Slate 500 */
            --theme-text-main: #0f172a;
            /* Slate 900 */
            --theme-card-bg: #ffffff;
            --theme-card-border: #e2e8f0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--theme-primary-bg);
            color: var(--theme-text-main);
        }

        .admin-sidebar {
            background: linear-gradient(180deg, #041346ff 0%, #2a62bbff 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-link {
            color: rgba(255, 255, 255, 0.6);
            transition: all 0.3s ease;
        }

        .sidebar-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }

        .sidebar-link.active {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
            border-left: 3px solid #3b82f6;
            font-weight: 600;
        }

        .admin-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--theme-card-border);
        }

        /* Smooth scrolling and transitions */
        html {
            scroll-behavior: smooth;
        }

        .transition-all {
            transition-property: all;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            transition-duration: 300ms;
        }

        /* Hide scrollbar for Chrome, Safari and Opera */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        /* Hide scrollbar for IE, Edge and Firefox */
        .no-scrollbar {
            -ms-overflow-style: none;
            /* IE and Edge */
            scrollbar-width: none;
            /* Firefox */
        }

        /* Table Styles */
        .admin-table th {
            background-color: #f8fafc;
            color: var(--theme-text-dark);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--theme-card-border);
        }

        .admin-table td {
            padding: 1rem 1.5rem;
            color: var(--theme-text-main);
            border-bottom: 1px solid var(--theme-card-border);
            font-size: 0.875rem;
        }

        .admin-table tr:hover td {
            background-color: #f1f5f9;
        }

        /* Mobile Sidebar Custom CSS */
        @media (max-width: 767px) {
            #admin-sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                transform: translateX(-100%);
                display: flex !important;
            }
            #admin-sidebar.sidebar-open {
                transform: translateX(0);
            }
        }
    </style>
</head>

<body class="antialiased overflow-x-hidden">

    <div class="flex h-screen overflow-hidden">

        <!-- Sidebar -->
        <aside id="admin-sidebar"
            class="admin-sidebar w-64 flex-shrink-0 flex flex-col transition-transform duration-300 z-30 shadow-2xl hidden md:flex">
            <!-- Brand -->
            <div
                class="h-[70px] flex items-center justify-center border-b border-white/5 px-6 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-full bg-accent-blue/10 blur-xl"></div>
                <img src="/images/logo.png" alt="Vedanta"
                    class="h-10 w-auto bg-white/90 backdrop-blur-sm rounded-lg p-1.5 shadow-lg relative z-10">
            </div>

            <!-- Navigation -->
            <div id="admin-sidebar-nav" class="flex-1 overflow-y-auto py-5 px-3 flex flex-col gap-1 no-scrollbar">
                <a href="{{ route('admin.dashboard') }}"
                    class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }} px-4 py-3 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-th-large w-5 text-center text-lg"></i> Dashboard
                </a>
                
                <a href="{{ route('admin.notifications.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }} px-4 py-3 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-bell w-5 text-center text-lg"></i> Notifications
                </a>

                <div class="text-[10px] uppercase font-bold tracking-widest text-white/30 mt-6 mb-2 px-4">Master Data
                </div>

                <a href="{{ route('admin.users.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-users w-5 text-center"></i> Users
                </a>

                <a href="{{ route('admin.categories.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-layer-group w-5 text-center"></i> Categories
                </a>
                <a href="{{ route('admin.subjects.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.subjects.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-book-open w-5 text-center"></i> Subjects
                </a>
                <a href="{{ route('admin.qualifications.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.qualifications.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-graduation-cap w-5 text-center"></i> Qualifications
                </a>
                <a href="{{ route('admin.states.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.states.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-map-marked-alt w-5 text-center"></i> States
                </a>
                <a href="{{ route('admin.cities.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.cities.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-city w-5 text-center"></i> Cities
                </a>

                <div class="text-[10px] uppercase font-bold tracking-widest text-white/30 mt-6 mb-2 px-4">Recruitment
                </div>

                <a href="{{ route('admin.jobs.index', ['status' => 'pending']) }}"
                    class="sidebar-link {{ request('status') === 'pending' ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-clipboard-check w-5 text-center"></i> Job Approvals
                    @php $pendingCount = \App\Models\JobPost::where('status', 'pending')->count(); @endphp
                    @if($pendingCount > 0)
                        <span
                            class="ml-auto bg-accent-yellow text-[#031b4e] text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $pendingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.jobs.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.jobs.*') && request('status') !== 'pending' ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-briefcase w-5 text-center"></i> Live Jobs
                </a>
                <a href="{{ route('admin.crm.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.crm.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-users-cog w-5 text-center"></i> Candidates CRM
                </a>
                <a href="{{ route('admin.follow-ups.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.follow-ups.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-calendar-check w-5 text-center"></i> Follow-ups
                    @php
                        $todayIst = \Carbon\Carbon::now('Asia/Kolkata')->toDateString();
                        $dueCandFuCount = \Illuminate\Support\Facades\Schema::hasTable('crm_follow_ups')
                            ? \App\Models\CrmFollowUp::where('status', 'open')->whereNotNull('follow_up_date')->whereDate('follow_up_date', '<=', $todayIst)->count()
                            : 0;
                        $dueLeadFuCount = \Illuminate\Support\Facades\Schema::hasTable('lead_follow_ups')
                            ? \App\Models\LeadFollowUp::whereNotNull('follow_up_date')
                                ->whereDate('follow_up_date', '<=', $todayIst)
                                ->whereHas('lead', fn ($lq) => $lq->where('status', '!=', 'closed'))
                                ->count()
                            : 0;
                        $totalDueFuCount = $dueCandFuCount + $dueLeadFuCount;
                    @endphp
                    @if($totalDueFuCount > 0)
                        <span class="ml-auto bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $totalDueFuCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.schools.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.schools.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-school w-5 text-center"></i> Schools CRM
                </a>
                <a href="{{ route('admin.access-requests.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.access-requests.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-user-shield w-5 text-center"></i> Access Requests
                    @php
                        $pendingAccessReqCount = \Illuminate\Support\Facades\Schema::hasTable('candidate_access_requests')
                            ? \App\Models\CandidateAccessRequest::where('status', 'pending')->count()
                            : 0;
                        $pendingJobAccessReqCount = \Illuminate\Support\Facades\Schema::hasTable('candidate_job_access_requests')
                            ? \App\Models\CandidateJobAccessRequest::where('status', 'pending')->count()
                            : 0;
                        $totalAccessReqPending = $pendingAccessReqCount + $pendingJobAccessReqCount;
                    @endphp
                    @if($totalAccessReqPending > 0)
                        <span class="ml-auto bg-amber-400 text-[#031b4e] text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $totalAccessReqPending }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.sharing-files.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.sharing-files.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-folder-open w-5 text-center"></i> School Sharing Files
                </a>
                <a href="{{ route('admin.standalone-agreements.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.standalone-agreements.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-paper-plane w-5 text-center"></i> Send Agreement
                </a>
                <a href="{{ route('admin.applications.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-file-signature w-5 text-center"></i> Job Applications
                </a>
                <a href="{{ route('admin.transactions.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-receipt w-5 text-center"></i> Transactions
                </a>
                <a href="{{ route('admin.anomalies.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.anomalies.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-amber-400">
                    <i class="fas fa-exclamation-triangle w-5 text-center"></i> Upgrade Anomalies
                </a>
                <a href="{{ route('admin.leads.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.leads.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-headset w-5 text-center"></i> Support Leads
                </a>

                <div class="text-[10px] uppercase font-bold tracking-widest text-white/30 mt-6 mb-2 px-4">CMS</div>

                <!-- <a href="{{ route('admin.services.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-concierge-bell w-5 text-center"></i> Services
                </a> -->
                <a href="{{ route('admin.testimonials.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.testimonials.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-star w-5 text-center"></i> Testimonials
                </a>
                <a href="{{ route('admin.clients.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.clients.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-building w-5 text-center"></i> Client Logos
                </a>
                <a href="{{ route('admin.announcements.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-bullhorn w-5 text-center"></i> Notice Banner
                </a>
                <a href="{{ route('admin.whatsapp-channel.edit') }}"
                    class="sidebar-link {{ request()->routeIs('admin.whatsapp-channel.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fab fa-whatsapp w-5 text-center"></i> WhatsApp Channel
                </a>

                <div class="text-[10px] uppercase font-bold tracking-widest text-white/30 mt-6 mb-2 px-4">Refer & Earn</div>

                <a href="{{ route('admin.referrals.dashboard') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.dashboard') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-emerald-400">
                    <i class="fas fa-chart-pie w-5 text-center"></i> Referral Dashboard
                </a>
                <a href="{{ route('admin.referrals.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.index') || request()->routeIs('admin.referrals.show') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-user-friends w-5 text-center"></i> All Referrals
                </a>
                <a href="{{ route('admin.referrals.leaderboard') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.leaderboard*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-amber-400">
                    <i class="fas fa-medal w-5 text-center"></i> Top Leaderboard
                </a>
                <a href="{{ route('admin.referrals.wallets') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.wallets*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-wallet w-5 text-center"></i> Candidate Wallets
                </a>
                <a href="{{ route('admin.referrals.transactions') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.transactions*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-receipt w-5 text-center"></i> Transactions Ledger
                </a>
                <a href="{{ route('admin.referrals.milestones') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.milestones*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-amber-400">
                    <i class="fas fa-trophy w-5 text-center"></i> Milestone Bonuses
                </a>
                <a href="{{ route('admin.referrals.fraud') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.fraud*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-rose-400">
                    <i class="fas fa-shield-alt w-5 text-center"></i> Fraud & Security
                </a>
                <a href="{{ route('admin.referrals.redemptions') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.redemptions*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-tags w-5 text-center"></i> Point Redemptions
                </a>
                <a href="{{ route('admin.referrals.settings') }}"
                    class="sidebar-link {{ request()->routeIs('admin.referrals.settings*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-gift w-5 text-center"></i> Reward Settings
                </a>

                <div class="text-[10px] uppercase font-bold tracking-widest text-white/30 mt-6 mb-2 px-4">Communication</div>
                
                <a href="{{ route('admin.bulk-email.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.bulk-email.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-yellow-400">
                    <i class="fas fa-paper-plane w-5 text-center"></i> Bulk Emailer
                </a>
                <a href="{{ route('admin.bulk-whatsapp.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.bulk-whatsapp.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm text-emerald-400">
                    <i class="fab fa-whatsapp w-5 text-center"></i> Bulk WhatsApp
                </a>
                <a href="{{ route('admin.whatsapp-settings.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.whatsapp-settings.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-sliders-h w-5 text-center text-emerald-400"></i> WhatsApp API & Logs
                </a>
                <a href="{{ route('admin.email-templates.index') }}"
                    class="sidebar-link {{ request()->routeIs('admin.email-templates.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-envelope-open-text w-5 text-center"></i> Email Templates
                </a>
                <a href="{{ route('admin.analytics-settings.edit') }}"
                    class="sidebar-link {{ request()->routeIs('admin.analytics-settings.*') ? 'active' : '' }} px-4 py-2.5 rounded-lg flex items-center gap-3 text-sm">
                    <i class="fas fa-chart-line w-5 text-center text-sky-400"></i> Google Analytics &amp; GTM
                </a>
            </div>

            <!-- User Section -->
            <div class="p-4 border-t border-white/5 bg-black/10">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full px-4 py-3 rounded-xl flex items-center gap-3 font-semibold text-sm text-red-400 bg-red-500/10 hover:bg-red-500/20 transition-all border border-red-500/20 shadow-lg">
                        <i class="fas fa-power-off w-5 text-center"></i> Sign Out
                    </button>
                </form>
            </div>
        </aside>

        <!-- Mobile Sidebar Overlay (Placeholder for future JS) -->
        <div id="mobile-overlay" class="fixed inset-0 bg-black/50 z-20 hidden md:hidden backdrop-blur-sm"></div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden relative">

            <!-- Header -->
            <header
                class="admin-header h-[70px] flex items-center justify-between px-4 sm:px-8 z-20 shadow-sm sticky top-0">
                <div class="flex items-center gap-4">
                    <button id="mobile-menu-btn"
                        class="text-text-dark hover:text-accent-blue md:hidden focus:outline-none transition-colors w-10 h-10 rounded-lg hover:bg-accent-blue/10 flex items-center justify-center">
                        <i class="fas fa-bars text-xl"></i>
                    </button>

                    {{-- Global Advanced Search Button --}}
                    {{-- 
                    <button type="button" onclick="document.getElementById('globalSearchModal').classList.remove('hidden')" 
                        class="hidden sm:flex items-center gap-2 bg-secondary-bg border border-card-border rounded-full px-4 py-2 hover:border-accent-blue transition-colors text-text-dark hover:text-accent-blue focus:outline-none">
                        <i class="fas fa-search text-sm"></i>
                        <span class="text-sm font-medium mr-2">Advanced Search...</span>
                        <div class="bg-card-border/50 text-[10px] px-2 py-0.5 rounded font-bold">/</div>
                    </button> 
                    --}}
                </div>

                <div class="flex items-center gap-3 sm:gap-5">
                    {{-- Notifications Dropdown --}}
                    @php
                        \Illuminate\Support\Facades\Cache::remember('crm_followup_reminder_tick', 60, function () {
                            \App\Models\CrmFollowUp::dispatchDueReminders();
                            return true;
                        });
                        $adminIds = \App\Models\User::where('role', 'admin')->pluck('id');
                        $adminNotifications = \Illuminate\Support\Facades\DB::table('notifications')
                            ->where('notifiable_type', 'App\Models\User')
                            ->whereIn('notifiable_id', $adminIds)
                            ->whereNull('read_at')
                            ->orderByDesc('created_at')
                            ->take(10)
                            ->get()
                            ->map(function($n) {
                                $n->data = json_decode($n->data);
                                return $n;
                            });
                        $unreadCount = $adminNotifications->count();
                    @endphp

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open"
                            class="relative w-10 h-10 rounded-full hover:bg-secondary-bg border border-transparent hover:border-card-border text-text-dark hover:text-accent-blue transition-all flex items-center justify-center focus:outline-none group">
                            <i class="fas fa-bell"></i>
                            @if($unreadCount > 0)
                                <span class="absolute top-1.5 right-1.5 w-4 h-4 bg-red-500 rounded-full text-white text-[9px] font-black flex items-center justify-center shadow-lg">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <!-- Dropdown Panel -->
                        <div x-show="open" x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 transform scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 transform scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                            class="absolute right-0 top-12 w-80 bg-white border border-gray-100 rounded-2xl shadow-2xl z-50 overflow-hidden"
                            style="display:none">

                            <!-- Header -->
                            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 bg-gray-50/50">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-bell text-accent-blue text-sm"></i>
                                    <span class="text-sm font-bold text-gray-800">Notifications</span>
                                    @if($unreadCount > 0)
                                        <span class="bg-red-100 text-red-600 text-[10px] font-black px-1.5 py-0.5 rounded-full">{{ $unreadCount }} new</span>
                                    @endif
                                </div>
                                @if($unreadCount > 0)
                                    <a href="{{ route('admin.notifications.mark-all-read') }}"
                                        class="text-[11px] text-accent-blue hover:underline font-semibold">Mark all read</a>
                                @endif
                            </div>

                            <!-- Notification List -->
                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-50">
                                @forelse($adminNotifications as $notif)
                                    @php
                                        $notifTargetUrl = \App\Http\Controllers\Admin\NotificationController::resolveTargetUrl($notif->data, $notif->type ?? null);
                                    @endphp
                                    <a href="{{ route('admin.notifications.mark-read', $notif->id) }}"
                                        class="flex items-start gap-3 px-4 py-3 hover:bg-blue-50/50 transition-colors group">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs flex-shrink-0 mt-0.5">
                                            @if(str_contains($notif->type, 'LeadFollowUp'))
                                                <i class="fas fa-user-clock"></i>
                                            @elseif(str_contains($notif->type, 'VerificationRequested'))
                                                <i class="fas fa-user-check text-cyan-600"></i>
                                            @elseif(str_contains($notif->type, 'CandidateFollowUpReminder'))
                                                <i class="fas fa-calendar-check text-amber-600"></i>
                                            @elseif(str_contains($notif->type, 'PaymentReceived'))
                                                <i class="fas fa-rupee-sign text-emerald-600"></i>
                                            @elseif(str_contains($notif->type, 'LateFee'))
                                                <i class="fas fa-exclamation-triangle text-orange-500"></i>
                                            @elseif(str_contains($notif->type, 'ProfileVerified'))
                                                <i class="fas fa-check-circle text-green-500"></i>
                                            @else
                                                <i class="fas fa-bell"></i>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold text-gray-800 leading-snug">{{ $notif->data->title ?? 'Notification' }}</p>
                                            <p class="text-xs text-gray-500 mt-0.5 leading-snug">{{ $notif->data->message ?? '' }}</p>
                                            <div class="flex items-center justify-between gap-2 mt-1">
                                                <p class="text-[10px] text-gray-400 font-medium">{{ \Carbon\Carbon::parse($notif->created_at)->diffForHumans() }}</p>
                                                @if($notifTargetUrl)
                                                    <span class="text-[10px] font-bold text-accent-blue group-hover:underline">Open Record &rarr;</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="w-2 h-2 bg-blue-500 rounded-full mt-2 flex-shrink-0"></div>
                                    </a>
                                @empty
                                    <div class="py-10 text-center">
                                        <div class="text-3xl text-gray-200 mb-2"><i class="fas fa-bell-slash"></i></div>
                                        <p class="text-sm text-gray-400 font-medium">All caught up!</p>
                                        <p class="text-xs text-gray-300 mt-1">No new notifications</p>
                                    </div>
                                @endforelse
                            </div>

                            <!-- Footer -->
                            @if($adminNotifications->isNotEmpty())
                                <div class="px-4 py-2.5 border-t border-gray-100 bg-gray-50/50">
                                    <a href="{{ route('admin.notifications.index') }}"
                                        class="text-xs font-bold text-accent-blue hover:underline flex items-center justify-center gap-1">
                                        View All Notifications <i class="fas fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Profile Dropdown --}}
                    <div class="relative pl-3 sm:pl-5 border-l border-card-border" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open"
                            class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition-opacity focus:outline-none">
                            <div class="hidden sm:block text-right">
                                <p class="text-sm font-bold text-text-main leading-none">{{ auth()->user()->name }}</p>
                                <p class="text-[10px] text-text-dark/50 mt-1 uppercase tracking-wider font-semibold">{{ ucfirst(auth()->user()->role) }}</p>
                            </div>
                            <div
                                class="h-10 w-10 rounded-xl bg-gradient-to-br from-accent-blue to-accent-blue/70 text-white flex items-center justify-center font-bold shadow-lg shadow-accent-blue/20">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        </button>

                        <div x-show="open" x-transition
                             class="absolute right-0 top-12 w-56 bg-white border border-gray-100 rounded-2xl shadow-2xl z-50 overflow-hidden py-1.5"
                             style="display:none">
                            <a href="{{ route('admin.account.password') }}"
                               class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-bold text-gray-700 hover:bg-blue-50 hover:text-blue-700">
                                <i class="fas fa-key text-blue-600 w-4 text-center"></i>
                                <span>Change My Password</span>
                            </a>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2.5 px-4 py-2.5 text-xs font-bold text-rose-600 hover:bg-rose-50 text-left cursor-pointer">
                                    <i class="fas fa-sign-out-alt w-4 text-center"></i>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Area -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-8 flex flex-col relative bg-secondary-bg/30">
                
                <div class="flex-1">
                    {{-- Breadcrumb/Title Area --}}
                    @hasSection('title')
                        <div class="mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div>
                                <h1 class="text-2xl sm:text-3xl font-bold text-text-main tracking-tight">
                                    @yield('title')
                                </h1>
                                @hasSection('subtitle')
                                    <p class="text-sm text-text-dark/50 mt-1">@yield('subtitle')</p>
                                @endif
                            </div>
                            @hasSection('actions')
                                <div class="flex items-center gap-3">
                                    @yield('actions')
                                </div>
                            @endif
                        </div>
                    @endif

                {{-- Alerts --}}
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                        class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 p-4 mb-6 rounded-2xl shadow-sm flex items-start justify-between gap-3 animate-[fadeIn_0.3s_ease-out]">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-check-circle mt-0.5 text-lg text-emerald-500"></i>
                            <div>
                                <p class="font-bold text-sm text-emerald-700 dark:text-emerald-300">Success</p>
                                <p class="font-medium text-sm text-emerald-600 dark:text-emerald-400">{{ session('success') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700 text-sm p-1">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                        class="bg-red-500/10 border border-red-500/30 text-red-600 dark:text-red-400 p-4 mb-6 rounded-2xl shadow-sm flex items-start justify-between gap-3 animate-[fadeIn_0.3s_ease-out]">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-exclamation-circle mt-0.5 text-lg text-red-500"></i>
                            <div>
                                <p class="font-bold text-sm text-red-700 dark:text-red-300">Error</p>
                                <p class="font-medium text-sm text-red-600 dark:text-red-400">{{ session('error') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="show = false" class="text-red-500 hover:text-red-700 text-sm p-1">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    <div x-data="{ show: true }" x-show="show" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                        class="bg-red-500/10 border border-red-500/30 p-4 mb-6 rounded-2xl shadow-sm flex items-start justify-between gap-3 animate-[fadeIn_0.3s_ease-out]">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-exclamation-triangle mt-0.5 text-lg text-red-500"></i>
                            <div>
                                <p class="font-bold text-sm text-red-700 dark:text-red-300 mb-1">Please fix the following issues:</p>
                                <ul class="list-disc list-inside text-xs space-y-1 text-red-600 dark:text-red-400 font-medium">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <button type="button" @click="show = false" class="text-red-500 hover:text-red-700 text-sm p-1">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif

                {{-- Content Injection --}}
                @yield('content')
                </div>

                {{-- Enhanced Footer --}}
                <footer class="mt-auto pt-6 pb-2">
                    <div class="bg-card-bg rounded-2xl border border-card-border p-5 flex flex-col md:flex-row items-center justify-between gap-4 shadow-sm relative overflow-hidden">
                        <!-- Decorative background element -->
                        <div class="absolute -right-10 -top-10 w-32 h-32 bg-accent-blue/5 rounded-full blur-2xl pointer-events-none"></div>
                        
                        <div class="flex flex-col md:flex-row items-center gap-4 text-center md:text-left z-10">
                            <div class="w-10 h-10 rounded-xl bg-accent-blue/10 flex items-center justify-center text-accent-blue shadow-inner border border-accent-blue/20">
                                <i class="fas fa-shield-alt text-lg"></i>
                            </div>
                            <div>
                                <p class="text-text-main font-bold text-sm tracking-tight">&copy; {{ date('Y') }} Vedanta Placement Agency.</p>
                                <p class="text-text-dark/60 text-xs font-medium mt-0.5">All rights reserved. Designed with <i class="fas fa-heart text-red-500 mx-0.5"></i> for excellence.</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-6 z-10">
                            <div class="text-right hidden sm:block">
                                <p class="text-[10px] font-bold text-text-dark/50 uppercase tracking-widest mb-0.5">System Status</p>
                                <div class="flex items-center gap-1.5 justify-end">
                                    <span class="w-2 h-2 rounded-full bg-green-500 shadow-[0_0_8px_rgba(34,197,94,0.5)] animate-pulse"></span>
                                    <span class="text-xs font-semibold text-text-main">All Systems Operational</span>
                                </div>
                            </div>
                            <div class="h-8 w-px bg-card-border hidden sm:block"></div>
                            <div class="bg-secondary-bg border border-card-border px-3 py-1.5 rounded-lg">
                                <span class="text-xs font-bold text-accent-blue tracking-wider">Admin Portal <span class="text-text-dark/60">v2.0</span></span>
                            </div>
                        </div>
                    </div>
                </footer>
            </main>
        </div>
    </div>

    {{-- Global Advanced Search Modal --}}
    <div id="globalSearchModal" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="document.getElementById('globalSearchModal').classList.add('hidden')"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[90%] max-w-3xl bg-card-bg rounded-2xl shadow-2xl overflow-hidden animate-[fadeIn_0.3s_ease-out]">
            <div class="p-6 border-b border-card-border flex justify-between items-center">
                <h3 class="text-xl font-bold text-text-main">Advanced Candidate Search</h3>
                <button type="button" onclick="document.getElementById('globalSearchModal').classList.add('hidden')" class="text-text-dark hover:text-red-500 transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            @php
                $searchSubjects = \App\Models\Subject::orderBy('name')->get();
                $searchQuals = \App\Models\Qualification::orderBy('name')->get();
                $searchStates = \App\Models\State::orderBy('name')->get();
            @endphp
            
            <form action="{{ route('admin.crm.index') }}" method="GET" class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-text-dark mb-1">Subject</label>
                        <select name="subject_id" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any Subject</option>
                            @foreach($searchSubjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-text-dark mb-1">Qualification</label>
                        <select name="qualification_id" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any Qualification</option>
                            @foreach($searchQuals as $qual)
                                <option value="{{ $qual->id }}">{{ $qual->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-dark mb-1">State</label>
                        <select name="state_id" id="global_search_state_id" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any State</option>
                            @foreach($searchStates as $state)
                                <option value="{{ $state->id }}">{{ $state->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-dark mb-1">City</label>
                        <select name="city_id" id="global_search_city_id" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any City</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-xs font-semibold text-text-dark mb-1">Experience (Min Years)</label>
                        <select name="experience" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any Experience</option>
                            <option value="1">1+ Years</option>
                            <option value="3">3+ Years</option>
                            <option value="5">5+ Years</option>
                            <option value="10">10+ Years</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-xs font-semibold text-text-dark mb-1">Gender</label>
                        <select name="gender" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-dark mb-1">English Fluency</label>
                        <select name="english_fluency" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any</option>
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="fluent">Fluent</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-dark mb-1">Availability</label>
                        <select name="availability" class="w-full bg-secondary-bg border border-card-border rounded-lg px-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                            <option value="">Any</option>
                            <option value="immediate">Immediate</option>
                            <option value="1_month">1 Month</option>
                            <option value="2_months">2 Months</option>
                        </select>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-text-dark mb-1">Salary (Expected/Current)</label>
                        <div class="relative">
                            <i class="fas fa-rupee-sign absolute left-3 top-2.5 text-text-dark/40 text-sm"></i>
                            <input type="text" name="salary" placeholder="e.g. 15000" class="w-full bg-secondary-bg border border-card-border rounded-lg pl-8 pr-3 py-2 text-sm text-text-main focus:border-accent-blue focus:outline-none">
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="document.getElementById('globalSearchModal').classList.add('hidden')" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-text-main bg-secondary-bg hover:bg-card-border transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-accent-blue hover:bg-accent-blue-hover transition-colors shadow-glow-blue flex items-center gap-2">
                        <i class="fas fa-search"></i> Search Candidates
                    </button>
                </div>
            </form>
        </div>
    </div>

    @stack('scripts')
    
    <script>
        const globalStateSelect = document.getElementById('global_search_state_id');
        if (globalStateSelect) {
            globalStateSelect.addEventListener('change', function() {
                let stateId = this.value;
                let citySelect = document.getElementById('global_search_city_id');
                citySelect.innerHTML = '<option value="">Loading...</option>';
                
                if(stateId) {
                    fetch(`/api/states/${stateId}/cities`)
                        .then(response => response.json())
                        .then(data => {
                            citySelect.innerHTML = '<option value="">Any City</option>';
                            data.forEach(city => {
                                citySelect.innerHTML += `<option value="${city.id}">${city.name}</option>`;
                            });
                        })
                        .catch(error => {
                            console.error('Error fetching cities:', error);
                            citySelect.innerHTML = '<option value="">Any City</option>';
                        });
                } else {
                    citySelect.innerHTML = '<option value="">Any City</option>';
                }
            });
        }

        // Mobile Sidebar Toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const adminSidebar = document.getElementById('admin-sidebar');
        const mobileOverlay = document.getElementById('mobile-overlay');

        if (mobileMenuBtn && adminSidebar && mobileOverlay) {
            function toggleSidebar() {
                adminSidebar.classList.toggle('sidebar-open');
                mobileOverlay.classList.toggle('hidden');
            }

            mobileMenuBtn.addEventListener('click', toggleSidebar);
            mobileOverlay.addEventListener('click', toggleSidebar);
        }

        // Preserve and restore Admin Sidebar scroll position across navigation
        (function() {
            const sidebarNav = document.getElementById('admin-sidebar-nav');
            if (!sidebarNav) return;

            // 1. Restore saved scroll position from sessionStorage
            const savedScroll = sessionStorage.getItem('admin_sidebar_scroll_pos');
            if (savedScroll !== null) {
                sidebarNav.scrollTop = parseInt(savedScroll, 10);
            }

            // 2. Ensure active sidebar link is scrolled into visible view
            const activeLink = sidebarNav.querySelector('.sidebar-link.active');
            if (activeLink) {
                const navRect = sidebarNav.getBoundingClientRect();
                const linkRect = activeLink.getBoundingClientRect();
                if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
                    activeLink.scrollIntoView({ block: 'center', behavior: 'instant' });
                }
            }

            // 3. Save scroll position on scroll and on link click
            sidebarNav.addEventListener('scroll', function() {
                sessionStorage.setItem('admin_sidebar_scroll_pos', sidebarNav.scrollTop);
            });

            sidebarNav.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function() {
                    sessionStorage.setItem('admin_sidebar_scroll_pos', sidebarNav.scrollTop);
                });
            });
        })();
    </script>
</body>

</html>