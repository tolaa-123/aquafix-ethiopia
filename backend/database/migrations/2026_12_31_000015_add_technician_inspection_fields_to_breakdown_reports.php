<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{
  $columns=['technician_diagnosis','repair_actions','parts_used','technician_notes','inspected_at'];
  foreach($columns as $column){
   if(!Schema::hasColumn('breakdown_reports',$column)){
    Schema::table('breakdown_reports',function(Blueprint $table) use ($column){
     if($column==='inspected_at')$table->timestamp($column)->nullable();
     else $table->text($column)->nullable();
    });
   }
  }
 }
 public function down():void{
  $columns=['technician_diagnosis','repair_actions','parts_used','technician_notes','inspected_at'];
  foreach($columns as $column)if(Schema::hasColumn('breakdown_reports',$column))Schema::table('breakdown_reports',fn(Blueprint $table)=>$table->dropColumn($column));
 }
};
