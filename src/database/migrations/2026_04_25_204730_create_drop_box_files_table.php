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
        Schema::create('drop_box_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid'); //Internal account_uuid 

            $table->string('dropbox_file_id')->unique();           // Dropbox's file id (e.g. id:...)
            $table->string('path_display');                        // Full path in Dropbox (e.g. /Documents/report.pdf)
            $table->string('name');
            $table->string('extension')->nullable();
            $table->bigInteger('size')->nullable();                // in bytes
            $table->string('mime_type')->nullable();
            $table->string('client_modified')->nullable();         // Dropbox timestamp
            $table->string('server_modified')->nullable();

            $table->boolean('is_folder')->default(false);
            $table->boolean('is_deleted')->default(false);
            $table->timestamps();

            // Indexes
            $table->index(['account_uuid', 'path_display']);
            $table->index('is_folder');
            $table->index('is_deleted');
        });

        Schema::table('drop_box_files', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'dropbox_file_id'],
                'drop_box_files_unique_credential'
            );
        });
    }

    public function down(): void
    {
        Schema::table('drop_box_files', function (Blueprint $table) {
            $table->dropUnique('drop_box_files_unique_credential');
        });

        Schema::dropIfExists('drop_box_files');
    }
};
