<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — CMS KSPPS Nur Insani</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('AdminLTE/plugins/fontawesome-free/css/all.min.css') }}">

    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }

        /* Latar Belakang: Soft Mesh + Architectural Dot Grid */
        body {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 28px 20px;
            background-color: #f1f5f3;
            background-image:
                radial-gradient(at 12% 18%, rgba(16, 185, 129, 0.14) 0px, transparent 48%),
                radial-gradient(at 88% 82%, rgba(13, 148, 136, 0.14) 0px, transparent 50%),
                radial-gradient(at 78% 12%, rgba(5, 150, 105, 0.08) 0px, transparent 42%),
                radial-gradient(rgba(15, 81, 50, 0.11) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 24px 24px;
            overflow-x: hidden;
        }

        /* Aksen Garis Atas */
        .top-accent {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #064e3b 0%, #10b981 50%, #0d9488 100%);
            z-index: 10;
        }

        /* Kartu Login Tunggal Melayang */
        .auth-shell {
            width: 100%;
            max-width: 450px;
            background: #ffffff;
            border-radius: 22px;
            padding: 38px 36px 28px 36px;
            box-shadow:
                0 24px 60px -12px rgba(6, 78, 59, 0.14),
                0 4px 16px -4px rgba(15, 23, 42, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.9);
            position: relative;
            z-index: 2;
        }

        .brand-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .brand-bar img {
            width: 44px;
            height: 44px;
            object-fit: contain;
        }

        .brand-bar-text {
            display: flex;
            flex-direction: column;
        }

        .brand-bar-name {
            font-size: 15.5px;
            font-weight: 800;
            color: #064e3b;
            letter-spacing: 0.3px;
            line-height: 1.2;
        }

        .brand-bar-tag {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .form-heading {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.4px;
            margin-bottom: 6px;
        }

        .form-subheading {
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 26px;
            line-height: 1.5;
        }

        .alert-box {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            margin-bottom: 18px;
            display: flex;
            align-items: flex-start;
            gap: 9px;
            line-height: 1.45;
        }

        .alert-danger {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .alert-success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
        }

        .field-group {
            margin-bottom: 18px;
        }

        .field-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 7px;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 14px;
            pointer-events: none;
            transition: color 0.15s ease;
        }

        .field-input {
            width: 100%;
            height: 46px;
            padding: 10px 14px 10px 42px;
            font-size: 13.5px;
            font-family: inherit;
            color: #0f172a;
            background-color: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            outline: none;
            transition: all 0.18s ease;
        }

        .field-input.has-toggle {
            padding-right: 44px;
        }

        .field-input::placeholder {
            color: #94a3b8;
        }

        .field-input:focus {
            background-color: #ffffff;
            border-color: #059669;
            box-shadow: 0 0 0 4px rgba(5, 150, 105, 0.12);
        }

        .input-shell:focus-within .input-icon {
            color: #059669;
        }

        .field-input.is-invalid {
            border-color: #ef4444;
            background-color: #fffafa;
        }

        .field-input.is-invalid:focus {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.12);
        }

        .toggle-btn {
            position: absolute;
            right: 10px;
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 6px 8px;
            font-size: 14px;
            border-radius: 6px;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .toggle-btn:hover {
            color: #0f172a;
            background-color: #e2e8f0;
        }

        .error-msg {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            color: #dc2626;
        }

        .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 4px 0 24px 0;
            font-size: 13px;
        }

        .remember-check {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }

        .remember-check input[type="checkbox"] {
            accent-color: #059669;
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .forgot-link {
            color: #059669;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.15s ease;
        }

        .forgot-link:hover {
            color: #047857;
            text-decoration: underline;
        }

        .submit-btn {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #065f46 0%, #059669 100%);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            box-shadow: 0 8px 20px -4px rgba(5, 150, 105, 0.42);
            transition: transform 0.14s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .submit-btn:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
            box-shadow: 0 12px 24px -4px rgba(5, 150, 105, 0.48);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.75;
            cursor: not-allowed;
            transform: none;
        }

        .form-footer {
            margin-top: 26px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
            font-size: 11.5px;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        @media (max-width: 480px) {
            .auth-shell {
                padding: 28px 22px 22px 22px;
                border-radius: 18px;
            }
        }
    </style>
</head>

<body>
    <div class="top-accent"></div>

    <main class="auth-shell">
        <div class="brand-bar">
            <img src="{{ asset('images/logo-ni-green.png') }}" alt="Logo KSPPS Nur Insani">
            <div class="brand-bar-text">
                <span class="brand-bar-name">KSPPS NUR INSANI</span>
                <span class="brand-bar-tag">Cost Management System</span>
            </div>
        </div>

        <h1 class="form-heading">Masuk ke Akun Anda</h1>
        <p class="form-subheading">Silakan masukkan email dan kata sandi terdaftar untuk mengakses sistem.</p>

        @if (session('status'))
            <div class="alert-box alert-success">
                <i class="fas fa-check-circle" style="margin-top: 2px;"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="alert-box alert-danger">
                <i class="fas fa-exclamation-circle" style="margin-top: 2px;"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" id="loginForm">
            @csrf

            <div class="field-group">
                <label for="email" class="field-label">Alamat Email</label>
                <div class="input-shell">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="field-input @error('email') is-invalid @enderror"
                        placeholder="nama@nurinsani.co.id"
                        autocomplete="username"
                        required
                        autofocus>
                </div>
                @error('email')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="field-group">
                <label for="password" class="field-label">Kata Sandi</label>
                <div class="input-shell">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password"
                        id="password"
                        name="password"
                        class="field-input has-toggle @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required>
                    <button type="button" class="toggle-btn" id="togglePassword" aria-label="Tampilkan atau sembunyikan kata sandi">
                        <i class="fas fa-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
                @error('password')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-meta">
                <label class="remember-check" for="remember">
                    <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="forgot-link">Lupa kata sandi?</a>
                @endif
            </div>

            <button type="submit" class="submit-btn" id="btnLogin">
                <span>Masuk ke Sistem</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <footer class="form-footer">
            <span>&copy; {{ date('Y') }} KSPPS Nur Insani</span>
            <span>CMS Internal</span>
        </footer>
    </main>

    <script>
        (function () {
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePasswordIcon');

            if (toggleBtn && passwordInput && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    toggleIcon.classList.toggle('fa-eye', !isPassword);
                    toggleIcon.classList.toggle('fa-eye-slash', isPassword);
                });
            }

            const loginForm = document.getElementById('loginForm');
            const btnLogin = document.getElementById('btnLogin');
            if (loginForm && btnLogin) {
                loginForm.addEventListener('submit', function () {
                    btnLogin.disabled = true;
                    btnLogin.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Memproses...</span>';
                });
            }
        })();
    </script>
</body>

</html>
