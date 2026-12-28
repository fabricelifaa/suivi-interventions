<?php
/**
 * Template pour la meta box des interventions
 *
 * @package SuiviInterventions
 * @since 1.0.0
 *
 * @var WP_Post $post Intervention courante.
 */

// Empêcher l'accès direct.
if (!defined('ABSPATH')) {
    exit;
}

$suivdein_intervention_meta     = SUIVDEIN_Post_Types::get_intervention_meta($post->ID);
$suivdein_date_intervention     = $suivdein_intervention_meta['date_intervention'];
$suivdein_intervention_terminee = $suivdein_intervention_meta['intervention_terminee'];
$suivdein_description           = $suivdein_intervention_meta['description'];

wp_nonce_field('suivdein_save_intervention', 'suivdein_intervention_nonce');
?>

<table class="form-table" role="presentation">
    <tbody>
        <tr>
            <th scope="row">
                <label for="date_intervention">
                    <?php esc_html_e('Date of intervention', 'fab2dev-intervention-tracker'); ?>
                    <span class="description"><?php esc_html_e('(required)', 'fab2dev-intervention-tracker'); ?></span>
                </label>
            </th>
            <td>
                <input
                    type="date"
                    id="date_intervention"
                    name="suivdein_date_intervention"
                    value="<?php echo esc_attr($suivdein_date_intervention); ?>"
                    class="regular-text"
                    required
                />
                <p class="description">
                    <?php esc_html_e('Date on which the intervention was or will be performed.', 'fab2dev-intervention-tracker'); ?>
                </p>
            </td>
        </tr>

        <tr>
            <th scope="row">
                <?php esc_html_e('Status of the intervention', 'fab2dev-intervention-tracker'); ?>
            </th>
            <td>
                <fieldset>
                    <legend class="screen-reader-text">
                        <span><?php esc_html_e('Status of the intervention', 'fab2dev-intervention-tracker'); ?></span>
                    </legend>
                    <label for="intervention_terminee">
                        <input
                            type="checkbox"
                            id="intervention_terminee"
                            name="suivdein_terminee"
                            value="1"
                            <?php checked($suivdein_intervention_terminee, '1'); ?>
                        />
                        <?php esc_html_e('Intervention completed', 'fab2dev-intervention-tracker'); ?>
                    </label>
                    <p class="description">
                        <?php esc_html_e('Check this box if the intervention is complete. This will count toward the project quota.', 'fab2dev-intervention-tracker'); ?>
                    </p>
                </fieldset>
            </td>
        </tr>

        <tr>
            <th scope="row">
                <label for="suivdein_description">
                    <?php esc_html_e('Detailed description', 'fab2dev-intervention-tracker'); ?>
                </label>
            </th>
            <td>
                <?php
                wp_editor(
                    $suivdein_description,
                    'suivdein_description',
                    array(
                        'textarea_name' => 'suivdein_description',
                        'textarea_rows' => 5,
                        'media_buttons' => false,
                        'teeny'         => true,
                        'quicktags'     => false,
                    )
                );
                ?>
                <p class="description">
                    <?php esc_html_e('Detailed description of the intervention (optional).', 'fab2dev-intervention-tracker'); ?>
                </p>
            </td>
        </tr>
    </tbody>
</table>
