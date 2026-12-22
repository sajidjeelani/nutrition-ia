import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {markFormPending} from '../../resources/js/access.js';
import {togglePasswordVisibility} from '../../resources/js/login.js';

test('patient forms use native validated CSRF submissions with duplicate-save protection',()=>{
 for(const name of ['login','activate','progress','access-panel']){
  const view=readFileSync(`resources/views/portal/${name}.blade.php`,'utf8');
  assert.match(view,/@csrf/);assert.match(view,/data-access-form/);assert.match(view,/data-access-submit/);
 }
 const button={disabled:false};const f={dataset:{},checkValidity:()=>true,setAttribute(){},querySelectorAll:()=>[button]};
 assert.equal(markFormPending(f),true);assert.equal(markFormPending(f),false);assert.equal(button.disabled,true);
});
test('patient password visibility preserves the entered password and updates its accessible state',()=>{
 const input={type:'password',value:'fictional-private'};const attrs={};const button={dataset:{show:'Show',hide:'Hide',showLabel:'Show password',hideLabel:'Hide password'},setAttribute(k,v){attrs[k]=v;}};
 togglePasswordVisibility(input,button);assert.equal(input.type,'text');assert.equal(button.textContent,'Hide');assert.equal(attrs['aria-pressed'],'true');
 togglePasswordVisibility(input,button);assert.equal(input.type,'password');assert.equal(input.value,'fictional-private');assert.equal(attrs['aria-pressed'],'false');
});
test('activation requires confirmed strong password and check-ins cannot submit patient ownership',()=>{
 const activation=readFileSync('resources/views/portal/activate.blade.php','utf8');assert.match(activation,/password_confirmation/);assert.match(activation,/minlength="12"/);
 const checkins=readFileSync('resources/views/portal/progress.blade.php','utf8');assert.doesNotMatch(checkins,/name="patient_id"|name="practice_id"/);assert.match(checkins,/patient.checkins.save/);assert.match(checkins,/portal.explicit_save/);
});
test('patient navigation is separate from staff and browser storage or automatic retries are absent',()=>{
 const layout=readFileSync('resources/views/portal/layout.blade.php','utf8');assert.match(layout,/patient.logout/);assert.match(layout,/method="post"/);assert.match(layout,/account.show/);assert.doesNotMatch(layout,/nutritionist-sidebar|clinical\./);
 for(const file of ['resources/js/access.js','resources/views/portal/progress.blade.php','resources/views/portal/login.blade.php'])assert.doesNotMatch(readFileSync(file,'utf8'),/localStorage|sessionStorage|indexedDB|setTimeout|setInterval/);
});
