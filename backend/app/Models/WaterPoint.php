<?php
namespace App\\Models;
use Illuminate\\Database\\Eloquent\\Model;
class WaterPoint extends Model {
 protected $fillable=['public_id','name','region','zone','woreda','kebele','scheme_type','latitude','longitude','status','created_by'];
 protected function casts():array{return ['latitude'=>'decimal:7','longitude'=>'decimal:7'];}
 public function creator(){return $this->belongsTo(User::class,'created_by');}
 public function breakdownReports(){return $this->hasMany(BreakdownReport::class);}
}
