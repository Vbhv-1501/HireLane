// Offline fallback only. Never put account pages, documents or API responses in a cache.
self.addEventListener('fetch', event => {
 if(event.request.mode!=='navigate'||event.request.method!=='GET')return;
 event.respondWith(fetch(event.request).catch(()=>new Response(
  '<meta name="viewport" content="width=device-width,initial-scale=1"><title>HireLane</title><h1>HireLane</h1><p>You are offline. Reconnect and reload to continue.</p><a href="">Retry</a>',
  {headers:{'Content-Type':'text/html;charset=utf-8'},status:503}
 )));
});
