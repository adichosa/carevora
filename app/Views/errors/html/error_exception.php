<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Application error') ?></title>
</head>
<body>
    <main style="max-width: 900px; margin: 3rem auto; padding: 0 1rem; font-family: sans-serif">
        <h1><?= esc($title ?? 'Application error') ?></h1>
        <p><?= esc($message ?? 'An unexpected error occurred.') ?></p>
        <?php if (isset($file, $line)): ?><p><code><?= esc($file) ?>:<?= esc($line) ?></code></p><?php endif ?>
        <?php if (! empty($trace)): ?><details><summary>Stack trace</summary><pre><?= esc(print_r($trace, true)) ?></pre></details><?php endif ?>
    </main>
</body>
</html>
