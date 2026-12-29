<?php

declare(strict_types=1);

/**
 * Thermal Receipt (58mm / 80mm) & A4 Print Layout (`app/Views/layouts/print.php`)
 *
 * @var string|null $pageTitle
 * @var string|null $paperFormat '58mm' | '80mm' | 'a4'
 * @var string|null $backUrl
 */
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle : 'Print Document';
$format    = strtolower(trim((string) ($paperFormat ?? '80mm')));
if (! in_array($format, ['58mm', '80mm', 'a4'], true)) {
    $format = '80mm';
}

$pageCssSize = match ($format) {
    '58mm'  => '58mm auto',
    '80mm'  => '80mm auto',
    default => 'A4 portrait',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($titleText) ?></title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/icons/bootstrap-icons.min.css'), 'attr') ?>">
    <style>
        @page {
            size: <?= esc($pageCssSize) ?>;
            margin: <?= $format === 'a4' ? '12mm' : '2mm' ?>;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #eef1f5;
            color: #111;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-variant-numeric: tabular-nums;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-toolbar {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: #212529;
            color: #fff;
        }

        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.9rem;
            border-radius: 0.375rem;
            border: 1px solid transparent;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .print-btn--primary {
            background: #0d6efd;
            color: #fff;
        }

        .print-btn--secondary {
            background: transparent;
            border-color: rgba(255, 255, 255, 0.35);
            color: #fff;
        }

        .print-sheet {
            background: #fff;
            margin: 1.5rem auto;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        }

        .print-sheet--58mm {
            width: 58mm;
            padding: 3mm;
            font-size: 11px;
            line-height: 1.35;
        }

        .print-sheet--80mm {
            width: 80mm;
            padding: 4mm;
            font-size: 12px;
            line-height: 1.4;
        }

        .print-sheet--a4 {
            width: 210mm;
            min-height: 297mm;
            padding: 15mm;
            font-size: 13px;
            line-height: 1.5;
        }

        .receipt-divider {
            border: 0;
            border-top: 1px dashed #333;
            margin: 6px 0;
        }

        @media print {
            body {
                background: #fff;
            }

            .no-print,
            .print-toolbar {
                display: none !important;
            }

            .print-sheet {
                margin: 0;
                box-shadow: none;
                width: 100%;
                padding: 0;
                min-height: 0;
            }
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>
<body>
<div class="print-toolbar no-print">
    <span style="font-size: 0.85rem; opacity: 0.85;">
        Format: <strong><?= esc(strtoupper($format)) ?></strong>
    </span>
    <button type="button" class="print-btn print-btn--primary" onclick="window.print()">
        <i class="bi bi-printer"></i> Print
    </button>
    <?php if (! empty($backUrl)): ?>
        <a href="<?= esc($backUrl, 'attr') ?>" class="print-btn print-btn--secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    <?php endif; ?>
</div>

<div class="print-sheet print-sheet--<?= esc($format, 'attr') ?>">
    <?= $this->renderSection('content') ?>
</div>

<?= $this->renderSection('scripts') ?>
</body>
</html>
