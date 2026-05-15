<?php

require_once dirname(__DIR__) . '/src/php/App.php';

$app = new WholesaleLedgerApp(dirname(__DIR__));
$app->ensureRuntime();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = $app->handlePost($_POST);
}

$inputs = $app->listInputs();
$reports = $app->listReports();
$selectedReport = $app->readReport($_GET['report'] ?? null);

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function bytesLabel(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }

    return number_format($bytes / 1024, 1) . ' KB';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>COBOL Wholesale Ledger</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body>
    <header class="topbar">
        <div>
            <h1>COBOL Wholesale Ledger</h1>
            <p>Nightly batch console</p>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="reset">
            <button class="button secondary" type="submit">Reset Runtime</button>
        </form>
    </header>

    <main class="layout">
        <?php if ($flash): ?>
            <section class="notice <?= h($flash['type']) ?>">
                <strong><?= h(strtoupper($flash['type'])) ?></strong>
                <span><?= h($flash['message']) ?></span>
            </section>
        <?php endif; ?>

        <section class="grid">
            <div class="panel">
                <h2>Order Intake</h2>
                <form method="post" class="stack">
                    <input type="hidden" name="action" value="generate">
                    <label>
                        Format
                        <select name="format">
                            <option value="CSV">CSV</option>
                            <option value="FIXED">Fixed-width</option>
                        </select>
                    </label>
                    <button class="button" type="submit">Generate Sample</button>
                </form>

                <form method="post" class="stack">
                    <input type="hidden" name="action" value="paste">
                    <label>
                        Format
                        <select name="format">
                            <option value="CSV">CSV</option>
                            <option value="FIXED">Fixed-width</option>
                        </select>
                    </label>
                    <label>
                        Orders
                        <textarea name="orders" rows="8" spellcheck="false"></textarea>
                    </label>
                    <button class="button secondary" type="submit">Save Orders</button>
                </form>
            </div>

            <div class="panel">
                <h2>Batch Run</h2>
                <form method="post" class="stack">
                    <input type="hidden" name="action" value="run">
                    <label>
                        Input file
                        <select name="input_file" required>
                            <?php foreach ($inputs as $file): ?>
                                <option value="<?= h($file['name']) ?>"><?= h($file['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Format
                        <select name="format">
                            <option value="CSV">CSV</option>
                            <option value="FIXED">Fixed-width</option>
                        </select>
                    </label>
                    <button class="button" type="submit" <?= empty($inputs) ? 'disabled' : '' ?>>Run Nightly Batch</button>
                </form>

                <?php if (isset($flash['run'])): ?>
                    <div class="terminal">
                        <div>exit <?= (int) $flash['run']['code'] ?></div>
                        <?php if (trim($flash['run']['stdout']) !== ''): ?>
                            <pre><?= h($flash['run']['stdout']) ?></pre>
                        <?php endif; ?>
                        <?php if (trim($flash['run']['stderr']) !== ''): ?>
                            <pre><?= h($flash['run']['stderr']) ?></pre>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <h3>Input Files</h3>
                <div class="file-list">
                    <?php foreach ($inputs as $file): ?>
                        <div class="file-row">
                            <span><?= h($file['name']) ?></span>
                            <small><?= h(bytesLabel($file['size'])) ?></small>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($inputs)): ?>
                        <div class="empty">No input files</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="reports">
            <aside class="panel">
                <h2>Reports</h2>
                <div class="file-list">
                    <?php foreach ($reports as $file): ?>
                        <a class="file-row link" href="/?report=<?= rawurlencode($file['name']) ?>">
                            <span><?= h($file['name']) ?></span>
                            <small><?= h(bytesLabel($file['size'])) ?></small>
                        </a>
                    <?php endforeach; ?>
                    <?php if (empty($reports)): ?>
                        <div class="empty">No reports</div>
                    <?php endif; ?>
                </div>
            </aside>

            <section class="panel report-viewer">
                <h2><?= $selectedReport ? h($selectedReport['name']) : 'Report Viewer' ?></h2>
                <pre><?= $selectedReport ? h($selectedReport['content']) : '' ?></pre>
            </section>
        </section>
    </main>
</body>
</html>
