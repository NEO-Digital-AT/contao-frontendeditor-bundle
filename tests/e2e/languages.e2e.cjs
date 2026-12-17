/*
 * Browser test of the language view and of the loading screen, in the real
 * editor of a test installation. See README.md in this folder.
 *
 * Loading screen: it is in the HTML of the view, its bar only moves forward,
 * it ends at 100 and goes once the page can be edited.
 *
 * Language view, for the open page against each of its other language
 * versions:
 * - the left column holds the elements of the open page, in the order of the
 *   page; the right column the element of the other language linked to it,
 *   or "missing";
 * - linked elements are always of the same type, no element is shown twice;
 * - "Remove link" on a linked pair: both elements stand on their own, also
 *   after the view is loaded again (nothing links them back by itself);
 * - "Assign element" offers only elements of the same type that belong to no
 *   element of the open page; choosing one links them again;
 * - linking two elements of different types is refused by the server (409);
 * - elements without content are marked "empty" and can be deleted;
 * - image and gallery elements show their pictures, long cards fade out and
 *   open with "Show more".
 *
 * Included elements (the page shows them with {{insert_content::…}}, stored
 * on another page), when the page has some:
 * - the structure lists them in a group after their host, on the page they
 *   can be selected, their menu refuses copying and moving with the page
 *   they are stored on;
 * - the language view shows them under the row of their host, marked
 *   "included", with the counterpart from the version of their own page,
 *   which the view links itself; the translation window opens with their own
 *   pages and refuses the pages compared.
 * The links of the installation are restored at the end (unlinked pairs are
 * linked again), apart from an empty element the test deleted on purpose.
 *
 *   node tests/e2e/languages.e2e.cjs <screenshot-dir>
 *
 * Environment: NFE_BASE (default http://127.0.0.1:8000), NFE_PATH (page to
 * open, default de/angebot), NFE_ADMIN_USER / NFE_ADMIN_PASSWORD,
 * NFE_EMPTY_ELEMENT (ID of an element without content that the test may
 * delete; optional), NFE_PAIRS (how many linked pairs to unlink and link
 * again per comparison, default 2), NFE_INCLUDED (how many included elements
 * the page must show at least, default 0), NFE_PLAYWRIGHT (name of the
 * Playwright package).
 */
'use strict';

const fs = require('fs');
const path = require('path');
const { chromium } = require(process.env.NFE_PLAYWRIGHT || 'playwright');

const BASE = process.env.NFE_BASE || 'http://127.0.0.1:8000';
const PAGE_PATH = process.env.NFE_PATH || 'de/angebot';
const ADMIN = { user: process.env.NFE_ADMIN_USER || 'admin', password: process.env.NFE_ADMIN_PASSWORD || '' };
const EMPTY = Number(process.env.NFE_EMPTY_ELEMENT || 0);
const PAIRS = Number(process.env.NFE_PAIRS || 2);
const INCLUDED = Number(process.env.NFE_INCLUDED || 0);
const SHOTS = process.argv[2] || null;

if (SHOTS) {
  fs.mkdirSync(SHOTS, { recursive: true });
}

let passes = 0;
let failures = 0;
function check(label, ok, detail) {
  if (ok) passes++; else failures++;
  console.log((ok ? 'PASS ' : 'FAIL ') + label + (!ok && detail !== undefined ? '  -> ' + JSON.stringify(detail).slice(0, 600) : ''));
}

const ed = (page, sel) => page.locator('nfe-editor ' + sel);

async function shot(page, name) {
  if (SHOTS) {
    await page.screenshot({ path: path.join(SHOTS, name + '.png') });
  }
}

// GET or POST on the editor's interface, in the view, with the session of the browser.
async function call(page, url, body) {
  return page.evaluate(async ({ url, body }) => {
    const config = JSON.parse(document.getElementById('nfe-config').textContent);
    const headers = { Accept: 'application/json' };
    let token = null;

    if (body) {
      token = (await (await fetch(config.api + '/session', { credentials: 'include', headers })).json()).token;
      headers['Content-Type'] = 'application/json';
      headers['X-Request-Token'] = token;
    }

    const response = await fetch(config.api + url, { method: body ? 'POST' : 'GET', credentials: 'include', headers, body: body ? JSON.stringify(body) : undefined });

    return { status: response.status, data: await response.json().catch(() => null) };
  }, { url, body });
}

// The rows of a comparison, flat, with the group they belong to.
const rowsOf = (data) => data.groups.flatMap((group, g) => group.rows.map((row) => ({ ...row, group: g })));

// Opening markers of the elements in the page of the frame, in document order.
async function pageOrder(page) {
  const frame = await (await page.waitForSelector('iframe.nfe-page')).contentFrame();

  return frame.evaluate(() => {
    const ids = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_COMMENT);
    let node;

    while ((node = walker.nextNode())) {
      const match = /^nfe:ce:(\d+)$/.exec(node.data);

      if (match) {
        ids.push(Number(match[1]));
      }
    }

    return ids;
  });
}

async function openEditor(browser) {
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, locale: 'de-AT', reducedMotion: 'reduce' });
  const page = await ctx.newPage();

  page.on('dialog', (dialog) => dialog.accept());
  page.on('pageerror', (error) => check('no script error in the view', false, error.message));

  await page.goto(BASE + '/contao/login');
  await page.fill('#username', ADMIN.user);
  await page.fill('#password', ADMIN.password);
  await page.click('button[type=submit]');
  await page.waitForLoadState('networkidle');
  await ctx.addCookies([{ name: 'contao_frontend_editor', value: '1', url: BASE }]);

  // Records every step of the loading screen's bar from the first moment on.
  await ctx.addInitScript(() => {
    // The note on the quick guide shows once per browser; it would cover the view.
    try { localStorage.setItem('nfe:guide', '1'); } catch (e) { /* no storage */ }
    window.__bootSteps = [];
    document.addEventListener('DOMContentLoaded', () => {
      const bar = document.querySelector('#nfe-boot [role="progressbar"]');

      if (!bar) {
        return;
      }

      window.__bootSteps.push(Number(bar.getAttribute('aria-valuenow')));
      new MutationObserver(() => window.__bootSteps.push(Number(bar.getAttribute('aria-valuenow')))).observe(bar, { attributes: true, attributeFilter: ['aria-valuenow'] });
    });
  });

  const started = Date.now();
  const response = await page.goto(BASE + '/preview.php/' + PAGE_PATH, { waitUntil: 'commit' });
  const html = await response.text();

  check('loading screen: in the HTML of the view', html.includes('id="nfe-boot"') && html.includes('role="progressbar"'));
  await page.waitForSelector('#nfe-boot', { state: 'attached', timeout: 20000 }).catch(() => null);
  await page.waitForSelector('#nfe-boot', { state: 'detached', timeout: 60000 });

  const steps = await page.evaluate(() => window.__bootSteps);

  check('loading screen: bar moves forward only', steps.length > 1 && steps.every((value, i) => i === 0 || value >= steps[i - 1]), steps);
  check('loading screen: ends at 100', steps[steps.length - 1] === 100, steps);
  check('loading screen: gone once the structure is there', await page.evaluate(() => !!document.querySelector('nfe-editor')?.shadowRoot?.querySelector('.nfe-tree .nfe-row[data-id]')));
  console.log('     (editor ready after ' + (Date.now() - started) + ' ms)');

  return { ctx, page };
}

async function openLanguages(page, target) {
  if (!(await ed(page, '.nfe-cmp').count())) {
    await ed(page, '.nfe-views__item[data-view=languages]').click();
  }

  await ed(page, '.nfe-cmp').waitFor();

  const select = ed(page, '.nfe-lang-bar select').first();

  if (target && (await select.count()) && (await select.inputValue()) !== String(target)) {
    await select.selectOption(String(target));
  }

  await page.waitForFunction((target) => {
    const root = document.querySelector('nfe-editor')?.shadowRoot;
    const select = root?.querySelector('.nfe-lang-bar select');

    return root?.querySelector('.nfe-cmp [data-row]') && (!select || !target || select.value === String(target));
  }, target, { timeout: 30000 });
  await page.waitForTimeout(400);
}

// The rows of the view as drawn: element IDs of both columns per row.
function drawnRows(page) {
  return page.evaluate(() => [...document.querySelector('nfe-editor').shadowRoot.querySelectorAll('.nfe-cmp [data-row]')].map((row) => {
    const cards = [...row.children];

    return {
      key: row.dataset.row,
      left: Number(cards[0]?.dataset.element || 0),
      right: Number(cards[1]?.dataset.element || 0),
    };
  }));
}

// A button of a row (by its text), in the card of one side.
function rowButton(page, rowKey, side, text) {
  return ed(page, '.nfe-cmp [data-row="' + rowKey + '"] > :nth-child(' + (side === 'left' ? 1 : 2) + ') button').filter({ hasText: text });
}

async function checkComparison(page, config, own, target, texts) {
  const label = own.language + ' ↔ ' + target.language;
  let { status, data } = await call(page, '/languages/' + own.id + '/' + target.id);

  check(label + ': comparison loads', status === 200, status);

  if (status !== 200) {
    return;
  }

  check(label + ': open page on the left', data.left.id === own.id && data.right.id === target.id, { left: data.left.id, right: data.right.id });

  let rows = rowsOf(data);
  const mixed = rows.filter((row) => row.left && row.right && row.left.type !== row.right.type);

  check(label + ': linked elements are of the same type', mixed.length === 0, mixed.map((row) => [row.left.id, row.left.type, row.right.id, row.right.type]));

  for (const side of ['left', 'right']) {
    const ids = rows.filter((row) => row[side]).map((row) => row[side].id);

    check(label + ': no element twice on the ' + side, new Set(ids).size === ids.length);
  }

  // The order of the page: per group, the left elements stand in the order of their markers in the page.
  const order = await pageOrder(page);
  const disordered = data.groups.filter((group) => {
    const shown = group.rows.filter((row) => row.left && order.includes(row.left.id)).map((row) => order.indexOf(row.left.id));

    return shown.some((value, i) => i > 0 && value < shown[i - 1]);
  });

  check(label + ': left column in the order of the page', disordered.length === 0, disordered.map((group) => group.left?.title));

  await openLanguages(page, target.id);
  await shot(page, 'compare-' + own.language + '-' + target.language);

  const drawn = await drawnRows(page);
  const drawnLeft = drawn.map((row) => row.left).filter(Boolean);
  const dataLeft = rows.map((row) => row.left?.id).filter(Boolean);

  check(label + ': view shows every element of the open page', dataLeft.every((id) => drawnLeft.includes(id)), dataLeft.filter((id) => !drawnLeft.includes(id)));

  // Empty elements: marked and deletable.
  const empties = rows.filter((row) => (row.left?.empty) || (row.right?.empty));

  for (const row of empties) {
    const side = row.left?.empty ? 'left' : 'right';
    const card = ed(page, '.nfe-cmp .nfe-card[data-element="' + row[side].id + '"]').first();

    check(label + ': empty element ' + row[side].id + ' is marked', await card.locator('.nfe-chip--empty').count() === 1);
    check(label + ': empty element ' + row[side].id + ' has a delete button', await card.locator('button').filter({ hasText: texts.delete }).count() >= 1);
  }

  // Pictures: every image or gallery card with a picture shows it.
  const pictured = rows.flatMap((row) => ['left', 'right'].map((side) => row[side]).filter((element) => element?.preview?.images?.some((image) => image.src)));

  for (const element of pictured.slice(0, 6)) {
    const card = ed(page, '.nfe-cmp .nfe-card[data-element="' + element.id + '"]').first();
    const loaded = await card.locator('.nfe-preview img').first().evaluate((img) => (img.complete ? img.naturalWidth > 0 : new Promise((resolve) => { img.onload = () => resolve(true); img.onerror = () => resolve(false); }))).catch(() => false);

    check(label + ': ' + element.preview.kind + ' ' + element.id + ' shows its picture', loaded);
  }

  // Long cards: faded out, "Show more" opens them, "Show less" closes them again.
  const clipped = ed(page, '.nfe-cmp .nfe-card__body--clipped').first();

  if (await clipped.count()) {
    const more = clipped.locator('xpath=following-sibling::button[contains(@class,"nfe-card__more")]');
    const before = (await clipped.boundingBox()).height;

    await more.click();
    await page.waitForTimeout(200);

    const body = ed(page, '.nfe-cmp .nfe-card__body--open').first();
    const after = (await body.boundingBox()).height;

    check(label + ': "Show more" opens a long card', after > before, { before, after });
    await shot(page, 'card-open-' + own.language + '-' + target.language);
    await body.locator('xpath=following-sibling::button[contains(@class,"nfe-card__more")]').click();
    await page.waitForTimeout(200);
    check(label + ': "Show less" closes it again', await ed(page, '.nfe-cmp .nfe-card__body--clipped').count() > 0);
  } else {
    console.log('     (no card higher than its box in ' + label + ')');
  }

  // Two elements of different types cannot be linked.
  const free = rows.find((row) => row.left && !row.right);
  const foreign = rows.find((row) => row.right && free && row.right.type !== free.left.type);

  if (free && foreign) {
    const result = await call(page, '/link', { a: free.left.id, b: foreign.right.id });

    check(label + ': linking a ' + free.left.type + ' with a ' + foreign.right.type + ' is refused', result.status === 409 && /NFE409-type/.test(result.data?.errorCode || ''), result);
  } else {
    const linked = rows.find((row) => row.left && row.right);
    const other = rows.find((row) => row.right && linked && row.right.type !== linked.left.type);

    if (linked && other) {
      const result = await call(page, '/link', { a: linked.left.id, b: other.right.id });

      check(label + ': linking a ' + linked.left.type + ' with a ' + other.right.type + ' is refused', result.status === 409, result);
    }
  }

  // Remove links and assign again, through the view.
  const linkedRows = rows.filter((row) => row.left && row.right && row.link && row[row.into].canUpdate);
  const restore = [];

  for (const row of linkedRows.slice(0, PAIRS)) {
    const pair = { left: row.left.id, right: row.right.id, type: row.left.type };
    const drawnRow = (await drawnRows(page)).find((entry) => entry.left === pair.left);
    const unlink = rowButton(page, drawnRow.key, 'right', texts.unlink);

    check(label + ': linked pair ' + pair.left + '/' + pair.right + ' has "' + texts.unlink + '"', await unlink.count() === 1);

    if (!(await unlink.count())) {
      continue;
    }

    restore.push(pair);
    await unlink.scrollIntoViewIfNeeded();
    await unlink.click();
    await page.waitForFunction(({ left, right }) => {
      const rows = [...document.querySelector('nfe-editor').shadowRoot.querySelectorAll('.nfe-cmp [data-row]')];

      return rows.some((row) => row.children[0]?.dataset.element === String(left) && !row.children[1]?.dataset.element)
        && rows.some((row) => row.children[1]?.dataset.element === String(right) && !row.children[0]?.dataset.element);
    }, pair, { timeout: 20000 }).then(() => check(label + ': after "' + texts.unlink + '" both stand on their own', true))
      .catch(() => check(label + ': after "' + texts.unlink + '" both stand on their own', false, pair));
    await shot(page, 'unlinked-' + pair.left);

    // Nothing links them back by itself: a fresh comparison still has them apart.
    ({ data } = await call(page, '/languages/' + own.id + '/' + target.id));
    rows = rowsOf(data);
    check(label + ': the link stays removed after loading again', !rows.some((entry) => entry.left?.id === pair.left && entry.right));

    // "Assign element" on the left element: only free elements of the same type.
    const missingRow = (await drawnRows(page)).find((entry) => entry.left === pair.left);
    const assign = rowButton(page, missingRow.key, 'right', texts.assign);

    check(label + ': the element without counterpart offers "' + texts.assign + '"', await assign.count() === 1);

    if (!(await assign.count())) {
      continue;
    }

    await assign.click();

    const dialog = ed(page, '.nfe-dialog');

    await dialog.waitFor();

    const choices = await dialog.locator('.nfe-choice').evaluateAll((labels) => labels.map((label) => ({
      type: label.querySelector('.nfe-card__type')?.textContent,
    })));
    const ownType = rows.find((entry) => entry.left?.id === pair.left).left.typeLabel;
    const freeRight = rows.filter((entry) => entry.right && !entry.left && entry.right.type === pair.type).map((entry) => entry.right.id);

    check(label + ': every choice is of the type "' + ownType + '"', choices.length > 0 && choices.every((choice) => choice.type === ownType), choices);
    check(label + ': the choices are exactly the free elements of that type', choices.length === freeRight.length, { choices: choices.length, free: freeRight });
    await shot(page, 'assign-' + pair.left);

    // The element that was linked before is chosen.
    const index = await page.evaluate(({ right }) => {
      const root = document.querySelector('nfe-editor').shadowRoot;

      return [...root.querySelectorAll('.nfe-cmp [data-row]')].filter((row) => row.children[1]?.dataset.element && !row.children[0]?.dataset.element).map((row) => Number(row.children[1].dataset.element));
    }, pair);
    const position = index.filter((id) => freeRight.includes(id)).indexOf(pair.right);

    await dialog.locator('.nfe-choice input').nth(Math.max(position, 0)).check();
    await dialog.locator('button').filter({ hasText: texts.assign_confirm }).click();
    await page.waitForFunction(({ left, right }) => [...document.querySelector('nfe-editor').shadowRoot.querySelectorAll('.nfe-cmp [data-row]')]
      .some((row) => row.children[0]?.dataset.element === String(left) && row.children[1]?.dataset.element === String(right)), pair, { timeout: 20000 })
      .then(() => { check(label + ': assigned again, side by side', true); restore.pop(); })
      .catch(() => check(label + ': assigned again, side by side', false, pair));
  }

  // Whatever could not be linked again through the view.
  for (const pair of restore) {
    const result = await call(page, '/link', { a: pair.left, b: pair.right });

    check(label + ': restored link ' + pair.left + '/' + pair.right, result.status === 200, result);
  }

  await checkAcrossArticles(page, label, own, target);

  // The empty element of the installation (NFE_EMPTY_ELEMENT): deleted in the view.
  if (EMPTY && rows.some((row) => row.left?.id === EMPTY || row.right?.id === EMPTY)) {
    const card = ed(page, '.nfe-cmp .nfe-card[data-element="' + EMPTY + '"]').first();

    await card.scrollIntoViewIfNeeded();
    await shot(page, 'empty-' + EMPTY);
    await card.locator('button').filter({ hasText: texts.delete }).first().click();
    await page.waitForFunction((id) => !document.querySelector('nfe-editor').shadowRoot.querySelector('.nfe-cmp .nfe-card[data-element="' + id + '"]'), EMPTY, { timeout: 30000 })
      .then(() => check(label + ': empty element ' + EMPTY + ' deleted in the view', true))
      .catch(() => check(label + ': empty element ' + EMPTY + ' deleted in the view', false));
  }
}

// An assignment across articles: an element of a later article of the open page, linked to an element of the same type
// in an earlier article of the other language, stands next to it after loading again (and that element is not listed
// as unlinked in its own article first). The links of both are put back afterwards.
async function checkAcrossArticles(page, label, own, target) {
  const load = async () => (await call(page, '/languages/' + own.id + '/' + target.id)).data;
  const data = await load();
  const groups = data.groups.filter((group) => group.kind === 'article');
  const own_ = (row, side) => row[side] && !row.included && row.depth === 0;
  let pick = null;

  for (let j = 0; j < groups.length && !pick; j++) {
    for (const early of groups[j].rows.filter((row) => own_(row, 'right'))) {
      for (let i = j + 1; i < groups.length && !pick; i++) {
        const late = groups[i].rows.find((row) => own_(row, 'left') && row.left.type === early.right.type && row !== early
          && row[row.into]?.canUpdate !== false && early[early.into]?.canUpdate !== false);

        if (late) {
          pick = { early, late };
        }
      }

      if (pick) {
        break;
      }
    }
  }

  if (!pick) {
    console.log('     (no two articles with elements of the same type in ' + label + ')');

    return;
  }

  const { early, late } = pick;
  const before = [early, late].filter((row) => row.left && row.right && row.link).map((row) => ({ link: row.link, left: row.left.id, right: row.right.id }));

  for (const pair of before) {
    await call(page, '/link/' + pair.link + '/delete', {});
  }

  const linked = await call(page, '/link', { a: late.left.id, b: early.right.id });

  check(label + ': link across articles ' + late.left.id + '/' + early.right.id, linked.status === 200, linked);

  const rows = rowsOf(await load());
  const beside = rows.find((row) => row.left?.id === late.left.id);
  const alone = rows.filter((row) => row.right?.id === early.right.id && !row.left);

  check(label + ': linked across articles, side by side after loading again', beside?.right?.id === early.right.id && alone.length === 0,
    { left: late.left.id, right: beside?.right?.id ?? null, aloneRows: alone.length });

  // Back as it was (the link by the ID it was created with, also where the view did not show it).
  if (linked.data?.id) {
    await call(page, '/link/' + linked.data.id + '/delete', {});
  }

  for (const pair of before) {
    const result = await call(page, '/link', { a: pair.left, b: pair.right });

    check(label + ': restored link ' + pair.left + '/' + pair.right, result.status === 200, result);
  }
}

// Elements the page shows from other pages: the marked ones that are neither its own nor in a post, with their host
// (the innermost own element around them; 0: none).
async function includedOnPage(page, own) {
  const frame = await (await page.waitForSelector('iframe.nfe-page')).contentFrame();

  return frame.evaluate((own) => {
    const open = [];
    const found = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_COMMENT);
    let node;

    while ((node = walker.nextNode())) {
      const start = /^nfe:ce:(\d+)$/.exec(node.data);
      const end = /^\/nfe:ce:(\d+)$/.exec(node.data);

      if (start) {
        const id = Number(start[1]);
        const hosts = open.filter((entry) => own.includes(entry));

        if (!own.includes(id)) {
          found.push({ id, host: hosts.length ? hosts[hosts.length - 1] : 0 });
        }

        open.push(id);
      } else if (end) {
        open.splice(open.lastIndexOf(Number(end[1])), 1);
      }
    }

    return found;
  }, own);
}

async function checkIncluded(page, own, versions, texts) {
  const structure = (await call(page, '/page/' + own.id)).data;
  const ownIds = [...structure.articles, ...(structure.nested || [])].flatMap((group) => group.elements.map((element) => element.id));
  const marked = await includedOnPage(page, ownIds);
  const query = marked.map((entry) => entry.id + '.' + entry.host).join(',');
  const result = marked.length ? await call(page, '/page/' + own.id + '/included?ids=' + query) : { status: 200, data: { groups: [] } };
  const groups = (result.data?.groups || []).filter((group) => group.kind === 'included');
  const included = groups.flatMap((group) => group.elements.map((element) => ({ ...element, host: group.parentId || 0 })));

  check('included: the page shows at least ' + INCLUDED + ' included element(s)', result.status === 200 && included.length >= INCLUDED, { status: result.status, found: included.length });

  if (!included.length) {
    return;
  }

  check('included: none of them is an element of the page itself', included.every((element) => !ownIds.includes(element.id)));
  check('included: each names the page it is stored on', included.every((element) => element.included?.pageId > 0 && element.included.pageId !== own.id && element.included.page));
  check('included: copying, moving and deleting are off', included.every((element) => !element.canCopy && !element.canMove && !element.canDelete && !element.canToggle));

  // Elements inside an included element (an accordion, an element group) are stored with it: the same holds for them,
  // and nothing is inserted there.
  const inside = (result.data?.groups || []).filter((group) => group.kind === 'nested');

  check('included: elements inside them are fixed as well (' + inside.length + ' group(s))', inside.every((group) => !group.canCreate && group.elements.every((element) => element.included?.pageId > 0 && !element.canCopy && !element.canMove && !element.canDelete && !element.canToggle)));

  // The structure: a group after the host's.
  const tree = await page.evaluate(() => [...document.querySelector('nfe-editor').shadowRoot.querySelectorAll('.nfe-tree .nfe-row[data-id]')].map((row) => Number(row.dataset.id)));

  check('included: listed in the structure', included.every((element) => tree.includes(element.id)), included.map((element) => element.id).filter((id) => !tree.includes(id)));
  check('included: listed after their host', included.every((element) => !element.host || tree.indexOf(element.host) < tree.indexOf(element.id)));

  // On the page: selected from the structure, the frame and tab show; the menu says where to copy or move it.
  // One that an element of the page shows (one of the layout may be hidden, a popup for example).
  const first = included.find((element) => element.host) || included[0];

  // The frame and the tab are drawn in the page.
  const inPage = await (await page.waitForSelector('iframe.nfe-page')).contentFrame();

  await ed(page, '.nfe-tree .nfe-row[data-id="' + first.id + '"]').click();
  await page.waitForTimeout(500);
  check('included: selected on the page (frame and tab)', await inPage.locator('.nfe-frame:not(.nfe-frame--hover)').isVisible() && await inPage.locator('.nfe-type').isVisible());
  await shot(page, 'included-selected');
  await inPage.locator('.nfe-type').click();

  const copy = ed(page, '.nfe-menu [data-action="copy"]');

  await copy.waitFor({ timeout: 5000 }).catch(() => {});
  check('included: "' + texts.duplicate + '" is off with the page it is stored on', await copy.getAttribute('aria-disabled') === 'true'
    && (await copy.locator('.nfe-menu__note').textContent()).includes(first.included.page));
  await page.keyboard.press('Escape');

  // The language view: under the host, marked, linked with the version on the other language's page.
  for (const target of versions.filter((version) => version.id !== own.id)) {
    const label = 'included ' + own.language + ' ↔ ' + target.language;
    const compared = await call(page, '/languages/' + own.id + '/' + target.id + '?included=' + encodeURIComponent(included.map((element) => element.id + '.' + element.host).join(',')));
    const rows = compared.status === 200 ? rowsOf(compared.data) : [];
    const shown = rows.filter((row) => row.included);

    check(label + ': comparison loads', compared.status === 200, compared.status);
    check(label + ': every included element has its row', included.every((element) => shown.some((row) => row.left?.id === element.id)), shown.map((row) => row.left?.id));
    check(label + ': rows marked with the page they are stored on', shown.every((row) => row.included?.pageId > 0 && row.pages?.left > 0));
    check(label + ': no "adopt", no "assign" from or to an included element', shown.every((row) => !row.adopt));
    check(label + ': each under its host', shown.every((row) => {
      const element = included.find((entry) => entry.id === row.left?.id);
      const host = element?.host ? rows.findIndex((entry) => entry.left?.id === element.host) : -1;

      return !element?.host || (host !== -1 && host < rows.indexOf(row) && row.depth > rows[host].depth);
    }));

    const linked = shown.filter((row) => row.right);

    check(label + ': counterparts found (linked by the view)', linked.length === shown.length, shown.filter((row) => !row.right).map((row) => row.left.id));
    check(label + ': counterparts stored on the other language\'s version of their page', linked.every((row) => row.pages.right > 0 && row.pages.right !== row.pages.left && row.pages.right !== target.id));

    if (linked.length) {
      const row = linked[0];
      const into = row.into || 'right';
      const from = into === 'left' ? 'right' : 'left';
      const byOwnPages = await call(page, '/translation/' + row.hub + '?page=' + row.pages[into] + '&source=' + row.pages[from]);
      const byCompared = await call(page, '/translation/' + row.hub + '?page=' + (into === 'left' ? own.id : target.id) + '&source=' + (into === 'left' ? target.id : own.id));

      check(label + ': translation window opens with the element\'s own pages', byOwnPages.status === 200, byOwnPages.status);
      check(label + ': and not with the pages compared', byCompared.status >= 400, byCompared.status);
    }

    await openLanguages(page, target.id);

    const chips = await ed(page, '.nfe-cmp .nfe-chip').filter({ hasText: texts.included_chip }).count();

    check(label + ': cards marked "' + texts.included_chip + '"', chips >= shown.length, chips);
    await shot(page, 'included-' + own.language + '-' + target.language);
  }
}

// Without a translation service: "Translate whole page" is no main action, a click opens a dialog that says what is
// missing and, for a user who may open that page of the back end, leads there in a new tab; Esc closes it.
async function checkTranslationMissing(page, pageId, target, texts) {
  const label = 'no translation service';
  const editions = (await call(page, '/page/' + pageId)).data?.editions || {};

  if (!editions.translate || editions.translateReady) {
    console.log('     (' + label + ': not checked, ' + (editions.translate ? 'a service is set up' : 'no permission to translate') + ')');

    return;
  }

  const setup = editions.translateSetup || {};

  check(label + ': the editor knows what is missing', ['access', 'settings'].includes(setup.step), setup);

  await openLanguages(page, target.id);
  const translate = ed(page, '[data-action="lang-translate-page"]');

  check(label + ': "' + texts.translate_page + '" is shown', await translate.count() === 1);
  check(label + ': it is no main action', !(await translate.evaluate((node) => node.classList.contains('nfe-button--primary'))));

  const clickTranslate = () => translate.evaluate((node) => node.click());

  await clickTranslate();
  const dialog = ed(page, '.nfe-dialog');

  await dialog.waitFor({ timeout: 15000 });
  check(label + ': a click opens the dialog "' + texts.tr_missing_title + '"', (await dialog.locator('.nfe-dialog__title').textContent()) === texts.tr_missing_title);
  check(label + ': it says what is missing', (await dialog.locator('.nfe-dialog__text').textContent()) === texts[setup.url ? 'tr_missing_' + setup.step : 'tr_missing_admin']);
  check(label + ': the focus is in the dialog', await page.evaluate(() => !!document.querySelector('nfe-editor').shadowRoot.activeElement?.closest('.nfe-dialog')));
  check(label + ': nothing is translated', await ed(page, '.nfe-cmp--busy, .nfe-card--busy').count() === 0);

  if (setup.url) {
    const open = dialog.locator('button.nfe-button--primary');

    check(label + ': the main button is "' + texts['tr_missing_open_' + setup.step] + '"', (await open.textContent()).trim() === texts['tr_missing_open_' + setup.step]);

    const [tab] = await Promise.all([page.context().waitForEvent('page'), open.click()]);
    const module = setup.step === 'access' ? 'neo_access' : 'neo_frontendeditor_settings';

    await tab.waitForLoadState('domcontentloaded');
    check(label + ': it opens "' + module + '" in a new tab', tab.url().includes('do=' + module), tab.url());
    await tab.close();
    check(label + ': the dialog closes', await ed(page, '.nfe-dialog').count() === 0);
    await clickTranslate();
    await dialog.waitFor({ timeout: 15000 });
  }

  await page.keyboard.press('Escape');
  check(label + ': Esc closes the dialog', await ed(page, '.nfe-dialog').count() === 0);
  await shot(page, 'translation-missing');
}

// The "?" in the head of the view: the quick guide leads on to the documentation on the web (not in the installed
// package), at the page of the view, in a new tab.
async function checkDocsLink(page, pageId, target, texts) {
  const label = 'documentation';
  const config = await page.evaluate(() => JSON.parse(document.getElementById('nfe-config').textContent));

  check(label + ': the editor has its address', /^https:\/\/.+\/docs\/(de|en)$/.test(config.docs || ''), config.docs);
  await openLanguages(page, target.id);
  await page.evaluate(() => { window.__opened = []; window.open = (url) => { window.__opened.push(url); return null; }; });
  await ed(page, '.nfe-panel__head').getByRole('button', { name: texts.guide, exact: true }).click();
  const dialog = ed(page, '.nfe-dialog');

  await dialog.waitFor();
  check(label + ': the quick guide says where the documentation opens', (await dialog.locator('.nfe-guide__docs').textContent()) === texts.guide_docs_note);
  await dialog.locator('button').filter({ hasText: texts.guide_docs }).click();
  const opened = await page.evaluate(() => window.__opened);
  const file = (opened[0] || '').replace(/^.*\/docs\//, '');

  check(label + ': "' + texts.guide_docs + '" opens the page of the view Languages', opened.length === 1 && opened[0].startsWith(config.docs + '/usage/') && file.endsWith('/usage/languages.md'), opened);
  check(label + ': the page exists in docs/', !!file && fs.existsSync(path.join(__dirname, '..', '..', 'docs', file)), file);
  check(label + ': the dialog closes', await ed(page, '.nfe-dialog').count() === 0);
}

(async () => {
  const browser = await chromium.launch();
  const { page } = await openEditor(browser);
  const config = await page.evaluate(() => JSON.parse(document.getElementById('nfe-config').textContent));
  const texts = config.texts;
  const pageId = await page.evaluate(() => {
    const frame = document.querySelector('nfe-editor').shadowRoot.querySelector('iframe.nfe-page');

    return JSON.parse(frame.contentDocument.getElementById('nfe-page').textContent).page;
  });
  const versions = (await call(page, '/languages/' + pageId)).data?.versions || [];
  const own = versions.find((version) => version.id === pageId);

  check('the page has language versions', !!own && versions.length > 1, versions);

  for (const target of versions.filter((version) => version.id !== pageId)) {
    await checkComparison(page, config, own, target, texts);
  }

  await checkTranslationMissing(page, pageId, versions.find((version) => version.id !== pageId), texts);
  await checkDocsLink(page, pageId, versions.find((version) => version.id !== pageId), texts);

  // From the structure again: the view links elements by itself, the structure is loaded when it closes.
  if (await ed(page, '.nfe-cmp').count()) {
    await ed(page, '.nfe-panel__head button').first().click();
    await ed(page, '.nfe-tree .nfe-row[data-id]').first().waitFor();
  }

  await checkIncluded(page, own, versions, texts);

  await browser.close();
  console.log('\n' + passes + ' passed, ' + failures + ' failed');
  process.exit(failures ? 1 : 0);
})().catch((error) => {
  console.error(error);
  process.exit(2);
});
