<?php

namespace App\Http\Controllers;

use App\Lead;

class LeadTasksController extends Controller
{
    public function index(Lead $lead)
    {
        $this->authorize('view', $lead);

        return view('leads.tasks.index', ['lead' => $lead]);
    }

    public function store(Lead $lead)
    {
        $this->authorize('update', $lead);
        $lead->tasks()->create([
            'user_id' => auth()->user()->id,
        ] + request()->only(['body', 'date', 'datetime', 'completed']));

        return back();
    }
}
