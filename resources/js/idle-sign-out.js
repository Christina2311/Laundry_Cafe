/**
 * Signs a shared tablet or laptop out after a period with no taps, clicks
 * or typing, so nobody can ring sales under another person's account.
 *
 * A warning alert appears one minute before. Any tap keeps the person
 * signed in. Activity in another tab of the system counts too.
 */
const STORAGE_KEY = 'jlc-last-activity';
const WARNING_SECONDS = 60;

export default function idleSignOut(minutes) {
    const limit = Math.max(1, Number(minutes) || 15) * 60 * 1000;

    return {
        warning: false,
        secondsLeft: WARNING_SECONDS,
        timer: null,
        lastSaved: 0,

        init() {
            this.touch();

            ['pointerdown', 'keydown', 'touchstart', 'wheel'].forEach((name) => {
                window.addEventListener(name, () => this.touch(), { passive: true });
            });

            this.timer = setInterval(() => this.check(), 1000);
        },

        lastActivity() {
            try {
                return Number(localStorage.getItem(STORAGE_KEY)) || this.lastSaved;
            } catch (e) {
                return this.lastSaved;
            }
        },

        touch() {
            const now = Date.now();

            // Saving once a second is enough.
            if (now - this.lastSaved < 1000) return;

            this.lastSaved = now;
            this.warning = false;

            try { localStorage.setItem(STORAGE_KEY, String(now)); } catch (e) {}
        },

        check() {
            const idle = Date.now() - Math.max(this.lastActivity(), this.lastSaved);
            const left = Math.ceil((limit - idle) / 1000);

            if (left <= 0) {
                clearInterval(this.timer);
                // Lets the POS skip its "leave this page?" question, which would
                // otherwise keep an unattended screen signed in.
                window.jlcIdleSignOut = true;
                this.$refs.form.submit();
                return;
            }

            this.warning = left <= WARNING_SECONDS;
            this.secondsLeft = left;
        },

        stay() {
            this.lastSaved = 0;
            this.touch();
        },
    };
}
