<?php
/**
 * Dashboard personnalisé pour les clients
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Client_Dashboard {

    const PAGE_SLUG = 'suivdein-client-dashboard';

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_client_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Ajouter le menu pour les clients.
     */
    public function add_client_menu() {
        if (!SUIVDEIN_User_Roles::is_client()) {
            return;
        }

        add_menu_page(
            __('Mes Interventions', 'suivi-des-interventions'),
            __('Mes Interventions', 'suivi-des-interventions'),
            'read',
            self::PAGE_SLUG,
            array($this, 'render_interventions_page'),
            suivdein_get_menu_icon(),
            3
        );
    }

    /**
     * Enqueue les scripts et styles.
     *
     * @param string $hook Suffixe de la page courante.
     */
    public function enqueue_scripts($hook) {
        if ('toplevel_page_' . self::PAGE_SLUG !== $hook) {
            return;
        }

        wp_enqueue_style(
            'suivdein-client-dashboard',
            SUIVDEIN_PLUGIN_URL . 'admin/css/client-dashboard.css',
            array(),
            SUIVDEIN_VERSION
        );

        wp_enqueue_script(
            'suivdein-client-dashboard',
            SUIVDEIN_PLUGIN_URL . 'admin/js/client-dashboard.js',
            array('jquery', 'wp-i18n'),
            SUIVDEIN_VERSION,
            true
        );

        wp_set_script_translations('suivdein-client-dashboard', 'suivi-des-interventions', SUIVDEIN_PLUGIN_DIR . 'languages');
    }

    /**
     * Rendu de la page des interventions.
     */
    public function render_interventions_page() {
        if (!SUIVDEIN_User_Roles::is_client()) {
            wp_die(esc_html__('Accès refusé.', 'suivi-des-interventions'));
        }

        $user_id        = get_current_user_id();
        $user           = wp_get_current_user();
        $client_projets = SUIVDEIN_User_Roles::get_client_projets($user_id);
        $stats          = SUIVDEIN_Client_Restrictions::get_client_stats($user_id);
        $interventions  = $this->get_client_interventions($client_projets);
        $projets_info   = $this->get_projets_info($client_projets);
        ?>
        <div class="wrap si-client-dashboard">
            <h1><?php esc_html_e('Mes Interventions', 'suivi-des-interventions'); ?></h1>

            <div class="client-welcome-banner">
                <div class="welcome-content">
                    <h2>
                        <?php
                        /* translators: %s: Nom de l'utilisateur */
                        printf(esc_html__('Bonjour, %s', 'suivi-des-interventions'), esc_html($user->display_name));
                        ?>
                    </h2>
                    <p><?php esc_html_e('Bienvenue sur votre tableau de bord. Vous pouvez consulter toutes les interventions réalisées sur vos projets.', 'suivi-des-interventions'); ?></p>
                </div>
                <div class="welcome-badge">
                    <span class="badge-icon"><img src="<?php echo esc_url(SUIVDEIN_PLUGIN_URL . 'assets/logo-white.svg'); ?>" alt="<?php esc_attr_e('Suivi des Interventions', 'suivi-des-interventions'); ?>" width="100" class="suivdein-logo"></span>
                    <span class="badge-text"><?php esc_html_e('Mode Consultation', 'suivi-des-interventions'); ?></span>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">📊</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo esc_html(number_format_i18n($stats['projets_count'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('Projet(s)', 'suivi-des-interventions'); ?></div>
                    </div>
                </div>

                <div class="stat-card stat-success">
                    <div class="stat-icon">✓</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo esc_html(number_format_i18n($stats['interventions_terminees'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('Interventions terminées', 'suivi-des-interventions'); ?></div>
                    </div>
                </div>

                <div class="stat-card stat-warning">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo esc_html(number_format_i18n($stats['interventions_en_cours'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('En cours', 'suivi-des-interventions'); ?></div>
                    </div>
                </div>

                <div class="stat-card stat-info">
                    <div class="stat-icon">📝</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo esc_html(number_format_i18n($stats['total_interventions'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('Total interventions', 'suivi-des-interventions'); ?></div>
                    </div>
                </div>
            </div>

            <?php if (!empty($projets_info)) : ?>
            <div class="projects-section">
                <h2><?php esc_html_e('Vos Projets', 'suivi-des-interventions'); ?></h2>
                <div class="projects-grid">
                    <?php foreach ($projets_info as $projet) : ?>
                        <div class="project-card">
                            <div class="project-header">
                                <h3><?php echo esc_html($projet['name']); ?></h3>
                                <?php if ($projet['quota'] > 0) : ?>
                                    <span class="project-quota">
                                        <?php
                                        /* translators: %1$d: used, %2$d: quota */
                                        printf(esc_html__('%1$d/%2$d', 'suivi-des-interventions'), (int) $projet['progression']['used'], (int) $projet['quota']);
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($projet['quota'] > 0) : ?>
                                <?php
                                $suivdein_percentage  = (float) $projet['progression']['percentage'];
                                $suivdein_color_class = suivdein_get_progress_color_class($suivdein_percentage);
                                ?>
                                <div class="project-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill <?php echo esc_attr($suivdein_color_class); ?>" style="width: <?php echo esc_attr(min(100, $suivdein_percentage)); ?>%"></div>
                                    </div>
                                    <div class="progress-text">
                                        <?php
                                        /* translators: %1$d: remaining, %2$.1f: percentage with one decimal */
                                        printf(esc_html__('%1$d interventions restantes (%2$.1f%% utilisé)', 'suivi-des-interventions'), (int) $projet['progression']['remaining'], (float) $suivdein_percentage);
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($projet['date_expiration']) : ?>
                                <div class="project-expiration">
                                    <span class="expiration-icon">📅</span>
                                    <?php
                                    /* translators: %1$s: expiration date */
                                    printf(esc_html__('Expire le : %1$s', 'suivi-des-interventions'), esc_html(suivdein_format_date($projet['date_expiration'])));
                                    ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($projet['url']) : ?>
                                <div class="project-url">
                                    <a href="<?php echo esc_url($projet['url']); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php esc_html_e('Voir le site', 'suivi-des-interventions'); ?> ↗
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else : ?>
            <div class="no-projects-message">
                <div class="message-icon">⚠️</div>
                <h3><?php esc_html_e('Aucun projet assigné', 'suivi-des-interventions'); ?></h3>
                <p><?php esc_html_e('Aucun projet ne vous a été assigné pour le moment. Veuillez contacter l\'administrateur.', 'suivi-des-interventions'); ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($interventions)) : ?>
            <div class="filters-bar">
                <div class="filters-left">
                    <select id="filter-projet" class="filter-select">
                        <option value=""><?php esc_html_e('Tous les projets', 'suivi-des-interventions'); ?></option>
                        <?php foreach ($projets_info as $projet) : ?>
                            <option value="<?php echo esc_attr($projet['term_id']); ?>"><?php echo esc_html($projet['name']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select id="filter-status" class="filter-select">
                        <option value=""><?php esc_html_e('Tous les statuts', 'suivi-des-interventions'); ?></option>
                        <option value="completed"><?php esc_html_e('Terminées', 'suivi-des-interventions'); ?></option>
                        <option value="pending"><?php esc_html_e('En cours', 'suivi-des-interventions'); ?></option>
                    </select>

                    <div class="date-filter-wrapper">
                        <div class="date-filter-group">
                            <input type="date" id="filter-date-from" class="filter-date" aria-label="<?php esc_attr_e('Date de début', 'suivi-des-interventions'); ?>">
                            <span class="date-separator">→</span>
                            <input type="date" id="filter-date-to" class="filter-date" aria-label="<?php esc_attr_e('Date de fin', 'suivi-des-interventions'); ?>">
                        </div>
                        <div class="date-shortcuts">
                            <button type="button" class="date-shortcut" data-period="today"><?php esc_html_e('Aujourd\'hui', 'suivi-des-interventions'); ?></button>
                            <button type="button" class="date-shortcut" data-period="week"><?php esc_html_e('Cette semaine', 'suivi-des-interventions'); ?></button>
                            <button type="button" class="date-shortcut" data-period="month"><?php esc_html_e('Ce mois', 'suivi-des-interventions'); ?></button>
                            <button type="button" class="date-shortcut" data-period="year"><?php esc_html_e('Cette année', 'suivi-des-interventions'); ?></button>
                        </div>
                    </div>

                    <input type="search" id="search-interventions" class="filter-search" placeholder="<?php esc_attr_e('Rechercher...', 'suivi-des-interventions'); ?>">
                </div>

                <div class="filters-right">
                    <button type="button" id="reset-filters" class="button"><?php esc_html_e('Réinitialiser', 'suivi-des-interventions'); ?></button>
                </div>
            </div>

            <div class="interventions-list">
                <h2>
                    <?php esc_html_e('Liste des interventions', 'suivi-des-interventions'); ?>
                    <span class="interventions-count">(<?php echo esc_html(number_format_i18n(count($interventions))); ?>)</span>
                </h2>

                <div class="interventions-grid">
                    <?php foreach ($interventions as $intervention) : ?>
                        <div class="intervention-card"
                             data-projet="<?php echo esc_attr($intervention['projet_id']); ?>"
                             data-status="<?php echo esc_attr($intervention['terminee'] ? 'completed' : 'pending'); ?>"
                             data-date="<?php echo esc_attr($intervention['date_intervention']); ?>"
                             data-date-timestamp="<?php echo esc_attr($intervention['timestamp']); ?>">

                            <div class="intervention-header">
                                <h3 class="intervention-title"><?php echo esc_html($intervention['title']); ?></h3>
                                <?php if ($intervention['terminee']) : ?>
                                    <span class="intervention-status status-completed">✓ <?php esc_html_e('Terminée', 'suivi-des-interventions'); ?></span>
                                <?php else : ?>
                                    <span class="intervention-status status-pending">⏳ <?php esc_html_e('En cours', 'suivi-des-interventions'); ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="intervention-meta">
                                <div class="meta-item">
                                    <span class="meta-icon">📅</span>
                                    <span class="meta-label"><?php esc_html_e('Date :', 'suivi-des-interventions'); ?></span>
                                    <span class="meta-value"><?php echo esc_html($intervention['date_formatted']); ?></span>
                                </div>

                                <div class="meta-item">
                                    <span class="meta-icon">🏷️</span>
                                    <span class="meta-label"><?php esc_html_e('Projet :', 'suivi-des-interventions'); ?></span>
                                    <span class="meta-value"><?php echo esc_html($intervention['projet_name']); ?></span>
                                </div>
                            </div>

                            <?php if (!empty($intervention['content'])) : ?>
                                <div class="intervention-content">
                                    <?php echo esc_html(wp_trim_words(wp_strip_all_tags($intervention['content']), 30, '...')); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($intervention['description'])) : ?>
                                <div class="intervention-description">
                                    <strong><?php esc_html_e('Description :', 'suivi-des-interventions'); ?></strong>
                                    <?php echo wp_kses_post(wpautop($intervention['description'])); ?>
                                </div>
                            <?php endif; ?>

                            <div class="intervention-footer">
                                <span class="intervention-date-created">
                                    <?php
                                    /* translators: %1$s: Date */
                                    printf(esc_html__('Créée le %1$s', 'suivi-des-interventions'), esc_html(suivdein_format_date($intervention['date_created'])));
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="no-results" hidden>
                    <p><?php esc_html_e('Aucune intervention ne correspond à vos critères de recherche.', 'suivi-des-interventions'); ?></p>
                </div>
            </div>
            <?php else : ?>
            <div class="no-interventions-message">
                <div class="message-icon">📭</div>
                <h3><?php esc_html_e('Aucune intervention', 'suivi-des-interventions'); ?></h3>
                <p><?php esc_html_e('Aucune intervention n\'a encore été créée pour vos projets.', 'suivi-des-interventions'); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Récupérer les interventions du client.
     *
     * @param int[] $client_projets Projets du client.
     * @return array
     */
    private function get_client_interventions($client_projets) {
        if (empty($client_projets)) {
            return array();
        }

        $posts = get_posts(
            array(
                'post_type'      => SUIVDEIN_POST_TYPE,
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    array(
                        'taxonomy' => SUIVDEIN_TAXONOMY,
                        'field'    => 'term_id',
                        'terms'    => $client_projets,
                        'operator' => 'IN',
                    ),
                ),
            )
        );

        $interventions = array();

        foreach ($posts as $post) {
            $meta      = SUIVDEIN_Post_Types::get_intervention_meta($post->ID);
            $terms     = wp_get_post_terms($post->ID, SUIVDEIN_TAXONOMY);
            $has_terms = !empty($terms) && !is_wp_error($terms);
            $date      = (string) $meta['date_intervention'];

            $interventions[] = array(
                'ID'                => $post->ID,
                'title'             => get_the_title($post),
                'content'           => $post->post_content,
                'date_created'      => $post->post_date,
                'date_intervention' => $date,
                'timestamp'         => $date ? (string) strtotime($date) : '0',
                'date_formatted'    => $date ? suivdein_format_date($date) : __('Non définie', 'suivi-des-interventions'),
                'terminee'          => '1' === (string) $meta['intervention_terminee'],
                'description'       => $meta['description'],
                'projet_name'       => $has_terms ? $terms[0]->name : __('Sans projet', 'suivi-des-interventions'),
                'projet_id'         => $has_terms ? $terms[0]->term_id : 0,
            );
        }

        // Trier par date d'intervention (les interventions sans date en dernier).
        usort(
            $interventions,
            function ($a, $b) {
                return strcmp($b['date_intervention'], $a['date_intervention']);
            }
        );

        return $interventions;
    }

    /**
     * Récupérer les informations des projets.
     *
     * @param int[] $client_projets Projets du client.
     * @return array
     */
    private function get_projets_info($client_projets) {
        if (empty($client_projets)) {
            return array();
        }

        $projets = get_terms(
            array(
                'taxonomy'   => SUIVDEIN_TAXONOMY,
                'include'    => $client_projets,
                'hide_empty' => false,
            )
        );

        if (is_wp_error($projets)) {
            return array();
        }

        $projets_info = array();
        foreach ($projets as $projet) {
            $meta = SUIVDEIN_Taxonomies::get_projet_meta($projet->term_id);

            $projets_info[] = array(
                'term_id'         => $projet->term_id,
                'name'            => $projet->name,
                'quota'           => (int) $meta['quota'],
                'date_expiration' => $meta['date_expiration'],
                'url'             => $meta['projet_url'],
                'progression'     => SUIVDEIN_Taxonomies::get_projet_progression($projet->term_id),
            );
        }

        return $projets_info;
    }
}
