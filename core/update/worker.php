<?php

// Optional recovery from the command line. Normal updates are run from the panel.
if (PHP_SAPI !== 'cli') exit;
define('Just', true);
define('ROOT_DIR', dirname(__DIR__, 2));
require ROOT_DIR . '/core/config/i18n.php';
require __DIR__ . '/runner.php';

if (is_file(update_state_dir() . '/journal.json')) update_recover(true);
