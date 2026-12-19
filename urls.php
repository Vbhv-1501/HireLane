<?php
// Keep the existing page names internally so forms and access checks share the same routes.
const PAGE_PATHS=[
 'jobs','saved','companies','login','stafflogin','register','recover','confirm','pricing','blog',
 'hub','profile','portfolio','resume','apps','thread','invites','interviews','inbox','history',
 'manage','edit','companyedit','talent','pool','candidate','compare','team','billing','invoice',
 'document','chat','security','tools','support','admin'
];

function pageUrl(array $params){
 global $basePath;
 $page=$params['p']??'jobs';
 $id=$params['id']??'';
 $slug=$params['slug']??'';
 if(in_array($page,PAGE_PATHS,true))$path=$page;
 elseif(in_array($page,['job','company'],true)&&is_scalar($id)&&preg_match('/^-?[1-9][0-9]*$/D',(string)$id)){
  $path=($page==='job'?'jobs/':'companies/').str_replace('-','sample-',(string)$id);
  unset($params['id']);
 }elseif($page==='article'&&is_string($slug)&&preg_match('/^[a-z0-9-]+$/D',$slug)){
  $path='blog/'.$slug;
  unset($params['slug']);
 }else return $basePath.'?'.http_build_query($params);
 unset($params['p']);
 $query=http_build_query($params);
 return $basePath.$path.($query!==''?'?'.$query:'');
}

function cleanLinks($markup){
 return preg_replace_callback('~href="\?([^"#]*)(#[^"]*)?"~',static function($m){
  parse_str(html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8'),$params);
  return 'href="'.e(pageUrl($params)).($m[2]??'').'"';
 },$markup);
}
