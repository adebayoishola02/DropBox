<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DropBoxFileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'              => $this->uuid,
            'company_uuid'      => $this->company_uuid,
            'created_by_uuid'   => $this->created_by_uuid,
            'dropbox_file_id'   => $this->dropbox_file_id,
            'path_display'      => $this->path_display,
            'name'              => $this->name,
            'extension'         => $this->extension,
            'size'              => $this->size,
            'mime_type'         => $this->mime_type,
            'is_folder'         => $this->is_folder,
            'is_deleted'        => $this->is_deleted,
            'client_modified'   => $this->client_modified,
            'server_modified'   => $this->server_modified,
            'created_at'        => $this->created_at,
            // You can add relationship data if loaded
        ];
    }
}
