<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\SparePart;
use Illuminate\Http\Request;
class SparePartController extends Controller {
 public function index(Request $r){
  $q=SparePart::query()->with('supplier:id,name')->latest();
  if($r->user()->role==='supplier')$q->where('supplier_id',$r->user()->id);
  else $q->where('is_active',true);
  if($r->filled('search')){$term=trim((string)$r->string('search'));$q->where(fn($b)=>$b->where('name','like',"%{$term}%")->orWhere('sku','like',"%{$term}%")->orWhere('category','like',"%{$term}%"));}
  if($r->filled('category'))$q->where('category',$r->string('category'));
  return response()->json($q->paginate(25)->withQueryString());
 }
 public function store(Request $r){
  abort_unless($r->user()->role==='supplier',403);
  $d=$r->validate(['sku'=>['required','string','max:60'],'name'=>['required','string','max:160'],'description'=>['nullable','string','max:3000'],'category'=>['required','string','max:80'],'unit'=>['required','string','max:30'],'stock_quantity'=>['required','integer','min:0'],'reorder_level'=>['required','integer','min:0'],'unit_price'=>['required','numeric','min:0','max:9999999999'],'currency'=>['required','in:ETB,USD'],'is_active'=>['sometimes','boolean']]);
  $part=SparePart::create($d+['supplier_id'=>$r->user()->id]);
  return response()->json(['spare_part'=>$part],201);
 }
 public function update(Request $r,SparePart $sparePart){
  abort_unless($r->user()->role==='supplier'&&$sparePart->supplier_id===$r->user()->id,403);
  $d=$r->validate(['sku'=>['sometimes','required','string','max:60'],'name'=>['sometimes','required','string','max:160'],'description'=>['sometimes','nullable','string','max:3000'],'category'=>['sometimes','required','string','max:80'],'unit'=>['sometimes','required','string','max:30'],'stock_quantity'=>['sometimes','required','integer','min:0'],'reorder_level'=>['sometimes','required','integer','min:0'],'unit_price'=>['sometimes','required','numeric','min:0','max:9999999999'],'currency'=>['sometimes','required','in:ETB,USD'],'is_active'=>['sometimes','boolean']]);
  $sparePart->update($d);return response()->json(['spare_part'=>$sparePart->fresh()]);
 }
}
