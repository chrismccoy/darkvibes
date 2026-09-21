<?php
/**
 * Author widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Author_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_author';
    protected string $widget_name        = 'DarkVibes — Author Bio';
    protected string $widget_description = 'Shows current post author bio ($ whoami). Use in Single Sidebar.';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        if ( ! is_singular( 'post' ) ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $author_id    = $post->post_author;
        $display_name = get_the_author_meta( 'display_name', $author_id );
        $description  = get_the_author_meta( 'description', $author_id );
        $role_label   = ! empty( $instance['role_label'] ) ? $instance['role_label'] : esc_html__( 'Contributor', 'darkvibes' );
        $twitter  = get_user_meta( $author_id, 'darkvibes_twitter',  true );
        $github   = get_user_meta( $author_id, 'darkvibes_github',   true );
        $mastodon = get_user_meta( $author_id, 'darkvibes_mastodon', true );
        $initial  = strtoupper( mb_substr( $display_name, 0, 1 ) );

        if ( ! $description ) {
            $description = esc_html__( 'macOS power-user. Writing about apps, virtualization, and dev tooling.', 'darkvibes' );
        }

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> whoami
        </h3>
        <div class="flex items-center gap-3 mb-3 pb-3 border-b border-subtle">
            <div class="h-10 w-10 rounded-sharp bg-warm flex items-center justify-center text-surface font-black text-sm">
                <?php echo esc_html( $initial ); ?>
            </div>
            <div>
                <p class="text-xs font-black text-bright"><?php echo esc_html( $display_name ); ?></p>
                <p class="text-[10px] font-semibold text-muted"><?php echo esc_html( $role_label ); ?></p>
            </div>
        </div>
        <p class="text-[11px] font-semibold text-muted leading-relaxed mb-3">
            <?php echo esc_html( $description ); ?>
        </p>
        <div class="flex items-center gap-2">
            <?php if ( $twitter ) : ?>
            <a class="hover:text-bright text-muted transition-colors" href="<?php echo esc_url( $twitter ); ?>"><i class="fa-brands fa-x-twitter text-xs"></i></a>
            <?php endif; ?>
            <?php if ( $github ) : ?>
            <a class="hover:text-bright text-muted transition-colors" href="<?php echo esc_url( $github ); ?>"><i class="fa-brands fa-github text-xs"></i></a>
            <?php endif; ?>
            <?php if ( $mastodon ) : ?>
            <a class="hover:text-bright text-muted transition-colors" href="<?php echo esc_url( $mastodon ); ?>"><i class="fa-brands fa-mastodon text-xs"></i></a>
            <?php endif; ?>
        </div>
        <?php
        darkvibes_widget_close();
        echo $args['after_widget'];
    }

    /**
     * Renders the widget settings form in the Widgets admin screen.
     */
    public function form( $instance ): void {
        $role_label = ! empty( $instance['role_label'] ) ? $instance['role_label'] : 'Contributor';
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'role_label' ) ) . '">' . esc_html__( 'Role label:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'role_label' ) ) . '" name="' . esc_attr( $this->get_field_name( 'role_label' ) ) . '" type="text" value="' . esc_attr( $role_label ) . '" /></p>';
        echo '<p><em>' . esc_html__( "Add Twitter, GitHub, and Mastodon URLs to each user's profile page.", 'darkvibes' ) . '</em></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [ 'role_label' => sanitize_text_field( $new_instance['role_label'] ?? 'Contributor' ) ];
    }
}
