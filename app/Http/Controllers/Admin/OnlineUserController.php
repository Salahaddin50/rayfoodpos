<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportFileRequest;
use App\Http\Requests\OnlineUserRequest;
use App\Http\Resources\OnlineUserResource;
use App\Exports\OnlineUserExport;
use App\Exports\OnlineUserSampleExport;
use App\Imports\OnlineUserImport;
use App\Models\CampaignActivity;
use App\Models\CashbackActivity;
use App\Models\OnlineUser;
use App\Services\OnlineUserService;
use App\Support\WhatsAppNormalizer;
use App\Traits\DefaultAccessModelTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Maatwebsite\Excel\Facades\Excel;

class OnlineUserController extends Controller implements HasMiddleware
{
    use DefaultAccessModelTrait;

    public function __construct(private readonly OnlineUserService $onlineUserService)
    {
    }

    public static function middleware(): array
    {
        return [
            // Only admins can access this section (per requirement).
            new Middleware('permission:online_users', only: ['index', 'export', 'downloadSample', 'import', 'cashbackActivities', 'campaignActivities']),
            new Middleware('permission:online_users_create', only: ['store']),
            new Middleware('permission:online_users_edit', only: ['update', 'resetRedeemPin']),
            new Middleware('permission:online_users_delete', only: ['destroy', 'destroyBulk']),
        ];
    }

    public function index(Request $request)
    {
        try {
            // Ensure DB-backed list exists (including dining-table orders when whatsapp is provided)
            $this->onlineUserService->ensureSyncedForCurrentBranch();

            return OnlineUserResource::collection(
                OnlineUser::with(['campaign', 'cashback'])
                    ->orderByRaw('COALESCE(last_order_at, created_at) DESC')
                    ->orderByDesc('id')
                    ->get()
            );
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function export()
    {
        try {
            $this->onlineUserService->ensureSyncedForCurrentBranch();
            return Excel::download(new OnlineUserExport(), 'Online Users.xlsx');
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function downloadSample()
    {
        try {
            return Excel::download(new OnlineUserSampleExport(), 'Online Users Import Sample.xlsx');
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function import(ImportFileRequest $request)
    {
        try {
            Excel::import(new OnlineUserImport(), $request->file('file'));
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(OnlineUserRequest $request)
    {
        try {
            $data = $request->validated();

            $branchId = $this->branch();
            $whatsapp = WhatsAppNormalizer::normalize($data['whatsapp'] ?? null);
            if ($whatsapp === '') {
                return response(['status' => false, 'message' => 'Invalid WhatsApp number'], 422);
            }

            $exists = OnlineUser::where('branch_id', $branchId)->where('whatsapp', $whatsapp)->exists();
            if ($exists) {
                return response(['status' => false, 'message' => 'WhatsApp number already exists'], 422);
            }

            $cashbackId = $data['cashback_id'] ?? null;
            $campaignId = $data['campaign_id'] ?? null;
            $onlineUser = OnlineUser::create([
                'branch_id'          => $branchId,
                'whatsapp'           => $whatsapp,
                'location'           => $data['location'] ?? null,
                'campaign_id'        => $campaignId,
                'campaign_joined_at' => $campaignId ? now() : null,
                'cashback_id'        => $cashbackId,
                'cashback_balance'   => 0,
                'cashback_joined_at' => $cashbackId ? now() : null,
                'cashback_status'    => $cashbackId ? \App\Enums\Status::ACTIVE : null,
            ]);

            if ($campaignId) {
                CampaignActivity::log(
                    $onlineUser,
                    CampaignActivity::TYPE_JOIN,
                    CampaignActivity::SOURCE_ADMIN,
                    'Enrolled by admin',
                    (int) $campaignId
                );
            }

            if ($cashbackId) {
                CashbackActivity::log(
                    $onlineUser,
                    CashbackActivity::TYPE_JOIN,
                    0,
                    0,
                    CashbackActivity::SOURCE_ADMIN,
                    'Enrolled by admin',
                    (int) $cashbackId
                );
            }

            return new OnlineUserResource($onlineUser->load(['campaign', 'cashback']));
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(OnlineUserRequest $request, OnlineUser $onlineUser)
    {
        try {
            $data = $request->validated();
            $branchId = $this->branch();

            $whatsapp = WhatsAppNormalizer::normalize($data['whatsapp'] ?? null);
            if ($whatsapp === '') {
                return response(['status' => false, 'message' => 'Invalid WhatsApp number'], 422);
            }

            $duplicate = OnlineUser::where('branch_id', $branchId)
                ->where('whatsapp', $whatsapp)
                ->where('id', '!=', $onlineUser->id)
                ->exists();
            if ($duplicate) {
                return response(['status' => false, 'message' => 'WhatsApp number already exists'], 422);
            }

            $cashbackId = $data['cashback_id'] ?? null;
            $campaignId = $data['campaign_id'] ?? null;
            $previousCashbackId = $onlineUser->cashback_id;
            $previousCampaignId = $onlineUser->campaign_id;
            $balanceBefore = (float) ($onlineUser->cashback_balance ?? 0);
            $payload = [
                'whatsapp'    => $whatsapp,
                'location'    => $data['location'] ?? null,
                'campaign_id' => $campaignId,
                'cashback_id' => $cashbackId,
            ];

            if (!$campaignId) {
                $payload['campaign_joined_at'] = null;
                $payload['campaign_manual_order_count'] = null;
            } elseif ((int) $onlineUser->campaign_id !== (int) $campaignId) {
                $payload['campaign_joined_at'] = now();
                $payload['campaign_manual_order_count'] = null;
            }

            if (!$cashbackId) {
                $payload['cashback_balance'] = 0;
                $payload['cashback_joined_at'] = null;
                $payload['cashback_status'] = null;
            } elseif ((int) $onlineUser->cashback_id !== (int) $cashbackId) {
                $payload['cashback_joined_at'] = now();
                $payload['cashback_status'] = \App\Enums\Status::ACTIVE;
                if ($onlineUser->cashback_id === null) {
                    $payload['cashback_balance'] = 0;
                }
            }

            $onlineUser->update($payload);
            $onlineUser = $onlineUser->fresh()->load(['campaign', 'cashback']);

            if (!$campaignId && $previousCampaignId) {
                CampaignActivity::log(
                    $onlineUser,
                    CampaignActivity::TYPE_REMOVE,
                    CampaignActivity::SOURCE_ADMIN,
                    'Removed by admin',
                    (int) $previousCampaignId
                );
            } elseif ($campaignId && (int) $previousCampaignId !== (int) $campaignId) {
                CampaignActivity::log(
                    $onlineUser,
                    CampaignActivity::TYPE_JOIN,
                    CampaignActivity::SOURCE_ADMIN,
                    $previousCampaignId ? 'Switched campaign by admin' : 'Enrolled by admin',
                    (int) $campaignId
                );
            }

            if (!$cashbackId && $previousCashbackId) {
                CashbackActivity::log(
                    $onlineUser,
                    CashbackActivity::TYPE_REMOVE,
                    $balanceBefore,
                    0,
                    CashbackActivity::SOURCE_ADMIN,
                    'Removed by admin',
                    (int) $previousCashbackId
                );
            } elseif ($cashbackId && (int) $previousCashbackId !== (int) $cashbackId) {
                CashbackActivity::log(
                    $onlineUser,
                    CashbackActivity::TYPE_JOIN,
                    $balanceBefore,
                    (float) ($onlineUser->cashback_balance ?? 0),
                    CashbackActivity::SOURCE_ADMIN,
                    $previousCashbackId ? 'Switched cashback program by admin' : 'Enrolled by admin',
                    (int) $cashbackId
                );
            }

            return new OnlineUserResource($onlineUser);
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(OnlineUser $onlineUser)
    {
        try {
            $onlineUser->delete();
            return response(['status' => true]);
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroyBulk(Request $request)
    {
        try {
            $request->validate([
                'ids'   => 'required|array|min:1',
                'ids.*' => 'integer',
            ]);

            $ids = collect($request->input('ids'))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            if (empty($ids)) {
                return response(['status' => false, 'message' => 'No users selected.'], 422);
            }

            // BranchScope keeps this limited to the current branch.
            $deleted = OnlineUser::whereIn('id', $ids)->delete();

            return response([
                'status'  => true,
                'deleted' => $deleted,
            ]);
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    /**
     * Update campaign progress for an online user
     * Allows admin to adjust order count, reset progress, or remove campaign
     */
    public function updateCampaignProgress(Request $request, OnlineUser $onlineUser)
    {
        try {
            $request->validate([
                'action' => 'required|in:reset,adjust,remove,complete',
                'order_count' => 'nullable|integer|min:0', // For adjust action - sets manual order count
            ]);

            $action = $request->input('action');

            switch ($action) {
                case 'reset':
                    // Reset campaign progress - clear manual count and reset join date to now
                    // Also delete any completion records so frontend doesn't show it as completed
                    $deletedCount = 0;
                    try {
                        if ($onlineUser->campaign_id) {
                            // Delete completion records for this specific campaign
                            $deletedCount = \App\Models\CampaignCompletion::withoutGlobalScopes()
                                ->where('campaign_id', $onlineUser->campaign_id)
                                ->where('branch_id', $onlineUser->branch_id)
                                ->where('whatsapp', $onlineUser->whatsapp)
                                ->delete();
                            
                            // Also try to delete with possible whatsapp variations (in case of normalization issues)
                            $whatsappVariations = [
                                $onlineUser->whatsapp,
                                str_replace('+994', '+9940', $onlineUser->whatsapp),
                                str_replace('+', '', $onlineUser->whatsapp),
                                substr($onlineUser->whatsapp, -9), // Last 9 digits
                            ];
                            
                            foreach (array_unique($whatsappVariations) as $whatsappVar) {
                                if ($whatsappVar && $whatsappVar !== $onlineUser->whatsapp) {
                                    $deletedCount += \App\Models\CampaignCompletion::withoutGlobalScopes()
                                        ->where('campaign_id', $onlineUser->campaign_id)
                                        ->where('branch_id', $onlineUser->branch_id)
                                        ->where('whatsapp', $whatsappVar)
                                        ->delete();
                                }
                            }
                            
                            \Log::info('Deleted completion records on campaign reset', [
                                'online_user_id' => $onlineUser->id,
                                'campaign_id' => $onlineUser->campaign_id,
                                'whatsapp' => $onlineUser->whatsapp,
                                'deleted_count' => $deletedCount,
                            ]);
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to delete completion record on reset', [
                            'error' => $e->getMessage(),
                            'online_user_id' => $onlineUser->id,
                        ]);
                    }
                    
                    $countBefore = $onlineUser->campaign_manual_order_count;
                    $campaignIdForLog = $onlineUser->campaign_id ? (int) $onlineUser->campaign_id : null;
                    $onlineUser->update([
                        'campaign_joined_at' => now(),
                        'campaign_manual_order_count' => null, // Clear manual override
                    ]);
                    CampaignActivity::log(
                        $onlineUser->fresh(),
                        CampaignActivity::TYPE_RESET,
                        CampaignActivity::SOURCE_ADMIN,
                        'Progress reset by admin',
                        $campaignIdForLog,
                        null,
                        $countBefore !== null ? (int) $countBefore : null,
                        null
                    );
                    return response([
                        'status' => true,
                        'message' => 'Campaign progress reset successfully. Order count will start from now.' . ($deletedCount > 0 ? " Deleted {$deletedCount} completion record(s)." : ''),
                    ]);

                case 'adjust':
                    // Directly set manual order count (e.g., set to 5/8)
                    $desiredOrderCount = $request->input('order_count', 0);
                    if ($desiredOrderCount < 0) {
                        return response(['status' => false, 'message' => 'Order count cannot be negative'], 422);
                    }
                    
                    if (!$onlineUser->campaign_id || !$onlineUser->campaign) {
                        return response(['status' => false, 'message' => 'User is not enrolled in a campaign'], 422);
                    }

                    $countBefore = $onlineUser->campaign_manual_order_count !== null
                        ? (int) $onlineUser->campaign_manual_order_count
                        : null;
                    
                    // Directly set the manual order count
                    $onlineUser->campaign_manual_order_count = $desiredOrderCount;
                        $saved = $onlineUser->save();
                        
                        if (!$saved) {
                        \Log::error('Failed to save campaign_manual_order_count', [
                                'online_user_id' => $onlineUser->id,
                            'desired_order_count' => $desiredOrderCount,
                                ]);
                        return response(['status' => false, 'message' => 'Failed to save order count'], 422);
                    }
                    
                    // Verify the update was saved
                    $onlineUser->refresh();

                    CampaignActivity::log(
                        $onlineUser,
                        CampaignActivity::TYPE_ADJUST,
                        CampaignActivity::SOURCE_ADMIN,
                        'Order count set by admin',
                        (int) $onlineUser->campaign_id,
                        null,
                        $countBefore,
                        (int) $desiredOrderCount
                    );
                    
                    \Log::info('Manual order count set', [
                        'online_user_id' => $onlineUser->id,
                        'whatsapp' => $onlineUser->whatsapp,
                        'campaign_id' => $onlineUser->campaign_id,
                        'manual_order_count' => $onlineUser->campaign_manual_order_count,
                    ]);
                    
                    return response([
                        'status' => true,
                        'message' => "Order count set to {$desiredOrderCount}.",
                        'data' => [
                            'campaign_manual_order_count' => $onlineUser->campaign_manual_order_count,
                        ],
                    ]);

                case 'remove':
                    // Remove campaign assignment
                    // Delete ALL completion records for this user/branch to ensure frontend doesn't show any as completed
                    $campaignIdToRemove = $onlineUser->campaign_id;
                    $deletedCount = 0;
                    try {
                        // Delete ALL completion records for this user (not just for the specific campaign)
                        // This ensures no completion status persists after removal
                        $deletedCount = \App\Models\CampaignCompletion::withoutGlobalScopes()
                            ->where('branch_id', $onlineUser->branch_id)
                            ->where('whatsapp', $onlineUser->whatsapp)
                            ->delete();
                        
                        // Also try to delete with possible whatsapp variations (in case of normalization issues)
                        $whatsappVariations = [
                            str_replace('+994', '+9940', $onlineUser->whatsapp),
                            str_replace('+', '', $onlineUser->whatsapp),
                            substr($onlineUser->whatsapp, -9), // Last 9 digits
                        ];
                        
                        foreach (array_unique($whatsappVariations) as $whatsappVar) {
                            if ($whatsappVar && $whatsappVar !== $onlineUser->whatsapp) {
                                $deletedCount += \App\Models\CampaignCompletion::withoutGlobalScopes()
                                    ->where('branch_id', $onlineUser->branch_id)
                                    ->where('whatsapp', $whatsappVar)
                                    ->delete();
                            }
                        }
                        
                        \Log::info('Deleted completion records on campaign remove', [
                            'online_user_id' => $onlineUser->id,
                            'campaign_id' => $campaignIdToRemove,
                            'whatsapp' => $onlineUser->whatsapp,
                            'deleted_count' => $deletedCount,
                        ]);
                    } catch (\Exception $e) {
                        \Log::error('Failed to delete completion record on remove', [
                            'error' => $e->getMessage(),
                            'online_user_id' => $onlineUser->id,
                            'campaign_id' => $campaignIdToRemove,
                        ]);
                    }
                    
                    $onlineUser->update([
                        'campaign_id' => null,
                        'campaign_joined_at' => null,
                        'campaign_manual_order_count' => null, // Clear manual override
                    ]);
                    CampaignActivity::log(
                        $onlineUser->fresh(),
                        CampaignActivity::TYPE_REMOVE,
                        CampaignActivity::SOURCE_ADMIN,
                        'Removed by admin',
                        $campaignIdToRemove ? (int) $campaignIdToRemove : null
                    );
                    return response([
                        'status' => true,
                        'message' => 'Campaign removed from user successfully.' . ($deletedCount > 0 ? " Deleted {$deletedCount} completion record(s)." : ''),
                    ]);

                case 'complete':
                    // Mark campaign as completed
                    if (!$onlineUser->campaign_id || !$onlineUser->campaign) {
                        return response(['status' => false, 'message' => 'User is not enrolled in a campaign'], 422);
                    }

                    $campaign = $onlineUser->campaign;
                    
                    // Check if already completed
                    try {
                        $alreadyCompleted = \App\Models\CampaignCompletion::withoutGlobalScopes()
                            ->where('campaign_id', $campaign->id)
                            ->where('branch_id', $onlineUser->branch_id)
                            ->where('whatsapp', $onlineUser->whatsapp)
                            ->exists();
                        
                        if ($alreadyCompleted) {
                            return response([
                                'status' => true,
                                'message' => 'Campaign is already marked as completed.',
                            ]);
                        }

                        // Create completion record
                        \App\Models\CampaignCompletion::create([
                            'campaign_id'    => $campaign->id,
                            'branch_id'      => $onlineUser->branch_id,
                            'whatsapp'       => $onlineUser->whatsapp,
                            'completed_at'   => now(),
                            'final_order_id' => null, // No specific order for manual completion
                        ]);

                        CampaignActivity::log(
                            $onlineUser,
                            CampaignActivity::TYPE_COMPLETE,
                            CampaignActivity::SOURCE_ADMIN,
                            'Marked complete by admin',
                            (int) $campaign->id
                        );

                        // Optionally remove user from campaign (uncomment if desired)
                        // $onlineUser->update([
                        //     'campaign_id'        => null,
                        //     'campaign_joined_at' => null,
                        // ]);

                        return response([
                            'status' => true,
                            'message' => 'Campaign marked as completed successfully.',
                        ]);
                    } catch (\Exception $e) {
                        \Log::error('Failed to mark campaign as completed', [
                            'error' => $e->getMessage(),
                            'online_user_id' => $onlineUser->id,
                            'campaign_id' => $campaign->id,
                        ]);
                        return response(['status' => false, 'message' => 'Failed to mark campaign as completed: ' . $e->getMessage()], 422);
                    }

                default:
                    return response(['status' => false, 'message' => 'Invalid action'], 422);
            }
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    /**
     * Update cashback enrollment for an online user
     * Allows admin to adjust balance, toggle status, or remove cashback
     */
    public function updateCashbackStatus(Request $request, OnlineUser $onlineUser)
    {
        try {
            $request->validate([
                'action'  => 'required|in:reset,adjust,remove,activate,deactivate',
                'balance' => 'nullable|numeric|min:0',
            ]);

            $action = $request->input('action');
            $balanceBefore = (float) ($onlineUser->cashback_balance ?? 0);
            $cashbackId = $onlineUser->cashback_id ? (int) $onlineUser->cashback_id : null;

            switch ($action) {
                case 'reset':
                    if (!$onlineUser->cashback_id) {
                        return response(['status' => false, 'message' => 'User is not enrolled in a cashback'], 422);
                    }
                    $onlineUser->update([
                        'cashback_balance'   => 0,
                        'cashback_joined_at' => now(),
                        'cashback_status'    => \App\Enums\Status::ACTIVE,
                    ]);
                    CashbackActivity::log(
                        $onlineUser->fresh(),
                        CashbackActivity::TYPE_RESET,
                        $balanceBefore,
                        0,
                        CashbackActivity::SOURCE_ADMIN,
                        'Balance reset by admin',
                        $cashbackId
                    );
                    return response([
                        'status'  => true,
                        'message' => 'Cashback balance reset successfully.',
                    ]);

                case 'adjust':
                    if (!$onlineUser->cashback_id) {
                        return response(['status' => false, 'message' => 'User is not enrolled in a cashback'], 422);
                    }
                    $balance = (float) $request->input('balance', 0);
                    $onlineUser->update([
                        'cashback_balance' => $balance,
                    ]);
                    CashbackActivity::log(
                        $onlineUser->fresh(),
                        CashbackActivity::TYPE_ADJUST,
                        $balanceBefore,
                        $balance,
                        CashbackActivity::SOURCE_ADMIN,
                        'Balance set by admin',
                        $cashbackId
                    );
                    return response([
                        'status'  => true,
                        'message' => "Cashback balance set to {$balance}.",
                        'data'    => [
                            'cashback_balance' => (float) $onlineUser->fresh()->cashback_balance,
                        ],
                    ]);

                case 'activate':
                    if (!$onlineUser->cashback_id) {
                        return response(['status' => false, 'message' => 'User is not enrolled in a cashback'], 422);
                    }
                    $onlineUser->update([
                        'cashback_status' => \App\Enums\Status::ACTIVE,
                    ]);
                    CashbackActivity::log(
                        $onlineUser->fresh(),
                        CashbackActivity::TYPE_ACTIVATE,
                        $balanceBefore,
                        $balanceBefore,
                        CashbackActivity::SOURCE_ADMIN,
                        'Activated by admin',
                        $cashbackId
                    );
                    return response([
                        'status'  => true,
                        'message' => 'Cashback activated successfully.',
                    ]);

                case 'deactivate':
                    if (!$onlineUser->cashback_id) {
                        return response(['status' => false, 'message' => 'User is not enrolled in a cashback'], 422);
                    }
                    $onlineUser->update([
                        'cashback_status' => \App\Enums\Status::INACTIVE,
                    ]);
                    CashbackActivity::log(
                        $onlineUser->fresh(),
                        CashbackActivity::TYPE_DEACTIVATE,
                        $balanceBefore,
                        $balanceBefore,
                        CashbackActivity::SOURCE_ADMIN,
                        'Deactivated by admin',
                        $cashbackId
                    );
                    return response([
                        'status'  => true,
                        'message' => 'Cashback deactivated successfully.',
                    ]);

                case 'remove':
                    $onlineUser->update([
                        'cashback_id'        => null,
                        'cashback_balance'   => 0,
                        'cashback_joined_at' => null,
                        'cashback_status'    => null,
                    ]);
                    CashbackActivity::log(
                        $onlineUser->fresh(),
                        CashbackActivity::TYPE_REMOVE,
                        $balanceBefore,
                        0,
                        CashbackActivity::SOURCE_ADMIN,
                        'Removed by admin',
                        $cashbackId
                    );
                    return response([
                        'status'  => true,
                        'message' => 'Cashback removed from user successfully.',
                    ]);

                default:
                    return response(['status' => false, 'message' => 'Invalid action'], 422);
            }
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    /**
     * Clear a customer's redeem PIN so they can set a new one in the app.
     * Staff should confirm the customer shows the WhatsApp number on their
     * own phone before resetting.
     */
    public function resetRedeemPin(OnlineUser $onlineUser)
    {
        try {
            $onlineUser->update(['redeem_pin_hash' => null]);
            $this->onlineUserService->clearRedeemPinLock($onlineUser->whatsapp, (int) $onlineUser->branch_id);
            app(\App\Services\CustomerSessionService::class)->revokeForWhatsapp($onlineUser->whatsapp);

            return response([
                'status'  => true,
                'message' => 'Redeem PIN cleared. The customer can now set a new PIN in Cashback or Campaigns.',
            ]);
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function cashbackActivities(OnlineUser $onlineUser)
    {
        try {
            return response([
                'status' => true,
                'data'   => CashbackActivity::listForOnlineUser((int) $onlineUser->id, 100),
            ]);
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function campaignActivities(OnlineUser $onlineUser)
    {
        try {
            return response([
                'status' => true,
                'data'   => CampaignActivity::listForOnlineUser((int) $onlineUser->id, 100),
            ]);
        } catch (\Throwable $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}


