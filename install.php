<?php
/**
 * Launch Studio entry point.
 */

ob_start();
ob_implicit_flush(0);

define('Just', true);
define('ROOT_DIR', __DIR__);
define('CORE_DIR', ROOT_DIR . '/core');
require CORE_DIR . '/config/i18n.php';
site_locale_init();
require CORE_DIR . '/update/gate.php';

include CORE_DIR . '/config/config.php';
include CORE_DIR . '/config/functions.php';
include CORE_DIR . '/config/site_content.php';

require_once CORE_DIR . '/install/helpers.php';
require_once CORE_DIR . '/install/schema.php';
require_once CORE_DIR . '/install/launch.php';
?>
