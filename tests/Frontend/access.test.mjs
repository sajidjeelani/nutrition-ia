import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {markFormPending} from '../../resources/js/access.js';
function form(valid=true){const button={disabled:false};return {dataset:{},button,checkValidity:()=>valid,setAttribute(name,value){this[name]=value;},querySelectorAll:()=>[button]};}
test('invalid login/account/team forms remain editable without entering pending state',()=>{const f=form(false);assert.equal(markFormPending(f),false);assert.equal(f.button.disabled,false);assert.equal(f.dataset.pending,undefined);});
test('valid native mutation disables resubmission and advertises pending state',()=>{const f=form();assert.equal(markFormPending(f),true);assert.equal(f.button.disabled,true);assert.equal(f['aria-busy'],'true');assert.equal(markFormPending(f),false);});
test('native transport does not intercept or retry validation/network failures',()=>{const js=readFileSync('resources/js/access.js','utf8');assert.doesNotMatch(js,/fetch\(|ajax\(|setInterval|setTimeout/);assert.match(js,/pageshow/);assert.match(js,/button.disabled=false/);});
test('account, practice selection, team, login and logout submit CSRF protected native forms',()=>{for(const file of ['access/account-forms','access/choose','access/team','access/practice','pages/login']){const view=readFileSync(`resources/views/${file}.blade.php`,'utf8');assert.match(view,/@csrf/);assert.match(view,/data-access-form/);}const layout=readFileSync('resources/views/layouts/nutritionist.blade.php','utf8');assert.match(layout,/method="post" action=".*auth.logout/);assert.match(readFileSync('resources/views/partials/access-navigation.blade.php','utf8'),/@can\('clinical'\)/);});
