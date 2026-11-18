<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_image_files', function (Blueprint $table): void {
            $table->foreignId('product_image_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('mime_type', 64);
            $table->longText('contents');
        });

        if (DB::getDriverName() === 'pgsql') {
            // Supabase's Data API must not expose photos for inactive products.
            DB::statement('ALTER TABLE product_image_files ENABLE ROW LEVEL SECURITY');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_image_files');
    }
};
