
<?php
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
?>

<div class="print-toolbar">

    <a href="<?php echo e(url('/'.$page).'?period='.$period); ?>">
        Kembali
    </a>

    <button onclick="window.print()">
        Cetak / Simpan PDF
    </button>

</div>

<div class="report-sheet">

    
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
                <?php echo e($isReport ? 'LAPORAN KEUANGAN' : 'BUKU KAS'); ?>

            </strong>
            <br>

            <?php echo e($isReport ? 'Periode: '.$period : 'Seluruh periode transaksi'); ?>


            <br>

            Dicetak:
            <?php echo e(now('Asia/Jakarta')->format('d/m/Y H:i')); ?> WIB
        </div>

    </header>

    
    <h1>
        <?php echo e($isReport ? 'Laporan Kas' : 'Buku Kas'); ?>

    </h1>

    <p class="report-description">
        <?php echo e($isReport
            ? 'Ringkasan pemasukan, pengeluaran, dan saldo kas periode '.$period.'.'
            : 'Catatan seluruh transaksi pemasukan dan pengeluaran Koperasi Maju Bersama.'); ?>

    </p>

    
    <div class="stats">

        <article>
            <span>Saldo awal</span>
            <b><?php echo e($money($opening)); ?></b>
        </article>

        <article>
            <span>Kas masuk</span>
            <b><?php echo e($money($incoming)); ?></b>
        </article>

        <article>
            <span>Kas keluar</span>
            <b><?php echo e($money($outgoing)); ?></b>
        </article>

        <article>
            <span>Saldo akhir</span>
            <b><?php echo e($money($closing)); ?></b>
        </article>

    </div>

    
    <h3>
        <?php echo e($isReport
            ? 'Rincian transaksi kas · '.$period
            : 'Riwayat seluruh transaksi kas'); ?>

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

            <?php $__empty_1 = true; $__currentLoopData = $filtered; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                <?php
                    $running += $c->amount;
                ?>

                <tr>

                    <td><?php echo e($c->date); ?></td>

                    <td>
                        <?php echo e($c->description); ?>


                        <small><?php echo e($c->officer); ?></small>
                    </td>

                    <td><?php echo e($c->category); ?></td>

                    <td>
                        <?php echo e($c->amount > 0
                            ? $money($c->amount)
                            : '—'); ?>

                    </td>

                    <td>
                        <?php echo e($c->amount < 0
                            ? $money(abs($c->amount))
                            : '—'); ?>

                    </td>

                    <td><?php echo e($money($running)); ?></td>

                </tr>

            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                <tr>
                    <td colspan="6" class="empty">
                        Tidak ada transaksi yang tercatat.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    
    <?php if($isReport): ?>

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
                    Periode: <?php echo e($period); ?>

                </div>

            </header>

            <?php echo $__env->make('loans.report', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        </div>

        <div class="grid">

            <section class="panel">

                <h3>Ringkasan kewajiban · <?php echo e($period); ?></h3>

                <p>
                    Tagihan final belum lunas:
                    <strong>
                        <?php echo e($money(
                            $bills->whereIn('status', ['Final', 'Sebagian'])
                                ->sum('remaining')
                        )); ?>

                    </strong>
                </p>

                <p>
                    Pembayaran untuk kewajiban periode:
                    <strong><?php echo e($money($paymentPeriodTotal)); ?></strong>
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

    <?php endif; ?>

    
    <div class="report-footer">

        <span>SI Koperasi Maju Bersama</span>

        <span>
            <?php echo e($isReport ? 'Laporan keuangan' : 'Buku kas'); ?>

            · <?php echo e($isReport ? $period : 'Seluruh periode'); ?>

        </span>

    </div>

</div>
<?php /**PATH D:\ProjectCAPSTONE\SIKopMajuBersama-baru\resources\views/reports/print-content.blade.php ENDPATH**/ ?>