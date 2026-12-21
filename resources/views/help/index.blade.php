<x-app-layout>
    <x-slot name="header">
        <h1>Help</h1>
        <p>Step-by-step guide for every module in the system.</p>
    </x-slot>

    <div class="jlc-page jlc-help" x-data="{
            current: @js($sections->keys()->first()),
            init() {
                const watch = new IntersectionObserver((entries) => entries.forEach((entry) => {
                    if (entry.isIntersecting) this.current = entry.target.id;
                }), { rootMargin: '-20% 0px -70% 0px' });
                this.$root.querySelectorAll('.jlc-help-section').forEach((part) => watch.observe(part));
            }
        }">

        {{-- Which guide this is: Staff are sent only the parts they use --}}
        <div class="jlc-help-note" role="note">
            <img src="{{ asset('icons/icons_help.png') }}" alt="">
            <div>
                @if ($isOwner)
                    <strong>Full guide (<span class="jlc-help-badge">Owner</span>)</strong>
                    <p>Parts marked <span class="jlc-help-badge">Owner</span> are hidden from Staff. Staff see Getting started, Point Of Sale, Laundry, Settings, and Messages.</p>
                @else
                    <strong><span class="jlc-help-badge">Staff</span> guide</strong>
                    <p>This guide covers the screens assigned to Staff. Contact the Owner for administrative changes.</p>
                @endif
            </div>
        </div>

        <div class="jlc-help-layout">
            {{-- Contents --}}
            <nav class="jlc-surface jlc-help-toc" aria-label="Contents">
                <h2>Contents</h2>
                <ol>
                    @foreach ($sections as $key => $section)
                        <li>
                            <a href="#{{ $key }}" :class="{ 'is-active': current === @js($key) }"
                                x-on:click="current = @js($key)">
                                <span>{{ $loop->iteration }}.</span>
                                {{ $section['title'] }}
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>

            {{-- Manual --}}
            <article class="jlc-surface jlc-help-body">
                <p class="jlc-help-intro">
                    Select any topic from Contents to jump directly to its guide. Names, numbers, and amounts in your live shop may differ from the examples shown below.
                </p>

                @foreach ($sections as $key => $section)
                    <section id="{{ $key }}" class="jlc-help-section">
                        <h2>
                            {{ $loop->iteration }}. {{ $section['title'] }}
                            @if ($section['owner_only'])
                                <span class="jlc-help-badge">Owner</span>
                            @endif
                        </h2>

                        @include('help.sections.' . $key)

                        <a href="#top" class="jlc-help-top" x-on:click.prevent="window.scrollTo({ top: 0, behavior: 'smooth' })">Back to top</a>
                    </section>
                @endforeach
            </article>
        </div>
    </div>
</x-app-layout>
