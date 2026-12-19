<?= ($title ?? 'Application error') . ': ' . ($message ?? 'An unexpected error occurred.') . PHP_EOL ?>
<?php if (isset($file, $line)): ?><?= $file . ':' . $line . PHP_EOL ?><?php endif ?>
<?php if (! empty($trace)): ?><?= print_r($trace, true) ?><?php endif ?>
