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
        Schema::create('drop_box_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');

            // Credentials (encrypted for security)
            $table->text('api_key');
            $table->text('api_secret');
            $table->text('access_token');
            $table->text('refresh_token');

            // Metadata
            $table->string('dropbox_email')->nullable();
            $table->string('token_expires_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('created_by_uuid');
        });

        Schema::table('drop_box_accounts', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'dropbox_email'],
                'drop_box_accounts_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drop_box_accounts', function (Blueprint $table) {
            $table->dropUnique('drop_box_accounts_unique_credential');
        });

        Schema::dropIfExists('drop_box_accounts');
    }
};
