// Lesson list: plays the hero video in place after a click (youtube-nocookie),
// so nothing loads from YouTube's player before the visitor asks for it.
// Without this script the thumbnail link opens YouTube in a new tab.
document.querySelectorAll( '.alps-ll [data-alps-ll-video]' ).forEach( ( link ) => {
  const id = link.getAttribute( 'data-alps-ll-video' );
  if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) return;
  // Videos without an HD upload have no maxresdefault: YouTube answers 120 × 90.
  const img = link.querySelector( 'img' );
  const fallback = () => {
    if ( img.naturalWidth > 0 && img.naturalWidth <= 120 ) img.src = img.src.replace( 'maxresdefault', 'hqdefault' );
  };
  if ( img ) img.complete ? fallback() : img.addEventListener( 'load', fallback, { once: true } );
  link.addEventListener( 'click', ( event ) => {
    if ( event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) return;
    event.preventDefault();
    const frame = document.createElement( 'iframe' );
    frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( id ) + '?autoplay=1&rel=0';
    frame.title = link.getAttribute( 'aria-label' ) || 'YouTube';
    frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    // YouTube refuses to play without a referrer (error 153), e.g. under Referrer-Policy: no-referrer.
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    frame.allowFullscreen = true;
    frame.className = 'alps-ll__frame';
    link.replaceWith( frame );
    frame.focus();
  } );
} );
