<?php
/**
 * Plugin Name: ChattyCat by Calico Design
 * Plugin URI: https://github.com/CalicoDesignCo/chattycat
 * Update URI: https://github.com/CalicoDesignCo/chattycat
 * Description: A standalone website assistant with synced pages, Google Docs and Sheets, native forms and quality-review transcripts.
 * Version: 2.9.0
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Author: Calico Design
 * Author URI: https://calicodesign.co/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: chattycat
 */
defined('ABSPATH') || exit;

define('CCAT_PLUGIN_VERSION','2.9.0');
require_once __DIR__.'/updater.php';
ChattyCat_GitHub_Updater::register(__FILE__);

function chattycat_legacy_active() {
    $active = array_merge(get_option('active_plugins',[]),array_keys(get_site_option('active_sitewide_plugins',[])));
    return array_intersect(['chattycat-site/chattycat-site.php','chattycat-hub/chattycat-hub.php'],$active);
}
register_activation_hook(__FILE__,function ($network) {
    if ($network || chattycat_legacy_active()) wp_die('Activate ChattyCat on one site at a time after deactivating the older Hub and Site pilots.');
    ccat_install();
});
if (chattycat_legacy_active()) {
    add_action('admin_notices',function () {
        echo '<div class="notice notice-error"><p>Deactivate the earlier ChattyCat Hub or Site pilot to run standalone ChattyCat.</p></div>';
    });
    return;
}
require_once __DIR__.'/core.php';
require_once __DIR__.'/approved-links.php';
