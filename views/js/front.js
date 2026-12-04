(() => {
'use strict';
const config=window.productStickersConfig;if(!config)return;
const cache=new Map(),pending=new Set(),retry=new Map(),painted=new WeakMap(),observed=new WeakSet();
let timer;
function schedule(){clearTimeout(timer);timer=setTimeout(scan,60);}
const ro=window.ResizeObserver?new ResizeObserver(schedule):null;
function productId(node){
 const card=node.closest('.product-miniature[data-id-product]');
 if(card)return Number(card.dataset.idProduct);
 const quick=node.closest('.quickview');
 if(quick)return Number(quick.dataset.idProduct||quick.querySelector('input[name=id_product]')?.value||quick.querySelector('[data-id-product]')?.dataset.idProduct||0);
 return Number(config.productId||document.querySelector('#product_page_product_id')?.value||0);
}
function apply(img,id,kind){
 const host=img.closest('a.product-thumbnail,a.product-miniature__image-link,.product-cover,.thumb-container,.js-thumb-container,.carousel-item,.product__no-image')||img.parentElement;
 if(!host||!id)return;
 if(ro&&!observed.has(img)){ro.observe(img);observed.add(img);}
 const data=cache.get(id);if(!data)return;
 const occupied=new Set(),rules=data.filter(r=>{
   if(!(kind==='listing'?r.listing:r.detail)||kind==='thumbnail'&&!r.thumbnails||occupied.has(r.position))return false;
   occupied.add(r.position);return true;
 });
 let state=painted.get(img);
 const signature=JSON.stringify(rules);
 if(!state||state.host!==host||!state.layer.isConnected||state.signature!==signature){
   if(state)state.layer.remove();
   const layer=document.createElement('span');layer.className='ps-sticker-layer';layer.setAttribute('aria-hidden','true');
   rules.forEach(r=>{
     const sticker=document.createElement('img');sticker.className='ps-sticker';sticker.src=r.image;sticker.alt='';sticker.draggable=false;
     sticker.style.setProperty('width',r.width+'%','important');sticker.style.setProperty('opacity',r.opacity/100,'important');
     if(r.position==='center'){sticker.style.left='50%';sticker.style.top='50%';sticker.style.setProperty('transform','translate(-50%,-50%)','important');}
     else {sticker.style[r.position.includes('left')?'left':'right']=r.offset+'%';sticker.style[r.position.includes('top')?'top':'bottom']=r.offset+'%';sticker.style.setProperty('transform','none','important');}
     layer.append(sticker);
   });
   if(rules.length){host.classList.add('ps-sticker-host');host.append(layer);}
   state={host,layer,signature};painted.set(img,state);
 }
 if(!rules.length)return;
 const a=img.getBoundingClientRect(),b=host.getBoundingClientRect();
 const rect={left:a.left-b.left-host.clientLeft+host.scrollLeft,top:a.top-b.top-host.clientTop+host.scrollTop,width:a.width,height:a.height};
 Object.entries(rect).forEach(([key,value])=>{const v=value+'px';if(state.layer.style[key]!==v)state.layer.style[key]=v;});
}
async function load(ids){
 ids.forEach(id=>pending.add(id));
 try{
   const url=new URL(config.url,location.href);url.searchParams.set('ids',ids.join(','));
   const res=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json'}});
   if(!res.ok)throw new Error('Sticker request failed');
   const json=await res.json();if(!json.products)throw new Error('Invalid sticker response');
   ids.forEach(id=>{cache.set(id,json.products[id]||[]);retry.delete(id);});
 }catch(e){ids.forEach(id=>retry.set(id,Date.now()+30000));}
 finally{ids.forEach(id=>pending.delete(id));schedule();}
}
function scan(){
 const found=new Set();
 document.querySelectorAll('.product-miniature[data-id-product] a.product-thumbnail img:not(.ps-sticker), .product-cover img:not(.ps-sticker), .js-modal-product-cover, .product-cover-modal, .images-container .thumb-container img:not(.ps-sticker), #product-modal .thumb-container img:not(.ps-sticker), .quickview .thumb-container img:not(.ps-sticker), .product-miniature[data-id-product] .product-miniature__image-link img:not(.ps-sticker), .js-product-carousel .carousel-item img:not(.ps-sticker), .js-product-images-modal-carousel .carousel-item img:not(.ps-sticker), .js-images-container .js-thumb-container img:not(.ps-sticker), .js-images-container .product__no-image img:not(.ps-sticker)').forEach(img=>{
   const id=productId(img);if(!id)return;
   found.add(id);
   const kind=img.closest('.product-miniature')?'listing':img.closest('.thumb-container,.js-thumb-container')?'thumbnail':'detail';
   apply(img,id,kind);
 });
 const missing=Array.from(found).filter(id=>!cache.has(id)&&!pending.has(id)&&(!retry.has(id)||retry.get(id)<Date.now()));
 for(let i=0;i<missing.length;i+=100)load(missing.slice(i,i+100));
}
function init(){
 new MutationObserver(records=>{
   if(records.some(r=>r.type==='attributes'||Array.from(r.addedNodes).concat(Array.from(r.removedNodes)).some(n=>n.nodeType===1&&!n.classList?.contains('ps-sticker-layer')&&!n.closest?.('.ps-sticker-layer'))))schedule();
 }).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['src','srcset','data-id-product','value']});
 document.addEventListener('load',e=>{if(e.target.tagName==='IMG'&&!e.target.classList.contains('ps-sticker'))schedule();},true);
 window.addEventListener('resize',schedule);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden){cache.clear();schedule();}});
 if(window.prestashop?.on) ['updatedProduct','updateProductList','updatedProductList','clickQuickView'].forEach(event=>prestashop.on(event,schedule));
 // Bootstrap 5 (Hummingbird) emits native events; Classic uses jQuery events.
 ['shown.bs.modal','slid.bs.carousel'].forEach(event=>document.addEventListener(event,schedule));
 if(window.jQuery)window.jQuery(document).on('shown.bs.modal slid.bs.carousel',schedule);
 scan();
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
