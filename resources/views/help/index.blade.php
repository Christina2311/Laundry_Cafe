<x-app-layout>
    <x-slot name="header">
        <h1>Help</h1>
        <p>How to use each screen of the system, step by step.</p>
    </x-slot>

    <div class="jlc-page jlc-help" x-data="{
            current: @js($sections->keys()->first()),
            init() {
                // Highlight the part being read in Contents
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
                    <p>Parts marked <span class="jlc-help-badge">Owner</span> are hidden from Staff. Staff see only Getting started, Point Of Sale, Laundry, Settings and Messages.</p>
                @else
                    <strong><span class="jlc-help-badge">Staff</span> guide</strong>
                    <p>This shows the screens you use. Ask the Owner about anything else.</p>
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
                    The pictures were taken on a tablet-size screen using test data. Names, order numbers, stock and
                    totals on your screen will differ. The buttons, fields and messages are the same.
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
