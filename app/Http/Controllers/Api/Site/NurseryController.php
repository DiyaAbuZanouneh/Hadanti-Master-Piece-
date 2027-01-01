<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\AgeGroup;
use App\Models\Area;
use App\Models\Nursery;
use App\Support\FuzzyName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// The nurseries a visitor can browse before signing up: public columns only
class NurseryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'region' => ['nullable', 'string', 'max:100'],
            'q'      => ['nullable', 'string', 'max:100'],
            'sort'   => ['nullable', 'in:name,price,rating'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'age_group' => ['nullable', 'integer'],
            'area' => ['nullable', 'integer'],
            // the visitor's spot, to list the nearest first
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ]);

        $today = today('Asia/Amman')->toDateString();

        $query = Nursery::query()->bookable($today)->inServedCity();

        if (! empty($filters['region'])) {
            $query->where('region', $filters['region']);
        }

        if (! empty($filters['area'])) {
            $query->where('area_id', $filters['area']);
        }

        // A nursery takes an age when one of its classrooms is for that group
        if (! empty($filters['age_group'])) {
            $query->whereHas('classrooms', fn ($room) => $room->where('age_group_id', $filters['age_group']));
        }

        // The range is on the monthly price; 0 is a real limit, so empty() is not used
        if (isset($filters['min_price'])) {
            $query->where('monthly_price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('monthly_price', '<=', $filters['max_price']);
        }

        // The name is matched last, among what the other filters left, so that typos can be forgiven
        $scores = [];

        if (! empty($filters['q'])) {
            foreach ((clone $query)->pluck('name', 'id') as $id => $name) {
                $score = FuzzyName::score($filters['q'], $name);

                if ($score !== null) {
                    $scores[$id] = $score;
                }
            }

            $query->whereIn('id', array_keys($scores));
        }

        // Reviews the admin hid do not count
        $visible = fn ($reviews) => $reviews->where('is_hidden', false);

        // select() must come before withCount(), which would otherwise select every column
        $query->select(['id', 'name', 'region', 'area_id', 'start_time', 'end_time', 'daily_price', 'monthly_price', 'logo', 'description', 'lat', 'lng'])
            ->with('images:id,nursery_id,path', 'area:id,name,name_en')
            ->withCount(['reviews' => $visible])
            ->withAvg(['reviews' => $visible], 'stars');

        // Sorted by name, the closest names come first
        if ($scores && ($filters['sort'] ?? 'name') === 'name') {
            asort($scores);
            $marks = implode(',', array_fill(0, count($scores), '?'));
            $query->orderByRaw("FIELD(id, $marks)", array_keys($scores));
        }

        match ($filters['sort'] ?? 'name') {
            'price'  => $query->orderBy('monthly_price'),
            'rating' => $query->orderByDesc('reviews_avg_stars'),
            default  => null,
        };

        // Nearest first, unless the names or another order were asked for. Those without a spot go last.
        // A degree of longitude is about 0.85 of a degree of latitude around Amman
        if (isset($filters['lat']) && ! $scores && empty($filters['sort'])) {
            $query->orderByRaw('lat IS NULL')->orderByRaw(
                '(lat - ?) * (lat - ?) + (lng - ?) * (lng - ?) * 0.72',
                [$filters['lat'], $filters['lat'], $filters['lng'], $filters['lng']]
            );
        }

        // three beside the map, the rest on the following pages
        $nurseries = $query->orderBy('name')
            ->paginate(3)
            ->through(function ($nursery) {
                // Cover picture only: the full gallery is for signed in parents
                $nursery->setAttribute('cover', $nursery->images->sortBy('id')->first()?->path);
                $nursery->unsetRelation('images');

                return $nursery;
            });

        $regions = Nursery::query()->bookable($today)->inServedCity()
            ->whereNotNull('region')
            ->distinct()
            ->orderBy('region')
            ->pluck('region');

        return response()->json([
            'regions'   => $regions,
            'areas'      => Area::orderBy('name')->get(['id', 'name', 'name_en']),
            'age_groups' => AgeGroup::where('is_active', true)->orderBy('min_months')->get(['id', 'name']),
            // nothing was spelled exactly like this, these are the closest
            'closest'   => $scores !== [] && min($scores) > 0,
            'nurseries' => $nurseries,
        ]);
    }

    // One nursery's public page: no phone, gallery or teachers, those are for signed in parents
    public function show(int $nursery): JsonResponse
    {
        // Reviews the admin hid do not count
        $visible = fn ($reviews) => $reviews->where('is_hidden', false);

        $record = Nursery::query()->bookable(today('Asia/Amman')->toDateString())
            ->select(['id', 'name', 'region', 'address', 'start_time', 'end_time', 'daily_price', 'monthly_price', 'logo', 'description', 'lat', 'lng'])
            ->with('images:id,nursery_id,path')
            ->withCount(['reviews' => $visible])
            ->withAvg(['reviews' => $visible], 'stars')
            ->findOrFail($nursery);

        $record->setAttribute('cover', $record->images->sortBy('id')->first()?->path);
        $record->unsetRelation('images');

        return response()->json(['nursery' => $record]);
    }

    // Who runs the nursery and who teaches there, open to every visitor.
    // Never a phone, an email or a file, and a teacher is shown by first name only
    public function people(int $nursery): JsonResponse
    {
        $record = Nursery::query()->bookable(today('Asia/Amman')->toDateString())->with('owner')->findOrFail($nursery);

        $teachers = $record->teachers()
            ->where('status', 'active')
            ->whereHas('user', fn ($user) => $user->where('status', 'active'))
            ->whereHas('classroom')
            ->with('user:id,name,photo', 'classroom.ageGroup', 'certificates')
            ->get()
            ->map(fn ($teacher) => [
                'name'             => Str::before(trim($teacher->user->name), ' '),
                'photo'            => $teacher->user->photo,
                'classroom'        => $teacher->classroom->name,
                'age_group'        => $teacher->classroom->ageGroup->name,
                'specialization'   => $teacher->specialization,
                'qualification'    => $teacher->qualification,
                'years_experience' => $teacher->years_experience,
                'bio'              => $teacher->bio,
                'certificates'     => $teacher->certificates->map->only(['title', 'issuer']),
            ])
            ->sortBy('classroom')
            ->values();

        return response()->json([
            'owner' => [
                'name'  => $record->owner->name,
                'photo' => $record->owner->photo,
                'since' => $record->owner->created_at?->year,
            ],
            'teachers' => $teachers,
        ]);
    }
}
