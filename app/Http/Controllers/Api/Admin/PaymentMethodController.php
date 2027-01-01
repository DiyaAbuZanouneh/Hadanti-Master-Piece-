<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// What the pricing page lists under the ways to pay. It changes the words shown, not how money is taken
class PaymentMethodController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(PaymentMethod::orderBy('sort_order')->orderBy('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $method = PaymentMethod::create($this->data($request));

        return response()->json(['message' => 'Payment method created', 'payment_method' => $method], 201);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->update($this->data($request, $paymentMethod));

        return response()->json(['message' => 'Payment method updated', 'payment_method' => $paymentMethod]);
    }

    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->delete();

        return response()->json(['message' => 'Payment method deleted']);
    }

    private function data(Request $request, ?PaymentMethod $method = null): array
    {
        return $request->validate([
            'name'           => ['required', 'string', 'max:100', Rule::unique('payment_methods', 'name')->ignore($method?->id)],
            'name_en'        => ['required', 'string', 'max:100'],
            'description'    => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:255'],
            'is_available'   => ['required', 'boolean'],
            'sort_order'     => ['required', 'integer', 'min:0', 'max:999'],
        ]);
    }
}
