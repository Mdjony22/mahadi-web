<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create admin_role pivot table
        if (!Schema::hasTable('admin_role')) {
            Schema::create('admin_role', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();

                $table->unique(['admin_id', 'role_id']);
                $table->foreign('admin_id')->references('id')->on('admins')->onDelete('cascade');
                $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            });
        }

        // 2. Populate admin_role from legacy role_user by username matching
        $roleUsers = DB::table('role_user')->get();
        $now = now();

        foreach ($roleUsers as $ru) {
            $user = DB::table('users')->find($ru->user_id);
            if ($user) {
                $admin = DB::table('admins')->where('username', $user->username)->first();
                if ($admin) {
                    DB::table('admin_role')->updateOrInsert(
                        ['admin_id' => $admin->id, 'role_id' => $ru->role_id],
                        ['created_at' => $now, 'updated_at' => $now]
                    );
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_role');
    }
};
