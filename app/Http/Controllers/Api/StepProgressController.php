<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Step;
use App\Models\StepProgress;
use Illuminate\Http\Request;

/** Отметка о прохождении шага рецепта */
class StepProgressController extends Controller
{
    /** POST /steps/{stepId}/complete {recipe_id, completed} */
    public function complete(Request $request, int $stepId)
    {
        $request->validate([
            'recipe_id' => ['required', 'integer'],
            'completed' => ['required', 'boolean'],
        ]);

        $step = Step::where('recipe_id', $request->recipe_id)->find($stepId);
        if (! $step) {
            return response()->json(['message' => 'Step not found'], 404);
        }

        // Отмечать шаги можно только в купленном (оплаченном) рецепте
        $purchased = $request->user()->purchases()
            ->where('recipe_id', $step->recipe_id)
            ->where('status', Purchase::STATUS_PAID)
            ->exists();
        if (! $purchased) {
            return response()->json(['message' => 'Forbidden for you'], 403);
        }

        $progress = StepProgress::updateOrCreate(
            ['user_id' => $request->user()->id, 'step_id' => $step->id],
            ['completed_at' => $request->boolean('completed') ? now() : null],
        );

        return response()->json([
            'success' => true,
            'message' => $request->boolean('completed') ? 'Step marked as completed' : 'Step marked as not completed',
            'step' => [
                'id' => $step->id,
                'title' => $step->title,
                'completed' => $progress->completed_at !== null,
                'completed_at' => $progress->completed_at?->toJSON(),
            ],
        ]);
    }
}
