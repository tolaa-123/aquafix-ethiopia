<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\WaterPoint;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class WaterPointController extends Controller {
 public function index(Request $r){
  $q=WaterPoint::query()->with('creator:id,name')->latest();
  if($r->user()->role==='supervisor'){
   $organization=$r->user()->organization;
   if(!$organization||!$organization->is_active||!$organization->woreda)$q->whereRaw('1 = 0');
   else $q->where('woreda',$organization->woreda)->when($organization->region,fn($point)=>$point->where('region',$organization->region))->when($organization->zone,fn($point)=>$point->where('zone',$organization->zone));
  }
  if($r->user()->role==='community')$q->where('created_by',$r->user()->id);
  return response()->json($q->paginate(20));
 }
 public function store(Request $r){
  abort_if($r->user()->role==='supplier',403);
  $d=$r->validate(['name'=>['required','string','max:160'],'region'=>['required','string','max:100'],'zone'=>['nullable','string','max:100'],'woreda'=>['required','string','max:100'],'kebele'=>['nullable','string','max:100'],'scheme_type'=>['required','in:hand_pump,solar_pump,gravity,deep_well,other'],'latitude'=>['nullable','numeric','between:-90,90'],'longitude'=>['nullable','numeric','between:-180,180']]);
  if($r->user()->role==='supervisor'){
   $organization=$r->user()->organization;
   abort_unless($organization&&$organization->is_active&&$organization->woreda===$d['woreda']&&(!$organization->region||$organization->region===$d['region'])&&(!$organization->zone||$organization->zone===($d['zone']??null)),403);
  }
  $point=WaterPoint::create($d+['public_id'=>'AFW-'.Str::upper(Str::random(8)),'created_by'=>$r->user()->id]);
  return response()->json(['water_point'=>$point],201);
 }
 public function show(Request $r,WaterPoint $waterPoint){
  abort_if($r->user()->role==='community'&&$waterPoint->created_by!==$r->user()->id,403);
  return response()->json(['water_point'=>$waterPoint->load('creator:id,name')]);
 }
}
