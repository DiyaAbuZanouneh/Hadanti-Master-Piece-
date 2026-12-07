<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Models\TeacherCertificate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        return response()->json([
            'has_nursery' => (bool) $nursery,
            'teachers'    => $nursery
                ? $nursery->teachers()
                    ->select('id', 'user_id', 'nursery_id', 'classroom_id', 'status')
                    ->with('user:id,name,email,phone', 'classroom:id,name')
                    ->latest()
                    ->get()
                : [],
            // Each classroom carries its teacher so the page can mark taken ones
            'classrooms'  => $nursery
                ? $nursery->classrooms()
                    ->with('teacher:id,classroom_id')
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : [],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        $data = $request->validate([
            'name'         => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone'        => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'password'     => ['required', 'string', Password::min(8)->letters()->numbers()],
            'classroom_id' => $this->classroomRules($nursery),
        ]);

        // The account and the teacher profile are created together or not at all
        $teacher = DB::transaction(function () use ($data, $nursery) {
            $user = User::create([
                'name'                 => $data['name'],
                'email'                => $data['email'],
                'phone'                => $data['phone'] ?? null,
                'password_hash'        => $data['password'],
                'role'                 => 'teacher',
                'must_change_password' => true,
                'email_verified_at'    => now(),
            ]);

            return $nursery->teachers()->create([
                'user_id'      => $user->id,
                'classroom_id' => $data['classroom_id'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Teacher created',
            'teacher' => $teacher->load('user:id,name,email,phone', 'classroom:id,name'),
        ], 201);
    }

    public function updateClassroom(Request $request, Teacher $teacher): JsonResponse
    {
        $nursery = $request->user()->nursery;

        // An owner only touches the teachers of their own nursery
        abort_unless($teacher->nursery_id === $nursery?->id, 404);

        $data = $request->validate([
            'classroom_id' => ['present', ...$this->classroomRules($nursery, $teacher)],
        ]);

        $teacher->update($data);

        return response()->json([
            'message' => 'Classroom assigned',
            'teacher' => $teacher->load('classroom:id,name'),
        ]);
    }

    public function show(Request $request, Teacher $teacher): JsonResponse
    {
        abort_unless($teacher->nursery_id === $request->user()->nursery?->id, 404);

        $teacher->load('user:id,name', 'certificates');

        // File paths stay on the server
        return response()->json([
            'name'             => $teacher->user->name,
            'specialization'   => $teacher->specialization,
            'qualification'    => $teacher->qualification,
            'years_experience' => $teacher->years_experience,
            'bio'              => $teacher->bio,
            'has_cv'           => (bool) $teacher->cv_file,
            'certificates'     => $teacher->certificates->map->only(
                ['id', 'title', 'issuer', 'issue_date', 'expiry_date']
            ),
        ]);
    }

    public function cv(Request $request, Teacher $teacher): StreamedResponse
    {
        abort_unless($teacher->nursery_id === $request->user()->nursery?->id, 404);

        return $this->privateFile($teacher->cv_file);
    }

    public function certificate(Request $request, Teacher $teacher, TeacherCertificate $certificate): StreamedResponse
    {
        abort_unless($teacher->nursery_id === $request->user()->nursery?->id, 404);
        abort_unless($certificate->teacher_id === $teacher->id, 404);

        return $this->privateFile($certificate->file);
    }

    private function privateFile(?string $path): StreamedResponse
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(config('filesystems.private_disk'));

        abort_unless($path && $disk->exists($path), 404, 'File not found');
        abort_unless(
            in_array($disk->mimeType($path), ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true),
            415,
            'Unsupported file type'
        );

        return $disk->response($path);
    }


    // Own classroom only, and one teacher per classroom
    private function classroomRules(Nursery $nursery, ?Teacher $teacher = null): array
    {
        return [
            'nullable', 'integer',
            Rule::exists('classrooms', 'id')->where('nursery_id', $nursery->id)->whereNull('deleted_at'),
            Rule::unique('teachers', 'classroom_id')->ignore($teacher?->id),
        ];
    }
}