<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\Request;
class OrganizationController extends Controller {
 public function index(Request $r){
  $q=Organization::query()->with('creator:id,name')->latest();
  if($r->filled('search')){$term=trim((string)$r->string('search'));$q->where(fn($b)=>$b->where('name','like',"%{$term}%")->orWhere('region','like',"%{$term}%")->orWhere('woreda','like',"%{$term}%"));}
  if($r->filled('type'))$q->where('type',$r->string('type'));
  return response()->json($q->paginate(25)->withQueryString());
 }
 public function store(Request $r){
  $d=$r->validate(['name'=>['required','string','max:160'],'type'=>['required','in:woreda_office,washco,supplier,ngo,other'],'region'=>['nullable','string','max:100'],'zone'=>['nullable','string','max:100'],'woreda'=>['nullable','string','max:100'],'contact_name'=>['nullable','string','max:120'],'email'=>['nullable','email','max:190'],'phone'=>['nullable','string','max:25'],'is_active'=>['sometimes','boolean']]);
  return response()->json(['organization'=>Organization::create($d+['is_active'=>true,'created_by'=>$r->user()->id])],201);
 }
 public function update(Request $r,Organization $organization){
  $d=$r->validate(['name'=>['sometimes','required','string','max:160'],'type'=>['sometimes','required','in:woreda_office,washco,supplier,ngo,other'],'region'=>['sometimes','nullable','string','max:100'],'zone'=>['sometimes','nullable','string','max:100'],'woreda'=>['sometimes','nullable','string','max:100'],'contact_name'=>['sometimes','nullable','string','max:120'],'email'=>['sometimes','nullable','email','max:190'],'phone'=>['sometimes','nullable','string','max:25'],'is_active'=>['sometimes','boolean']]);
  $organization->update($d);return response()->json(['organization'=>$organization->fresh()]);
 }
}
