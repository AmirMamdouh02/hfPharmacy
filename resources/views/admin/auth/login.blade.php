@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('admin.auth_title') }} | {{ __('admin.brand') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">

    @if ($isRtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/admin/css/admin.css') }}?v={{ filemtime(public_path('assets/admin/css/admin.css')) }}" rel="stylesheet">
</head>
<body>

<main class="login-page">
    <div class="container">
        <section class="min-vh-100 d-flex flex-column align-items-center justify-content-center py-4">
            <div class="row justify-content-center w-100">
                <div class="col-xl-9 col-lg-10 col-md-8 d-flex flex-column align-items-center justify-content-center">

                    <div class="d-flex justify-content-between align-items-center w-100 py-4">
                        <a href="{{ route('admin.login') }}" class="logo d-flex align-items-center w-auto">
                            <span class="logo-mark"><i class="bi bi-capsule-pill"></i></span>
                            <span>{{ __('admin.brand') }}</span>
                        </a>
                        @if ($isRtl)
                            <a class="lang-pill" href="{{ route('lang.switch', 'en') }}">EN</a>
                        @else
                            <a class="lang-pill" href="{{ route('lang.switch', 'ar') }}">ع</a>
                        @endif
                    </div>

                    <div class="card login-split mb-3 w-100">
                        <div class="row g-0">
                        <div class="col-lg-6 d-none d-lg-flex login-perks">
                            <span class="lp-mark"><i class="bi bi-capsule-pill"></i></span>
                            <h2 class="h4 fw-bold">{{ __('admin.login_perks_title') }}</h2>
                            <ul>
                                <li><i class="bi bi-cart-check"></i> {{ __('admin.login_perk_orders') }}</li>
                                <li><i class="bi bi-file-earmark-medical"></i> {{ __('admin.login_perk_rx') }}</li>
                                <li><i class="bi bi-box-seam"></i> {{ __('admin.login_perk_stock') }}</li>
                                <li><i class="bi bi-bar-chart-line"></i> {{ __('admin.login_perk_reports') }}</li>
                            </ul>
                        </div>
                        <div class="col-lg-6">
                        <div class="card-body px-4 px-lg-5">

                            <div class="pt-4 pb-2">
                                <h5 class="card-title text-center pb-0 fs-4">{{ __('admin.auth_heading') }}</h5>
                                <p class="text-center small text-muted">{{ __('admin.auth_subheading') }}</p>
                            </div>

                            <form class="row g-3" method="POST" action="{{ route('admin.login.store') }}" novalidate>
                                @csrf

                                @error('login')
                                    <div class="col-12">
                                        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 mb-0 small" role="alert">
                                            <i class="bi bi-exclamation-octagon"></i>
                                            <span>{{ $message }}</span>
                                        </div>
                                    </div>
                                @enderror

                                <div class="col-12">
                                    <label for="login" class="form-label">{{ __('admin.auth_login_field') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                                        <input type="text" name="login" id="login" dir="ltr"
                                               class="form-control @error('login') is-invalid @enderror"
                                               value="{{ old('login') }}" autocomplete="username" required autofocus>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="password" class="form-label">{{ __('admin.auth_password') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password" name="password" id="password" dir="ltr"
                                               class="form-control @error('password') is-invalid @enderror"
                                               autocomplete="current-password" required>
                                        <button class="btn btn-outline-secondary toggle-password" type="button" tabindex="-1"
                                                aria-label="{{ __('admin.auth_show_password') }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
                                        <label class="form-check-label" for="remember">{{ __('admin.auth_remember') }}</label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button class="btn btn-primary w-100" type="submit">
                                        <i class="bi bi-box-arrow-in-right me-1"></i> {{ __('admin.auth_submit') }}
                                    </button>
                                </div>
                            </form>

                        </div>
                        </div>
                        </div>
                    </div>

                    <div class="small text-muted text-center">
                        &copy; {{ date('Y') }} {{ __('admin.brand') }}. {{ __('admin.rights') }}
                    </div>

                </div>
            </div>
        </section>
    </div>
</main>

<script>
    document.querySelector('.toggle-password').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
</script>
</body>
</html>
