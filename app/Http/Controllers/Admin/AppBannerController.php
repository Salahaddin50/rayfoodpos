<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\AppBannerRequest;
use App\Http\Resources\AppBannerResource;
use App\Models\AppBanner;
use App\Services\AppBannerService;
use Exception;
use Illuminate\Routing\Controllers\Middleware;

class AppBannerController extends AdminController
{
    public function __construct(private AppBannerService $bannerService)
    {
        parent::__construct();
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:banners', only: ['index']),
            new Middleware('permission:banners_create', only: ['store']),
            new Middleware('permission:banners_edit', only: ['update']),
            new Middleware('permission:banners_delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        try {
            return AppBannerResource::collection($this->bannerService->list());
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(AppBannerRequest $request)
    {
        try {
            return new AppBannerResource($this->bannerService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(AppBannerRequest $request, AppBanner $appBanner)
    {
        try {
            return new AppBannerResource($this->bannerService->update($request, $appBanner));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(AppBanner $appBanner)
    {
        try {
            $this->bannerService->destroy($appBanner);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
