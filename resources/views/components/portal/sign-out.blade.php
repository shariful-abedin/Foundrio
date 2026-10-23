<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" {{ $attributes->class('inline-flex min-h-11 items-center text-[0.75rem] font-medium tracking-[0.16em] uppercase transition-colors') }}>
        Sign out
    </button>
</form>
