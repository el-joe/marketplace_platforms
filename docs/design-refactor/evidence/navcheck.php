<?php
// usage: php artisan tinker scratchpad/navcheck.php  — compares original vs regrouped admin nav per admin
use App\Models\Admin; use Illuminate\Support\Facades\Auth;
$svc = app(\App\Services\NavigationService::class);
$r = new ReflectionClass($svc);
$build = $r->getMethod('buildAdminNavigationGroups'); $build->setAccessible(true);
$filter = $r->getMethod('filterByPermissions'); $filter->setAccessible(true);
$out=[];
foreach (Admin::query()->limit(50)->get() as $admin) {
  Auth::guard('admin')->setUser($admin);
  foreach (['en','ar'] as $loc) { app()->setLocale($loc);
  $orig = $filter->invoke($svc, $build->invoke($svc));
  $new = $svc->adminNavigation();
  $key = fn($i)=>$i['route'].'|'.json_encode($i['route_params']??[]).'|'.$i['label'].'|'.($i['permission']??'');
  $o=[]; foreach($orig as $g) foreach($g['items'] as $i) $o[]=$key($i);
  $n=[]; foreach($new as $g) foreach($g['items'] as $i) $n[]=$key($i);
  $missing=array_diff(array_count_values($o), []) ; $miss=[];
  $nc=array_count_values($n); foreach(array_count_values($o) as $k=>$c) if(($nc[$k]??0)<$c) $miss[]=$k;
  $added=array_values(array_diff(array_keys($nc), array_keys(array_count_values($o))));
  $out[]=sprintf("%s %s roles=%s orig=%d new=%d missing=%d added=%s groups=%s", $admin->id, $loc, $admin->getRoleNames()->implode(','), count($o), count($n), count($miss), implode(';', array_map(fn($a)=>explode('|',$a)[0], $added)), count($new));
  if($miss) $out[]='  MISSING: '.implode(' , ',$miss);
}}
echo implode("\n",$out),"\n";
