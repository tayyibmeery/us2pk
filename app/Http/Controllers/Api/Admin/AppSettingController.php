<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AppSetting;
use Illuminate\Http\Request;

class AppSettingController extends Controller
{
    /**
     * GET /admin/settings
     * Return the settings that the UI needs.
     */
    public function index()
    {
        return response()->json([
            'item_purchase_account_id' => AppSetting::get('item_purchase_account_id'),
        ]);
    }

    /**
     * PUT /admin/settings
     * Accepts:
     *   item_purchase_account_id : int|null
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'item_purchase_account_id' => 'nullable|exists:accounts,id',
        ]);

        // Validate it's an asset account if provided
        if (!empty($validated['item_purchase_account_id'])) {
            $acc = Account::find($validated['item_purchase_account_id']);
            if (!$acc || $acc->acc_class !== 'Assets') {
                return response()->json([
                    'message' => 'Item purchase account must be an Assets-class account.',
                ], 422);
            }
            if (!$acc->is_active) {
                return response()->json([
                    'message' => 'The selected account is inactive.',
                ], 422);
            }
        }

        AppSetting::set(
            'item_purchase_account_id',
            $validated['item_purchase_account_id'] ?? null
        );

        return response()->json([
            'message'                  => 'Settings saved.',
            'item_purchase_account_id' => AppSetting::get('item_purchase_account_id'),
        ]);
    }
}
