<nav class="lg:hidden fixed bottom-2.5 inset-x-3 z-30 rounded-2xl bg-[#081F3F]/92 backdrop-blur-xl border border-white/15 shadow-[0_12px_32px_rgba(8,31,63,0.42)] px-2 py-2 pyc-safe-bottom flex items-center justify-around text-[11px] font-semibold text-sky-200/85">
    <a href="{{ route('home') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('home') ? 'text-[#F5C542]' : 'hover:text-[#F5C542]' }}">
        <span class="text-base leading-none">🏠</span><span>Home</span>
    </a>
    <a href="{{ route('prayers') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('prayers') ? 'text-[#F5C542]' : 'hover:text-[#F5C542]' }}">
        <span class="text-base leading-none">📿</span><span>Prayers</span>
    </a>
    <a href="{{ route('readings') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('readings') ? 'text-[#F5C542]' : 'hover:text-[#F5C542]' }}">
        <span class="text-base leading-none">📖</span><span>Readings</span>
    </a>
    <a href="{{ route('books') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('books') ? 'text-[#F5C542]' : 'hover:text-[#F5C542]' }}">
        <span class="text-base leading-none">🎵</span><span>Hymnal</span>
    </a>
    <a href="{{ route('games.index') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('games.*') ? 'text-[#F5C542]' : 'hover:text-[#F5C542]' }}">
        <span class="text-base leading-none">🎮</span><span>Games</span>
    </a>
</nav>
