<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{if(!Schema::hasTable('parts_requests'))Schema::create('parts_requests',function(Blueprint $t){$t->id();$t->string('request_code',24)->unique();$t->foreignId('requested_by')->constrained('users')->cascadeOnDelete();$t->foreignId('supplier_id')->nullable()->constrained('users')->nullOnDelete();$t->foreignId('spare_part_id')->nullable()->constrained('spare_parts')->nullOnDelete();$t->string('part_name',160);$t->unsignedInteger('quantity');$t->text('notes')->nullable();$t->string('status',24)->default('pending')->index();$t->decimal('quoted_price',12,2)->nullable();$t->text('supplier_notes')->nullable();$t->timestamps();$t->index(['requested_by','created_at']);});}
 public function down():void{Schema::dropIfExists('parts_requests');}
};
