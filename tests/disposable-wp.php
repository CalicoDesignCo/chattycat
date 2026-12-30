<?php
// Offline CLI only. A fresh SQLite directory is mounted independently for each test site.
// Arguments: WP core directory, disposable site directory, step, PHP mode.
if (PHP_SAPI!=='cli' || $argc!==5 || !is_file($argv[2].'/ccat-disposable.test') || !is_file($argv[2].'/content/db.php')) exit(1);
[, $core,$site,$step,$mode]=$argv;
$site=str_replace('\\','/',realpath($site));
define('ABSPATH',str_replace('\\','/',realpath($core)).'/');
define('CCAT_DISPOSABLE_ARTIFACTS',$site);
if (is_file($site.'/pilot.test')) define('CCAT_DISPOSABLE_PILOT',true);
if ($step==='ajax') define('DOING_AJAX',true);
define('WP_CONTENT_DIR',$site.'/content');
define('WP_CONTENT_URL','https://studio.test/wp-content');
define('WP_HOME','https://studio.test');
define('WP_SITEURL',WP_HOME);
define('WP_HTTP_BLOCK_EXTERNAL',true);
define('DISABLE_WP_CRON',true);
define('AUTOMATIC_UPDATER_DISABLED',true);
define('WP_AUTO_UPDATE_CORE',false);
define('FS_METHOD','direct');
define('WP_TEMP_DIR',$site.'/tmp');
define('DB_NAME','fixture');
define('DB_HOST','localhost');
define('DB_USER','fixture');
define('DB_PASSWORD','');
define('DB_CHARSET','utf8mb4');
define('DB_COLLATE','');
define('WP_INSTALLING',$step==='install');
$table_prefix='wp_';
$_SERVER['HTTP_HOST']='studio.test';
$_SERVER['SERVER_PROTOCOL']='HTTP/1.1';
$_SERVER['REQUEST_URI']='/';
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['HTTPS']='on';
require ABSPATH.'wp-settings.php';
function ccat_cli_check($condition,$what){
    if(!$condition){echo "FAIL $what\n";exit(1);}
    echo "PASS $what\n";
}
add_filter('pre_wp_mail',static fn()=>true);
if ($step==='install') {
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    ccat_cli_check(!is_blog_installed(),'empty disposable database');
    $installed=wp_install('Test venue','fixture','fixture@example.invalid',false,'',wp_generate_password(48));
    ccat_cli_check(!is_wp_error($installed) && !empty($installed['user_id']),'WordPress installed');
    exit;
}
wp_set_current_user(1);
