// Behaviour of the lesson navigation's front-end script (dist/lesson-nav.js): a
// click swaps <main>, Back brings the page back, anything odd opens normally.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const script = fs.readFileSync(path.join(__dirname, '../dist/lesson-nav.js'), 'utf8');
const SITE = 'https://example.test';
const share = '<div class="js-hover">share</div><script>window.shared = 1</script>';
const page = (n, { main = '', head = '', body = '', classes = '' } = {}) => `<!doctype html><html><head><title>Lesson ${n}</title>
  <link rel="canonical" href="${SITE}/l${n}/"><style id="a-inline-css">a{}</style>${head}<style id="z-inline-css">z{}</style></head>
  <body class="postid-${n} ${classes}"><header>menu</header><main><h1>Lesson ${n}</h1>
  <nav class="alps-ln alps-ln--pager"><a rel="prev" href="/l${n - 1}/">p</a><a rel="next" href="/l${n + 1}/">n</a></nav>
  <nav class="alps-ln alps-ln--list"><ol class="alps-ln__rows">${[1, 2, 3, 4, 5].map(i => `<li><a href="/l${i}/"><span>${i}</span></a></li>`).join('')}</ol></nav>
  <nav class="alps-ln alps-ln--quarters"><ol class="alps-ln__rows"><li><a id="q" href="/q/">q</a></li></ol></nav>
  <a id="other" href="/other/">x</a>${share}${main}</main>${body}</body></html>`;
const hide = text => [0x5a, ...Buffer.from(text).map(b => b ^ 0x5a)].map(b => b.toString(16).padStart(2, '0')).join('');
const tick = (ms = 0) => new Promise(resolve => setTimeout(resolve, ms));

async function open(pages, first = page(2), { slow = {}, before } = {}) {
  const dom = new JSDOM(first, { url: SITE + '/l2/', runScripts: 'outside-only', pretendToBeVisual: true });
  const { window } = dom;
  Object.assign(window, { TextDecoder, Uint8Array });
  const asked = [], events = [], left = [];
  let active = 0, most = 0;
  window.scrollTo = ({ top }) => { window.scrollY = top; };
  window.fetch = async (url) => {
    asked.push(new URL(url).pathname);
    most = Math.max(most, ++active);
    await tick(slow[new URL(url).pathname] || 2);
    active--;
    const html = pages[new URL(url).pathname];
    return { ok: html !== undefined, url, headers: { get: () => 'text/html; charset=UTF-8' }, text: async () => html };
  };
  window.document.addEventListener('alps-gb:page', () => events.push(window.document.title));
  // jsdom cannot navigate: it reports the attempt instead.
  dom.virtualConsole.removeAllListeners?.('jsdomError');
  dom.virtualConsole.on('jsdomError', (e) => { if (/navigation/i.test(e.message)) left.push(1); else throw e; });
  window.VTrackConfig = { objectId: '2' };
  before?.(window);
  window.eval(script);
  const click = async (selector, init = {}) => {
    const event = new window.MouseEvent('click', { bubbles: true, cancelable: true, ...init });
    const target = window.document.querySelector(selector);
    window.document.addEventListener('click', (e) => { click.taken = e.defaultPrevented; e.preventDefault(); }, { once: true });
    target.dispatchEvent(event);
    await tick(20);
    return click.taken;
  };
  return { window, document: window.document, asked, events, left, click, most: () => most };
}

module.exports = (async () => {
  const pages = { '/l1/': page(1), '/l2/': page(2), '/l3/': page(3, { head: '<style id="m-inline-css">m{}</style><style id="n-inline-css">n{}</style>', main: '<noscript><i></i></noscript><a id="mail" href="/cdn-cgi/l/email-protection#' + hide('?subject=ž') + '">e</a><p id="to"><span class="__cf_email__" data-cfemail="' + hide('a@b.lt') + '">[x]</span></p>', body: '<script id="alps-gb-video-js" src="/v.js"></script>' }), '/l4/': page(4).replace(/(<style id="a.*?<\/style>)(<style id="z.*?<\/style>)/, '$2$1'), '/l5/': page(5) };
  {
    const { window, document, asked, events, click } = await open(pages);
    const first = document.querySelector('main');
    window.scrollY = 300;
    assert.equal(await click('a[rel=next]'), true, 'the click is taken over');
    assert.equal(document.querySelector('h1').textContent, 'Lesson 3');
    assert.equal(document.title, 'Lesson 3');
    assert.equal(window.location.pathname, '/l3/');
    assert.equal(document.body.className.trim(), 'postid-3');
    assert.equal(document.querySelector('link[rel=canonical]').href, SITE + '/l3/');
    assert.equal(window.VTrackConfig.objectId, '3', 'the statistics get the new page');
    assert.equal(window.scrollY, 0);
    assert.equal(document.activeElement, document.querySelector('h1'));
    const styles = () => [...document.querySelectorAll('style')].map(s => s.id.replace('-inline-css', '')).join(' ');
    assert.equal(styles(), 'a m n z', 'new styles keep their order and place');
    assert.equal(document.querySelector('noscript'), null);
    assert.equal(document.querySelector('#mail').getAttribute('href'), 'mailto:?subject=ž', 'Cloudflare\'s hidden addresses are shown');
    assert.equal(document.querySelector('#to').textContent, 'a@b.lt');
    assert.equal(document.scripts.length, 2, 'the script of another block is added');
    assert.deepEqual(events, ['Lesson 3']);
    assert.equal(document.querySelector('header').textContent, 'menu');

    const menu = document.querySelector('.js-hover');
    menu.dispatchEvent(new window.MouseEvent('mouseenter'));
    assert(menu.classList.contains('this-is-active'), 'the share menu opens');
    menu.dispatchEvent(new window.MouseEvent('mouseleave'));
    assert(!menu.classList.contains('this-is-active'));

    window.history.back();
    await tick(30);
    assert.equal(document.querySelector('main'), first, 'Back shows the same page again, with its state');
    assert.equal(window.scrollY, 300);
    assert.equal(document.title, 'Lesson 2');
    assert.equal(styles(), 'a z', 'styles of the other page are gone');
    const added = document.head.appendChild(document.createElement('style'));
    window.history.forward();
    await tick(30);
    assert.equal(styles(), 'a m n z ', 'and come back with it; a style added by a script stays');
    added.remove();
    // The other lesson prints the same styles in another order.
    await click('a[rel=next]');
    assert.equal(styles(), 'z a', 'the order is the shown page\'s');
    window.history.back();
    await tick(30);
    assert.equal(styles(), 'a m n z');
    window.history.back();
    await tick(30);
    window.history.forward();
    await tick(30);
    assert(asked.every(p => /^\/l\d\/$/.test(p)));
  }
  {
    const { click, asked } = await open(pages);
    assert.equal(await click('a[rel=next]', { ctrlKey: true }), false, 'a new tab stays the browser\'s');
    assert.equal(await click('#other'), false, 'other links too');
    assert.deepEqual(asked, []);
  }
  {
    const { document, asked, most, left } = await open(pages);
    await tick(1200);
    assert.deepEqual(asked, ['/l3/', '/l1/', '/l4/', '/l5/'], 'neighbours first, then the quarter; not the other quarters');
    assert.equal(most(), 1, 'one at a time');
    assert.equal(document.title, 'Lesson 2');
    assert.equal(left.length, 0);
  }
  {
    const { asked } = await open(pages, page(2, { classes: 'logged-in' }));
    await tick(1200);
    assert.deepEqual(asked, ['/l3/', '/l1/'], 'signed-in users: only the neighbours');
  }
  {
    // The pointer sweeps over the list: one request at a time, the last lesson first.
    const { window, document, asked, most } = await open(pages, page(2, { classes: 'logged-in' }));
    document.querySelectorAll('.alps-ln--list a').forEach(a => a.dispatchEvent(new window.MouseEvent('pointerover', { bubbles: true })));
    await tick(60);
    assert.deepEqual(asked, ['/l1/', '/l5/', '/l3/'], 'signed-in users: what was pointed at last and the neighbours');
    assert.equal(most(), 1, 'one at a time');
  }
  {
    // A slow page is clicked, then a quick one: the slow one leaves nothing behind.
    const { window, document, click } = await open(pages, page(2), { slow: { '/l1/': 220 } });
    await click('a[rel=prev]');
    await click('a[rel=next]');
    assert.equal(document.title, 'Lesson 3');
    await tick(300);
    assert.equal(document.title, 'Lesson 3');
    assert(!document.documentElement.classList.contains('alps-ln-loading'), 'the page is not left dimmed');
    assert.equal(window.location.pathname, '/l3/');
  }
  {
    // Visitor statistics that listen first still read the page that is shown.
    const seen = [];
    let now = Date.now();
    const { window, document, asked, left, click } = await open(pages, page(2), { before(w) {
      w.addEventListener('popstate', () => seen.push([w.location.pathname, w.document.title, w.VTrackConfig.objectId]));
      w.Date.now = () => now;
    } });
    await click('a[rel=next]');
    window.history.back();
    await tick(30);
    window.history.forward();
    await tick(30);
    assert.deepEqual(seen, [['/l2/', 'Lesson 2', '2'], ['/l3/', 'Lesson 3', '3']]);

    // After half an hour nothing old is shown any more.
    const before = asked.filter(p => p === '/l4/').length;
    now += 31 * 60 * 1000;
    await click('a[rel=next]');
    assert.equal(document.title, 'Lesson 4');
    assert.equal(asked.filter(p => p === '/l4/').length, before + 1, 'an old page is fetched again');
    now += 31 * 60 * 1000;
    window.history.back();
    await tick(30);
    assert.equal(left.length, 1, 'Back to an old page loads it');
    assert.equal(seen.length, 2, 'and the load counts the visit, not this page');
  }
  {
    // Lesson 2 twice in the history: each visit has its own scroll position.
    const { window, document, click } = await open(pages);
    const back = async () => { window.history.back(); await tick(30); };
    window.history.replaceState({ other: 1 }, '');
    window.scrollY = 300;
    await click('a[rel=next]');
    window.scrollY = 50;
    await click('a[rel=prev]');
    assert.equal(document.title, 'Lesson 2');
    window.scrollY = 700;
    await click('a[rel=prev]');
    await back();
    assert.equal(window.scrollY, 700);
    await back();
    assert.equal(window.scrollY, 50);
    await back();
    assert.equal(document.title, 'Lesson 2');
    assert.equal(window.scrollY, 300);
    assert.equal(window.history.state.other, 1, 'what others keep in the history stays');
  }
  {
    // Back from an anchor of the shown page.
    const { window, document, click } = await open(pages);
    await click('a[rel=next]');
    window.scrollY = 120;
    window.dispatchEvent(new window.Event('scroll'));
    window.location.hash = '#to';
    await tick(10);
    window.scrollY = 900;
    window.dispatchEvent(new window.Event('scroll'));
    window.history.back();
    await tick(30);
    assert.equal(window.location.hash, '');
    assert.equal(document.title, 'Lesson 3');
    assert.equal(window.scrollY, 120);
    window.history.forward();
    await tick(30);
    assert.equal(window.scrollY, 900);
  }
  {
    // Inline styles before and after a shared style sheet file, from any order to any other.
    const file = '<link rel="stylesheet" href="/f.css">';
    const style = id => `<style id="${id}-inline-css">${id}{}</style>`;
    const orders = ['p F q', 'F q p', 'q p F', 'F', 'q F p r', 'r p q F'];
    const head = order => page(2).replace(/<style id="a.*<\/head>/s, order.split(' ').map(id => id === 'F' ? file : style(id)).join('') + '</head>');
    for (const from of orders) for (const to of orders) {
      const { document, click } = await open({ '/l3/': head(to).replace(/Lesson 2/g, 'Lesson 3') }, head(from));
      await click('a[rel=next]');
      assert.equal(document.title, 'Lesson 3');
      assert.equal([...document.querySelectorAll('style, link[rel=stylesheet]')].map(s => s.href ? 'F' : s.id[0]).join(' '), to, `${from} → ${to}`);
    }
  }
  {
    const bar = n => `<div id="wp-admin-bar-edit"><a href="/edit/${n}">Edit</a></div>`;
    const { document, left, click } = await open({ ...pages, '/l3/': page(3, { body: bar(3) }) }, page(2, { classes: 'logged-in', body: bar(2) }));
    await click('a[rel=next]');
    assert.equal(document.querySelector('#wp-admin-bar-edit a').getAttribute('href').endsWith('/edit/3'), true);
    await click('a[rel=next]');
    assert.equal(document.title, 'Lesson 3');
    assert.equal(left.length, 1, 'a page the user may not edit opens normally');
  }
  for (const [what, html] of [['a missing page', undefined], ['a page without the navigation', '<main><h1>x</h1></main>'], ['another style sheet', page(3, { head: '<link rel="stylesheet" href="/new.css">' })], ['style sheets in another order', page(3, { head: '<link rel="stylesheet" href="/2.css"><link rel="stylesheet" href="/1.css">' })], ['a style sheet less', page(3)], ['a script not run yet', page(3, { main: '<script>window.other = 1</script>' })], ['an embedded frame', page(3, { main: '<iframe src="about:blank"></iframe>' })], ['a broken hidden e-mail address', page(3, { main: '<span data-cfemail=""></span>' })]]) {
    const { document, left, click } = await open({ ...pages, '/l3/': html }, page(2, { head: /order|less/.test(what) ? '<link rel="stylesheet" href="/1.css"><link rel="stylesheet" href="/2.css">' : '' }));
    await click('a[rel=next]');
    assert.equal(document.title, 'Lesson 2');
    assert.equal(left.length, 1, what + ' opens normally');
  }
  {
    // A played YouTube Channel Videos block that navigation threw away does not act on the next page.
    const { window } = new JSDOM('<main><div data-alps-ytc><div class="alps-ytc__player"><button class="alps-ytc__poster" data-video="abcdefghijk"></button></div></div></main>', { url: SITE, runScripts: 'outside-only' });
    const moves = [];
    window.matchMedia = () => ({ matches: true });
    window.scrollTo = (...to) => moves.push(to);
    window.eval(fs.readFileSync(path.join(__dirname, '../dist/youtube-channel.js'), 'utf8'));
    const root = window.document.querySelector('[data-alps-ytc]');
    root.querySelector('button').click();
    assert(root.querySelector('iframe'));
    const awayAndBack = async () => {
      window.scrollY = 500;
      window.dispatchEvent(new window.Event('scroll'));
      window.dispatchEvent(new window.Event('blur'));
      window.scrollY = 0;
      window.dispatchEvent(new window.Event('focus'));
      await tick(20);
    };
    await awayAndBack();
    assert.deepEqual(moves[0], [0, 500], 'on its own page the player keeps the scroll position');
    root.remove();
    window.document.dispatchEvent(new window.CustomEvent('alps-gb:page'));
    await tick(700);
    moves.length = 0;
    await awayAndBack();
    await tick(700);
    assert.deepEqual(moves, []);
  }
  {
    // An unplayed one stops observing while its page is away and works again when it is back.
    const { window } = new JSDOM('<main><div data-alps-ytc><time datetime="2020-01-01">2020</time><div class="alps-ytc__player"></div><div class="alps-ytc__track"><div><button class="alps-ytc__card" data-video="abcdefghijk"></button></div></div><div class="alps-ytc__nav"><button class="alps-ytc__arrow"></button><button class="alps-ytc__arrow"></button><i class="alps-ytc__count"></i></div></div></main>', { url: SITE, runScripts: 'outside-only' });
    let observing = 0;
    window.ResizeObserver = class { observe() { observing++; } disconnect() { observing--; } };
    window.matchMedia = () => ({ matches: false });
    window.eval(fs.readFileSync(path.join(__dirname, '../dist/youtube-channel.js'), 'utf8'));
    const root = window.document.querySelector('[data-alps-ytc]');
    const shown = () => window.document.dispatchEvent(new window.CustomEvent('alps-gb:page'));
    assert.equal(observing, 1);
    const date = root.querySelector('time').textContent;
    root.remove();
    shown();
    assert.equal(observing, 0);
    window.document.querySelector('main').append(root);
    shown();
    shown();
    assert.equal(observing, 1);
    assert.equal(root.querySelector('time').textContent, date);
    assert.equal(root.querySelector('time').title, '2020');
    root.querySelector('.alps-ytc__card').click();
    assert.equal(root.querySelectorAll('iframe').length, 1, 'the block plays after coming back');
  }
  console.log('PASS lesson navigation without a reload');
})();
module.exports.catch((error) => { console.error(error); process.exit(1); });
