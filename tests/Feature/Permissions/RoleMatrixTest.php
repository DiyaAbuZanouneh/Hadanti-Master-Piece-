<?php

namespace Tests\Feature\Permissions;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

// Walks every API route, so a new route added without its guard fails here
class RoleMatrixTest extends TestCase
{
    use RefreshDatabase, Scenario;

    // Routes anyone may call without signing in
    private const PUBLIC_ROUTES = [
        'POST api/register',
        'POST api/login',
        'POST api/stripe/webhook',
        'POST api/password/otp',
        'POST api/password/reset',
        'POST api/email/verification/send',
        'POST api/email/verification/verify',
        'GET api/site/nurseries',
        'GET api/site/nurseries/{nursery}',
        'GET api/site/nurseries/{nursery}/people',
        'GET api/site/pricing',
        'GET api/site/reviews',
        'GET api/site/stats',
        'GET api/site/faqs',
        'POST api/site/contact',
    ];

    /** @return array<int, array{LaravelRoute, string}> */
    private function apiRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }

                $routes[] = [$route, $method];
            }
        }

        return $routes;
    }

    // Fills {parameters} with a value that passes the route's own constraints
    private function urlFor(LaravelRoute $route): string
    {
        return '/' . preg_replace_callback('/\{(\w+)\??\}/', function ($match) use ($route) {
            $pattern = $route->wheres[$match[1]] ?? null;

            if ($pattern && str_contains($pattern, '|')) {
                return explode('|', trim($pattern, '()'))[0];
            }

            return '1';
        }, $route->uri());
    }

    private function middlewareOf(LaravelRoute $route): array
    {
        return array_map('strval', $route->gatherMiddleware());
    }

    public function test_every_route_outside_the_public_list_needs_a_signed_in_user(): void
    {
        $open = [];

        foreach ($this->apiRoutes() as [$route, $method]) {
            $guarded = collect($this->middlewareOf($route))->contains(fn ($m) => str_starts_with($m, 'auth:'));

            if (! $guarded) {
                $open[] = "{$method} {$route->uri()}";
            }
        }

        sort($open);
        $expected = self::PUBLIC_ROUTES;
        sort($expected);

        $this->assertSame($expected, $open, 'The public routes changed: add the new one to PUBLIC_ROUTES only if it must be public');
    }

    public function test_signed_out_requests_get_401_everywhere(): void
    {
        foreach ($this->apiRoutes() as [$route, $method]) {
            $guarded = collect($this->middlewareOf($route))->contains(fn ($m) => str_starts_with($m, 'auth:'));

            if (! $guarded) {
                continue;
            }

            $this->json($method, $this->urlFor($route))->assertUnauthorized();
        }
    }

    public function test_a_role_cannot_reach_routes_of_the_other_roles(): void
    {
        $nursery = $this->makeNursery();
        $users = [
            'admin'   => $this->makeUser('admin'),
            'owner'   => $nursery->owner,
            'teacher' => $this->makeTeacher($nursery),
            'parent'  => $this->makeUser('parent'),
        ];

        $checked = 0;

        foreach ($this->apiRoutes() as [$route, $method]) {
            $roleRule = collect($this->middlewareOf($route))->first(fn ($m) => str_starts_with($m, 'role:'));

            if (! $roleRule) {
                continue;
            }

            $allowed = explode(',', substr($roleRule, 5));

            foreach ($users as $role => $user) {
                if (in_array($role, $allowed, true)) {
                    continue;
                }

                Sanctum::actingAs($user);

                $response = $this->json($method, $this->urlFor($route));

                // A route with an {id} may answer 404 first, when the record does not exist: still no access
                $expected = str_contains($route->uri(), '{') ? [403, 404] : [403];

                $this->assertContains(
                    $response->status(),
                    $expected,
                    "{$role} reached {$method} {$route->uri()} (got {$response->status()})"
                );

                $checked++;
            }
        }

        $this->assertGreaterThan(300, $checked, 'The role matrix checked too few routes');
    }

    public function test_the_admin_routes_are_logged_for_every_admin_action(): void
    {
        foreach ($this->apiRoutes() as [$route]) {
            if (! str_starts_with($route->uri(), 'api/admin/')) {
                continue;
            }

            $this->assertContains(
                \App\Http\Middleware\LogAdminAction::class,
                $this->middlewareOf($route),
                "{$route->uri()} is an admin route without the action log"
            );
        }
    }
}
