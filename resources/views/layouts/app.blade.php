<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="jlc-shell"
            x-data="{
                collapsed: window.innerWidth <= 1000,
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

            @include('layouts.navigation')

            <div class="jlc-content">
                <!-- Page Heading -->
                @isset($header)
                    <header class="bg-white shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>

            <!-- Alert messages -->
            <div class="jlc-alerts">
                @stack('alerts')

                <div class="jlc-alert jlc-alert-info" role="status" x-cloak
                    x-data="{ message: '', timer: null }"
                    x-show="message"
                    x-on:unavailable.window="message = $event.detail + ' has not been set up yet.'; clearTimeout(timer); timer = setTimeout(() => message = '', 5000)">
                    <div>
                        <strong>Not available yet</strong>
                        <p x-text="message"></p>
                    </div>
                    <button type="button" aria-label="Close alert" x-on:click="message = ''">&times;</button>
                </div>
            </div>
        </div>
    </body>
</html>
