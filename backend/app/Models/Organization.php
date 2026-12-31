<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Organization extends Model {
 protected $fillable=['name','type','region','zone','woreda','contact_name','email','phone','is_active','created_by'];
 protected function casts():array{return ['is_active'=>'boolean'];}
 public function creator(){return $this->belongsTo(User::class,'created_by');}
}
