<?php
/**
 * Custom user profile fields for DarkVibes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Returns the map of custom user meta keys
 */
function darkvibes_profile_fields(): array {
    return [
        'darkvibes_twitter'  => __( 'Twitter/X URL', 'darkvibes' ),
        'darkvibes_github'   => __( 'GitHub URL', 'darkvibes' ),
        'darkvibes_mastodon' => __( 'Mastodon URL', 'darkvibes' ),
    ];
}

/**
 * Renders the DarkVibes custom profile fields on the edit-user screen.
 */
function darkvibes_custom_profile_fields( WP_User $user ): void {
    ?>
    <h3><?php esc_html_e( 'DarkVibes Profile Links', 'darkvibes' ); ?></h3>
    <table class="form-table">
        <?php foreach ( darkvibes_profile_fields() as $key => $label ) :
            $value = get_user_meta( $user->ID, $key, true );
        ?>
        <tr>
            <th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
            <td><input type="url" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" class="regular-text" /></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php
}

add_action( 'show_user_profile', 'darkvibes_custom_profile_fields' );
add_action( 'edit_user_profile', 'darkvibes_custom_profile_fields' );

/**
 * Saves the DarkVibes custom profile fields when a user profile is updated.
 */
function darkvibes_save_profile_fields( int $user_id ): void {
    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return;
    }

    foreach ( array_keys( darkvibes_profile_fields() ) as $key ) {
        if ( isset( $_POST[ $key ] ) ) {
            update_user_meta( $user_id, $key, esc_url_raw( wp_unslash( $_POST[ $key ] ) ) );
        }
    }
}

add_action( 'personal_options_update',  'darkvibes_save_profile_fields' );
add_action( 'edit_user_profile_update', 'darkvibes_save_profile_fields' );
