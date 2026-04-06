<?php

declare(strict_types=1);

namespace Quill\Casbin;

use Quill\Contracts\ConfigurableMiddleware;
use Quill\Contracts\MiddlewareInterface;
use Quill\Http\Request;
use Quill\Http\HttpResponse;
use Casbin\Enforcer;

/**
 * Casbin RBAC/ABAC authorization middleware for Quill.
 */
class Casbin implements MiddlewareInterface
{
    use ConfigurableMiddleware;

    /** @var array<string, mixed> */
    protected array $config = [];

    private Enforcer $enforcer;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge(self::defaults(), $config);
        $this->enforcer = $this->config['enforcer'];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function defaults(): array
    {
        return [
            'enforcer'      => null, // REQUIRED: Casbin\Enforcer
            'error_code'    => 403,
            'error_message' => 'Forbidden: You do not have permission to access this resource',
            'sub_resolver'  => function (Request $request) {
                return $request->get('user') ?? 'anonymous';
            },
            'obj_resolver'  => function (Request $request) {
                return $request->path();
            },
            'act_resolver'  => function (Request $request) {
                return $request->method();
            },
        ];
    }

    public function handle(Request $request, callable $next): mixed
    {
        $sub = ($this->config['sub_resolver'])($request);
        $obj = ($this->config['obj_resolver'])($request);
        $act = ($this->config['act_resolver'])($request);

        if (!$this->enforcer->enforce($sub, $obj, $act)) {
            return new HttpResponse(
                ['error' => $this->config['error_message']],
                $this->config['error_code']
            );
        }

        return $next($request);
    }
}
