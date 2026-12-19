<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Enums\CampaignType;
use App\Libraries\AppLibrary;
use App\Models\Campaign;
use App\Models\OnlineUser;
use App\Services\CampaignService;
use App\Http\Requests\CampaignRequest;
use App\Http\Requests\PaginateRequest;
use App\Http\Resources\CampaignResource;
use Illuminate\Routing\Controllers\Middleware;

class CampaignController extends AdminController
{
    private CampaignService $campaignService;

    public function __construct(CampaignService $campaignService)
    {
        parent::__construct();
        $this->campaignService = $campaignService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:campaigns', only: ['index', 'branchActivities']),
            new Middleware('permission:campaigns_create', only: ['store']),
            new Middleware('permission:campaigns_edit', only: ['update']),
            new Middleware('permission:campaigns_delete', only: ['destroy']),
            new Middleware('permission:campaigns_show', only: ['show', 'registrations']),
        ];
    }

    public function index(
        PaginateRequest $request
    ): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return CampaignResource::collection($this->campaignService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function branchActivities()
    {
        try {
            $branchId = (int) app(\App\Services\OnlineUserService::class)->branch();
            return response([
                'status' => true,
                'data'   => \App\Models\CampaignActivity::listForBranch($branchId, 300),
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(CampaignRequest $request): \Illuminate\Http\Response | CampaignResource
    {
        try {
            return new CampaignResource($this->campaignService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Campaign $campaign): \Illuminate\Http\Response | CampaignResource
    {
        try {
            return new CampaignResource($this->campaignService->show($campaign));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(CampaignRequest $request, Campaign $campaign): \Illuminate\Http\Response | CampaignResource
    {
        try {
            return new CampaignResource($this->campaignService->update($request, $campaign));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Campaign $campaign): \Illuminate\Http\Response
    {
        try {
            $this->campaignService->destroy($campaign);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function registrations(Campaign $campaign)
    {
        try {
            $users = OnlineUser::query()
                ->where('campaign_id', $campaign->id)
                ->with('campaign')
                ->orderByDesc('campaign_joined_at')
                ->orderByDesc('id')
                ->get();

            $isItem = (int) $campaign->type === CampaignType::ITEM;

            return response([
                'status' => true,
                'data'   => $users->map(function (OnlineUser $user) use ($campaign, $isItem) {
                    $progress = $isItem ? ($user->campaign_progress ?? null) : null;
                    return [
                        'id'                 => $user->id,
                        'whatsapp'           => $user->whatsapp,
                        'campaign_joined_at' => $user->campaign_joined_at ? AppLibrary::datetime($user->campaign_joined_at) : null,
                        'current_progress'   => $progress['current_progress'] ?? null,
                        'required_purchases' => $isItem ? (int) ($campaign->required_purchases ?? 0) : null,
                    ];
                })->values(),
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
