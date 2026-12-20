<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Admins Table
        if (!Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('username')->unique();
                $table->string('email')->nullable()->unique();
                $table->string('phone')->nullable();
                $table->string('password');
                $table->string('role')->default('superadmin');
                $table->boolean('is_active')->default(true);
                $table->string('status')->default('active');
                $table->rememberToken();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip')->nullable();
                $table->timestamps();
            });
        }

        // 2. Agents Table
        if (!Schema::hasTable('agents')) {
            Schema::create('agents', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('username')->unique();
                $table->string('phone')->unique();
                $table->string('email')->nullable()->unique();
                $table->string('password');
                $table->string('code')->unique();
                $table->decimal('balance', 15, 2)->default(0.00);
                $table->decimal('commission_rate', 5, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->string('status')->default('active');
                $table->rememberToken();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip')->nullable();
                $table->timestamps();
            });
        }

        // 3. Players Table
        if (!Schema::hasTable('players')) {
            Schema::create('players', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('username')->unique();
                $table->string('phone')->unique();
                $table->string('email')->nullable()->unique();
                $table->string('password');
                $table->string('security_pin')->nullable();
                $table->string('referral_code')->nullable()->unique();
                $table->unsignedBigInteger('referred_by')->nullable();
                $table->decimal('balance', 15, 2)->default(0.00);
                $table->decimal('bonus_balance', 15, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->string('status')->default('active');
                $table->rememberToken();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip')->nullable();
                $table->timestamps();
            });
        }

        // 4. Clears Table
        if (!Schema::hasTable('clears')) {
            Schema::create('clears', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('username')->unique();
                $table->string('email')->nullable()->unique();
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->string('status')->default('active');
                $table->rememberToken();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip')->nullable();
                $table->timestamps();
            });
        }

        // 5. Player Agent Requests Table
        if (!Schema::hasTable('player_agent_requests')) {
            Schema::create('player_agent_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_number')->unique();
                $table->unsignedBigInteger('player_id');
                $table->unsignedBigInteger('agent_id');
                $table->decimal('amount', 15, 2);
                $table->string('status')->default('pending'); // pending, received, approved, rejected, cancelled
                $table->text('rejection_reason')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
            });
        }

        // 6. Activity Logs Table
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('user_type')->nullable(); // admin, agent, player, clear
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_name')->nullable();
                $table->string('action'); // Request Created, Request Received, Approved, Rejected, Cancelled, Withdraw Submitted, etc.
                $table->text('description');
                $table->string('ip_address')->nullable();
                $table->timestamps();
            });
        }

        // Seed default records from existing users if users table exists
        if (Schema::hasTable('users')) {
            $users = DB::table('users')->get();
            foreach ($users as $user) {
                if ($user->user_type === 'admin') {
                    if (!DB::table('admins')->where('username', $user->username)->exists()) {
                        DB::table('admins')->insert([
                            'name' => $user->name,
                            'username' => $user->username,
                            'email' => $user->email,
                            'phone' => $user->phone ?? null,
                            'password' => $user->password,
                            'is_active' => $user->is_active ?? true,
                            'status' => $user->status ?? 'active',
                            'created_at' => $user->created_at ?? now(),
                            'updated_at' => $user->updated_at ?? now(),
                        ]);
                    }
                } elseif ($user->user_type === 'agent') {
                    if (!DB::table('agents')->where('username', $user->username)->exists()) {
                        DB::table('agents')->insert([
                            'name' => $user->name,
                            'username' => $user->username,
                            'phone' => $user->phone ?? '017' . rand(10000000, 99999999),
                            'email' => $user->email,
                            'password' => $user->password,
                            'code' => $user->referral_code ?? 'AGT' . str_pad($user->id, 5, '0', STR_PAD_LEFT),
                            'balance' => 0.00,
                            'is_active' => $user->is_active ?? true,
                            'status' => $user->status ?? 'active',
                            'created_at' => $user->created_at ?? now(),
                            'updated_at' => $user->updated_at ?? now(),
                        ]);
                    }
                } else {
                    if (!DB::table('players')->where('username', $user->username)->exists()) {
                        DB::table('players')->insert([
                            'name' => $user->name,
                            'username' => $user->username,
                            'phone' => $user->phone ?? '018' . rand(10000000, 99999999),
                            'email' => $user->email,
                            'password' => $user->password,
                            'security_pin' => $user->security_pin ?? null,
                            'referral_code' => $user->referral_code ?? null,
                            'balance' => 0.00,
                            'is_active' => $user->is_active ?? true,
                            'status' => $user->status ?? 'active',
                            'created_at' => $user->created_at ?? now(),
                            'updated_at' => $user->updated_at ?? now(),
                        ]);
                    }
                }
            }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('player_agent_requests');
        Schema::dropIfExists('clears');
        Schema::dropIfExists('players');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('admins');
    }
};
