<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ActivityLog::class);

        $logs = ActivityLog::query()
            ->visibleTo($request->user())
            ->when($request->string('category')->toString(), fn ($query, $category) => $query->where('category', $category))
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('action', 'like', '%'.$search.'%')
                    ->orWhere('subject_type', 'like', '%'.$search.'%');
            }))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('manage.logs.index', compact('logs'));
    }
}
