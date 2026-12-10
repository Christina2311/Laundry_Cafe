<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Junior's Laundry Cafe</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="jlc-login-body">

    <div class="jlc-login-wrapper">

        {{-- Left Panel --}}
        <div class="jlc-login-left">
            <div class="jlc-stripe jlc-stripe-tl-1"></div>
            <div class="jlc-stripe jlc-stripe-tl-2"></div>
            <div class="jlc-stripe jlc-stripe-br-1"></div>
            <div class="jlc-stripe jlc-stripe-br-2"></div>

            <div class="jlc-login-logo-wrap">
                <img src="{{ asset('icons/partner_Company_Logo 2.png') }}" alt="Junior's Laundry Cafe Logo">
            </div>
            <div class="jlc-login-brand-name">Juniors<br>Laundry Cafe</div>
            <div class="jlc-login-accent"></div>
            <div class="jlc-login-tagline">Point of Sale &amp; Inventory System</div>
        </div>

        {{-- Right Panel --}}
        <div class="jlc-login-right">
            <div class="jlc-login-card">
                <div class="jlc-login-title">Welcome back!</div>
                <div class="jlc-login-subtitle">Log in to continue to the system</div>

                @if (session('status'))
                    <div class="jlc-login-notice">{{ session('status') }}</div>
                @endif

                {{-- Field errors (email/password) show inline under their field.
                     The banner is only for other errors, so nothing appears twice. --}}
                @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
                    <div class="jlc-login-error">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="jlc-login-field">
                        <label class="jlc-login-label" for="email">Email</label>
                        <input
                            id="email"
                            class="jlc-login-input {{ $errors->has('email') ? 'is-error' : '' }}"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="Enter your email"
                            required autofocus autocomplete="username">
                        @error('email')
                            <div class="jlc-login-field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="jlc-login-field">
                        <label class="jlc-login-label" for="password">Password</label>
                        <div class="jlc-pw-wrap">
                            <input
                                id="password"
                                class="jlc-login-input {{ $errors->has('password') ? 'is-error' : '' }}"
                                type="password"
                                name="password"
                                placeholder="Enter your password"
                                required autocomplete="current-password">
                            <button type="button" class="jlc-pw-toggle" onclick="togglePassword()">
                                <img id="eye-icon" src="{{ asset('icons/icons_eye.png') }}" alt="Show password">
                            </button>
                        </div>
                        @error('password')
                            <div class="jlc-login-field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="jlc-login-btn">
                        <img src="{{ asset('icons/icons_log-in.png') }}" alt="">
                        Log In
                    </button>
                </form>
            </div>

            <div class="jlc-login-footer">Junior's Laundry Cafe &copy; {{ date('Y') }}</div>
        </div>

    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon  = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.style.opacity = '1';
            } else {
                input.type = 'password';
                icon.style.opacity = '0.5';
            }
        }
    </script>

</body>
</html>