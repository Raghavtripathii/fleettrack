const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const app = process.argv[2];
const read = filename => fs.readFileSync(app + '/public/assets/js/' + filename, 'utf8');
class El {
  constructor(name='div') { this.name=name; this.children=[]; this.dataset={}; this.style={}; this.attrs={}; this.handlers={}; this.value=''; this.textContent=''; this.hidden=false; this.replacements=0; this.classList={values:new Set(), add(x){this.values.add(x)},remove(x){this.values.delete(x)},toggle(x,on){if(on===undefined)on=!this.values.has(x);on?this.values.add(x):this.values.delete(x);return on},contains(x){return this.values.has(x)}}; }
  append(...nodes){this.children.push(...nodes)} replaceChildren(...nodes){this.children=nodes;this.replacements++} contains(node){return this.children.includes(node)}
  setAttribute(k,v){this.attrs[k]=v} getAttribute(k){return this.attrs[k]} removeAttribute(k){delete this.attrs[k]}
  addEventListener(n,fn){this.handlers[n]=fn} async fire(n){await this.handlers[n]?.({target:this})}
  querySelectorAll(){return []} querySelector(){return null}
}
function clock() {
  let id=0; const timers=new Map();
  return {
    timers,
    setTimeout(fn,ms){timers.set(++id,{fn,ms});return id},
    clearTimeout(id){timers.delete(id)},
    async run(ms){const entry=[...timers].find(([,t])=>t.ms===ms);assert.ok(entry,'Missing timer: '+ms);timers.delete(entry[0]);await entry[1].fn()}
  };
}
function eventDocument(properties={}) {
  const events=new Map();
  return {hidden:false, ...properties,
    addEventListener(n,fn){if(!events.has(n))events.set(n,new Set());events.get(n).add(fn)},
    removeEventListener(n,fn){events.get(n)?.delete(fn)},
    emit(n){for(const fn of [...(events.get(n)||[])])fn()}
  };
}
const settle=()=>new Promise(r=>setImmediate(r));
function installPoller(context) {
  context.window ??= {};
  context.AbortController = AbortController;
  vm.runInNewContext(read('fleet-polling.js'),context);
}
async function polling() {
  const timers=clock(); const doc=eventDocument();
  let calls=0, successes=0, errorWait=null, resolveRequest;
  const context={document:doc,...timers,fetch:(_url,opts)=>{
    calls++;return new Promise((resolve,reject)=>{
      resolveRequest=resolve;
      opts.signal.addEventListener('abort',()=>reject(new Error('aborted')),{once:true});
    });
  }};
  installPoller(context);
  const poller=context.window.createFleetPoller({interval:5000,onData(){successes++},onError(wait){errorWait=wait}});
  const initial=poller.refresh();
  await poller.refresh(); assert.equal(calls,1);
  resolveRequest({ok:true,json:async()=>({success:true,vehicles:[]})});
  await initial;assert.equal(successes,1);assert.equal(timers.timers.size,1);
  const timer=timers.run(5000);
  await settle();
  await timers.run(15000);await timer;
  assert.equal(errorWait,10000);assert.equal(calls,2);
  doc.hidden=true;doc.emit('visibilitychange');assert.equal(timers.timers.size,0);
  await poller.refresh();assert.equal(calls,2);
  doc.hidden=false;doc.emit('visibilitychange');assert.equal(calls,3);
  doc.hidden=true;doc.emit('visibilitychange');await settle();
  assert.equal(timers.timers.size,0);assert.equal(errorWait,10000);
  doc.hidden=false;doc.emit('visibilitychange');assert.equal(calls,4);
  resolveRequest({ok:true,json:async()=>({success:true,vehicles:[]})});await settle();
  assert.equal(successes,2);assert.equal([...timers.timers.values()][0].ms,5000);
  console.log('PASS polling: no overlap, 15-second timeout, backoff, hidden-tab cancellation and resume');
}
async function dashboard(){
  const nodes = {}; const byId=id=>nodes[id]??=new El();
  let mode='data'; let called=0;
  const data=[{id:4,reg_no:'<img src=x>', name:'Test',driver_name:'Driver',speed_kmh:'23',status:'moving',last_ping_at:'2026-12-31 13:20:00'},{id:2,reg_no:'B',status:'offline',speed_kmh:null,last_ping_at:null},{id:1,reg_no:'C',status:'idle',speed_kmh:0,last_ping_at:'2026-12-30 10:00:00'},{id:5,reg_no:'D',status:'stopped',speed_kmh:0}];
  const context={document:eventDocument({getElementById:byId,createElement:n=>new El(n)}),...clock(),fetch:async (url,opts)=>{assert.equal(url,'/api/v1/fleet/live');assert.equal(opts.credentials,'same-origin');called++;if(mode==='fail')return {ok:false,status:502};return {ok:true,json:async()=>({success:true,vehicles:mode==='empty'?[]:data})}},Date,console};
  installPoller(context);
  vm.runInNewContext(read('dashboard.js'), context);
  await new Promise(r=>setImmediate(r));
  assert.equal(byId('overview-total').textContent,4);
  for(const status of ['moving','idle','stopped','offline'])assert.equal(byId('overview-'+status).textContent,1);
  assert.equal(byId('overview-vehicles').children.length,4);
  assert.equal(byId('overview-vehicles').children[0].children[0].children[0].textContent,'<img src=x>');
  assert.ok(byId('fleet-donut').style.background.includes('conic-gradient'));
  const replacements=byId('overview-vehicles').replacements;await byId('overview-refresh').fire('click');assert.equal(byId('overview-vehicles').replacements,replacements);
  mode='fail';await byId('overview-refresh').fire('click');
  assert.match(byId('overview-feedback').textContent,/Showing data/);assert.equal(byId('overview-total').textContent,4);
  mode='empty';await byId('overview-refresh').fire('click');assert.equal(byId('overview-total').textContent,0);assert.equal(byId('overview-vehicles').children[0].children[0].textContent,'No vehicles registered yet.');
  assert.equal(called,4);
  console.log('PASS dashboard API contract, counts, safe text, no unchanged rebuild, empty/error and retry');
}
async function ui(){
 const root=new El(),button=new El(),icon=new El(),table=new El('table'),search=new El(),status=new El(),feedback=new El(),empty=new El(),a=new El(),b=new El(),reveal=new El(),password=new El();
 root.dataset.theme='light';button.querySelector=()=>icon;table.id='drivers-table';a.dataset.status='active';a.textContent='Alice';b.dataset.status='inactive';b.textContent='Bob';table.querySelectorAll=()=>[a,b];table.querySelector=()=>empty;password.type='password';
 const doc={documentElement:root,querySelectorAll:q=>q==='[data-theme-toggle]'?[button]:q==='table[id]'?[table]:[],querySelector:q=>q.includes('data-table-filter')?search:q.includes('data-status-filter')?status:q.includes('data-filter-count')?feedback:q==='[data-password-toggle]'?reveal:null,getElementById:id=>id==='password'?password:null,dispatchEvent(){}};
 const stored={};
 vm.runInNewContext(read('interface.js'),{document:doc,localStorage:{setItem(k,v){stored[k]=v}},Event:class{},console});
 await button.fire('click');assert.equal(root.dataset.theme,'dark');assert.equal(stored['fleettrack-theme'],'dark');assert.equal(icon.textContent,'☀');
 await reveal.fire('click');assert.equal(password.type,'text');await reveal.fire('click');assert.equal(password.type,'password');
 search.value='ali';await search.fire('input');assert.equal(a.hidden,false);assert.equal(b.hidden,true);assert.equal(feedback.textContent,'1 of 2 loaded records');
 status.value='inactive';await status.fire('change');assert.equal(empty.hidden,false);
 search.value='';await search.fire('input');assert.equal(a.hidden,true);assert.equal(b.hidden,false);
 console.log('PASS theme persistence, password visibility, loaded-row search/status filter and empty feedback');
}
async function liveTracking() {
  const nodes={}; const byId=id=>nodes[id]??=new El();
  const doc=eventDocument({getElementById:byId});
  byId('statusFilter').value='all';
  let listWrites=0, html='';
  Object.defineProperty(byId('vehicleList'),'innerHTML',{get(){return html},set(v){html=v;listWrites++}});
  let changes={position:0,icon:0,popup:0,removed:0};
  const map={setView(){return this},removeLayer(){changes.removed++},fitBounds(){}};
  const L={map:()=>map,tileLayer:()=>({addTo(){}}),divIcon:o=>o,
    marker:()=>({addTo(){return this},bindPopup(){},setLatLng(){changes.position++},setIcon(){changes.icon++},setPopupContent(){changes.popup++}}),
    featureGroup:()=>({getBounds:()=>({pad:()=>({})})})};
  let vehicles=[{id:1,reg_no:'FT<&>',name:'Vehicle',driver_name:'Driver',status:'moving',lat:28.5,lng:77.4,speed_kmh:30,ignition:1,last_ping_at:'2026-12-31 17:30:00'}];
  const context={document:doc,L,...clock(),Date,console,fetch:async()=>({ok:true,json:async()=>({success:true,vehicles})})};
  installPoller(context);vm.runInNewContext(read('live-tracking.js'),context);
  doc.emit('DOMContentLoaded');await settle();
  assert.equal(byId('movingVehicles').textContent,1);
  assert.ok(html.includes('FT&lt;&amp;&gt;'));
  const before=listWrites;
  await byId('refreshTracking').fire('click');
  assert.equal(listWrites,before);assert.deepEqual(changes,{position:0,icon:0,popup:0,removed:0});
  vehicles=[{...vehicles[0],lat:28.6}];await byId('refreshTracking').fire('click');
  assert.equal(changes.position,1);assert.equal(changes.icon,0);assert.equal(listWrites,before);
  vehicles=[{...vehicles[0],status:'offline'}];await byId('refreshTracking').fire('click');
  assert.equal(changes.icon,1);assert.equal(changes.popup,1);assert.equal(byId('offlineVehicles').textContent,1);
  byId('vehicleSearch').value='missing';await byId('vehicleSearch').fire('input');assert.ok(html.includes('No vehicles match'));
  vehicles=[];await byId('refreshTracking').fire('click');assert.equal(changes.removed,1);
  console.log('PASS tracking: safe text, unchanged markers/list retained, GPS and status changes, filter, marker removal');
}
function trip(){
 const nodes={};const doc={getElementById:id=>nodes[id]??=new El()};
 vm.runInNewContext(fs.readFileSync((fs.existsSync(app+'/public/assets/js/trip-playback.js')?app:process.argv[3])+'/public/assets/js/trip-playback.js','utf8'),{document:doc,window:{},console});
 assert.match(nodes['trip-point-info'].textContent,/Map unavailable/);
 for(const id of ['play-trip','pause-trip','trip-slider'])assert.equal(nodes[id].disabled,true);
 console.log('PASS trip playback gracefully disables controls if map library fails');
}
(async()=>{await polling();await dashboard();await liveTracking();await ui();trip()})().catch(e=>{console.error(e);process.exitCode=1});
