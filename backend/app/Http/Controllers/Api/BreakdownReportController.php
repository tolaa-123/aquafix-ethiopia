<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\BreakdownReport;
use App\Models\WaterPoint;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class BreakdownReportController extends Controller {
 public function index(Request $r){
  $q=BreakdownReport::with(['waterPoint','reporter:id,name','technician:id,name'])->latest();
  if($r->user()->role==='community')$q->where('reported_by',$r->user()->id);
  if($r->user()->role==='technician')$q->where('assigned_to',$r->user()->id);
  if($r->user()->role==='supervisor'){
   $organization=$r->user()->organization;
   if(!$organization||!$organization->is_active||!$organization->woreda)$q->whereRaw('1 = 0');
   else $q->whereHas('waterPoint',fn($point)=>$point->where('woreda',$organization->woreda)->when($organization->region,fn($q)=>$q->where('region',$organization->region))->when($organization->zone,fn($q)=>$q->where('zone',$organization->zone)));
  }
  if($r->user()->role==='supplier')abort(403);
  return response()->json($q->paginate(20));
 }
 public function store(Request $r){
  abort_unless(in_array($r->user()->role,['community','supervisor','administrator'],true),403);
  $d=$r->validate(['water_point_id'=>['required','exists:water_points,id'],'issue_type'=>['required','string','max:80'],'description'=>['required','string','min:10','max:5000'],'priority'=>['required','in:low,medium,high,critical']]);
  $point=WaterPoint::findOrFail($d['water_point_id']);
  abort_if($r->user()->role==='community'&&$point->created_by!==$r->user()->id,403);
  if($r->user()->role==='supervisor'){
   $organization=$r->user()->organization;
   abort_unless($organization&&$organization->is_active&&$organization->woreda===$point->woreda&&(!$organization->region||$organization->region===$point->region)&&(!$organization->zone||$organization->zone===$point->zone),403);
  }
  $report=BreakdownReport::create($d+['report_code'=>'AFR-'.Str::upper(Str::random(8)),'reported_by'=>$r->user()->id,'status'=>'submitted']);
  return response()->json(['report'=>$report->load('waterPoint')],201);
 }
 public function show(Request $r,BreakdownReport $breakdownReport){
  $this->authorizeView($r,$breakdownReport);
  return response()->json(['report'=>$breakdownReport->load(['waterPoint','reporter:id,name','technician:id,name'])]);
 }
 public function update(Request $r,BreakdownReport $breakdownReport){
  $role=$r->user()->role;
  abort_unless(in_array($role,['administrator','supervisor'],true)||($role==='technician'&&$breakdownReport->assigned_to===$r->user()->id),403);
  if($role==='supervisor')$this->authorizeSupervisorScope($r,$breakdownReport);
  $d=$r->validate(['status'=>['sometimes','in:under_review,assigned,in_progress,resolved,rejected'],'priority'=>['sometimes','in:low,medium,high,critical'],'assigned_to'=>['sometimes','nullable','exists:users,id'],'supervisor_notes'=>['sometimes','nullable','string','max:3000'],'technician_diagnosis'=>['sometimes','nullable','string','max:5000'],'repair_actions'=>['sometimes','nullable','string','max:5000'],'parts_used'=>['sometimes','nullable','string','max:3000'],'technician_notes'=>['sometimes','nullable','string','max:3000']]);
  if($role==='technician'&&isset($d['status'])&&!in_array($d['status'],['in_progress'],true))abort(403,'Technicians can update progress but cannot verify or close a repair.');
  if($role==='technician')abort_if(count(array_diff(array_keys($d),['status','technician_diagnosis','repair_actions','parts_used','technician_notes']))>0,403,'Technicians may update repair progress and inspection details only.');
  else abort_if(count(array_intersect(array_keys($d),['technician_diagnosis','repair_actions','parts_used','technician_notes']))>0,403,'Only the assigned technician can record inspection details.');
  $inspectionFields=['technician_diagnosis','repair_actions','parts_used','technician_notes'];
  $hasInspectionData=count(array_intersect(array_keys($d),$inspectionFields))>0;
  if($role==='technician'&&$hasInspectionData){
   abort_unless(in_array($breakdownReport->status,['assigned','in_progress'],true),422,'Inspection details can only be recorded for an active assignment.');
   $d['inspected_at']=now();
   if(!isset($d['status']))$d['status']='in_progress';
  }

  $nextAssignee=array_key_exists('assigned_to',$d)?$d['assigned_to']:$breakdownReport->assigned_to;
  $nextStatus=$d['status']??$breakdownReport->status;
  if(in_array($nextStatus,['assigned','in_progress'],true))abort_unless($nextAssignee,422,'Assign an active technician before marking a repair assigned or in progress.');
  if(isset($d['assigned_to'])){$target=\App\Models\User::findOrFail($d['assigned_to']);abort_unless($target->role==='technician'&&$target->is_active,422,'Assignee must be an active technician.');if($role==='technician')abort(403);if($role==='supervisor')abort_unless($target->organization_id===$r->user()->organization_id,403,'Technician must belong to your assigned organization.');}
  $breakdownReport->update($d);
  return response()->json(['report'=>$breakdownReport->fresh()->load(['waterPoint','reporter:id,name','technician:id,name'])]);
 }
 private function authorizeSupervisorScope(Request $r,BreakdownReport $report):void{
  $organization=$r->user()->organization;
  abort_unless($organization&&$organization->is_active&&$organization->woreda&&$report->waterPoint&&$report->waterPoint->woreda===$organization->woreda&&(!$organization->region||$report->waterPoint->region===$organization->region)&&(!$organization->zone||$report->waterPoint->zone===$organization->zone),403);
 }
 private function authorizeView(Request $r,BreakdownReport $report):void{
  $u=$r->user();if($u->role==='administrator')return;
  if($u->role==='supervisor'){$this->authorizeSupervisorScope($r,$report);return;}
  if($u->role==='community'&&$report->reported_by===$u->id)return;
  if($u->role==='technician'&&$report->assigned_to===$u->id)return;
  abort(403);
 }
}
