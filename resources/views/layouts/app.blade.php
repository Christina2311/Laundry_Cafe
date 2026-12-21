<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ \App\Models\AppSetting::getValue('business_name', config('app.name', "Junior's Laundry Cafe")) }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="jlc-shell"
            x-data="{
                collapsed: window.innerWidth <= 1100,
                init() {
                    try {
                        const saved = localStorage.getItem('jlc-sidebar');
                        if (saved !== null) this.collapsed = saved === '1';
                    } catch (e) {}
                },
                toggle() {
                    this.collapsed = ! this.collapsed;
                    try { localStorage.setItem('jlc-sidebar', this.collapsed ? '1' : '0'); } catch (e) {}
                }
            }"
            :class="{ 'is-collapsed': collapsed }">

            @if ($sidebar)
                @include('layouts.navigation')
            @endif

            <div class="jlc-content">
                <!-- Page Heading -->
                @isset($header)
                    <header class="jlc-header">
                        {{ $header }}
                    </header>
                @endisset

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>

            @include('layouts._logout-modal')

            <!-- Alert messages -->
            <div class="jlc-alerts">
                @stack('alerts')

                <div class="jlc-alert jlc-alert-info" role="status" x-cloak
                    x-data="{ message: '', timer: null }"
                    x-show="message"
                    x-transition.opacity.duration.250ms
                    x-on:unavailable.window="message = $event.detail + ' has not been set up yet.'; clearTimeout(timer); timer = setTimeout(() => message = '', 3000)">
                    <div>
                        <strong>Not available yet</strong>
                        <p x-text="message"></p>
                    </div>
                    <button type="button" aria-label="Close alert" x-on:click="message = ''">&times;</button>
                </div>

                {{-- Idle sign out: warns one minute before signing out an unattended tablet. --}}
                <div x-data="idleSignOut({{ (int) config('system.idle_minutes') }})">
                    <div class="jlc-alert jlc-alert-warning" role="alert" x-cloak x-show="warning">
                        <div>
                            <strong>Still there?</strong>
                            <p>
                                No activity for a while. You'll be signed out in
                                <span x-text="secondsLeft"></span> seconds.
                            </p>
                            <button type="button" class="jlc-button jlc-alert-action" x-on:click="stay()">
                                <img src="{{ asset('icons/icons_log-in.png') }}" alt="">
                                Stay signed in
                            </button>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" x-ref="form" hidden>
                        @csrf
                        <input type="hidden" name="reason" value="idle">
                    </form>
                </div>

            </div>
        </div>
    </body>
</html>
