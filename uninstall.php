<?php
/**
 * Script de désinstallation du plugin Fab2dev Intervention Tracker
 *
 * Exécuté quand le plugin est supprimé via l'interface WordPress.
 * Supprime uniquement les données créées par le plugin.
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Vérifier que la désinstallation est légitime.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Supprimer les données du plugin pour le site courant.
 */
function suivdein_uninstall_site() {
    $post_type = 'suivdein_post';
    $taxonomy  = 'suivdein_projet';

    // Le plugin n'est pas chargé pendant la désinstallation : enregistrer
    // temporairement le type de contenu et la taxonomie pour les API WordPress.
    if (!post_type_exists($post_type)) {
        register_post_type($post_type, array('public' => false));
    }
    if (!taxonomy_exists($taxonomy)) {
        register_taxonomy($taxonomy, array($post_type), array('public' => false));
    }

    // 1. Interventions (wp_delete_post supprime aussi métadonnées et relations).
    $intervention_ids = get_posts(
        array(
            'post_type'      => $post_type,
            // 'any' exclut la corbeille et les brouillons automatiques.
            'post_status'    => array_keys(get_post_stati()),
            'posts_per_page' => -1,
            'fields'         => 'ids',
        )
    );
    foreach ($intervention_ids as $intervention_id) {
        wp_delete_post((int) $intervention_id, true);
    }

    // 2. Projets (wp_delete_term supprime aussi les métadonnées du terme).
    $projet_ids = get_terms(
        array(
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
            'fields'     => 'ids',
        )
    );
    if (!is_wp_error($projet_ids)) {
        foreach ($projet_ids as $projet_id) {
            wp_delete_term((int) $projet_id, $taxonomy);
        }
    }

    // 3. Rôle client : rebasculer les utilisateurs en abonnés puis supprimer le rôle.
    foreach (array('suivdein_client', 'bsdclient') as $role) {
        $user_ids = get_users(array('role' => $role, 'fields' => 'ID'));
        foreach ($user_ids as $user_id) {
            $user = get_user_by('id', $user_id);
            if ($user) {
                $user->remove_role($role);
                if (empty($user->roles)) {
                    $user->add_role('subscriber');
                }
            }
        }
        remove_role($role);
    }

    // 4. Anciennes capacités (versions < 1.3.0).
    $legacy_caps = array(
        'edit_intervention', 'read_intervention', 'delete_intervention', 'edit_interventions',
        'edit_others_interventions', 'publish_interventions', 'read_private_interventions',
        'delete_interventions', 'delete_private_interventions', 'delete_published_interventions',
        'delete_others_interventions', 'edit_private_interventions', 'edit_published_interventions',
        'read_interventions',
    );
    foreach (array('administrator', 'editor') as $role_name) {
        $role = get_role($role_name);
        if ($role) {
            foreach ($legacy_caps as $cap) {
                $role->remove_cap($cap);
            }
        }
    }

    // 5. Options.
    delete_option('suivdein_db_version');
}

// 6. Métadonnées utilisateurs (table partagée par tous les sites d'un réseau).
foreach (array('suivdein_client_projets', 'suivdein_client_company', 'suivdein_client_phone') as $suivdein_meta_key) {
    delete_metadata('user', 0, $suivdein_meta_key, '', true);
}

if (is_multisite()) {
    $suivdein_site_ids = get_sites(array('fields' => 'ids', 'number' => 0));
    foreach ($suivdein_site_ids as $suivdein_site_id) {
        switch_to_blog((int) $suivdein_site_id);
        suivdein_uninstall_site();
        restore_current_blog();
    }
} else {
    suivdein_uninstall_site();
}
