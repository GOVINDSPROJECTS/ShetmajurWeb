<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Labourer;
use App\Models\Group;
use App\Models\GroupDay;
use App\Models\LabourEntry;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    /**
     * Push unsynced local data to the server (Batch + Idempotent).
     */
    public function push(Request $request): JsonResponse
    {
        $request->validate([
            'labourers' => 'array',
            'groups' => 'array',
            'group_days' => 'array',
            'labour_entries' => 'array',
            'payments' => 'array',
        ]);

        return DB::transaction(function () use ($request) {
            $user = $request->user();

            // Process Labourers
            foreach ($request->input('labourers', []) as $data) {
                $user->labourers()->updateOrCreate(['id' => $data['id']], $data);
            }

            // Process Groups
            foreach ($request->input('groups', []) as $data) {
                $user->groups()->updateOrCreate(['id' => $data['id']], $data);
            }

            // Process Group Days
            foreach ($request->input('group_days', []) as $data) {
                GroupDay::updateOrCreate(['id' => $data['id']], $data);
            }

            // Process Labour Entries
            foreach ($request->input('labour_entries', []) as $data) {
                LabourEntry::updateOrCreate(['id' => $data['id']], $data);
            }

            // Process Payments
            foreach ($request->input('payments', []) as $data) {
                $user->payments()->updateOrCreate(['id' => $data['id']], $data);
            }

            return response()->json(['message' => 'Sync successful']);
        });
    }

    /**
     * Pull latest updates from the server (Delta Sync).
     */
    public function pull(Request $request): JsonResponse
    {
        $request->validate([
            'last_synced_at' => 'nullable|date',
        ]);

        $user = $request->user();
        $since = $request->last_synced_at;

        $query = function ($q) use ($since) {
            return $since ? $q->where('updated_at', '>', $since) : $q;
        };

        return response()->json([
            'labourers' => $query($user->labourers())->get(),
            'groups' => $query($user->groups())->get(),
            'group_days' => $query(GroupDay::whereIn('group_id', $user->groups()->pluck('id')))->get(),
            'labour_entries' => $query(LabourEntry::whereIn('labourer_id', $user->labourers()->pluck('id')))->get(),
            'payments' => $query($user->payments())->get(),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
