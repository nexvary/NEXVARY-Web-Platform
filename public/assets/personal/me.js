/* global document, navigator, window, location, addEventListener */
const menu = document.querySelector('#menu');
menu.onclick = () => menu.setAttribute('aria-expanded',document.querySelector('nav').classList.toggle('open'));
document.addEventListener('keydown', e => {if(e.key==='Escape' && menu.getAttribute('aria-expanded')==='true'){ menu.click();menu.focus(); }});
document.querySelectorAll('[data-copy]').forEach(button => button.onclick = async () => {
  try { await navigator.clipboard.writeText(button.dataset.copy); button.textContent='✓'; }
  catch { window.prompt('Copy',button.dataset.copy); }
});
document.querySelector('#print')?.addEventListener('click',()=>window.print());
if(document.querySelector('[data-qr]')){
  import('/assets/personal/qr.mjs').then(({default:generate})=>{
    document.querySelectorAll('[data-qr]').forEach(el=>{
      const code=generate(0,'M'); code.addData(el.dataset.qr); code.make();
      el.innerHTML=code.createSvgTag(3,12);
    });
  });
}
document.querySelector('#filter')?.addEventListener('input',e=>document.querySelectorAll('.record').forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(e.target.value.toLowerCase())));
function reveal(){document.querySelectorAll('details[id]').forEach(d=>{if('#'+d.id===location.hash)d.open=true;});}
addEventListener('hashchange',reveal); reveal();
