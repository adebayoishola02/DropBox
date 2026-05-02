<?php

use App\Http\Controllers\DropBoxAccountController;
use App\Http\Controllers\DropBoxFilesController;
use App\Http\Controllers\DropBoxFolderController;
use Illuminate\Support\Facades\Route;

//import auth controller
use App\Http\Middleware\AuthenticateWithAuthServer;

/*
****************************************************
AUTH MIDDLEWARE
****************************************************
*/

/*
#Required Dropbox Scopes
#Edit content of your Dropbox files and folders
files.content.write

#View content of your Dropbox files and folders
files.content.read
*/

Route::prefix('/v1')->group(function () {
    Route::middleware(AuthenticateWithAuthServer::class)->group(function () {

        // User Details
        Route::get('/user/details', ['App\Http\Controllers\UserController', 'index']);

        // Account
        Route::get('/accounts', [DropBoxAccountController::class, 'index']);
        Route::put('/account', [DropBoxAccountController::class, 'store']);
        Route::patch('/account/{uuid}', [DropBoxAccountController::class, 'update'])->whereUuid('uuid');
        Route::get('/account/{uuid}', [DropBoxAccountController::class, 'show'])->whereUuid('uuid');
        Route::delete('/account/{uuid}', [DropBoxAccountController::class, 'destroy'])->whereUuid('uuid');

        // Files
        Route::get('/files', [DropBoxFilesController::class, 'index']);
        Route::post('/file', [DropBoxFilesController::class, 'store']);
        Route::delete('/file', [DropBoxFilesController::class, 'destroy']);

        // Folders
        Route::get('/folders', [DropBoxFolderController::class, 'index']);
        Route::put('/folder', [DropBoxFolderController::class, 'store']);
        Route::delete('/folder', [DropBoxFolderController::class, 'destroy']);

        Route::prefix('/admin')
            ->middleware(\App\Http\Middleware\CheckAdminUser::class)
            ->group(function () {});
    });
});
