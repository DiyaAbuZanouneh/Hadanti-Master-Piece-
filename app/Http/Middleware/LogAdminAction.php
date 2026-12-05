<?php

namespace App\Http\Middleware;

use App\Models\AdminLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogAdminAction
{
    private const SKIP = ['notification.mark_read', 'notification.mark_all_read'];

    private const HIDDEN = ['password', 'password_confirmation', 'current_password', 'photo', '_method', '_token'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only successful changes are recorded, and a logging failure never breaks the action
        if (! $request->isMethodSafe() && $response->isSuccessful()) {
            rescue(fn () => $this->record($request));
        }

        return $response;
    }

    private function record(Request $request): void
    {
        $route = $request->route();
        $controller = Str::before(class_basename($route->getControllerClass()), 'Controller');
        $action = Str::snake($controller) . '.' . Str::snake($route->getActionMethod());

        if (in_array($action, self::SKIP, true)) {
            return;
        }

        $subject = collect($route->parameters())->first(fn ($value) => $value instanceof Model);

        AdminLog::create([
            'user_id'       => $request->user()->id,
            'action'        => $action,
            'subject_type'  => $subject ? Str::snake(class_basename($subject)) : null,
            'subject_id'    => $subject?->getKey(),
            'subject_label' => $subject?->name,
            'details'       => collect($request->input())->except(self::HIDDEN)->all() ?: null,
            'ip_address'    => $request->ip(),
        ]);
    }
}