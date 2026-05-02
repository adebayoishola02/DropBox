<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DropBoxAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'              => $this->uuid,
            'company_uuid'      => $this->company_uuid,
            'created_by_uuid'   => $this->created_by_uuid,
            'is_active'         => $this->is_active,
            'dropbox_email'     => $this->email_address,
            'api_key'           => $this->api_key,
            'api_secret'        => $this->api_secret,
            'access_token'      => $this->access_token,
            'refresh_token'     => $this->refresh_token,
            'token_expires_at'  => $this->token_expires_at?->toIso8601String()
        ];
    }
}
