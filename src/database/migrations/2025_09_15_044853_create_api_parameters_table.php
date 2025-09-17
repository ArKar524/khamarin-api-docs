<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('api_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_list_register_id')->constrained()->cascadeOnDelete();
            $table->string('name');               // param name
            $table->enum('in', ['query', 'header', 'path', 'cookie', 'body']);
            $table->string('type')->nullable();   // string, int, object, etc.
            $table->boolean('required')->default(false);
            $table->text('example')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_parameters');
    }
};
