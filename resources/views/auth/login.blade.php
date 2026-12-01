<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — {{ config('webgis.app_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/citanduy.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>

<body>
    @include('webgis.partials.icons')

    <main class="auth">
        {{-- ============ Panel kiri: identitas & citra peta ============ --}}
        <section class="auth-hero" aria-hidden="true">
            {{-- mosaik citra satelit wilayah Citanduy (zoom 9) --}}
            <div class="auth-tiles">
                @foreach ([265, 266, 267] as $y)
                    @foreach ([408, 409, 410] as $x)
                        <img src="https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/9/{{ $y }}/{{ $x }}" alt="" loading="lazy">
                    @endforeach
                @endforeach
            </div>
            <div class="auth-grid"></div>

            <div class="auth-hero-content">
                <span class="auth-logo"><img src="{{ asset('img/citanduy.png') }}" alt="Logo BBWS Citanduy"></span>

                <div class="auth-hero-text">
                    <h1>{{ config('webgis.app_name') }}</h1>
                    <p>{{ config('webgis.app_full_name') }}</p>
                </div>

                <ul class="auth-features">
                    <li><span class="dot" style="background:#2563eb"></span>Data infrastruktur sumber daya air</li>
                    <li><span class="dot" style="background:#16a34a"></span>Air baku, irigasi &amp; jaringan sungai</li>
                    <li><span class="dot" style="background:#ef4444"></span>Pelaporan bencana dengan geotagging</li>
                </ul>
            </div>

            <div class="auth-coord">7°12′35″ S &nbsp;·&nbsp; 108°14′16″ E &nbsp;·&nbsp; WGS84</div>
        </section>

        {{-- ============ Panel kanan: form ============ --}}
        <section class="auth-panel">
            <div class="auth-card">
                <div class="auth-mobile-brand">
                    <span class="auth-logo auth-logo--sm"><img src="{{ asset('img/citanduy.png') }}" alt="Logo BBWS Citanduy"></span>
                    <div>
                        <strong>{{ config('webgis.app_name') }}</strong>
                        <small>{{ config('webgis.app_full_name') }}</small>
                    </div>
                </div>

                <h2>Masuk</h2>
                <p class="auth-sub">Gunakan akun yang diberikan administrator.</p>

                @if ($errors->any())
                    <div class="auth-alert" role="alert">
                        <svg class="ic"><use href="#i-info" /></svg>
                        {{-- gagal login (username & password terisi tapi tidak cocok) --}}
                        <span>{{ old('username') && $errors->has('username') ? 'Username atau password salah.' : $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="auth-form" novalidate>
                    @csrf

                    <label class="auth-field">
                        <span>Username</span>
                        <div class="auth-input">
                            <svg class="ic"><use href="#i-user" /></svg>
                            <input id="username" type="text" name="username" value="{{ old('username') }}"
                                required autofocus autocomplete="username" placeholder="Masukkan username"
                                @error('username') aria-invalid="true" @enderror>
                        </div>
                    </label>

                    <label class="auth-field">
                        <span>Password</span>
                        <div class="auth-input">
                            <svg class="ic"><use href="#i-lock" /></svg>
                            <input id="password" type="password" name="password" required
                                autocomplete="current-password" placeholder="Masukkan password"
                                @error('password') aria-invalid="true" @enderror>
                            <button type="button" class="auth-eye" id="toggle-password" title="Tampilkan password">
                                <svg class="ic"><use href="#i-eye" /></svg>
                            </button>
                        </div>
                    </label>

                    <div class="auth-row">
                        <label class="auth-remember">
                            <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat saya</span>
                        </label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="auth-link">Lupa password?</a>
                        @endif
                    </div>

                    <button type="submit" class="auth-submit">
                        Masuk
                        <svg class="ic"><use href="#i-arrow-right" /></svg>
                    </button>
                </form>

                <p class="auth-foot">&copy; {{ date('Y') }} {{ config('webgis.app_name') }}</p>
            </div>
        </section>
    </main>

    <script>
        document.getElementById('toggle-password').addEventListener('click', function () {
            const input = document.getElementById('password');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            this.title = show ? 'Sembunyikan password' : 'Tampilkan password';
            this.classList.toggle('is-on', show);
        });
    </script>
</body>

</html>
