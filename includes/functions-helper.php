<?php
/**
 * Fonctions utilitaires pour le plugin Fab2dev Intervention Tracker
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Valider une date au format Y-m-d.
 *
 * @param string $date Date saisie.
 * @return string Date valide ou chaîne vide.
 */
function suivdein_sanitize_date($date) {
    $date = trim((string) $date);
    if ('' === $date) {
        return '';
    }

    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return '';
    }

    return $date;
}

/**
 * Formater une date selon les préférences WordPress.
 *
 * @param string      $date   Date à formater.
 * @param string|null $format Format personnalisé (optionnel).
 * @return string Date formatée.
 */
function suivdein_format_date($date, $format = null) {
    if (!$date) {
        return '';
    }

    $timestamp = strtotime($date);
    if (false === $timestamp) {
        return '';
    }

    return date_i18n($format ? $format : get_option('date_format'), $timestamp);
}

/**
 * Obtenir la classe CSS d'une barre de progression selon le pourcentage.
 *
 * @param float $percentage Pourcentage.
 * @return string Classe CSS.
 */
function suivdein_get_progress_color_class($percentage) {
    if ($percentage > 80) {
        return 'quota-red';
    } elseif ($percentage > 45) {
        return 'quota-blue';
    }
    return 'quota-green';
}

/**
 * Anciennes capacités ajoutées par les versions < 1.3.0 (nettoyage).
 *
 * @return string[]
 */
function suivdein_legacy_capabilities() {
    return array(
        'edit_intervention',
        'read_intervention',
        'delete_intervention',
        'edit_interventions',
        'edit_others_interventions',
        'publish_interventions',
        'read_private_interventions',
        'delete_interventions',
        'delete_private_interventions',
        'delete_published_interventions',
        'delete_others_interventions',
        'edit_private_interventions',
        'edit_published_interventions',
        'read_interventions',
    );
}

/**
 * Obtenir toutes les interventions d'un projet avec leurs détails.
 *
 * @param int   $projet_id ID du projet.
 * @param array $args      Arguments supplémentaires pour la requête.
 * @return array
 */
function suivdein_get_interventions_by_projet($projet_id, $args = array()) {
    $default_args = array(
        'post_type'      => SUIVDEIN_POST_TYPE,
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            array(
                'taxonomy' => SUIVDEIN_TAXONOMY,
                'field'    => 'term_id',
                'terms'    => (int) $projet_id,
            ),
        ),
    );

    $interventions = get_posts(wp_parse_args($args, $default_args));

    $result = array();
    foreach ($interventions as $intervention) {
        $meta     = SUIVDEIN_Post_Types::get_intervention_meta($intervention->ID);
        $result[] = array(
            'ID'                => $intervention->ID,
            'title'             => $intervention->post_title,
            'content'           => $intervention->post_content,
            'date_created'      => $intervention->post_date,
            'date_intervention' => $meta['date_intervention'],
            'terminee'          => '1' === (string) $meta['intervention_terminee'],
            'description'       => $meta['description'],
            'author'            => get_the_author_meta('display_name', $intervention->post_author),
        );
    }

    return $result;
}

/**
 * Vérifier si un quota de projet est dépassé.
 *
 * @param int $projet_id ID du projet.
 * @return array
 */
function suivdein_check_quota_exceeded($projet_id) {
    $progression = SUIVDEIN_Taxonomies::get_projet_progression($projet_id);

    return array(
        'exceeded'   => $progression['percentage'] > 100,
        'at_limit'   => $progression['percentage'] >= 100,
        'warning'    => $progression['percentage'] > 80,
        'percentage' => $progression['percentage'],
        'used'       => $progression['used'],
        'quota'      => $progression['quota'],
        'remaining'  => $progression['remaining'],
    );
}

/**
 * Obtenir les projets en approche de la limite de quota.
 *
 * @param int $threshold Seuil de pourcentage (défaut : 80 %).
 * @return array
 */
function suivdein_get_projects_near_quota_limit($threshold = 80) {
    $projets = get_terms(array('taxonomy' => SUIVDEIN_TAXONOMY, 'hide_empty' => false));
    if (is_wp_error($projets)) {
        return array();
    }

    $projects_near_limit = array();
    foreach ($projets as $projet) {
        $progression = SUIVDEIN_Taxonomies::get_projet_progression($projet->term_id);
        if ($progression['quota'] > 0 && $progression['percentage'] >= $threshold) {
            $projects_near_limit[] = array(
                'id'          => $projet->term_id,
                'name'        => $projet->name,
                'progression' => $progression,
                'status'      => $progression['percentage'] >= 100 ? 'exceeded' : 'warning',
            );
        }
    }

    usort(
        $projects_near_limit,
        function ($a, $b) {
            return $b['progression']['percentage'] <=> $a['progression']['percentage'];
        }
    );

    return $projects_near_limit;
}

/**
 * Obtenir l'URL de la page de gestion des clients.
 *
 * @return string
 */
function suivdein_get_client_management_url() {
    return admin_url('edit.php?post_type=' . SUIVDEIN_POST_TYPE . '&page=' . SUIVDEIN_Client_Management::PAGE_SLUG);
}

/**
 * Icône du menu d'administration (logo du plugin, SVG encodé en data URI).
 *
 * Source : assets/logo-badge.svg. WordPress recolore automatiquement l'icône
 * selon le thème de couleurs de l'administration.
 *
 * @return string
 */
function suivdein_get_menu_icon() {
    return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNTYgMjU2IiB3aWR0aD0iMjAiIGhlaWdodD0iMjAiPjxwYXRoIGZpbGw9IiNhN2FhYWQiIGQ9Ik0xMjggMThBMTEwIDExMCAwIDEgMSAxOCAxMjhhMTcgMTcgMCAwIDEgMzQgMCA3NiA3NiAwIDEgMCA3Ni03NiAxNyAxNyAwIDAgMSAwLTM0WiIvPjxwYXRoIGZpbGw9IiNhN2FhYWQiIGQ9Ik03NC41NiAxMzcuNDRsMzAgMzBhMTYuNSAxNi41IDAgMCAwIDIyLjg4IDBsNTYtNTZhMTYuNSAxNi41IDAgMCAwLTIyLjg4LTIyLjg4TDExNiAxMzMuMTJsLTE4LjU2LTE4LjU2YTE2LjUgMTYuNSAwIDAgMC0yMi44OCAyMi44OFoiLz48L3N2Zz4=';
}
