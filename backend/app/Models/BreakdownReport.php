<?php
namespace App\\Models;
use Illuminate\\Database\\Eloquent\\Model;
class BreakdownReport extends Model {
 protected $fillable=['report_code','water_point_id','reported_by','assigned_to','issue_type','description','priority','status','supervisor_notes'];
 public function waterPoint(){return $this->belongsTo(WaterPoint::class);}
 public function reporter(){return $this->belongsTo(User::class,'reported_by');}
 public function technician(){return $this->belongsTo(User::class,'assigned_to');}
}
