<?php

namespace Quill\Casbin\Tests\Feature;

use Quill\Casbin\Tests\TestCase;
use Quill\Casbin\Casbin;
use Quill\Http\HttpResponse;

class CasbinTest extends TestCase
{
    /**
     * Verify that the middleware allows access when the Enforcer returns true.
     */
    public function test_casbin_allows_authorized_access(): void
    {
        // Mock Enforcer
        $enforcer = $this->getMockBuilder(\Casbin\Enforcer::class)
            ->disableOriginalConstructor()
            ->getMock();
        
        $enforcer->method('enforce')->willReturn(true);
        
        $middleware = Casbin::new([
            'enforcer' => $enforcer,
            'subject'  => fn($r) => 'alice',
            'action'   => 'read'
        ]);
        
        $request = $this->createRequest('GET', '/data');
        $response = $middleware->handle($request, $this->getNextHandler(200, ['data' => 'secret']));
        
        $this->assertEquals(200, $response->status);
        $this->assertEquals('secret', $response->data['data']);
    }

    /**
     * Verify that the middleware returns a 403 Forbidden when the Enforcer returns false.
     */
    public function test_casbin_denies_unauthorized_access(): void
    {
        $enforcer = $this->getMockBuilder(\Casbin\Enforcer::class)
            ->disableOriginalConstructor()
            ->getMock();
        
        $enforcer->method('enforce')->willReturn(false);
        
        $middleware = Casbin::new([
            'enforcer' => $enforcer,
            'subject'  => 'bob',
            'action'   => 'write'
        ]);
        
        $request = $this->createRequest('POST', '/data');
        
        $response = $middleware->handle($request, $this->getNextHandler());
        
        $this->assertEquals(403, $response->status);
        $this->assertStringContainsString('Forbidden', json_encode($response->data));
    }

    /**
     * Verify that the middleware handles missing enforcer configuration by throwing a TypeError.
     */
    public function test_missing_config_throws_exception(): void
    {
        $this->expectException(\TypeError::class);
        
        $middleware = Casbin::new([]);
        $request = $this->createRequest();
        $middleware->handle($request, $this->getNextHandler());
    }
}
