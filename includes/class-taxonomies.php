<?php
/**
 * Gestion des Taxonomies personnalisées
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Taxonomies {

    const META_QUOTA       = 'suivdein_quota';
    const META_EXPIRATION  = 'suivdein_date_expiration';
    const META_CLIENT_INFO = 'suivdein_client_info';
    const META_URL         = 'suivdein_projet_url';

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('init', array(__CLASS__, 'register_taxonomy'));
        add_action(SUIVDEIN_TAXONOMY . '_add_form_fields', array($this, 'add_projet_fields'));
        add_action(SUIVDEIN_TAXONOMY . '_edit_form_fields', array($this, 'edit_projet_fields'));
        add_action('created_' . SUIVDEIN_TAXONOMY, array($this, 'save_projet_fields'));
        add_action('edited_' . SUIVDEIN_TAXONOMY, array($this, 'save_projet_fields'));
    }

    /**
     * Enregistrer la taxonomie projet.
     */
    public static function register_taxonomy() {
        if (taxonomy_exists(SUIVDEIN_TAXONOMY)) {
            return;
        }

        $labels = array(
            'name'              => __('Projects', 'fab2dev-intervention-tracker'),
            'singular_name'     => __('Project', 'fab2dev-intervention-tracker'),
            'search_items'      => __('Search for projects', 'fab2dev-intervention-tracker'),
            'all_items'         => __('All projects', 'fab2dev-intervention-tracker'),
            'parent_item'       => __('Parent project', 'fab2dev-intervention-tracker'),
            'parent_item_colon' => __('Parent project:', 'fab2dev-intervention-tracker'),
            'edit_item'         => __('Edit the project', 'fab2dev-intervention-tracker'),
            'update_item'       => __('Update the project', 'fab2dev-intervention-tracker'),
            'add_new_item'      => __('Add a new project', 'fab2dev-intervention-tracker'),
            'new_item_name'     => __('New project name', 'fab2dev-intervention-tracker'),
            'menu_name'         => __('Projects', 'fab2dev-intervention-tracker'),
        );

        register_taxonomy(
            SUIVDEIN_TAXONOMY,
            array(SUIVDEIN_POST_TYPE),
            array(
                'hierarchical'      => false,
                'labels'            => $labels,
                'public'            => false,
                'show_ui'           => true,
                'show_admin_column' => true,
                'query_var'         => false,
                'rewrite'           => false,
                'show_in_rest'      => false,
                'capabilities'      => array(
                    'manage_terms' => 'manage_options',
                    'edit_terms'   => 'manage_options',
                    'delete_terms' => 'manage_options',
                    'assign_terms' => 'edit_posts',
                ),
            )
        );
    }

    /**
     * Champs personnalisés lors de l'ajout d'un projet.
     *
     * @param string $taxonomy Taxonomie.
     */
    public function add_projet_fields($taxonomy) {
        $term = null;
        include SUIVDEIN_PLUGIN_DIR . 'admin/partials/projet-fields.php';
    }

    /**
     * Champs personnalisés lors de l'édition d'un projet.
     *
     * @param WP_Term $term Terme.
     */
    public function edit_projet_fields($term) {
        include SUIVDEIN_PLUGIN_DIR . 'admin/partials/projet-fields.php';
    }

    /**
     * Sauvegarder les champs personnalisés du projet.
     *
     * @param int $term_id ID du terme.
     */
    public function save_projet_fields($term_id) {
        if (
            !isset($_POST['suivdein_projet_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['suivdein_projet_nonce'])), 'suivdein_save_projet')
        ) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['suivdein_quota'])) {
            update_term_meta($term_id, self::META_QUOTA, absint(wp_unslash($_POST['suivdein_quota'])));
        }

        if (isset($_POST['suivdein_date_expiration'])) {
            $date = suivdein_sanitize_date(sanitize_text_field(wp_unslash($_POST['suivdein_date_expiration'])));
            update_term_meta($term_id, self::META_EXPIRATION, $date);
        }

        if (isset($_POST['suivdein_client_info'])) {
            update_term_meta($term_id, self::META_CLIENT_INFO, sanitize_textarea_field(wp_unslash($_POST['suivdein_client_info'])));
        }

        if (isset($_POST['suivdein_projet_url'])) {
            update_term_meta($term_id, self::META_URL, esc_url_raw(wp_unslash($_POST['suivdein_projet_url'])));
        }
    }

    /**
     * Obtenir les meta données d'un projet.
     *
     * @param int $term_id ID du terme.
     * @return array
     */
    public static function get_projet_meta($term_id) {
        return array(
            'quota'           => get_term_meta($term_id, self::META_QUOTA, true),
            'date_expiration' => get_term_meta($term_id, self::META_EXPIRATION, true),
            'client_info'     => get_term_meta($term_id, self::META_CLIENT_INFO, true),
            'projet_url'      => get_term_meta($term_id, self::META_URL, true),
        );
    }

    /**
     * Calculer la progression d'un projet.
     *
     * @param int $term_id ID du terme.
     * @return array
     */
    public static function get_projet_progression($term_id) {
        $quota = (int) get_term_meta($term_id, self::META_QUOTA, true);
        if ($quota <= 0) {
            return array(
                'quota'      => 0,
                'used'       => 0,
                'remaining'  => 0,
                'percentage' => 0,
            );
        }

        // Compter les interventions terminées pour ce projet.
        $query = new WP_Query(
            array(
                'post_type'              => SUIVDEIN_POST_TYPE,
                'post_status'            => 'publish',
                'posts_per_page'         => 1,
                'fields'                 => 'ids',
                'no_found_rows'          => false,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
                'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    array(
                        'taxonomy' => SUIVDEIN_TAXONOMY,
                        'field'    => 'term_id',
                        'terms'    => (int) $term_id,
                    ),
                ),
                'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                    array(
                        'key'   => SUIVDEIN_Post_Types::META_TERMINEE,
                        'value' => '1',
                    ),
                ),
            )
        );

        $used       = (int) $query->found_posts;
        $remaining  = max(0, $quota - $used);
        $percentage = ($used / $quota) * 100;

        return array(
            'quota'      => $quota,
            'used'       => $used,
            'remaining'  => $remaining,
            'percentage' => round($percentage, 2),
        );
    }
}
