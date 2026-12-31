<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PartsRequest extends Model {
 protected $fillable=['request_code','requested_by','supplier_id','spare_part_id','part_name','quantity','notes','status','quoted_price','supplier_notes'];
 protected function casts():array{return ['quantity'=>'integer','quoted_price'=>'decimal:2'];}
 public function requester(){return $this->belongsTo(User::class,'requested_by');}
 public function supplier(){return $this->belongsTo(User::class,'supplier_id');}
 public function sparePart(){return $this->belongsTo(SparePart::class);}
}
