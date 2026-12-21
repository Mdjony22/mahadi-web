<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Roles & Permissions (RBAC)
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('module')->default('general');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('role_user')) {
            Schema::create('role_user', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->foreignId('role_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained()->onDelete('cascade');
                $table->foreignId('permission_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
        }

        // 2. Media Files
        if (!Schema::hasTable('media_files')) {
            Schema::create('media_files', function (Blueprint $table) {
                $table->id();
                $table->string('filename');
                $table->string('original_name');
                $table->string('filepath');
                $table->string('file_type')->default('image');
                $table->integer('filesize')->default(0);
                $table->unsignedBigInteger('uploaded_by')->nullable()->index();
                $table->timestamps();
            });
        }

        // 3. Enhance Game Categories
        Schema::table('game_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('game_categories', 'icon')) {
                $table->text('icon')->nullable();
            }
            if (!Schema::hasColumn('game_categories', 'image')) {
                $table->string('image')->nullable();
            }
            if (!Schema::hasColumn('game_categories', 'seo_slug')) {
                $table->string('seo_slug')->nullable();
            }
            if (!Schema::hasColumn('game_categories', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('game_categories', 'sort_order')) {
                $table->integer('sort_order')->default(0);
            }
            if (!Schema::hasColumn('game_categories', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 4. Enhance Games
        Schema::table('games', function (Blueprint $table) {
            if (!Schema::hasColumn('games', 'banner')) {
                $table->string('banner')->nullable();
            }
            if (!Schema::hasColumn('games', 'gallery')) {
                $table->text('gallery')->nullable();
            }
            if (!Schema::hasColumn('games', 'provider')) {
                $table->string('provider')->default('Platform Gaming');
            }
            if (!Schema::hasColumn('games', 'rtp')) {
                $table->decimal('rtp', 5, 2)->default(96.50);
            }
            if (!Schema::hasColumn('games', 'volatility')) {
                $table->string('volatility')->default('Medium');
            }
            if (!Schema::hasColumn('games', 'min_bet')) {
                $table->decimal('min_bet', 10, 2)->default(10.00);
            }
            if (!Schema::hasColumn('games', 'max_bet')) {
                $table->decimal('max_bet', 10, 2)->default(50000.00);
            }
            if (!Schema::hasColumn('games', 'tags')) {
                $table->string('tags')->nullable();
            }
            if (!Schema::hasColumn('games', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
            if (!Schema::hasColumn('games', 'is_trending')) {
                $table->boolean('is_trending')->default(false);
            }
            if (!Schema::hasColumn('games', 'is_popular')) {
                $table->boolean('is_popular')->default(false);
            }
            if (!Schema::hasColumn('games', 'seo_title')) {
                $table->string('seo_title')->nullable();
            }
            if (!Schema::hasColumn('games', 'seo_description')) {
                $table->text('seo_description')->nullable();
            }
            if (!Schema::hasColumn('games', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 5. Enhance Users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'kyc_status')) {
                $table->string('kyc_status')->default('unverified');
            }
            if (!Schema::hasColumn('users', 'banned_at')) {
                $table->timestamp('banned_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'ban_reason')) {
                $table->string('ban_reason')->nullable();
            }
            if (!Schema::hasColumn('users', 'suspended_until')) {
                $table->timestamp('suspended_until')->nullable();
            }
            if (!Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('media_files');
    }
};
