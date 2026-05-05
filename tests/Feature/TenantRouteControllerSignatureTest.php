<?php

namespace Tests\Feature;

use App\Http\Controllers\SellerController;
use App\Http\Controllers\VendorController;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class TenantRouteControllerSignatureTest extends TestCase
{
    public function test_tenant_resource_routes_accept_tenant_and_resource_identifiers(): void
    {
        $expectations = [
            [SellerController::class, 'updateFromDashboard'],
            [SellerController::class, 'destroyFromDashboard'],
            [SellerController::class, 'editProperty'],
            [SellerController::class, 'updateProperty'],
            [SellerController::class, 'destroyProperty'],
            [VendorController::class, 'updateFromDashboard'],
            [VendorController::class, 'destroyFromDashboard'],
            [VendorController::class, 'editService'],
            [VendorController::class, 'updateService'],
            [VendorController::class, 'destroyService'],
        ];

        foreach ($expectations as [$controller, $method]) {
            $reflection = new ReflectionMethod($controller, $method);
            $parameters = $reflection->getParameters();

            $this->assertCount(
                3,
                $parameters,
                sprintf('%s::%s should accept Request, tenant, and id.', $controller, $method)
            );

            $this->assertSame('request', $parameters[0]->getName());
            $this->assertSame(Request::class, $parameters[0]->getType()?->getName());
            $this->assertSame('tenant', $parameters[1]->getName());
            $this->assertSame('id', $parameters[2]->getName());
        }
    }
}
