<?php
// Stable negative IDs keep previews separate from actual jobs and employers.
function sampleOpenings(){
 $roles=[
 ['Prism Quay','Product Designer','Bengaluru','Hybrid',2,12,18,'Figma, Prototyping, UX Research','Redesign the first week of a team workspace. Interview new users, prototype a simpler setup flow and measure where people still get stuck. Bring a case study that shows what changed after testing.'],
 ['Orbit Finch','Frontend Developer','Remote','Remote',1,8,14,'React, TypeScript, CSS','Build a dashboard that helps small stores track shipments. Pair with a designer to make the order table usable with a keyboard and on narrow screens. Write component tests for empty and delayed orders.'],
 ['Stackmoss','PHP Developer','Mumbai','Hybrid',3,14,22,'PHP, Laravel, MySQL','Build scheduling tools for independent clinics. Improve slow calendar queries, add automated tests for conflicting bookings and document API changes for the mobile team.'],
 ['Mint Relay','Customer Success Associate','Delhi','On-site',0,4,7,'Communication, CRM, Excel','Guide merchants through their first inventory upload. Answer customer questions, record recurring problems in the CRM and write a short guide for the most common setup issue. Fresh graduates are welcome.'],
 ['Plotbeam','Data Analyst','Pune','Hybrid',2,9,15,'SQL, Python, Power BI','Investigate why delivery times vary across regions. Check order data for missing timestamps, build a weekly performance report and explain the findings to operations managers.'],
 ['Kite Circuit','QA Engineer','Hyderabad','Remote',1,6,11,'Playwright, API Testing, SQL','Test classroom software on mobile and desktop. Reproduce issues reported by teachers, write clear bug reports and automate checks for assignment submission and grading.'],
 ['Coral Index','Content Marketing Intern','Chennai','Hybrid',0,1.8,2.4,'Copywriting, SEO, Analytics','Join a three-month editorial internship. Turn customer interviews into practical articles, prepare social posts and track which topics bring readers back. Include two writing samples from coursework or personal projects.'],
 ['Violet Foundry','Operations Coordinator','Gurugram','On-site',0,4.5,6.5,'Google Sheets, Logistics, Vendor Management','Coordinate orders between local makers and retail partners. Maintain a dispatch tracker, follow up on delayed deliveries and reconcile stock counts each Friday. Spreadsheet experience from a student club counts.']
 ];
 $jobs=[];
 foreach($roles as $index=>$row){
  $id=-1-$index;
  $jobs[$id]=array_combine(['company','title','city','mode','exp','pay','ceiling','skills','details'],$row)
    +['id'=>$id,'owner'=>$id,'sample'=>true,'kind'=>$id===-7?'Internship':'Full-time','verified'=>0,'promoted'=>0,
      'extra'=>'','industry'=>'','website'=>'','bio'=>'Fictional company for this sample listing.','total'=>1];
 }
 $jobs[-7]+= ['low_inr'=>180000,'high_inr'=>240000,'unit'=>'Monthly stipend INR'];
 $order=array_keys($jobs);
 if(!isset($_SESSION['sampleOrder'])||count($_SESSION['sampleOrder'])!==count($order)){
  shuffle($order);$_SESSION['sampleOrder']=$order;
 }
 return array_replace(array_fill_keys($_SESSION['sampleOrder'],null),$jobs);
}

function sampleLogo($id){
 $marks=[
  -1=>['#243dca','<path d="M32 8 57 53H7Z" fill="#88dfff"/><path d="M32 8 36 53H7Z" fill="white"/><path d="M32 32 44 53H20Z" fill="#243dca"/>'],
  -2=>['#152748','<ellipse cx="32" cy="32" rx="26" ry="12" transform="rotate(-38 32 32)" stroke="#fff" stroke-width="4" fill="none"/><circle cx="32" cy="32" r="10" fill="#ffb23e"/><circle cx="51" cy="15" r="5" fill="#fff"/>'],
  -3=>['#124d42','<path d="M9 40 32 51 55 40V48L32 59 9 48Z" fill="#75c996"/><path d="M9 27 32 38 55 27V35L32 46 9 35Z" fill="#d3ffa9"/><path d="M9 20 32 9 55 20 32 31Z" fill="white"/>'],
  -4=>['#b1f4da','<path d="M12 48V16L32 36 52 16V48" fill="none" stroke="#075c51" stroke-width="9" stroke-linejoin="round"/>'],
  -5=>['#ffcf54','<path d="M12 48V33H21V48ZM27 48V23H36V48ZM42 48V12H51V48Z" fill="#202442"/>'],
  -6=>['#0976a4','<path d="M9 26 38 7 55 24 36 54Z" fill="#fff"/><path d="M38 7 36 54 55 24Z" fill="#73e3ed"/><path d="M9 26 55 24 36 54Z" fill="#082d60" opacity=".36"/>'],
  -7=>['#e34c42','<path d="M46 18a20 20 0 1 0 0 28" stroke="#ffede0" stroke-width="10" fill="none"/><circle cx="38" cy="32" r="6" fill="#ffcc4a"/>'],
  -8=>['#602bc2','<path d="M7 13H22L37 51H24Z" fill="#fff"/><path d="M42 13H57L40 51H25Z" fill="#c4a2ff"/>']
 ];
 [$color,$mark]=$marks[$id];
 return '<svg class="logo real" width="48" height="48" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="15" fill="'.$color.'"/>'.$mark.'</svg>';
}
