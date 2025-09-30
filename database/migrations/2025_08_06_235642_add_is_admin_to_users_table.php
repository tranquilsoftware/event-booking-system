<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            # when appending attribute to users table, default to false.. 
            #   bc: it should be MANUALLY turned to true for a user to be turned admin. (safety)

            # is_admin is a bool.
            $table->boolean('is_admin')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            # remove is_admin attribute
            $table->dropColumn('is_admin');
        });
    }
};
