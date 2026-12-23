const {chromium} = require('playwright-core');
const fs=require("fs"),assert=require("node:assert/strict");
assert.equal(process.cwd(),process.env.STATS_TEST_DIR,"Lancer avec stats/tests/run.sh");
const stats='http://127.0.0.1:19802',site='http://127.0.0.1:19801';
(async()=>{
const browser=await chromium.launch();
try {
    const admin=await browser.newPage();
    admin.setDefaultTimeout(4000)
    const errors=[];

    admin.on('pageerror',e=>errors.push(e.message));
    admin.on('console',m=>{if(m.text().includes('Security Policy'))errors.push(m.text())});
    const check=async(path,status,opts)=>assert.equal((await fetch(stats+path,opts)).status,status)
    const post=(body,status,origin=site)=>check('/collect.php',status,{method:'POST',headers:{Origin:origin},body:JSON.stringify(body)});
    await check('/report.php',401);
    await post({page:"p01",action:"rdv"},403);
    await admin.goto(stats);
    await admin.fill('#password','incorrect');
    await admin.click('.primary');
    await admin.waitForSelector('[role=alert]');
    await admin.fill('#password',fs.readFileSync("pass.txt","utf8").trim().split('\n').at(-1));
    await admin.click('.primary');
    await admin.waitForSelector('#report');
    assert.match(await admin.innerText('#notice'),/désactivée/);
    fs.writeFileSync('stats/private/enabled','');
    await post({page:"p01",action:"rdv"},403,'https://example.org');
    await post({page:"p01",action:"rdv",extra:'test'},400);
    await post({page:"p01",action:"view",local:0,site:7},400);
    await post({page:"invalid",action:"rdv"},400);
    const page=await browser.newPage();
    page.setDefaultTimeout(5000);
    page.on('pageerror',err=>errors.push(err.message));
    const events=[];
    await page.route('**/*',route=>{
      const r=route.request()
      if (r.url().startsWith(stats+'/collect')) {
       const e=JSON.parse(r.postData());
       events.push(e);
       assert.equal(r.headers().referer,undefined);
       assert.equal(r.headers().origin,site);
      }
      if (!r.url().startsWith('http://127.0.0.1:'))return route.abort();
      return route.continue()
    });
    // La première vue est mesurée sans clic et sans autoriser Calendly.
    const firstView = page.waitForResponse(r=>r.url()===stats+'/collect.php');
    await page.goto(site);
    assert.equal((await firstView).status(),204);
    assert.equal(await page.locator('#cookie-banner').isVisible(),false);
    assert.equal(await page.evaluate(()=>localStorage.getItem('ac_stats_optout_v1')),null);
    assert.equal(await page.innerText('[data-stats-toggle]'),'Désactiver les statistiques');
    assert.equal(await page.evaluate(()=>siteConsent.allowsCalendly()),false);
    assert.deepEqual(events[0],{page:'p01',action:'view',site:7,local:7,source:'direct',screen:'large'});
    await page.reload();
    await page.locator('[data-offer=bon-cadeau]').press('Enter');
    await page.waitForURL(/accompagnement/);
    await page.click('[data-offer=bon-cadeau]');
    await page.waitForURL(/contact/);
    await page.waitForTimeout(200);

    assert.deepEqual(events.map(x=>x.action),['view','view','cadeau','view','commande','view']);
    assert.equal(events[1].local,0);
    assert.equal(events[3].local,7);
    assert.equal(events[3].site,0);
    await page.evaluate(()=>{let k='ac_stats_counts_v1',s=JSON.parse(localStorage[k]);s.last-=1900000;localStorage[k]=JSON.stringify(s)});
    await page.goto(site);
    await page.waitForTimeout(200);
    assert.deepEqual(events.at(-1),{page:"p01",action:"view",site:4,local:4,source:'direct',screen:'large'});
    await page.click('[data-stats-toggle]');
    assert.equal(await page.innerText('[data-stats-toggle]'),'Réactiver les statistiques');
    assert.equal(await page.evaluate(()=>localStorage.getItem('ac_stats_counts_v1')),null);
    await page.reload();
    await page.click('#manage-cookies');
    await page.click('[data-calendar=yes]');
    await page.reload();
    assert.equal(await page.evaluate(()=>siteConsent.allowsCalendly()),true);
    await page.click('#manage-cookies');
    await page.click('[data-calendar=no]');
    await page.click('[data-offer=envol]');
    await page.waitForURL(/accompagnement/);
    await page.goto(site);
    assert.equal(events.length,7);
    await admin.reload();
    await admin.waitForSelector('#report');
    const totals=()=>admin.locator('.card strong').allTextContents();
    assert.deepEqual(await totals(),['1','2','5','2']);
    await admin.click('#today');
    assert.deepEqual(await totals(),['1','2','5','2']);
    await admin.click('#reset-day');
    await admin.click('#pages tr:first-child button');
    assert.match(await admin.innerText('#actions'),/Découvrir le bon cadeau/);
    const download=admin.waitForEvent('download');
    await admin.click('#csv');
    const csv=fs.readFileSync(await (await download).path(),'utf8');
    assert(csv.includes('"Tout le site";"1";"2";"5";"2"'));
    assert.equal(csv.split('\n').length,19);
    // Second parcours sur mobile. Le bouton Calendly est compté même si la fenêtre est refusée.
    await page.setViewportSize({width:375,height:812});
    await page.click('[data-stats-toggle]');
    await page.click('[data-offer=envol]');
    await page.waitForURL(/accompagnement/);
    await page.click('[data-offer=envol]');
    await page.waitForURL(/contact/);
    await page.locator('[data-calendly-trigger]').first().evaluate(button=>button.click());
    await page.fill('#contact-nom','Nom fictif');
    await page.click('#formulaire button[type=submit]');
    await page.waitForTimeout(300);
    assert.deepEqual(events.slice(7).map(e=>e.action),['view','envol','view','contact-envol','view','rdv','form']);
    assert.equal(events[7].screen,'small');
    for(const event of events.filter(e=>e.action!=='view')) {
      assert.deepEqual(Object.keys(event),['page','action']);
    }
    // Nouveau jour du même mois, puis nouveau mois, simulés uniquement dans le navigateur.
    const currentDay = await page.evaluate(()=>JSON.parse(localStorage.ac_stats_counts_v1).day);
    for(const [oldDay,expected] of [[currentDay.slice(0,7)+'-00',1],['2020-01-01',3]]) {
      await page.evaluate(old=>{
        const state = JSON.parse(localStorage.ac_stats_counts_v1);
        state.day = old;
        localStorage.ac_stats_counts_v1 = JSON.stringify(state);
      },oldDay);
      const measured = page.waitForResponse(r=>r.url()===stats+'/collect.php');
      await page.reload();
      assert.equal((await measured).status(),204);
      assert.deepEqual(events.at(-1),{page:'p05',action:'view',site:expected,local:expected});
    }
    // Vérifier les refus antérieurs et les signaux d’opposition du navigateur.
    for(const [key,value] of [
      ['ac_cookie_choice_stats_v1','refused'], ['ac_cookie_choice_stats_v1','external'],
      ['ac_cookie_choice','refused'], ['ac_cookie_choice','external'],
      ['globalPrivacyControl',true], ['doNotTrack','1'], ['storageBlocked',true]
    ]) {
      const other = await browser.newPage();
      let count = 0;
      other.on("pageerror",err=>errors.push(err.message));
      await other.route('**/*', route=>{
        const url=route.request().url();
        if(url.startsWith(stats+'/collect')) count++;
        return url.startsWith(site+'/') ? route.continue() : route.abort();
      });
      await other.addInitScript(([k,v])=>{
        if(k.startsWith('ac_')) localStorage.setItem(k,v);
        else if(k==='storageBlocked') Object.defineProperty(window,'localStorage',{get(){throw new Error('blocked')}});
        else Object.defineProperty(navigator,k,{value:v});
      },[key,value]);
      await other.goto(site+'/politique-confidentialite/');
      assert.equal(await other.locator('[data-stats-toggle]').count(),2);
      assert.equal(await other.locator('[data-stats-toggle]').first().isDisabled(),!key.startsWith('ac_'));
      await other.goto(site);
      await other.click('[data-offer=bon-cadeau]');
      await other.waitForURL(/accompagnement/);
      assert.equal(count,0,key);
      await other.close();
    }
    await admin.click('.logout');
    await admin.waitForSelector('#password');
    assert.equal((await admin.request.get(stats+'/report.php')).status(),401);
    assert.deepEqual(errors,[]);
    console.log("OK auth, default stats, opt-out, legacy choices, DNT/GPC, blocked storage, counters, navigation, daily and monthly dashboard, CSV and logout");
}finally{await browser.close()}
})().catch(err=>{console.error(err);process.exit(1)})
