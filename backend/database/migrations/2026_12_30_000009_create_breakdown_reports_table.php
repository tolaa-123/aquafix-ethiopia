<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{if(!Schema::hasTable('breakdown_reports'))Schema::create('breakdown_reports',function(Blueprint $t){$t->id();$t->string('report_code',24)->unique();$t->foreignId('water_point_id')->constrained()->cascadeOnDelete();$t->foreignId('reported_by')->constrained('users');$t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();$t->string('issue_type',80);$t->text('description');$t->string('priority',20)->default('medium')->index();$t->string('status',30)->default('submitted')->index();$t->text('supervisor_notes')->nullable();$t->timestamps();$t->index(['water_point_id','created_at']);});}
 public function down():void{Schema::dropIfExists('breakdown_reports');}
};
