// Lesson pages open without a reload. The lessons of the quarter are fetched in
// the background, one after another, and kept in memory; a click then replaces
// only the page's <main>, whose surroundings are the same on all these pages.
// Anything unexpected falls back to opening the link normally.
const LINKS = '.alps-ln a[href], .alps-ll a[href]';
const LESSONS = '.alps-ln:not(.alps-ln--quarters) .alps-ln__rows a[href], .alps-ll a[href]';
const STYLES = 'style, link[rel~="stylesheet"]';
// Things the theme sets up once, while a page loads: such a page opens normally.
const LOADED = 'iframe, .js-toggle, .js-toggle-parent, .js-sticky, .js-video, [class*="js-carousel"], .has-dropcap, .has-parallax';
const KEEP = 30 * 60 * 1000;
const root = document.documentElement;

const key = ( url ) => {
  const { origin, pathname, search } = new URL( url, location.href );
  return origin + pathname + search;
};
const code = ( script ) => script.src || script.textContent.trim();
const signature = ( style ) => style.href || style.textContent.trim();

const pages = new Map(); // address → { at, html: Promise }
const views = new Map(); // address → a page already shown, with its state
const scrolls = new Map();
let current = key( location.href );
let turn = 0;

/** The address of a link this script may open, or ''. */
const address = ( link ) => {
  if ( ! link || link.target || link.hasAttribute( 'download' ) || link.hasAttribute( 'data-alps-ll-video' ) ) return '';
  const url = new URL( link.href, location.href );
  return url.origin === location.origin && ! url.hash && key( url ) !== current ? key( url ) : '';
};

function load( url ) {
  const known = pages.get( url );
  if ( known && Date.now() - known.at < KEEP ) return known.html;
  const html = fetch( url, { credentials: 'same-origin', signal: AbortSignal.timeout?.( 15000 ) } ).then( ( response ) => {
    if ( ! response.ok || key( response.url ) !== url || ! /text\/html/.test( response.headers.get( 'content-type' ) || '' ) ) throw new Error( 'not a page' );
    return response.text();
  } );
  const entry = { at: Date.now(), html };
  pages.set( url, entry );
  html.catch( () => pages.get( url ) === entry && pages.delete( url ) );
  return html;
}

const describe = ( doc, main ) => ( {
  main,
  title: doc.title,
  classes: doc.body.className,
  canonical: doc.querySelector( 'link[rel="canonical"]' )?.href,
  edit: doc.querySelector( '#wp-admin-bar-edit a' )?.href,
} );

/**
 * Cloudflare hides e-mail addresses, also the one of "share by e-mail", and its
 * script restores them once per page load: hex, the first byte is the XOR key.
 */
function showEmails( main ) {
  const decode = ( hex ) => {
    const [ xor, ...bytes ] = hex.match( /../g ).map( ( byte ) => parseInt( byte, 16 ) );
    return new TextDecoder().decode( Uint8Array.from( bytes, ( byte ) => byte ^ xor ) );
  };
  main.querySelectorAll( 'a[href*="/cdn-cgi/l/email-protection#"]' ).forEach( ( link ) => {
    link.href = 'mailto:' + decode( link.getAttribute( 'href' ).split( '#' )[ 1 ] );
  } );
  main.querySelectorAll( '[data-cfemail]' ).forEach( ( element ) => element.replaceWith( decode( element.dataset.cfemail ) ) );
}

function parse( html ) {
  const doc = new DOMParser().parseFromString( html, 'text/html' );
  const main = doc.querySelector( 'main' );
  if ( ! main || ! main.querySelector( '.alps-ln, .alps-ll' ) ) throw new Error( 'not a lesson page' );
  const ran = new Set( [ ...document.scripts ].map( code ) );
  if ( main.querySelector( LOADED ) || [ ...main.querySelectorAll( 'script:not([type*="json"])' ) ].some( ( script ) => ! ran.has( code( script ) ) ) ) throw new Error( 'needs a page load' );
  showEmails( main );
  // The theme's "share" menu.
  main.querySelectorAll( '.js-hover' ).forEach( ( element ) => {
    [ 'mouseenter', 'mouseleave' ].forEach( ( type ) => element.addEventListener( type, () => element.classList.toggle( 'this-is-active', type === 'mouseenter' ) ) );
  } );
  main.querySelectorAll( 'noscript' ).forEach( ( element ) => element.remove() );

  // Styles this page does not have yet, in the place they have on the new one.
  const have = new Map( [ ...document.querySelectorAll( STYLES ) ].map( ( style ) => [ signature( style ), style ] ) );
  const styles = [ ...doc.querySelectorAll( STYLES ) ].filter( ( style ) => ! main.contains( style ) );
  if ( styles.some( ( style ) => style.href && ! have.has( signature( style ) ) ) ) throw new Error( 'other style sheets' );
  let next = null;
  styles.reverse().forEach( ( style ) => {
    const same = have.get( signature( style ) );
    if ( ! same ) {
      const copy = document.importNode( style, true );
      next ? next.before( copy ) : document.head.append( copy );
    }
    next = same && ! same.closest( 'main' ) ? same : next;
  } );
  // Scripts of this plugin's other blocks, such as the video list of a quarter page.
  const scripts = [ ...doc.querySelectorAll( 'script[src][id^="alps-gb"]' ) ].map( ( script ) => script.src );
  return { ...describe( doc, main ), scripts };
}

function show( view, url, push ) {
  const old = document.querySelector( 'main' );
  scrolls.set( current, window.scrollY );
  // A player would start again by itself when the page comes back.
  old.querySelector( 'iframe' ) ? views.delete( current ) : views.set( current, describe( document, old ) );

  document.title = view.title;
  // The visitor statistics plugin counts the new address by this ID.
  if ( window.VTrackConfig ) window.VTrackConfig.objectId = ( view.classes.match( /\b(?:postid|page-id)-(\d+)/ ) || [] )[ 1 ] || '';
  if ( push ) history.pushState( null, '', url );
  history.scrollRestoration = 'manual';
  current = url;

  document.body.className = view.classes;
  const canonical = document.querySelector( 'link[rel="canonical"]' );
  if ( canonical && view.canonical ) canonical.href = view.canonical;
  const edit = document.querySelector( '#wp-admin-bar-edit a' );
  if ( edit && view.edit ) edit.href = view.edit;
  old.replaceWith( document.adoptNode( view.main ) );

  const loaded = new Set( [ ...document.scripts ].map( ( script ) => script.src ) );
  ( view.scripts || [] ).filter( ( src ) => ! loaded.has( src ) ).forEach( ( src ) => {
    const script = document.createElement( 'script' );
    script.src = src;
    document.body.append( script );
  } );
  document.dispatchEvent( new CustomEvent( 'alps-gb:page' ) );

  // As after a page load: at the top, and screen readers read the title.
  window.scrollTo( { top: push ? 0 : scrolls.get( url ) || 0, behavior: 'instant' } );
  const title = view.main.querySelector( 'h1' );
  if ( title ) {
    title.tabIndex = -1;
    title.style.outline = 'none';
    title.focus( { preventScroll: true } );
  }
  ahead();
}

async function go( url, push ) {
  const mine = ++turn;
  const busy = setTimeout( () => root.classList.add( 'alps-ln-loading' ), 150 );
  try {
    const view = views.get( url ) || parse( await load( url ) );
    if ( mine === turn ) show( view, url, push );
  } catch {
    if ( mine === turn ) push ? location.assign( url ) : location.reload();
  } finally {
    clearTimeout( busy );
    if ( mine === turn ) root.classList.remove( 'alps-ln-loading' );
  }
}

const saving = () => navigator.connection?.saveData || /2g/.test( navigator.connection?.effectiveType || '' );

/**
 * Loads the neighbouring lessons, then the rest of the quarter, one page at a
 * time so that the server never renders more than one per visitor. Signed-in
 * users get uncached pages, so for them only the neighbours.
 */
let round = 0;
async function ahead() {
  const mine = ++round;
  if ( saving() ) return;
  const links = [ 'next', 'prev' ].map( ( rel ) => document.querySelector( `.alps-ln a[rel="${ rel }"]` ) );
  if ( ! document.body.classList.contains( 'logged-in' ) ) links.push( ...document.querySelectorAll( LESSONS ) );
  for ( const url of new Set( links.map( address ).filter( Boolean ) ) ) {
    if ( mine !== round || document.hidden ) return;
    try {
      await load( url );
    } catch {
      return; // Offline or a busy server.
    }
  }
}

const soon = ( event ) => {
  const url = address( event.target.closest?.( LINKS ) );
  if ( url && ( event.type !== 'pointerover' || ! saving() ) ) load( url ).catch( () => {} );
};

if ( document.querySelector( 'main' ) && window.DOMParser && window.fetch ) {
  document.addEventListener( 'click', ( event ) => {
    if ( event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) return;
    const url = address( event.target.closest?.( LINKS ) );
    if ( ! url ) return;
    event.preventDefault();
    go( url, true );
  } );
  window.addEventListener( 'popstate', () => {
    const url = key( location.href );
    if ( url !== current ) return go( url, false );
    turn++; // Back before the clicked page came.
    root.classList.remove( 'alps-ln-loading' );
  } );
  window.addEventListener( 'pagehide', () => { history.scrollRestoration = 'auto'; } );
  [ 'pointerover', 'pointerdown', 'focusin' ].forEach( ( type ) => document.addEventListener( type, soon, { passive: true } ) );
  document.addEventListener( 'visibilitychange', () => document.hidden || ahead() );
  const start = () => setTimeout( ahead, 1000 );
  document.readyState === 'complete' ? start() : window.addEventListener( 'load', start, { once: true } );
}
