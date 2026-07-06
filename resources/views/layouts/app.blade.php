<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SGT - RafaMarketingg</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://fonts.bunny.net/css?family=anton:400&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
        #sidebar { transition: width 0.25s var(--ease-brand), opacity 0.25s var(--ease-brand); }
        #main-content { transition: margin-left 0.25s var(--ease-brand); }
        .sidebar-label { transition: opacity 0.2s var(--ease-brand); }
    </style>
</head>
<body class="font-sans antialiased bg-brand-beige">

<div class="flex min-h-screen">

    {{-- Sidebar --}}
    <aside id="sidebar" class="w-64 text-white flex flex-col fixed inset-y-0 left-0 z-50 overflow-hidden bg-brand-black">

        <div class="px-4 py-5 border-b border-gray-700 flex items-center justify-between brand-gradient">
            <div class="sidebar-label flex items-center">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-14 h-14 object-contain">
                <span class="-ml-1 text-2xl font-bold tracking-tight text-black self-end mb-1" style="font-family: 'Georgia', serif; font-style: italic;">afa</span>
            </div>  
            <button onclick="toggleSidebar()"
                    class="text-white/70 hover:text-white p-1 rounded transition"
                    title="Fechar menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Usuário logado --}}
        <div class="px-4 py-4 border-b border-gray-700 sidebar-label">
            <p class="text-sm font-medium text-white">{{ auth()->user()->name }}</p>
            <p class="text-xs text-gray-400 capitalize">{{ auth()->user()->role }}</p>
        </div>

        {{-- Menu --}}
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">

            {{-- Dashboard --}}
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
               {{ request()->routeIs('dashboard') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span class="sidebar-label">Dashboard</span>
            </a>

            {{-- Projetos --}}
            <a href="{{ route('projects.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
               {{ request()->routeIs('projects.*') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span class="sidebar-label">Projetos</span>
            </a>

            {{-- Tarefas --}}
            <a href="{{ route('tasks.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
               {{ request()->routeIs('tasks.*') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="sidebar-label">Tarefas</span>
            </a>

            {{-- Agenda --}}
            <a href="{{ route('agenda.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
               {{ request()->routeIs('agenda.*') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span class="sidebar-label">Agenda</span>
            </a>

            {{-- Chat --}}
            <a href="{{ route('chat.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
               {{ request()->routeIs('chat.*') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <span class="sidebar-label">Chat</span>
            </a>

            {{-- Admin only --}}
            @if(auth()->user()->isAdmin())
                <div class="pt-4 pb-1">
                    <p class="sidebar-label text-xs text-gray-500 uppercase tracking-wider px-3">Administração</p>
                </div>

                <a href="{{ route('admin.clients.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
                   {{ request()->routeIs('admin.clients.*') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span class="sidebar-label">Clientes</span>
                </a>

                <a href="{{ route('admin.employees.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
                   {{ request()->routeIs('admin.employees.*') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span class="sidebar-label">Funcionários</span>
                </a>

                <a href="{{ route('admin.productivity') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition
                   {{ request()->routeIs('admin.productivity') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span class="sidebar-label">Produtividade</span>
                </a>
            @endif

        </nav>

        {{-- Logout --}}
        <div class="px-3 py-4 border-t border-gray-700">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-700 hover:text-white transition w-full">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span class="sidebar-label">Sair</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Botão flutuante para abrir sidebar --}}
    <button id="btn-open"
            onclick="toggleSidebar()"
            class="hidden fixed top-4 left-4 z-50 text-white p-2 rounded-lg shadow-lg transition brand-gradient"
            title="Abrir menu">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>

    {{-- Conteúdo principal --}}
    <div id="main-content" class="flex-1 ml-64 flex flex-col min-h-screen">

        @isset($header)
            <header class="bg-white shadow">
                <div class="max-w-7xl mx-auto py-4 px-6 font-display">
                    {{ $header }}
                </div>
                <div class="accent-bar"></div>
            </header>
        @endisset

        <main class="flex-1 p-6">
            {{ $slot }}
        </main>

    </div>
</div>

<script>
    const sidebar     = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const btnOpen     = document.getElementById('btn-open');
    const labels      = document.querySelectorAll('.sidebar-label');

    let isOpen = localStorage.getItem('sidebarOpen') !== 'false';

    function applySidebar() {
        if (isOpen) {
            sidebar.style.width = '16rem';
            mainContent.style.marginLeft = '16rem';
            btnOpen.classList.add('hidden');
            labels.forEach(l => l.style.opacity = '1');
        } else {
            sidebar.style.width = '0';
            mainContent.style.marginLeft = '0';
            btnOpen.classList.remove('hidden');
            labels.forEach(l => l.style.opacity = '0');
        }
        localStorage.setItem('sidebarOpen', isOpen);
    }

    function toggleSidebar() {
        isOpen = !isOpen;
        applySidebar();
    }

    applySidebar();
</script>

@stack('scripts')
</body>
</html>