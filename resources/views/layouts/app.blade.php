<!DOCTYPE html>
<html lang="vi" x-data="appState()" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="AI Vision Studio - Nhận dạng văn bản OCR và phân tích cảnh quan bằng AI">
    <title>@yield('title', 'AI Vision Studio') - AI Vision Studio</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN v4 (via play cdn) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- jsPDF for PDF export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    <script>
        // Tailwind dark mode config
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        primary: {
                            50:  '#f0f9ff', 100: '#e0f2fe', 200: '#bae6fd',
                            300: '#7dd3fc', 400: '#38bdf8', 500: '#0ea5e9',
                            600: '#0284c7', 700: '#0369a1', 800: '#075985',
                            900: '#0c4a6e', 950: '#082f49',
                        },
                        dark: {
                            50:  '#f8fafc', 100: '#f1f5f9', 800: '#1e293b',
                            850: '#172032', 900: '#0f172a', 950: '#020617',
                        }
                    },
                    animation: {
                        'fade-in':    'fadeIn 0.3s ease-in-out',
                        'slide-up':   'slideUp 0.4s ease-out',
                        'pulse-glow': 'pulseGlow 2s ease-in-out infinite',
                        'spin-slow':  'spin 3s linear infinite',
                    },
                    keyframes: {
                        fadeIn:    { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                        slideUp:   { '0%': { opacity: '0', transform: 'translateY(20px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
                        pulseGlow: { '0%,100%': { boxShadow: '0 0 0 0 rgba(14,165,233,0.4)' }, '50%': { boxShadow: '0 0 20px 10px rgba(14,165,233,0.1)' } },
                    }
                }
            }
        }
    </script>

    <style>
        /* Custom CSS Variables */
        :root {
            --sidebar-width: 260px;
            --header-height: 64px;
        }

        /* Smooth transitions */
        * { transition-property: color, background-color, border-color, box-shadow; transition-duration: 150ms; }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 3px; }
        .dark ::-webkit-scrollbar-thumb { background: #475569; }

        /* Glassmorphism */
        .glass {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .dark .glass {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        /* Gradient text */
        .gradient-text {
            background: linear-gradient(135deg, #0ea5e9, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Card hover effect */
        .card-hover {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        /* Loading shimmer */
        .shimmer {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        .dark .shimmer {
            background: linear-gradient(90deg, #1e293b 25%, #0f172a 50%, #1e293b 75%);
            background-size: 200% 100%;
        }
        @keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

        /* Drop zone */
        .drop-active {
            border-color: #0ea5e9 !important;
            background-color: rgba(14, 165, 233, 0.05) !important;
            transform: scale(1.01);
        }

        /* Confidence bar gradient */
        .confidence-bar { transition: width 1s ease; }

        /* Custom range input */
        input[type="range"] { accent-color: #0ea5e9; }

        /* Prose for OCR text */
        .ocr-text-area {
            font-family: 'Courier New', monospace;
            white-space: pre-wrap;
            word-break: break-word;
        }

        /* AI analyzing animation */
        @keyframes aiScan {
            0%   { transform: translateY(0); opacity: 1; }
            50%  { transform: translateY(-10px); opacity: 0.5; }
            100% { transform: translateY(0); opacity: 1; }
        }
        .ai-dot { animation: aiScan 1.4s ease-in-out infinite; }
        .ai-dot:nth-child(2) { animation-delay: 0.2s; }
        .ai-dot:nth-child(3) { animation-delay: 0.4s; }
    </style>

    @stack('styles')
</head>
<body class="font-sans antialiased bg-slate-50 dark:bg-dark-950 text-slate-800 dark:text-slate-100 min-h-screen">

    <!-- Sidebar -->
    <aside class="fixed left-0 top-0 bottom-0 z-40 w-64 bg-white dark:bg-dark-900 border-r border-slate-200 dark:border-slate-700/50 flex flex-col shadow-sm">

        <!-- Logo -->
        <div class="flex items-center gap-3 px-6 py-5 border-b border-slate-200 dark:border-slate-700/50">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-500 to-violet-600 flex items-center justify-center shadow-lg shadow-primary-500/30">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714a2.25 2.25 0 001.5 2.121m-1.5-2.121c.251.023.501.05.75.082M4.75 14.5a24.301 24.301 0 004.5 0M4.75 14.5v3m4.5-3v3m0 0a24.301 24.301 0 004.5 0m-4.5 0v.857a2.143 2.143 0 001.286 1.964l.5.214m-1.786-2.178a24.301 24.301 0 004.5 0"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm font-bold text-slate-900 dark:text-white">AI Vision Studio</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">v1.0 · OCR & Landscape AI</p>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Menu</p>

            <a href="{{ route('home') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all
                      {{ request()->routeIs('home') ? 'bg-primary-500 text-white shadow-md shadow-primary-500/30' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('history') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all
                      {{ request()->routeIs('history') ? 'bg-primary-500 text-white shadow-md shadow-primary-500/30' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Lịch Sử</span>
            </a>

            <div class="pt-4">
                <p class="px-3 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Công cụ</p>

                <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/50">
                    <svg class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <circle cx="10" cy="10" r="5"/>
                    </svg>
                    <span>OCR Engine: Active</span>
                </div>
                <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/50 mt-1">
                    <svg class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <circle cx="10" cy="10" r="5"/>
                    </svg>
                    <span>AI Vision: Active</span>
                </div>
            </div>
        </nav>

        <!-- Sidebar Footer -->
        <div class="px-4 py-4 border-t border-slate-200 dark:border-slate-700/50">
            <button @click="darkMode = !darkMode; localStorage.setItem('darkMode', darkMode)"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium
                           text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
                <svg x-show="!darkMode" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
                <svg x-show="darkMode" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span x-text="darkMode ? 'Light Mode' : 'Dark Mode'"></span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="pl-64 flex flex-col min-h-screen">

        <!-- Top Header -->
        <header class="sticky top-0 z-30 h-16 bg-white/80 dark:bg-dark-900/80 backdrop-blur-md border-b border-slate-200 dark:border-slate-700/50 flex items-center px-6 gap-4">
            <div class="flex-1">
                <h2 class="text-base font-semibold text-slate-800 dark:text-white">@yield('page-title', 'Dashboard')</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">@yield('page-subtitle', 'Phân tích ảnh bằng AI - OCR & Landscape Recognition')</p>
            </div>

            <!-- Right actions -->
            <div class="flex items-center gap-2">
                <!-- Stats badge -->
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-primary-50 dark:bg-primary-900/30 rounded-full border border-primary-200 dark:border-primary-700/50">
                    <div class="w-1.5 h-1.5 bg-primary-500 rounded-full animate-pulse"></div>
                    <span class="text-xs font-medium text-primary-700 dark:text-primary-300">AI Online</span>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-6">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="border-t border-slate-200 dark:border-slate-700/50 px-6 py-4 text-center text-xs text-slate-400 dark:text-slate-500">
            AI Vision Studio &copy; {{ date('Y') }} · Built with Laravel 12 + Alpine.js + Tailwind CSS · Powered by Tesseract OCR & Google Vision
        </footer>
    </div>

    <!-- Toast Notification -->
    <div x-data="toastManager()"
         @show-toast.window="addToast($event.detail)"
         class="fixed bottom-5 right-5 z-50 space-y-2">
        <template x-for="toast in toasts" :key="toast.id">
            <div class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl min-w-72 max-w-sm animate-slide-up"
                 :class="{
                     'bg-green-600 text-white': toast.type === 'success',
                     'bg-red-600 text-white': toast.type === 'error',
                     'bg-primary-600 text-white': toast.type === 'info',
                     'bg-yellow-500 text-white': toast.type === 'warning',
                 }">
                <!-- Icon -->
                <svg x-show="toast.type === 'success'" class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <svg x-show="toast.type === 'error'" class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <svg x-show="toast.type === 'info'" class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <svg x-show="toast.type === 'warning'" class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>

                <span class="text-sm font-medium flex-1" x-text="toast.message"></span>
                <button @click="removeToast(toast.id)" class="opacity-70 hover:opacity-100">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </template>
    </div>

    <script>
        // ============= Global Alpine State =============
        function appState() {
            return {
                darkMode: localStorage.getItem('darkMode') === 'true',
                init() {
                    // Lắng nghe thay đổi dark mode
                    this.$watch('darkMode', val => {
                        localStorage.setItem('darkMode', val);
                    });
                }
            }
        }

        // ============= Toast Manager =============
        function toastManager() {
            return {
                toasts: [],
                addToast({ message, type = 'info', duration = 4000 }) {
                    const id = Date.now();
                    this.toasts.push({ id, message, type });
                    setTimeout(() => this.removeToast(id), duration);
                },
                removeToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }
            }
        }

        // ============= Global Helper =============
        function showToast(message, type = 'info') {
            window.dispatchEvent(new CustomEvent('show-toast', {
                detail: { message, type }
            }));
        }

        // CSRF Token setup for fetch
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        async function apiFetch(url, options = {}) {
            const defaults = {
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    ...options.headers
                }
            };
            const response = await fetch(url, { ...defaults, ...options });
            if (!response.ok && response.status !== 422) {
                const error = await response.json().catch(() => ({ message: 'Lỗi kết nối server' }));
                throw new Error(error.message || `HTTP ${response.status}`);
            }
            return response.json();
        }
    </script>

    @stack('scripts')
</body>
</html>
