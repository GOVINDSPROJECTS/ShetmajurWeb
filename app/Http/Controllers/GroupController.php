<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Group;
use Illuminate\Http\JsonResponse;

class GroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $groups = $request->user()->groups()->with('groupDays.labourEntries')->get();
        return response()->json($groups);
    }

    /**
     * Store a newly created resource in storage (Idempotent).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|uuid',
            'work_type' => 'required|string',
            'rate_per_unit' => 'required|numeric',
            'labour_source' => 'required|in:local,outside',
            'status' => 'required|in:running,paid',
        ]);

        $group = $request->user()->groups()->updateOrCreate(
            ['id' => $request->id],
            $request->only(['work_type', 'rate_per_unit', 'labour_source', 'status'])
        );

        return response()->json($group);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $group = $request->user()->groups()->with('groupDays.labourEntries')->findOrFail($id);
        return response()->json($group);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'status' => 'sometimes|in:running,paid',
            'rate_per_unit' => 'sometimes|numeric',
        ]);

        $group = $request->user()->groups()->findOrFail($id);
        $group->update($request->only(['status', 'rate_per_unit']));

        return response()->json($group);
    }
}
