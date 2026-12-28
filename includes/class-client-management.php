<?php
/**
 * Page de gestion des liaisons client-projet
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

class SUIVDEIN_Client_Management {

    const PAGE_SLUG = 'suivdein-client-management';

    /**
     * Suffixe de la page d'admin.
     *
     * @var string
     */
    private $hook_suffix = '';

    /**
     * Constructeur.
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_management_page'));
        add_action('wp_ajax_suivdein_update_client_projects', array($this, 'ajax_update_client_projects'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_notices', array($this, 'admin_notices'));
    }

    /**
     * Ajouter la page de gestion.
     */
    public function add_management_page() {
        $this->hook_suffix = (string) add_submenu_page(
            'edit.php?post_type=' . SUIVDEIN_POST_TYPE,
            __('Client Management', 'fab2dev-intervention-tracker'),
            __('Clients & Projects', 'fab2dev-intervention-tracker'),
            'manage_options',
            self::PAGE_SLUG,
            array($this, 'render_management_page')
        );

        if ($this->hook_suffix) {
            add_action('load-' . $this->hook_suffix, array($this, 'handle_bulk_assignment'));
        }
    }

    /**
     * Enqueue les scripts.
     *
     * @param string $hook Suffixe de la page courante.
     */
    public function enqueue_scripts($hook) {
        if (!$this->hook_suffix || $hook !== $this->hook_suffix) {
            return;
        }

        wp_enqueue_style(
            'suivdein-admin',
            SUIVDEIN_PLUGIN_URL . 'admin/css/admin-style.css',
            array(),
            SUIVDEIN_VERSION
        );

        wp_enqueue_style(
            'suivdein-client-management',
            SUIVDEIN_PLUGIN_URL . 'admin/css/client-management.css',
            array('suivdein-admin'),
            SUIVDEIN_VERSION
        );

        wp_enqueue_script(
            'suivdein-client-management',
            SUIVDEIN_PLUGIN_URL . 'admin/js/client-management.js',
            array('jquery', 'wp-i18n'),
            SUIVDEIN_VERSION,
            true
        );

        wp_set_script_translations('suivdein-client-management', 'fab2dev-intervention-tracker');

        wp_localize_script(
            'suivdein-client-management',
            'suivdeinClientManagement',
            array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('suivdein_client_management'),
                'strings' => array(
                    'confirm_delete' => __('Are you sure you want to delete this link?', 'fab2dev-intervention-tracker'),
                    'success_update' => __('Links successfully updated', 'fab2dev-intervention-tracker'),
                    'error_update'   => __('Error during update', 'fab2dev-intervention-tracker'),
                ),
            )
        );
    }

    /**
     * Traiter le formulaire d'assignation en lot (avant tout affichage).
     */
    public function handle_bulk_assignment() {
        if (!isset($_POST['suivdein_action']) || 'bulk_assign' !== sanitize_key(wp_unslash($_POST['suivdein_action']))) {
            return;
        }

        check_admin_referer('suivdein_bulk_assign', 'suivdein_bulk_nonce');

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions.', 'fab2dev-intervention-tracker'), '', array('response' => 403));
        }

        $project_id = isset($_POST['suivdein_bulk_project']) ? absint(wp_unslash($_POST['suivdein_bulk_project'])) : 0;
        $client_ids = isset($_POST['suivdein_bulk_clients'])
            ? array_filter(array_map('absint', (array) wp_unslash($_POST['suivdein_bulk_clients'])))
            : array();

        $redirect = admin_url('edit.php?post_type=' . SUIVDEIN_POST_TYPE . '&page=' . self::PAGE_SLUG);

        $term = $project_id ? get_term($project_id, SUIVDEIN_TAXONOMY) : null;
        if (!$term || is_wp_error($term) || empty($client_ids)) {
            wp_safe_redirect(add_query_arg('suivdein_notice', 'missing', $redirect));
            exit;
        }

        $updated_count = 0;
        foreach ($client_ids as $client_id) {
            if (!SUIVDEIN_User_Roles::is_client($client_id)) {
                continue;
            }
            $existing_projects = SUIVDEIN_User_Roles::get_client_projets($client_id);
            if (!in_array($project_id, $existing_projects, true)) {
                $existing_projects[] = $project_id;
                update_user_meta($client_id, SUIVDEIN_User_Roles::META_PROJETS, $existing_projects);
                ++$updated_count;
            }
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'suivdein_notice' => 'assigned',
                    'suivdein_count'  => $updated_count,
                ),
                $redirect
            )
        );
        exit;
    }

    /**
     * Afficher les notices après redirection.
     */
    public function admin_notices() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Affichage d'un message uniquement.
        if (!isset($_GET['page'], $_GET['suivdein_notice']) || self::PAGE_SLUG !== sanitize_key(wp_unslash($_GET['page']))) {
            return;
        }

        $notice = sanitize_key(wp_unslash($_GET['suivdein_notice']));
        $count  = isset($_GET['suivdein_count']) ? absint(wp_unslash($_GET['suivdein_count'])) : 0;
        // phpcs:enable

        if ('missing' === $notice) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Please select a project and at least one client.', 'fab2dev-intervention-tracker') . '</p></div>';
        } elseif ('assigned' === $notice) {
            echo '<div class="notice notice-success is-dismissible"><p>';
            /* translators: %d: number of clients */
            echo esc_html(sprintf(_n('Project assigned to %d client successfully.', 'Project assigned to %d clients successfully.', $count, 'fab2dev-intervention-tracker'), $count));
            echo '</p></div>';
        }
    }

    /**
     * Rendu de la page de gestion.
     */
    public function render_management_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions.', 'fab2dev-intervention-tracker'));
        }

        $all_clients        = get_users(array('role' => SUIVDEIN_CLIENT_ROLE));
        $clients            = $this->get_clients_with_projects($all_clients);
        $projects           = $this->get_all_projects();
        $unassigned_clients = $this->get_unassigned_clients($all_clients);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Customer and Project Management', 'fab2dev-intervention-tracker'); ?></h1>

            <div class="si-stats-cards">
                <div class="stats-card">
                    <h3><?php echo esc_html(number_format_i18n(count($clients))); ?></h3>
                    <p><?php esc_html_e('Clients with projects', 'fab2dev-intervention-tracker'); ?></p>
                </div>
                <div class="stats-card">
                    <h3><?php echo esc_html(number_format_i18n(count($projects))); ?></h3>
                    <p><?php esc_html_e('Total projects', 'fab2dev-intervention-tracker'); ?></p>
                </div>
                <div class="stats-card">
                    <h3><?php echo esc_html(number_format_i18n(count($unassigned_clients))); ?></h3>
                    <p><?php esc_html_e('Clients without a project', 'fab2dev-intervention-tracker'); ?></p>
                </div>
            </div>

            <?php if (!empty($unassigned_clients)) : ?>
            <div class="si-unassigned-section">
                <h2><?php esc_html_e('⚠ Clients without assigned projects', 'fab2dev-intervention-tracker'); ?></h2>
                <div class="unassigned-clients">
                    <?php foreach ($unassigned_clients as $client) : ?>
                        <div class="unassigned-client">
                            <strong><?php echo esc_html($client->display_name); ?></strong>
                            <span>(<?php echo esc_html($client->user_email); ?>)</span>
                            <a href="<?php echo esc_url(get_edit_user_link($client->ID)); ?>" class="button button-small">
                                <?php esc_html_e('Assign projects', 'fab2dev-intervention-tracker'); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <h2><?php esc_html_e('Existing client ↔ project links', 'fab2dev-intervention-tracker'); ?></h2>

            <div class="si-client-projects-grid">
                <?php foreach ($clients as $client_data) : ?>
                    <?php $suivdein_client = $client_data['client']; ?>
                    <div class="client-project-card" data-client-id="<?php echo esc_attr($suivdein_client->ID); ?>">
                        <div class="client-header">
                            <h3><?php echo esc_html($suivdein_client->display_name); ?></h3>
                            <span class="client-email"><?php echo esc_html($suivdein_client->user_email); ?></span>
                            <div class="client-actions">
                                <a href="<?php echo esc_url(get_edit_user_link($suivdein_client->ID)); ?>" class="button button-small">
                                    <?php esc_html_e('Edit', 'fab2dev-intervention-tracker'); ?>
                                </a>
                            </div>
                        </div>

                        <div class="client-projects">
                            <h4><?php esc_html_e('Assigned projects:', 'fab2dev-intervention-tracker'); ?></h4>
                            <?php if (!empty($client_data['projects'])) : ?>
                                <ul class="project-list">
                                    <?php foreach ($client_data['projects'] as $project) : ?>
                                        <?php
                                        $suivdein_progression = SUIVDEIN_Taxonomies::get_projet_progression($project->term_id);
                                        $suivdein_color_class = suivdein_get_progress_color_class($suivdein_progression['percentage']);
                                        ?>
                                        <li class="project-item">
                                            <span class="project-name"><?php echo esc_html($project->name); ?></span>
                                            <div class="mini-progress">
                                                <div class="mini-progress-bar">
                                                    <div class="mini-progress-fill <?php echo esc_attr($suivdein_color_class); ?>"
                                                         style="width: <?php echo esc_attr(min(100, (float) $suivdein_progression['percentage'])); ?>%"></div>
                                                </div>
                                                <span class="progress-text"><?php echo esc_html($suivdein_progression['used'] . '/' . $suivdein_progression['quota']); ?></span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else : ?>
                                <p class="no-projects"><?php esc_html_e('No projects assigned', 'fab2dev-intervention-tracker'); ?></p>
                            <?php endif; ?>

                            <?php $suivdein_stats = SUIVDEIN_Client_Restrictions::get_client_stats($suivdein_client->ID); ?>
                            <div class="client-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo esc_html(number_format_i18n($suivdein_stats['total_interventions'])); ?></span>
                                    <span class="stat-label"><?php esc_html_e('Visible interventions', 'fab2dev-intervention-tracker'); ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?php echo esc_html(number_format_i18n($suivdein_stats['interventions_terminees'])); ?></span>
                                    <span class="stat-label"><?php esc_html_e('Finished', 'fab2dev-intervention-tracker'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="si-bulk-assignment">
                <h2><?php esc_html_e('Quick assignment', 'fab2dev-intervention-tracker'); ?></h2>
                <form method="post" id="bulk-assignment-form">
                    <?php wp_nonce_field('suivdein_bulk_assign', 'suivdein_bulk_nonce'); ?>
                    <input type="hidden" name="suivdein_action" value="bulk_assign">

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="bulk_project"><?php esc_html_e('Select a project', 'fab2dev-intervention-tracker'); ?></label></th>
                            <td>
                                <select name="suivdein_bulk_project" id="bulk_project" required>
                                    <option value=""><?php esc_html_e('-- Choose a project --', 'fab2dev-intervention-tracker'); ?></option>
                                    <?php foreach ($projects as $project) : ?>
                                        <option value="<?php echo esc_attr($project->term_id); ?>"><?php echo esc_html($project->name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Select clients', 'fab2dev-intervention-tracker'); ?></th>
                            <td>
                                <div class="client-checkboxes">
                                    <?php foreach ($all_clients as $client) : ?>
                                        <label class="client-checkbox-label">
                                            <input type="checkbox" name="suivdein_bulk_clients[]" value="<?php echo esc_attr($client->ID); ?>">
                                            <?php echo esc_html($client->display_name); ?> (<?php echo esc_html($client->user_email); ?>)
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="description"><?php esc_html_e('The project will be added to selected clients (without deleting their existing projects).', 'fab2dev-intervention-tracker'); ?></p>
                            </td>
                        </tr>
                    </table>

                    <?php submit_button(__('Assign the project to selected customers', 'fab2dev-intervention-tracker'), 'primary', 'submit', false); ?>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Récupérer les clients avec leurs projets.
     *
     * @param WP_User[] $clients Clients.
     * @return array
     */
    private function get_clients_with_projects($clients) {
        $clients_with_projects = array();

        foreach ($clients as $client) {
            $project_ids = SUIVDEIN_User_Roles::get_client_projets($client->ID);
            if (empty($project_ids)) {
                continue;
            }

            $projects = get_terms(
                array(
                    'taxonomy'   => SUIVDEIN_TAXONOMY,
                    'include'    => $project_ids,
                    'hide_empty' => false,
                )
            );

            $clients_with_projects[] = array(
                'client'   => $client,
                'projects' => is_wp_error($projects) ? array() : $projects,
            );
        }

        return $clients_with_projects;
    }

    /**
     * Récupérer tous les projets.
     *
     * @return WP_Term[]
     */
    private function get_all_projects() {
        $terms = get_terms(array('taxonomy' => SUIVDEIN_TAXONOMY, 'hide_empty' => false));
        return is_wp_error($terms) ? array() : $terms;
    }

    /**
     * Récupérer les clients sans projets.
     *
     * @param WP_User[] $clients Clients.
     * @return WP_User[]
     */
    private function get_unassigned_clients($clients) {
        $unassigned = array();
        foreach ($clients as $client) {
            if (empty(SUIVDEIN_User_Roles::get_client_projets($client->ID))) {
                $unassigned[] = $client;
            }
        }
        return $unassigned;
    }

    /**
     * AJAX : mise à jour des projets d'un client.
     */
    public function ajax_update_client_projects() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'suivdein_client_management')) {
            wp_send_json_error(array('message' => __('Security error.', 'fab2dev-intervention-tracker')), 403);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'fab2dev-intervention-tracker')), 403);
        }

        $client_id   = isset($_POST['client_id']) ? absint(wp_unslash($_POST['client_id'])) : 0;
        $project_ids = isset($_POST['project_ids'])
            ? array_values(array_filter(array_map('absint', (array) wp_unslash($_POST['project_ids']))))
            : array();

        if (!$client_id || !SUIVDEIN_User_Roles::is_client($client_id)) {
            wp_send_json_error(array('message' => __('Invalid client.', 'fab2dev-intervention-tracker')), 400);
        }

        update_user_meta($client_id, SUIVDEIN_User_Roles::META_PROJETS, $project_ids);

        wp_send_json_success(array('message' => __('Projects successfully updated', 'fab2dev-intervention-tracker')));
    }
}
