<?php
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly.
}

if (!defined('KCGFORM_PL_UPDATER')) {
  define('KCGFORM_PL_UPDATER', 'Updating..');
}
if (!defined('API_PLUGINS_KCGFORM_UPDATE_URL')) {
  define('API_PLUGINS_KCGFORM_UPDATE_URL', 'https://kingscrestglobal.com/wp-content/uploads/KCG-Dashboard-Updater/kcgform-info.json');
}
require_once KCGFORM_DIR . 'inc/updater/class-utils.php';
require_once KCGFORM_DIR . 'inc/updater/plugin-manager.php';
