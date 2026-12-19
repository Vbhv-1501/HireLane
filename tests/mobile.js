// Run on an isolated fresh demo only.
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.BROWSER||'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 const baseURL='http://127.0.0.1:8080/';
 try{
  const failures=[];
  async function session(role,paths){
   const page=await browser.newPage({baseURL,viewport:{width:360,height:800},hasTouch:true});
   page.setDefaultTimeout(5000);
   page.on('pageerror',err=>failures.push(err.message));
   if(role){
    await page.goto(role==='admin'?'/stafflogin':'/login');
    await page.fill('[name=email]',role+'@example.test');
    await page.fill('[name=password]','Demo@12345');
    await page.locator('form button.primary').first().click();
   }
   for(const path of paths){
    const response=await page.goto('/'+path);
    assert.equal(response.status(),200,path);
    assert.equal(await page.locator('.wrap.error').count(),0,path);
    assert.ok(!(await page.innerText('body')).includes('Access denied'),path);
    await page.evaluate(()=>document.fonts.ready);
    for(const width of [320,360,390,768,1360]){
     await page.setViewportSize({width,height:850});
     const excess=await page.evaluate(()=>document.documentElement.scrollWidth-innerWidth);
     if(excess>1)failures.push([role,path,width,excess,await page.evaluate(()=>Array.from(document.querySelectorAll('body *')).filter(x=>x.getBoundingClientRect().right>innerWidth+1).slice(0,4).map(x=>x.className||x.tagName))]);
    }
   }
   await page.setViewportSize({width:360,height:800});
   return page;
  }
  const guest=await session('', ['jobs','jobs/1','pricing','register','login','companies','jobs?mode[]=Remote&exp[]=1%E2%80%933+years']);
  assert.ok((await guest.locator('.job').count())>0);
  const s=await session('seeker',['hub','portfolio','profile','security','tools','inbox','jobs/1']);
  await s.setInputFiles('[name=cv]',{name:'test.pdf',mimeType:'application/pdf',buffer:Buffer.from('%PDF-1.4 synthetic')});
  await s.getByText('Submit application',{exact:true}).click();
  await s.waitForURL('**/thread?id=1');
  const h=await session('employer',['manage','edit','security','chat?id=2','talent','pricing','billing','candidate?id=2','apps','apps?view=board','thread?id=1']);
  assert.ok((await h.innerText('body')).includes('Subscribe to unlock CVs'));
  assert.ok(!(await h.innerText('body')).includes('seeker@example.test'));
  await h.goto('/apps?view=board');
  await h.selectOption('[name=stage]:is(.hiringBoard select)','Shortlisted');
  await h.getByRole('button',{name:'Move',exact:true}).click();
  assert.equal(await h.locator('[data-drop="Shortlisted"] article').count(),1);
  const a=await session('admin',['admin','admin?tab=Content','admin?tab=Jobs','admin?tab=Payments','admin?tab=Plans','admin?tab=Subscriptions']);
  const box=a.locator('details').filter({hasText:'Pixelcraft'}).first();
  await box.locator('summary').first().click();
  const form=box.locator('form').filter({has:a.locator('[name=received]')});
  await form.locator('[name=plan]').selectOption('2');
  await form.locator('[name=reference]').fill('SYNTHETIC-01');
  await form.locator('[name=received]').check();
  await form.getByRole('button').click();
  await h.goto('/thread?id=1');
  const [download]=await Promise.all([h.waitForEvent('download'),h.getByText('Unlock CV · 1 credit').click()]);
  assert.equal(await download.failure(),null);
  await h.reload();
  assert.ok((await h.innerText('body')).includes('seeker@example.test'));
  assert.equal((await h.request.get('/?p=cv&id=1')).headers()['content-type'],'application/octet-stream');
  await h.goto('/billing');
  assert.ok((await h.innerText('body')).includes('19 of 20 remaining'));
  assert.deepEqual(failures,[]);
  console.log('PASS responsive layouts, application, mobile board, manual payment, unlock, repeat download and usage');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
