<?php

namespace Tests\Unit;

use App\Models\Tenant;
use App\Support\TenantContext;
use PHPUnit\Framework\TestCase;

class TenantContextTest extends TestCase
{
    public function test_context_starts_empty(): void
    {
        $context = new TenantContext();
        self::assertFalse($context->isSet());
        self::assertNull($context->id());
    }

    public function test_context_returns_selected_tenant(): void
    {
        $tenant = new Tenant();
        $tenant->id = '2d90c1f0-0ad5-4b37-9a66-1cdd4b50d001';

        $context = new TenantContext();
        $context->set($tenant);

        self::assertTrue($context->isSet());
        self::assertSame($tenant->id, $context->id());
    }
}
