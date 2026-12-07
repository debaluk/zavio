<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Menyimpan tenant aktif hanya selama satu siklus request.
 * Tenant harus ditetapkan setelah membership diverifikasi oleh middleware.
 */
final class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void { $this->tenant = $tenant; }
    public function tenant(): ?Tenant { return $this->tenant; }
    public function id(): ?string { return $this->tenant?->id; }
    public function isSet(): bool { return $this->tenant !== null; }
}
