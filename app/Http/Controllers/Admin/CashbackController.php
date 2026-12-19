<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Enums\Status;
use App\Libraries\AppLibrary;
use App\Models\Cashback;
use App\Models\CashbackActivity;
use App\Models\OnlineUser;
use App\Services\CashbackService;
use App\Http\Requests\CashbackRequest;
use App\Http\Requests\PaginateRequest;
use App\Http\Resources\CashbackResource;
use Illuminate\Routing\Controllers\Middleware;

class CashbackController extends AdminController
{
    private CashbackService $cashbackService;

    public function __construct(CashbackService $cashbackService)
    {
        parent::__construct();
        $this->cashbackService = $cashbackService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:cashbacks', only: ['index', 'branchActivities']),
            new Middleware('permission:cashbacks_create', only: ['store']),
            new Middleware('permission:cashbacks_edit', only: ['update']),
            new Middleware('permission:cashbacks_delete', only: ['destroy']),
            new Middleware('permission:cashbacks_show', only: ['show', 'activities', 'registrations']),
        ];
    }

    public function index(PaginateRequest $request)
    {
        try {
            return CashbackResource::collection($this->cashbackService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(CashbackRequest $request)
    {
        try {
            return new CashbackResource($this->cashbackService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Cashback $cashback)
    {
        try {
            return new CashbackResource($this->cashbackService->show($cashback));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(CashbackRequest $request, Cashback $cashback)
    {
        try {
            return new CashbackResource($this->cashbackService->update($request, $cashback));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Cashback $cashback)
    {
        try {
            $this->cashbackService->destroy($cashback);
            return response('', 202);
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
                'data'   => CashbackActivity::listForBranch($branchId, 300),
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function activities(Cashback $cashback)
    {
        try {
            return response([
                'status' => true,
                'data'   => CashbackActivity::listForCashback((int) $cashback->id, 100),
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function registrations(Cashback $cashback)
    {
        try {
            $users = OnlineUser::query()
                ->where('cashback_id', $cashback->id)
                ->orderByDesc('cashback_joined_at')
                ->orderByDesc('id')
                ->get();

            return response([
                'status' => true,
                'data'   => $users->map(function (OnlineUser $user) {
                    $status = (int) ($user->cashback_status ?? 0);
                    return [
                        'id'                    => $user->id,
                        'whatsapp'              => $user->whatsapp,
                        'cashback_balance'      => (float) ($user->cashback_balance ?? 0),
                        'flat_cashback_balance' => AppLibrary::flatAmountFormat($user->cashback_balance ?? 0),
                        'cashback_status'       => $status ?: null,
                        'cashback_status_name'  => $status === Status::ACTIVE ? 'active' : ($status === Status::INACTIVE ? 'inactive' : null),
                        'cashback_joined_at'    => $user->cashback_joined_at ? AppLibrary::datetime($user->cashback_joined_at) : null,
                    ];
                })->values(),
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
