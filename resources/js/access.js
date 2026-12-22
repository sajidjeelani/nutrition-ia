import {togglePasswordVisibility} from './login.js';
export function markFormPending(form){if(!form.checkValidity())return false;if(form.dataset.pending==='true')return false;form.dataset.pending='true';form.setAttribute('aria-busy','true');form.querySelectorAll('[data-access-submit]').forEach(button=>{button.disabled=true;});return true;}
export function initAccess($){
 $('[data-access-form]').on('submit',function(event){if(!markFormPending(this))event.preventDefault();});
 $('[data-access-form] [data-password-toggle]').on('click',function(){togglePasswordVisibility(document.getElementById(this.getAttribute('aria-controls')),this);});
 // Restore buttons when the browser returns a form from its back/forward cache.
 window.addEventListener('pageshow',()=>document.querySelectorAll('[data-access-form]').forEach(form=>{delete form.dataset.pending;form.removeAttribute('aria-busy');form.querySelectorAll('[data-access-submit]').forEach(button=>button.disabled=false);}));
}
