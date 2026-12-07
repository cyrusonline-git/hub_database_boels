<?php

use Illuminate\Database\Migrations\Migration;

/** Sleutel voor de interne koppelingen aanmaken (bestand buiten de websites), zodat de apps hem kunnen lezen. Zie InternSleutel. */
return new class extends Migration
{
    public function up(): void
    {
        \App\Support\InternSleutel::waarde();
    }

    public function down(): void {}
};
