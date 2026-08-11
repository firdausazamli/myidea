<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoutineCompletionRequest;
use App\Models\Routine;
use Illuminate\Http\RedirectResponse;

class RoutineCompletionController extends Controller
{
    public function toggle(StoreRoutineCompletionRequest $request, Routine $routine): RedirectResponse
    {
        $date = $request->validated('date');

        $completion = $routine->completions()->where('date', $date)->first();

        if ($completion) {
            $completion->delete();
        } else {
            $routine->completions()->create(['date' => $date]);
        }

        return back();
    }
}
