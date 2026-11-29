  <!-- ============ NAVBAR ============ -->
  <header>
    <nav class="ah-nav" aria-label="Navigasi utama">
      <div class="container">
        <a class="ah-brand" href="{{ route('home') }}" aria-label="Beranda DulAuto">
          <img class="ah-brand-logo" src="{{ asset('guest/images/dulauto.png') }}" alt="DulAuto Used Car Showroom">
        </a>

        <ul class="ah-nav-links ah-nav-desktop" role="list">
          <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a></li>
          <li><a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.index') ? 'active' : '' }}">Inventory</a></li>
          <li><a href="{{ route('home') }}#finance">Pembiayaan</a></li>
          <li><a href="{{ route('home') }}#services">Layanan</a></li>
          <li><a href="{{ route('home') }}#faq">FAQ</a></li>
        </ul>

        <div class="ah-nav-cta ah-nav-desktop">
          <a href="{{ route('inventory.index') }}" class="btn btn-ghost btn-sm">Lihat katalog</a>
          <a href="{{ route('home') }}#finance" class="btn btn-ah btn-sm">Simulasi angsuran</a>
          @auth
            <span class="small">{{ auth()->user()->name }} · {{ auth()->user()->role }}</span>
            @if (auth()->user()->isAdmin())
              <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">Dashboard Admin</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button class="btn btn-ghost btn-sm" type="submit">Logout</button>
            </form>
          @else
            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Login</a>
            <a href="{{ route('register') }}" class="btn btn-ah btn-sm">Daftar</a>
          @endauth
        </div>

        <button class="ah-burger" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu">
          <span></span><span></span><span></span>
        </button>
      </div>
    </nav>

    <div class="ah-overlay" aria-hidden="true"></div>
    <div class="ah-mobile-menu" id="mobileMenu" aria-label="Navigasi seluler">
      <a href="{{ route('home') }}">Beranda</a>
      <a href="{{ route('inventory.index') }}">Inventory</a>
      <a href="{{ route('home') }}#finance">Pembiayaan</a>
      <a href="{{ route('home') }}#services">Layanan</a>
      <a href="{{ route('home') }}#faq">FAQ</a>
      <hr>
      <a href="{{ route('inventory.index') }}" class="btn btn-ghost">Lihat katalog</a>
      <a href="{{ route('home') }}#finance" class="btn btn-ah">Simulasi angsuran</a>
      @auth
        <span>{{ auth()->user()->name }} · {{ auth()->user()->role }}</span>
        @if (auth()->user()->isAdmin())
          <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button class="btn btn-ghost" type="submit">Logout</button>
        </form>
      @else
        <a href="{{ route('login') }}">Login</a>
        <a href="{{ route('register') }}" class="btn btn-ah">Daftar sebagai Pelanggan</a>
      @endauth
    </div>
  </header>
