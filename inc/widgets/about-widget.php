<?php
/**
 * About widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_About_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_about';
    protected string $widget_name        = 'DarkVibes — About';
    protected string $widget_description = 'Site about / profile widget ($ cat about.md).';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        $name     = ! empty( $instance['name'] )     ? $instance['name']     : get_bloginfo( 'name' );
        $tagline  = ! empty( $instance['tagline'] )  ? $instance['tagline']  : get_bloginfo( 'description' );
        $bio      = ! empty( $instance['bio'] )      ? $instance['bio']      : esc_html__( 'Your go-to source for macOS application reviews, tutorials, and power-user guides. Updated weekly.', 'darkvibes' );
        $twitter  = ! empty( $instance['twitter'] )  ? $instance['twitter']  : '#';
        $github   = ! empty( $instance['github'] )   ? $instance['github']   : '#';
        $mastodon = ! empty( $instance['mastodon'] ) ? $instance['mastodon'] : '#';

        echo $args['before_widget'];
        darkvibes_widget_open();
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-pop mb-3">
            <span class="text-muted">$</span> cat <span class="text-accent">about.md</span>
        </h3>
        <div class="flex items-center gap-3 mb-3 pb-3 border-b border-subtle">
            <div class="h-10 w-10 rounded-sharp bg-subtle flex items-center justify-center text-muted">
                <i class="fa-solid fa-user text-sm"></i>
            </div>
            <div>
                <p class="text-xs font-black text-bright"><?php echo esc_html( $name ); ?></p>
                <p class="text-[10px] font-semibold text-muted"><?php echo esc_html( $tagline ); ?></p>
            </div>
        </div>
        <p class="text-[11px] font-semibold text-muted leading-relaxed">
            <?php echo esc_html( $bio ); ?>
        </p>
        <div class="flex items-center gap-2 mt-3">
            <a class="hover:text-bright text-muted transition-colors" href="<?php echo esc_url( $twitter ); ?>" aria-label="<?php esc_attr_e( 'X (Twitter)', 'darkvibes' ); ?>">
                <i class="fa-brands fa-x-twitter text-xs"></i>
            </a>
            <a class="hover:text-bright text-muted transition-colors" href="<?php echo esc_url( $github ); ?>" aria-label="<?php esc_attr_e( 'GitHub', 'darkvibes' ); ?>">
                <i class="fa-brands fa-github text-xs"></i>
            </a>
            <a class="hover:text-bright text-muted transition-colors" href="<?php echo esc_url( $mastodon ); ?>" aria-label="<?php esc_attr_e( 'Mastodon', 'darkvibes' ); ?>">
                <i class="fa-brands fa-mastodon text-xs"></i>
            </a>
        </div>
        <?php
        darkvibes_widget_close();
        echo $args['after_widget'];
    }

    /**
     * Renders the widget settings form in the Widgets admin screen.
     */
    public function form( $instance ): void {
        $fields = [
            'name'     => [ 'label' => __( 'Site Name', 'darkvibes' ),    'default' => get_bloginfo( 'name' ) ],
            'tagline'  => [ 'label' => __( 'Tagline', 'darkvibes' ),       'default' => get_bloginfo( 'description' ) ],
            'bio'      => [ 'label' => __( 'Bio Text', 'darkvibes' ),      'default' => 'Your go-to source for macOS application reviews, tutorials, and power-user guides.' ],
            'twitter'  => [ 'label' => __( 'Twitter/X URL', 'darkvibes' ), 'default' => '#' ],
            'github'   => [ 'label' => __( 'GitHub URL', 'darkvibes' ),    'default' => '#' ],
            'mastodon' => [ 'label' => __( 'Mastodon URL', 'darkvibes' ),  'default' => '#' ],
        ];
        foreach ( $fields as $key => $field ) {
            $value = ! empty( $instance[ $key ] ) ? $instance[ $key ] : $field['default'];
            echo '<p><label for="' . esc_attr( $this->get_field_id( $key ) ) . '">' . esc_html( $field['label'] ) . '</label>';
            echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( $key ) ) . '" name="' . esc_attr( $this->get_field_name( $key ) ) . '" type="text" value="' . esc_attr( $value ) . '" /></p>';
        }
    }

    /**
     * Sanitizes and returns the widget settings before they are saved to the database.
     */
    public function update( $new_instance, $old_instance ): array {
        $instance = [];
        foreach ( [ 'name', 'tagline', 'bio' ] as $key ) {
            $instance[ $key ] = sanitize_text_field( $new_instance[ $key ] ?? '' );
        }
        foreach ( [ 'twitter', 'github', 'mastodon' ] as $key ) {
            $instance[ $key ] = esc_url_raw( $new_instance[ $key ] ?? '' );
        }
        return $instance;
    }
}
