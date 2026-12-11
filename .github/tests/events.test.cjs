const assert = require('node:assert/strict');
const test = require('node:test');

const origin = 'http://localhost:8007';

async function get(path) {
  const response = await fetch(origin + path);
  assert.equal(response.status, 200, path);
  return response.text();
}

test('Event pages render consecutively numbered songs without extra labels', async () => {
  const page = await get('/event?a=12-01-2018_01');
  assert.match(page, /<h2>Setlist<\/h2>/);
  assert.match(page, /1\. Twice As Old\n2\. Lonesome Town\n3\. Blister In The Sun/);
  assert.doesNotMatch(page, /Known songs:|Encores:/);
});

test('Events without a known setlist do not show one', async () => {
  const page = await get('/event?a=27-07-2018_01');
  assert.doesNotMatch(page, /<h2>Setlist<\/h2>/);
});

test('Added events appear in both views and use a poster placeholder', async () => {
  for (const id of ['05-05-2018_01', '27-02-2019_01']) {
    const page = await get(`/event?a=${id}`);
    assert.match(page, /class="event-poster-placeholder"/);
    assert.match(page, /<h2>Setlist<\/h2>/);
  }
  for (const route of ['/events', '/events?view=details']) {
    const page = await get(route);
    for (const id of ['05-05-2018_01', '27-02-2019_01']) {
      assert.ok(page.includes(`/event?a=${id}`), `${route}: ${id}`);
    }
    assert.equal((page.match(/class="event-poster-placeholder"/g) || []).length, 2);
  }
});

test('Events cycles Grid, Details and Table without losing the period filter', async () => {
  const grid = await get('/events?period=previous');
  assert.match(grid, /class="live-grid"/);
  assert.match(grid, /href="\/events\?view=details&amp;period=previous" aria-label="View: Grid\. Switch to Details"/);
  const details = await get('/events?view=details&period=previous');
  assert.match(details, /class="live-details"/);
  assert.match(details, /href="\/events\?view=table&amp;period=previous" aria-label="View: Details\. Switch to Table"/);
  const table = await get('/events?view=table&period=previous');
  assert.match(table, /href="\/events\?period=previous" aria-label="View: Table\. Switch to Grid"/);
  assert.match(table, /name="period" value="previous" checked/);
  assert.match(table, /id="events-table"/);
  assert.match(table, /data-sort-type="date-dmy"/);
  assert.match(table, /27-02-2019/);
  assert.match(table, /12-01-2018/);
  assert.doesNotMatch(grid, /name="year"/);
  const upcoming = await get('/events?period=upcoming');
  assert.doesNotMatch(upcoming, /27-02-2019/);
  assert.equal((table.match(/<time datetime=/g) || []).length, 8);
  const unfiltered = await get('/events?view=table');
  assert.equal((unfiltered.match(/<time datetime=/g) || []).length, 8);
});

test('Event pages retain Previous and Next and link back to Grid', async () => {
  const page = await get('/event?a=27-02-2019_01');
  assert.match(page, /href="\/events" aria-label="Back to Grid view"/);
  assert.match(page, /href="\/event\?a=27-07-2018_01" aria-label="Previous event"/);
  assert.match(page, /href="\/event\?a=01-06-2019_01" aria-label="Next event"/);
});
