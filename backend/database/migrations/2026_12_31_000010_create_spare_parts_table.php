<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{if(!Schema::hasTable('spare_parts'))Schema::create('spare_parts',function(Blueprint $t){$t->id();$t->foreignId('supplier_id')->constrained('users')->cascadeOnDelete();$t->string('sku',60);$t->string('name',160);$t->text('description')->nullable();$t->string('category',80)->default('general');$t->string('unit',30)->default('piece');$t->unsignedInteger('stock_quantity')->default(0);$t->unsignedInteger('reorder_level')->default(0);$t->decimal('unit_price',12,2)->default(0);$t->string('currency',3)->default('ETB');$t->boolean('is_active')->default(true)->index();$t->timestamps();$t->unique(['supplier_id','sku']);$t->index(['category','is_active']);});}
 public function down():void{Schema::dropIfExists('spare_parts');}
};
