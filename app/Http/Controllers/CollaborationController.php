<?php

namespace App\Http\Controllers;

use App\Models\TeamCollaboration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CollaborationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAdminAccess(), 403);

        $query = TeamCollaboration::with(['creator', 'assignee']);

        if ($request->filled('department') && $request->department !== 'all') {
            $query->where('department', $request->department);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->latest()->paginate(20)->withQueryString();

        $teamMembers = User::whereIn('role', ['admin', 'staff', 'finance'])
            ->where(fn($q) => $q->where('is_blocked', false)->orWhereNull('is_blocked'))
            ->orderBy('name')
            ->get();

        $counts = [
            'open'        => TeamCollaboration::where('status', 'open')->count(),
            'in_progress' => TeamCollaboration::where('status', 'in_progress')->count(),
            'completed'   => TeamCollaboration::where('status', 'completed')->count(),
        ];

        return view('collaboration.index', compact('items', 'teamMembers', 'counts', 'user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAdminAccess(), 403);

        $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'nullable|string|max:2000',
            'department'  => 'required|in:all,admin,staff,finance',
            'priority'    => 'required|in:low,medium,high,urgent',
            'assigned_to' => 'nullable|exists:users,id',
            'due_date'    => 'nullable|date',
        ]);

        TeamCollaboration::create([
            'created_by'  => $user->id,
            'assigned_to' => $request->assigned_to,
            'title'       => $request->title,
            'description' => $request->description,
            'department'  => $request->department,
            'priority'    => $request->priority,
            'status'      => 'open',
            'due_date'    => $request->due_date,
        ]);

        return back()->with('success', 'Collaboration task added.');
    }

    public function updateStatus(Request $request, TeamCollaboration $item)
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAdminAccess(), 403);

        $request->validate(['status' => 'required|in:open,in_progress,completed']);
        $item->update(['status' => $request->status]);

        return back()->with('success', 'Collaboration item status updated.');
    }

    public function destroy(TeamCollaboration $item)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || $item->created_by === $user->id), 403);
        $item->delete();

        return back()->with('success', 'Collaboration item removed.');
    }
}
