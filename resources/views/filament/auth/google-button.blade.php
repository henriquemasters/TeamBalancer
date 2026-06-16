<div class="mt-2">
    {{-- Divisor "ou" --}}
    <div class="flex items-center gap-3 my-4">
        <div class="flex-1 h-px bg-gray-200 dark:bg-white/10"></div>
        <span class="text-xs text-gray-400 dark:text-gray-500 font-medium uppercase tracking-wide">ou</span>
        <div class="flex-1 h-px bg-gray-200 dark:bg-white/10"></div>
    </div>

    {{-- Botão Google --}}
    <a
        href="{{ route('auth.google.redirect', ['source' => 'admin']) }}"
        class="
            flex items-center justify-center gap-3 w-full
            rounded-lg border border-gray-300 dark:border-white/10
            bg-white dark:bg-white/5
            px-4 py-2.5
            text-sm font-medium text-gray-700 dark:text-gray-200
            shadow-sm
            transition hover:bg-gray-50 dark:hover:bg-white/10
            focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-1
        "
    >
        {{-- Ícone SVG oficial do Google --}}
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 48 48"
            width="20"
            height="20"
            style="display:block; flex-shrink:0;"
            aria-hidden="true"
        >
            <path fill="#4285F4" d="M24 9.5c3.14 0 5.95 1.08 8.17 2.85l6.09-6.09C34.46 3.04 29.5 1 24 1 14.82 1 7.07 6.48 3.53 14.24l7.1 5.52C12.28 13.53 17.67 9.5 24 9.5z"/>
            <path fill="#34A853" d="M46.1 24.55c0-1.64-.15-3.22-.42-4.73H24v8.96h12.42c-.54 2.87-2.18 5.3-4.65 6.94l7.19 5.59C43.24 37.3 46.1 31.38 46.1 24.55z"/>
            <path fill="#FBBC05" d="M10.63 28.24A14.6 14.6 0 0 1 9.5 24c0-1.48.25-2.9.63-4.24l-7.1-5.52A23.94 23.94 0 0 0 0 24c0 3.87.92 7.53 2.53 10.76l7.1-5.52z" />
            <path fill="#EA4335" d="M24 47c5.5 0 10.12-1.82 13.5-4.95l-7.19-5.59c-1.82 1.23-4.16 1.95-6.31 1.95-6.33 0-11.72-4.03-13.37-9.76l-7.1 5.52C7.07 41.52 14.82 47 24 47z"/>
            <path fill="none" d="M0 0h48v48H0z"/>
        </svg>

        Entrar com Google
    </a>

    {{-- Mensagem de conta pendente após tentativa --}}
    @error('google')
        <p class="mt-3 text-sm text-center text-danger-600 dark:text-danger-400 font-medium">
            {{ $message }}
        </p>
    @enderror

    @error('status')
        <p class="mt-3 text-sm text-center text-warning-600 dark:text-warning-400 font-medium">
            {{ $message }}
        </p>
    @enderror
</div>
