<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UploadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_filename' => $this->original_filename,
            'stored_filename' => $this->stored_filename,
            'file_size' => $this->file_size,
            'mime_type' => $this->mime_type,
            'status' => $this->status,
            'processed_rows' => $this->processed_rows,
            'total_rows' => $this->total_rows,
            'progress_percentage' => $this->total_rows > 0 
                ? round(($this->processed_rows / $this->total_rows) * 100, 2) 
                : 0,
            'upload_started_at' => $this->upload_started_at?->toIso8601String(),
            'upload_completed_at' => $this->upload_completed_at?->toIso8601String(),
            'error_message' => $this->error_message,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
