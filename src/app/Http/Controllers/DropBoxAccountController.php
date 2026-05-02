<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDropBoxAccountRequest;
use App\Http\Requests\UpdateDropBoxAccountRequest;
use App\Http\Resources\DropBoxAccountResource;
use App\Http\Resources\DropBoxAccountResourceCollection;
use App\Services\DropBoxAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;

class DropBoxAccountController
{

    protected $service;

    public function __construct(DropBoxAccountService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of the Dropbox accounts (paginated).
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->only([
                'page',
                'per_page',
                'search',
                'order_by',
                'sort',
            ]);

            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new DropBoxAccountResourceCollection($records),
                'message' => 'Dropbox accounts list retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Dropbox accounts list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(StoreDropBoxAccountRequest $request): JsonResponse
    {
        try {
            $account = $this->service->create($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new DropBoxAccountResource($account),
                'message' => 'DropBox account created successfully.'
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'drop_box_accounts_unique_credential')) {
                return response()->json([
                    'success' => false,
                    'message' => "A DropBox account with this email already exists for your company."
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        } catch (\Exception $e) {

            Log::error('Failed to create DropBox account', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create DropBox account. ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified Gmail account.
     */
    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new DropBoxAccountResource($record),
                'message' => 'DropBox account retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'DropBox account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve DropBox account', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(UpdateDropBoxAccountRequest $request, string $uuid): JsonResponse
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid); // reuse or add method

            $updated = $this->service->update($request->validated(), $account);

            return response()->json([
                'success' => true,
                'data'    => new DropBoxAccountResource($updated),
                'message' => 'DropBox account updated successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Account not found.'], 404);
        } catch (\Exception $e) {
            Log::error('Failed to update DropBox account', ['uuid' => $uuid, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Update failed. ' . $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);

            $this->service->delete($account);

            return response()->json([
                'success' => true,
                'message' => 'DropBox account deleted successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Account not found.'], 404);
        } catch (\Exception $e) {
            Log::error('Failed to delete DropBox account', ['uuid' => $uuid, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Deletion failed.'], 500);
        }
    }
}
