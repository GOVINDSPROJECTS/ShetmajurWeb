<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Labourer;
use Illuminate\Http\JsonResponse;

class LabourerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $labourers = $request->user()->labourers()->get();
        return response()->json($labourers);
    }

    /**
     * Store a newly created resource in storage (Idempotent).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|uuid',
            'name' => 'required|string|max:255',
        ]);

        $labourer = $request->user()->labourers()->updateOrCreate(
            ['id' => $request->id],
            ['name' => $request->name]
        );

        return response()->json($labourer);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $labourer = $request->user()->labourers()->findOrFail($id);
        return response()->json($labourer);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $labourer = $request->user()->labourers()->findOrFail($id);
        $labourer->delete();

        return response()->json(['message' => 'Labourer deleted successfully']);
    }
}
