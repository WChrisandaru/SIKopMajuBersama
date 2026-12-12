@extends(
    request()->boolean('print') &&
    in_array(($page ?? null), ['laporan', 'buku-kas'], true)
        ? 'reports.print-layout'
        : 'layout'
)

@section('body')

@php
    $money = fn($v) => 'Rp ' . number_format($v, 0, ',', '.');
    $operator = auth()->user()->role === 'bendahara';

    $nav = [
        'dashboard' => ['◈', 'Dashboard'],
        'anggota' => ['♧', 'Anggota'],
        'tagihan' => ['▤', 'Tagihan'],
        'pembayaran' => ['↗', 'Pembayaran'],
        'simpanan' => ['▣', 'Simpanan'],
        'pinjaman' => ['⇄', 'Pinjaman'],
        'arisan' => ['◎', 'Arisan'],
        'arisan-emas' => ['◇', 'Arisan Emas'],
        'buku-kas' => ['▥', 'Buku Kas'],
        'laporan' => ['▧', 'Laporan'],
    ];
@endphp

{{-- ========================================= --}}
{{-- TAMPILAN CETAK KHUSUS LAPORAN --}}
{{-- ========================================= --}}

@if(
    request()->boolean('print') &&
    in_array($page, ['laporan', 'buku-kas'], true)
)

    @include('reports.print-content')

@else

{{-- ========================================= --}}
{{-- SIDEBAR --}}
{{-- ========================================= --}}

<aside class="sidebar">

    <a class="brand" href="/dashboard">
        <b class="mark">M</b>

        <span>
            Maju Bersama
            <small>KOPERASI CD BETHESDA</small>
        </span>
    </a>

    <div class="workspace">
        <i class="dot"></i>
        Ruang kerja koperasi
        <span>⌄</span>
    </div>

    <small class="nav-label">MENU UTAMA</small>

    <nav>
        @foreach($nav as $url => $item)

            <a
                href="/{{ $url }}"
                class="{{ $page === $url ? 'active' : '' }}"
            >
                <span>{{ $item[0] }}</span>

                {{ $item[1] }}

                @if($url === 'tagihan')
                    <em>
                        {{ $bills->whereIn('status', ['Final', 'Sebagian'])->count() }}
                    </em>
                @endif
            </a>

        @endforeach
    </nav>

    <small class="nav-label">PENGELOLAAN</small>

    <nav>
        <a href="/pengguna">♙ &nbsp; Pengguna & akses</a>
        <a href="/audit">◷ &nbsp; Jejak aktivitas</a>
        <a href="/pengaturan">⚙ &nbsp; Pengaturan</a>
    </nav>

    <div class="side-footer">
        <i class="dot"></i>
        Mode lokal
        <small>Data demonstrasi · Fase 3</small>
    </div>

</aside>

{{-- ========================================= --}}
{{-- AREA UTAMA --}}
{{-- ========================================= --}}

<div class="shell">

    <header class="topbar">

        <span>
            Koperasi
            <span class="muted">/</span>
            {{ $titles[$page] }}
        </span>

        <div class="user">

            <span class="avatar">
                {{ $operator ? 'BD' : 'KT' }}
            </span>

            <span>
                {{ auth()->user()->name }}

                <small>
                    {{ $operator ? 'Bendahara' : 'Ketua · hanya lihat' }}
                </small>
            </span>

            <form method="post" action="/logout">
                @csrf
                <button title="Keluar" class="quiet">Keluar</button>
            </form>

        </div>

    </header>

    <main>

        {{-- ========================================= --}}
        {{-- JUDUL HALAMAN --}}
        {{-- ========================================= --}}

        <div class="page-heading">

            <div>
                <div class="eyebrow">KOPERASI MAJU BERSAMA</div>

                <h1>{{ $titles[$page] }}</h1>

                <p class="muted">
                    {{ $page === 'dashboard'
                        ? 'Pantau aktivitas dan keuangan koperasi dalam satu tempat.'
                        : 'Kelola informasi dengan jelas, teratur, dan mudah ditelusuri.' }}
                </p>
            </div>

            <div class="heading-actions">

                <span class="badge">● Data demo</span>

                @if(in_array($page, ['dashboard', 'tagihan', 'laporan']))

                    <form class="inline">

                        <label class="sr-only" for="period">
                            Periode
                        </label>

                        <input
                            id="period"
                            type="month"
                            name="period"
                            value="{{ $period }}"
                        >

                        <button>Terapkan</button>

                    </form>

                @endif

            </div>

        </div>

        {{-- ========================================= --}}
        {{-- PESAN NOTIFIKASI --}}
        {{-- ========================================= --}}

        @if(session('success'))
            <div class="alert">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())

            <div class="alert error">

                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach

            </div>

        @endif

        {{-- ========================================= --}}
        {{-- DASHBOARD --}}
        {{-- ========================================= --}}

        @if($page === 'dashboard')

            <section class="welcome">

                <div>

                    <span class="eyebrow">
                        BERSAMA MEMBANGUN KESEJAHTERAAN
                    </span>

                    <h2>
                        Selamat datang, {{ $operator ? 'Bendahara' : 'Ketua' }}.
                    </h2>

                    <p>
                        Setiap transaksi tercatat. Setiap langkah lebih terarah.
                    </p>

                    <a
                        class="white-button"
                        href="{{ $operator ? '/pembayaran' : '/laporan' }}"
                    >
                        {{ $operator ? 'Catat pembayaran' : 'Lihat laporan' }} ↗
                    </a>

                </div>

                <div class="welcome-art">
                    <div>MB</div>
                    <small>MAJU BERSAMA</small>
                </div>

            </section>

            <div class="stats">

                <article>
                    <span>Saldo kas saat ini</span>
                    <b>{{ $money($cash->sum('amount')) }}</b>
                    <small>Seluruh transaksi tercatat</small>
                </article>

                <article>
                    <span>Tagihan belum lunas</span>
                    <b>
                        {{ $money($bills->whereIn('status', ['Final', 'Sebagian'])->sum('remaining')) }}
                    </b>
                    <small>
                        {{ $bills->whereIn('status', ['Final', 'Sebagian'])->count() }}
                        anggota · {{ $period }}
                    </small>
                </article>

                <article>
                    <span>Saldo pinjaman</span>
                    <b>{{ $money($loans->sum('balance')) }}</b>
                    <small>
                        {{ $loans->where('status', 'Aktif')->count() }}
                        pinjaman aktif
                    </small>
                </article>

                <article>
                    <span>Anggota aktif</span>
                    <b>
                        {{ $allMembers->where('status', 'Aktif')->count() }}
                        <i>anggota</i>
                    </b>
                    <small>Tumbuh melalui kebersamaan</small>
                </article>

            </div>

            <div class="grid">

                <section class="panel">

                    <div class="panel-heading">

                        <div>
                            <h3>Arus kas bulanan</h3>

                            <p class="muted">
                                Penerimaan dan pengeluaran · {{ substr($period, 0, 4) }}
                            </p>
                        </div>

                        <span class="badge">
                            ● Masuk &nbsp; ○ Keluar
                        </span>

                    </div>

                    <div class="chart">

                        @foreach(range(1, 12) as $month)

                            @php
                                $monthCash = $cash->filter(
                                    fn($c) =>
                                        substr($c->date, 0, 7) ===
                                        substr($period, 0, 4) . '-' .
                                        str_pad($month, 2, '0', STR_PAD_LEFT)
                                );

                                $incoming = $monthCash
                                    ->where('category', '!=', 'Saldo awal demo')
                                    ->where('amount', '>', 0)
                                    ->sum('amount');

                                $outgoing = abs(
                                    $monthCash->where('amount', '<', 0)->sum('amount')
                                );

                                $max = max(
                                    1,
                                    $cash->where('category', '!=', 'Saldo awal demo')
                                        ->sum(fn($c) => abs($c->amount))
                                );
                            @endphp

                            <div
                                class="chart-col"
                                title="Masuk {{ $money($incoming) }}, keluar {{ $money($outgoing) }}"
                            >

                                <div class="bars">

                                    <i style="height:{{ max(2, $incoming / $max * 140) }}px"></i>

                                    <i
                                        class="out"
                                        style="height:{{ max(2, $outgoing / $max * 140) }}px"
                                    ></i>

                                </div>

                                <small>
                                    {{ ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][$month - 1] }}
                                </small>

                            </div>

                        @endforeach

                    </div>

                    <p class="muted caption">
                        Saldo awal tidak termasuk arus kas.
                        Grafik mengikuti transaksi yang dicatat.
                    </p>

                </section>

                <section class="panel">

                    <h3>Akses cepat</h3>

                    <p class="muted">
                        Pekerjaan rutin, lebih ringkas.
                    </p>

                    @foreach([
                        'anggota' => 'Cari anggota & histori',
                        'tagihan' => 'Tinjau tagihan periode',
                        'buku-kas' => 'Telusuri Buku Kas',
                        'laporan' => 'Siapkan laporan'
                    ] as $link => $label)

                        <a class="quick" href="/{{ $link }}">
                            {{ $label }}
                            <span>↗</span>
                        </a>

                    @endforeach

                </section>

            </div>

            <div class="grid">

                <section class="panel">

                    <div class="panel-heading">
                        <h3>Transaksi terbaru</h3>
                        <a href="/pembayaran">Lihat semua →</a>
                    </div>

                    @forelse($payments->take(5) as $pay)

                        <a class="transaction" href="/bukti/{{ $pay->id }}">

                            <span class="avatar">↙</span>

                            <div>
                                <b>{{ $pay->name }}</b>

                                <small>
                                    {{ $pay->reference }} · {{ $pay->method }}
                                </small>
                            </div>

                            <strong>{{ $money($pay->amount) }}</strong>

                        </a>

                    @empty

                        <div class="empty">
                            Belum ada pembayaran.
                            <small>Transaksi pertama akan muncul di sini.</small>
                        </div>

                    @endforelse

                </section>

                <section class="panel">

                    <div class="panel-heading">
                        <h3>Perlu perhatian</h3>
                        <span class="badge amber">Jatuh tempo</span>
                    </div>

                    @php
                        $todayDue = now('Asia/Jakarta')->toDateString();
                        $lateCount = 0;
                    @endphp

                    @foreach($loans->where('status', 'Aktif') as $loan)

                        @php
                            $lateItems = $loan->managed
                                ? $business['items']
                                    ->where('loan_id', $loan->id)
                                    ->where('waived', false)
                                    ->where('paid', false)
                                    ->where('due_date', '<', $todayDue)
                                : collect();

                            $late = $loan->managed
                                ? $lateItems->isNotEmpty()
                                : $loan->due < $todayDue;

                            $lateCount += $late ? 1 : 0;
                        @endphp

                        @if($late)

                            <div class="attention">

                                <b>{{ $loan->name }}</b>

                                <p>
                                    Pinjaman {{ $loan->type }} ·
                                    {{ $loan->managed
                                        ? 'tertunggak ' . $money($lateItems->sum('amount')) . ' sejak ' . $lateItems->min('due_date')
                                        : 'jatuh tempo ' . $loan->due }}
                                </p>

                                <a href="/pinjaman/{{ $loan->id }}">
                                    {{ $loan->managed
                                        ? 'Lihat dan bayar'
                                        : 'Saldo ' . $money($loan->balance) }}
                                    →
                                </a>

                            </div>

                        @endif

                    @endforeach

                    @if(!$lateCount)
                        <div class="empty">
                            Tidak ada pinjaman terlambat.
                        </div>
                    @endif

                    <small class="muted">
                        Posisi jatuh tempo sesuai tanggal hari ini.
                    </small>

                </section>

            </div>

        {{-- ========================================= --}}
        {{-- ANGGOTA --}}
        {{-- ========================================= --}}

        @elseif($page === 'anggota')

            @if($member)

                <section class="panel">

                    <a href="/anggota">← Semua anggota</a>

                    <h2>{{ $member->name }}</h2>

                    <p>
                        {{ $member->number }} ·
                        {{ $member->contact }} ·
                        {{ $member->status }}
                    </p>

                    <p class="muted">{{ $member->address }}</p>

                    <h3>Histori simpanan</h3>

                    <table>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Referensi pembayaran</th>
                            <th>Nominal</th>
                        </tr>

                        @foreach($savings->where('member_id', $member->id) as $s)

                            <tr>
                                <td>{{ $s->date }}</td>
                                <td>{{ $s->type }}</td>
                                <td>
                                    @if($s->payment_id)
                                        <a href="/bukti/{{ $s->payment_id }}">
                                            Bukti #{{ $s->payment_id }}
                                        </a>
                                    @else
                                        Saldo contoh
                                    @endif
                                </td>
                                <td>{{ $money($s->amount) }}</td>
                            </tr>

                        @endforeach
                    </table>

                    <h3>Kewajiban periode {{ $period }}</h3>

                    @foreach($bills->where('member_id', $member->id) as $b)

                        <p>
                            {{ $money($b->amount) }} · {{ $b->status }}

                            <a href="/pembayaran?bill={{ $b->id }}">
                                Lihat pembayaran →
                            </a>
                        </p>

                    @endforeach

                </section>

            @endif

            <section class="panel">

                <div class="panel-heading">

                    <h3>
                        {{ $member ? 'Profil anggota' : 'Daftar anggota' }}
                    </h3>

                    <div class="member-toolbar">

                        @unless($member)

                            <form class="inline">

                                <input
                                    aria-label="Cari anggota"
                                    name="q"
                                    value="{{ $q }}"
                                    placeholder="Cari nama atau nomor anggota"
                                >

                                <button>Cari</button>

                            </form>

                        @endunless

                        @if($operator)

                            @if($member)

                                <a
                                    class="button primary"
                                    href="/anggota/{{ $member->id }}?edit={{ $member->id }}"
                                >
                                    Edit anggota
                                </a>

                            @else

                                <a
                                    class="button primary"
                                    href="/anggota?create=1"
                                    @unless($editingMember) data-open-member @endunless
                                >
                                    ＋ Tambah anggota
                                </a>

                            @endif

                        @endif

                    </div>

                </div>

                @unless($member)

                    <div class="table-wrap">

                        <table>

                            <tr>
                                <th>No. anggota</th>
                                <th>Nama anggota</th>
                                <th>Kontak</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>

                            @forelse($members as $m)

                                <tr>
                                    <td>{{ $m->number }}</td>
                                    <td><b>{{ $m->name }}</b></td>
                                    <td>{{ $m->contact }}</td>

                                    <td>
                                        <span class="badge" data-status="{{ $m->status }}">
                                            {{ $m->status }}
                                        </span>
                                    </td>

                                    <td>

                                        <div class="row-actions">

                                            <a href="/anggota/{{ $m->id }}">
                                                Detail →
                                            </a>

                                            @if($operator)
                                                <a
                                                    href="{{ url('/anggota').'?'.http_build_query(['edit' => $m->id, 'q' => $q]) }}"
                                                    aria-label="Edit anggota {{ $m->name }}"
                                                >
                                                    Edit
                                                </a>
                                            @endif

                                        </div>

                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="empty">
                                        Anggota tidak ditemukan.
                                    </td>
                                </tr>

                            @endforelse

                        </table>

                    </div>

                @else

                    <p class="muted">
                        Nomor anggota: <strong>{{ $member->number }}</strong>.
                        Identitas tambahan, rekening, dan kontak darurat
                        dapat ditinjau melalui Edit anggota oleh Bendahara.
                    </p>

                @endunless

            </section>

            @if($operator)
                @include('members.drawer')
            @endif

            @if($member)
                @include('loans.member')
            @endif

        {{-- ========================================= --}}
        {{-- TAGIHAN --}}
        {{-- ========================================= --}}

        @elseif($page === 'tagihan')

            <div class="note">
                Draft awal berisi Simpanan Wajib. Tambahkan komponen lain
                sesuai kewajiban anggota sebelum finalisasi.
                Nominal contoh bukan keputusan iuran koperasi.
            </div>

            <section class="panel">

                <div class="panel-heading">
                    <h3>Tagihan periode {{ $period }}</h3>
                    <button onclick="window.print()">Cetak / PDF</button>
                </div>

                <table>

                    <tr>
                        <th>Anggota</th>
                        <th>Komponen</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>

                    @forelse($bills as $b)

                        <tr>

                            <td>
                                {{ $b->name }}
                                <small>{{ $b->number }}</small>
                            </td>

                            <td>
                                {{ $b->components }}

                                <details>

                                    <summary>Rincian komponen</summary>

                                    @foreach($business['items']->where('bill_id', $b->id) as $item)

                                        <p>
                                            {{ $item->category }} ·
                                            {{ $money($item->amount) }}

                                            @if($item->loan_id)
                                                <a href="/pinjaman/{{ $item->loan_id }}">
                                                    Pinjaman #{{ $item->loan_id }}
                                                </a>
                                            @endif

                                            @if($item->program_id)
                                                <small>
                                                    {{ $item->program_name }} ·
                                                    Pertemuan {{ $item->meeting_sequence }}
                                                </small>
                                            @endif

                                            <small>
                                                Jatuh tempo {{ $item->due_date ?? 'Belum ditetapkan' }} ·
                                                {{ $item->waived
                                                    ? 'Dibebaskan'
                                                    : ($item->paid ? 'Dibayar' : 'Belum dibayar') }}
                                            </small>
                                        </p>

                                    @endforeach

                                </details>

                            </td>

                            <td>
                                {{ $money($b->amount) }}
                                <small>Sisa {{ $money($b->remaining) }}</small>
                            </td>

                            <td>
                                <span class="badge" data-status="{{ $b->status }}">
                                    {{ $b->status }}
                                </span>
                            </td>

                            <td>
                                @if(in_array($b->status, ['Final', 'Sebagian']) && $operator)
                                    <a href="/pembayaran?bill={{ $b->id }}">
                                        Bayar →
                                    </a>
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada tagihan untuk periode ini.
                            </td>
                        </tr>

                    @endforelse

                </table>

                @if($operator)

                    <details>

                        <summary>＋ Bentuk draft tagihan</summary>

                        <form class="inline" method="post" action="/action/generate">

                            @csrf

                            <label>
                                Periode
                                <input
                                    type="month"
                                    name="period"
                                    required
                                    value="{{ $period }}"
                                >
                            </label>

                            <label>
                                Nominal simulasi (Rp)
                                <input
                                    name="amount"
                                    type="number"
                                    min="1"
                                    required
                                    value="100000"
                                >
                            </label>

                            <button type="submit" class="primary">
                                Bentuk draft
                            </button>

                        </form>

                    </details>

                    @if($bills->where('status', 'Draft')->count())

                        <form
                            action="/action/finalize"
                            method="post"
                            class="inline"
                        >

                            @csrf

                            <input
                                type="hidden"
                                name="period"
                                value="{{ $period }}"
                            >

                            <label>
                                <input type="checkbox" required>
                                Saya telah meninjau rincian tagihan.
                            </label>

                            <button type="submit" class="primary">
                                Finalisasi periode
                            </button>

                        </form>

                    @endif

                @endif

            </section>

            @include('payments.draft-components')

        {{-- ========================================= --}}
        {{-- PEMBAYARAN --}}
        {{-- ========================================= --}}

        @elseif($page === 'pembayaran')

            @if($operator)
                @include('payments.form')
            @endif

            <section class="panel">

                <h3>Riwayat pembayaran</h3>

                <table>

                    <tr>
                        <th>Referensi</th>
                        <th>Anggota</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th></th>
                    </tr>

                    @forelse($payments as $p)

                        <tr>
                            <td>{{ $p->reference }}</td>
                            <td>{{ $p->name }}</td>
                            <td>{{ $p->date }}</td>
                            <td>{{ $p->method }}</td>
                            <td>{{ $money($p->amount) }}</td>
                            <td>
                                <a href="/bukti/{{ $p->id }}">Bukti →</a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada pembayaran tercatat.
                            </td>
                        </tr>

                    @endforelse

                </table>

            </section>

        {{-- ========================================= --}}
        {{-- BUKTI PEMBAYARAN --}}
        {{-- ========================================= --}}

        @elseif($page === 'bukti')

            <section class="panel receipt">

                <div class="panel-heading">

                    <div class="brand">
                        <b class="mark">M</b>
                        Maju Bersama
                    </div>

                    <span class="badge">
                        Pembayaran terkonfirmasi
                    </span>

                </div>

                <h2>Bukti pembayaran</h2>

                <p>
                    {{ $receipt->reference }} · {{ $receipt->date }}
                </p>

                <hr>

                <h3>{{ $receipt->name }}</h3>

                <p>
                    {{ $receipt->number }} ·
                    Periode {{ $receiptItems->pluck('period')->unique()->implode(', ') }}
                </p>

                <table>

                    <tr>
                        <th>Komponen</th>
                        <th>Nominal</th>
                    </tr>

                    @foreach($receiptItems as $allocation)

                        <tr>

                            <td>

                                {{ $allocation->category }}

                                @if($allocation->loan_id)
                                    <small>
                                        Pinjaman #{{ $allocation->loan_id }}
                                    </small>
                                @endif

                                @if($allocation->program_id)
                                    <small>
                                        {{ $allocation->program_name }} ·
                                        Pertemuan {{ $allocation->meeting_sequence }}
                                    </small>
                                @endif

                                <small>
                                    Periode {{ $allocation->period }}
                                </small>

                            </td>

                            <td>{{ $money($allocation->amount) }}</td>

                        </tr>

                    @endforeach

                    <tr>
                        <th>Total pembayaran</th>
                        <th>{{ $money($receipt->amount) }}</th>
                    </tr>

                </table>

                <p>
                    Metode: {{ $receipt->method }}<br>
                    Petugas: {{ $receipt->officer }}<br>

                    Waktu pencatatan:
                    {{ $receipt->recorded_at
                        ? \Carbon\Carbon::parse($receipt->recorded_at)->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB'
                        : 'Belum tersedia untuk transaksi lama' }}
                </p>

                <small>
                    Dokumen demonstrasi · bukan bukti transaksi koperasi sebenarnya.
                </small>

                <div class="actions">

                    <button class="primary" onclick="window.print()">
                        Cetak / Simpan PDF
                    </button>

                    <a href="/pembayaran">Kembali ke pembayaran</a>

                </div>

            </section>

        {{-- ========================================= --}}
        {{-- SIMPANAN --}}
        {{-- ========================================= --}}

        @elseif($page === 'simpanan')

            <div class="stats">

                @foreach(['Pokok', 'Wajib', 'Sukarela', 'Berjangka'] as $type)

                    <article>

                        <span>Simpanan {{ $type }}</span>

                        <b>
                            {{ $money($savings->where('type', $type)->sum('amount')) }}
                        </b>

                        <small>
                            {{ $type === 'Berjangka'
                                ? 'Ketentuan perlu validasi'
                                : 'Saldo data demonstrasi' }}
                        </small>

                    </article>

                @endforeach

            </div>

            <section class="panel">

                <h3>Saldo simpanan per anggota</h3>

                <p class="muted">Saldo dihitung dari seluruh transaksi simpanan yang tercatat untuk setiap anggota.</p>

                <div class="table-wrap">
                    <table>
                        <tr>
                            <th>Anggota</th>
                            <th>Pokok</th>
                            <th>Wajib</th>
                            <th>Sukarela</th>
                            <th>Berjangka</th>
                            <th>Total saldo</th>
                        </tr>
                        @foreach($allMembers as $accountMember)
                            @php
                                $memberSavings = $savings->where('member_id', $accountMember->id);
                                $principalSavings = $memberSavings->where('type', 'Pokok')->sum('amount');
                                $mandatorySavings = $memberSavings->where('type', 'Wajib')->sum('amount');
                                $voluntarySavings = $memberSavings->where('type', 'Sukarela')->sum('amount');
                                $termSavings = $memberSavings->where('type', 'Berjangka')->sum('amount');
                            @endphp
                            <tr>
                                <td><a href="/anggota/{{ $accountMember->id }}">{{ $accountMember->number }} · {{ $accountMember->name }}</a></td>
                                <td>{{ $money($principalSavings) }}</td>
                                <td>{{ $money($mandatorySavings) }}</td>
                                <td>{{ $money($voluntarySavings) }}</td>
                                <td>{{ $money($termSavings) }}</td>
                                <td><strong>{{ $money($principalSavings + $mandatorySavings + $voluntarySavings + $termSavings) }}</strong></td>
                            </tr>
                        @endforeach
                    </table>
                </div>

            </section>

            <section class="panel">

                <h3>Histori simpanan anggota</h3>

                <p class="muted">
                    Simpanan Wajib diperbarui otomatis dari pembayaran.
                    Setoran/penarikan mandiri belum diaktifkan.
                </p>

                <table>

                    <tr>
                        <th>Anggota</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Nominal</th>
                        <th>Sumber</th>
                    </tr>

                    @foreach($savings as $s)

                        <tr>

                            <td>
                                <a href="/anggota/{{ $s->member_id }}">
                                    {{ $s->name }}
                                </a>
                            </td>

                            <td>{{ $s->type }}</td>
                            <td>{{ $s->date }}</td>
                            <td>{{ $money($s->amount) }}</td>

                            <td>
                                @if($s->payment_id)
                                    <a href="/bukti/{{ $s->payment_id }}">
                                        Pembayaran #{{ $s->payment_id }}
                                    </a>
                                @else
                                    Saldo awal demo
                                @endif
                            </td>

                        </tr>

                    @endforeach

                </table>

            </section>

        {{-- ========================================= --}}
        {{-- PINJAMAN --}}
        {{-- ========================================= --}}

        @elseif($page === 'pinjaman')

            @if($business['loan'])
                @include('loans.detail')
            @else
                @include('loans.index')
            @endif

        {{-- ========================================= --}}
        {{-- BUKU KAS DAN LAPORAN --}}
        {{-- ========================================= --}}

        @elseif($page === 'buku-kas' || $page === 'laporan')

            @php

                $filtered = $page === 'laporan'
                    ? $cash->filter(fn($c) => substr($c->date, 0, 7) === $period)
                    : $cash;

                $opening = $page === 'laporan'
                    ? $cash->filter(fn($c) => substr($c->date, 0, 7) < $period)->sum('amount')
                    : 0;

                $running = $opening;

            @endphp

            <div class="stats">

                <article>
                    <span>Saldo awal</span>
                    <b>{{ $money($opening) }}</b>
                </article>

                <article>
                    <span>Kas masuk</span>
                    <b>{{ $money($filtered->where('amount', '>', 0)->sum('amount')) }}</b>
                </article>

                <article>
                    <span>Kas keluar</span>
                    <b>
                        {{ $money(abs($filtered->where('amount', '<', 0)->sum('amount'))) }}
                    </b>
                </article>

                <article>
                    <span>Saldo akhir</span>
                    <b>{{ $money($opening + $filtered->sum('amount')) }}</b>
                </article>

            </div>

            <section class="panel">

                <div class="panel-heading">

                        <h3>
                            {{ $page === 'laporan'
                                ? 'Laporan kas · '.$period
                                : 'Mutasi kas · seluruh periode' }}
                        </h3>

                        <a
                            class="button primary"
                            href="{{ url('/'.$page).'?'.http_build_query([
                                'period' => $period,
                                'print' => 1
                            ]) }}"
                            target="_blank"
                            rel="noopener"
                        >
                            Cetak / PDF
                        </a>

                    </div>

                <div class="table-wrap">

                    <table>

                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan / petugas</th>
                            <th>Kategori</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Saldo</th>
                        </tr>

                        @forelse($filtered as $c)

                            @php
                                $running += $c->amount;
                            @endphp

                            <tr>

                                <td>{{ $c->date }}</td>

                                <td>

                                    @if($c->payment_id)

                                        <a href="/bukti/{{ $c->payment_id }}">
                                            {{ $c->description }}
                                        </a>

                                    @elseif($c->loan_id)

                                        <a href="/pinjaman/{{ $c->loan_id }}">
                                            {{ $c->description }}
                                        </a>

                                    @elseif($c->program_id)

                                        <a href="/{{ $business['programTypes']->get($c->program_id) === 'Emas' ? 'arisan-emas' : 'arisan' }}/{{ $c->program_id }}">
                                            {{ $c->description }}
                                        </a>

                                    @else

                                        {{ $c->description }}

                                    @endif

                                    <small>{{ $c->officer }}</small>

                                </td>

                                <td>{{ $c->category }}</td>

                                <td>
                                    {{ $c->amount > 0 ? $money($c->amount) : '—' }}
                                </td>

                                <td>
                                    {{ $c->amount < 0 ? $money(abs($c->amount)) : '—' }}
                                </td>

                                <td>{{ $money($running) }}</td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="empty">
                                    Tidak ada transaksi pada periode ini.
                                </td>
                            </tr>

                        @endforelse

                    </table>

                </div>

            </section>

            {{-- FORM PENGELUARAN BUKU KAS --}}

            @if($page === 'buku-kas' && $operator)

                <section class="panel">

                    <details>

                        <summary>＋ Catat pengeluaran koperasi</summary>

                        <form
                            class="form-grid"
                            method="post"
                            action="/action/expense"
                        >

                            @csrf

                            <label>
                                Tanggal
                                <input
                                    type="date"
                                    name="date"
                                    value="{{ now('Asia/Jakarta')->toDateString() }}"
                                    required
                                >
                            </label>

                            <label>
                                Kategori

                                <select name="category">
                                    <option>Operasional</option>
                                    <option>Administrasi</option>
                                    <option>Sosial</option>
                                </select>
                            </label>

                            <label>
                                Nominal (Rp)
                                <input
                                    type="number"
                                    name="amount"
                                    min="1"
                                    required
                                >
                            </label>

                            <label>
                                Keterangan
                                <input name="description" required>
                            </label>

                            <button type="submit" class="primary">
                                Simpan pengeluaran
                            </button>

                        </form>

                    </details>

                </section>

            @endif

            {{-- LAPORAN PINJAMAN DAN SHU --}}

            @if($page === 'laporan')

                @include('loans.report')

                <div class="grid">

                    <section class="panel">

                        <h3>Ringkasan kewajiban · {{ $period }}</h3>

                        <p>
                            Tagihan final belum lunas:
                            {{ $money($bills->whereIn('status', ['Final', 'Sebagian'])->sum('remaining')) }}
                        </p>

                        <p>
                            Pembayaran untuk kewajiban periode:
                            {{ $money($paymentPeriodTotal) }}
                        </p>

                        <a href="/tagihan?period={{ $period }}">
                            Telusuri tagihan →
                        </a>

                    </section>

                    <section class="panel">

                        <h3>Data pendukung SHU</h3>

                        <p class="muted">
                            Formula pembagian belum disahkan.
                            Saldo kas dan penerimaan simpanan tidak
                            diperlakukan sebagai laba atau SHU.
                        </p>

                        <a href="/simpanan">
                            Lihat data simpanan →
                        </a>

                    </section>

                </div>

            @endif

        {{-- ========================================= --}}
        {{-- ARISAN --}}
        {{-- ========================================= --}}

        @elseif(in_array($page, ['arisan', 'arisan-emas']))

            @if($business['program'])
                @include('arisan.detail')
            @else
                @include('arisan.index')
            @endif

        {{-- ========================================= --}}
        {{-- PENGGUNA --}}
        {{-- ========================================= --}}

        @elseif($page === 'pengguna')

            <section class="panel">

                <h3>Akun demonstrasi</h3>

                <p class="muted">
                    Kewenangan pengelolaan akun belum ditetapkan;
                    perubahan akun tidak diaktifkan.
                </p>

                <table>

                    <tr>
                        <th>Nama</th>
                        <th>Peran</th>
                        <th>Akses</th>
                    </tr>

                    @foreach(\Illuminate\Support\Facades\DB::table('users')->get() as $u)

                        <tr>
                            <td>{{ $u->name }}</td>
                            <td>{{ ucfirst($u->role) }}</td>

                            <td>
                                {{ $u->role === 'ketua'
                                    ? 'Monitoring dan laporan'
                                    : 'Operasional koperasi' }}
                            </td>
                        </tr>

                    @endforeach

                </table>

            </section>

        {{-- ========================================= --}}
        {{-- AUDIT --}}
        {{-- ========================================= --}}

        @elseif($page === 'audit')

            <section class="panel">

                <h3>Jejak aktivitas</h3>

                <table>

                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                    </tr>

                    @forelse(
                        \Illuminate\Support\Facades\DB::table('audit_entries')
                            ->join('users', 'users.id', '=', 'audit_entries.user_id')
                            ->select('audit_entries.*', 'users.name')
                            ->orderByDesc('audit_entries.id')
                            ->get()
                        as $a
                    )

                        <tr>
                            <td>{{ $a->created_at }}</td>
                            <td>{{ $a->name }}</td>
                            <td>{{ $a->action }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="3" class="empty">
                                Belum ada aktivitas perubahan.
                            </td>
                        </tr>

                    @endforelse

                </table>

            </section>

        {{-- ========================================= --}}
        {{-- HALAMAN LAINNYA --}}
        {{-- ========================================= --}}

        @else

            <section class="panel">

                <h3>Lingkungan demonstrasi</h3>

                <p>
                    Aplikasi web lokal · penyimpanan SQLite ·
                    data fiktif yang persisten.
                </p>

                <h3>Aturan dan konfigurasi</h3>

                <p>
                    Nominal tagihan demo ditentukan saat membentuk draft.
                    Pinjaman dan arisan mengikuti Asumsi Perancangan
                    30 November 2026. Perhitungan SHU serta kebijakan
                    backup dan pemulihan belum diaktifkan.
                </p>

                <div class="note">
                    Backup/restore dan koreksi transaksi memerlukan
                    kesepakatan kewenangan dan prosedur. Tidak ada
                    tindakan penghapusan atau pemulihan data pada halaman ini.
                </div>

            </section>

        @endif

        <footer>
            SI Koperasi Maju Bersama
            <span>Dirancang untuk kebersamaan · Data demonstrasi</span>
        </footer>

    </main>

</div>

@endif

@endsection
