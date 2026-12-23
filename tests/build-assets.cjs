// Runs the built editor bundle against WordPress API doubles and checks that both
// blocks register from block.json with their editors, and checks the front-end
// files of the YouTube Channel Videos block.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const metadata = JSON.parse(fs.readFileSync(path.join(root, 'src/latest-posts/block.json'), 'utf8'));
const youtube = JSON.parse(fs.readFileSync(path.join(root, 'src/youtube-channel/block.json'), 'utf8'));
const books = JSON.parse(fs.readFileSync(path.join(root, 'src/book-showcase/block.json'), 'utf8'));
const newspaper = JSON.parse(fs.readFileSync(path.join(root, 'src/newspaper-posts/block.json'), 'utf8'));
const external = JSON.parse(fs.readFileSync(path.join(root, 'src/external-posts/block.json'), 'utf8'));
const podcast = JSON.parse(fs.readFileSync(path.join(root, 'src/podcast-season/block.json'), 'utf8'));
const vienas = JSON.parse(fs.readFileSync(path.join(root, 'src/vienas-balsas/block.json'), 'utf8'));
const lessons = JSON.parse(fs.readFileSync(path.join(root, 'src/lesson-list/block.json'), 'utf8'));
const lessonNav = JSON.parse(fs.readFileSync(path.join(root, 'src/lesson-nav/block.json'), 'utf8'));
const registered = new Map();
const stub = new Proxy(function () { return stub; }, { get(target, key) { return Reflect.has(target, key) ? Reflect.get(target, key) : stub; } });
const wp = {
  element: { createElement: (type, props, ...children) => ({ type, props, children }), Fragment: 'fragment' },
  blocks: { registerBlockType(name, config) { assert(!registered.has(name)); registered.set(name, config); } },
  i18n: { __: text => text },
};
for (const name of ['blockEditor', 'components', 'data', 'date', 'htmlEntities', 'serverSideRender']) wp[name] = stub;
wp.blockEditor = { useBlockProps: () => ({}), InspectorControls: stub, BlockControls: stub, MediaUpload: 'MediaUpload', MediaUploadCheck: stub };
const bundle = fs.readFileSync(path.join(root, 'dist/blocks.build.js'), 'utf8');
vm.runInNewContext(bundle, { window: { wp }, wp, console, URL }, { timeout: 5000 });

assert.deepEqual([...registered.keys()], [metadata.name, youtube.name, books.name, newspaper.name, external.name, podcast.name, vienas.name, lessons.name, lessonNav.name], 'All nine blocks register, nothing else');
for (const data of [metadata, youtube, books, newspaper, external, podcast, vienas, lessons, lessonNav]) {
  const block = registered.get(data.name);
  assert.equal(typeof block.edit, 'function', `${data.name} has an editor`);
  assert.equal(block.save(), null, `${data.name} is rendered in PHP`);
  assert.equal(data.apiVersion, 3, `${data.name} uses block API version 3`);
}
assert(!/lodash|imgplaceholder|jQuery/.test(bundle), 'The bundle has no lodash, jQuery or third-party image URLs');

const css = fs.readFileSync(path.join(root, 'dist/blocks.editor.build.css'), 'utf8');
assert(css.includes('.wp-block-alps-gutenberg-blocks-latest-posts') && css.includes('.alps-ytc-placeholder__form'), 'Editor CSS of both blocks is compiled');
assert(!css.includes('$') && !/url\(/.test(css), 'Sass variables are compiled and the CSS loads no remote files');
// YouTube Channel Videos front end: small, self-contained, YouTube only after a click.
const view = fs.readFileSync(path.join(root, 'dist/youtube-channel.js'), 'utf8');
const style = fs.readFileSync(path.join(root, 'dist/youtube-channel.css'), 'utf8');
// A smooth snap of the video row during layout counts as a scroll and ends Chrome's LCP measurement (PageSpeed NO_LCP).
assert(!/(^|[^-])scroll-behavior\s*:\s*smooth/.test(style), 'YouTube row has no CSS smooth scrolling');
assert(view.includes('prefers-reduced-motion'), 'YouTube arrows respect reduced motion');
assert(view.length < 6000 && style.length < 12000, `Front-end files stay small (JS ${view.length} B, CSS ${style.length} B)`);
assert(!/iframe_api|googleapis|fetch\(|XMLHttpRequest|jQuery/.test(view), 'The view script loads no YouTube API or data');
assert(view.includes('youtube-nocookie.com/embed/') && view.includes('strict-origin-when-cross-origin'), 'The player is youtube-nocookie with a referrer (avoids error 153)');
assert(!/@import|url\(|fonts\.google/.test(style), 'The stylesheet loads no fonts or remote files');
assert(style.includes('.alps-ytc') && !style.includes('$'), 'Front-end CSS is compiled');

// The front end works: a click on a card swaps the poster for a player.
const listeners = {};
const el = (props = {}) => Object.assign({ dataset: {}, classList: { toggle() {}, contains: c => (props.classes || []).includes(c) }, setAttribute() {}, removeAttribute() {}, addEventListener(type, fn) { listeners[type] = fn; }, querySelector: () => null, querySelectorAll: () => [], getBoundingClientRect: () => ({ top: 0, bottom: 100, width: 300 }) }, props);
const player = el({ replaceChildren(node) { this.child = node; } });
const cards = ['v1aaaaaaaaa', 'v2aaaaaaaaa', 'v3aaaaaaaaa'].map(id => el({ dataset: { video: id, title: id }, classes: ['alps-ytc__card'], parentElement: el() }));
const section = el({ dataset: { iframeTitle: 'Player' }, contains: () => true, querySelector: s => (s === '.alps-ytc__player' ? player : null), querySelectorAll: s => (s === '.alps-ytc__card' ? cards : []) });
cards.forEach(card => { card.closest = () => card; });
const documentStub = { readyState: 'complete', documentElement: { lang: 'lt-LT' }, querySelectorAll: () => [section], createElement: () => ({}), addEventListener() {} };
const windowStub = { matchMedia: () => ({ matches: false }), addEventListener() {}, innerHeight: 800, scrollY: 0 };
vm.runInNewContext(view, { window: windowStub, document: documentStub, AbortController, URLSearchParams, Intl, Date, Math, getComputedStyle: () => ({}) }, { timeout: 5000 });
listeners.click({ target: cards[1] });
assert.equal(player.child.src, 'https://www.youtube-nocookie.com/embed/v2aaaaaaaaa?autoplay=1&playsinline=1&rel=0&playlist=v2aaaaaaaaa%2Cv3aaaaaaaaa%2Cv1aaaaaaaaa', 'Clicking a card plays it, then the following videos');
assert.equal(player.child.referrerPolicy, 'strict-origin-when-cross-origin');
// Lesson list front end: the hero video plays in place, with a referrer (YouTube error 153).
const llView = fs.readFileSync(path.join(root, 'dist/lesson-list.js'), 'utf8');
assert(llView.length < 2500 && llView.includes('showModal') && llView.includes('youtube-nocookie.com/embed/') && llView.includes('strict-origin-when-cross-origin'), `Lesson list player is youtube-nocookie with a referrer (JS ${llView.length} B)`);
const lnStyle = fs.readFileSync(path.join(root, 'dist/lesson-nav.css'), 'utf8');
assert(lnStyle.length < 12000 && lnStyle.includes('.alps-ln--pager') && !/\$|@import|url\(/.test(lnStyle), `Lesson navigation CSS is compiled and small (${lnStyle.length} B)`);
assert(/display:contents\s*!important/.test(lnStyle) && lnStyle.includes('.alps-ln--list~*'), 'What follows the list goes under the lesson in narrow windows');
assert(/max-width:\s*900px/.test(lnStyle) && lnStyle.includes('.alps-ln__unit'), 'Narrow windows show the lessons and the quarters as numbers');
assert(lnStyle.includes(':has(:focus-visible) .is-upcoming .alps-ln__row-text'), 'Keyboard users see the titles of lessons that are not links');
assert(fs.readFileSync(path.join(root, 'dist/lesson-list.css'), 'utf8').includes('.alps-ll:not(.alps-ll--single)'), 'A lesson post with a video keeps its text before the side column');
// The workflows run only this file, so the player's behaviour test runs from here.
require('./lesson-list-view.cjs');
require('./lesson-nav-view.cjs');
// Exercise the real editor function: opening does not mutate saved content and
// controls update only their attributes. The server preview receives the settings.
const bookDefaults = Object.fromEntries(Object.entries(books.attributes).map(([key, value]) => [key, value.default]));
const updates = [];
const treeNodes = tree => !tree || typeof tree !== 'object' ? [] : [tree, ...((tree.children || []).flat(Infinity).flatMap(treeNodes))];
let editorNodes = treeNodes(registered.get(books.name).edit({attributes: bookDefaults, setAttributes: value => updates.push(value)}));
assert.equal(updates.length, 0, 'Opening Book Showcase never changes its saved attributes');
const control = label => editorNodes.find(node => node.props && node.props.label === label);
assert(control('Category slug') && control('Show all books'), 'Content settings render');
assert.equal(control('Number of books'), undefined, 'Count is hidden while all books are shown');
control('Category slug').props.onChange('audio-knygos');
assert.equal(updates.at(-1).category, 'audio-knygos');
control('Show all books').props.onChange(false);
assert.equal(updates.at(-1).showAll, false);
editorNodes = treeNodes(registered.get(books.name).edit({attributes: {...bookDefaults, showAll: false}, setAttributes: value => updates.push(value)}));
control('Number of books').props.onChange(6);
assert.equal(updates.at(-1).count, 6);
control('Book title source').props.onChange('post');
assert.equal(updates.at(-1).titleSource, 'post');
assert(editorNodes.some(node => node.props && node.props.block === books.name && node.props.httpMethod === 'POST'), 'Server preview is configured with the real block');
const bookCss = fs.readFileSync(path.join(root, 'dist/book-showcase.css'), 'utf8');
assert(bookCss.includes('.alps-book-showcase.book-showcase-grid') && bookCss.includes('prefers-reduced-motion'), 'Book styles are scoped and respect reduced motion');
assert(!/@import|url\(/.test(bookCss), 'Book grid loads no remote assets');
assert.equal(books.attributes.category.default, 'pdf-knygos');
assert.equal(books.attributes.showAll.default, true);
if (fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks'))) {
assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks/src/book-showcase/block.json')), 'Book metadata is packaged');
assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks/src/book-showcase/class-book-showcase-block.php')), 'Book renderer is packaged');
assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks/dist/book-showcase.css')), 'Book styles are packaged');
}
console.log(`PASS: ${metadata.name}, ${youtube.name}, ${books.name} ${newspaper.name} and ${external.name} register (API v3); bundle ${bundle.length} B, editor CSS ${css.length} B, YouTube front end JS ${view.length} B + CSS ${style.length} B.`);

const externalDefaults = Object.fromEntries(Object.entries(external.attributes).map(([k,v]) => [k,v.default]));
const externalUpdates = [];
const externalNodes = treeNodes(registered.get(external.name).edit({attributes: {...externalDefaults,feeds:'https://news.example/feed/',layout:'cards'},setAttributes:v=>externalUpdates.push(v)}));
assert.equal(externalUpdates.length,0,'Opening external feeds preserves settings');
for(const [label,key,value] of [['Feed URLs','feeds','https://other.example/feed/'],['Posts per feed','number',4],['Cache duration (minutes)','cacheMinutes',10],['Layout','layout','list'],['Excerpt length (words)','excerptLength',18],['Thumbnail size (pixels)','imageSize',100],['Administrator diagnostics','debug',true]]) {
 externalNodes.find(n=>n.props?.label===label).props.onChange(value);
 assert.equal(externalUpdates.at(-1)[key],value,label+' updates the correct setting');
}
assert(externalNodes.some(n=>n.props?.block===external.name && n.props.httpMethod==='POST'),'External feeds server preview');
for(const p of ['src/external-posts/block.json','src/external-posts/class-external-posts-block.php','dist/external-posts.css']) assert(fs.existsSync(path.join(root,'build/alps-gutenberg-blocks',p)),'Packaged '+p);
console.log('PASS: External Posts Aggregator editor controls and packaged assets.');

// Podcast Season: editor controls, and a front end that loads no audio before play.
const podcastDefaults = Object.fromEntries(Object.entries(podcast.attributes).map(([k, v]) => [k, v.default]));
const podcastUpdates = [];
let podcastNodes = treeNodes(registered.get(podcast.name).edit({ attributes: podcastDefaults, setAttributes: v => podcastUpdates.push(v) }));
assert.equal(podcastUpdates.length, 0, 'Opening Podcast Season preserves settings');
assert(!podcastNodes.some(n => n.props?.block === podcast.name), 'No server preview before a feed address is entered');
podcastNodes = treeNodes(registered.get(podcast.name).edit({ attributes: { ...podcastDefaults, feedUrl: 'https://anchor.fm/s/430eecd0/podcast/rss', season: 3, showDescription: true }, setAttributes: v => podcastUpdates.push(v) }));
for (const [label, key, value, expected] of [
  ['Podcast RSS feed', 'feedUrl', 'https://other.example/rss'], ['Season', 'season', '4', 4], ['Season', 'season', '', 0], ['Season', 'season', '5000', 999], ['Season', 'season', '-3', 0],
  ['Title', 'title', 'Marijos Sūnaus gyvenimas'], ['Order', 'order', 'desc'], ['Episodes shown before “Show all”', 'visible', 20],
  ['Remove from the start of titles', 'removePrefix', 'Marijos Sūnaus gyvenimas.'], ['Show episode numbers', 'showNumbers', false],
  ['Show descriptions', 'showDescription', false], ['Description length (words)', 'descriptionWords', 40], ['Show cover', 'showCover', false],
  ['Play the next episode automatically', 'autoNext', false],
]) {
  podcastNodes.find(n => n.props?.label === label).props.onChange(value);
  assert.equal(podcastUpdates.at(-1)[key], expected === undefined ? value : expected, label + ' updates the correct setting');
}
assert(podcastNodes.some(n => n.props?.block === podcast.name && n.props.httpMethod === 'POST'), 'Podcast Season server preview');
assert.equal(podcast.attributes.order.default, 'asc', 'Series start at episode 1');

const podView = fs.readFileSync(path.join(root, 'dist/podcast-season.js'), 'utf8');
const podStyle = fs.readFileSync(path.join(root, 'dist/podcast-season.css'), 'utf8');
assert(podView.length < 3000 && podStyle.length < 6000, `Podcast front-end files stay small (JS ${podView.length} B, CSS ${podStyle.length} B)`);
assert(!/fetch\(|XMLHttpRequest|jQuery|import\(|\.load\(\)/.test(podView), 'The podcast script fetches nothing itself');
assert(!/@import|url\(|fonts\.google/.test(podStyle) && podStyle.includes('.alps-pod') && !podStyle.includes('$'), 'Podcast CSS is compiled and loads no remote files');

// Drive the real view script: a click plays that episode in the one player; the end moves on.
function podcastSection(autoNext) {
  const handlers = {};
  const audio = {
    src: 'https://cdn.example/e1.m4a', paused: true, plays: 0, listeners: {},
    addEventListener(type, fn) { this.listeners[type] = fn; },
    play() { this.paused = false; this.plays++; if (this.listeners.play) this.listeners.play(); return Promise.resolve(); },
    pause() { this.paused = true; if (this.listeners.pause) this.listeners.pause(); },
  };
  const classes = () => { const set = new Set(); return { add: c => set.add(c), remove: c => set.delete(c), contains: c => set.has(c) }; };
  const details = { open: false };
  const links = [1, 2, 3].map(n => {
    const action = { textContent: 'Play:' };
    return {
      href: `https://cdn.example/e${n}.m4a`, dataset: { title: `Episode ${n}` }, classList: classes(), attrs: {}, action,
      setAttribute(k, v) { this.attrs[k] = v; }, removeAttribute(k) { delete this.attrs[k]; },
      closest(selector) { return selector === 'details' ? (n === 3 ? details : null) : this; },
      querySelector: selector => (selector === '.alps-pod__action' ? action : null),
    };
  });
  links[0].classList.add('is-active');
  const now = { textContent: 'Episode 1' };
  const parts = { '.alps-pod__audio': audio, '.alps-pod__now': now, '.alps-pod__title': { textContent: 'Series' }, '.alps-pod__cover': { src: 'https://site.example/cover.avif' } };
  const section = {
    dataset: { play: 'Paleisti:', pause: 'Pristabdyti:', ...(autoNext ? { autoNext: '' } : {}) }, classList: classes(), contains: () => true,
    addEventListener(type, fn) { handlers[type] = fn; },
    querySelector: selector => parts[selector] || null,
    querySelectorAll: selector => (selector === '.alps-pod__episode' ? links : []),
  };
  const click = (link, extra = {}) => {
    let prevented = false;
    handlers.click({ target: link, button: 0, preventDefault() { prevented = true; }, ...extra });
    return prevented;
  };
  return { audio, links, now, details, section, click };
}
function runPodcastView(sections) {
  const session = { metadata: null, handlers: {}, setActionHandler(name, fn) { this.handlers[name] = fn; } };
  const documentStub = { readyState: 'complete', querySelectorAll: () => sections.map(p => p.section), addEventListener() {} };
  vm.runInNewContext(podView, { window: { MediaMetadata: function (data) { Object.assign(this, data); } }, navigator: { mediaSession: session }, document: documentStub }, { timeout: 5000 });
  return session;
}
let page = podcastSection(true);
const session = runPodcastView([page]);
assert(page.click(page.links[1]), 'An episode click is handled in the page');
assert.equal(page.audio.src, 'https://cdn.example/e2.m4a', 'The clicked episode loads into the one player');
assert(page.audio.plays === 1 && page.now.textContent === 'Episode 2' && page.links[1].attrs['aria-current'] === 'true' && !page.links[0].classList.contains('is-active'), 'It plays and is marked as current');
assert(page.section.classList.contains('is-playing'), 'The block shows it is playing');
assert(page.links[1].action.textContent === 'Pristabdyti:' && page.links[0].action.textContent === 'Paleisti:', 'Screen readers hear "Pause:" on the playing episode only');
assert(session.metadata.title === 'Episode 2' && session.metadata.album === 'Series' && session.metadata.artwork[0].src === 'https://site.example/cover.avif', 'Lock-screen controls show the episode');
assert(typeof session.handlers.previoustrack === 'function' && typeof session.handlers.nexttrack === 'function', 'Previous and next on the lock screen');
session.handlers.nexttrack();
assert(page.audio.src === 'https://cdn.example/e3.m4a' && page.details.open, 'Lock-screen "next" plays the next episode');
assert.equal(session.handlers.nexttrack, null, 'No "next" on the last episode');
page.click(page.links[2]);
assert(page.audio.paused && !page.section.classList.contains('is-playing') && page.links[2].action.textContent === 'Paleisti:', 'Clicking the playing episode pauses it');
page.click(page.links[1]);
page.audio.listeners.ended();
assert(page.audio.src === 'https://cdn.example/e3.m4a', 'At the end the next episode plays');
assert(!page.click(page.links[0], { ctrlKey: true }), 'Ctrl+click still opens the file');
page = podcastSection(false);
runPodcastView([page]);
page.click(page.links[0]);
page.audio.listeners.ended();
assert.equal(page.audio.src, 'https://cdn.example/e1.m4a', 'No autoplay of the next episode when it is turned off');
const first = podcastSection(true);
const second = podcastSection(true);
runPodcastView([first, second]);
first.click(first.links[0]);
second.click(second.links[1]);
assert(first.audio.paused && !second.audio.paused, 'Two blocks on a page: starting one pauses the other');
for (const p of ['src/podcast-season/block.json', 'src/podcast-season/class-podcast-season-block.php', 'dist/podcast-season.js', 'dist/podcast-season.css']) {
  assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks', p)), 'Packaged ' + p);
}
console.log(`PASS: Podcast Season editor controls, player script (JS ${podView.length} B, CSS ${podStyle.length} B) and packaged assets.`);

// Vienas balsas: editor controls change only their own attribute or card; 1–3 cards; static CSS.
// Values made inside the bundle's context have its own Array/Object prototypes.
const plain = value => JSON.parse(JSON.stringify(value));
const vienasDefaults = Object.fromEntries(Object.entries(vienas.attributes).map(([k, v]) => [k, v.default]));
assert.equal(vienas.attributes.headingLevel.default, 2, 'The heading is an h2 by default');
assert.equal(vienasDefaults.heading, 'Vienas balsas 2027');
assert.deepEqual(vienasDefaults.cards.map(c => c.title), ['Marijos sūnaus gyvenimas', 'Biblijinis išgelbėjimo planas'], 'Two default project cards');
assert.equal(vienasDefaults.showCta, true, 'The call-to-action card is on by default');
const vienasUpdates = [];
const vienasEditor = attrs => treeNodes(registered.get(vienas.name).edit({ attributes: attrs, setAttributes: v => vienasUpdates.push(v) }));
let vienasNodes = vienasEditor(vienasDefaults);
assert.equal(vienasUpdates.length, 0, 'Opening Vienas balsas preserves settings');
const vienasControls = label => vienasNodes.filter(n => n.props?.label === label);
for (const [label, key, value] of [['Antraštė', 'heading', 'Kitas'], ['Nuorodos tekstas', 'linkText', 'Plačiau'], ['Nuorodos adresas', 'linkUrl', '/kaip-prisideti/'], ['Nuorodos „Daugiau“ tekstas', 'moreText', 'Skaityti'], ['Rodyti kvietimo kortelę', 'showCta', false], ['Mygtuko tekstas', 'ctaButtonText', 'Noriu'], ['Mygtuko adresas', 'ctaUrl', 'https://example.org/forma']]) {
  vienasControls(label)[0].props.onChange(value);
  assert.equal(vienasUpdates.at(-1)[key], value, label + ' updates the correct setting');
}
vienasControls('Antraštės lygis')[0].props.onChange('3');
assert.equal(vienasUpdates.at(-1).headingLevel, 3, 'Heading level is stored as a number');
// Card fields: "Pavadinimas" is listed for card 1, card 2 and the call-to-action card.
assert.equal(vienasControls('Pavadinimas').length, 3, 'A title field per card plus the call-to-action card');
vienasControls('Pavadinimas')[1].props.onChange('Naujas');
assert.deepEqual(plain(vienasUpdates.at(-1).cards.map(c => c.title)), ['Marijos sūnaus gyvenimas', 'Naujas'], 'A card field changes only that card');
assert.equal(vienasDefaults.cards[1].title, 'Biblijinis išgelbėjimo planas', 'Card edits do not mutate the saved attributes');
vienasControls('Nuorodos „Daugiau“ adresas')[0].props.onChange('https://example.org/audio');
assert.equal(vienasUpdates.at(-1).cards[0].url, 'https://example.org/audio');
const media = vienasNodes.filter(n => n.type === 'MediaUpload');
assert.equal(media.length, 2, 'Each card picks its image from the Media Library');
assert.deepEqual(plain(media[0].props.allowedTypes), ['image']);
media[0].props.onSelect({ id: 42, url: 'https://example.org/x.jpg', alt: 'ignored' });
assert.deepEqual(plain(vienasUpdates.at(-1).cards[0]), { ...vienasDefaults.cards[0], imageId: 42 }, 'Only the image ID is stored; alt comes from the media item');
const buttonNodes = label => vienasNodes.filter(n => n.children && n.children.flat(Infinity).includes(label));
buttonNodes('Pridėti kortelę')[0].props.onClick();
assert.equal(vienasUpdates.at(-1).cards.length, 3, 'A third card can be added');
buttonNodes('Pašalinti kortelę')[0].props.onClick();
assert.deepEqual(plain(vienasUpdates.at(-1).cards.map(c => c.title)), ['Biblijinis išgelbėjimo planas'], 'A card can be removed');
vienasNodes = vienasEditor({ ...vienasDefaults, cards: [vienasDefaults.cards[0], vienasDefaults.cards[1], vienasDefaults.cards[0]] });
assert(buttonNodes('Pridėti kortelę')[0].props.disabled, 'No more than three cards');
vienasNodes = vienasEditor({ ...vienasDefaults, cards: [vienasDefaults.cards[0]] });
assert(buttonNodes('Pašalinti kortelę')[0].props.disabled, 'At least one card stays');
vienasNodes = vienasEditor({ ...vienasDefaults, showCta: false });
assert.equal(vienasControls('Mygtuko tekstas').length, 0, 'Call-to-action fields are hidden while it is off');
assert(vienasNodes.some(n => n.props?.block === vienas.name && n.props.httpMethod === 'POST'), 'Vienas balsas server preview');
// Review finding 3: an empty saved list shows the default cards in the editor and saves a valid list on the next edit.
const updatesBefore = vienasUpdates.length;
vienasNodes = vienasEditor({ ...vienasDefaults, cards: [] });
assert.equal(vienasUpdates.length, updatesBefore, 'Opening a block with no cards does not change it');
assert.equal(vienasNodes.filter(n => n.type === 'MediaUpload').length, 2, 'An empty list shows the two default cards');
assert(buttonNodes('Pašalinti kortelę').every(b => !b.props.disabled), 'Default cards can be removed down to one');
vienasControls('Pavadinimas')[0].props.onChange('Pirma');
assert.deepEqual(plain(vienasUpdates.at(-1).cards.map(c => c.title)), ['Pirma', 'Biblijinis išgelbėjimo planas'], 'Editing an empty list saves the default cards with the change');
vienasNodes = vienasEditor({ ...vienasDefaults, cards: undefined });
assert.equal(vienasNodes.filter(n => n.type === 'MediaUpload').length, 2, 'A missing list shows the default cards');
const vienasCss = fs.readFileSync(path.join(root, 'dist/vienas-balsas.css'), 'utf8');
assert(vienasCss.includes('.alps-vb') && !vienasCss.includes('$') && !/@import|url\(|fonts\.google|font-family/.test(vienasCss), 'Vienas balsas CSS is compiled, loads nothing and keeps the theme fonts');
assert(vienasCss.includes('#2f557f') && vienasCss.includes('#27306e') && vienasCss.includes(':focus-visible'), 'Denim, campaign navy and visible focus');
assert(/max-width:\s?600px/.test(vienasCss) && /max-width:\s?1024px/.test(vienasCss), 'Tablet and phone layouts');
// Re-review: entries that are not cards (null, strings, arrays, {}) never crash the editor and show
// the default cards, as PHP renders them; a mixed list keeps only the real cards.
for (const broken of [[null], ['broken'], [[]], [{}], [null, 'broken', 5, false]]) {
  const before = vienasUpdates.length;
  vienasNodes = vienasEditor({ ...vienasDefaults, cards: broken });
  assert.equal(vienasUpdates.length, before, `Opening cards ${JSON.stringify(broken)} changes nothing`);
  assert.equal(vienasNodes.filter(n => n.type === 'MediaUpload').length, 2, `Cards ${JSON.stringify(broken)} show the two default cards`);
  assert.equal(vienasControls('Pavadinimas')[0].props.value, 'Marijos sūnaus gyvenimas', `Cards ${JSON.stringify(broken)} show default texts, not a blank card`);
}
vienasNodes = vienasEditor({ ...vienasDefaults, cards: [null, 'broken', { title: 'Tikra', url: '/x/' }] });
assert.equal(vienasNodes.filter(n => n.type === 'MediaUpload').length, 1, 'A mixed list shows only its real card');
vienasControls('Pavadinimas')[0].props.onChange('Pakeista');
assert.deepEqual(plain(vienasUpdates.at(-1).cards), [{ title: 'Pakeista', url: '/x/' }], 'The next edit saves the cleaned list');
// Review finding 1: the phone rule must come after the container queries (same specificity,
// so the later rule wins); otherwise a 461–600 px panel on a phone gets two columns.
const phoneRule = vienasCss.search(/@media ?\(max-width: ?600px\)/);
const containerRules = [...vienasCss.matchAll(/@container alps-vb ?\(max-width: ?\d+px\)/g)].map(m => m.index);
assert(phoneRule > 0 && containerRules.length === 2 && containerRules.every(i => i < phoneRule), 'The phone layout comes after both container queries, so phones always stack');
assert(/@media ?\(max-width: ?600px\)\{[^@]*\.alps-vb__grid\{grid-template-columns:minmax\(0, ?1fr\)/.test(vienasCss), 'The phone rule sets one column');
for (const p of ['src/vienas-balsas/block.json', 'src/vienas-balsas/class-vienas-balsas-block.php', 'dist/vienas-balsas.css']) {
  assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks', p)), 'Packaged ' + p);
}
// Identity: the YouTube and podcast blocks use Denim, not Tailwind blue.
for (const file of ['dist/youtube-channel.css', 'dist/podcast-season.css']) {
  const text = fs.readFileSync(path.join(root, file), 'utf8');
  assert(!/#1e3a8a|30,\s*58,\s*138/i.test(text) && text.includes('#2f557f'), file + ' uses Denim');
}
console.log(`PASS: Vienas balsas editor controls, CSS (${vienasCss.length} B) and packaged assets; Denim in YouTube and podcast styles.`);

// Pamokų navigacija: editor controls, the preview knows which post it is in, and the files are packaged.
const navDefaults = Object.fromEntries(Object.entries(lessonNav.attributes).map(([k, v]) => [k, v.default]));
const navUpdates = [];
const navNodes = treeNodes(registered.get(lessonNav.name).edit({ attributes: navDefaults, setAttributes: v => navUpdates.push(v), context: { postId: 5650 } }));
assert.equal(navUpdates.length, 0, 'Opening Pamokų navigacija preserves settings');
for (const [label, key, value] of [['Išdėstymas', 'layout', 'pager'], ['Ketvirčio puslapis', 'page', '5648'], ['Ketvirčio kategorija', 'category', '92']]) {
  navNodes.find(n => n.props?.label === label).props.onChange(value);
  assert.equal(navUpdates.at(-1)[key], value, label + ' updates the correct setting');
}
assert.deepEqual([...navNodes.find(n => n.props?.label === 'Išdėstymas').props.options].map(o => o.value), lessonNav.attributes.layout.enum, 'The editor offers exactly the layouts of block.json');
assert.equal(navNodes.find(n => n.props?.block === lessonNav.name).props.urlQueryArgs.post_id, 5650, 'The server preview is told the post');
for (const p of ['src/lesson-nav/block.json', 'src/lesson-nav/class-lesson-nav-block.php', 'dist/lesson-nav.css']) assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks', p)), 'Packaged ' + p);
// A file missing from the package's list is a fatal error on the site.
const required = [...fs.readFileSync(path.join(root, 'src/init.php'), 'utf8').matchAll(/require_once __DIR__ \. '([^']+)'/g)].map(m => 'src' + m[1]);
assert(required.length >= 10, 'Required files found in src/init.php');
for (const p of required) assert(fs.existsSync(path.join(root, 'build/alps-gutenberg-blocks', p)), 'Packaged ' + p);
console.log(`PASS: Pamokų navigacija editor controls, CSS (${lnStyle.length} B) and packaged assets.`);
