<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rag_documents')) {
            Schema::create('rag_documents', function (Blueprint $table) {
                $table->id();
                $table->string('doc_id', 64)->unique();
                $table->string('filename', 255);
                $table->string('machine_name', 150)->nullable()->index();
                $table->unsignedInteger('chunk_count')->default(0);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('extension', 16)->nullable();
                $table->string('uploaded_by', 120)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('rag_chunks')) {
            Schema::create('rag_chunks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rag_document_id')->constrained('rag_documents')->cascadeOnDelete();
                $table->string('machine_name', 150)->nullable()->index();
                $table->unsignedInteger('page_number')->nullable();
                $table->unsignedInteger('chunk_index')->default(0);
                $table->longText('content');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rag_chunks');
        Schema::dropIfExists('rag_documents');
    }
};
