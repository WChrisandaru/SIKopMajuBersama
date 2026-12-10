
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title><?php echo e($title ?? 'Maju Bersama'); ?> · SI Koperasi</title>

    <link rel="stylesheet" href="/app.css">

    <style>
        /* =====================================
           STATUS BADGE
        ===================================== */

        .status-pill,
        .badge.status-tone-success,
        .badge.status-tone-info,
        .badge.status-tone-warning,
        .badge.status-tone-danger,
        .badge.status-tone-neutral {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            padding: 5px 10px !important;
            border: 1px solid transparent !important;
            border-radius: 20px !important;
            font-size: 10px !important;
            font-weight: 700 !important;
            line-height: 1.4;
            white-space: nowrap;
        }

        /* HIJAU: berhasil, aktif, selesai */

        .status-tone-success {
            background: #e8f5ec !important;
            color: #247548 !important;
            border-color: #c8e8d2 !important;
        }

        /* BIRU: finalisasi dan terpilih */

        .status-tone-info {
            background: #eaf2ff !important;
            color: #3565a3 !important;
            border-color: #ccdcf5 !important;
        }

        /* KUNING: menunggu dan belum selesai */

        .status-tone-warning {
            background: #fff5df !important;
            color: #987020 !important;
            border-color: #f1dfb5 !important;
        }

        /* MERAH: gagal, ditolak, dan terlambat */

        .status-tone-danger {
            background: #fdeceb !important;
            color: #b33e38 !important;
            border-color: #f2cecb !important;
        }

        /* ABU-ABU: draft dan belum dimulai */

        .status-tone-neutral {
            background: #eff2f1 !important;
            color: #65736d !important;
            border-color: #dce3df !important;
        }
    </style>
</head>

<body>

    <?php echo $__env->yieldContent('body'); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            /* =====================================
               DAFTAR WARNA STATUS
            ===================================== */

            const statusColors = {

                // HIJAU
                'aktif': 'success',
                'lunas': 'success',
                'selesai': 'success',
                'diterima': 'success',
                'dibayar': 'success',
                'berhasil': 'success',
                'pembayaran terkonfirmasi': 'success',

                // BIRU
                'final': 'info',
                'terpilih': 'info',
                'disetujui': 'info',
                'diproses': 'info',

                // KUNING
                'sebagian': 'warning',
                'belum lunas': 'warning',
                'belum dibayar': 'warning',
                'menunggu': 'warning',
                'jatuh tempo': 'warning',

                // MERAH
                'dibatalkan': 'danger',
                'ditolak': 'danger',
                'gagal': 'danger',
                'tertunggak': 'danger',
                'terlambat': 'danger',

                // ABU-ABU
                'draft': 'neutral',
                'nonaktif': 'neutral',
                'belum terpilih': 'neutral'
            };

            function getStatusColor(status) {
                return statusColors[
                    status.trim().toLocaleLowerCase('id-ID')
                ] || null;
            }

            function createStatusBadge(text) {

                const color = getStatusColor(text);

                if (!color) {
                    return null;
                }

                const badge = document.createElement('span');

                badge.className = 'status-pill status-tone-' + color;
                badge.dataset.status = text;
                badge.textContent = text;

                return badge;
            }

            /* =====================================
               1. WARNAI BADGE YANG SUDAH ADA
            ===================================== */

            document.querySelectorAll('.badge').forEach(function (element) {

                const status = element.textContent.trim();
                const color = getStatusColor(status);

                if (!color) {
                    return;
                }

                element.classList.add('status-tone-' + color);
                element.dataset.status = status;

            });

            /* =====================================
               2. WARNAI STATUS DI DALAM TABEL
            ===================================== */

            document.querySelectorAll('td, small').forEach(function (element) {

                // Lewati elemen yang sudah memiliki badge.
                if (element.classList.contains('badge')) {
                    return;
                }

                // Hindari mengubah elemen yang memiliki anak.
                if (element.children.length > 0) {
                    return;
                }

                const status = element.textContent.trim();
                const badge = createStatusBadge(status);

                if (!badge) {
                    return;
                }

                element.replaceChildren(badge);

            });

            /* =====================================
               3. WARNAI STATUS PENERIMA ARISAN
            ===================================== */

            document.querySelectorAll('h3, h4').forEach(function (element) {

                if (element.children.length > 0) {
                    return;
                }

                const text = element.textContent.trim();
                const separator = text.lastIndexOf(' · ');

                if (separator === -1) {
                    return;
                }

                const title = text.slice(0, separator).trim();
                const status = text.slice(separator + 3).trim();

                const badge = createStatusBadge(status);

                if (!badge) {
                    return;
                }

                element.textContent = title + ' · ';
                element.appendChild(badge);

            });

        });

        /* =====================================
           NONAKTIFKAN TOMBOL SETELAH SUBMIT
        ===================================== */

        document.querySelectorAll('form').forEach(function (form) {

            form.addEventListener('submit', function () {

                if (form.checkValidity()) {

                    const button = form.querySelector(
                        'button[type=submit]'
                    );

                    if (button) {
                        button.disabled = true;
                        button.textContent = 'Memproses…';
                    }

                }

            });

        });
    </script>

</body>
</html>
<?php /**PATH D:\ProjectCAPSTONE\SIKopMajuBersama-baru\resources\views/layout.blade.php ENDPATH**/ ?>