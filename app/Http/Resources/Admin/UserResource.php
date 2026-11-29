<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->user_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone_number,
            'role' => match ($this->role) {
                1 => 'KHACH_HANG',
                2 => 'NHAN_VIEN',
                3 => 'QUAN_TRI_VIEN',
                default => '',
            },
            'status' => $this->account_status ? 'active' : 'locked',
            'updateUrl' => route('admin.users.update', $this->user_id),
            'statusUrl' => route('admin.users.status', $this->user_id),
        ];
    }
}
