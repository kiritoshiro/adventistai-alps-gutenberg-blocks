// Lesson pages open without a reload. The lessons of the quarter are fetched in
// the background, one after another, and kept in memory; a click then replaces
// only the page's <main>, whose surroundings are the same on all these pages.
// Anything unexpected falls back to opening the link normally.
const LINKS = '.alps-ln a[href], .alps-ll a[href]';
const LESSONS = '.alps-ln:not(.alps-ln--quarters) .alps-ln__rows a[href], .alps-ll a[href]';
const STYLES = 'style, link[rel~="stylesheet"]';
// WordPress prints a page's own inline styles with such IDs; styles that scripts add have none.
const OWN = 'style[id$="-inline-css"], style[data-alps-ln]';
// Things the theme sets up once, while a page loads: such a page opens normally.
const LOADED = 'iframe, .js-toggle, .js-toggle-parent, .js-sticky, .js-video, [class*="js-carousel"], .has-dropcap, .has-parallax';
const EDIT = '#wp-admin-bar-edit a';
const root = document.documentElement;
const signedIn = document.body.classList.contains( 'logged-in' );
// Signed-in users may be editing the lessons in another tab.
const KEEP = ( signedIn ? 1 : 30 ) * 60 * 1000;

const key = ( url ) => {
  const { origin, pathname, search } = new URL( url, location.href );
  return origin + pathname + search;
};
const code = ( script ) => script.src || script.textContent.trim();
const files = ( doc ) => [ ...doc.querySelectorAll( STYLES ) ].filter( ( style ) => style.href && ! style.closest( 'main' ) ).map( ( style ) => style.href ).join();
const FILES = files( document ); // As the page came: a script may add its own later.
const signature = ( style ) => style.href || style.textContent.trim();

const pages = new Map(); // address → { at, html: Promise, text once it came }
const views = new Map(); // address → a page already shown, with its state and age
const scrolls = new Map(); // history entry → scroll position
let current = key( location.href );
let since = Date.now(); // when the shown page came from the server
let turn = 0;

/** The ID of this entry of the tab's history: one address can be there twice. */
const visit = ( id = Math.random().toString( 36 ).slice( 2 ) ) => {
  if ( ! history.state?.alpsLn ) history.replaceState( { ...history.state, alpsLn: id }, '' );
  return history.state.alpsLn;
};
let entry;

const fresh = ( map, url ) => {
  map.forEach( ( { at }, old ) => Date.now() - at < KEEP || map.delete( old ) );
  return map.get( url );
};

/** The address of a link this script may open, or ''. */
const address = ( link ) => {
  if ( ! link || link.target || link.hasAttribute( 'download' ) || link.hasAttribute( 'data-alps-ll-video' ) ) return '';
  const url = new URL( link.href, location.href );
  return url.origin === location.origin && ! url.hash && key( url ) !== current ? key( url ) : '';
};

function load( url ) {
  const known = fresh( pages, url );
  if ( known ) return known.html;
  const html = fetch( url, { credentials: 'same-origin', signal: AbortSignal.timeout?.( 15000 ) } ).then( ( response ) => {
    if ( ! response.ok || key( response.url ) !== url || ! /text\/html/.test( response.headers.get( 'content-type' ) || '' ) ) throw new Error( 'not a page' );
    return response.text();
  } );
  const page = { at: Date.now(), html };
  pages.set( url, page );
  html.then( ( text ) => { page.text = text; }, () => pages.get( url ) === page && pages.delete( url ) );
  return html;
}

const describe = ( doc, main ) => ( {
  main,
  styles: [ ...doc.querySelectorAll( STYLES ) ].filter( ( style ) => ! main.contains( style ) ),
  title: doc.title,
  classes: doc.body.className,
  canonical: doc.querySelector( 'link[rel="canonical"]' )?.href,
  edit: doc.querySelector( EDIT )?.href,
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

function parse( html, at ) {
  const doc = new DOMParser().parseFromString( html, 'text/html' );
  const main = doc.querySelector( 'main' );
  if ( ! main || ! main.querySelector( '.alps-ln, .alps-ll' ) ) throw new Error( 'not a lesson page' );
  const ran = new Set( [ ...document.scripts ].map( code ) );
  // An "Edit" link that comes or goes is part of the admin bar, outside <main>.
  if ( ! doc.querySelector( EDIT ) !== ! document.querySelector( EDIT ) || main.querySelector( LOADED ) || [ ...main.querySelectorAll( 'script:not([type*="json"])' ) ].some( ( script ) => ! ran.has( code( script ) ) ) ) throw new Error( 'needs a page load' );
  showEmails( main );
  // The theme's "share" menu.
  main.querySelectorAll( '.js-hover' ).forEach( ( element ) => {
    [ 'mouseenter', 'mouseleave' ].forEach( ( type ) => element.addEventListener( type, () => element.classList.toggle( 'this-is-active', type === 'mouseenter' ) ) );
  } );
  main.querySelectorAll( 'noscript' ).forEach( ( element ) => element.remove() );

  const view = describe( doc, main );
  // Style sheet files stay where they are: the same ones, in the same order.
  if ( files( doc ) !== FILES ) throw new Error( 'other style sheets' );
  // Scripts of this plugin's other blocks, such as the video list of a quarter page.
  const scripts = [ ...doc.querySelectorAll( 'script[src][id^="alps-gb"]' ) ].map( ( script ) => script.src );
  return { ...view, scripts, at };
}

/** Gives the page exactly these inline styles, in this order. */
function restyle( styles ) {
  const wanted = new Set( styles.map( signature ) );
  document.querySelectorAll( OWN ).forEach( ( style ) => style.closest( 'main' ) || wanted.has( signature( style ) ) || style.remove() );
  const have = new Map( [ ...document.querySelectorAll( STYLES ) ].filter( ( style ) => ! style.closest( 'main' ) ).map( ( style ) => [ signature( style ), style ] ) );
  const follows = ( a, b ) => a && b && b.compareDocumentPosition( a ) & Node.DOCUMENT_POSITION_FOLLOWING;
  // Every style after the one before it, then every style before the next file.
  let last = null;
  const placed = styles.map( ( style ) => {
    let same = have.get( signature( style ) );
    if ( ! same ) {
      same = document.importNode( style, true );
      same.dataset.alpsLn = '';
      last ? last.after( same ) : document.head.prepend( same );
    } else if ( same.matches( OWN ) && follows( last, same ) ) {
      last.after( same );
    }
    return last = same;
  } );
  let next = null;
  placed.reverse().forEach( ( style ) => {
    if ( style.matches( OWN ) && follows( style, next ) ) next.before( style );
    next = style;
  } );
}

/** The page at this address if it can be shown at once. */
const ready = ( url ) => {
  const page = fresh( pages, url );
  return fresh( views, url ) || ( page?.text && parse( page.text, page.at ) );
};

function show( view, url, push ) {
  const old = document.querySelector( 'main' );
  scrolls.set( entry, window.scrollY );
  // A player would start again by itself when the page comes back.
  old.querySelector( 'iframe' ) ? views.delete( current ) : views.set( current, { ...describe( document, old ), at: since } );

  document.title = view.title;
  // The visitor statistics plugin counts the new address by this ID.
  if ( window.VTrackConfig ) window.VTrackConfig.objectId = ( view.classes.match( /\b(?:postid|page-id)-(\d+)/ ) || [] )[ 1 ] || '';
  if ( push ) {
    visit( entry ); // Another script may have replaced the state.
    history.pushState( null, '', url );
  }
  entry = visit();
  history.scrollRestoration = 'manual';
  current = url;
  since = view.at;

  document.body.className = view.classes;
  const canonical = document.querySelector( 'link[rel="canonical"]' );
  if ( canonical && view.canonical ) canonical.href = view.canonical;
  if ( view.edit ) document.querySelector( EDIT ).href = view.edit;
  restyle( view.styles );
  old.replaceWith( document.adoptNode( view.main ) );

  const loaded = new Set( [ ...document.scripts ].map( ( script ) => script.src ) );
  ( view.scripts || [] ).filter( ( src ) => ! loaded.has( src ) ).forEach( ( src ) => {
    const script = document.createElement( 'script' );
    script.src = src;
    document.body.append( script );
  } );
  document.dispatchEvent( new CustomEvent( 'alps-gb:page' ) );

  // As after a page load: at the top, and screen readers read the title.
  window.scrollTo( { top: push ? 0 : scrolls.get( entry ) || 0, behavior: 'instant' } );
  const title = view.main.querySelector( 'h1' );
  if ( title ) {
    title.tabIndex = -1;
    title.focus( { preventScroll: true } );
  }
  ahead();
}

async function go( url ) {
  const mine = ++turn;
  const busy = setTimeout( () => mine === turn && root.classList.add( 'alps-ln-loading' ), 150 );
  try {
    const view = ready( url ) || parse( await load( url ), pages.get( url )?.at || Date.now() );
    if ( mine === turn ) show( view, url, true );
  } catch {
    if ( mine === turn ) location.assign( url );
  } finally {
    clearTimeout( busy );
    if ( mine === turn ) root.classList.remove( 'alps-ln-loading' );
  }
}

const saving = () => navigator.connection?.saveData || /2g/.test( navigator.connection?.effectiveType || '' );

/**
 * The page to load ahead next: the lesson the visitor points at, the
 * neighbours, then the rest of the quarter. Signed-in users get uncached pages,
 * so for them not the rest.
 */
let wanted = '';
const upcoming = () => {
  const links = saving() ? [] : [ 'next', 'prev' ].map( ( rel ) => document.querySelector( `.alps-ln a[rel="${ rel }"]` ) );
  if ( links.length && ! signedIn ) links.push( ...document.querySelectorAll( LESSONS ) );
  return [ wanted, ...links.map( address ) ].find( ( url ) => url && url !== current && ! fresh( pages, url ) && ! fresh( views, url ) );
};

/** One page at a time, so that the server never renders more than one per visitor. */
let running = false;
async function ahead() {
  if ( running ) return;
  running = true;
  try {
    for ( let url; ! document.hidden && ( url = upcoming() ); ) await load( url );
  } catch {
    wanted = ''; // Offline or a busy server.
  }
  running = false;
}

const soon = ( event ) => {
  const url = address( event.target.closest?.( LINKS ) );
  if ( ! url || ( event.type === 'pointerover' && saving() ) ) return;
  wanted = url;
  // A pressed link is about to be opened: no waiting in line.
  event.type === 'pointerdown' ? load( url ).catch( () => {} ) : ahead();
};

if ( document.querySelector( 'main' ) && window.DOMParser && window.fetch ) {
  entry = visit();
  // Known before a click on an anchor makes a new entry and jumps.
  window.addEventListener( 'scroll', () => scrolls.set( entry, window.scrollY ), { passive: true } );
  document.addEventListener( 'click', ( event ) => {
    if ( event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) return;
    const url = address( event.target.closest?.( LINKS ) );
    if ( ! url ) return;
    event.preventDefault();
    go( url );
  } );
  // Before the listeners of other scripts (capture), at once: visitor statistics
  // read the title and the page's ID on this same event.
  window.addEventListener( 'popstate', ( event ) => {
    const url = key( location.href );
    turn++; // A clicked page that has not come yet is no longer wanted.
    root.classList.remove( 'alps-ln-loading' );
    if ( url === current ) {
      // Between the anchors of one page.
      const known = event.state?.alpsLn;
      entry = visit();
      if ( known && scrolls.has( entry ) ) window.scrollTo( { top: scrolls.get( entry ), behavior: 'instant' } );
      return;
    }
    try {
      const view = ready( url );
      if ( ! view ) throw new Error( 'not in memory' );
      show( view, url, false );
    } catch {
      event.stopImmediatePropagation();
      location.reload();
    }
  }, true );
  window.addEventListener( 'pagehide', () => { history.scrollRestoration = 'auto'; } );
  [ 'pointerover', 'pointerdown', 'focusin' ].forEach( ( type ) => document.addEventListener( type, soon, { passive: true } ) );
  document.addEventListener( 'visibilitychange', () => document.hidden || ahead() );
  const start = () => setTimeout( ahead, 1000 );
  document.readyState === 'complete' ? start() : window.addEventListener( 'load', start, { once: true } );
}
