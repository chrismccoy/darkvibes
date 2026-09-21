<?php
/**
 * Comments template.
 */

if ( post_password_required() ) {
    return;
}
?>
<section id="comments" class="mt-6">

    <?php if ( have_comments() ) : ?>

    <div class="rounded-sharp border border-subtle bg-panel p-4 mb-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-sm font-black text-bright" id="comments-title">
                <span class="text-pop">$</span> cat <span class="text-muted">/comments</span>
                <span class="ml-2 rounded-sharp bg-surface border border-subtle px-1.5 py-0.5 text-[10px] font-black text-muted">
                    <?php echo esc_html( get_comments_number() ); ?>
                </span>
            </h2>
        </div>
    </div>

    <div class="space-y-2">
        <?php
        wp_list_comments( [
            'style'       => 'div',
            'callback'    => 'darkvibes_comment_callback',
            'avatar_size' => 0,
            'per_page'    => (int) get_option( 'comments_per_page', DARKVIBES_COMMENTS_PER_PAGE ),
            'max_depth'   => 3,
        ] );
        ?>
    </div>

    <?php darkvibes_comment_pagination(); ?>

    <?php endif; // have_comments() ?>

    <?php if ( comments_open() ) : ?>
    <div class="mt-6 rounded-sharp border border-subtle bg-panel p-5" id="reply">
        <?php
        $commenter = wp_get_current_commenter();
        $args = [
            'id_form'            => 'commentform',
            'class_form'         => 'space-y-3',
            'id_submit'          => 'submit',
            'class_submit'       => 'focus-mono inline-flex items-center gap-2 rounded-sharp bg-pop px-5 py-2.5 text-[11px] font-black uppercase tracking-wider text-surface hover:bg-cyan-300 active:bg-cyan-400 transition-colors',
            'name_submit'        => 'submit',
            'label_submit'       => esc_html__( 'post comment', 'darkvibes' ),
            'title_reply_before' => '<h3 class="text-sm font-black text-bright mb-4">',
            'title_reply'        => '<span class="text-pop">$</span> echo <span class="text-muted">&quot;' . esc_html__( 'leave a comment', 'darkvibes' ) . '&quot;</span>',
            'title_reply_to'     => '<span class="text-pop">$</span> echo <span class="text-muted">&quot;' . esc_html__( 'reply to %s', 'darkvibes' ) . '&quot;</span>',
            'title_reply_after'  => '</h3>',
            'cancel_reply_link'  => esc_html__( 'cancel reply', 'darkvibes' ),
            'must_log_in'        => '<p class="text-[12px] font-semibold text-muted">' .
                                    sprintf(
                                        esc_html__( 'You must be %s to post a comment.', 'darkvibes' ),
                                        sprintf( '<a href="%s" class="text-pop hover:text-cyan-300 transition-colors">%s</a>', esc_url( wp_login_url( apply_filters( 'the_permalink', get_permalink() ) ) ), esc_html__( 'logged in', 'darkvibes' ) )
                                    ) . '</p>',
            'logged_in_as'       => '<p class="text-[11px] font-semibold text-muted mb-3">' .
                                    sprintf(
                                        esc_html__( 'Logged in as %2$s. %1$sEdit your profile%3$s · %4$sLog out%5$s', 'darkvibes' ),
                                        '<a href="' . esc_url( get_edit_user_link() ) . '" class="text-pop hover:text-cyan-300 transition-colors">',
                                        esc_html( wp_get_current_user()->display_name ),
                                        '</a>',
                                        '<a href="' . esc_url( wp_logout_url( apply_filters( 'the_permalink', get_permalink() ) ) ) . '" class="text-pop hover:text-cyan-300 transition-colors">',
                                        '</a>'
                                    ) . '</p>',
            'comment_notes_before' => '',
            'comment_notes_after'  => '',
            'fields' => [
                'author' => '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3"><div>' .
                            '<label for="author" class="block text-[11px] font-black uppercase tracking-wider text-accent mb-1">' .
                            '<i class="fa-solid fa-user text-[8px] text-pop mr-1"></i>' .
                            esc_html__( 'name', 'darkvibes' ) .
                            ' <span class="text-warm">*</span></label>' .
                            '<input id="author" name="author" type="text" required placeholder="' . esc_attr__( 'your name', 'darkvibes' ) . '" value="' . esc_attr( $commenter['comment_author'] ) . '" class="focus-mono w-full rounded-sharp border border-subtle bg-surface px-3 py-2 text-[12px] font-semibold text-bright placeholder:text-muted" /></div>',

                'email'  => '<div>' .
                            '<label for="email" class="block text-[11px] font-black uppercase tracking-wider text-accent mb-1">' .
                            '<i class="fa-solid fa-envelope text-[8px] text-pop mr-1"></i>' .
                            esc_html__( 'email', 'darkvibes' ) .
                            ' <span class="text-warm">*</span></label>' .
                            '<input id="email" name="email" type="email" required placeholder="' . esc_attr__( 'you@example.com', 'darkvibes' ) . '" value="' . esc_attr( $commenter['comment_author_email'] ) . '" class="focus-mono w-full rounded-sharp border border-subtle bg-surface px-3 py-2 text-[12px] font-semibold text-bright placeholder:text-muted" /></div></div>',

                'url'    => '<div>' .
                            '<label for="url" class="block text-[11px] font-black uppercase tracking-wider text-accent mb-1">' .
                            '<i class="fa-solid fa-link text-[8px] text-pop mr-1"></i>' .
                            esc_html__( 'website', 'darkvibes' ) .
                            ' <span class="text-muted text-[9px] normal-case">(' . esc_html__( 'optional', 'darkvibes' ) . ')</span></label>' .
                            '<input id="url" name="url" type="url" placeholder="' . esc_attr__( 'https://yoursite.com', 'darkvibes' ) . '" value="' . esc_attr( $commenter['comment_author_url'] ) . '" class="focus-mono w-full rounded-sharp border border-subtle bg-surface px-3 py-2 text-[12px] font-semibold text-bright placeholder:text-muted" /></div>',

                'cookies' => '',
            ],
            'comment_field' =>
                '<div>' .
                '<label for="comment" class="block text-[11px] font-black uppercase tracking-wider text-accent mb-1">' .
                '<i class="fa-solid fa-comment text-[8px] text-pop mr-1"></i>' .
                esc_html__( 'comment', 'darkvibes' ) .
                ' <span class="text-warm">*</span></label>' .
                '<textarea id="comment" name="comment" rows="5" required placeholder="' . esc_attr__( 'write your thoughts...', 'darkvibes' ) . '" class="focus-mono w-full rounded-sharp border border-subtle bg-surface px-3 py-2 text-[12px] font-semibold text-bright placeholder:text-muted resize-y"></textarea>' .
                '</div>',
            'submit_button' =>
                '<button name="%1$s" type="submit" id="%2$s" class="%3$s">' .
                '<i class="fa-solid fa-paper-plane text-[9px]"></i> %4$s</button>',
            'submit_field'  =>
                '<div class="flex flex-wrap items-center justify-between gap-3">%1$s %2$s</div>',
        ];

        comment_form( $args );
        ?>
    </div>
    <?php elseif ( ! is_user_logged_in() ) : ?>
    <div class="mt-6 rounded-sharp border border-subtle bg-panel p-5">
        <p class="text-[12px] font-semibold text-muted">
            <?php esc_html_e( 'Comments are closed.', 'darkvibes' ); ?>
        </p>
    </div>
    <?php endif; ?>

</section>
