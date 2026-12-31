<?php
namespace App\\Models;
use Illuminate\\Database\\Eloquent\\Model;
class SparePart extends Model {
 protected $fillable=['supplier_id','sku','name','description','category','unit','stock_quantity','reorder_level','unit_price','currency','is_active'];
 protected function casts():array{return ['stock_quantity'=>'integer','reorder_level'=>'integer','unit_price'=>'decimal:2','is_active'=>'boolean'];}
 public function supplier(){return $this->belongsTo(User::class,'supplier_id');}
}
