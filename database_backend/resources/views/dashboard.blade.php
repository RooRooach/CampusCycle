<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>CampusCycle — MSU-IIT Smart Bicycle Parking & Safety Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        code, .font-mono { font-family: 'JetBrains Mono', ui-monospace, monospace; }
        #campusMap { height: 440px; width: 100%; border-radius: 0.75rem; z-index: 1; background: #e2e8f0; }
    </style>
</head>
<body class="bg-[#F4F6F9] text-slate-800 min-h-screen flex flex-col">

    <!-- ==================== LOGIN / SIGN-UP SCREEN ==================== -->
    <section id="login-screen" class="min-h-screen bg-[#152A4A] flex flex-col justify-center items-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#1B365D] via-[#DD631B] to-[#1B365D]"></div>
            <div class="p-6 sm:p-7 space-y-4">
                <!-- Logo + Title -->
                <div class="flex flex-col items-center text-center">
                    <div class="bg-slate-50 px-3 py-2 rounded-xl border border-slate-200 shadow-sm mb-2.5">
                        <svg class="w-14 h-9" viewBox="0 0 116 74" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="CampusCycle Logo">
                            <path d="M 46.8 39.2 A 19 19 0 1 0 46.8 56.8" stroke="#1B365D" stroke-width="6.5" stroke-linecap="butt"/>
                            <circle cx="29" cy="48" r="3.4" fill="#1B365D"/>
                            <path d="M 103.8 39.2 A 19 19 0 1 0 103.8 56.8" stroke="#DD631B" stroke-width="6.5" stroke-linecap="butt"/>
                            <circle cx="86" cy="48" r="3.4" fill="#1B365D"/>
                            <path d="M 29 48 L 54 49 L 65 21 L 45 27 Z" stroke="#1B365D" stroke-width="3.6" stroke-linejoin="round" stroke-linecap="round"/>
                            <path d="M 54 49 L 43 21" stroke="#1B365D" stroke-width="3.6" stroke-linecap="round"/>
                            <path d="M 38.5 22.5 L 46.5 19" stroke="#1B365D" stroke-width="4" stroke-linecap="round"/>
                            <path d="M 62 15 L 86 48" stroke="#1B365D" stroke-width="3.6" stroke-linecap="round"/>
                            <path d="M 58 17 L 67 13" stroke="#1B365D" stroke-width="4" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight uppercase">
                        <span class="text-[#1B365D]">CAMPUS</span><span class="text-[#DD631B]">CYCLE</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">MSU-IIT Smart Bicycle Parking &amp; Anti-Theft Monitor</p>
                </div>

                <!-- Sign In / Sign Up Switch -->
                <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl">
                    <button type="button" id="auth-tab-signin" onclick="setAuthMode(false)" class="py-2 rounded-lg text-xs font-bold bg-[#1B365D] text-white shadow-sm transition">
                        Sign In
                    </button>
                    <button type="button" id="auth-tab-signup" onclick="setAuthMode(true)" class="py-2 rounded-lg text-xs font-bold text-[#1B365D] hover:bg-white/60 transition">
                        Sign Up (New Cyclist)
                    </button>
                </div>

                <!-- Quick Demo Role Fill (Sign In only) -->
                <div id="quick-role-box">
                    <p class="text-[11px] font-bold text-slate-500 mb-1.5">Quick Select Demo Role:</p>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="fillDemoRole('2023-0001')" class="py-1.5 px-2 rounded-lg text-xs font-bold bg-slate-100 hover:bg-[#DD631B] hover:text-white text-[#1B365D] transition">
                            Cyclist
                        </button>
                        <button type="button" onclick="fillDemoRole('ADMIN-001')" class="py-1.5 px-2 rounded-lg text-xs font-bold bg-slate-100 hover:bg-[#DD631B] hover:text-white text-[#1B365D] transition">
                            Admin
                        </button>
                        <button type="button" onclick="fillDemoRole('SEC-001')" class="py-1.5 px-2 rounded-lg text-xs font-bold bg-slate-100 hover:bg-[#DD631B] hover:text-white text-[#1B365D] transition">
                            Security
                        </button>
                    </div>
                </div>

                <div id="login-error" class="hidden p-3 rounded-xl text-xs font-semibold bg-red-50 text-red-700 border border-red-200"></div>

                <form onsubmit="submitAuth(event)" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">MSU-IIT School / Staff ID</label>
                        <input type="text" id="login-school-id" value="2023-0001" placeholder="e.g. 2023-0001 or ADMIN-001" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                    </div>

                    <div id="signup-fields" class="hidden space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                            <input type="text" id="login-name" placeholder="e.g. Juan Dela Cruz" class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">MSU-IIT Email</label>
                            <input type="email" id="login-email" placeholder="e.g. juan.delacruz@g.msuiit.edu.ph" class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">RFID Tag UID</label>
                            <input type="text" id="login-rfid" placeholder="e.g. AA:BB:CC:DD" class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Bike Model</label>
                                <input type="text" id="login-model" placeholder="Giant ATX" class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Color</label>
                                <input type="text" id="login-color" placeholder="Blue" class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Password</label>
                        <input type="password" id="login-password" value="password123" placeholder="password123" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                    </div>

                    <button type="submit" id="login-submit-btn" class="w-full bg-[#1B365D] hover:bg-[#142947] text-white font-bold py-2.5 rounded-xl text-sm shadow transition">
                        Sign In to Dashboard
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- ==================== MAIN DASHBOARD SHELL ==================== -->
    <div id="app-shell" class="hidden min-h-screen flex flex-col">
        <!-- Brand Navy-to-Burnt-Orange Top Accent Strip -->
        <div class="h-1.5 w-full bg-gradient-to-r from-[#1B365D] via-[#DD631B] to-[#1B365D]"></div>

        <!-- Navbar -->
        <header class="bg-[#152A4A] text-white shadow-lg border-b border-[#24426E] sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
                <!-- Custom CC-Bicycle Brand Logo -->
                <div class="flex items-center gap-3.5">
                    <div class="bg-white px-2.5 py-1.5 rounded-xl shadow-md border border-slate-200 flex items-center justify-center shrink-0">
                        <svg class="w-12 h-8" viewBox="0 0 116 74" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="CampusCycle Logo">
                            <path d="M 46.8 39.2 A 19 19 0 1 0 46.8 56.8" stroke="#1B365D" stroke-width="6.5" stroke-linecap="butt"/>
                            <circle cx="29" cy="48" r="3.4" fill="#1B365D"/>
                            <path d="M 103.8 39.2 A 19 19 0 1 0 103.8 56.8" stroke="#DD631B" stroke-width="6.5" stroke-linecap="butt"/>
                            <circle cx="86" cy="48" r="3.4" fill="#1B365D"/>
                            <path d="M 29 48 L 54 49 L 65 21 L 45 27 Z" stroke="#1B365D" stroke-width="3.6" stroke-linejoin="round" stroke-linecap="round"/>
                            <path d="M 54 49 L 43 21" stroke="#1B365D" stroke-width="3.6" stroke-linecap="round"/>
                            <path d="M 38.5 22.5 L 46.5 19" stroke="#1B365D" stroke-width="4" stroke-linecap="round"/>
                            <path d="M 62 15 L 86 48" stroke="#1B365D" stroke-width="3.6" stroke-linecap="round"/>
                            <path d="M 58 17 L 67 13" stroke="#1B365D" stroke-width="4" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-extrabold tracking-tight uppercase">
                                <span class="text-white">CAMPUS</span><span class="text-[#F07A2E]">CYCLE</span>
                            </h1>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold tracking-wider uppercase bg-[#DD631B]/20 text-[#FFA266] border border-[#DD631B]/50">
                                MSU-IIT
                            </span>
                            <span id="user-role-badge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wider uppercase bg-emerald-600 text-white">
                                CYCLIST
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-0.5">
                            Signed in as <span id="user-id-label" class="font-semibold text-white">2023-0001</span> &bull; Embedded IoT Monitoring
                        </p>
                    </div>
                </div>

                <!-- Live Sync + Tabs + Logout -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 text-xs font-medium bg-[#1E3A63] text-slate-100 px-3 py-1.5 rounded-full border border-[#31558B]">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
                        </span>
                        Live Sync (2s)
                    </span>

                    <nav class="flex gap-1 bg-[#0F203A] p-1 rounded-xl border border-[#2B4B7C] text-sm">
                        <button onclick="switchTab('map')" id="tab-btn-map" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#DD631B] text-white font-semibold shadow-sm transition">
                            Campus Map
                        </button>
                        <button onclick="switchTab('registry')" id="tab-btn-registry" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-[#1E3A63] font-medium transition">
                            Digital Registry
                        </button>
                        <button onclick="switchTab('logs')" id="tab-btn-logs" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-[#1E3A63] font-medium transition">
                            Admin Reports &amp; Logs
                        </button>
                    </nav>

                    <button onclick="logoutUser()" class="px-3 py-1.5 rounded-xl bg-[#0F203A] hover:bg-red-600/80 text-xs font-bold text-slate-200 hover:text-white border border-[#2B4B7C] transition">
                        Logout
                    </button>
                </div>
            </div>
        </header>

        <main class="max-w-7xl w-full mx-auto px-4 py-6 space-y-6 flex-1">

            <!-- Live Security Alert Banner -->
            <div id="alert-banner" class="hidden bg-gradient-to-r from-red-700 via-red-600 to-rose-600 text-white rounded-2xl p-4 shadow-xl shadow-red-600/20 border border-red-400/40 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center shrink-0 animate-pulse">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-extrabold text-base tracking-tight">SECURITY ALERT: Unauthorized Bicycle Movement Detected!</p>
                        <p id="alert-banner-details" class="text-sm text-red-100 mt-0.5 font-medium"></p>
                    </div>
                </div>
                <button id="alert-resolve-btn" onclick="resolveActiveAlert()" class="inline-flex items-center gap-1.5 bg-white text-red-700 hover:bg-red-50 font-bold text-sm px-4 py-2.5 rounded-xl shadow transition">
                    Resolve Alert
                </button>
                <span id="alert-cyclist-note" class="hidden text-xs font-semibold bg-white/15 px-3 py-1.5 rounded-lg">
                    Campus Security Notified
                </span>
            </div>

            <!-- TAB 1: LIVE CAMPUS MAP & RACK MONITOR -->
            <section id="tab-map" class="space-y-6">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 border-t-4 border-t-[#1B365D] hover:shadow-md transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-[#1B365D] font-bold">Total Slots</p>
                            <p id="kpi-total" class="text-3xl font-extrabold text-[#1B365D] mt-1">-</p>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#1B365D]/10 text-[#1B365D] flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 border-t-4 border-t-emerald-500 hover:shadow-md transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-emerald-700 font-bold">Vacant</p>
                            <p id="kpi-vacant" class="text-3xl font-extrabold text-emerald-600 mt-1">-</p>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 border-t-4 border-t-[#DD631B] hover:shadow-md transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-[#B84F12] font-bold">Occupied (Armed)</p>
                            <p id="kpi-occupied" class="text-3xl font-extrabold text-[#DD631B] mt-1">-</p>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#DD631B]/10 text-[#DD631B] flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 border-t-4 border-t-red-600 hover:shadow-md transition flex items-center justify-between">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-red-700 font-bold">Active Alerts</p>
                            <p id="kpi-alert" class="text-3xl font-extrabold text-red-600 mt-1">-</p>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3.5">
                            <div>
                                <h2 class="font-bold text-[#1B365D] text-base">MSU-IIT Live Rack Availability Map</h2>
                                <p class="text-xs text-slate-500">Iligan City Campus &bull; Click any marker or rack card for details</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Vacant
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-orange-50 text-[#B84F12] border border-orange-200">
                                    <span class="w-2 h-2 rounded-full bg-[#DD631B]"></span> Occupied
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-red-50 text-red-700 border border-red-200">
                                    <span class="w-2 h-2 rounded-full bg-red-600"></span> Alert
                                </span>
                                <button onclick="recenterMap()" class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-[#1B365D]/10 hover:bg-[#1B365D]/20 text-[#1B365D] border border-[#1B365D]/20 transition">
                                    Recenter
                                </button>
                            </div>
                        </div>
                        <div class="rounded-xl overflow-hidden border border-slate-200">
                            <div id="campusMap"></div>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col">
                        <div class="flex items-center justify-between mb-3.5">
                            <div>
                                <h2 class="font-bold text-[#1B365D] text-base">Rack Slot Status</h2>
                                <p class="text-xs text-slate-500">Real-time node telemetry</p>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-[#1B365D]/10 text-[#1B365D]">3 Nodes</span>
                        </div>
                        <div id="slot-cards" class="space-y-3 overflow-y-auto">
                            <p class="text-sm text-slate-400">Loading slots...</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 2: DIGITAL REGISTRY & ADMIN BICYCLE CRUD -->
            <section id="tab-registry" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80">
                    <h2 id="registry-form-title" class="font-bold text-[#1B365D] text-base mb-1">Digital Registry Onboarding</h2>
                    <p class="text-xs text-slate-500 mb-4">Pair an MSU-IIT School ID with a bicycle RFID tag.</p>

                    <div class="mb-4 p-3.5 rounded-xl bg-gradient-to-r from-[#1B365D]/5 to-orange-50/70 border border-[#1B365D]/15 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-[#1B365D]">ESP32 Tap-to-Register</p>
                            <p id="tap-scan-status" class="text-xs text-slate-600">Tap any card on empty RACK-A1 to auto-fill UID</p>
                        </div>
                        <span class="w-2.5 h-2.5 rounded-full bg-[#DD631B] animate-ping shrink-0"></span>
                    </div>

                    <div id="reg-feedback" class="hidden mb-4 p-3 rounded-xl text-sm font-medium"></div>

                    <form id="registry-form" onsubmit="submitRegistry(event)" class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">MSU-IIT School ID</label>
                            <input type="text" id="reg-school-id" placeholder="e.g. 2024-0123" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                            <input type="text" id="reg-name" placeholder="e.g. Juan Dela Cruz" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">MSU-IIT Email</label>
                            <input type="email" id="reg-email" placeholder="e.g. juan.delacruz@g.msuiit.edu.ph" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">RFID Tag UID <span class="text-[#DD631B] font-semibold">(Auto-fills on tap)</span></label>
                            <input type="text" id="reg-rfid" placeholder="Tap card on ESP32 or type UID" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm uppercase font-mono focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Bike Model</label>
                                <input type="text" id="reg-model" placeholder="Giant ATX" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Color</label>
                                <input type="text" id="reg-color" placeholder="Blue" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#DD631B]">
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-[#1B365D] hover:bg-[#142947] text-white font-bold py-2.5 rounded-xl text-sm shadow-sm transition">
                            Register Cyclist &amp; Bicycle
                        </button>
                    </form>
                </div>

                <!-- Registered Bicycles CRUD Table -->
                <div class="lg:col-span-2 bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 id="registry-table-title" class="font-bold text-[#1B365D] text-base">Admin Registry Management (CRUD)</h2>
                            <p class="text-xs text-slate-500">Verified MSU-IIT cyclists and RFID-tagged bicycles</p>
                        </div>
                        <button onclick="fetchBicycles()" class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-[#1B365D]/10 hover:bg-[#1B365D]/20 text-[#1B365D] border border-[#1B365D]/20 transition">
                            Refresh
                        </button>
                    </div>
                    <table class="w-full text-sm text-left">
                        <thead class="text-[11px] uppercase tracking-wider bg-slate-50 text-slate-500 border-y border-slate-200">
                            <tr>
                                <th class="py-3 px-3">School ID</th>
                                <th class="py-3 px-3">Owner</th>
                                <th class="py-3 px-3">RFID UID</th>
                                <th class="py-3 px-3">Bicycle</th>
                                <th id="registry-actions-col" class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="bicycles-tbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </section>

            <!-- TAB 3: ADMIN STATUS REPORTS & LOGS -->
            <section id="tab-logs" class="hidden space-y-6">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 flex flex-wrap items-center justify-between gap-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 flex-1">
                        <div class="p-3 rounded-xl bg-orange-50/70 border border-orange-200/70">
                            <p class="text-[11px] uppercase tracking-wider text-[#B84F12] font-bold">Utilization Rate</p>
                            <p id="rep-utilization" class="text-2xl font-extrabold text-[#DD631B] mt-0.5">0%</p>
                        </div>
                        <div class="p-3 rounded-xl bg-[#1B365D]/5 border border-[#1B365D]/15">
                            <p class="text-[11px] uppercase tracking-wider text-[#1B365D] font-bold">Registered Bikes</p>
                            <p id="rep-bikes" class="text-2xl font-extrabold text-[#1B365D] mt-0.5">0</p>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/70">
                            <p class="text-[11px] uppercase tracking-wider text-emerald-700 font-bold">Logged Trips</p>
                            <p id="rep-trips" class="text-2xl font-extrabold text-emerald-600 mt-0.5">0</p>
                        </div>
                        <div class="p-3 rounded-xl bg-red-50/70 border border-red-200/70">
                            <p class="text-[11px] uppercase tracking-wider text-red-700 font-bold">Total Alerts</p>
                            <p id="rep-alerts" class="text-2xl font-extrabold text-red-600 mt-0.5">0</p>
                        </div>
                    </div>
                    <button onclick="exportCsvReport()" class="bg-[#1B365D] hover:bg-[#142947] text-white text-sm font-semibold px-4 py-3 rounded-xl shadow transition">
                        Export CSV Status Report
                    </button>
                </div>

                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
                    <h2 class="font-bold text-[#1B365D] text-base mb-3">Recent Parking Activity Logs</h2>
                    <table class="w-full text-sm text-left">
                        <thead class="text-[11px] uppercase tracking-wider bg-slate-50 text-slate-500 border-y border-slate-200">
                            <tr>
                                <th class="py-3 px-3">Slot</th>
                                <th class="py-3 px-3">Cyclist</th>
                                <th class="py-3 px-3">RFID UID</th>
                                <th class="py-3 px-3">Time In</th>
                                <th class="py-3 px-3">Time Out</th>
                                <th class="py-3 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody id="logs-tbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>

                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
                    <h2 class="font-bold text-[#1B365D] text-base mb-3">Security Alert Logs</h2>
                    <table class="w-full text-sm text-left">
                        <thead class="text-[11px] uppercase tracking-wider bg-slate-50 text-slate-500 border-y border-slate-200">
                            <tr>
                                <th class="py-3 px-3">Slot</th>
                                <th class="py-3 px-3">Type</th>
                                <th class="py-3 px-3">Owner / Bike</th>
                                <th class="py-3 px-3">Detected At</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="alerts-tbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 bg-white py-4 mt-8">
            <div class="max-w-7xl mx-auto px-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <p><strong class="text-[#1B365D]">CAMPUS</strong><strong class="text-[#DD631B]">CYCLE</strong> &bull; MSU-IIT Smart Bicycle Parking &amp; Anti-Theft Monitor</p>
                <p>ESP32 + MFRC522 RFID + IR Sensor &bull; Laravel 13 Live Telemetry</p>
            </div>
        </footer>
    </div>

    <!-- Edit Bicycle Modal -->
    <div id="edit-modal" class="hidden fixed inset-0 bg-[#0F203A]/60 backdrop-blur-sm flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-[#1B365D] text-base">Edit Registered Bicycle</h3>
                <button onclick="closeEditModal()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>
            <div id="edit-feedback" class="hidden p-2.5 rounded-xl text-xs"></div>
            <form onsubmit="submitEditBicycle(event)" class="space-y-3.5">
                <input type="hidden" id="edit-id">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">RFID Tag UID</label>
                    <input type="text" id="edit-rfid" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Bike Model</label>
                    <input type="text" id="edit-model" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Color</label>
                    <input type="text" id="edit-color" required class="w-full bg-slate-50 focus:bg-white border border-slate-300 rounded-xl px-3.5 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-sm font-medium rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm rounded-xl bg-[#DD631B] hover:bg-[#c25414] text-white font-bold shadow-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const RACK_COORDS = {
            'RACK-A1': { coords: [8.24140, 124.24470], label: 'CCS / ICT Building Rack A' },
            'RACK-A2': { coords: [8.24158, 124.24392], label: 'COE Bike Parking Rack' },
            'RACK-B1': { coords: [8.24078, 124.24324], label: 'CEBA / CASS Walkway Rack' }
        };

        let isSignUpMode = false;
        let currentUser = null;
        let activeUnresolvedAlertId = null;
        let lastSeenScanTime = null;
        let cachedBicycles = [];
        let cachedLogs = [];
        let cachedAlerts = [];
        const markers = {};

        // Tile layers with automatic fallback so OSM blocks never break the map
        const osmDeLayer = L.tileLayer('https://tile.openstreetmap.de/{z}/{x}/{y}.png', {
            maxZoom: 20, maxNativeZoom: 19, attribution: '&copy; OpenStreetMap contributors'
        });
        const voyagerLayer = L.tileLayer('https://a.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png', {
            maxZoom: 20, maxNativeZoom: 19, attribution: '&copy; CARTO &copy; OpenStreetMap'
        });
        const esriStreetLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 20, maxNativeZoom: 18, attribution: 'Tiles &copy; Esri'
        });
        const esriSatelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 20, maxNativeZoom: 18, attribution: 'Tiles &copy; Esri'
        });

        const map = L.map('campusMap', {
            center: [8.24115, 124.24395],
            zoom: 18,
            layers: [osmDeLayer]
        });

        L.control.layers({
            'Campus Map (OSM)': osmDeLayer,
            'Clean Street (Voyager)': voyagerLayer,
            'Street Map (Esri)': esriStreetLayer,
            'Satellite View': esriSatelliteLayer
        }, null, { position: 'topright' }).addTo(map);

        let osmErrCount = 0;
        osmDeLayer.on('tileerror', () => {
            osmErrCount++;
            if (osmErrCount >= 2 && map.hasLayer(osmDeLayer)) {
                map.removeLayer(osmDeLayer);
                voyagerLayer.addTo(map);
            }
        });

        function setAuthMode(signUp) {
            isSignUpMode = signUp;
            document.getElementById('login-error').classList.add('hidden');
            document.getElementById('signup-fields').classList.toggle('hidden', !signUp);
            document.getElementById('quick-role-box').classList.toggle('hidden', signUp);
            document.getElementById('auth-tab-signin').className = !signUp
                ? 'py-2 rounded-lg text-xs font-bold bg-[#1B365D] text-white shadow-sm transition'
                : 'py-2 rounded-lg text-xs font-bold text-[#1B365D] hover:bg-white/60 transition';
            document.getElementById('auth-tab-signup').className = signUp
                ? 'py-2 rounded-lg text-xs font-bold bg-[#DD631B] text-white shadow-sm transition'
                : 'py-2 rounded-lg text-xs font-bold text-[#1B365D] hover:bg-white/60 transition';
            document.getElementById('login-submit-btn').textContent = signUp
                ? 'Sign Up & Register Bike'
                : 'Sign In to Dashboard';

            if (signUp) {
                if (document.getElementById('login-school-id').value === '2023-0001') {
                    document.getElementById('login-school-id').value = '';
                    document.getElementById('login-password').value = '';
                }
            } else if (!document.getElementById('login-school-id').value) {
                fillDemoRole('2023-0001');
            }
        }

        function fillDemoRole(id) {
            document.getElementById('login-school-id').value = id;
            document.getElementById('login-password').value = 'password123';
            document.getElementById('login-error').classList.add('hidden');
        }

        async function submitAuth(e) {
            e.preventDefault();
            const errEl = document.getElementById('login-error');
            errEl.classList.add('hidden');

            const schoolId = document.getElementById('login-school-id').value.trim().toUpperCase();
            const password = document.getElementById('login-password').value;

            if (!isSignUpMode) {
                if (password === 'password123') {
                    if (schoolId === '2023-0001') return enterDashboard({ school_id: '2023-0001', name: 'Carl Hovan Chan', role: 'cyclist', isPrivileged: false });
                    if (schoolId === 'ADMIN-001') return enterDashboard({ school_id: 'ADMIN-001', name: 'MSU-IIT Admin', role: 'admin', isPrivileged: true });
                    if (schoolId === 'SEC-001') return enterDashboard({ school_id: 'SEC-001', name: 'Campus Security', role: 'security', isPrivileged: true });
                }

                // Check MySQL registered cyclists
                try {
                    const res = await fetch('/api/bicycles');
                    const data = await res.json();
                    const match = (data.bicycles || []).find(b => (b.user?.school_id || '').toUpperCase() === schoolId);
                    if (!match) {
                        errEl.textContent = `Account "${schoolId}" not found in MySQL. Switch to Sign Up to register!`;
                        errEl.classList.remove('hidden');
                        return;
                    }
                    const savedPw = localStorage.getItem('pw_' + schoolId) || 'password123';
                    if (password === savedPw || password === 'password123') {
                        return enterDashboard({ school_id: match.user.school_id, name: match.user.name, role: 'cyclist', isPrivileged: false });
                    } else {
                        errEl.textContent = 'Incorrect password.';
                        errEl.classList.remove('hidden');
                        return;
                    }
                } catch (err) {
                    errEl.textContent = 'Cannot verify account with backend API.';
                    errEl.classList.remove('hidden');
                }
            } else {
                const name = document.getElementById('login-name').value.trim();
                const email = document.getElementById('login-email').value.trim();
                const rfid = document.getElementById('login-rfid').value.trim().toUpperCase();
                const model = document.getElementById('login-model').value.trim();
                const color = document.getElementById('login-color').value.trim();

                if (!schoolId || !name || !email || !rfid || !model || !color || !password) {
                    errEl.textContent = 'Please fill in all registration fields.';
                    errEl.classList.remove('hidden');
                    return;
                }

                const res = await fetch('/api/registry', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ school_id: schoolId, name, email, rfid_uid: rfid, bike_model: model, color })
                });
                const data = await res.json();
                if (res.ok) {
                    localStorage.setItem('pw_' + schoolId, password);
                    enterDashboard({ school_id: schoolId, name, role: 'cyclist', isPrivileged: false });
                } else {
                    const msg = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Validation error');
                    errEl.textContent = `HTTP ${res.status}: ${msg}`;
                    errEl.classList.remove('hidden');
                }
            }
        }

        function enterDashboard(user) {
            currentUser = user;
            sessionStorage.setItem('campuscycle_user', JSON.stringify(user));

            document.getElementById('login-screen').classList.add('hidden');
            document.getElementById('app-shell').classList.remove('hidden');

            const badge = document.getElementById('user-role-badge');
            badge.textContent = user.role.toUpperCase();
            badge.className = user.isPrivileged
                ? 'inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wider uppercase bg-[#DD631B] text-white'
                : 'inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wider uppercase bg-emerald-600 text-white';

            document.getElementById('user-id-label').textContent = `${user.name} (${user.school_id})`;

            // Role-based permissions
            document.getElementById('tab-btn-logs').classList.toggle('hidden', !user.isPrivileged);
            document.getElementById('tab-btn-registry').textContent = user.isPrivileged ? 'Digital Registry' : 'My Bike';
            document.getElementById('registry-form-title').textContent = user.isPrivileged ? 'Digital Registry Onboarding' : 'Register My Bicycle';
            document.getElementById('registry-table-title').textContent = user.isPrivileged ? 'Admin Registry Management (CRUD)' : 'My Registered Bicycles';
            document.getElementById('registry-actions-col').classList.toggle('hidden', !user.isPrivileged);
            document.getElementById('alert-resolve-btn').classList.toggle('hidden', !user.isPrivileged);
            document.getElementById('alert-cyclist-note').classList.toggle('hidden', user.isPrivileged);

            if (!user.isPrivileged) {
                document.getElementById('reg-school-id').value = user.school_id;
                document.getElementById('reg-name').value = user.name;
            }

            switchTab('map');
            fetchSlots();
            fetchAlerts();
            fetchBicycles();
            fetchLogs();
            setTimeout(() => map.invalidateSize(), 150);
        }

        function logoutUser() {
            currentUser = null;
            sessionStorage.removeItem('campuscycle_user');
            document.getElementById('app-shell').classList.add('hidden');
            document.getElementById('login-screen').classList.remove('hidden');
        }

        function recenterMap() {
            map.setView([8.24115, 124.24395], 18, { animate: true });
        }

        function focusSlot(slotCode) {
            const rack = RACK_COORDS[slotCode];
            if (rack) map.setView(rack.coords, 19, { animate: true });
            if (markers[slotCode]) markers[slotCode].openPopup();
        }

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatTime(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleString();
        }

        function switchTab(name) {
            ['map', 'registry', 'logs'].forEach(t => {
                document.getElementById('tab-' + t).classList.toggle('hidden', t !== name);
                const btn = document.getElementById('tab-btn-' + t);
                const keepHidden = (t === 'logs' && currentUser && !currentUser.isPrivileged);
                btn.className = (t === name)
                    ? 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#DD631B] text-white font-semibold shadow-sm transition' + (keepHidden ? ' hidden' : '')
                    : 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-[#1E3A63] font-medium transition' + (keepHidden ? ' hidden' : '');
            });
            if (name === 'map') {
                setTimeout(() => map.invalidateSize(), 80);
            } else if (name === 'registry') {
                fetchBicycles();
            } else if (name === 'logs') {
                fetchLogs();
                fetchAlerts();
                fetchBicycles();
            }
        }

        function statusColor(status) {
            if (status === 'occupied') return '#DD631B';
            if (status === 'alert') return '#dc2626';
            return '#10b981';
        }

        function statusBadge(status) {
            if (status === 'occupied') return '<span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-orange-100 text-[#B84F12] border border-orange-200">OCCUPIED (ARMED)</span>';
            if (status === 'alert') return '<span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-red-100 text-red-700 border border-red-200 animate-pulse">ALERT</span>';
            return '<span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200">VACANT</span>';
        }

        function statusCardAccent(status) {
            if (status === 'occupied') return 'border-l-[#DD631B] bg-orange-50/35 hover:bg-orange-50/70';
            if (status === 'alert') return 'border-l-red-600 bg-red-50/50 hover:bg-red-50/80';
            return 'border-l-emerald-500 bg-slate-50/80 hover:bg-slate-100/80';
        }

        async function fetchSlots() {
            if (!currentUser) return;
            try {
                const res = await fetch('/api/slots');
                const data = await res.json();

                document.getElementById('kpi-total').textContent = data.summary.total;
                document.getElementById('kpi-vacant').textContent = data.summary.vacant;
                document.getElementById('kpi-occupied').textContent = data.summary.occupied;
                document.getElementById('kpi-alert').textContent = data.summary.alert;

                const util = data.summary.total > 0
                    ? Math.round((data.summary.occupied / data.summary.total) * 100)
                    : 0;
                document.getElementById('rep-utilization').textContent = util + '%';

                const cardsEl = document.getElementById('slot-cards');
                cardsEl.innerHTML = data.slots.map(slot => {
                    const bike = slot.active_log?.bicycle;
                    const owner = bike?.user;
                    const rackInfo = RACK_COORDS[slot.slot_code];
                    const displayName = rackInfo ? rackInfo.label : slot.rack_name;
                    const coords = rackInfo ? rackInfo.coords : [8.24115, 124.24395];
                    const isHardwareNode = slot.slot_code === 'RACK-A1';

                    const ownerHtml = owner
                        ? `<div class="mt-2.5 pt-2 border-t border-slate-200/70 text-xs text-slate-600 space-y-0.5">
                               <p>Rider: <strong class="text-[#1B365D]">${esc(owner.name)}</strong> (${esc(owner.school_id)})</p>
                               <p>Tag: <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200 text-[#1B365D]">${esc(bike.rfid_uid)}</code> &bull; ${esc(bike.bike_model)}</p>
                           </div>`
                        : `<p class="text-xs text-slate-400 mt-2 italic">No bicycle currently parked.</p>`;

                    const color = statusColor(slot.status);
                    const popupHtml = `<strong>${esc(slot.slot_code)}</strong><br>${esc(displayName)}<br>Status: <b>${esc(slot.status.toUpperCase())}</b>`
                        + (owner ? `<br>Rider: ${esc(owner.name)} (${esc(owner.school_id)})` : '');

                    if (!markers[slot.slot_code]) {
                        markers[slot.slot_code] = L.circleMarker(coords, {
                            radius: 12, color: '#ffffff', weight: 2.5, fillColor: color, fillOpacity: 0.92
                        }).addTo(map).bindPopup(popupHtml);
                    } else {
                        markers[slot.slot_code].setStyle({ fillColor: color }).setPopupContent(popupHtml);
                    }

                    return `
                        <div onclick="focusSlot('${esc(slot.slot_code)}')" class="cursor-pointer p-3.5 rounded-xl border border-slate-200 border-l-4 ${statusCardAccent(slot.status)} transition">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <p class="font-bold text-sm text-[#1B365D] font-mono">${esc(slot.slot_code)}</p>
                                        ${isHardwareNode ? '<span class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-[#1B365D] text-[#FFA266]">ESP32 Live</span>' : ''}
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">${esc(displayName)}</p>
                                </div>
                                ${statusBadge(slot.status)}
                            </div>
                            ${ownerHtml}
                        </div>
                    `;
                }).join('');
            } catch (err) {
                console.error('Slots poll error:', err);
            }
        }

        async function pollTapScan() {
            if (!currentUser || document.getElementById('tab-registry').classList.contains('hidden')) return;
            try {
                const res = await fetch('/api/telemetry/last-scan');
                const data = await res.json();
                const scan = data.scan;
                if (scan && scan.scanned_at !== lastSeenScanTime) {
                    lastSeenScanTime = scan.scanned_at;
                    document.getElementById('reg-rfid').value = scan.rfid_uid;
                    const statusEl = document.getElementById('tap-scan-status');
                    statusEl.innerHTML = scan.already_registered
                        ? `<span class="text-amber-600 font-semibold">Scanned ${esc(scan.rfid_uid)} (already registered)</span>`
                        : `<span class="text-emerald-600 font-semibold">Card detected: ${esc(scan.rfid_uid)} — ready to register!</span>`;
                }
            } catch (err) {
                console.error('Scan poll error:', err);
            }
        }

        async function fetchAlerts() {
            if (!currentUser) return;
            try {
                const res = await fetch('/api/alerts/latest');
                const data = await res.json();
                cachedAlerts = data.alerts || [];
                document.getElementById('rep-alerts').textContent = cachedAlerts.length;

                const banner = document.getElementById('alert-banner');
                if (data.unresolved_count > 0 && data.latest_unresolved) {
                    const a = data.latest_unresolved;
                    activeUnresolvedAlertId = a.id;
                    const rider = a.bicycle?.user
                        ? `${a.bicycle.user.name} (${a.bicycle.user.school_id}) — ${a.bicycle.bike_model}`
                        : 'Unknown bicycle';
                    document.getElementById('alert-banner-details').textContent =
                        `Slot: ${a.slot?.slot_code ?? 'RACK-A1'} | Rider: ${rider} | ${formatTime(a.created_at)}`;
                    banner.classList.remove('hidden');
                } else {
                    activeUnresolvedAlertId = null;
                    banner.classList.add('hidden');
                }

                const tbody = document.getElementById('alerts-tbody');
                tbody.innerHTML = cachedAlerts.length ? cachedAlerts.map(a => {
                    const owner = a.bicycle?.user
                        ? `${esc(a.bicycle.user.name)} (${esc(a.bicycle.user.school_id)})`
                        : 'N/A';
                    const badge = a.resolved_at
                        ? '<span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-slate-100 text-slate-600">Resolved</span>'
                        : '<span class="px-2.5 py-0.5 text-xs rounded-full bg-red-100 text-red-700 font-bold">ACTIVE</span>';
                    const action = a.resolved_at
                        ? '<span class="text-slate-400">-</span>'
                        : `<button onclick="resolveAlertById(${a.id})" class="text-xs font-semibold bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded-lg transition">Resolve</button>`;

                    return `
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-3 font-bold font-mono text-[#1B365D]">${esc(a.slot?.slot_code)}</td>
                            <td class="py-3 px-3">${esc(a.alert_type)}</td>
                            <td class="py-3 px-3">${owner}</td>
                            <td class="py-3 px-3 text-xs text-slate-500">${formatTime(a.created_at)}</td>
                            <td class="py-3 px-3">${badge}</td>
                            <td class="py-3 px-3 text-right">${action}</td>
                        </tr>
                    `;
                }).join('') : '<tr><td colspan="6" class="py-6 text-center text-slate-400">No security alerts recorded.</td></tr>';
            } catch (err) {
                console.error('Alerts poll error:', err);
            }
        }

        async function resolveAlertById(id) {
            const res = await fetch(`/api/alerts/${id}/resolve`, {
                method: 'POST',
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                await Promise.all([fetchSlots(), fetchAlerts(), fetchLogs()]);
            }
        }

        function resolveActiveAlert() {
            if (activeUnresolvedAlertId) resolveAlertById(activeUnresolvedAlertId);
        }

        async function fetchBicycles() {
            if (!currentUser) return;
            try {
                const res = await fetch('/api/bicycles');
                const data = await res.json();
                cachedBicycles = data.bicycles || [];
                document.getElementById('rep-bikes').textContent = cachedBicycles.length;

                const visible = currentUser.isPrivileged
                    ? cachedBicycles
                    : cachedBicycles.filter(b => (b.user?.school_id || '').toUpperCase() === currentUser.school_id.toUpperCase());

                const tbody = document.getElementById('bicycles-tbody');
                tbody.innerHTML = visible.length ? visible.map(b => `
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-3 font-semibold text-[#1B365D]">${esc(b.user?.school_id)}</td>
                        <td class="py-3 px-3">${esc(b.user?.name)}</td>
                        <td class="py-3 px-3"><code class="bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md text-xs text-[#1B365D]">${esc(b.rfid_uid)}</code></td>
                        <td class="py-3 px-3">${esc(b.bike_model)} <span class="text-slate-400">(${esc(b.color)})</span></td>
                        ${currentUser.isPrivileged ? `
                        <td class="py-3 px-3 text-right space-x-1.5">
                            <button onclick="openEditModal(${b.id})" class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-[#1B365D]/10 hover:bg-[#1B365D]/20 text-[#1B365D] transition">Edit</button>
                            <button onclick="deleteBicycle(${b.id})" class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 transition">Delete</button>
                        </td>` : ''}
                    </tr>
                `).join('') : '<tr><td colspan="5" class="py-6 text-center text-slate-400">No bicycles registered.</td></tr>';
            } catch (err) {
                console.error('Bicycles fetch error:', err);
            }
        }

        async function submitRegistry(e) {
            e.preventDefault();
            const feedback = document.getElementById('reg-feedback');
            feedback.classList.add('hidden');

            const payload = {
                school_id: document.getElementById('reg-school-id').value.trim(),
                name: document.getElementById('reg-name').value.trim(),
                email: document.getElementById('reg-email').value.trim(),
                rfid_uid: document.getElementById('reg-rfid').value.trim().toUpperCase(),
                bike_model: document.getElementById('reg-model').value.trim(),
                color: document.getElementById('reg-color').value.trim()
            };

            const res = await fetch('/api/registry', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            feedback.classList.remove('hidden');

            if (res.ok) {
                feedback.className = 'mb-4 p-3 rounded-xl text-sm font-medium bg-emerald-50 text-emerald-800 border border-emerald-200';
                feedback.textContent = data.message || 'Registered successfully.';
                document.getElementById('registry-form').reset();
                if (currentUser && !currentUser.isPrivileged) {
                    document.getElementById('reg-school-id').value = currentUser.school_id;
                    document.getElementById('reg-name').value = currentUser.name;
                }
                fetchBicycles();
            } else {
                const errList = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Validation error.');
                feedback.className = 'mb-4 p-3 rounded-xl text-sm font-medium bg-red-50 text-red-800 border border-red-200';
                feedback.textContent = `HTTP ${res.status}: ${errList}`;
            }
        }

        function openEditModal(id) {
            const bike = cachedBicycles.find(b => b.id === id);
            if (!bike) return;
            document.getElementById('edit-id').value = bike.id;
            document.getElementById('edit-rfid').value = bike.rfid_uid;
            document.getElementById('edit-model').value = bike.bike_model;
            document.getElementById('edit-color').value = bike.color;
            document.getElementById('edit-feedback').classList.add('hidden');
            document.getElementById('edit-modal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('edit-modal').classList.add('hidden');
        }

        async function submitEditBicycle(e) {
            e.preventDefault();
            const id = document.getElementById('edit-id').value;
            const feedback = document.getElementById('edit-feedback');
            const res = await fetch(`/api/bicycles/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    rfid_uid: document.getElementById('edit-rfid').value.trim().toUpperCase(),
                    bike_model: document.getElementById('edit-model').value.trim(),
                    color: document.getElementById('edit-color').value.trim()
                })
            });
            const data = await res.json();
            if (res.ok) {
                closeEditModal();
                fetchBicycles();
            } else {
                const errList = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Update failed.');
                feedback.className = 'p-2.5 rounded-xl text-xs bg-red-50 text-red-700 border border-red-200';
                feedback.textContent = errList;
                feedback.classList.remove('hidden');
            }
        }

        async function deleteBicycle(id) {
            if (!confirm('Remove this registered bicycle?')) return;
            const res = await fetch(`/api/bicycles/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) fetchBicycles();
        }

        async function fetchLogs() {
            if (!currentUser) return;
            try {
                const res = await fetch('/api/logs');
                const data = await res.json();
                cachedLogs = data.logs || [];
                document.getElementById('rep-trips').textContent = cachedLogs.length;

                const tbody = document.getElementById('logs-tbody');
                tbody.innerHTML = cachedLogs.length ? cachedLogs.map(l => {
                    const active = !l.time_out;
                    const badge = active
                        ? '<span class="px-2.5 py-0.5 text-xs rounded-full bg-orange-100 text-[#B84F12] font-semibold">Parked</span>'
                        : '<span class="px-2.5 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600 font-medium">Checked Out</span>';
                    return `
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-3 font-bold font-mono text-[#1B365D]">${esc(l.slot?.slot_code)}</td>
                            <td class="py-3 px-3">${esc(l.bicycle?.user?.name)} (${esc(l.bicycle?.user?.school_id)})</td>
                            <td class="py-3 px-3"><code class="bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md text-xs text-[#1B365D]">${esc(l.bicycle?.rfid_uid)}</code></td>
                            <td class="py-3 px-3 text-xs text-slate-500">${formatTime(l.time_in)}</td>
                            <td class="py-3 px-3 text-xs text-slate-500">${formatTime(l.time_out)}</td>
                            <td class="py-3 px-3">${badge}</td>
                        </tr>
                    `;
                }).join('') : '<tr><td colspan="6" class="py-6 text-center text-slate-400">No parking logs yet.</td></tr>';
            } catch (err) {
                console.error('Logs fetch error:', err);
            }
        }

        function exportCsvReport() {
            const rows = [['RecordType', 'Slot', 'SchoolID', 'Name', 'RFID_UID', 'Timestamp1', 'Timestamp2', 'Status']];
            cachedLogs.forEach(l => {
                rows.push([
                    'PARKING_LOG',
                    l.slot?.slot_code ?? '',
                    l.bicycle?.user?.school_id ?? '',
                    l.bicycle?.user?.name ?? '',
                    l.bicycle?.rfid_uid ?? '',
                    l.time_in ?? '',
                    l.time_out ?? '',
                    l.time_out ? 'Checked Out' : 'Parked'
                ]);
            });
            cachedAlerts.forEach(a => {
                rows.push([
                    'SECURITY_ALERT',
                    a.slot?.slot_code ?? '',
                    a.bicycle?.user?.school_id ?? '',
                    a.bicycle?.user?.name ?? '',
                    a.bicycle?.rfid_uid ?? '',
                    a.created_at ?? '',
                    a.resolved_at ?? '',
                    a.resolved_at ? 'Resolved' : 'ACTIVE'
                ]);
            });

            const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'campuscycle-status-report.csv';
            a.click();
            URL.revokeObjectURL(url);
        }

        // Restore session if already signed in
        const savedUser = sessionStorage.getItem('campuscycle_user');
        if (savedUser) {
            try { enterDashboard(JSON.parse(savedUser)); } catch (_) {}
        }

        setInterval(() => {
            if (!currentUser) return;
            fetchSlots();
            fetchAlerts();
            pollTapScan();
            if (currentUser.isPrivileged && !document.getElementById('tab-logs').classList.contains('hidden')) {
                fetchLogs();
            }
        }, 2000);
    </script>
</body>
</html>