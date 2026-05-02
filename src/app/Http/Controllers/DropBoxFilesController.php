<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteDropBoxFileRequest;
use App\Http\Requests\DeleteDropBoxFolderRequest;
use App\Http\Requests\DropBoxListFilesRequest;
use App\Http\Requests\DropBoxListFolderRequest;
use App\Http\Requests\StoreDropBoxFileRequest;
use App\Http\Requests\StoreDropBoxFolderRequest;
use App\Services\DropBoxFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DropBoxFilesController
{
    protected $service;

    public function __construct(DropBoxFileService $service)
    {
        $this->service = $service;
    }

    public function index(DropBoxListFilesRequest $request): JsonResponse
    {
        $folders = $this->service->listFiles($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folders,
            'message' => 'Dropbox files retrieved successfully.'
        ], 200);
    }

    public function store(StoreDropBoxFileRequest $request): JsonResponse
    {
        //$file = $this->service->uploadFile($request->validated(), Auth::user());
        $files = $this->service->uploadMultipleFiles($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $files,
            'message' => 'Dropbox file added successfully.'
        ], 201);
    }

    public function destroy(DeleteDropBoxFileRequest $request): JsonResponse
    {
        $folder = $this->service->deleteFile($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folder,
            'message' => 'Dropbox file deleted successfully.'
        ]);
    }

    public function create_folder(StoreDropBoxFolderRequest $request): JsonResponse
    {
        $folder = $this->service->createFolder($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folder,
            'message' => 'Dropbox folder created successfully.'
        ], 201);
    }

    public function list_folders(DropBoxListFolderRequest $request): JsonResponse
    {
        $folders = $this->service->listFolder($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folders,
            'message' => 'Dropbox folders retrieved successfully.'
        ], 200);
    }

    public function delete_folder(DeleteDropBoxFolderRequest $request): JsonResponse
    {
        $folder = $this->service->deleteFolder($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folder,
            'message' => 'Dropbox folder deleted successfully.'
        ], 200);
    }
}
