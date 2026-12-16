<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $divisions = Division::query()
            ->withCount('users')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.divisions.index', [
            'divisions' => $divisions,
            'filters' => $filters,
            'totalDivisions' => Division::count(),
            'activeDivisions' => Division::where('is_active', true)->count(),
            'inactiveDivisions' => Division::where('is_active', false)->count(),
            'assignedStaff' => \App\Models\User::whereNotNull('division_id')->count(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['name' => ['required','string','max:150','unique:divisions,name'], 'code' => ['nullable','string','max:30','unique:divisions,code'], 'description' => ['nullable','string','max:2000']]);
        $division = Division::create($data);
        $audit->record('division.created','division',(string)$division->id,'Created a division.',$request->user(),$data);
        return redirect()->route('admin.divisions.index')->with('status','Division created.');
    }

    public function update(Request $request, Division $division, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['name' => ['required','string','max:150',Rule::unique('divisions','name')->ignore($division)], 'code' => ['nullable','string','max:30',Rule::unique('divisions','code')->ignore($division)], 'description' => ['nullable','string','max:2000']]);
        $before = $division->only(['name','code','description']);
        $division->update($data);
        $audit->record('division.updated','division',(string)$division->id,'Updated a division.',$request->user(),['before'=>$before,'after'=>$data]);
        return redirect()->route('admin.divisions.index')->with('status','Division updated.');
    }

    public function toggleStatus(Request $request, Division $division, AuditLogger $audit): RedirectResponse
    {
        $active = ! $division->is_active;
        $division->update(['is_active'=>$active]);
        $audit->record($active?'division.activated':'division.deactivated','division',(string)$division->id,'Changed division status.',$request->user(),['is_active'=>$active]);
        return redirect()->route('admin.divisions.index')->with('status',$active?'Division activated.':'Division deactivated.');
    }

    public function destroy(Request $request, Division $division, AuditLogger $audit): RedirectResponse
    {
        if ($division->users()->exists()) throw ValidationException::withMessages(['division'=>'This division still has assigned staff. Reassign them before deleting it.']);
        $summary = $division->only(['name','code','description']);
        $division->delete();
        $audit->record('division.deleted','division',(string)$division->id,'Deleted an unassigned division.',$request->user(),$summary);
        return redirect()->route('admin.divisions.index')->with('status','Division deleted.');
    }
}
