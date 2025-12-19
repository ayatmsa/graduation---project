<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('procedure_photos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('visit_id');

            $table->enum('type', ['before','after','xray','report','other'])->default('other');
            $table->string('file_path', 255);
            $table->string('caption', 190)->nullable();

            $table->unsignedInteger('uploaded_by')->nullable();
            $table->timestamps();

            $table->foreign('visit_id')->references('id')->on('visits')->onDelete('cascade');

            // uploaded_by optional
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['visit_id','type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procedure_photos');
    }
};
