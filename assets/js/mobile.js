(() => {
 const toggle=document.querySelector('.m-filter');
 if(toggle){
   const show=open=>{
     toggle.setAttribute('aria-expanded',String(open));
     document.getElementById('m-filters').classList.toggle('m-open',open);
   };
   show(location.hash==='#filters');
   toggle.addEventListener('click',()=>show(toggle.getAttribute('aria-expanded')!=='true'));
 }
 const menu=document.querySelector('.main-nav'), button=document.querySelector('.nav-toggle');
 const close=()=>{menu.classList.remove('open');button.setAttribute('aria-expanded','false')};
 document.addEventListener('click',e=>{if(!e.target.closest('.nav-wrap')&&menu?.classList.contains('open'))close()});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&menu?.classList.contains('open')){close();button.focus()}});
})();
