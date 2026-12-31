<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\PartsRequest;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class PartsRequestController extends Controller {
 public function index(Request $r){
  $q=PartsRequest::query()->with(['requester:id,name','supplier:id,name','sparePart:id,name,sku'])->latest();
  if($r->user()->role==='technician')$q->where('requested_by',$r->user()->id);
  elseif($r->user()->role==='supplier')$q->where(fn($b)=>$b->whereNull('supplier_id')->orWhere('supplier_id',$r->user()->id));
  elseif(!in_array($r->user()->role,['administrator','supervisor'],true))abort(403);
  return response()->json($q->paginate(25));
 }
 public function store(Request $r){
  abort_unless($r->user()->role==='technician',403);
  $d=$r->validate(['spare_part_id'=>['nullable','exists:spare_parts,id'],'part_name'=>['required','string','max:160'],'quantity'=>['required','integer','min:1','max:100000'],'notes'=>['nullable','string','max:2000']]);
  if(!empty($d['spare_part_id'])){$part=SparePart::where('is_active',true)->findOrFail($d['spare_part_id']);}
  $request=PartsRequest::create($d+['request_code'=>'PQR-'.Str::upper(Str::random(8)),'requested_by'=>$r->user()->id,'status'=>'pending']);
  return response()->json(['parts_request'=>$request->load(['requester:id,name','sparePart'])],201);
 }
 public function update(Request $r,PartsRequest $partsRequest){
  $role=$r->user()->role;$d=[];
  if($role==='supplier'){
   abort_if($partsRequest->supplier_id!==null&&$partsRequest->supplier_id!==$r->user()->id,403);
   $d=$r->validate(['status'=>['required','in:quoted,rejected,fulfilled'],'quoted_price'=>['required_if:status,quoted','nullable','numeric','min:0','max:9999999999'],'supplier_notes'=>['nullable','string','max:2000']]);
   if($d['status']==='fulfilled'){
    abort_unless($partsRequest->supplier_id===$r->user()->id&&$partsRequest->status==='approved',422,'Only an approved order assigned to your supplier account can be marked fulfilled.');
    unset($d['quoted_price']);
   }else{
    abort_unless($partsRequest->status==='pending',422,'Only pending requests can receive a supplier quotation.');
    $d['supplier_id']=$r->user()->id;
   }
  }elseif($role==='technician'){
   abort_unless($partsRequest->requested_by===$r->user()->id,403);
   $d=$r->validate(['status'=>['required','in:approved,rejected']]);
   abort_unless($partsRequest->status==='quoted',422,'Only quoted requests can be approved or rejected.');
  }elseif(in_array($role,['administrator','supervisor'],true)){
   $d=$r->validate(['status'=>['required','in:approved,rejected,fulfilled'],'supplier_id'=>['sometimes','nullable','exists:users,id']]);
   if(isset($d['supplier_id']))abort_unless(User::whereKey($d['supplier_id'])->where('role','supplier')->exists(),422,'Supplier account is invalid.');
  }else abort(403);
  $partsRequest->update($d);
  return response()->json(['parts_request'=>$partsRequest->fresh()->load(['requester:id,name','supplier:id,name','sparePart'])]);
 }
}
