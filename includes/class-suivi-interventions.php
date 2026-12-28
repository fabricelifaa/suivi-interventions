<?php
/**
 * Classe principale du plugin Fab2dev Intervention Tracker
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Plugin {

    /**
     * Instance unique de la classe.
     *
     * @var SUIVDEIN_Plugin|null
     */
    private static $instance = null;

    /**
     * Instances des classes du plugin.
     */
    public $post_types;
    public $taxonomies;
    public $user_roles;
    public $admin;
    public $client_restrictions;
    public $client_management;
    public $client_dashboard;

    /**
     * Instance unique (Singleton).
     *
     * @return SUIVDEIN_Plugin
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructeur.
     */
    private function __construct() {
        $this->post_types          = new SUIVDEIN_Post_Types();
        $this->taxonomies          = new SUIVDEIN_Taxonomies();
        $this->user_roles          = new SUIVDEIN_User_Roles();
        $this->client_restrictions = new SUIVDEIN_Client_Restrictions();

        if (is_admin()) {
            $this->admin             = new SUIVDEIN_Admin();
            $this->client_management = new SUIVDEIN_Client_Management();
            $this->client_dashboard  = new SUIVDEIN_Client_Dashboard();
        }

        add_action('admin_init', array(__CLASS__, 'maybe_upgrade'));
    }

    /**
     * Activation du plugin.
     */
    public static function activate() {
        SUIVDEIN_Post_Types::register_post_type();
        SUIVDEIN_Taxonomies::register_taxonomy();
        SUIVDEIN_User_Roles::add_client_role();

        self::maybe_upgrade();

        flush_rewrite_rules();
    }

    /**
     * Désactivation du plugin.
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Migrer les données des anciennes versions (clés non préfixées).
     */
    public static function maybe_upgrade() {
        $installed = get_option('suivdein_db_version', '');

        if (version_compare((string) $installed, '1.3.0', '<')) {
            self::migrate_to_130();
        }

        if ($installed !== SUIVDEIN_VERSION) {
            update_option('suivdein_db_version', SUIVDEIN_VERSION, false);
        }
    }

    /**
     * Migration 1.3.0 : préfixage des métadonnées et du rôle client.
     */
    private static function migrate_to_130() {
        global $wpdb;

        // Métadonnées des interventions.
        $post_meta_map = array(
            '_date_intervention'        => '_suivdein_date_intervention',
            '_intervention_terminee'    => '_suivdein_terminee',
            '_intervention_description' => '_suivdein_description',
        );
        foreach ($post_meta_map as $old_key => $new_key) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration.
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$wpdb->postmeta} pm
                     INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                     SET pm.meta_key = %s
                     WHERE pm.meta_key = %s AND p.post_type = %s",
                    $new_key,
                    $old_key,
                    SUIVDEIN_POST_TYPE
                )
            );
        }

        // Métadonnées des projets.
        $term_meta_map = array(
            'quota'           => 'suivdein_quota',
            'date_expiration' => 'suivdein_date_expiration',
            'client_info'     => 'suivdein_client_info',
            'projet_url'      => 'suivdein_projet_url',
        );
        foreach ($term_meta_map as $old_key => $new_key) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration.
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$wpdb->termmeta} tm
                     INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
                     SET tm.meta_key = %s
                     WHERE tm.meta_key = %s AND tt.taxonomy = %s",
                    $new_key,
                    $old_key,
                    SUIVDEIN_TAXONOMY
                )
            );
        }

        // Rôle client : ancien rôle "bsdclient" vers le rôle préfixé.
        SUIVDEIN_User_Roles::add_client_role();
        $legacy_clients = get_users(array('role' => 'bsdclient', 'fields' => 'ID'));
        $user_meta_map  = array(
            'client_projets'       => SUIVDEIN_User_Roles::META_PROJETS,
            'client_company'       => SUIVDEIN_User_Roles::META_COMPANY,
            'client_contact_phone' => SUIVDEIN_User_Roles::META_PHONE,
        );
        foreach ($legacy_clients as $user_id) {
            $user = get_user_by('id', $user_id);
            if (!$user) {
                continue;
            }
            $user->remove_role('bsdclient');
            $user->add_role(SUIVDEIN_CLIENT_ROLE);

            foreach ($user_meta_map as $old_key => $new_key) {
                $value = get_user_meta($user_id, $old_key, true);
                if ('' !== $value && '' === get_user_meta($user_id, $new_key, true)) {
                    update_user_meta($user_id, $new_key, $value);
                }
                delete_user_meta($user_id, $old_key);
            }
        }
        remove_role('bsdclient');

        // Nettoyer les anciennes capacités inutilisées.
        $admin_role = get_role('administrator');
        if ($admin_role) {
            foreach (suivdein_legacy_capabilities() as $cap) {
                $admin_role->remove_cap($cap);
            }
        }
    }
}
