<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Junior's Laundry Cafe</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #1a1a2e;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .login-wrapper {
            display: flex;
            width: 780px;
            min-height: 480px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        }

        /* ── Left Panel ── */
        .left-panel {
            background: #19374b;
            width: 42%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 28px;
            gap: 12px;
            position: relative;
            overflow: hidden;
        }

        /* Diagonal stripes — top-left and bottom-right corners */
        .stripe {
            position: absolute;
            width: 320px;
            height: 3px;
            background: rgba(255, 255, 255, 0.35);
            border-radius: 2px;
            transform: rotate(-45deg);
            transform-origin: center center;
        }

        /* Top-left corner — 3 lines */
        .stripe-tl-1 {
            top: 10px;
            left: -100px;
        }

        .stripe-tl-2 {
            top: 42px;
            left: -100px;
        }


        /* Bottom-right corner — 3 lines */
        .stripe-br-1 {
            bottom: 10px;
            right: -100px;
        }

        .stripe-br-2 {
            bottom: 42px;
            right: -100px;
        }


        .logo-wrap {
            z-index: 1;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid rgba(255, 255, 255, 0.15);
        }

        .logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .brand-name {
            z-index: 1;
            font-size: 22px;
            font-weight: 600;
            color: #ffffff;
            text-align: center;
            line-height: 1.3;
        }

        .accent-line {
            z-index: 1;
            width: 36px;
            height: 2px;
            background: #9b3a20;
            border-radius: 2px;
        }

        .brand-tagline {
            z-index: 1;
            font-size: 16px;
            color: rgba(255, 255, 255, 0.5);
            text-align: center;
            letter-spacing: 0.03em;
        }

        /* ── Right Panel ── */
        .right-panel {
            flex: 1;
            background: #f1f0f0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 32px;
        }

        .login-card {
            background: #ffffff;
            border: 1px solid #d4cfc9;
            border-radius: 12px;
            padding: 32px 28px;
            width: 100%;
        }

        .login-title {
            font-size: 22px;
            font-weight: 600;
            color: #142630;
            text-align: center;
            margin-bottom: 4px;
        }

        .login-subtitle {
            font-size: 16px;
            color: #948577;
            text-align: center;
            margin-bottom: 24px;
        }

        /* Error alert */
        .error-alert {
            background: #fcebeb;
            border: 1px solid #e57373;
            border-radius: 7px;
            padding: 10px 12px;
            font-size: 14px;
            color: #791f1f;
            margin-bottom: 16px;
        }

        .field {
            margin-bottom: 16px;
        }

        .field-label {
            display: block;
            font-size: 16px;
            font-weight: 500;
            color: #142630;
            margin-bottom: 5px;
        }

        .field-input {
            width: 100%;
            background: #f8f6f3;
            border: 1px solid #d4cfc9;
            border-radius: 7px;
            padding: 9px 12px;
            font-size: 14px;
            color: #142630;
            outline: none;
            transition: border-color 0.15s;
        }

        .field-input:focus {
            border-color: #19374b;
        }

        .field-input::placeholder {
            color: #948577;
        }

        .field-input.error {
            border-color: #e57373;
        }

        .field-error {
            font-size: 14px;
            color: #791f1f;
            margin-top: 4px;
        }

        /* Password wrapper */
        .pw-wrap {
            position: relative;
        }

        .pw-wrap .field-input {
            padding-right: 38px;
        }

        .pw-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 2px;
            display: flex;
            align-items: center;
        }

        .pw-toggle img {
            width: 18px;
            height: 18px;
            opacity: 0.5;
        }

        .pw-toggle:hover img {
            opacity: 0.8;
        }

        /* Login button */
        .login-btn {
            width: 100%;
            background: #9b3a20;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            padding: 10px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 4px;
            transition: background 0.15s;
        }

        .login-btn:hover {
            background: #7f2f19;
        }

        .login-btn img {
            width: 16px;
            height: 16px;
        }

        /* Footer */
        .footer {
            font-size: 16px;
            color: #948577;
            text-align: center;
            margin-top: 16px;
        }
    </style>
</head>

<body>

    <div class="login-wrapper">

        {{-- Left Panel --}}
        <div class="left-panel">
            {{-- Top-left stripes --}}
            <div class="stripe stripe-tl-1"></div>
            <div class="stripe stripe-tl-2"></div>
            {{-- Bottom-right stripes --}}
            <div class="stripe stripe-br-1"></div>
            <div class="stripe stripe-br-2"></div>

            <div class="logo-wrap">
                <img src="{{ asset('icons/partner_Company_Logo 2.png') }}" alt="Junior's Laundry Cafe Logo">
            </div>

            <div class="brand-name">Juniors<br>Laundry Cafe</div>
            <div class="accent-line"></div>
            <div class="brand-tagline">Point of Sale &amp; Inventory System</div>
        </div>

        {{-- Right Panel --}}
        <div class="right-panel">
            <div class="login-card">
                <div class="login-title">Welcome back!</div>
                <div class="login-subtitle">Log in to continue to the system</div>

                {{-- Session Status --}}
                @if (session('status'))
                <div class="error-alert">{{ session('status') }}</div>
                @endif

                {{-- Validation Errors --}}
                @if ($errors->any())
                <div class="error-alert">
                    {{ $errors->first() }}
                </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    {{-- Username / Email --}}
                    <div class="field">
                        <label class="field-label" for="email">Email</label>
                        <input
                            id="email"
                            class="field-input {{ $errors->has('email') ? 'error' : '' }}"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="Enter your username"
                            required
                            autofocus
                            autocomplete="username">
                        @error('email')
                        <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="field">
                        <label class="field-label" for="password">Password</label>
                        <div class="pw-wrap">
                            <input
                                id="password"
                                class="field-input {{ $errors->has('password') ? 'error' : '' }}"
                                type="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password">
                            <button type="button" class="pw-toggle" onclick="togglePassword()">
                                <img id="eye-icon" src="{{ asset('icons/icons_eye.png') }}" alt="Show password">
                            </button>
                        </div>
                        @error('password')
                        <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Submit --}}
                    <button type="submit" class="login-btn">
                        <img src="{{ asset('icons/icons_log-in.png') }}" alt="">
                        Log In
                    </button>
                </form>
            </div>

            <div class="footer">Junior's Laundry Cafe &copy; {{ date('Y') }}</div>
        </div>

    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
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