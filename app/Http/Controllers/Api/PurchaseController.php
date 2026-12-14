<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Recipe;
use App\Models\StepProgress;
use Illuminate\Http\Request;

/** Покупка платных рецептов / мастер-классов */
class PurchaseController extends Controller
{
    /** POST /purchase {recipe_id} — создаёт заказ и ссылку на оплату (1 минута на оплату) */
    public function store(Request $request)
    {
        $request->validate(['recipe_id' => ['required', 'integer']]);

        $recipe = Recipe::find($request->recipe_id);
        if (! $recipe) {
            return response()->json(['message' => 'Recipe not found'], 404);
        }
        if ($recipe->isFree()) {
            return response()->json(['message' => 'This recipe is free'], 400);
        }

        $purchase = Purchase::create([
            'user_id' => $request->user()->id,
            'recipe_id' => $recipe->id,
            'total_amount' => $recipe->price,
            'status' => Purchase::STATUS_PENDING,
            'expires_at' => now()->addMinutes(Purchase::PAYMENT_TIME_MINUTES),
        ]);

        // Ссылка на платёжный сервер: номер заказа + адрес нашего вебхука
        $paymentLink = config('services.payment.url')
            . '?order_id=' . $purchase->id
            . '&url=' . urlencode(url('/recipe-api/webhook'));

        return response()->json([
            'purchase_id' => $purchase->id,
            'status' => $purchase->status,
            'payment_link' => $paymentLink,
            'expires_at' => $purchase->expires_at->toJSON(),
        ], 201);
    }

    /** GET /purchases — список покупок пользователя */
    public function index(Request $request)
    {
        Purchase::expireOverdue();

        $purchases = $request->user()->purchases()->with('recipe.defaultImage')->latest()->get();

        return response()->json($purchases->map(fn (Purchase $p) => [
            'id' => $p->id,
            'recipe' => [
                'id' => $p->recipe->id,
                'title' => $p->recipe->title,
                'price' => $p->recipe->price,
                'default_image' => $p->recipe->defaultImage?->thumbnail_url,
            ],
            'total_amount' => $p->total_amount,
            'status' => $p->status,
            'paid_at' => $p->paid_at?->toJSON(),
            'expires_at' => $p->status === Purchase::STATUS_PENDING ? $p->expires_at?->toJSON() : null,
            'created_at' => $p->created_at?->toJSON(),
        ]));
    }

    /** GET /purchase/{id} — покупка + шаги рецепта с отметками о прохождении */
    public function show(Request $request, int $id)
    {
        Purchase::expireOverdue();

        $purchase = $this->findOwn($request, $id);
        if (! $purchase) {
            return response()->json(['message' => 'Purchase not found'], 404);
        }

        $recipe = $purchase->recipe;
        $progress = $this->progressMap($request, $recipe);

        return response()->json([
            'id' => $purchase->id,
            'recipe' => [
                'id' => $recipe->id,
                'title' => $recipe->title,
                'description' => $recipe->description,
                'price' => $recipe->price,
                'difficulty' => $recipe->difficulty,
                'cooking_time' => $recipe->cooking_time,
                'formatted_time' => $recipe->formatted_time,
                'steps' => $recipe->steps->map(fn ($step) => [
                    'id' => $step->id,
                    'title' => $step->title,
                    'description' => $step->description,
                    'order' => $step->order,
                    'is_completed' => isset($progress[$step->id]),
                    'completed_at' => $progress[$step->id] ?? null,
                ]),
            ],
            'status' => $purchase->status,
            'paid_at' => $purchase->paid_at?->toJSON(),
            'created_at' => $purchase->created_at?->toJSON(),
        ]);
    }

    /** GET /purchase/{id}/progress — прогресс прохождения шагов */
    public function progress(Request $request, int $id)
    {
        $purchase = $this->findOwn($request, $id);
        if (! $purchase) {
            return response()->json(['message' => 'Purchase not found'], 404);
        }

        $recipe = $purchase->recipe;
        $progress = $this->progressMap($request, $recipe);

        return response()->json([
            'purchase_id' => $purchase->id,
            'recipe_id' => $recipe->id,
            'recipe_title' => $recipe->title,
            'total_steps' => $recipe->steps->count(),
            'completed_steps' => count($progress),
            'steps' => $recipe->steps->map(fn ($step) => [
                'id' => $step->id,
                'title' => $step->title,
                'order' => $step->order,
                'completed' => isset($progress[$step->id]),
                'completed_at' => $progress[$step->id] ?? null,
            ]),
        ]);
    }

    /** Покупка текущего пользователя (чужие не видны) */
    private function findOwn(Request $request, int $id): ?Purchase
    {
        return $request->user()->purchases()->with('recipe.steps')->find($id);
    }

    /** [step_id => completed_at] по пройденным шагам рецепта */
    private function progressMap(Request $request, Recipe $recipe): array
    {
        return StepProgress::where('user_id', $request->user()->id)
            ->whereIn('step_id', $recipe->steps->pluck('id'))
            ->whereNotNull('completed_at')
            ->get()
            ->mapWithKeys(fn ($p) => [$p->step_id => $p->completed_at->toJSON()])
            ->all();
    }
}
