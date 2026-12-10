
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Koperasi Maju Bersama</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #eef2f1;
            color: #26352f;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.5;
        }

        .print-toolbar {
            max-width: 1100px;
            margin: 0 auto 18px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .print-toolbar button,
        .print-toolbar a {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            background: #176b50;
            color: white;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .print-toolbar a {
            background: #64748b;
        }

        .report-sheet {
            max-width: 1100px;
            margin: auto;
            padding: 38px 45px;
            background: white;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 18px;
            border-bottom: 2px solid #176b50;
            margin-bottom: 24px;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
            color: #176b50;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            font-size: 10px;
            color: #64748b;
        }

        .report-info {
            text-align: right;
            color: #64748b;
            font-size: 10px;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 25px;
            color: #183b2e;
        }

        h2 {
            font-size: 19px;
            color: #183b2e;
        }

        h3 {
            margin: 22px 0 12px;
            font-size: 13px;
            color: #176b50;
        }

        p {
            margin: 5px 0 12px;
        }

        .muted {
            color: #64748b;
        }

        .report-description {
            color: #64748b;
            margin-bottom: 22px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin: 20px 0 25px;
        }

        .stats article {
            padding: 16px;
            border: 1px solid #dce7e1;
            border-radius: 7px;
            background: #fbfdfc;
            break-inside: avoid;
        }

        .stats article span {
            display: block;
            color: #64748b;
            font-size: 10px;
            margin-bottom: 7px;
        }

        .stats article b {
            font-size: 17px;
            color: #183b2e;
        }

        .panel {
            margin: 18px 0;
            padding: 18px;
            border: 1px solid #e0e8e3;
            border-radius: 7px;
            background: #fff;
        }

        .panel h3 {
            margin-top: 0;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 24px;
            font-size: 10px;
        }

        thead {
            display: table-header-group;
        }

        th {
            padding: 10px 8px;
            background: #edf5f0;
            color: #285c46;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            border-bottom: 1px solid #d5e3da;
        }

        td {
            padding: 10px 8px;
            border-bottom: 1px solid #e8eeea;
            vertical-align: top;
        }

        tr {
            break-inside: avoid;
        }

        table small {
            display: block;
            margin-top: 3px;
            color: #64748b;
        }

        .table-wrap {
            overflow: visible;
        }

        .empty {
            padding: 18px;
            text-align: center;
            color: #64748b;
        }

        .note {
            padding: 12px 14px;
            background: #f1f6f3;
            border-left: 3px solid #176b50;
            color: #52635a;
            margin: 15px 0;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 20px;
            background: #edf5f0;
            color: #176b50;
        }

        .loan-report-start {
            margin-top: 35px;
            padding-top: 25px;
            border-top: 2px solid #dce7e1;
        }

        .report-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 12px;
            border-top: 1px solid #dce7e1;
            color: #87938d;
            font-size: 9px;
        }

        @page {
            size: A4 potrait;
            margin: 12mm;
        }

        @media print {
            body {
                padding: 0;
                background: white;
                font-size: 10px;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-toolbar {
                display: none !important;
            }

            .report-sheet {
                max-width: none;
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .stats article,
            .panel,
            .note {
                break-inside: avoid;
            }

            .loan-report-start {
                break-before: page;
                page-break-before: always;
            }

            h1,
            h2,
            h3 {
                break-after: avoid;
            }

            a {
                color: inherit;
                text-decoration: none;
            }
        }

        @media screen and (max-width: 700px) {
            body {
                padding: 10px;
            }

            .report-sheet {
                padding: 20px;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .report-header {
                flex-direction: column;
                gap: 12px;
            }

            .report-info {
                text-align: left;
            }
        }
    </style>
</head>

<body>

    <?php echo $__env->yieldContent('body'); ?>

</body>
</html>
<?php /**PATH D:\ProjectCAPSTONE\SIKopMajuBersama-baru\resources\views/reports/print-layout.blade.php ENDPATH**/ ?>