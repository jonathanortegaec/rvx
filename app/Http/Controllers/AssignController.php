<?php

namespace App\Http\Controllers;

use App\Models\Assign;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AssignController extends Controller
{
    public function index()
    {
        $assigns = Assign::with('delivery')->orderBy('id', 'desc')->paginate(25);
        return Inertia::render('Assigns/Index', [
            'assigns' => $assigns,
        ]);
    }

    public function create()
    {
        return Inertia::render('Assigns/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'route' => 'required|string',
            // add additional validation rules if needed
        ]);

        Assign::create($data);
        return redirect()->route('assigns.index')->with('success', 'Assign created');
    }

    public function edit(Assign $assign)
    {
        return Inertia::render('Assigns/Edit', [
            'assign' => $assign,
        ]);
    }

    public function update(Request $request, Assign $assign)
    {
        $data = $request->validate([
            'route' => 'required|string',
        ]);
        $assign->update($data);
        return redirect()->route('assigns.index')->with('success', 'Assign updated');
    }

    public function destroy(Assign $assign)
    {
        $assign->delete();
        return redirect()->route('assigns.index')->with('success', 'Assign deleted');
    }
}
