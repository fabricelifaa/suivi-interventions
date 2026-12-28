<?php
/**
 * Template pour les champs projets des clients
 * 
 * @package SuiviInterventions
 * @since 1.0.0
 */

// Empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Récupérer les informations client existantes
$suivdein_client_company = get_user_meta($user->ID, SUIVDEIN_User_Roles::META_COMPANY, true);
$suivdein_client_phone = get_user_meta($user->ID, SUIVDEIN_User_Roles::META_PHONE, true);
?>

<h3><?php esc_html_e('Customer Info', 'fab2dev-intervention-tracker'); ?></h3>

<table class="form-table">
    <tr>
        <th>
            <label for="client_company"><?php esc_html_e('Company/Organization', 'fab2dev-intervention-tracker'); ?></label>
        </th>
        <td>
            <input 
                type="text" 
                name="suivdein_client_company" 
                id="client_company" 
                value="<?php echo esc_attr($suivdein_client_company); ?>" 
                class="regular-text" 
            />
            <p class="description"><?php esc_html_e('Name of the client\'s company or organization.', 'fab2dev-intervention-tracker'); ?></p>
        </td>
    </tr>
    
    <tr>
        <th>
            <label for="client_contact_phone"><?php esc_html_e('Contact phone number', 'fab2dev-intervention-tracker'); ?></label>
        </th>
        <td>
            <input 
                type="tel" 
                name="suivdein_client_phone" 
                id="client_contact_phone" 
                value="<?php echo esc_attr($suivdein_client_phone); ?>" 
                class="regular-text" 
            />
            <p class="description"><?php esc_html_e('Client\'s contact phone number.', 'fab2dev-intervention-tracker'); ?></p>
        </td>
    </tr>
</table>

<h3><?php esc_html_e('Authorized projects', 'fab2dev-intervention-tracker'); ?></h3>

<table class="form-table">
    <tr>
        <th>
            <label><?php esc_html_e('Projects', 'fab2dev-intervention-tracker'); ?></label>
        </th>
        <td>
            <?php wp_nonce_field('suivdein_save_client_projets', 'suivdein_client_projets_nonce'); ?>
            
            <?php if ($suivdein_projets && !is_wp_error($suivdein_projets)) : ?>
                <div class="client-projets-list">
                    <?php foreach ($suivdein_projets as $suivdein_projet) : 
                        $suivdein_projet_meta = SUIVDEIN_Taxonomies::get_projet_meta($suivdein_projet->term_id);
                        $suivdein_progression = SUIVDEIN_Taxonomies::get_projet_progression($suivdein_projet->term_id);
                    ?>
                        <div class="projet-item">
                            <label class="projet-checkbox-label">
                                <input 
                                    type="checkbox" 
                                    name="suivdein_client_projets[]" 
                                    value="<?php echo esc_attr($suivdein_projet->term_id); ?>"
                                    <?php checked(in_array((int) $suivdein_projet->term_id, $selected_projets, true)); ?>
                                    class="projet-checkbox"
                                />
                                <strong><?php echo esc_html($suivdein_projet->name); ?></strong>
                            </label>
                            
                            <div class="projet-details">
                                <?php if ($suivdein_projet_meta['quota']) : ?>
                                    <div class="projet-quota">
                                        <small>
                                            <?php
                                            /* translators: %1$d = quota, %2$d = used, %3$.1f = percentage with one decimal */printf(
                                                esc_html__('Quota: %1$d interventions | Used: %2$d (%3$.1f%%)', 'fab2dev-intervention-tracker'),
                                                (int) $suivdein_progression['quota'],
                                                (int) $suivdein_progression['used'],
                                                (float) $suivdein_progression['percentage']
                                            );
                                            ?>
                                        </small>
                                        
                                        <?php 
                                        $suivdein_color_class = 'quota-green';
                                        if ($suivdein_progression['percentage'] > 80) {
                                            $suivdein_color_class = 'quota-red';
                                        } elseif ($suivdein_progression['percentage'] > 45) {
                                            $suivdein_color_class = 'quota-blue';
                                        }
                                        ?>
                                        
                                        <div class="mini-progress-bar">
                                            <div class="mini-progress-fill <?php echo esc_attr($suivdein_color_class); ?>" 
                                                 style="width: <?php echo esc_attr(min(100, (float) $suivdein_progression['percentage'])); ?>%"></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($suivdein_projet_meta['date_expiration']) : ?>
                                    <div class="projet-expiration">
                                        <small>
                                            <strong><?php esc_html_e('Expiration:', 'fab2dev-intervention-tracker'); ?></strong>
                                            <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($suivdein_projet_meta['date_expiration']))); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($suivdein_projet_meta['projet_url']) : ?>
                                    <div class="projet-url">
                                        <small>
                                            <a href="<?php echo esc_url($suivdein_projet_meta['projet_url']); ?>" target="_blank" rel="noopener noreferrer">
                                                <?php esc_html_e('Visit the website', 'fab2dev-intervention-tracker'); ?> ↗
                                            </a>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <p class="description">
                    <?php esc_html_e('Select the projects that this client can see. The client will only be able to view the interventions related to these projects.', 'fab2dev-intervention-tracker'); ?>
                </p>
                
                <div class="client-projets-actions">
                    <button type="button" id="select-all-projets" class="button">
                        <?php esc_html_e('Select all', 'fab2dev-intervention-tracker'); ?>
                    </button>
                    <button type="button" id="deselect-all-projets" class="button">
                        <?php esc_html_e('Deselect all', 'fab2dev-intervention-tracker'); ?>
                    </button>
                </div>
                
            <?php else : ?>
                <p class="no-projets">
                    <?php esc_html_e('No projects available.', 'fab2dev-intervention-tracker'); ?>
                    <a href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=' . SUIVDEIN_TAXONOMY . '&post_type=' . SUIVDEIN_POST_TYPE)); ?>">
                        <?php esc_html_e('Create projects first', 'fab2dev-intervention-tracker'); ?> →
                    </a>
                </p>
            <?php endif; ?>
        </td>
    </tr>
</table>

<?php if (!empty($selected_projets)) : ?>
<h3><?php esc_html_e('Access summary', 'fab2dev-intervention-tracker'); ?></h3>
<div class="client-access-summary">
    <div class="access-stats">
        <?php 
        $suivdein_stats = SUIVDEIN_Client_Restrictions::get_client_stats($user->ID);
        ?>
        <div class="stat-item">
            <span class="stat-number"><?php echo esc_html($suivdein_stats['projets_count']); ?></span>
            <span class="stat-label"><?php esc_html_e('Authorized project(s)', 'fab2dev-intervention-tracker'); ?></span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo esc_html($suivdein_stats['total_interventions']); ?></span>
            <span class="stat-label"><?php esc_html_e('Visible intervention(s)', 'fab2dev-intervention-tracker'); ?></span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo esc_html($suivdein_stats['interventions_terminees']); ?></span>
            <span class="stat-label"><?php esc_html_e('Finished', 'fab2dev-intervention-tracker'); ?></span>
        </div>
    </div>
</div>
<?php endif; ?>