<?php

namespace App\Http\Controllers;

use App\Models\Events;

class EventsController extends Controller
{
    public function show(string $slug)
    {
        $event = Events::where('slug', $slug)->firstOrFail();

        return view('events.show', [
            'event' => $event,
            'upcoming' => Events::where('end_time', '>', now())->whereKeyNot($event->id)->orderBy('start_time')->take(3)->get(),
        ]);
    }
}
