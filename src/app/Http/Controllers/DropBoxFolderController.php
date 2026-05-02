<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteDropBoxFolderRequest;
use App\Http\Requests\DropBoxListFolderRequest;
use App\Http\Requests\StoreDropBoxFolderRequest;
use App\Services\DropBoxFolderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DropBoxFolderController
{
    protected $service;

    public function __construct(DropBoxFolderService $service)
    {
        $this->service = $service;
    }

    public function index(DropBoxListFolderRequest $request): JsonResponse
    {
        $folders = $this->service->listFolder($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folders,
            'message' => 'Dropbox folders retrieved successfully.'
        ], 200);
    }

    public function store(StoreDropBoxFolderRequest $request): JsonResponse
    {
        $folder = $this->service->createFolder($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folder,
            'message' => 'Dropbox folder created successfully.'
        ], 201);
    }

    public function destroy(DeleteDropBoxFolderRequest $request): JsonResponse
    {
        $folder = $this->service->deleteFolder($request->validated(), Auth::user());
        return response()->json([
            'success' => true,
            'data'    => $folder,
            'message' => 'Dropbox folder deleted successfully.'
        ], 200);
    }
}
