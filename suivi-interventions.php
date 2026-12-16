<?php
/**
 * Plugin Name:       Suivi des Interventions
 * Plugin URI:        https://github.com/fabricelifaa/suivi-interventions
 * Description:       Professional plugin for tracking interventions, projects, quotas and client access.
 * Version:           1.3.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            FAB2DEV
 * Author URI:        https://github.com/fabricelifaa
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       suivi-des-interventions
 * Domain Path:       /languages
 *
 * @package SuiviInterventions
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

define('SUIVDEIN_VERSION', '1.3.0');
define('SUIVDEIN_PLUGIN_FILE', __FILE__);
define('SUIVDEIN_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SUIVDEIN_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SUIVDEIN_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Identifiants (préfixés) utilisés par le plugin.
define('SUIVDEIN_POST_TYPE', 'suivdein_post');
define('SUIVDEIN_TAXONOMY', 'suivdein_projet');
define('SUIVDEIN_CLIENT_ROLE', 'suivdein_client');

require_once SUIVDEIN_PLUGIN_DIR . 'includes/functions-helper.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-post-types.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-taxonomies.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-user-roles.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-admin.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-client-restrictions.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-client-management.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-client-dashboard.php';
require_once SUIVDEIN_PLUGIN_DIR . 'includes/class-suivi-interventions.php';

register_activation_hook(__FILE__, array('SUIVDEIN_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('SUIVDEIN_Plugin', 'deactivate'));

add_action('plugins_loaded', array('SUIVDEIN_Plugin', 'get_instance'));
