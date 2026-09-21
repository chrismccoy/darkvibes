<?php
/**
 * Newsletter widget for the DarkVibes theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Darkvibes_Newsletter_Widget extends Darkvibes_Base_Widget {

    protected string $widget_id          = 'darkvibes_newsletter';
    protected string $widget_name        = 'DarkVibes — Newsletter';
    protected string $widget_description = 'Newsletter email signup widget (pink accent).';

    /**
     * Outputs the widget's front-end HTML.
     */
    public function widget( $args, $instance ): void {
        $text        = ! empty( $instance['text'] )        ? $instance['text']        : esc_html__( 'Get the latest posts delivered straight to your inbox. No spam, ever.', 'darkvibes' );
        $form_action = ! empty( $instance['form_action'] ) ? $instance['form_action'] : '';

        if ( '' === $form_action || '#' === $form_action ) {
            return;
        }

        echo $args['before_widget'];
        darkvibes_widget_open( 'border-warm/30' );
        ?>
        <h3 class="text-[11px] font-black uppercase tracking-wider text-warm mb-2">
            <i class="fa-solid fa-envelope mr-1 text-[9px]"></i>
            <?php esc_html_e( 'newsletter', 'darkvibes' ); ?>
        </h3>
        <p class="text-[11px] font-semibold text-muted leading-relaxed mb-3">
            <?php echo esc_html( $text ); ?>
        </p>
        <form action="<?php echo esc_url( $form_action ); ?>" method="POST">
            <?php wp_nonce_field( 'darkvibes_newsletter', 'darkvibes_newsletter_nonce' ); ?>
            <input type="hidden" name="action" value="darkvibes_newsletter_subscribe" />
            <input
                type="email"
                name="email"
                placeholder="<?php esc_attr_e( 'you@example.com', 'darkvibes' ); ?>"
                required
                class="focus-mono w-full rounded-sharp border border-subtle bg-surface px-3 py-2 text-[11px] font-semibold text-bright placeholder:text-muted mb-2"
            />
            <button
                type="submit"
                class="focus-mono w-full inline-flex items-center justify-center gap-2 rounded-sharp bg-warm px-3 py-2 text-[10px] font-black uppercase tracking-wider text-surface hover:bg-pink-300 active:bg-pink-400 transition-colors"
            >
                <i class="fa-solid fa-paper-plane text-[8px]"></i>
                <?php esc_html_e( 'subscribe', 'darkvibes' ); ?>
            </button>
        </form>
        <?php
        darkvibes_widget_close();
        echo $args['after_widget'];
    }

    /**
     * Renders the widget settings form in the Widgets admin screen.
     */
    public function form( $instance ): void {
        $text        = ! empty( $instance['text'] )        ? $instance['text']        : 'Get the latest posts delivered straight to your inbox. No spam, ever.';
        $form_action = ! empty( $instance['form_action'] ) ? $instance['form_action'] : '';
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'text' ) ) . '">' . esc_html__( 'Description text:', 'darkvibes' ) . '</label>';
        echo '<textarea class="widefat" id="' . esc_attr( $this->get_field_id( 'text' ) ) . '" name="' . esc_attr( $this->get_field_name( 'text' ) ) . '">' . esc_textarea( $text ) . '</textarea></p>';
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'form_action' ) ) . '">' . esc_html__( 'Form action URL (e.g. Mailchimp endpoint). The widget is hidden until this is set:', 'darkvibes' ) . '</label>';
        echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'form_action' ) ) . '" name="' . esc_attr( $this->get_field_name( 'form_action' ) ) . '" type="url" value="' . esc_attr( $form_action ) . '" /></p>';
    }

    /**
     * Sanitizes and returns the widget settings before they are saved.
     */
    public function update( $new_instance, $old_instance ): array {
        return [
            'text'        => sanitize_textarea_field( $new_instance['text'] ?? '' ),
            'form_action' => esc_url_raw( $new_instance['form_action'] ?? '' ),
        ];
    }
}

