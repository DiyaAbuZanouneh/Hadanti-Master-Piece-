<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role'   => ['nullable', 'in:admin,owner,teacher,parent'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = User::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            });

        $tabs = $this->tabCounts($query, 'role');

        $users = $query
            ->when($request->role, fn ($q, $role) => $q->where('role', $role))
            ->latest()
            ->paginate(6);

        return response()->json($users->toArray() + ['counts' => $tabs]);
    }

    public function store(Request $request): JsonResponse
    {

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'current_password' => ['required', 'string', 'current_password:sanctum'],
        ]);

        unset($data['current_password']);

        // Random password: the new admin sets their own from the forgot password page
        $user = User::create($data + [
            'password_hash'     => Str::random(40),
            'role'              => 'admin',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);


        return response()->json([
            'message' => 'Admin created',
            'user'    => $user,
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        $user->load([
            'children:id,parent_id,name,birth_date,gender',
            'nursery:id,owner_id,name,region,status',
            'teacher:id,user_id,nursery_id,classroom_id,specialization,hire_date,status',
            'teacher.nursery:id,name',
            'teacher.classroom:id,name',
            'bookings' => fn ($q) => $q
                ->select('id', 'parent_id', 'child_id', 'nursery_id', 'type', 'price', 'status', 'created_at')
                ->with('child:id,name', 'nursery:id,name')
                ->latest()
                ->limit(5),
            'tickets' => fn ($q) => $q
                ->select('id', 'user_id', 'type', 'status', 'created_at')
                ->latest()
                ->limit(5),
        ])->loadCount('bookings', 'tickets');

        return response()->json($user);
    }

    public function update(Request $request, User $user): JsonResponse
    {

        $needsPassword = $user->role === 'admin'
            && $user->id !== $request->user()->id
            && $request->input('email') !== $user->email;

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'current_password' => $needsPassword
                ? ['required', 'string', 'current_password:sanctum']
                : ['exclude'],
        ]);

        unset($data['current_password']);

        if ($user->id === $request->user()->id && $data['email'] !== $user->email) {
            return response()->json([
                'message' => 'Change your own email from the profile page',
            ], 403);
        }

        $user->update($data);

        return response()->json([
            'message' => 'User updated',
            'user'    => $user,
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,inactive,suspended'],
        ]);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'You cannot change your own status',
            ], 403);
        }

        $user->update(['status' => $data['status']]);

        if ($data['status'] !== 'active') {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => 'User status updated',
            'user'    => $user,
        ]);
    }
}