<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CatalogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Catalog::query();

        // Filter by group if provided
        if ($request->has('group') && $request->group) {
            $query->byGroup($request->group);
        }

        // Filter by active status
        if ($request->has('active') && $request->active !== '') {
            $query->where('is_active', $request->boolean('active'));
        }

        $catalogs = $query->ordered()->paginate(25);

        // Get unique groups for filter dropdown
        $groups = Catalog::distinct('group')->pluck('group');

        return Inertia::render('Admin/Catalogs/Index', [
            'catalogs' => $catalogs,
            'groups' => $groups,
            'filters' => $request->only(['group', 'active']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $groups = Catalog::distinct('group')->pluck('group');

        return Inertia::render('Admin/Catalogs/Create', [
            'groups' => $groups,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'group' => 'required|string|max:255',
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('catalogs')->where(function ($query) use ($request) {
                    return $query->where('group', $request->group);
                }),
            ],
            'value' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'metadata' => 'nullable|array',
        ]);

        Catalog::create($validated);

        return redirect()->route('admin.catalogs.index')
            ->with('success', 'Catalog item created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Catalog $catalog)
    {
        return Inertia::render('Admin/Catalogs/Show', [
            'catalog' => $catalog,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Catalog $catalog)
    {
        $groups = Catalog::distinct('group')->pluck('group');

        return Inertia::render('Admin/Catalogs/Edit', [
            'catalog' => $catalog,
            'groups' => $groups,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Catalog $catalog)
    {
        $validated = $request->validate([
            'group' => 'required|string|max:255',
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('catalogs')->where(function ($query) use ($request, $catalog) {
                    return $query->where('group', $request->group)
                        ->where('id', '!=', $catalog->id);
                }),
            ],
            'value' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'metadata' => 'nullable|array',
        ]);

        $catalog->update($validated);

        return redirect()->route('admin.catalogs.index')
            ->with('success', 'Catalog item updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Catalog $catalog)
    {
        $catalog->delete();

        return redirect()->route('admin.catalogs.index')
            ->with('success', 'Catalog item deleted successfully.');
    }

    /**
     * Get catalog items by group (API endpoint)
     */
    public function getByGroup(Request $request, $group)
    {
        $catalogs = Catalog::byGroup($group)
            ->active()
            ->ordered()
            ->get(['id', 'key', 'value', 'description']);

        return response()->json($catalogs);
    }
}
