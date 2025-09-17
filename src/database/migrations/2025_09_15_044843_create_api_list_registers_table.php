<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('api_list_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_provider_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint_url'); 
            $table->enum('http_method', [
                'GET','POST','PUT','DELETE','PATCH','OPTIONS','HEAD'
            ]);
            $table->text('description')->nullable();
            $table->longText('body_data')->nullable();
            $table->longText('response_example')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_deprecated')->default(false);
            $table->timestamps();
        
            // Short, custom index name
            $table->unique(['endpoint_url', 'http_method', 'api_provider_id'], 'api_list_unique');
        });
        
    }

    public function down(): void
    {
        Schema::dropIfExists('api_list_registers');
    }
};
