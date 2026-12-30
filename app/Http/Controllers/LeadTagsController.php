<?php

namespace App\Http\Controllers;

use App\Lead;

class LeadTagsController extends Controller
{
    public function store(Lead $lead)
    {
        $this->authorize('update', $lead);
        $lead->attachTags([request('tag')]);

        return response()->json();
    }

    public function destroy(Lead $lead, $tag)
    {
        $this->authorize('update', $lead);
        $lead->detachTag($tag);

        return response()->json();
    }
}
