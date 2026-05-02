<?php

namespace App\Services;

use App\Models\DropBoxAccount;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class DropBoxFolderService
{

    /**
     * Get a fresh Dropbox access token for a specific account.
     * Automatically refreshes if expired.
     */
    private function getAuthenticatedAccessToken(DropBoxAccount $account): string
    {
        // Check if token is expired or will expire in the next 5 minutes
        if (Carbon::parse($account->token_expires_at)->subMinutes(5) > Carbon::now()) {
            return $account->access_token;   // Still valid
        }

        // Token is expired → refresh it
        $response = Http::asForm()->post('https://api.dropbox.com/oauth2/token', [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $account->refresh_token,
            'client_id'     => $account->api_key,
            'client_secret' => $account->api_secret,
        ]);

        if ($response->failed()) {
            $error = $response->json() ?? $response->body();
            throw new \Exception('Dropbox Token Refresh Failed: ' . json_encode($error));
        }

        $newToken = $response->json();

        if (empty($newToken['access_token'])) {
            throw new \Exception('Invalid Dropbox refresh response: ' . json_encode($newToken));
        }

        $expiresAt = Carbon::now()
            ->addSeconds($newToken['expires_in'] ?? 14400)  // Dropbox default = 4 hours
            ->format('Y-m-d H:i:s');

        $updateData = [
            'access_token'     => $newToken['access_token'],
            'token_expires_at' => $expiresAt,
        ];

        // Dropbox rarely returns a new refresh_token, but we handle it just in case
        if (!empty($newToken['refresh_token'])) {
            $updateData['refresh_token'] = $newToken['refresh_token'];
        }

        $account->update($updateData);

        return $newToken['access_token'];
    }

    // ====================== CREATE FOLDER ======================
    /**
     * Create a new folder in Dropbox
     */
    public function createFolder(array $data, $user): array
    {
        // 1. Fetch the merchant account containing THEIR App ID and Secret
        $account = DropBoxAccount::where('uuid', $data['account_uuid'])
            ->where('company_uuid', $user->company_uuid)
            ->first();

        if (!$account || empty($account->api_key) || empty($account->api_secret)) {
            throw new \Exception('DropBox Merchant credentials (ID/Secret) are missing.');
        }

        $accessToken = $this->getAuthenticatedAccessToken($account);

        $response = Http::withToken($accessToken)
            ->post('https://api.dropboxapi.com/2/files/create_folder_v2', [
                'path'       => $this->normalizePath($data['path']),   // must start with /
                'autorename' => false,                         // set true if you want auto rename on conflict
            ]);

        if ($response->failed()) {
            throw new \Exception('Dropbox Create Folder Failed: ' . $response->body());
        }

        $result = $response->json();

        // Optional: Save the folder in your local database
        // $this->upsertFile($account, $result['metadata']);

        return $result;
    }

     // ====================== LIST FOLDERS / CONTENTS ======================
    /**
     * List contents of a folder (files + subfolders)
     */
    public function listFolder(array $data, $user): array
    {
        // 1. Validate and fetch the Dropbox account
        $account = DropBoxAccount::where('uuid', $data['account_uuid'])
            ->where('company_uuid', $user->company_uuid)
            ->firstOrFail();   // This will throw if not found (cleaner than manual check)

        if (empty($account->refresh_token)) {
            throw new \Exception('Dropbox account is not properly authenticated.');
        }

        $accessToken = $this->getAuthenticatedAccessToken($account);

        // 2. Prepare parameters with defaults
        $path   = $data['path'] ?? '';                    // Default: root folder
        $limit  = $data['limit'] ?? 500;                  // Default: 500 (Dropbox max is 1000)
        $cursor = $data['cursor'] ?? null;                // Default: null (first page)

        // Validate limit
        $limit = max(10, min(1000, (int) $limit));        // Keep limit between 10 and 1000

        // 3. Build the request payload
        if ($cursor) {
            // Use continue endpoint for pagination
            $response = Http::withToken($accessToken)
                ->post('https://api.dropboxapi.com/2/files/list_folder/continue', [
                    'cursor' => $cursor,
                ]);
        } else {
            // First request - use list_folder
            $response = Http::withToken($accessToken)
                ->post('https://api.dropboxapi.com/2/files/list_folder', [
                    'path'            => $this->normalizePath($path),
                    'recursive'       => $data['recursive'] ?? false,
                    'include_deleted' => $data['include_deleted'] ?? false,
                    'limit'           => $limit,
                ]);
        }

        if ($response->failed()) {
            throw new \Exception('Dropbox List Folder Failed: ' . $response->body());
        }

        $result = $response->json();

        // 🔥 FILTER: Keep only folders
        if (!empty($result['entries'])) {
            $result['entries'] = collect($result['entries'])
                ->filter(function ($entry) {
                    return ($entry['.tag'] ?? '') === 'folder';
                })->values()->all();
        }

        return $result;
        // Returns: ['entries' => [], 'has_more' => bool, 'cursor' => string (if has_more)]
    }

    // ====================== DELETE FOLDER ======================
    /**
     * Delete a folder (and everything inside it)
     */
    public function deleteFolder(array $data, $user): array
    {
        // 1. Fetch the merchant account containing THEIR App ID and Secret
        $account = DropBoxAccount::where('uuid', $data['account_uuid'])
            ->where('company_uuid', $user->company_uuid)
            ->first();

        if (!$account || empty($account->api_key) || empty($account->api_secret)) {
            throw new \Exception('DropBox Merchant credentials (ID/Secret) are missing.');
        }

        $accessToken = $this->getAuthenticatedAccessToken($account);

        $response = Http::withToken($accessToken)
            ->post('https://api.dropboxapi.com/2/files/delete_v2', [
                'path' => $this->normalizePath($data['path']),
            ]);

        if ($response->failed()) {
            throw new \Exception('Dropbox Delete Folder Failed: ' . $response->body());
        }

        $result = $response->json();

        return $result;
    }

    // ====================== HELPER METHODS ======================

    /**
     * Ensure path starts with '/' and doesn't end with '/'
     */
    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $path === '/') {
            return '';
        }
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        return rtrim($path, '/');
    }

    /**
     * Create folder if it doesn't already exist
     */
    /**
     * Create folder if it doesn't already exist.
     * Ignores "path/conflict" error (folder already exists).
     */
    private function createFolderIfNotExists(DropBoxAccount $account, string $path, $user): void
    {
        try {
            // Call the public createFolder method (which expects array $data)
            $this->createFolder([
                'account_uuid' => $account->uuid,
                'path'         => $path,
                'autorename'   => false,
            ], $user);   // Pass null or current user if needed

        } catch (\Exception $e) {

            $errorMessage = $e->getMessage();

            // Check for conflict error more reliably
            if (
                str_contains($errorMessage, 'path/conflict') ||
                str_contains($errorMessage, 'conflict') ||
                str_contains(strtolower($errorMessage), 'already exists') ||
                str_contains($errorMessage, '"tag":"conflict"')
            ) {
                // Folder already exists → this is expected, so we ignore it
                return;
            }

            // For any other error, re-throw
            throw $e;
        }
    }
}
