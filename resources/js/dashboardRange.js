/**
 * The date range buttons at the top of the dashboard. A click loads the page
 * for that range and swaps only the figures, without a full page reload. The
 * buttons are normal links, so they still work if this script does not run.
 */
export default function dashboardRange(config) {
    return {
        range: config.range,
        shown: config.range,
        request: 0,

        init() {
            // Back and Forward buttons of the browser.
            this.onPop = () => {
                const key = new URL(window.location.href).searchParams.get('range') || 'today';
                this.load(key, window.location.href);
            };
            window.addEventListener('popstate', this.onPop);
        },

        destroy() {
            window.removeEventListener('popstate', this.onPop);
        },

        pick(event, key) {
            // Let Ctrl/Cmd + click open a new tab as usual.
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;

            event.preventDefault();
            if (key !== this.range) this.load(key, `${config.url}?range=${key}`, true);
        },

        async load(key, url, remember = false) {
            const request = ++this.request;
            const live = this.$root.querySelector('[data-dash-live]');

            this.range = key;
            live.classList.add('is-loading');
            live.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, { headers: { Accept: 'text/html' } });
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const fresh = page.querySelector('[data-dash-live]');

                // A newer click is already loading.
                if (request !== this.request) return;

                // Signed out in the meantime: go to the page the server sent us to.
                if (response.ok && !fresh) {
                    window.location.href = url;
                    return;
                }
                if (!response.ok) throw new Error(`Status ${response.status}`);

                live.replaceWith(document.importNode(fresh, true));
                this.shown = key;
                if (remember) window.history.pushState({}, '', url);
            } catch (error) {
                if (request !== this.request) return;

                this.range = this.shown;
                live.classList.remove('is-loading');
                live.removeAttribute('aria-busy');
                window.dispatchEvent(new CustomEvent('dashboard-range-failed'));
            }
        },
    };
}
