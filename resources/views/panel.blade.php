<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Panel') · Bengkel Motor</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/panel.css') }}">
@stack('styles')
</head>
<body class="panel">
@php
  $pengguna = auth()->user();
  $peran = $pengguna->role;

  // [label, nama rute, pola rute aktif, ikon]
  $menu = [
    ['Ringkasan', 'admin.dashboard',    'admin.dashboard',   'dashboard'],
    ['Servis',    'admin.servis.index', 'admin.servis.*',    'wrench'],
    ['Langganan', 'admin.langganan.index', 'admin.langganan.*', 'star'],
  ];
  if ($peran === 'owner') {
    $menu[] = ['Pengguna',  'admin.pengguna.index', 'admin.pengguna.*', 'users'];
    $menu[] = ['Reset Sandi', 'admin.reset.index', 'admin.reset.*', 'key'];
    $menungguReset = \App\Models\PermintaanResetSandi::menunggu()->count();
    $menu[] = ['Audit Log', 'admin.audit.index',    'admin.audit.*',    'shield'];
  }
  if (\Illuminate\Support\Facades\Gate::allows('buat-cadangan')) {
    $menu[] = ['Cadangan', 'admin.cadangan.index', 'admin.cadangan.*', 'database'];
  }

  $labelPeran = ['owner' => 'Owner', 'admin' => 'Admin', 'teknisi' => 'Teknisi'][$peran] ?? $peran;
  $kata = preg_split('/\s+/', trim($pengguna->name)) ?: [];
  $inisial = mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
  $judulHalaman = trim($__env->yieldContent('judul')) ?: trim($__env->yieldContent('title'));
@endphp

<aside class="sisi">
  <a class="merek" href="{{ route('admin.dashboard') }}">
    <span class="merek-logo">{!! \App\Support\Ikon::svg('wrench', 22) !!}</span>
    <span><b>Bengkel Motor</b><small>Panel pengelola</small></span>
  </a>

  <nav class="menu" aria-label="Menu utama">
    @foreach($menu as [$label, $rute, $pola, $ikon])
      <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'aktif' : '' }}" @if(request()->routeIs($pola)) aria-current="page" @endif>
        {!! \App\Support\Ikon::svg($ikon, 19) !!}<span>{{ $label }}</span>
        @if($rute === 'admin.reset.index' && ($menungguReset ?? 0) > 0)<span class="lencana">{{ $menungguReset }}</span>@endif
      </a>
    @endforeach
  </nav>

  <div class="sisi-bawah">
    <div class="kartu-user">
      <span class="avatar">{{ $inisial }}</span>
      <div><b>{{ $pengguna->name }}</b><small>{{ $labelPeran }}</small></div>
    </div>
    <a class="tautan-sisi" href="{{ route('home') }}" target="_blank" rel="noopener">{!! \App\Support\Ikon::svg('globe', 18) !!}<span>Lihat website</span></a>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="tautan-sisi" type="submit">{!! \App\Support\Ikon::svg('logout', 18) !!}<span>Keluar</span></button>
    </form>
  </div>
</aside>

<main class="isi">
  <header class="kepala">
    <div>
      <h1>{{ $judulHalaman }}</h1>
      @hasSection('sub')<p>@yield('sub')</p>@endif
    </div>
    <div class="kepala-aksi">
      @if($peran === 'teknisi')
        <span class="chip-info" title="Teknisi dapat melihat data tetapi tidak dapat mengubahnya">{!! \App\Support\Ikon::svg('eye', 15) !!}Mode lihat saja</span>
      @endif
      <span class="chip-tgl">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
      @yield('aksi')
    </div>
  </header>

  @if(session('peringatan'))
    <p class="chip-info" role="alert" style="margin:0 0 16px;border-radius:12px">{{ session('peringatan') }}</p>
  @endif

  @yield('content')
</main>

@if(session('ok'))
  <div class="toast" data-toast role="status"><span>{{ session('ok') }}</span><button type="button" aria-label="Tutup">&times;</button></div>
@endif
<script>
  document.querySelectorAll('[data-toast]').forEach(function (t) {
    var tutup = function () { t.classList.add('hilang'); setTimeout(function () { t.remove(); }, 450); };
    setTimeout(tutup, 5000);
    var b = t.querySelector('button'); if (b) b.addEventListener('click', tutup);
  });
</script>
<script>
  (function () {
    function notifikasiSalin(berhasil) {
      var sebelumnya = document.getElementById('notifikasi-salin-kode');
      if (sebelumnya) sebelumnya.remove();

      var toast = document.createElement('div');
      toast.id = 'notifikasi-salin-kode';
      toast.className = 'toast';
      toast.setAttribute('role', 'status');

      var pesan = document.createElement('span');
      pesan.textContent = berhasil ? 'Kode servis berhasil disalin.' : 'Kode servis gagal disalin.';
      toast.appendChild(pesan);

      var tutup = document.createElement('button');
      tutup.type = 'button';
      tutup.setAttribute('aria-label', 'Tutup notifikasi');
      tutup.textContent = '×';
      toast.appendChild(tutup);
      document.body.appendChild(toast);

      var sembunyikan = function () {
        toast.classList.add('hilang');
        setTimeout(function () { toast.remove(); }, 450);
      };

      tutup.addEventListener('click', sembunyikan);
      setTimeout(sembunyikan, 5000);
    }

    function feedback(button, berhasil) {
      var label = button.querySelector('[data-salin-label]');
      var pesan = berhasil ? 'Kode servis disalin' : 'Gagal menyalin kode servis';
      if (label) label.textContent = berhasil ? 'Tersalin' : 'Gagal';
      button.title = pesan;
      button.setAttribute('aria-label', pesan);
      notifikasiSalin(berhasil);
      setTimeout(function () {
        if (label) label.textContent = 'Salin';
        button.title = 'Salin kode servis';
        button.setAttribute('aria-label', 'Salin kode servis');
      }, 1800);
    }

    function salinCadangan(button, kode) {
      var input = document.createElement('textarea');
      input.value = kode;
      input.setAttribute('readonly', '');
      input.style.position = 'fixed';
      input.style.opacity = '0';
      document.body.appendChild(input);
      input.select();

      var berhasil = false;
      try {
        berhasil = document.execCommand('copy');
      } catch (error) {
        berhasil = false;
      }
      input.remove();
      feedback(button, berhasil);
    }

    document.addEventListener('click', function (event) {
      var button = event.target.closest('[data-salin-kode]');
      if (!button) return;

      var kode = button.getAttribute('data-salin-kode');
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(kode)
          .then(function () { feedback(button, true); })
          .catch(function () { salinCadangan(button, kode); });
      } else {
        salinCadangan(button, kode);
      }
    });
  })();
</script>
</body>
</html>
