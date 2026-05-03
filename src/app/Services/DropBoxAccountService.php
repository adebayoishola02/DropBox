<?php

namespace App\Services;

use App\Models\DropBoxAccount;
use App\Models\DropBoxFiles;
use App\Models\DropBoxFolder;
use Spatie\Dropbox\Client;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DropBoxAccountService
{

    /**
     * Get all DropBox Account for the authenticated user (paginated).
     */
    public function getAll($user, array $filters = [])
    {
        $query = DropBoxAccount::where('company_uuid', $user->company_uuid);

        // Search functionality
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('dropbox_email', 'like', "%{$search}%");
            });
        }

        // Sorting
        $orderBy = $filters['order_by'] ?? 'created_at';
        $sort    = $filters['sort'] ?? 'desc';

        $query->orderBy($orderBy, $sort);

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function findByUuid($user, string $uuid)
    {
        return DropBoxAccount::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function create(array $data, $user): DropBoxAccount
    {
        return DB::transaction(function () use ($data, $user) {

            $response = Http::asForm()->post('https://api.dropbox.com/oauth2/token', [
                'code'          => $data['authorization_code'],
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => env('DROPBOX_REDIRECT_URI'),   // Better to have a specific env var
                'client_id'     => $data['api_key'],
                'client_secret' => $data['api_secret'],
            ]);

            if ($response->failed()) {
                $errorBody = $response->json() ?? $response->body();
                throw new \Exception('Dropbox Token Exchange Failed: ' . json_encode($errorBody));
            }

            $token_data = $response->json();

            // Safety check
            if (!isset($token_data['access_token']) || !isset($token_data['refresh_token'])) {
                throw new \Exception('Invalid token response from Dropbox: ' . json_encode($token_data));
            }

            // Convert expires_in to proper datetime for your database  // Dropbox default is 4 hours (14400s)
            $expiresAt = Carbon::now()->addSeconds($token_data['expires_in'] ?? 14400)->format('Y-m-d H:i:s');

            $account = new DropBoxAccount();
            $account->uuid = Uuid::uuid4()->toString();
            $account->company_uuid = $user->company_uuid;
            $account->created_by_uuid = $user->uuid;
            $account->dropbox_email = $data['dropbox_email'] ?? null;
            $account->api_key = $data['api_key'];
            $account->api_secret = $data['api_secret'];
            $account->access_token = $token_data['access_token'];
            $account->refresh_token = $token_data['refresh_token'];
            $account->token_expires_at = $expiresAt;
            $account->is_active = true;

            $account->save();

            return $account;
        });
    }

    public function update(array $data, DropBoxAccount $account): DropBoxAccount
    {
        return DB::transaction(function () use ($data, $account) {

            $response = Http::asForm()->post('https://api.dropbox.com/oauth2/token', [
                'code'          => $data['authorization_code'],
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => env('DROPBOX_REDIRECT_URI'),   // Better to have a specific env var
                'client_id'     => $data['api_key'],
                'client_secret' => $data['api_secret'],
            ]);

            if ($response->failed()) {
                $errorBody = $response->json() ?? $response->body();
                throw new \Exception('Dropbox Token Exchange Failed: ' . json_encode($errorBody));
            }

            $token_data = $response->json();

            // Safety check
            if (!isset($token_data['access_token']) || !isset($token_data['refresh_token'])) {
                throw new \Exception('Invalid token response from Dropbox: ' . json_encode($token_data));
            }

            // Convert expires_in to proper datetime for your database  // Dropbox default is 4 hours (14400s)
            $expiresAt = Carbon::now()->addSeconds($token_data['expires_in'] ?? 14400)->format('Y-m-d H:i:s');

            $account->api_key = $data['api_key'] ?? $account->api_key;
            $account->api_secret = $data['api_secret'] ?? $account->api_secret;
            $account->access_token = $token_data['access_token'];
            $account->refresh_token = $token_data['refresh_token'];
            $account->dropbox_email = $data['dropbox_email'] ?? $account->dropbox_email;
            $account->token_expires_at = $expiresAt;
            $account->is_active = $data['is_active'] ?? $account->is_active;

            $account->save();

            return $account->fresh();
        });
    }

    public function delete(DropBoxAccount $account): bool
    {

        return DB::transaction(function () use ($account) {

            // Delete All Related Data (Nuclear Option)
            $this->handleRelatedDataOnDisconnect($account);

            // Delete All Related Data (keep records)
            // $this->handleRelatedDataOnDisconnectSoft($account);

            return $account->forceDelete(); // or delete() if soft-deleting
        });
    }

    public function getClient(DropBoxAccount $account)
    {
        // 1. Check if token needs refreshing
        if ($account->token_expires_at && $account->token_expires_at->isPast()) {
            $this->refreshToken($account);
        }

        return new Client($account->access_token);
    }

    public function refreshToken(DropBoxAccount $account)
    {
        $response = Http::asForm()->post('https://api.dropbox.com/oauth2/token', [
            'refresh_token' => $account->refresh_token,
            'grant_type'    => 'refresh_token',
            'client_id'     => $account->api_key,
            'client_secret' => $account->api_secret,
        ]);

        if ($response->failed()) {
            throw new \Exception('Dropbox Token Refresh Failed: ' . $response->body());
        }

        $data = $response->json();
        $expiresAt = Carbon::now()->addSeconds($data['expires_in'] ?? 14400)->format('Y-m-d H:i:s');

        $account->access_token     = $data['access_token'];
        $account->token_expires_at = $expiresAt;
        $account->save();

        return $account;
    }

    private function handleRelatedDataOnDisconnectSoft(DropBoxAccount $account)
    {
        DropBoxFiles::where('account_uuid', $account->uuid)->update(['account_uuid' => null]);
        DropBoxFolder::where('account_uuid', $account->uuid)->update(['account_uuid' => null]);

        Log::info("Box Account disconnected. Data preserved.", [
            'account_uuid' => $account->uuid
        ]);
    }

    private function handleRelatedDataOnDisconnect(DropBoxAccount $account)
    {
        DropBoxFiles::where('account_uuid', $account->uuid)->delete();
        DropBoxFolder::where('account_uuid', $account->uuid)->delete();

        Log::info("Box Account + all related data deleted.", [
            'account_uuid' => $account->uuid
        ]);
    }
}
