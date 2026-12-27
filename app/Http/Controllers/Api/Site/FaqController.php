<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    // Both languages are sent: the page switches language without asking again
    public function index(): JsonResponse
    {
        return response()->json([
            'faqs' => Faq::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'category', 'question_ar', 'question_en', 'answer_ar', 'answer_en']),
        ]);
    }
}
