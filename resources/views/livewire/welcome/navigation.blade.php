<nav class="flex items-center justify-center gap-3">
    @auth
        <a
            href="{{ url('/dashboard') }}"
            class="btn-primary"
        >
            Dashboard
        </a>
    @else
        <a
            href="{{ route('login') }}"
            class="btn-primary"
        >
            Log in
        </a>

        @if (Route::has('register'))
            <a
                href="{{ route('register') }}"
                class="btn-secondary"
            >
                Register
            </a>
        @endif
    @endauth
</nav>
