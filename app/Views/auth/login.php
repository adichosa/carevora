<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#073b60">
    <title>Sign in · Carevora</title>
    <link rel="icon" href="<?= base_url('images/favicon.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= base_url('css/adminlte.min.css') ?>">
    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background:
                radial-gradient(circle at 12% 10%, #0d718050, transparent 32%),
                linear-gradient(135deg, #082f4d, #0b586d 60%, #087a7d);
        }

        .login-box { width: min(460px, 100%); }
        .login-card { overflow: hidden; border: 0; border-radius: 18px; box-shadow: 0 24px 70px #001d2f55; }
        .brand-area { padding: 25px 28px 14px; text-align: center; background: #fff; }
        .brand-area img { width: min(260px, 80%); height: auto; }
        .login-card-body { padding: 12px 34px 34px; }
        .login-title { margin: 0; color: #163b52; font-size: 1.35rem; font-weight: 700; }
        .login-description { margin: 7px 0 25px; color: #71838e; }
        .form-label { color: #29465a; font-weight: 600; }
        .form-control { min-height: 48px; border-radius: 8px; }
        .form-control:focus { border-color: #0ca8a5; box-shadow: 0 0 0 .2rem #0ca8a525; }
        .password-wrap { position: relative; }
        .password-wrap .form-control { padding-right: 68px; }
        .password-toggle {
            position: absolute;
            top: 50%;
            right: 8px;
            padding: 5px 8px;
            border: 0;
            border-radius: 6px;
            color: #557180;
            background: transparent;
            font-size: .8rem;
            transform: translateY(-50%);
        }
        .password-toggle:hover { color: #087f83; background: #eff8f7; }
        .sign-in-button {
            min-height: 48px;
            border: 0;
            border-radius: 8px;
            background: linear-gradient(100deg, #075072, #078d91);
            font-weight: 700;
        }
        .sign-in-button:hover { filter: brightness(1.06); }
        .login-footnote { margin: 22px 0 0; color: #82949e; font-size: .78rem; text-align: center; }

        @media (max-width: 480px) {
            body { padding: 16px; }
            .login-card-body { padding: 10px 24px 28px; }
            .brand-area { padding-top: 21px; }
        }
    </style>
</head>
<body>
    <main class="login-box">
        <section class="card login-card" aria-labelledby="login-title">
            <div class="brand-area">
                <img src="<?= base_url('images/logo.png') ?>" alt="Carevora — Smarter Clinics. Better Care.">
            </div>

            <div class="card-body login-card-body">
                <h1 class="login-title" id="login-title">Sign in to your workspace</h1>
                <p class="login-description">Use your Carevora account to continue.</p>

                <?php if ($error = session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
                <?php endif ?>

                <form method="post" action="<?= site_url('login') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input
                            class="form-control"
                            id="email"
                            name="email"
                            type="email"
                            value="<?= esc(old('email')) ?>"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="password">Password</label>
                        <div class="password-wrap">
                            <input
                                class="form-control"
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="password-toggle" type="button" data-password-toggle aria-label="Show password">
                                Show
                            </button>
                        </div>
                    </div>

                    <?php if ($turnstileEnabled): ?><div class="mb-3 d-flex justify-content-center"><div class="cf-turnstile" data-sitekey="<?= esc($turnstileSiteKey) ?>"></div></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif ?>
                    <button class="btn btn-primary sign-in-button w-100" type="submit">Sign in</button>
                </form>

                <p class="login-footnote">Secure access for your care team</p>
            </div>
        </section>
    </main>

    <script>
        const toggle = document.querySelector('[data-password-toggle]');
        const password = document.getElementById('password');

        toggle.addEventListener('click', () => {
            const showPassword = password.type === 'password';
            password.type = showPassword ? 'text' : 'password';
            toggle.textContent = showPassword ? 'Hide' : 'Show';
            toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        });
    </script>
</body>
</html>
