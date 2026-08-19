<?php

namespace App\Http\Controllers;

use App\Models\Routine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class RoutineTimerController extends Controller
{
    public function start(Routine $routine): RedirectResponse
    {
        abort_unless($routine->has_timer && $routine->canStartTimer(), 422);

        $routine->update(['timer_started_at' => Carbon::now()]);

        return back();
    }

    public function stop(Routine $routine): RedirectResponse
    {
        $routine->update(['timer_started_at' => null]);

        return back();
    }
}
