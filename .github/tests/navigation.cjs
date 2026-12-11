const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const path = require('node:path');
const test = require('node:test');

test('TOC marks the current page and its detail section', () => {
  for (const [request, expected] of [['/', '/'], ['/event?id=1', '/events'], ['/release?id=1', '/releases'], ['/updates', '/updates'], ['/missing', null]]) {
    const html = execFileSync('php', ['-r', '$_SERVER["REQUEST_URI"] = $argv[2]; require $argv[1];',
      path.join(__dirname, '..', '..', 'burger.php'), request], { encoding: 'utf8' });
    const selected = [...html.matchAll(/<a href="([^"]+)" aria-current="page"/g)].map(match => match[1]);
    assert.deepEqual(selected, expected === null ? [] : [expected], request);
  }
});

test('Releases cycles views, preserves filters and keeps individual release navigation', () => {
  const root = path.join(__dirname, '..', '..');
  const render = (file, request, query) => {
    const script = '$_SERVER["REQUEST_URI"] = $argv[2]; $_GET = json_decode($argv[3], true); register_shutdown_function(static fn() => print("<!-- status:" . (http_response_code() ?: 200) . " -->")); require $argv[1];';
    return execFileSync('php', ['-r', script, path.join(root, file), request, JSON.stringify(query)], { encoding: 'utf8' });
  };
  const catalog = render('releases.php', '/releases', {});
  assert.match(catalog, /aria-label="View: Grid[.] Switch to List"/);
  assert.match(catalog, /value="all" checked/);
  assert.match(catalog, /class="release-count content-frame">4 releases<\/p>/);
  assert.deepEqual([...catalog.matchAll(/class="release-cover" href="([^"]+)"/g)].map(match => match[1]), [
    '/release?a=the_day_we_spent_in_spain_mc_peko_remix',
    '/release?a=lonesome_town_mc_peko_remix',
    '/release?a=lonesome_town', '/release?a=sundays'
  ]);
  assert.doesNotMatch(catalog, /class="release-metadata"/);
  const physical = render('releases.php', '/releases?view=list&type=physical', { view: 'list', type: 'physical' });
  assert.match(physical, /aria-label="View: List[.] Switch to Table"/);
  assert.match(physical, /\/releases\?view=table&amp;type=physical/);
  assert.match(physical, /value="physical" checked/);
  assert.match(physical, /class="release-count content-frame">1 release<\/p>/);
  assert.match(physical, /class="release-grid release-list"/);
  assert.match(physical, /#view_list"/);
  assert.match(physical, /FP-004-CD/);
  assert.doesNotMatch(physical, /lonesome_town/);
  const table = render('releases.php', '/releases?view=table&type=physical', { view: 'table', type: 'physical' });
  assert.match(table, /aria-label="View: Table[.] Switch to Grid"/);
  assert.match(table, /\/releases\?type=physical/);
  assert.match(table, /class="release-table sortable resizable-columns"/);
  assert.match(table, /<time datetime="2016-12-01">01-12-2016<\/time>/);
  assert.match(table, /data-sort-value="1032">17:12/);
  assert.match(table, /sort_table\.js/);
  assert.doesNotMatch(table, /lonesome_town/);
  const oldView = render('releases.php', '/releases?view=details', { view: 'details' });
  assert.match(oldView, /Invalid releases view\..*<!-- status:400 -->/);
  assert.doesNotMatch(oldView, /class="release-view"/);
  const digital = render('releases.php', '/releases?type=digital', { type: 'digital' });
  assert.match(digital, /class="release-count content-frame">3 releases<\/p>/);
  assert.doesNotMatch(digital, /release\?a=sundays/);
  const detail = render('release.php', '/release?a=sundays', { a: 'sundays' });
  assert.match(detail, /<h1>Sundays<\/h1>/);
  assert.match(detail, /<meta property="og:image" content="https:\/\/silentlab\.net\/photos_disco\/sundays\.png">/);
  assert.match(detail, /<li>Twice As Old 2:34<\/li>/);
  assert.match(detail, /<a href="\/release\?a=lonesome_town" aria-label="Previous release"/);
  assert.match(detail, /<a href="\/release\?a=the_day_we_spent_in_spain_mc_peko_remix" aria-label="Next release"/);
  assert.match(detail, /https:\/\/open\.spotify\.com\/album\/2YcW2MMKnbXzpXDcYB1kzg/);
  assert.match(detail, /<!-- status:200 -->/);
  assert.match(render('release.php', '/release?a=missing', { a: 'missing' }), /<!-- status:404 -->/);
  assert.match(render('releases.php', '/releases?type[]=physical', { type: ['physical'] }), /<!-- status:400 -->/);
});
