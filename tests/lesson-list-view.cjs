// Behaviour of the lesson list's front-end script (dist/lesson-list.js) in a
// minimal fake DOM: the large player opens, stops on closing and can reopen.
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
  constructor(tag) { this.tagName = tag; this.children = []; this.parent = null; this.attributes = {}; this.listeners = {}; this.open = false; }
  setAttribute(name, value) { this.attributes[name] = String(value); }
  getAttribute(name) { return this.attributes[name] ?? null; }
  hasAttribute(name) { return name in this.attributes; }
  append(child) { child.parent = this; this.children.push(child); }
  remove() { this.parent.children = this.parent.children.filter(c => c !== this); this.parent = null; }
  replaceWith(other) { const p = this.parent; other.parent = p; p.children[p.children.indexOf(this)] = other; this.parent = null; }
  querySelector(tag) { return this.children.find(c => c.tagName === tag) ?? null; }
  addEventListener(type, fn) { (this.listeners[type] ??= []).push(fn); }
  dispatch(type, event = {}) { (this.listeners[type] ?? []).forEach(fn => fn(event)); }
  focus() { active = this; }
  showModal() { assert(!this.open, 'showModal on an open dialog throws in browsers'); this.open = true; this.opener = active; active = this.children[0]; }
  // Browsers return focus to the opener if it is still in the page, and fire
  // "close" later, in a task of its own.
  close() { if (this.open) { this.open = false; active = this.opener?.parent ? this.opener : null; pending.push(() => this.dispatch('close')); } }
}
let pending = [];
let active = null;
const flush = () => { const tasks = pending; pending = []; tasks.forEach(task => task()); };
const frames = dialog => dialog.children.filter(c => c.tagName === 'iframe');

function load({ dialogSupport = true } = {}) {
  const body = new Element('body');
  const link = (id, inline) => {
    const a = new Element('a');
    a.setAttribute('data-alps-ll-video', id);
    a.setAttribute('aria-label', 'Video ' + id);
    if (inline) a.setAttribute('data-alps-ll-inline', '');
    body.append(a);
    return a;
  };
  const links = [link('AAAAAAAAAAA'), link('BBBBBBBBBBB'), link('CCCCCCCCCCC', true), link('bad"id')];
  const context = { document: { body, createElement: tag => new Element(tag), addEventListener() {}, querySelectorAll: () => links } };
  context.window = dialogSupport ? { HTMLDialogElement: Element } : {};
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../dist/lesson-list.js'), 'utf8'), context);
  return { body, links };
}
const click = (element, extra = {}) => {
  element.focus();
  const event = { button: 0, prevented: false, preventDefault() { this.prevented = true; }, ...extra };
  element.dispatch('click', event);
  return event.prevented;
};

{
  const { body, links: [a, b, hero, bad] } = load();
  assert(!body.querySelector('dialog'), 'nothing is added before a click');
  assert(click(a), 'the click is handled on the page');
  const dialog = body.querySelector('dialog');
  assert(dialog.open && frames(dialog).length === 1 && frames(dialog)[0].src.startsWith('https://www.youtube-nocookie.com/embed/AAAAAAAAAAA?'));
  assert.equal(dialog.getAttribute('aria-label'), 'Video AAAAAAAAAAA');
  assert(active === dialog.querySelector('button'), 'focus starts on the close button');

  dialog.dispatch('click');
  flush();
  assert(!dialog.open && frames(dialog).length === 0, 'closing removes the player');
  assert(active === a, 'focus returns to the opener');

  // Esc closes without a click; reopening before the late "close" event keeps only the new player.
  click(a);
  dialog.close();
  click(b);
  flush();
  assert(dialog.open && frames(dialog).length === 1 && frames(dialog)[0].src.includes('BBBBBBBBBBB'), 'a quick reopen shows the new player only');
  assert.equal(body.children.filter(c => c.tagName === 'dialog').length, 1);

  for (const key of ['ctrlKey', 'metaKey', 'shiftKey', 'altKey']) assert(!click(a, { [key]: true }), `${key}: the link works as usual`);
  assert(!click(bad), 'an invalid ID is left alone');

  click(hero);
  assert(!hero.parent && body.children.some(c => c.tagName === 'iframe' && c === active), 'the hero video plays in place');
}
{
  const { body, links: [a, , hero] } = load({ dialogSupport: false });
  assert(!click(a) && !body.querySelector('dialog'), 'without <dialog> the link goes to YouTube');
  assert(click(hero), 'the hero does not need <dialog>');
}
console.log('PASS: Lesson list player opens in a dialog, stops on closing, reopens, and leaves modified clicks alone.');
