<?php
/**
 * Template pour les champs personnalisés de la taxonomie projet
 *
 * @package SuiviInterventions
 * @since 1.0.0
 *
 * @var WP_Term|null $term Terme édité (null en mode ajout).
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

$suivdein_is_edit_mode = isset($term) && $term instanceof WP_Term;
$suivdein_meta         = $suivdein_is_edit_mode ? SUIVDEIN_Taxonomies::get_projet_meta($term->term_id) : array(
    'quota'           => '',
    'date_expiration' => '',
    'client_info'     => '',
    'projet_url'      => '',
);

wp_nonce_field('suivdein_save_projet', 'suivdein_projet_nonce');

if ($suivdein_is_edit_mode) :
    ?>
    <tr class="form-field">
        <th scope="row">
            <label for="quota"><?php esc_html_e('Quota d\'interventions', 'suivi-des-interventions'); ?></label>
        </th>
        <td>
            <input type="number" name="suivdein_quota" id="quota" value="<?php echo esc_attr($suivdein_meta['quota']); ?>" min="0" class="regular-text" />
            <p class="description"><?php esc_html_e('Nombre maximum d\'interventions autorisées pour ce projet.', 'suivi-des-interventions'); ?></p>
        </td>
    </tr>

    <tr class="form-field">
        <th scope="row">
            <label for="date_expiration"><?php esc_html_e('Date d\'expiration du quota', 'suivi-des-interventions'); ?></label>
        </th>
        <td>
            <input type="date" name="suivdein_date_expiration" id="date_expiration" value="<?php echo esc_attr($suivdein_meta['date_expiration']); ?>" class="regular-text" />
            <p class="description"><?php esc_html_e('Date à partir de laquelle le quota sera réinitialisé (optionnel).', 'suivi-des-interventions'); ?></p>
        </td>
    </tr>

    <tr class="form-field">
        <th scope="row">
            <label for="projet_url"><?php esc_html_e('URL du projet', 'suivi-des-interventions'); ?></label>
        </th>
        <td>
            <input type="url" name="suivdein_projet_url" id="projet_url" value="<?php echo esc_attr($suivdein_meta['projet_url']); ?>" class="regular-text" />
            <p class="description"><?php esc_html_e('URL du site web ou du projet (optionnel).', 'suivi-des-interventions'); ?></p>
        </td>
    </tr>

    <tr class="form-field">
        <th scope="row">
            <label for="client_info"><?php esc_html_e('Informations client', 'suivi-des-interventions'); ?></label>
        </th>
        <td>
            <textarea name="suivdein_client_info" id="client_info" rows="4" cols="50" class="large-text"><?php echo esc_textarea($suivdein_meta['client_info']); ?></textarea>
            <p class="description"><?php esc_html_e('Informations sur le client : contact, notes spéciales, etc. (optionnel).', 'suivi-des-interventions'); ?></p>
        </td>
    </tr>

    <?php if ($suivdein_meta['quota']) : ?>
        <?php
        $suivdein_progression  = SUIVDEIN_Taxonomies::get_projet_progression($term->term_id);
        $suivdein_percentage   = (float) $suivdein_progression['percentage'];
        $suivdein_color_class  = suivdein_get_progress_color_class($suivdein_percentage);
        ?>
    <tr class="form-field">
        <th scope="row">
            <?php esc_html_e('Progression actuelle', 'suivi-des-interventions'); ?>
        </th>
        <td>
            <div class="quota-progress-display">
                <div class="quota-progress-bar-large">
                    <div class="quota-progress-fill-large <?php echo esc_attr($suivdein_color_class); ?>" style="width: <?php echo esc_attr(min(100, $suivdein_percentage)); ?>%"></div>
                </div>
                <p class="quota-stats">
                    <strong>
                        <?php
                        /* translators: %1$d: used, %2$d: quota */
                        printf(esc_html__('%1$d interventions terminées sur %2$d autorisées', 'suivi-des-interventions'), (int) $suivdein_progression['used'], (int) $suivdein_progression['quota']);
                        ?>
                    </strong><br>
                    <span class="quota-details">
                        <?php
                        /* translators: %1$d: remaining, %2$.1f: percentage */
                        printf(esc_html__('Restant : %1$d | Pourcentage utilisé : %2$.1f%%', 'suivi-des-interventions'), (int) $suivdein_progression['remaining'], (float) $suivdein_percentage);
                        ?>
                    </span>
                </p>
            </div>
        </td>
    </tr>
    <?php endif; ?>

<?php else : ?>
    <div class="form-field">
        <label for="quota"><?php esc_html_e('Quota d\'interventions', 'suivi-des-interventions'); ?></label>
        <input type="number" name="suivdein_quota" id="quota" min="0" class="regular-text" />
        <p><?php esc_html_e('Nombre maximum d\'interventions autorisées pour ce projet.', 'suivi-des-interventions'); ?></p>
    </div>

    <div class="form-field">
        <label for="date_expiration"><?php esc_html_e('Date d\'expiration du quota', 'suivi-des-interventions'); ?></label>
        <input type="date" name="suivdein_date_expiration" id="date_expiration" class="regular-text" />
        <p><?php esc_html_e('Date à partir de laquelle le quota sera réinitialisé (optionnel).', 'suivi-des-interventions'); ?></p>
    </div>

    <div class="form-field">
        <label for="projet_url"><?php esc_html_e('URL du projet', 'suivi-des-interventions'); ?></label>
        <input type="url" name="suivdein_projet_url" id="projet_url" class="regular-text" placeholder="https://" />
        <p><?php esc_html_e('URL du site web ou du projet (optionnel).', 'suivi-des-interventions'); ?></p>
    </div>

    <div class="form-field">
        <label for="client_info"><?php esc_html_e('Informations client', 'suivi-des-interventions'); ?></label>
        <textarea name="suivdein_client_info" id="client_info" rows="4" cols="50"></textarea>
        <p><?php esc_html_e('Informations sur le client : contact, notes spéciales, etc. (optionnel).', 'suivi-des-interventions'); ?></p>
    </div>
<?php endif; ?>
