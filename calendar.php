<?php
$a=application($id);$slot=one('SELECT * FROM interviews WHERE app=?',$id);
if(!$a||$a['stage']!=='Interview'||!$slot){http_response_code(403);exit;}
function icsText($v){return str_replace(["\\","\r","\n",";",","],["\\\\","","\\n","\\;","\\,"],$v);}
header('Content-Type: text/calendar; charset=utf-8');header('Content-Disposition: attachment; filename="interview.ics"');
echo implode("\r\n",['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Hirelane//Interviews//EN','BEGIN:VEVENT','UID:hirelane-'.$id.'@hirelane.local','SEQUENCE:'.$slot['version'],'DTSTAMP:'.gmdate('Ymd\THis\Z'),'DTSTART:'.gmdate('Ymd\THis\Z',$slot['starts']),'DTEND:'.gmdate('Ymd\THis\Z',$slot['starts']+1800),'SUMMARY:'.icsText($a['title'].' interview'),'LOCATION:'.icsText($slot['location']),'END:VEVENT','END:VCALENDAR','']);exit;
