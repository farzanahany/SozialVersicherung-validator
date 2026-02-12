<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('validations', function (Blueprint $table) {
            $table->id();

            $table->string('svnr', 10);
            $table->string('dob', 10);        // TT.MM.JJJJ
            $table->boolean('is_valid');
            $table->text('qr_payload');       // Text/JSON, der im QR steckt

            $table->timestamps();

            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('validations');
    }
};