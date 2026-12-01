<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\OwnerTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    public function index()
    {
        $owners = Owner::withSum(['transactions as total_capital' => fn($q) => $q->where('type', 'capital_in')], 'amount')
            ->withSum(['transactions as total_drawings' => fn($q) => $q->whereIn('type', ['drawing', 'profit_distribution'])], 'amount')
            ->get()
            ->map(function ($owner) {
                $owner->balance = ($owner->total_capital ?? 0) - ($owner->total_drawings ?? 0);
                return $owner;
            });

        $totalShare = $owners->sum('share_percentage');

        return response()->json([
            'data' => $owners,
            'total_share_percentage' => $totalShare,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'share_percentage' => 'required|numeric|min:0|max:100',
        ]);

        $owner = Owner::create($validated);
        return response()->json($owner, 201);
    }

    public function update(Request $request, Owner $owner)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'share_percentage' => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);

        $owner->update($validated);
        return response()->json($owner);
    }

    public function destroy(Owner $owner)
    {
        $owner->delete();
        return response()->json(['message' => 'Owner deleted successfully']);
    }

    // --- Transactions ---

    public function transactions(Owner $owner)
    {
        return response()->json($owner->transactions()->orderByDesc('date')->get());
    }

    public function storeTransaction(Request $request, Owner $owner)
    {
        $validated = $request->validate([
            'type' => 'required|in:capital_in,drawing,profit_distribution',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $transaction = $owner->transactions()->create($validated);

        return response()->json($transaction, 201);
    }
}
