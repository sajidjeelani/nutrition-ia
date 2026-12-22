import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const css=readFileSync('resources/css/app.css','utf8');
test('one shared gutter token drives header spacing on narrow viewports',()=>{
  assert.match(css,/--shell-gutter:\s*clamp\(1rem,\s*4vw,\s*1\.5rem\)/);
  assert.match(css,/@media \(max-width: 1399\.98px\) \{ \.navbar\.container \{ padding-inline: var\(--shell-gutter\); \} \}/);
  assert.match(css,/\.workspace-topbar \{[^}]*padding-inline: var\(--shell-gutter\)/);
});
test('marketing, patient and kit headers rely on the shared navbar container rule',()=>{
  for(const file of ['partials/marketing/header','layouts/patient','components/ui/navbar']){
    assert.match(readFileSync(`resources/views/${file}.blade.php`,'utf8'),/['"\s]navbar['"\s].*container/);
  }
  assert.doesNotMatch(readFileSync('resources/css/marketing.css','utf8'),/\.marketing-nav\s*\{[^}]*padding-inline/);
});
test('team invitation views never flash or persist the development link',()=>{
  const team=readFileSync('resources/views/access/team.blade.php','utf8');
  assert.match(team,/@isset\(\$invitationUrl\)/);assert.match(team,/team\.dev_title/);
  assert.doesNotMatch(readFileSync('resources/js/access.js','utf8'),/localStorage|sessionStorage/);
  for(const view of ['access/team','access/activate']){const v=readFileSync(`resources/views/${view}.blade.php`,'utf8');assert.match(v,/@csrf/);assert.match(v,/data-access-form/);}
});
