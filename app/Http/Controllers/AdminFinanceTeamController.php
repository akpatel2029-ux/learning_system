<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminFinanceTeamController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'finance');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('employee_id', 'like', "%{$s}%")
                  ->orWhere('position', 'like', "%{$s}%");
            });
        }

        $members = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total'   => User::where('role', 'finance')->count(),
            'active'  => User::where('role', 'finance')->where('is_blocked', false)->count(),
            'blocked' => User::where('role', 'finance')->where('is_blocked', true)->count(),
        ];

        return view('admin.finance-team.index', compact('members', 'stats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|string|min:4|max:100',
            'position'     => 'nullable|string|max:100',
            'department'   => 'nullable|string|max:120',
            'employee_id'  => 'nullable|string|max:60',
            'joining_date' => 'nullable|date',
        ]);

        $count = User::where('role', 'finance')->count() + 1;
        $empId = $request->employee_id ?: ('LC-FIN-' . str_pad($count, 3, '0', STR_PAD_LEFT));

        $member = User::create([
            'name'         => $request->name,
            'email'        => strtolower($request->email),
            'password'     => Hash::make($request->password),
            'role'         => 'finance',
            'created_by'   => Auth::id(),
            'position'     => $request->position ?: 'Finance Officer',
            'department'   => $request->department ?: 'Finance & Accounts',
            'employee_id'  => $empId,
            'joining_date' => $request->joining_date ?: now()->toDateString(),
            'is_blocked'   => false,
        ]);

        ActivityLogger::log('finance_team.created', 'User', $member->id, $member->name, "Email: {$member->email}");

        return back()->with('success', "Finance Team member \"{$member->name}\" created successfully.");
    }

    public function update(Request $request, User $member)
    {
        abort_if($member->role !== 'finance', 404);

        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email,' . $member->id,
            'position'     => 'nullable|string|max:100',
            'department'   => 'nullable|string|max:120',
            'employee_id'  => 'nullable|string|max:60',
            'joining_date' => 'nullable|date',
            'password'     => 'nullable|string|min:4|max:100',
        ]);

        $data = [
            'name'         => $request->name,
            'email'        => strtolower($request->email),
            'position'     => $request->position ?: 'Finance Officer',
            'department'   => $request->department ?: 'Finance & Accounts',
            'employee_id'  => $request->employee_id ?: $member->employee_id,
            'joining_date' => $request->joining_date,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $member->update($data);

        ActivityLogger::log('finance_team.updated', 'User', $member->id, $member->name, "Email: {$member->email}");

        return back()->with('success', "Finance credentials for \"{$member->name}\" updated.");
    }

    public function toggleBlock(User $member)
    {
        abort_if($member->role !== 'finance', 404);

        $member->update(['is_blocked' => !$member->is_blocked]);
        $action = $member->is_blocked ? 'blocked' : 'unblocked';

        ActivityLogger::log("finance_team.{$action}", 'User', $member->id, $member->name);

        return back()->with('success', "Finance login access for \"{$member->name}\" has been {$action}.");
    }

    public function destroy(User $member)
    {
        abort_if($member->role !== 'finance', 404);
        $name = $member->name;
        $member->delete();

        ActivityLogger::log('finance_team.deleted', 'User', null, $name);

        return back()->with('success', "Finance Team member \"{$name}\" removed.");
    }
}
