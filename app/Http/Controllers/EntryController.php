<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Group;
use App\Models\GroupDay;
use App\Models\LabourEntry;
use Illuminate\Http\JsonResponse;

class EntryController extends Controller
{
    /**
     * Add a day to a group (Idempotent).
     */
    public function storeGroupDay(Request $request, string $groupId): JsonResponse
    {
        $request->validate([
            'id' => 'required|uuid',
            'date' => 'required|date',
            'transport_cost' => 'nullable|numeric',
        ]);

        $group = $request->user()->groups()->findOrFail($groupId);

        $day = $group->groupDays()->updateOrCreate(
            ['id' => $request->id],
            $request->only(['date', 'transport_cost'])
        );

        return response()->json($day);
    }

    /**
     * Add a labour entry to a group day (Idempotent).
     */
    public function storeLabourEntry(Request $request, string $dayId): JsonResponse
    {
        $request->validate([
            'id' => 'required|uuid',
            'labourer_id' => 'required|uuid|exists:labourers,id',
            'quantity' => 'required|numeric',
            'amount' => 'required|numeric',
            'status' => 'required|in:paid,unpaid',
        ]);

        // Ensure the day belongs to the user via group
        $day = GroupDay::whereHas('group', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->findOrFail($dayId);

        $entry = $day->labourEntries()->updateOrCreate(
            ['id' => $request->id],
            $request->only(['labourer_id', 'quantity', 'amount', 'status'])
        );

        return response()->json($entry);
    }

    /**
     * Batch mark entries as paid.
     */
    public function markPaid(Request $request): JsonResponse
    {
        $request->validate([
            'entry_ids' => 'required|array',
            'entry_ids.*' => 'uuid|exists:labour_entries,id',
        ]);

        $count = LabourEntry::whereIn('id', $request->entry_ids)
            ->whereHas('groupDay.group', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->update(['status' => 'paid']);

        return response()->json([
            'message' => "{$count} entries marked as paid",
            'updated_count' => $count,
        ]);
    }
}
