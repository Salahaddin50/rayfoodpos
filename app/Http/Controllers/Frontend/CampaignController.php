<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\CampaignType;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignActivity;
use App\Models\OnlineUser;
use App\Models\Order;
use App\Support\WhatsAppNormalizer;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Enums\OrderStatus;
use App\Http\Controllers\Frontend\Concerns\ResolvesCustomerPromoIdentity;

class CampaignController extends Controller
{
    use ResolvesCustomerPromoIdentity;

    /**
     * List active campaigns for frontend
     * Filters out completed campaigns if phone number is provided
     */
    public function index(Request $request)
    {
        try {
            $branchId = $request->input('branch_id');
            $identity = $this->promoIdentity($request, false);
            $phone = $identity['whatsapp'] ?? $request->input('phone');
            
            // Hide campaigns this customer already finished or already claimed.
            $completedCampaignIds = [];
            if ($phone && $branchId) {
                try {
                    $whatsapp = WhatsAppNormalizer::normalize($phone);
                    if ($whatsapp) {
                        $completedCampaignIds = app(\App\Services\OnlineUserService::class)
                            ->claimedCampaignIds((int) $branchId, $whatsapp);
                    }
                } catch (\Exception $e) {
                    \Log::warning('campaign completion lookup failed in index', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            
            $campaignsQuery = Campaign::with(['freeItem:id,name,item_category_id', 'freeItem.category:id,name', 'freeItemVariation'])
                ->where('status', 5) // Active status
                ->where(function ($query) {
                    // Only filter by end_date - show upcoming campaigns too
                    $query->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                });
            
            // Exclude completed campaigns
            if (!empty($completedCampaignIds)) {
                $campaignsQuery->whereNotIn('id', $completedCampaignIds);
            }
            
            $itemRule = app(\App\Services\CampaignItemRule::class);
            $campaigns = $campaignsQuery->orderBy('name')
                ->get()
                ->map(function ($campaign) use ($itemRule) {
                    // Format discount value nicely (remove trailing zeros)
                    $discountValue = $campaign->discount_value;
                    if ($discountValue == floor($discountValue)) {
                        $discountValue = (int) $discountValue;
                    }
                    
                    return [
                        'id'                 => $campaign->id,
                        'name'               => $campaign->name,
                        'description'        => $campaign->description,
                        'type'               => $campaign->type,
                        'type_name'          => $campaign->type == CampaignType::PERCENTAGE ? 'percentage' : 'item',
                        'discount_value'     => $discountValue,
                        'free_item_id'       => $campaign->free_item_id,
                        'free_item_variation_id' => $campaign->free_item_variation_id,
                        'counts_exact_item'  => $itemRule->usesExactItem($campaign),
                        'free_item'          => $itemRule->freeItemPayload($campaign),
                        'required_purchases' => $campaign->required_purchases,
                        'start_date'         => $campaign->start_date,
                        'end_date'           => $campaign->end_date,
                    ];
                });

            return response()->json([
                'status' => true,
                'data'   => $campaigns,
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Join a campaign (link user to campaign)
     */
    public function join(Request $request)
    {
        try {
            // Security: Log all campaign join attempts
            \Log::info('Campaign join attempt', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'phone' => $request->phone,
                'campaign_id' => $request->campaign_id,
                'branch_id' => $request->branch_id,
            ]);
            
            $identity = $this->promoIdentity($request);
            $validated = $request->validate([
                'campaign_id' => 'required|integer|exists:campaigns,id',
                'phone'       => ($identity ? 'nullable' : 'required') . '|string|max:32',
                'branch_id'   => 'required|integer|exists:branches,id',
                'redeem_pin'  => 'nullable|string|regex:/^[0-9]{4}$/',
            ], [
                'campaign_id.required' => 'Campaign ID is required.',
                'campaign_id.integer'   => 'Campaign ID must be a number.',
                'campaign_id.exists'    => 'The selected campaign does not exist.',
                'phone.required'        => 'Phone number is required.',
                'phone.string'          => 'Phone number must be a string.',
                'phone.max'             => 'Phone number cannot exceed 32 characters.',
                'branch_id.required'    => 'Branch ID is required.',
                'branch_id.integer'     => 'Branch ID must be a number.',
                'branch_id.exists'      => 'The selected branch does not exist.',
            ]);

            $campaign = Campaign::find($request->campaign_id);

            // Only allow joining item-type campaigns
            if ($campaign->type == CampaignType::PERCENTAGE) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Please approach the branch to join this campaign.',
                ], 422);
            }

            // Check if campaign has started
            $now = now();
            if ($campaign->start_date && $campaign->start_date > $now) {
                $daysUntilStart = $now->diffInDays($campaign->start_date, false);
                $hoursUntilStart = $now->diffInHours($campaign->start_date, false);
                
                if ($daysUntilStart >= 1) {
                    $message = sprintf('Campaign will start in %d day%s.', 
                        ceil($daysUntilStart), 
                        ceil($daysUntilStart) > 1 ? 's' : ''
                    );
                } else {
                    $message = sprintf('Campaign will start in %d hour%s.', 
                        ceil($hoursUntilStart), 
                        ceil($hoursUntilStart) > 1 ? 's' : ''
                    );
                }
                
                return response()->json([
                    'status'  => false,
                    'message' => $message,
                    'data'    => [
                        'start_date' => $campaign->start_date->format('Y-m-d H:i:s'),
                    ],
                ], 422);
            }

            // Check if campaign has ended
            if ($campaign->end_date && $campaign->end_date < $now) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This campaign has ended.',
                ], 422);
            }

            $whatsapp = $identity['whatsapp'] ?? WhatsAppNormalizer::normalize($request->phone);
            if ($whatsapp === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid phone number',
                ], 422);
            }

            // Check if user already completed this campaign
            // Gracefully handle if campaign_completions table doesn't exist yet
            try {
                $claimedIds = app(\App\Services\OnlineUserService::class)
                    ->claimedCampaignIds((int) $request->branch_id, $whatsapp);
                $alreadyCompleted = in_array((int) $campaign->id, $claimedIds, true);

                if ($alreadyCompleted) {
                    return response()->json([
                        'status'  => false,
                        'message' => 'You have already completed this campaign and cannot rejoin it.',
                    ], 422);
                }
            } catch (\Exception $e) {
                \Log::warning('campaign completion check failed in join', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Find online user (even if campaign_id is null - they might have completed previous campaign)
            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $request->branch_id)
                ->where('whatsapp', $whatsapp)
                ->with('campaign')
                ->first();

            // If user exists and has an active campaign
            if ($onlineUser && $onlineUser->campaign_id) {
                // If already in THIS campaign, just return success
                if ($onlineUser->campaign_id == $campaign->id) {
                    return response()->json([
                        'status'  => true,
                        'message' => 'You are already enrolled in this campaign!',
                        'data'    => [
                            'campaign_name'      => $campaign->name,
                            'required_purchases' => $campaign->required_purchases,
                            'has_redeem_pin'     => app(\App\Services\OnlineUserService::class)->hasRedeemPin($onlineUser),
                        ],
                    ]);
                }

                // If in a different ITEM campaign, prevent joining
                if ($onlineUser->campaign && $onlineUser->campaign->type == CampaignType::ITEM) {
                    return response()->json([
                        'status'  => false,
                        'message' => 'You are already enrolled in "' . $onlineUser->campaign->name . '". Complete it first before joining another campaign.',
                    ], 422);
                }
            }

            // Find or create online user
            if (!$onlineUser) {
                $onlineUser = OnlineUser::create([
                    'branch_id' => $request->branch_id,
                    'whatsapp'  => $whatsapp,
                ]);
            }

            // Link to campaign with join timestamp (NOW, not campaign start date)
            // This ensures orders are counted from the moment they join
            $onlineUser->update([
                'campaign_id'        => $campaign->id,
                'campaign_joined_at' => now(), // Always use current time, even if campaign started earlier
            ]);

            // First PIN set at join time (ignored once a PIN exists).
            $pinService = app(\App\Services\OnlineUserService::class);
            if ($request->redeem_pin && !$pinService->hasRedeemPin($onlineUser->fresh())) {
                $pinService->setRedeemPin($onlineUser->fresh(), (string) $request->redeem_pin);
            }

            CampaignActivity::log(
                $onlineUser->fresh(),
                CampaignActivity::TYPE_JOIN,
                CampaignActivity::SOURCE_CUSTOMER,
                'Joined by customer',
                (int) $campaign->id
            );

            return response()->json([
                'status'  => true,
                'message' => 'Successfully joined the campaign!',
                'data'    => [
                    'campaign_name'      => $campaign->name,
                    'required_purchases' => $campaign->required_purchases,
                    'has_redeem_pin'     => $pinService->hasRedeemPin($onlineUser->fresh()),
                ],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $exception->errors(),
            ], 422);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Get campaign progress for a user
     */
    public function progress(Request $request)
    {
        try {
            // Log incoming request for debugging
            \Log::info('Campaign progress request', [
                'phone' => $request->phone,
                'branch_id' => $request->branch_id,
                'all' => $request->all()
            ]);

            $identity = $this->promoIdentity($request);
            $request->validate([
                'phone'     => ($identity ? 'nullable' : 'required') . '|string|max:32',
                'branch_id' => 'required|exists:branches,id',
            ]);

            $whatsapp = $identity['whatsapp'] ?? WhatsAppNormalizer::normalize($request->phone);
            \Log::info('Normalized WhatsApp', ['original' => $request->phone, 'normalized' => $whatsapp]);
            
            if ($whatsapp === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid phone number',
                ], 422);
            }

            // FIRST: Check if user has an ACTIVE campaign enrollment (priority)
            // This handles users who completed a campaign and joined a new one
            // Check both online_users and campaign_registrations (for admin-assigned campaigns)
            $onlineUser = OnlineUser::withoutGlobalScopes()
                ->where('branch_id', $request->branch_id)
                ->where('whatsapp', $whatsapp)
                ->whereNotNull('campaign_id')
                ->with('campaign')
                ->first();

            // Also check campaign_registrations (for admin-assigned percentage campaigns)
            $campaignRegistration = null;
            if (!$onlineUser || !$onlineUser->campaign_id) {
                try {
                    // Check with normalized phone and also try variations
                    $phoneVariations = [
                        $whatsapp,
                        substr($whatsapp, -9), // Last 9 digits
                        ltrim($whatsapp, '+'), // Without +
                    ];
                    
                    $campaignRegistration = \App\Models\CampaignRegistration::where(function($q) use ($phoneVariations) {
                            foreach ($phoneVariations as $phone) {
                                $q->orWhere('phone', 'LIKE', '%' . $phone);
                            }
                        })
                        ->where('status', 5) // Active status
                        ->with('campaign')
                        ->whereHas('campaign', function($q) {
                            $q->where('status', 5); // Campaign must be active
                        })
                        ->latest('updated_at')
                        ->first();
                    
                    // If found registration, sync to online_users for consistency
                    if ($campaignRegistration && $campaignRegistration->campaign) {
                        $claimedIds = app(\App\Services\OnlineUserService::class)
                            ->claimedCampaignIds((int) $request->branch_id, $whatsapp);
                        $alreadyClaimed = in_array((int) $campaignRegistration->campaign_id, $claimedIds, true);

                        if (!$alreadyClaimed) {
                            $onlineUser = OnlineUser::withoutGlobalScopes()
                                ->where('branch_id', $request->branch_id)
                                ->where('whatsapp', $whatsapp)
                                ->first();
                            
                            if ($onlineUser) {
                                $onlineUser->update([
                                    'campaign_id' => $campaignRegistration->campaign_id,
                                    'campaign_joined_at' => $campaignRegistration->created_at ?? now(),
                                ]);
                                $onlineUser->load('campaign');
                            } else {
                                // Create online_user from registration
                                $onlineUser = OnlineUser::create([
                                    'branch_id' => $request->branch_id,
                                    'whatsapp' => $whatsapp,
                                    'campaign_id' => $campaignRegistration->campaign_id,
                                    'campaign_joined_at' => $campaignRegistration->created_at ?? now(),
                                ]);
                                $onlineUser->load('campaign');
                            }
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning('Error checking campaign_registrations', ['error' => $e->getMessage()]);
                }
            }

            \Log::info('Campaign progress - Active campaign check', [
                'branch_id' => $request->branch_id,
                'whatsapp' => $whatsapp,
                'found_user' => $onlineUser ? true : false,
                'campaign_id' => $onlineUser?->campaign_id,
                'campaign_name' => $onlineUser?->campaign?->name,
                'campaign_type' => $onlineUser?->campaign?->type,
                'from_registration' => $campaignRegistration ? true : false,
            ]);

            // A claimed free item finishes the campaign even if the redeem order is still unpaid.
            $claimedCompletion = app(\App\Services\OnlineUserService::class)->syncClaimedCampaignCompletion(
                (int) $request->branch_id,
                $whatsapp,
                $onlineUser?->campaign_id ? (int) $onlineUser->campaign_id : null
            );
            if ($claimedCompletion) {
                $onlineUser = OnlineUser::withoutGlobalScopes()
                    ->where('branch_id', $request->branch_id)
                    ->where('whatsapp', $whatsapp)
                    ->with('campaign')
                    ->first();
            }

            // If user has an active campaign, show progress for that campaign
            if ($onlineUser && $onlineUser->campaign && !$claimedCompletion) {
                \Log::info('User has active campaign - showing progress', [
                    'campaign_id' => $onlineUser->campaign_id,
                    'campaign_name' => $onlineUser->campaign->name,
                ]);
                // Continue to show progress for active campaign (see below)
            } else {
                \Log::info('No active campaign found - checking for completed campaigns');
                // No active campaign - check if they completed any campaign
                // Gracefully handle if campaign_completions table doesn't exist yet
                try {
                    $completedCampaign = \App\Models\CampaignCompletion::where('branch_id', $request->branch_id)
                        ->where('whatsapp', $whatsapp)
                        ->with('campaign.freeItem')
                        ->latest('completed_at')
                        ->first();

                    if ($completedCampaign && $completedCampaign->campaign) {
                        // User completed this campaign - show completion status
                        $campaign = $completedCampaign->campaign;
                        
                        $completedUser = OnlineUser::withoutGlobalScopes()
                            ->where('branch_id', $request->branch_id)
                            ->where('whatsapp', $whatsapp)
                            ->first();

                        return response()->json([
                            'status' => true,
                            'data'   => [
                                'campaign_id'        => $campaign->id,
                                'campaign_name'      => $campaign->name,
                                'type'               => 'item',
                                'has_redeem_pin'     => app(\App\Services\OnlineUserService::class)->hasRedeemPin($completedUser),
                                'is_completed'       => true,
                                'completed_at'       => $completedCampaign->completed_at->format('Y-m-d H:i:s'),
                                'message'            => 'Congratulations! You have completed this campaign.',
                                'free_item'          => app(\App\Services\CampaignItemRule::class)->freeItemPayload($campaign),
                                'start_date'         => $campaign->start_date,
                                'end_date'           => $campaign->end_date,
                                'activities'         => $completedUser
                                    ? CampaignActivity::listForOnlineUser((int) $completedUser->id, 200)
                                    : [],
                            ],
                        ]);
                    }
                } catch (\Exception $e) {
                    // Table doesn't exist yet - log and continue to normal flow
                    \Log::warning('campaign_completions table not found, skipping completion check', [
                        'error' => $e->getMessage(),
                    ]);
                }

                // No active campaign and no completed campaign found.
                $historyUser = OnlineUser::withoutGlobalScopes()
                    ->where('branch_id', $request->branch_id)
                    ->where('whatsapp', $whatsapp)
                    ->first();

                return response()->json([
                    'status' => true,
                    'data'   => [
                        'campaign_id'    => null,
                        'has_redeem_pin' => app(\App\Services\OnlineUserService::class)->hasRedeemPin($historyUser),
                        'activities'     => $historyUser
                            ? CampaignActivity::listForOnlineUser((int) $historyUser->id, 200)
                            : [],
                    ],
                ]);
            }

            // User has an active campaign - continue to show progress
            $campaign = $onlineUser->campaign;
            
            // Load free item with category for category filtering
            if ($campaign->free_item_id) {
                $campaign->load(['freeItem.category']);
            }
            
            // Validate campaign is active and within date range
            $isActive = ((int) $campaign->status === 5); // Active status
            $now = now();
            $inStart = (!$campaign->start_date) || $campaign->start_date <= $now;
            $inEnd = (!$campaign->end_date) || $campaign->end_date >= $now;
            
            if (!$isActive || !$inStart || !$inEnd) {
                \Log::warning('User has inactive/expired campaign assigned', [
                    'campaign_id' => $campaign->id,
                    'status' => $campaign->status,
                    'start_date' => $campaign->start_date,
                    'end_date' => $campaign->end_date,
                ]);
                // Don't show inactive/expired campaigns - treat as no campaign
                return response()->json([
                    'status' => true,
                    'data'   => null,
                ]);
            }

            // Only show progress for item-type campaigns
            if ($campaign->type == CampaignType::PERCENTAGE) {
                \Log::info('Returning percentage campaign', [
                    'campaign_id' => $campaign->id,
                    'campaign_name' => $campaign->name,
                ]);
                return response()->json([
                    'status' => true,
                    'data'   => [
                        'campaign_id'    => $campaign->id,
                        'campaign_name'  => $campaign->name,
                        'type'           => 'percentage',
                        'has_redeem_pin' => app(\App\Services\OnlineUserService::class)->hasRedeemPin($onlineUser),
                        'discount_value' => (float) $campaign->discount_value,
                        'message'        => 'Please approach the branch for your discount.',
                        'start_date'     => $campaign->start_date,
                        'end_date'       => $campaign->end_date,
                        'activities'     => CampaignActivity::listForOnlineUser((int) $onlineUser->id, 200),
                    ],
                ]);
            }

            // Count only orders whose payment status is paid, within the campaign period
            // Include: ACCEPT (4), PREPARING (7), PREPARED (8), OUT_FOR_DELIVERY (10), DELIVERED (13)
            $completedStatuses = [
                OrderStatus::ACCEPT,
                OrderStatus::PREPARING,
                OrderStatus::PREPARED,
                OrderStatus::OUT_FOR_DELIVERY,
                OrderStatus::DELIVERED,
            ];

            $ordersQuery = Order::withoutGlobalScopes()
                ->where('branch_id', $request->branch_id)
                ->where(function ($query) use ($whatsapp) {
                    // Orders store customer contact as whatsapp_number (not phone)
                    $query->where('whatsapp_number', 'LIKE', '%' . substr($whatsapp, -9))
                        ->orWhere('whatsapp_number', $whatsapp);
                })
                ->where('payment_status', \App\Enums\PaymentStatus::PAID)
                ->whereIn('status', $completedStatuses);

            // IMPORTANT: Only count orders placed AFTER user joined the campaign
            // This prevents orders from previous campaigns from carrying over
            if ($onlineUser->campaign_joined_at) {
                $ordersQuery->where('order_datetime', '>=', $onlineUser->campaign_joined_at);
                \Log::info('Using campaign_joined_at for filtering', [
                    'campaign_joined_at' => $onlineUser->campaign_joined_at,
                ]);
            } elseif ($campaign->start_date) {
                // Fallback to campaign start date if no join date recorded (legacy users)
                $ordersQuery->where('order_datetime', '>=', $campaign->start_date);
                \Log::warning('campaign_joined_at is NULL, falling back to campaign start_date', [
                    'campaign_start_date' => $campaign->start_date,
                ]);
            } else {
                \Log::warning('No campaign_joined_at or campaign start_date - counting all orders!');
            }

            // Filter by campaign end date using order_datetime (not created_at)
            if ($campaign->end_date) {
                $ordersQuery->where('order_datetime', '<=', $campaign->end_date . ' 23:59:59');
            }

            $itemRule = app(\App\Services\CampaignItemRule::class);
            $itemRule->applyLegacyCategoryFilter($ordersQuery, $campaign);

            // Admin-set counts stay as the baseline, then later paid pizzas still increase progress.
            $orderCount = app(\App\Services\OnlineUserService::class)->campaignProgressCount(
                $onlineUser,
                $campaign,
                $ordersQuery
            );
            $requiredPurchases = $campaign->required_purchases ?? 8;
            
            // Debug: Get actual orders for logging
            $foundOrders = $ordersQuery->get(['id', 'order_serial_no', 'whatsapp_number', 'order_datetime', 'status']);
            
            // current_progress should be the actual order count (e.g., 5/8 means current_progress = 5)
            // Progress toward next reward (modulo) for rewards calculation
            $progressTowardNext = $orderCount % $requiredPurchases;
            // But if they just completed a set, show full progress for rewards
            $progressForRewards = $progressTowardNext == 0 && $orderCount > 0 ? $requiredPurchases : $progressTowardNext;

            \Log::info('Campaign order count', [
                'whatsapp' => $whatsapp,
                'whatsapp_last_9' => substr($whatsapp, -9),
                'branch_id' => $request->branch_id,
                'campaign_id' => $campaign->id,
                'campaign_joined_at' => $onlineUser->campaign_joined_at,
                'campaign_manual_order_count' => $onlineUser->campaign_manual_order_count,
                'calculated_order_count' => $orderCount,
                'campaign_start_date' => $campaign->start_date,
                'campaign_end_date' => $campaign->end_date,
                'order_count' => $orderCount,
                'required_purchases' => $requiredPurchases,
                'found_orders' => $foundOrders->map(function($o) {
                    return [
                        'id' => $o->id,
                        'serial' => $o->order_serial_no,
                        'whatsapp' => $o->whatsapp_number,
                        'datetime' => $o->order_datetime,
                        'status' => $o->status,
                    ];
                })->toArray(),
            ]);

            // Claimed rewards stay counted until the redeem order is canceled.
            $redeemedCount = app(\App\Services\OnlineUserService::class)
                ->countActiveCampaignRedeems((int) $request->branch_id, $whatsapp, (int) $campaign->id);

            $earnedRewards = (int) floor($orderCount / $requiredPurchases);
            $rewardsAvailable = max(0, $earnedRewards - $redeemedCount);

            // Check if campaign is completed (has completion record)
            $isCompleted = false;
            try {
                $isCompleted = \App\Models\CampaignCompletion::withoutGlobalScopes()
                    ->where('campaign_id', $campaign->id)
                    ->where('branch_id', $request->branch_id)
                    ->where('whatsapp', $whatsapp)
                    ->exists();
            } catch (\Exception $e) {
                // Table might not exist
            }

            return response()->json([
                'status' => true,
                'data'   => [
                    'campaign_id'        => $campaign->id,
                    'campaign_name'      => $campaign->name,
                    'type'               => 'item',
                    'has_redeem_pin'     => app(\App\Services\OnlineUserService::class)->hasRedeemPin($onlineUser),
                    'required_purchases' => $requiredPurchases,
                    'current_progress'   => $orderCount, // Actual order count (e.g., 5 for 5/8)
                    'total_orders'       => $orderCount,
                    'rewards_available'  => $rewardsAvailable,
                    'redeemed_count'     => $redeemedCount,
                    'counts_exact_item'  => $itemRule->usesExactItem($campaign),
                    'free_item'          => $itemRule->freeItemPayload($campaign),
                    'is_complete'        => $rewardsAvailable > 0 && $progressForRewards >= $requiredPurchases,
                    'is_completed'       => $isCompleted, // Check completion record
                    'start_date'         => $campaign->start_date,
                    'end_date'           => $campaign->end_date,
                    'activities'         => CampaignActivity::listForOnlineUser((int) $onlineUser->id, 200),
                ],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $exception->errors(),
            ], 422);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
