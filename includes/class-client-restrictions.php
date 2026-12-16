<?php
/**
 * Gestion des restrictions pour les clients
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Client_Restrictions {

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        // Enregistré pour tous : l'utilisateur n'est pas encore connecté lors du login.
        add_filter('login_redirect', array($this, 'login_redirect'), 10, 3);
    }

    /**
     * Initialisation : n'applique les restrictions qu'aux clients.
     */
    public function init() {
        if (!SUIVDEIN_User_Roles::is_client()) {
            return;
        }

        add_action('admin_menu', array($this, 'restrict_admin_menu'), 9999);
        add_action('admin_init', array($this, 'block_unauthorized_pages'), 1);
        add_filter('show_admin_bar', '__return_false');
        add_action('admin_bar_menu', array($this, 'remove_admin_bar_links'), 999);
    }

    /**
     * Restreindre le menu admin pour les clients.
     */
    public function restrict_admin_menu() {
        $menus_to_remove = array(
            'index.php',
            'separator1',
            'edit.php',
            'upload.php',
            'edit.php?post_type=page',
            'edit-comments.php',
            'separator2',
            'themes.php',
            'plugins.php',
            'users.php',
            'tools.php',
            'options-general.php',
            'separator-last',
            'edit.php?post_type=' . SUIVDEIN_POST_TYPE,
        );

        foreach ($menus_to_remove as $menu) {
            remove_menu_page($menu);
        }
    }

    /**
     * Bloquer l'accès aux pages admin non autorisées.
     */
    public function block_unauthorized_pages() {
        global $pagenow;

        if (wp_doing_ajax()) {
            return;
        }

        $dashboard_url = admin_url('admin.php?page=' . SUIVDEIN_Client_Dashboard::PAGE_SLUG);

        if ('admin.php' === $pagenow) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Lecture du slug de page uniquement.
            $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
            if (SUIVDEIN_Client_Dashboard::PAGE_SLUG !== $page) {
                wp_safe_redirect($dashboard_url);
                exit;
            }
            return;
        }

        if (in_array($pagenow, array('profile.php', 'admin-post.php'), true)) {
            return;
        }

        wp_safe_redirect($dashboard_url);
        exit;
    }

    /**
     * Rediriger les clients vers leur tableau de bord après connexion.
     *
     * @param string           $redirect_to URL de redirection.
     * @param string           $requested   URL demandée.
     * @param WP_User|WP_Error $user        Utilisateur.
     * @return string
     */
    public function login_redirect($redirect_to, $requested, $user) {
        if ($user instanceof WP_User && SUIVDEIN_User_Roles::is_client($user)) {
            return admin_url('admin.php?page=' . SUIVDEIN_Client_Dashboard::PAGE_SLUG);
        }
        return $redirect_to;
    }

    /**
     * Supprimer les liens inutiles de la barre d'admin.
     *
     * @param WP_Admin_Bar $wp_admin_bar Barre d'admin.
     */
    public function remove_admin_bar_links($wp_admin_bar) {
        $nodes = array(
            'wp-logo', 'about', 'wporg', 'documentation', 'support-forums', 'feedback',
            'site-name', 'view-site', 'dashboard', 'themes', 'widgets', 'menus',
            'new-content', 'comments', 'customize',
        );
        foreach ($nodes as $node) {
            $wp_admin_bar->remove_node($node);
        }
    }

    /**
     * Vérifier si un client peut voir une intervention spécifique.
     *
     * @param int      $post_id ID de l'intervention.
     * @param int|null $user_id ID utilisateur.
     * @return bool
     */
    public static function can_client_view_intervention($post_id, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        $client_projets = SUIVDEIN_User_Roles::get_client_projets($user_id);
        if (empty($client_projets)) {
            return false;
        }

        $intervention_projets = wp_get_post_terms($post_id, SUIVDEIN_TAXONOMY, array('fields' => 'ids'));
        if (is_wp_error($intervention_projets)) {
            return false;
        }

        return !empty(array_intersect($client_projets, array_map('intval', $intervention_projets)));
    }

    /**
     * Obtenir les statistiques pour un client.
     *
     * @param int|null $user_id ID utilisateur.
     * @return array
     */
    public static function get_client_stats($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        $client_projets = SUIVDEIN_User_Roles::get_client_projets($user_id);

        if (empty($client_projets)) {
            return array(
                'total_interventions'     => 0,
                'interventions_terminees' => 0,
                'interventions_en_cours'  => 0,
                'projets_count'           => 0,
            );
        }

        $args_total = array(
            'post_type'              => SUIVDEIN_POST_TYPE,
            'post_status'            => 'publish',
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                array(
                    'taxonomy' => SUIVDEIN_TAXONOMY,
                    'field'    => 'term_id',
                    'terms'    => $client_projets,
                    'operator' => 'IN',
                ),
            ),
        );

        $total_query         = new WP_Query($args_total);
        $total_interventions = (int) $total_query->found_posts;

        $args_completed               = $args_total;
        $args_completed['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            array(
                'key'   => SUIVDEIN_Post_Types::META_TERMINEE,
                'value' => '1',
            ),
        );

        $completed_query         = new WP_Query($args_completed);
        $interventions_terminees = (int) $completed_query->found_posts;

        return array(
            'total_interventions'     => $total_interventions,
            'interventions_terminees' => $interventions_terminees,
            'interventions_en_cours'  => $total_interventions - $interventions_terminees,
            'projets_count'           => count($client_projets),
        );
    }
}
