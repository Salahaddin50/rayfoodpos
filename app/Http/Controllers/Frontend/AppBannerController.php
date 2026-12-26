<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppBannerResource;
use App\Services\AppBannerService;
use Exception;

class AppBannerController extends Controller
{
    public function __construct(private AppBannerService $bannerService)
    {
    }

    public function index()
    {
        try {
            return AppBannerResource::collection($this->bannerService->active());
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
