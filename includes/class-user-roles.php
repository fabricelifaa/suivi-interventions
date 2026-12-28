<?php
/**
 * Gestion des rôles utilisateurs personnalisés
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_User_Roles {

    const META_PROJETS = 'suivdein_client_projets';
    const META_COMPANY = 'suivdein_client_company';
    const META_PHONE   = 'suivdein_client_phone';

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('edit_user_profile', array($this, 'add_client_projet_fields'));
        add_action('edit_user_profile_update', array($this, 'save_client_projet_fields'));
    }

    /**
     * Ajouter le rôle client.
     */
    public static function add_client_role() {
        if (get_role(SUIVDEIN_CLIENT_ROLE)) {
            return;
        }

        add_role(
            SUIVDEIN_CLIENT_ROLE,
            __('Client', 'fab2dev-intervention-tracker'),
            array('read' => true)
        );
    }

    /**
     * Vérifier si un utilisateur est un client (et pas un administrateur).
     *
     * @param WP_User|int|null $user Utilisateur (courant par défaut).
     * @return bool
     */
    public static function is_client($user = null) {
        if (null === $user) {
            $user = wp_get_current_user();
        } elseif (is_numeric($user)) {
            $user = get_user_by('id', (int) $user);
        }

        if (!$user instanceof WP_User || !$user->exists()) {
            return false;
        }

        $roles = (array) $user->roles;
        return in_array(SUIVDEIN_CLIENT_ROLE, $roles, true) && !in_array('administrator', $roles, true);
    }

    /**
     * Afficher les champs projets lorsqu'un administrateur édite un client.
     *
     * @param WP_User $user Utilisateur édité.
     */
    public function add_client_projet_fields($user) {
        if (!current_user_can('manage_options') || !in_array(SUIVDEIN_CLIENT_ROLE, (array) $user->roles, true)) {
            return;
        }

        $selected_projets  = self::get_client_projets($user->ID);
        $suivdein_projets  = get_terms(
            array(
                'taxonomy'   => SUIVDEIN_TAXONOMY,
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        include SUIVDEIN_PLUGIN_DIR . 'admin/partials/client-projet-fields.php';
    }

    /**
     * Sauvegarder les champs projets d'un client.
     *
     * @param int $user_id ID utilisateur.
     */
    public function save_client_projet_fields($user_id) {
        if (
            !isset($_POST['suivdein_client_projets_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['suivdein_client_projets_nonce'])), 'suivdein_save_client_projets')
        ) {
            return;
        }

        if (!current_user_can('manage_options') || !current_user_can('edit_user', $user_id)) {
            return;
        }

        $client_projets = isset($_POST['suivdein_client_projets'])
            ? array_filter(array_map('absint', (array) wp_unslash($_POST['suivdein_client_projets'])))
            : array();

        update_user_meta($user_id, self::META_PROJETS, array_values($client_projets));

        if (isset($_POST['suivdein_client_company'])) {
            update_user_meta($user_id, self::META_COMPANY, sanitize_text_field(wp_unslash($_POST['suivdein_client_company'])));
        }

        if (isset($_POST['suivdein_client_phone'])) {
            update_user_meta($user_id, self::META_PHONE, sanitize_text_field(wp_unslash($_POST['suivdein_client_phone'])));
        }
    }

    /**
     * Obtenir les projets d'un client.
     *
     * @param int $user_id ID utilisateur.
     * @return int[]
     */
    public static function get_client_projets($user_id) {
        $projets = get_user_meta($user_id, self::META_PROJETS, true);
        if (!is_array($projets)) {
            return array();
        }
        return array_values(array_filter(array_map('intval', $projets)));
    }

    /**
     * Vérifier si un client a accès à un projet.
     *
     * @param int $user_id   ID utilisateur.
     * @param int $projet_id ID projet.
     * @return bool
     */
    public static function client_has_projet_access($user_id, $projet_id) {
        return in_array((int) $projet_id, self::get_client_projets($user_id), true);
    }

    /**
     * Obtenir les informations supplémentaires d'un client.
     *
     * @param int $user_id ID utilisateur.
     * @return array
     */
    public static function get_client_info($user_id) {
        return array(
            'company' => get_user_meta($user_id, self::META_COMPANY, true),
            'phone'   => get_user_meta($user_id, self::META_PHONE, true),
            'projets' => self::get_client_projets($user_id),
        );
    }
}
