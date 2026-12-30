<?php

namespace App\Http\Controllers;

use App\Ticket;

class TicketsTagsController extends Controller
{
    public function store(Ticket $ticket)
    {
        $this->authorize('update', $ticket);
        $ticket->attachTags([request('tag')]);

        return response()->json();
    }

    public function destroy(Ticket $ticket, $tag)
    {
        $this->authorize('update', $ticket);
        $ticket->detachTag($tag);

        return response()->json();
    }
}
