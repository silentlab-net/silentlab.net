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

test('Releases shows a dated discography and preserves individual release links', () => {
  const root = path.join(__dirname, '..', '..');
  const render = (file, request, query) => {
    const script = '$_SERVER["REQUEST_URI"] = $argv[2]; $_GET = json_decode($argv[3], true); require $argv[1]; echo "<!-- status:" . (http_response_code() ?: 200) . " -->";';
    return execFileSync('php', ['-r', script, path.join(root, file), request, JSON.stringify(query)], { encoding: 'utf8' });
  };
  const catalog = render('releases.php', '/releases', {});
  const entries = [...catalog.matchAll(/<article class="discography-entry">([\s\S]*?)<\/article>/g)].map(match => match[1]);
  assert.deepEqual(entries.map(entry => entry.match(/<time datetime="([^"]+)"/)[1]), [
    '2022-10-12', '2021-12-20', '2021-10-03', '2016-12-01'
  ]);
  assert.deepEqual(entries.map(entry => [...entry.matchAll(/<li>/g)].length), [1, 1, 1, 5]);
  assert.deepEqual(entries.map(entry => entry.match(/class="discography-art" href="([^"]+)"/)[1]), [
    '/release?a=the_day_we_spent_in_spain_mc_peko_remix',
    '/release?a=lonesome_town_mc_peko_remix',
    '/release?a=lonesome_town', '/release?a=sundays'
  ]);
  assert.match(entries[3], /Label: <a href="https:\/\/fuzzpop\.no">Fuzz Pop<\/a> · FP-004-CD/);
  assert.match(entries[3], /<li>Hey, Hey, Goodbye<\/li>[\s\S]*<li>The Day We Spent In Spain<\/li>/);
  assert.match(entries[3], /https:\/\/open\.spotify\.com\/album\/2YcW2MMKnbXzpXDcYB1kzg/);
  const detail = render('release.php', '/release?a=sundays', { a: 'sundays' });
  assert.match(detail, /<h1>Sundays<\/h1>/);
  assert.match(detail, /<meta property="og:image" content="https:\/\/silentlab\.net\/photos_disco\/sundays\.png">/);
  assert.match(detail, /<li>Twice As Old<\/li>/);
  assert.match(detail, /<a href="\/releases">All releases<\/a>/);
  assert.match(detail, /<!-- status:200 -->/);
  assert.match(render('release.php', '/release?a=missing', { a: 'missing' }), /<!-- status:404 -->/);
  assert.match(render('release.php', '/release?a[]=sundays', { a: ['sundays'] }), /<!-- status:404 -->/);
});
