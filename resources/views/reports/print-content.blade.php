
@php
    $money = fn($v) => 'Rp ' . number_format($v, 0, ',', '.');

    $isReport = $page === 'laporan';

    // Laporan mengikuti periode yang dipilih.
    // Buku Kas menampilkan seluruh transaksi.
    $filtered = $isReport
        ? $cash->filter(fn($c) => substr($c->date, 0, 7) === $period)
        : $cash;

    $opening = $isReport
        ? $cash->filter(fn($c) => substr($c->date, 0, 7) < $period)->sum('amount')
        : 0;

    $running = $opening;

    $incoming = $filtered->where('amount', '>', 0)->sum('amount');

    $outgoing = abs(
        $filtered->where('amount', '<', 0)->sum('amount')
    );

    $closing = $opening + $filtered->sum('amount');
@endphp

<div class="print-toolbar">

    <a href="{{ url('/'.$page).'?period='.$period }}">
        Kembali
    </a>

    <button onclick="window.print()">
        Cetak / Simpan PDF
    </button>

</div>

<div class="report-sheet">

    {{-- HEADER --}}
    <header class="report-header">

        <div>
            <div class="brand-name">
                KOPERASI MAJU BERSAMA
            </div>

            <div class="brand-subtitle">
                SISTEM INFORMASI MANAJEMEN KOPERASI
            </div>
        </div>

        <div class="report-info">
            <strong>
                {{ $isReport ? 'LAPORAN KEUANGAN' : 'BUKU KAS' }}
            </strong>
            <br>

            {{ $isReport ? 'Periode: '.$period : 'Seluruh periode transaksi' }}

            <br>

            Dicetak:
            {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
        </div>

    </header>

    {{-- JUDUL --}}
    <h1>
        {{ $isReport ? 'Laporan Kas' : 'Buku Kas' }}
    </h1>

    <p class="report-description">
        {{ $isReport
            ? 'Ringkasan pemasukan, pengeluaran, dan saldo kas periode '.$period.'.'
            : 'Catatan seluruh transaksi pemasukan dan pengeluaran Koperasi Maju Bersama.' }}
    </p>

    {{-- RINGKASAN --}}
    <div class="stats">

        <article>
            <span>Saldo awal</span>
            <b>{{ $money($opening) }}</b>
        </article>

        <article>
            <span>Kas masuk</span>
            <b>{{ $money($incoming) }}</b>
        </article>

        <article>
            <span>Kas keluar</span>
            <b>{{ $money($outgoing) }}</b>
        </article>

        <article>
            <span>Saldo akhir</span>
            <b>{{ $money($closing) }}</b>
        </article>

    </div>

    {{-- TABEL TRANSAKSI --}}
    <h3>
        {{ $isReport
            ? 'Rincian transaksi kas · '.$period
            : 'Riwayat seluruh transaksi kas' }}
    </h3>

    <table>

        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Keterangan / Petugas</th>
                <th>Kategori</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Saldo</th>
            </tr>
        </thead>

        <tbody>

            @forelse($filtered as $c)

                @php
                    $running += $c->amount;
                @endphp

                <tr>

                    <td>{{ $c->date }}</td>

                    <td>
                        {{ $c->description }}

                        <small>{{ $c->officer }}</small>
                    </td>

                    <td>{{ $c->category }}</td>

                    <td>
                        {{ $c->amount > 0
                            ? $money($c->amount)
                            : '—' }}
                    </td>

                    <td>
                        {{ $c->amount < 0
                            ? $money(abs($c->amount))
                            : '—' }}
                    </td>

                    <td>{{ $money($running) }}</td>

                </tr>

            @empty

                <tr>
                    <td colspan="6" class="empty">
                        Tidak ada transaksi yang tercatat.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    {{-- KHUSUS LAPORAN --}}
    @if($isReport)

        <div class="loan-report-start">

            <header class="report-header">

                <div>
                    <div class="brand-name">
                        KOPERASI MAJU BERSAMA
                    </div>

                    <div class="brand-subtitle">
                        SISTEM INFORMASI MANAJEMEN KOPERASI
                    </div>
                </div>

                <div class="report-info">
                    <strong>LAPORAN PINJAMAN</strong>
                    <br>
                    Periode: {{ $period }}
                </div>

            </header>

            @include('loans.report')

        </div>

        <div class="grid">

            <section class="panel">

                <h3>Ringkasan kewajiban · {{ $period }}</h3>

                <p>
                    Tagihan final belum lunas:
                    <strong>
                        {{ $money(
                            $bills->whereIn('status', ['Final', 'Sebagian'])
                                ->sum('remaining')
                        ) }}
                    </strong>
                </p>

                <p>
                    Pembayaran untuk kewajiban periode:
                    <strong>{{ $money($paymentPeriodTotal) }}</strong>
                </p>

            </section>

            <section class="panel">

                <h3>Data pendukung SHU</h3>

                <p>
                    Formula pembagian belum disahkan.
                    Saldo kas dan penerimaan simpanan tidak
                    diperlakukan sebagai laba atau SHU.
                </p>

            </section>

        </div>

    @endif

    {{-- FOOTER --}}
    <div class="report-footer">

        <span>SI Koperasi Maju Bersama</span>

        <span>
            {{ $isReport ? 'Laporan keuangan' : 'Buku kas' }}
            · {{ $isReport ? $period : 'Seluruh periode' }}
        </span>

    </div>

</div>
