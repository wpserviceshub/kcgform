<?php
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly.
}

class kcgform_utils_init{

  static function kcgform_get_plugins_current_versions($slug)
  {
    $plugin_updates = get_site_transient('update_plugins');
    $version = '';
    if (!empty($plugin_updates)) {
      $version = isset($plugin_updates->checked[$slug]) ? $plugin_updates->checked[$slug] : '';
    }
    return $version;
  }
}
