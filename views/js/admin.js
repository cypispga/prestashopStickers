(() => {
'use strict';
document.addEventListener('DOMContentLoaded', () => {
 const app=document.getElementById('ps-app'), form=document.getElementById('ps-form');
 if(!app || !form) return;
 const field=n=>form.elements.namedItem(n);
 const message=document.getElementById('ps-message');
 let rows=[],defaults={},selected={},labels={},dirty=false,objectUrl='',editing=0;
 const kinds={categories:'Kategorie',manufacturers:'Marki',products:'Produkty — nazwa, ID lub indeks',features:'Cechy — nazwa cechy lub wartość',attributes:'Atrybuty — grupa lub wartość',exclude:'Wykluczone produkty — nazwa, ID lub indeks'};
 const pickers={};
 function note(text,error=false){message.textContent=text;message.className=error?'ps-error':'ps-success';}
 async function api(op,data={}) {
   const body=data instanceof FormData?data:new FormData();
   if(!(data instanceof FormData)) Object.entries(data).forEach(([k,v])=>body.set(k,String(v)));
   body.set('token',app.dataset.token);body.set('ajax','1');body.set('action','stickers');body.set('op',op);
   const res=await fetch(app.dataset.api,{method:'POST',body,credentials:'same-origin'});
   let json;try{json=await res.json();}catch(e){throw new Error('Sesja wygasła lub serwer zwrócił błąd. Odśwież panel.');}
   if(!res.ok || json.error) throw new Error(json.error||'Błąd serwera');
   return json;
 }
 function settings(){
   const s={};
   Object.keys(defaults).forEach(k=>{
     if(k in kinds) s[k]=Array.from(selected[k]||[]);
     else if(k==='flags') s[k]=Array.from(form.querySelectorAll('[name=flag]:checked')).map(x=>x.value);
     else {const e=field(k);s[k]=e.type==='checkbox'?e.checked:(e.type==='number'?Number(e.value):e.value);}
   });return s;
 }
 function previewImage(){
   const im=document.getElementById('ps-preview-image'),pos=field('position').value;
   im.style.cssText='width:'+field('width').value+'%;opacity:'+Number(field('opacity').value)/100+';';
   const offset=field('offset').value+'%';
   if(pos==='center'){im.style.left='50%';im.style.top='50%';im.style.transform='translate(-50%,-50%)';}
   else {im.style[pos.includes('left')?'left':'right']=offset;im.style[pos.includes('top')?'top':'bottom']=offset;}
 }
 function chips(kind){
   const box=pickers[kind].chips;box.replaceChildren();
   Array.from(selected[kind]||[]).forEach(id=>{
     const b=document.createElement('button');b.type='button';b.className='ps-chip';
     b.textContent=(labels[kind]?.[id]||'#'+id)+' ×';b.title='Usuń z filtra';
     b.onclick=()=>{selected[kind].delete(id);dirty=true;chips(kind);};box.append(b);
   });
 }
 Object.entries(kinds).forEach(([kind,title])=>{
   const wrap=document.createElement('div');wrap.className='ps-picker';
   const label=document.createElement('label');label.textContent=title;label.htmlFor='ps-search-'+kind;
   const input=document.createElement('input');input.type='search';input.id=label.htmlFor;input.className='form-control';input.placeholder='Wpisz nazwę lub ID…';input.autocomplete='off';
   const results=document.createElement('div');results.className='ps-results';
   const chipBox=document.createElement('div');chipBox.className='ps-chips';
   wrap.append(label,input,results,chipBox);document.getElementById('ps-pickers').append(wrap);
   pickers[kind]={input,results,chips:chipBox};let timer,seq=0;
   async function search(){
     const current=++seq;
     try{
       const data=await api('search',{kind,q:input.value});
       if(current!==seq) return;
       results.replaceChildren();
       data.items.forEach(item=>{
         const b=document.createElement('button');b.type='button';b.textContent='#'+item.id+' · '+item.label;
         b.onclick=()=>{const id=Number(item.id);selected[kind].add(id);labels[kind][id]='#'+id+' · '+item.label;dirty=true;chips(kind);};
         results.append(b);
       });
       if(!data.items.length) results.textContent='Brak wyników.';
       else if(data.items.length===40){const hint=document.createElement('p');hint.textContent='Pierwsze 40 wyników — doprecyzuj wyszukiwanie.';results.append(hint);}
     }catch(e){if(current===seq)note(e.message,true);}
   }
   input.addEventListener('input',()=>{++seq;clearTimeout(timer);timer=setTimeout(search,250);});
   input.addEventListener('focus',search);
   wrap.addEventListener('focusout',()=>setTimeout(()=>{if(!wrap.contains(document.activeElement)){++seq;results.replaceChildren();}},150));
 });
 function list(){
   const box=document.getElementById('ps-rules');box.replaceChildren();
   rows.filter(r=>r.name.toLocaleLowerCase().includes(document.getElementById('ps-filter').value.toLocaleLowerCase())).forEach(r=>{
     const b=document.createElement('button');b.type='button';b.className='ps-rule'+(Number(r.id_sticker)===Number(field('id').value)?' is-selected':'');
     const im=document.createElement('img');im.src=app.dataset.images+r.image;im.alt='';
     const text=document.createElement('span');text.textContent=r.name;
     const small=document.createElement('small');small.textContent=(Number(r.active)?'Aktywna':'Wyłączona')+' · priorytet '+r.priority;text.append(small);b.append(im,text);
     b.onclick=()=>{if(!dirty||confirm('Porzucić niezapisane zmiany?')) edit(r);};box.append(b);
   });
   if(!rows.length) box.textContent='Nie ma jeszcze naklejek. Dodaj pierwszą.';
 }
 async function edit(row){
   const serial=++editing;form.reset();dirty=false;
   field('id').value=row?.id_sticker||0;field('name').value=row?.name||'';field('active').checked=row?!!Number(row.active):true;field('priority').value=row?.priority||0;
   const s=row?.settings||defaults;
   Object.keys(defaults).forEach(k=>{
     if(k in kinds){selected[k]=new Set((s[k]||[]).map(Number));labels[k]={};chips(k);pickers[k].input.value='';pickers[k].results.replaceChildren();}
     else if(k==='flags') form.querySelectorAll('[name=flag]').forEach(x=>x.checked=(s.flags||[]).includes(x.value));
     else {const e=field(k);if(e.type==='checkbox') e.checked=!!s[k];else e.value=s[k];}
   });
   if(objectUrl){URL.revokeObjectURL(objectUrl);objectUrl='';}
   const im=document.getElementById('ps-preview-image');im.hidden=!row;if(row)im.src=app.dataset.images+row.image;else im.removeAttribute('src');
   document.getElementById('ps-delete').hidden=!row;document.getElementById('ps-matches').replaceChildren();document.getElementById('ps-save-state').textContent='';
   previewImage();list();
   await Promise.all(Object.keys(kinds).map(async kind=>{
     if(!selected[kind].size)return;
     try{const data=await api('search',{kind,ids:Array.from(selected[kind]).join(',')});if(serial!==editing)return;
       data.items.forEach(x=>labels[kind][Number(x.id)]='#'+x.id+' · '+x.label);chips(kind);
     }catch(e){if(serial===editing)note(e.message,true);}
   }));
 }
 form.addEventListener('input',()=>{dirty=true;previewImage();});
 field('image').addEventListener('change',()=>{
   if(objectUrl) URL.revokeObjectURL(objectUrl);
   const file=field('image').files[0],im=document.getElementById('ps-preview-image');
   if(file){objectUrl=URL.createObjectURL(file);im.src=objectUrl;im.hidden=false;}
   else {const row=rows.find(r=>Number(r.id_sticker)===Number(field('id').value));im.hidden=!row;if(row)im.src=app.dataset.images+row.image;}
 });
 form.addEventListener('keydown',e=>{if(e.key==='Enter' && e.target.type==='search')e.preventDefault();});
 form.addEventListener('submit',async e=>{
   e.preventDefault();const b=document.getElementById('ps-save');b.disabled=true;
   try{
     const data=new FormData(form);data.set('settings',JSON.stringify(settings()));data.set('active',field('active').checked?'1':'0');
     const result=await api('save',data);dirty=false;
     const fresh=await api('list');rows=fresh.rows;await edit(rows.find(r=>Number(r.id_sticker)===Number(result.id)));
     note('Naklejka została zapisana.');document.getElementById('ps-save-state').textContent='Zapisano';
   }catch(err){note(err.message,true);message.scrollIntoView({block:'nearest'});}finally{b.disabled=false;}
 });
 document.getElementById('ps-delete').onclick=async()=>{
   if(!confirm('Usunąć tę naklejkę i jej regułę?'))return;
   try{await api('delete',{id:field('id').value});rows=(await api('list')).rows;await edit(null);note('Naklejka została usunięta.');}catch(e){note(e.message,true);}
 };
 document.getElementById('ps-new').onclick=()=>{if(!dirty||confirm('Porzucić niezapisane zmiany?'))edit(null);};
 document.getElementById('ps-filter').oninput=list;
 document.getElementById('ps-match').onclick=async()=>{
   const b=document.getElementById('ps-match');b.disabled=true;
   try{
     const data=await api('preview',{settings:JSON.stringify(settings())}),box=document.getElementById('ps-matches');box.replaceChildren();
     const heading=document.createElement('strong');heading.textContent='Dopasowano: '+data.count+' produktów. Pokazano do 50. Harmonogram i aktywność naklejki nie ograniczają tego podglądu.';box.append(heading);
     data.products.forEach(p=>{const line=document.createElement('p');line.textContent='#'+p.id_product+' · '+p.name+(Number(p.active)?'':' (produkt wyłączony)');box.append(line);});
   }catch(e){note(e.message,true);}finally{b.disabled=false;}
 };
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
 api('list').then(data=>{rows=data.rows;defaults=data.defaults;edit(null);}).catch(e=>{note(e.message,true);form.hidden=true;});
});
})();
