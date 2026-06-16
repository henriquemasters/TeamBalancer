<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login do membro - FamilyFund</title>
    @vite(['resources/css/app.css'])
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f5f7fb;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --primary: #2563eb;
            --warning: #b45309;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f172a;
                --card: #111827;
                --text: #e5e7eb;
                --muted: #9ca3af;
                --border: #1f2937;
                --primary: #60a5fa;
                --warning: #f59e0b;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: Gotham, Segoe UI, Roboto, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            padding: 24px;
        }
        .card {
            width: min(440px, 100%);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .title {
            margin: 0 0 8px;
            font-size: 1.35rem;
            color: #007a52;
        }
        .subtitle {
            margin: 0 0 18px;
            color: var(--muted);
            line-height: 1.45;
            font-size: 0.95rem;
        }
        .google-btn {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 11px 14px;
            font-weight: 600;
            transition: background-color .18s ease;
        }
        .google-btn:hover {
            background: rgba(148, 163, 184, 0.12);
        }
        .hint {
            margin-top: 14px;
            font-size: 0.82rem;
            color: var(--muted);
            text-align: center;
        }
        .warning {
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            background: rgba(245, 158, 11, 0.12);
            color: var(--warning);
            font-size: 0.9rem;
        }
        .admin-link {
            margin-top: 18px;
            text-align: center;
            font-size: 0.9rem;
        }
        .admin-link a {
            color: var(--primary);
            text-decoration: none;
        }
        .admin-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <main class="card">
        <h1 class="title font-bold">Acesso do membro</h1>
        <p class="subtitle">
            Para participar das vaquinhas familiares, entre com sua Conta Google.
        </p>
        <a class="google-btn" href="{{ route('auth.google.redirect') }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="20" height="20" aria-hidden="true">
                <path fill="#4285F4" d="M24 9.5c3.14 0 5.95 1.08 8.17 2.85l6.09-6.09C34.46 3.04 29.5 1 24 1 14.82 1 7.07 6.48 3.53 14.24l7.1 5.52C12.28 13.53 17.67 9.5 24 9.5z"/>
                <path fill="#34A853" d="M46.1 24.55c0-1.64-.15-3.22-.42-4.73H24v8.96h12.42c-.54 2.87-2.18 5.3-4.65 6.94l7.19 5.59C43.24 37.3 46.1 31.38 46.1 24.55z"/>
                <path fill="#FBBC05" d="M10.63 28.24A14.6 14.6 0 0 1 9.5 24c0-1.48.25-2.9.63-4.24l-7.1-5.52A23.94 23.94 0 0 0 0 24c0 3.87.92 7.53 2.53 10.76l7.1-5.52z" />
                <path fill="#EA4335" d="M24 47c5.5 0 10.12-1.82 13.5-4.95l-7.19-5.59c-1.82 1.23-4.16 1.95-6.31 1.95-6.33 0-11.72-4.03-13.37-9.76l-7.1 5.52C7.07 41.52 14.82 47 24 47z"/>
                <path fill="none" d="M0 0h48v48H0z"/>
            </svg>
            Entrar com Google
        </a>
        @if ($errors->has('google'))
            <div class="warning">{{ $errors->first('google') }}</div>
        @endif
        @if ($errors->has('status'))
            <div class="warning">{{ $errors->first('status') }}</div>
        @endif
        <p class="hint">
            Primeiro acesso? Sua conta ficara pendente ate aprovacao do super admin.
        </p>
        {{-- <p class="admin-link">
            E super admin? <a href="{{ route('filament.admin.auth.login') }}">Acesse o login administrativo</a>
        </p> --}}
    </main>
</body>
</html>
