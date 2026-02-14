<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Payment;
use App\Models\LabourEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    /**
     * Store a payment and update entries atomically.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|uuid',
            'group_id' => 'required|uuid|exists:groups,id',
            'method' => 'required|in:individual,transport',
            'paid_at' => 'required|date',
            'total_amount' => 'required|numeric',
            'entry_ids' => 'required|array',
            'entry_ids.*' => 'uuid|exists:labour_entries,id',
        ]);

        return DB::transaction(function () use ($request) {
            // 1. Create payment record
            $payment = $request->user()->payments()->updateOrCreate(
                ['id' => $request->id],
                $request->only(['group_id', 'method', 'paid_at', 'total_amount'])
            );

            // 2. Mark entries as paid if they belong to this user
            $count = LabourEntry::whereIn('id', $request->entry_ids)
                ->whereHas('groupDay.group', function ($query) use ($request) {
                    $query->where('user_id', $request->user()->id);
                })
                ->update(['status' => 'paid']);

            return response()->json([
                'payment' => $payment,
                'entries_updated_count' => $count,
            ]);
        });
    }

    /**
     * List user's payments.
     */
    public function index(Request $request): JsonResponse
    {
        $payments = $request->user()->payments()->with('group')->get();
        return response()->json($payments);
    }
}
