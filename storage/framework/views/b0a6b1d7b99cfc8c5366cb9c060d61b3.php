<?php $__env->startSection('body'); ?>

<?php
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
?>





<?php if(
    request()->boolean('print') &&
    in_array($page, ['laporan', 'buku-kas'], true)
): ?>

    <?php echo $__env->make('reports.print-content', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<?php else: ?>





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
        <?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $url => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

            <a
                href="/<?php echo e($url); ?>"
                class="<?php echo e($page === $url ? 'active' : ''); ?>"
            >
                <span><?php echo e($item[0]); ?></span>

                <?php echo e($item[1]); ?>


                <?php if($url === 'tagihan'): ?>
                    <em>
                        <?php echo e($bills->whereIn('status', ['Final', 'Sebagian'])->count()); ?>

                    </em>
                <?php endif; ?>
            </a>

        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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





<div class="shell">

    <header class="topbar">

        <span>
            Koperasi
            <span class="muted">/</span>
            <?php echo e($titles[$page]); ?>

        </span>

        <div class="user">

            <span class="avatar">
                <?php echo e($operator ? 'BD' : 'KT'); ?>

            </span>

            <span>
                <?php echo e(auth()->user()->name); ?>


                <small>
                    <?php echo e($operator ? 'Bendahara' : 'Ketua · hanya lihat'); ?>

                </small>
            </span>

            <form method="post" action="/logout">
                <?php echo csrf_field(); ?>
                <button title="Keluar" class="quiet">Keluar</button>
            </form>

        </div>

    </header>

    <main>

        
        
        

        <div class="page-heading">

            <div>
                <div class="eyebrow">KOPERASI MAJU BERSAMA</div>

                <h1><?php echo e($titles[$page]); ?></h1>

                <p class="muted">
                    <?php echo e($page === 'dashboard'
                        ? 'Pantau aktivitas dan keuangan koperasi dalam satu tempat.'
                        : 'Kelola informasi dengan jelas, teratur, dan mudah ditelusuri.'); ?>

                </p>
            </div>

            <div class="heading-actions">

                <span class="badge">● Data demo</span>

                <?php if(in_array($page, ['dashboard', 'tagihan', 'laporan'])): ?>

                    <form class="inline">

                        <label class="sr-only" for="period">
                            Periode
                        </label>

                        <input
                            id="period"
                            type="month"
                            name="period"
                            value="<?php echo e($period); ?>"
                        >

                        <button>Terapkan</button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

        
        
        

        <?php if(session('success')): ?>
            <div class="alert">
                <?php echo e(session('success')); ?>

            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>

            <div class="alert error">

                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            </div>

        <?php endif; ?>

        
        
        

        <?php if($page === 'dashboard'): ?>

            <section class="welcome">

                <div>

                    <span class="eyebrow">
                        BERSAMA MEMBANGUN KESEJAHTERAAN
                    </span>

                    <h2>
                        Selamat datang, <?php echo e($operator ? 'Bendahara' : 'Ketua'); ?>.
                    </h2>

                    <p>
                        Setiap transaksi tercatat. Setiap langkah lebih terarah.
                    </p>

                    <a
                        class="white-button"
                        href="<?php echo e($operator ? '/pembayaran' : '/laporan'); ?>"
                    >
                        <?php echo e($operator ? 'Catat pembayaran' : 'Lihat laporan'); ?> ↗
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
                    <b><?php echo e($money($cash->sum('amount'))); ?></b>
                    <small>Seluruh transaksi tercatat</small>
                </article>

                <article>
                    <span>Tagihan belum lunas</span>
                    <b>
                        <?php echo e($money($bills->whereIn('status', ['Final', 'Sebagian'])->sum('remaining'))); ?>

                    </b>
                    <small>
                        <?php echo e($bills->whereIn('status', ['Final', 'Sebagian'])->count()); ?>

                        anggota · <?php echo e($period); ?>

                    </small>
                </article>

                <article>
                    <span>Saldo pinjaman</span>
                    <b><?php echo e($money($loans->sum('balance'))); ?></b>
                    <small>
                        <?php echo e($loans->where('status', 'Aktif')->count()); ?>

                        pinjaman aktif
                    </small>
                </article>

                <article>
                    <span>Anggota aktif</span>
                    <b>
                        <?php echo e($allMembers->where('status', 'Aktif')->count()); ?>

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
                                Penerimaan dan pengeluaran · <?php echo e(substr($period, 0, 4)); ?>

                            </p>
                        </div>

                        <span class="badge">
                            ● Masuk &nbsp; ○ Keluar
                        </span>

                    </div>

                    <div class="chart">

                        <?php $__currentLoopData = range(1, 12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $month): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                            <?php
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
                            ?>

                            <div
                                class="chart-col"
                                title="Masuk <?php echo e($money($incoming)); ?>, keluar <?php echo e($money($outgoing)); ?>"
                            >

                                <div class="bars">

                                    <i style="height:<?php echo e(max(2, $incoming / $max * 140)); ?>px"></i>

                                    <i
                                        class="out"
                                        style="height:<?php echo e(max(2, $outgoing / $max * 140)); ?>px"
                                    ></i>

                                </div>

                                <small>
                                    <?php echo e(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][$month - 1]); ?>

                                </small>

                            </div>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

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

                    <?php $__currentLoopData = [
                        'anggota' => 'Cari anggota & histori',
                        'tagihan' => 'Tinjau tagihan periode',
                        'buku-kas' => 'Telusuri Buku Kas',
                        'laporan' => 'Siapkan laporan'
                    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                        <a class="quick" href="/<?php echo e($link); ?>">
                            <?php echo e($label); ?>

                            <span>↗</span>
                        </a>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                </section>

            </div>

            <div class="grid">

                <section class="panel">

                    <div class="panel-heading">
                        <h3>Transaksi terbaru</h3>
                        <a href="/pembayaran">Lihat semua →</a>
                    </div>

                    <?php $__empty_1 = true; $__currentLoopData = $payments->take(5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                        <a class="transaction" href="/bukti/<?php echo e($pay->id); ?>">

                            <span class="avatar">↙</span>

                            <div>
                                <b><?php echo e($pay->name); ?></b>

                                <small>
                                    <?php echo e($pay->reference); ?> · <?php echo e($pay->method); ?>

                                </small>
                            </div>

                            <strong><?php echo e($money($pay->amount)); ?></strong>

                        </a>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                        <div class="empty">
                            Belum ada pembayaran.
                            <small>Transaksi pertama akan muncul di sini.</small>
                        </div>

                    <?php endif; ?>

                </section>

                <section class="panel">

                    <div class="panel-heading">
                        <h3>Perlu perhatian</h3>
                        <span class="badge amber">Jatuh tempo</span>
                    </div>

                    <?php
                        $todayDue = now('Asia/Jakarta')->toDateString();
                        $lateCount = 0;
                    ?>

                    <?php $__currentLoopData = $loans->where('status', 'Aktif'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $loan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                        <?php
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
                        ?>

                        <?php if($late): ?>

                            <div class="attention">

                                <b><?php echo e($loan->name); ?></b>

                                <p>
                                    Pinjaman <?php echo e($loan->type); ?> ·
                                    <?php echo e($loan->managed
                                        ? 'tertunggak ' . $money($lateItems->sum('amount')) . ' sejak ' . $lateItems->min('due_date')
                                        : 'jatuh tempo ' . $loan->due); ?>

                                </p>

                                <a href="/pinjaman/<?php echo e($loan->id); ?>">
                                    <?php echo e($loan->managed
                                        ? 'Lihat dan bayar'
                                        : 'Saldo ' . $money($loan->balance)); ?>

                                    →
                                </a>

                            </div>

                        <?php endif; ?>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                    <?php if(!$lateCount): ?>
                        <div class="empty">
                            Tidak ada pinjaman terlambat.
                        </div>
                    <?php endif; ?>

                    <small class="muted">
                        Posisi jatuh tempo sesuai tanggal hari ini.
                    </small>

                </section>

            </div>

        
        
        

        <?php elseif($page === 'anggota'): ?>

            <?php if($member): ?>

                <section class="panel">

                    <a href="/anggota">← Semua anggota</a>

                    <h2><?php echo e($member->name); ?></h2>

                    <p>
                        <?php echo e($member->number); ?> ·
                        <?php echo e($member->contact); ?> ·
                        <?php echo e($member->status); ?>

                    </p>

                    <p class="muted"><?php echo e($member->address); ?></p>

                    <h3>Histori simpanan</h3>

                    <table>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Referensi pembayaran</th>
                            <th>Nominal</th>
                        </tr>

                        <?php $__currentLoopData = $savings->where('member_id', $member->id); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                            <tr>
                                <td><?php echo e($s->date); ?></td>
                                <td><?php echo e($s->type); ?></td>
                                <td>
                                    <?php if($s->payment_id): ?>
                                        <a href="/bukti/<?php echo e($s->payment_id); ?>">
                                            Bukti #<?php echo e($s->payment_id); ?>

                                        </a>
                                    <?php else: ?>
                                        Saldo contoh
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($money($s->amount)); ?></td>
                            </tr>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </table>

                    <h3>Kewajiban periode <?php echo e($period); ?></h3>

                    <?php $__currentLoopData = $bills->where('member_id', $member->id); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                        <p>
                            <?php echo e($money($b->amount)); ?> · <?php echo e($b->status); ?>


                            <a href="/pembayaran?bill=<?php echo e($b->id); ?>">
                                Lihat pembayaran →
                            </a>
                        </p>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                </section>

            <?php endif; ?>

            <section class="panel">

                <div class="panel-heading">

                    <h3>
                        <?php echo e($member ? 'Profil anggota' : 'Daftar anggota'); ?>

                    </h3>

                    <div class="member-toolbar">

                        <?php if (! ($member)): ?>

                            <form class="inline">

                                <input
                                    aria-label="Cari anggota"
                                    name="q"
                                    value="<?php echo e($q); ?>"
                                    placeholder="Cari nama atau nomor anggota"
                                >

                                <button>Cari</button>

                            </form>

                        <?php endif; ?>

                        <?php if($operator): ?>

                            <?php if($member): ?>

                                <a
                                    class="button primary"
                                    href="/anggota/<?php echo e($member->id); ?>?edit=<?php echo e($member->id); ?>"
                                >
                                    Edit anggota
                                </a>

                            <?php else: ?>

                                <a
                                    class="button primary"
                                    href="/anggota?create=1"
                                    <?php if (! ($editingMember)): ?> data-open-member <?php endif; ?>
                                >
                                    ＋ Tambah anggota
                                </a>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                </div>

                <?php if (! ($member)): ?>

                    <div class="table-wrap">

                        <table>

                            <tr>
                                <th>No. anggota</th>
                                <th>Nama anggota</th>
                                <th>Kontak</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>

                            <?php $__empty_1 = true; $__currentLoopData = $members; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                                <tr>
                                    <td><?php echo e($m->number); ?></td>
                                    <td><b><?php echo e($m->name); ?></b></td>
                                    <td><?php echo e($m->contact); ?></td>

                                    <td>
                                        <span class="badge" data-status="<?php echo e($m->status); ?>">
                                            <?php echo e($m->status); ?>

                                        </span>
                                    </td>

                                    <td>

                                        <div class="row-actions">

                                            <a href="/anggota/<?php echo e($m->id); ?>">
                                                Detail →
                                            </a>

                                            <?php if($operator): ?>
                                                <a
                                                    href="<?php echo e(url('/anggota').'?'.http_build_query(['edit' => $m->id, 'q' => $q])); ?>"
                                                    aria-label="Edit anggota <?php echo e($m->name); ?>"
                                                >
                                                    Edit
                                                </a>
                                            <?php endif; ?>

                                        </div>

                                    </td>
                                </tr>

                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                                <tr>
                                    <td colspan="5" class="empty">
                                        Anggota tidak ditemukan.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </table>

                    </div>

                <?php else: ?>

                    <p class="muted">
                        Nomor anggota: <strong><?php echo e($member->number); ?></strong>.
                        Identitas tambahan, rekening, dan kontak darurat
                        dapat ditinjau melalui Edit anggota oleh Bendahara.
                    </p>

                <?php endif; ?>

            </section>

            <?php if($operator): ?>
                <?php echo $__env->make('members.drawer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>

            <?php if($member): ?>
                <?php echo $__env->make('loans.member', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>

        
        
        

        <?php elseif($page === 'tagihan'): ?>

            <div class="note">
                Draft awal berisi Simpanan Wajib. Tambahkan komponen lain
                sesuai kewajiban anggota sebelum finalisasi.
                Nominal contoh bukan keputusan iuran koperasi.
            </div>

            <section class="panel">

                <div class="panel-heading">
                    <h3>Tagihan periode <?php echo e($period); ?></h3>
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

                    <?php $__empty_1 = true; $__currentLoopData = $bills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                        <tr>

                            <td>
                                <?php echo e($b->name); ?>

                                <small><?php echo e($b->number); ?></small>
                            </td>

                            <td>
                                <?php echo e($b->components); ?>


                                <details>

                                    <summary>Rincian komponen</summary>

                                    <?php $__currentLoopData = $business['items']->where('bill_id', $b->id); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                        <p>
                                            <?php echo e($item->category); ?> ·
                                            <?php echo e($money($item->amount)); ?>


                                            <?php if($item->loan_id): ?>
                                                <a href="/pinjaman/<?php echo e($item->loan_id); ?>">
                                                    Pinjaman #<?php echo e($item->loan_id); ?>

                                                </a>
                                            <?php endif; ?>

                                            <?php if($item->program_id): ?>
                                                <small>
                                                    <?php echo e($item->program_name); ?> ·
                                                    Pertemuan <?php echo e($item->meeting_sequence); ?>

                                                </small>
                                            <?php endif; ?>

                                            <small>
                                                Jatuh tempo <?php echo e($item->due_date ?? 'Belum ditetapkan'); ?> ·
                                                <?php echo e($item->waived
                                                    ? 'Dibebaskan'
                                                    : ($item->paid ? 'Dibayar' : 'Belum dibayar')); ?>

                                            </small>
                                        </p>

                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                </details>

                            </td>

                            <td>
                                <?php echo e($money($b->amount)); ?>

                                <small>Sisa <?php echo e($money($b->remaining)); ?></small>
                            </td>

                            <td>
                                <span class="badge" data-status="<?php echo e($b->status); ?>">
                                    <?php echo e($b->status); ?>

                                </span>
                            </td>

                            <td>
                                <?php if(in_array($b->status, ['Final', 'Sebagian']) && $operator): ?>
                                    <a href="/pembayaran?bill=<?php echo e($b->id); ?>">
                                        Bayar →
                                    </a>
                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada tagihan untuk periode ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

                <?php if($operator): ?>

                    <details>

                        <summary>＋ Bentuk draft tagihan</summary>

                        <form class="inline" method="post" action="/action/generate">

                            <?php echo csrf_field(); ?>

                            <label>
                                Periode
                                <input
                                    type="month"
                                    name="period"
                                    required
                                    value="<?php echo e($period); ?>"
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

                    <?php if($bills->where('status', 'Draft')->count()): ?>

                        <form
                            action="/action/finalize"
                            method="post"
                            class="inline"
                        >

                            <?php echo csrf_field(); ?>

                            <input
                                type="hidden"
                                name="period"
                                value="<?php echo e($period); ?>"
                            >

                            <label>
                                <input type="checkbox" required>
                                Saya telah meninjau rincian tagihan.
                            </label>

                            <button type="submit" class="primary">
                                Finalisasi periode
                            </button>

                        </form>

                    <?php endif; ?>

                <?php endif; ?>

            </section>

            <?php echo $__env->make('payments.draft-components', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        
        
        

        <?php elseif($page === 'pembayaran'): ?>

            <?php if($operator): ?>
                <?php echo $__env->make('payments.form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>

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

                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                        <tr>
                            <td><?php echo e($p->reference); ?></td>
                            <td><?php echo e($p->name); ?></td>
                            <td><?php echo e($p->date); ?></td>
                            <td><?php echo e($p->method); ?></td>
                            <td><?php echo e($money($p->amount)); ?></td>
                            <td>
                                <a href="/bukti/<?php echo e($p->id); ?>">Bukti →</a>
                            </td>
                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada pembayaran tercatat.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

            </section>

        
        
        

        <?php elseif($page === 'bukti'): ?>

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
                    <?php echo e($receipt->reference); ?> · <?php echo e($receipt->date); ?>

                </p>

                <hr>

                <h3><?php echo e($receipt->name); ?></h3>

                <p>
                    <?php echo e($receipt->number); ?> ·
                    Periode <?php echo e($receiptItems->pluck('period')->unique()->implode(', ')); ?>

                </p>

                <table>

                    <tr>
                        <th>Komponen</th>
                        <th>Nominal</th>
                    </tr>

                    <?php $__currentLoopData = $receiptItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $allocation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                        <tr>

                            <td>

                                <?php echo e($allocation->category); ?>


                                <?php if($allocation->loan_id): ?>
                                    <small>
                                        Pinjaman #<?php echo e($allocation->loan_id); ?>

                                    </small>
                                <?php endif; ?>

                                <?php if($allocation->program_id): ?>
                                    <small>
                                        <?php echo e($allocation->program_name); ?> ·
                                        Pertemuan <?php echo e($allocation->meeting_sequence); ?>

                                    </small>
                                <?php endif; ?>

                                <small>
                                    Periode <?php echo e($allocation->period); ?>

                                </small>

                            </td>

                            <td><?php echo e($money($allocation->amount)); ?></td>

                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                    <tr>
                        <th>Total pembayaran</th>
                        <th><?php echo e($money($receipt->amount)); ?></th>
                    </tr>

                </table>

                <p>
                    Metode: <?php echo e($receipt->method); ?><br>
                    Petugas: <?php echo e($receipt->officer); ?><br>

                    Waktu pencatatan:
                    <?php echo e($receipt->recorded_at
                        ? \Carbon\Carbon::parse($receipt->recorded_at)->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB'
                        : 'Belum tersedia untuk transaksi lama'); ?>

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

        
        
        

        <?php elseif($page === 'simpanan'): ?>

            <div class="stats">

                <?php $__currentLoopData = ['Pokok', 'Wajib', 'Sukarela', 'Berjangka']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                    <article>

                        <span>Simpanan <?php echo e($type); ?></span>

                        <b>
                            <?php echo e($money($savings->where('type', $type)->sum('amount'))); ?>

                        </b>

                        <small>
                            <?php echo e($type === 'Berjangka'
                                ? 'Ketentuan perlu validasi'
                                : 'Saldo data demonstrasi'); ?>

                        </small>

                    </article>

                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            </div>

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

                    <?php $__currentLoopData = $savings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                        <tr>

                            <td>
                                <a href="/anggota/<?php echo e($s->member_id); ?>">
                                    <?php echo e($s->name); ?>

                                </a>
                            </td>

                            <td><?php echo e($s->type); ?></td>
                            <td><?php echo e($s->date); ?></td>
                            <td><?php echo e($money($s->amount)); ?></td>

                            <td>
                                <?php if($s->payment_id): ?>
                                    <a href="/bukti/<?php echo e($s->payment_id); ?>">
                                        Pembayaran #<?php echo e($s->payment_id); ?>

                                    </a>
                                <?php else: ?>
                                    Saldo awal demo
                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                </table>

            </section>

        
        
        

        <?php elseif($page === 'pinjaman'): ?>

            <?php if($business['loan']): ?>
                <?php echo $__env->make('loans.detail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php else: ?>
                <?php echo $__env->make('loans.index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>

        
        
        

        <?php elseif($page === 'buku-kas' || $page === 'laporan'): ?>

            <?php

                $filtered = $page === 'laporan'
                    ? $cash->filter(fn($c) => substr($c->date, 0, 7) === $period)
                    : $cash;

                $opening = $page === 'laporan'
                    ? $cash->filter(fn($c) => substr($c->date, 0, 7) < $period)->sum('amount')
                    : 0;

                $running = $opening;

            ?>

            <div class="stats">

                <article>
                    <span>Saldo awal</span>
                    <b><?php echo e($money($opening)); ?></b>
                </article>

                <article>
                    <span>Kas masuk</span>
                    <b><?php echo e($money($filtered->where('amount', '>', 0)->sum('amount'))); ?></b>
                </article>

                <article>
                    <span>Kas keluar</span>
                    <b>
                        <?php echo e($money(abs($filtered->where('amount', '<', 0)->sum('amount')))); ?>

                    </b>
                </article>

                <article>
                    <span>Saldo akhir</span>
                    <b><?php echo e($money($opening + $filtered->sum('amount'))); ?></b>
                </article>

            </div>

            <section class="panel">

                <div class="panel-heading">

                        <h3>
                            <?php echo e($page === 'laporan'
                                ? 'Laporan kas · '.$period
                                : 'Mutasi kas · seluruh periode'); ?>

                        </h3>

                        <a
                            class="button primary"
                            href="<?php echo e(url('/'.$page).'?'.http_build_query([
                                'period' => $period,
                                'print' => 1
                            ])); ?>"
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

                        <?php $__empty_1 = true; $__currentLoopData = $filtered; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                            <?php
                                $running += $c->amount;
                            ?>

                            <tr>

                                <td><?php echo e($c->date); ?></td>

                                <td>

                                    <?php if($c->payment_id): ?>

                                        <a href="/bukti/<?php echo e($c->payment_id); ?>">
                                            <?php echo e($c->description); ?>

                                        </a>

                                    <?php elseif($c->loan_id): ?>

                                        <a href="/pinjaman/<?php echo e($c->loan_id); ?>">
                                            <?php echo e($c->description); ?>

                                        </a>

                                    <?php elseif($c->program_id): ?>

                                        <a href="/<?php echo e($business['programTypes']->get($c->program_id) === 'Emas' ? 'arisan-emas' : 'arisan'); ?>/<?php echo e($c->program_id); ?>">
                                            <?php echo e($c->description); ?>

                                        </a>

                                    <?php else: ?>

                                        <?php echo e($c->description); ?>


                                    <?php endif; ?>

                                    <small><?php echo e($c->officer); ?></small>

                                </td>

                                <td><?php echo e($c->category); ?></td>

                                <td>
                                    <?php echo e($c->amount > 0 ? $money($c->amount) : '—'); ?>

                                </td>

                                <td>
                                    <?php echo e($c->amount < 0 ? $money(abs($c->amount)) : '—'); ?>

                                </td>

                                <td><?php echo e($money($running)); ?></td>

                            </tr>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                            <tr>
                                <td colspan="6" class="empty">
                                    Tidak ada transaksi pada periode ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </table>

                </div>

            </section>

            

            <?php if($page === 'buku-kas' && $operator): ?>

                <section class="panel">

                    <details>

                        <summary>＋ Catat pengeluaran koperasi</summary>

                        <form
                            class="form-grid"
                            method="post"
                            action="/action/expense"
                        >

                            <?php echo csrf_field(); ?>

                            <label>
                                Tanggal
                                <input
                                    type="date"
                                    name="date"
                                    value="<?php echo e(now('Asia/Jakarta')->toDateString()); ?>"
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

            <?php endif; ?>

            

            <?php if($page === 'laporan'): ?>

                <?php echo $__env->make('loans.report', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <div class="grid">

                    <section class="panel">

                        <h3>Ringkasan kewajiban · <?php echo e($period); ?></h3>

                        <p>
                            Tagihan final belum lunas:
                            <?php echo e($money($bills->whereIn('status', ['Final', 'Sebagian'])->sum('remaining'))); ?>

                        </p>

                        <p>
                            Pembayaran untuk kewajiban periode:
                            <?php echo e($money($paymentPeriodTotal)); ?>

                        </p>

                        <a href="/tagihan?period=<?php echo e($period); ?>">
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

            <?php endif; ?>

        
        
        

        <?php elseif(in_array($page, ['arisan', 'arisan-emas'])): ?>

            <?php if($business['program']): ?>
                <?php echo $__env->make('arisan.detail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php else: ?>
                <?php echo $__env->make('arisan.index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>

        
        
        

        <?php elseif($page === 'pengguna'): ?>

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

                    <?php $__currentLoopData = \Illuminate\Support\Facades\DB::table('users')->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                        <tr>
                            <td><?php echo e($u->name); ?></td>
                            <td><?php echo e(ucfirst($u->role)); ?></td>

                            <td>
                                <?php echo e($u->role === 'ketua'
                                    ? 'Monitoring dan laporan'
                                    : 'Operasional koperasi'); ?>

                            </td>
                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                </table>

            </section>

        
        
        

        <?php elseif($page === 'audit'): ?>

            <section class="panel">

                <h3>Jejak aktivitas</h3>

                <table>

                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                    </tr>

                    <?php $__empty_1 = true; $__currentLoopData = \Illuminate\Support\Facades\DB::table('audit_entries')
                            ->join('users', 'users.id', '=', 'audit_entries.user_id')
                            ->select('audit_entries.*', 'users.name')
                            ->orderByDesc('audit_entries.id')
                            ->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                        <tr>
                            <td><?php echo e($a->created_at); ?></td>
                            <td><?php echo e($a->name); ?></td>
                            <td><?php echo e($a->action); ?></td>
                        </tr>

                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                        <tr>
                            <td colspan="3" class="empty">
                                Belum ada aktivitas perubahan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

            </section>

        
        
        

        <?php else: ?>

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

        <?php endif; ?>

        <footer>
            SI Koperasi Maju Bersama
            <span>Dirancang untuk kebersamaan · Data demonstrasi</span>
        </footer>

    </main>

</div>

<?php endif; ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make(
    request()->boolean('print') &&
    in_array(($page ?? null), ['laporan', 'buku-kas'], true)
        ? 'reports.print-layout'
        : 'layout'
, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ProjectCAPSTONE\SIKopMajuBersama-baru\resources\views/app.blade.php ENDPATH**/ ?>