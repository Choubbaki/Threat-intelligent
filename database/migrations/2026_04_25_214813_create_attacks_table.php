<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attacks', function (Blueprint $table) {
            $table->id();
            $table->string('ip');
            $table->string('country');
            $table->string('country_code', 2);
            $table->string('city');
            $table->float('latitude');
            $table->float('longitude');
            $table->enum('type', ['ssh_bruteforce', 'sql_injection', 'port_scan', 'http_flood', 'xss']);
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);
            $table->integer('port');
            $table->dateTime('timestamp');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attacks');
    }
};
