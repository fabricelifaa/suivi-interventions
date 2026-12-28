<?php
/**
 * Gestion de l'interface d'administration
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Admin {

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));

        add_filter('manage_' . SUIVDEIN_POST_TYPE . '_posts_columns', array($this, 'set_intervention_columns'));
        add_action('manage_' . SUIVDEIN_POST_TYPE . '_posts_custom_column', array($this, 'fill_intervention_columns'), 10, 2);
        add_filter('manage_edit-' . SUIVDEIN_POST_TYPE . '_sortable_columns', array($this, 'intervention_sortable_columns'));

        add_action('restrict_manage_posts', array($this, 'add_intervention_filters'));
        add_action('pre_get_posts', array($this, 'filter_interventions_query'));
    }

    /**
     * Définir les colonnes des interventions.
     *
     * @param array $columns Colonnes.
     * @return array
     */
    public function set_intervention_columns($columns) {
        $new_columns = array();
        if (isset($columns['cb'])) {
            $new_columns['cb'] = $columns['cb'];
        }
        $new_columns['title']                       = $columns['title'];
        $new_columns['suivdein_date']               = __('Date of intervention', 'fab2dev-intervention-tracker');
        $new_columns['taxonomy-' . SUIVDEIN_TAXONOMY] = __('Project', 'fab2dev-intervention-tracker');
        $new_columns['suivdein_quota']              = __('Quota Progression', 'fab2dev-intervention-tracker');
        $new_columns['suivdein_status']             = __('Status', 'fab2dev-intervention-tracker');
        $new_columns['date']                        = $columns['date'];

        return $new_columns;
    }

    /**
     * Remplir les colonnes personnalisées.
     *
     * @param string $column  Colonne.
     * @param int    $post_id ID du post.
     */
    public function fill_intervention_columns($column, $post_id) {
        switch ($column) {
            case 'suivdein_date':
                $date = get_post_meta($post_id, SUIVDEIN_Post_Types::META_DATE, true);
                if ($date) {
                    echo '<span class="intervention-date">' . esc_html(suivdein_format_date($date)) . '</span>';
                } else {
                    echo '<span class="inline-intervention-date-empty">' . esc_html__('Not defined', 'fab2dev-intervention-tracker') . '</span>';
                }
                break;

            case 'suivdein_quota':
                $terms = get_the_terms($post_id, SUIVDEIN_TAXONOMY);
                if ($terms && !is_wp_error($terms)) {
                    // Afficher seulement le premier projet.
                    $this->render_progress_bar(SUIVDEIN_Taxonomies::get_projet_progression($terms[0]->term_id));
                } else {
                    echo '<span class="no-quota">' . esc_html__('No quota', 'fab2dev-intervention-tracker') . '</span>';
                }
                break;

            case 'suivdein_status':
                if ('1' === get_post_meta($post_id, SUIVDEIN_Post_Types::META_TERMINEE, true)) {
                    echo '<span class="status-completed">✓ ' . esc_html__('Finished', 'fab2dev-intervention-tracker') . '</span>';
                } else {
                    echo '<span class="inline-status-pending">⏳ ' . esc_html__('In progress', 'fab2dev-intervention-tracker') . '</span>';
                }
                break;
        }
    }

    /**
     * Rendu de la barre de progression.
     *
     * @param array $progression Données de progression.
     */
    private function render_progress_bar($progression) {
        $percentage  = (float) $progression['percentage'];
        $color_class = 'inline-' . suivdein_get_progress_color_class($percentage);
        ?>
        <div class="inline-quota-progress-container">
            <div class="inline-quota-progress-bar">
                <div class="inline-quota-progress-fill <?php echo esc_attr($color_class); ?>" style="width: <?php echo esc_attr(min(100, $percentage)); ?>%"></div>
            </div>
            <div class="inline-quota-text">
                <?php
                printf(
                    /* translators: %1$d: remaining, %2$d: quota, %3$.1f: percentage with one decimal */
                    esc_html__('%1$d/%2$d remaining (%3$.1f%% used)', 'fab2dev-intervention-tracker'),
                    (int) $progression['remaining'],
                    (int) $progression['quota'],
                    (float) $percentage
                );
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Colonnes triables.
     *
     * @param array $columns Colonnes.
     * @return array
     */
    public function intervention_sortable_columns($columns) {
        $columns['suivdein_date']   = 'suivdein_date';
        $columns['suivdein_status'] = 'suivdein_status';
        return $columns;
    }

    /**
     * Ajouter les filtres dans la liste des interventions.
     *
     * @param string $post_type Type de contenu affiché.
     */
    public function add_intervention_filters($post_type) {
        if (SUIVDEIN_POST_TYPE !== $post_type) {
            return;
        }

        $filters = $this->get_request_filters();

        echo '<input type="date" name="suivdein_date_from" value="' . esc_attr($filters['date_from']) . '" aria-label="' . esc_attr__('Start date', 'fab2dev-intervention-tracker') . '" />';
        echo '<input type="date" name="suivdein_date_to" value="' . esc_attr($filters['date_to']) . '" aria-label="' . esc_attr__('End date', 'fab2dev-intervention-tracker') . '" />';

        echo '<select name="suivdein_status">';
        echo '<option value="">' . esc_html__('All statuses', 'fab2dev-intervention-tracker') . '</option>';
        echo '<option value="completed"' . selected($filters['status'], 'completed', false) . '>' . esc_html__('Finished', 'fab2dev-intervention-tracker') . '</option>';
        echo '<option value="pending"' . selected($filters['status'], 'pending', false) . '>' . esc_html__('In progress', 'fab2dev-intervention-tracker') . '</option>';
        echo '</select>';

        $projets = get_terms(array('taxonomy' => SUIVDEIN_TAXONOMY, 'hide_empty' => false));
        if (empty($projets) || is_wp_error($projets)) {
            return;
        }

        echo '<select name="suivdein_projet_filter">';
        echo '<option value="">' . esc_html__('All projects', 'fab2dev-intervention-tracker') . '</option>';
        foreach ($projets as $projet) {
            echo '<option value="' . esc_attr($projet->term_id) . '"' . selected($filters['projet'], (int) $projet->term_id, false) . '>' . esc_html($projet->name) . '</option>';
        }
        echo '</select>';
    }

    /**
     * Lire et valider les filtres de la liste.
     *
     * Les filtres sont de simples paramètres de lecture (GET) de la liste d'admin :
     * ils ne modifient aucune donnée, aucun nonce n'est donc nécessaire.
     *
     * @return array
     */
    private function get_request_filters() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $date_from = isset($_GET['suivdein_date_from']) ? suivdein_sanitize_date(sanitize_text_field(wp_unslash($_GET['suivdein_date_from']))) : '';
        $date_to   = isset($_GET['suivdein_date_to']) ? suivdein_sanitize_date(sanitize_text_field(wp_unslash($_GET['suivdein_date_to']))) : '';
        $status    = isset($_GET['suivdein_status']) ? sanitize_key(wp_unslash($_GET['suivdein_status'])) : '';
        $projet    = isset($_GET['suivdein_projet_filter']) ? absint(wp_unslash($_GET['suivdein_projet_filter'])) : 0;
        // phpcs:enable

        if (!in_array($status, array('completed', 'pending'), true)) {
            $status = '';
        }

        return array(
            'date_from' => $date_from,
            'date_to'   => $date_to,
            'status'    => $status,
            'projet'    => $projet,
        );
    }

    /**
     * Appliquer filtres et tris sur la liste des interventions.
     *
     * @param WP_Query $query Requête.
     */
    public function filter_interventions_query($query) {
        global $pagenow;

        if (!is_admin() || !$query->is_main_query() || 'edit.php' !== $pagenow || SUIVDEIN_POST_TYPE !== $query->get('post_type')) {
            return;
        }

        $filters    = $this->get_request_filters();
        $meta_query = $query->get('meta_query');
        $meta_query = is_array($meta_query) ? $meta_query : array();

        if ($filters['date_from']) {
            $meta_query[] = array(
                'key'     => SUIVDEIN_Post_Types::META_DATE,
                'value'   => $filters['date_from'],
                'compare' => '>=',
                'type'    => 'DATE',
            );
        }

        if ($filters['date_to']) {
            $meta_query[] = array(
                'key'     => SUIVDEIN_Post_Types::META_DATE,
                'value'   => $filters['date_to'],
                'compare' => '<=',
                'type'    => 'DATE',
            );
        }

        if ('completed' === $filters['status']) {
            $meta_query[] = array(
                'key'   => SUIVDEIN_Post_Types::META_TERMINEE,
                'value' => '1',
            );
        } elseif ('pending' === $filters['status']) {
            $meta_query[] = array(
                'relation' => 'OR',
                array(
                    'key'   => SUIVDEIN_Post_Types::META_TERMINEE,
                    'value' => '0',
                ),
                array(
                    'key'     => SUIVDEIN_Post_Types::META_TERMINEE,
                    'compare' => 'NOT EXISTS',
                ),
            );
        }

        if (!empty($meta_query)) {
            $query->set('meta_query', $meta_query); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        }

        if ($filters['projet']) {
            $tax_query   = $query->get('tax_query');
            $tax_query   = is_array($tax_query) ? $tax_query : array();
            $tax_query[] = array(
                'taxonomy' => SUIVDEIN_TAXONOMY,
                'field'    => 'term_id',
                'terms'    => $filters['projet'],
            );
            $query->set('tax_query', $tax_query); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
        }

        // Tri par colonnes personnalisées.
        $orderby = $query->get('orderby');
        if ('suivdein_date' === $orderby) {
            $query->set('meta_key', SUIVDEIN_Post_Types::META_DATE); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            $query->set('orderby', 'meta_value');
        } elseif ('suivdein_status' === $orderby) {
            $query->set('meta_key', SUIVDEIN_Post_Types::META_TERMINEE); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            $query->set('orderby', 'meta_value');
        }
    }

    /**
     * Enqueue les scripts et styles admin.
     *
     * @param string $hook Suffixe de la page courante.
     */
    public function enqueue_scripts($hook) {
        $screen = get_current_screen();
        if (!$screen) {
            return;
        }

        $is_plugin_screen = SUIVDEIN_POST_TYPE === $screen->post_type || SUIVDEIN_TAXONOMY === $screen->taxonomy;
        $is_user_screen   = in_array($hook, array('user-edit.php', 'profile.php'), true);

        if (!$is_plugin_screen && !$is_user_screen) {
            return;
        }

        wp_enqueue_style(
            'suivdein-admin',
            SUIVDEIN_PLUGIN_URL . 'admin/css/admin-style.css',
            array(),
            SUIVDEIN_VERSION
        );

        if ('edit-' . SUIVDEIN_POST_TYPE === $screen->id) {
            wp_enqueue_style(
                'suivdein-admin-lists',
                SUIVDEIN_PLUGIN_URL . 'admin/css/admin-lists-style.css',
                array('suivdein-admin'),
                SUIVDEIN_VERSION
            );
        }

        wp_enqueue_script(
            'suivdein-admin',
            SUIVDEIN_PLUGIN_URL . 'admin/js/admin-script.js',
            array('jquery', 'wp-i18n'),
            SUIVDEIN_VERSION,
            true
        );

        wp_set_script_translations('suivdein-admin', 'fab2dev-intervention-tracker');

        wp_localize_script(
            'suivdein-admin',
            'suivdeinAdminError',
            array(
                'msg'             => __('The date of intervention is required.', 'fab2dev-intervention-tracker'),
                'quotaMsg'        => __('This intervention will be counted in the quota', 'fab2dev-intervention-tracker'),
                'quotaPendingMsg' => __('This intervention will not be counted in the quota yet', 'fab2dev-intervention-tracker'),
                'futureDateMsg'   => __('This intervention is scheduled for the future.', 'fab2dev-intervention-tracker'),
                'noProjectConfirm' => __('No projects have been selected. The client will not be able to see any interventions. Do you want to continue?', 'fab2dev-intervention-tracker'),
            )
        );
    }
}
