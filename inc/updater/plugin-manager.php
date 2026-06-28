<?php
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly.
}

class kcgform_plugins_update{

  private static $instance = null;
  private $plugin_file;
  private $name        = '';
  private $slug        = '';
  private $version     = '';

  public function init() {
    $this->init_hooks();
  }

  public function init_hooks() { 

    if (defined('KCGFORM_PL_UPDATER')) {
      if (is_admin()) {
        $plugin_updates = get_site_transient('update_plugins');
        $this->plugin_file = 'kcgform/kcgform.php';
        $this->name        = 'KCG Form';
        $this->slug        = 'kcgform.php';
        $this->version     = isset($plugin_updates->checked['kcgform/kcgform.php']) ? $plugin_updates->checked['kcgform/kcgform.php'] : KCGFORM_VERSION;

        // add_action('plugins_api', [$this, 'kcgform_plugins_information'], 20, 3);
        add_action('site_transient_update_plugins', [$this, 'kcgform_plugins_pushed_update']);
        add_action('admin_head', [$this, 'kcgform_plugins_update_notification']);
      }
    }
  }

  public function kcgform_plugins_update_notification() {
    echo '<style>[data-slug="kcgform.php"] .thickbox{ display: none!important; }</style>';
  }

  public function kcgform_plugins_information($res, $action, $args) {

    // do nothing if this is not about getting plugin information
    if ('plugin_information' !== $action) {
      return false;
    }
    if (!isset($args->slug)) {
      return $res;
    }

    if (plugin_basename(__DIR__) !== $args->slug) {
      return false;
    }


    $query_url = add_query_arg(
      array(
        'action' => 'get_plugins_data',
      ),
      API_PLUGINS_KCGFORM_UPDATE_URL
    );
    $remote = wp_remote_get($query_url, array(
      'timeout' => 10,
    ));

    // do nothing if we don't get the correct response from the server
    if (is_wp_error($remote) || 200 !== wp_remote_retrieve_response_code($remote) || empty(wp_remote_retrieve_body($remote))) {
      return false;
    }

    $remote = json_decode(wp_remote_retrieve_body($remote));


    $res = new stdClass();
    $res->name = $this->name;
    $res->slug = $this->slug;
    $res->author = $remote->author;
    $res->author_profile = $remote->author_profile;
    $res->version = $remote->version;
    $res->tested = $remote->tested;
    $res->requires = $remote->requires;
    $res->requires_php = $remote->requires_php;
    $res->download_link = $remote->download_url;
    $res->trunk = $remote->download_url;
    $res->last_updated = $remote->last_updated;
    $res->sections = array(
      'description' => $remote->sections->description,
      'installation' => $remote->sections->installation,
      'changelog' => $remote->sections->changelog,
    );
    if (!empty($remote->sections->screenshots)) {
      $res->sections['screenshots'] = $remote->sections->screenshots;
    }

    $res->banners = array(
      'low' => $remote->banners->low,
      'high' => $remote->banners->high
    );

    return $res;
  }

  public function kcgform_plugins_pushed_update($transient) {


    if (empty($transient->checked)) {
      return $transient;
    }

    $remote = wp_remote_get(
      API_PLUGINS_KCGFORM_UPDATE_URL,
      array(
        'timeout' => 30,
        'headers' => array(
          'Accept' => 'application/json'
        )
      )
    );

    if (
      is_wp_error($remote)
      || 200 !== wp_remote_retrieve_response_code($remote)
      || empty(wp_remote_retrieve_body($remote))
    ) {
      return $transient;
    }

    $remote = json_decode(wp_remote_retrieve_body($remote));

    if (
      $remote
      && version_compare($this->version, $remote->version, '<')
      && version_compare($remote->requires, get_bloginfo('version'), '<')
      && version_compare($remote->requires_php, PHP_VERSION, '<')
    ) {
      $res = new stdClass();
      $res->slug = $remote->slug;
      $res->plugin = $this->plugin_file;
      $res->new_version = $remote->version;
      $res->tested = $remote->tested;
      $res->package = $remote->download_url;
      $transient->response[$res->plugin] = $res;
    }

    return $transient;
  }

  public function get_latest_version() {

    $remote = wp_remote_get(
      API_PLUGINS_KCGFORM_UPDATE_URL,
      array(
        'timeout' => 30,
        'headers' => array(
          'Accept' => 'application/json'
        )
      )
    );

    $remote = json_decode(wp_remote_retrieve_body($remote));

    return !empty($remote->version) ? $remote->version : '';
  }

  public static function get_instance() {
    if (null == self::$instance) {
      self::$instance = new self;
    }
    return self::$instance;
  }
}

function kcgform_update_plugins_init() {
  kcgform_plugins_update::get_instance()->init();
}


function kcgform_check_update_plugins() {
  $new_version = new kcgform_plugins_update();
  $latest_version = $new_version->get_latest_version();
  $current = get_site_transient('update_plugins');
  $current_version = isset($current->checked['kcgform/kcgform.php']) ? $current->checked['kcgform/kcgform.php'] : '';


  if($latest_version != $current_version) {
    kcgform_update_plugins_init();
  }
}

kcgform_check_update_plugins();