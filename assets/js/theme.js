/**
 * Handles copy-to-clipboard for code blocks and image lightbox
 */

( function () {
    'use strict';

    document.addEventListener( 'click', function ( e ) {
        var btn = e.target.closest( '.copy-btn' );
        if ( ! btn ) return;

        var code = ( btn.getAttribute( 'data-code' ) || '' )
            .replace( /&amp;/g, '&' )
            .replace( /&lt;/g, '<' )
            .replace( /&gt;/g, '>' )
            .replace( /&quot;/g, '"' )
            .replace( /&#039;/g, "'" );

        if ( navigator.clipboard && code ) {
            navigator.clipboard.writeText( code ).then( function () {
                var orig = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check text-[9px] mr-1 text-pop"></i>copied!';
                btn.classList.add( 'text-pop' );
                setTimeout( function () {
                    btn.innerHTML = orig;
                    btn.classList.remove( 'text-pop' );
                }, 2000 );
            } );
        }
    } );

    var lightbox    = document.getElementById( 'darkvibes-lightbox' );
    var lightboxImg = document.getElementById( 'darkvibes-lightbox-img' );
    var lightboxClose = document.getElementById( 'darkvibes-lightbox-close' );

    if ( lightbox && lightboxImg ) {

        document.addEventListener( 'click', function ( e ) {
            var fig = e.target.closest( '[data-lightbox]' );
            if ( ! fig ) return;
            lightboxImg.src = fig.getAttribute( 'data-lightbox' );
            lightboxImg.alt = fig.getAttribute( 'data-alt' ) || '';
            lightbox.classList.add( 'active' );
            document.documentElement.classList.add( 'lightbox-open' );
        } );

        function closeLightbox() {
            lightbox.classList.remove( 'active' );
            lightboxImg.src = '';
            document.documentElement.classList.remove( 'lightbox-open' );
        }

        window.addEventListener( 'popstate', function () {
            if ( lightbox.classList.contains( 'active' ) ) {
                closeLightbox();
            }
        } );

        if ( lightboxClose ) {
            lightboxClose.addEventListener( 'click', closeLightbox );
        }

        lightbox.addEventListener( 'click', function ( e ) {
            if ( e.target === lightbox ) closeLightbox();
        } );

        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && lightbox.classList.contains( 'active' ) ) {
                closeLightbox();
            }
        } );
    }

} )();
