<?php
/**
 * Gestion des Post Types personnalisés
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Post_Types {

    const META_DATE        = '_suivdein_date_intervention';
    const META_TERMINEE    = '_suivdein_terminee';
    const META_DESCRIPTION = '_suivdein_description';

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('add_meta_boxes_' . SUIVDEIN_POST_TYPE, array($this, 'add_meta_boxes'));
        add_action('save_post_' . SUIVDEIN_POST_TYPE, array($this, 'save_meta_boxes'), 10, 2);
    }

    /**
     * Enregistrer le post type intervention.
     */
    public static function register_post_type() {
        if (post_type_exists(SUIVDEIN_POST_TYPE)) {
            return;
        }

        $labels = array(
            'name'               => __('Interventions', 'suivi-des-interventions'),
            'singular_name'      => __('Intervention', 'suivi-des-interventions'),
            'menu_name'          => __('Interventions', 'suivi-des-interventions'),
            'name_admin_bar'     => __('Intervention', 'suivi-des-interventions'),
            'add_new'            => __('Ajouter une intervention', 'suivi-des-interventions'),
            'add_new_item'       => __('Ajouter une nouvelle intervention', 'suivi-des-interventions'),
            'new_item'           => __('Nouvelle intervention', 'suivi-des-interventions'),
            'edit_item'          => __('Modifier l\'intervention', 'suivi-des-interventions'),
            'view_item'          => __('Voir l\'intervention', 'suivi-des-interventions'),
            'all_items'          => __('Toutes les interventions', 'suivi-des-interventions'),
            'search_items'       => __('Rechercher des interventions', 'suivi-des-interventions'),
            'parent_item_colon'  => __('Intervention parent :', 'suivi-des-interventions'),
            'not_found'          => __('Aucune intervention trouvée.', 'suivi-des-interventions'),
            'not_found_in_trash' => __('Aucune intervention trouvée dans la corbeille.', 'suivi-des-interventions'),
        );

        register_post_type(
            SUIVDEIN_POST_TYPE,
            array(
                'labels'             => $labels,
                'public'             => false,
                'publicly_queryable' => false,
                'show_ui'            => true,
                'show_in_menu'       => true,
                'query_var'          => false,
                'rewrite'            => false,
                // Seuls les utilisateurs pouvant éditer des articles gèrent les interventions.
                'capability_type'    => 'post',
                'map_meta_cap'       => true,
                'has_archive'        => false,
                'hierarchical'       => false,
                'menu_position'      => 20,
                'menu_icon'          => suivdein_get_menu_icon(),
                'supports'           => array('title', 'editor'),
                'show_in_rest'       => false,
            )
        );
    }

    /**
     * Ajouter les meta boxes.
     */
    public function add_meta_boxes() {
        add_meta_box(
            'suivdein_intervention_details',
            __('Détails de l\'intervention', 'suivi-des-interventions'),
            array($this, 'render_meta_box'),
            SUIVDEIN_POST_TYPE,
            'normal',
            'high'
        );
    }

    /**
     * Rendu de la meta box.
     *
     * @param WP_Post $post Post courant.
     */
    public function render_meta_box($post) {
        include SUIVDEIN_PLUGIN_DIR . 'admin/partials/intervention-meta-box.php';
    }

    /**
     * Sauvegarder les meta boxes.
     *
     * @param int     $post_id ID du post.
     * @param WP_Post $post    Post.
     */
    public function save_meta_boxes($post_id, $post) {
        if (
            !isset($_POST['suivdein_intervention_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['suivdein_intervention_nonce'])), 'suivdein_save_intervention')
        ) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
            return;
        }

        // Date d'intervention (format Y-m-d attendu).
        if (isset($_POST['suivdein_date_intervention'])) {
            $date = suivdein_sanitize_date(sanitize_text_field(wp_unslash($_POST['suivdein_date_intervention'])));
            update_post_meta($post_id, self::META_DATE, $date);
        }

        // Intervention terminée.
        $terminee = isset($_POST['suivdein_terminee']) ? '1' : '0';
        update_post_meta($post_id, self::META_TERMINEE, $terminee);

        // Description supplémentaire.
        if (isset($_POST['suivdein_description'])) {
            update_post_meta($post_id, self::META_DESCRIPTION, wp_kses_post(wp_unslash($_POST['suivdein_description'])));
        }
    }

    /**
     * Obtenir les meta données d'une intervention.
     *
     * @param int $post_id ID du post.
     * @return array
     */
    public static function get_intervention_meta($post_id) {
        return array(
            'date_intervention'     => get_post_meta($post_id, self::META_DATE, true),
            'intervention_terminee' => get_post_meta($post_id, self::META_TERMINEE, true),
            'description'           => get_post_meta($post_id, self::META_DESCRIPTION, true),
        );
    }
}
