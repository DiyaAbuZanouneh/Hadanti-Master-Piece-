<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    private const FILE_RULES = ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->present($this->teacher($request)));
    }

    public function update(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);

        $data = $request->validate([
            'specialization'   => ['nullable', 'string', 'max:150'],
            'qualification'    => ['nullable', 'string', 'max:150'],
            'years_experience' => ['nullable', 'integer', 'between:0,60'],
            'bio'              => ['nullable', 'string', 'max:2000'],
            'cv_file'          => ['sometimes', ...self::FILE_RULES],
        ]);

        $oldCv = null;

        if ($request->hasFile('cv_file')) {
            $oldCv = $teacher->cv_file;
            $data['cv_file'] = $this->store($request, 'cv_file', $teacher);
        }

        $teacher->update($data);

        // The old file goes only after the new one is saved
        if ($oldCv) {
            Storage::disk(config('filesystems.private_disk'))->delete($oldCv);
        }

        return response()->json($this->present($teacher));
    }

    public function storeCertificate(Request $request): JsonResponse
    {
        $teacher = $this->teacher($request);

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:200'],
            'issuer'      => ['nullable', 'string', 'max:150'],
            'issue_date'  => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'expiry_date' => [
                'nullable', 'date_format:Y-m-d',
                Rule::when($request->filled('issue_date'), ['after_or_equal:issue_date']),
            ],
            'file'        => ['required', ...self::FILE_RULES],
        ]);

        $data['file'] = $this->store($request, 'file', $teacher);
        $teacher->certificates()->create($data);

        return response()->json($this->present($teacher), 201);
    }

    private function teacher(Request $request): Teacher
    {
        $teacher = $request->user()->teacher;

        abort_unless($teacher, 404);

        return $teacher;
    }

    private function store(Request $request, string $key, Teacher $teacher): string
    {
        return $request->file($key)->store("teachers/{$teacher->id}", config('filesystems.private_disk'));
    }

    // File paths stay on the server
    private function present(Teacher $teacher): array
    {
        return [
            'specialization'   => $teacher->specialization,
            'qualification'    => $teacher->qualification,
            'years_experience' => $teacher->years_experience,
            'bio'              => $teacher->bio,
            'has_cv'           => (bool) $teacher->cv_file,
            'certificates'     => $teacher->certificates()
                ->latest()
                ->get()
                ->map->only(['id', 'title', 'issuer', 'issue_date', 'expiry_date']),
        ];
    }
}