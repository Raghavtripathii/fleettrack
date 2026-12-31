import {createHash} from 'node:crypto';

const port = Number(process.argv[2]);
const fallbackOnly = process.argv.includes('--redis-fallback');
const env = process.env;
if (!Number.isInteger(port) || port < 1 || port > 65535 ||
    !/^[a-f0-9]{12}$/.test(env.FT_E2E_RUN_ID || '') ||
    !/^[a-f0-9]{64}$/.test(env.FT_E2E_DEVICE_KEY || '') ||
    !/^[a-f0-9]{64}$/.test(env.FT_E2E_JOB_TOKEN || '') ||
    (env.FT_E2E_USER_PASSWORD || '').length !== 32) {
    throw new Error('Run only through the isolated Docker test launcher.');
}
const base = 'http://127.0.0.1:' + port;
const key = env.FT_E2E_DEVICE_KEY;
const derive = suffix => createHash('sha256').update(key + suffix).digest('hex');
const imei = '999000000000001';
const password = env.FT_E2E_USER_PASSWORD;
let checks = 0;
function check(condition, label) {
    if (!condition) throw new Error('FAILED: ' + label);
    checks++;
    console.log('PASS ' + label);
}
function expect(response, status, label) {
    check(response.status === status, label + ' (expected ' + status + ', received ' + response.status + ')');
}
function client() {
    let cookie = '';
    return {
        get cookie() { return cookie; },
        async request(path, options={}) {
            if (!path.startsWith('/') || path.startsWith('//')) throw new Error('Invalid local test path');
            const headers = new Headers(options.headers);
            if (cookie) headers.set('Cookie', cookie);
            const response = await fetch(base + path, {
                ...options, headers, redirect:'manual', signal:AbortSignal.timeout(20000)
            });
            for (const value of (response.headers.getSetCookie?.() ?? [response.headers.get('set-cookie') || ''])) {
                const match = value.match(/(?:^|,\s*)(FLEETTRACK_SECURITY_TEST=[^;,]*)/);
                if (match) cookie = match[1] === 'FLEETTRACK_SECURITY_TEST=' || match[1] === 'FLEETTRACK_SECURITY_TEST=deleted' ? '' : match[1];
            }
            const body = await response.text();
            let json = null;
            try { json = JSON.parse(body); } catch (_) {}
            return {status:response.status, headers:response.headers, body, json};
        }
    };
}
const form = values => ({method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams(values)});
const json = (values, headers={}) => ({method:'POST', headers:{'Content-Type':'application/json', ...headers}, body:JSON.stringify(values)});
function csrf(response) {
    const token = response.body.match(/name="_csrf_token"\s+value="([a-f0-9]{64})"/)?.[1] ??
        response.body.match(/name="_csrf"\s+value="([a-f0-9]{64})"/)?.[1];
    if (!token) throw new Error('FAILED: CSRF token missing from authenticated page');
    return token;
}
async function signIn(role) {
    const browser = client();
    const page = await browser.request('/login');
    expect(page,200,role + ' login page');
    const pre = csrf(page);
    const before = browser.cookie;
    expect(await browser.request('/login',form({_csrf_token:pre,email:role+'@security.test',password})),302,role+' login');
    check(browser.cookie && browser.cookie !== before,role+' session ID regenerated');
    const dashboard = await browser.request('/');
    expect(dashboard,200,role+' dashboard');
    check(csrf(dashboard) !== pre,role+' CSRF token rotated');
    return {browser,token:csrf(dashboard),pre};
}
function pingAt(ms, overrides={}) {
    return {imei,ts:new Date(ms).toISOString().replace(/\.\d{3}Z$/,'Z'),lat:28.5,lng:77.4,speed:92,heading:90,ignition:true,...overrides};
}
async function run() {
    const anonymous = client();
    let ready;
    for (let i=0;i<30;i++) {
        try { ready=await anonymous.request('/ready'); if(ready.status===200) break; } catch (_) {}
        await new Promise(resolve=>setTimeout(resolve,1000));
    }
    expect(ready ?? {status:0},200,'isolated database readiness');
    if (fallbackOnly) {
        const {browser}=await signIn('admin');
        const live=await browser.request('/api/v1/fleet/live');
        expect(live,200,'live data available with Redis stopped');
        check(live.json?.success === true && live.json.cache === 'miss','database fallback on Redis outage');
        return;
    }
    const publicHealth = await anonymous.request('/health');
    expect(publicHealth,200,'health endpoint');
    check(!publicHealth.headers.has('set-cookie'),'health remains stateless');
    expect(await anonymous.request('/api/v1/fleet/live'),401,'anonymous fleet API denied');
    expect(await anonymous.request('/vehicles'),302,'anonymous vehicle page denied');
    expect(await anonymous.request('/reports/export/trips'),302,'anonymous CSV denied');
    check([403,404].includes((await anonymous.request('/.env')).status),'environment file not public');
    check([403,404].includes((await anonymous.request('/composer.json')).status),'dependency manifest not public');
    expect(await anonymous.request('/api/v1/ping',json({})),401,'missing device key denied');
    expect(await anonymous.request('/api/v1/ping',json({}, {'X-Device-Key': 'not-a-key'})),401,'malformed device key denied');
    expect(await anonymous.request('/api/v1/ping',json({}, {'X-Device-Key':derive('-wrong')})),401,'wrong device key denied');
    // Check rate limit early, while the deliberately seeded one-minute window is fresh.
    expect(await anonymous.request('/api/v1/ping',json({imei:'999000000000005'}, {'X-Device-Key':derive('-limited')})),429,'device request limit enforced');
    for (const [suffix,num] of [['-disabled',2],['-unassigned',3],['-inactive',4]]) {
        expect(await anonymous.request('/api/v1/ping',json({imei:'99900000000000'+num},{'X-Device-Key':derive(suffix)})),403,suffix.slice(1)+' device denied');
    }
    expect(await anonymous.request('/api/v1/ping',{method:'POST',headers:{'Content-Type':'application/json','X-Device-Key':key},body:'{"broken":'}),400,'malformed JSON rejected');
    expect(await anonymous.request('/api/v1/ping',json([],{ 'X-Device-Key':key })),400,'non-object JSON rejected');
    expect(await anonymous.request('/api/v1/ping',json({data:'x'.repeat(1048576)}, {'X-Device-Key':key})),413,'oversized body rejected');
    expect(await anonymous.request('/api/v1/jobs/check-offline',json({})),401,'scheduler token required');
    expect(await anonymous.request('/api/v1/jobs/check-offline',json({}, {'X-FleetTrack-Job-Key':derive('-wrong')})),401,'wrong scheduler token denied');

    const authAttempt = client();
    const login = await authAttempt.request('/login');
    const loginToken=csrf(login);
    check(login.headers.get('cache-control')?.includes('no-store'),'login response not cacheable');
    check(login.headers.get('x-frame-options') === 'DENY' && login.headers.get('x-content-type-options') === 'nosniff','framing and MIME protections');
    check(login.headers.get('content-security-policy')?.includes("frame-ancestors 'none'"),'Apache CSP present');
    check(/HttpOnly/i.test(login.headers.get('set-cookie') || '') && /SameSite=Lax/i.test(login.headers.get('set-cookie') || ''),'session cookie HttpOnly and SameSite');
    expect(await authAttempt.request('/login',form({email:'admin@security.test',password})),403,'login CSRF required');
    expect(await authAttempt.request('/login',form({email:'blocked@security.test',password,_csrf_token:loginToken})),429,'account-wide rate limit across different IP records');
    for(let i=0;i<5;i++) {
        expect(await authAttempt.request('/login',form({email:'unknown@security.test',password:'incorrect-test-password',_csrf_token:loginToken})),401,'invalid login '+(i+1));
    }
    expect(await authAttempt.request('/login',form({email:'unknown@security.test',password:'incorrect-test-password',_csrf_token:loginToken})),429,'email/IP rate limit enforced');

    const {browser:viewer,token:viewerToken}=await signIn('viewer');
    const list=await viewer.request('/vehicles');
    expect(list,200,'viewer can read fleet');
    check(list.body.includes('&lt;b&gt;Security test fleet&lt;/b&gt;') && !list.body.includes('<b>Security test fleet</b>'),'stored vehicle name escaped');
    expect(await viewer.request('/vehicles/create'),403,'viewer create page denied');
    expect(await viewer.request('/vehicles/create',form({_csrf:viewerToken,reg_no:'SEC-DENIED'})),403,'viewer mutation denied');
    expect(await viewer.request('/users/create'),403,'viewer admin page denied');
    const alertsPage=await viewer.request('/alerts');
    expect(alertsPage,200,'viewer can read alerts');
    check(!alertsPage.body.includes('class="ack-btn"'),'viewer acknowledgement control hidden');
    expect(await viewer.request('/api/v1/alerts/401/ack',json({_csrf_token:viewerToken})),403,'viewer cannot acknowledge');
    expect(await viewer.request('/devices/101/rotate-key',form({_csrf:viewerToken})),403,'viewer cannot rotate device key');

    const {browser:manager,token:managerToken}=await signIn('manager');
    expect(await manager.request('/users/create'),403,'manager cannot create users');
    expect(await manager.request('/vehicles/create'),200,'manager can open vehicle create page');
    expect(await manager.request('/vehicles/create',form({reg_no:'SEC-DENIED'})),403,'manager mutation requires CSRF');
    expect(await manager.request('/vehicles/create',form({_csrf:managerToken,reg_no:'SEC-MANAGER',name:'Manager test vehicle',type:'truck',speed_limit_kmh:'80',is_active:'1'})),302,'manager authorized vehicle creation');
    expect(await manager.request('/api/v1/alerts/401/ack',json({})),403,'alert mutation requires CSRF');
    const ack=await manager.request('/api/v1/alerts/401/ack',json({_csrf_token:managerToken}));
    expect(ack,200,'manager can acknowledge');
    check(ack.json?.acknowledged === true,'alert acknowledged once');
    const repeat=await manager.request('/api/v1/alerts/401/ack',json({_csrf_token:managerToken}));
    check(repeat.status===200 && repeat.json?.acknowledged===false,'repeated acknowledgement is idempotent');

    const {browser:admin,token:adminToken,pre:oldToken}=await signIn('admin');
    expect(await admin.request('/users/create'),200,'admin can open user form');
    expect(await admin.request('/users/create',form({_csrf_token:adminToken,email:'new@security.test',name:'New Viewer',password:'a'.repeat(73),role:'viewer'})),422,'new bcrypt password over 72 bytes rejected');
    expect(await admin.request('/users/create',form({_csrf_token:adminToken,email:'new@security.test',name:'New Viewer',password,role:'viewer'})),200,'admin authorized user creation');
    expect(await admin.request('/devices/101/rotate-key',form({_csrf:oldToken})),403,'pre-login CSRF token invalidated');
    const send=(p, deviceKey=key)=>anonymous.request('/api/v1/ping',json(p,{'X-Device-Key':deviceKey}));
    const start=Date.now()-20*60000;
    const first=pingAt(start);
    expect(await send({...first,imei:'999000000000099'}),403,'device cannot report a different IMEI');
    expect(await send({...first,lat:true}),422,'invalid GPS numeric type rejected');
    expect(await send({...first,ts:'now'}),422,'relative timestamp rejected');
    expect(await send({...first,ignition:null}),422,'null ignition rejected');
    const stored=await send(first);
    expect(stored,201,'first moving ping stored');
    const tripId=stored.json?.trip_id;
    check(Number.isInteger(tripId)&&tripId>0,'trip started');
    const duplicate=await send(first);
    check(duplicate.status===200 && duplicate.json?.status==='duplicate','duplicate GPS ignored');
    const second=pingAt(start+60000,{lat:28.515,speed:65});
    expect(await send(second),201,'second moving ping stored');
    expect(await send(pingAt(start+30000,{lat:28.501,speed:30})),201,'delayed point stored as history');
    const afterDelayed=await admin.request('/api/v1/fleet/live');
    const vehicle=afterDelayed.json?.vehicles?.find(v=>Number(v.id)===201);
    check(afterDelayed.status===200 && Math.abs(Number(vehicle?.lat)-28.515)<0.00001,'delayed point cannot overwrite latest vehicle position');
    check(afterDelayed.headers.get('cache-control')?.includes('no-store'),'fleet JSON not cacheable by browser');
    expect(await send(pingAt(start+120000,{lat:28.515,speed:0,ignition:false})),201,'ignition off stored');
    expect(await admin.request('/trips/'+tripId),200,'trip playback page loads');
    const batch=await anonymous.request('/api/v1/ping/batch',json({pings:[
        pingAt(start+180000,{lat:28.515,speed:0,ignition:false}),
        pingAt(start+240000,{lat:28.515,speed:0,ignition:false}),
        {...first,imei:'999000000000099'}
    ]},{'X-Device-Key':key}));
    expect(batch,200,'GPS batch processed');
    check(batch.json?.results?.map(r=>r.status).join(',')==='201,201,403','mixed batch per-item results');
    const offline=()=>anonymous.request('/api/v1/jobs/check-offline',json({}, {'X-FleetTrack-Job-Key':env.FT_E2E_JOB_TOKEN}));
    const job=await offline();
    check(job.status===200 && job.json?.newly_offline===1,'offline scheduler creates alert');
    const again=await offline();
    check(again.status===200 && again.json?.newly_offline===0,'offline scheduler repeat creates no duplicate');
    expect(await send(pingAt(Date.now()-90000,{lat:28.515,speed:0,ignition:false})),201,'fresh ping restores vehicle state');
    const recovered=await admin.request('/api/v1/fleet/live');
    check(recovered.json?.vehicles?.find(v=>Number(v.id)===201)?.status==='stopped','fresh GPS state recovered');

    const csv=await admin.request('/reports/export/trips?from=2000-01-01&to=2099-12-31');
    expect(csv,200,'trip CSV export');
    check(csv.headers.get('content-type')?.includes('text/csv') && csv.headers.get('cache-control')?.includes('no-store'),'CSV download is private');
    check(csv.body.includes("'=1+1"),'formula-like vehicle registration neutralized in CSV');
    expect(await admin.request('/reports/export/alerts?from=2000-01-01&to=2099-12-31'),200,'alert CSV export');
    const rotated=await admin.request('/devices/101/rotate-key',form({_csrf:adminToken}));
    expect(rotated,200,'admin rotates device API key');
    const newKey=rotated.body.match(/id="apiKey"\s+readonly\s+value="([a-f0-9]{64})"/)?.[1];
    check(newKey && newKey!==key,'new key displayed once');
    check(rotated.headers.get('cache-control')?.includes('no-store'),'key rotation response not cacheable');
    const detail=await admin.request('/devices/101');
    check(detail.status===200&&!detail.body.includes(newKey),'subsequent page does not reveal full key');
    expect(await send(pingAt(Date.now()-30000,{speed:0,ignition:false}),key),401,'old device key rejected');
    expect(await send(pingAt(Date.now()-30000,{lat:28.515,speed:0,ignition:false}),newKey),201,'replacement key accepted');

    expect(await admin.request('/logout',form({_csrf_token:adminToken})),302,'admin logout');
    expect(await admin.request('/api/v1/fleet/live'),401,'session no longer authorized after logout');
    console.log('PASS '+checks+' HTTP security and functional assertions.');
}
run().catch(error=>{console.error(error.message);process.exitCode=1;});
