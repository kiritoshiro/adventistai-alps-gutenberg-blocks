// Lesson list: plays a lesson's video on the page after a click
// (youtube-nocookie), so nothing loads from YouTube's player before the visitor
// asks for it: the hero video in place, the small ones in a large dialog.
// Without this script the links go to YouTube.
let dialog;

const player = ( id, title ) => {
  const frame = document.createElement( 'iframe' );
  frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( id ) + '?autoplay=1&rel=0';
  frame.title = title;
  frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
  // YouTube refuses to play without a referrer (error 153), e.g. under Referrer-Policy: no-referrer.
  frame.referrerPolicy = 'strict-origin-when-cross-origin';
  frame.allowFullscreen = true;
  frame.className = 'alps-ll__frame';
  return frame;
};

const openDialog = ( frame ) => {
  if ( ! dialog ) {
    dialog = document.createElement( 'dialog' );
    dialog.className = 'alps-ll-dialog';
    const close = document.createElement( 'button' );
    close.type = 'button';
    close.className = 'alps-ll-dialog__close';
    close.textContent = 'Uždaryti';
    dialog.append( close );
    // The button or a click beside the player; Esc is the browser's own.
    dialog.addEventListener( 'click', () => dialog.close() );
    // Removing the player stops the sound.
    dialog.addEventListener( 'close', () => dialog.querySelector( 'iframe' )?.remove() );
    document.body.append( dialog );
  }
  dialog.setAttribute( 'aria-label', frame.title );
  dialog.append( frame );
  dialog.showModal();
};

const setUp = ( link ) => {
  link.setAttribute( 'data-ready', '' );
  const id = link.getAttribute( 'data-alps-ll-video' );
  const inline = link.hasAttribute( 'data-alps-ll-inline' );
  if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) || ( ! inline && ! window.HTMLDialogElement ) ) return;
  // Videos without an HD upload have no maxresdefault: YouTube answers 120 × 90.
  const img = link.querySelector( 'img' );
  const fallback = () => {
    if ( img.naturalWidth > 0 && img.naturalWidth <= 120 ) img.src = img.src.replace( 'maxresdefault', 'hqdefault' );
  };
  if ( img ) img.complete ? fallback() : img.addEventListener( 'load', fallback, { once: true } );
  if ( ! inline ) link.setAttribute( 'aria-haspopup', 'dialog' );
  link.addEventListener( 'click', ( event ) => {
    if ( event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) return;
    event.preventDefault();
    const frame = player( id, link.getAttribute( 'aria-label' ) || link.textContent.trim() );
    if ( ! inline ) return openDialog( frame );
    link.replaceWith( frame );
    frame.focus();
  } );
};
const init = () => document.querySelectorAll( '.alps-ll [data-alps-ll-video]:not([data-ready])' ).forEach( setUp );
init();
// Lesson navigation shows another page without a reload.
document.addEventListener( 'alps-gb:page', init );
