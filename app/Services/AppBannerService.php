<?php

namespace App\Services;

use App\Enums\Status;
use App\Http\Requests\AppBannerRequest;
use App\Models\AppBanner;
use Exception;
use Illuminate\Support\Facades\Log;

class AppBannerService
{
    public function list()
    {
        return AppBanner::query()->orderBy('sort')->orderBy('id')->get();
    }

    public function active()
    {
        return AppBanner::query()
            ->where('status', Status::ACTIVE)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function store(AppBannerRequest $request): AppBanner
    {
        try {
            $banner = AppBanner::create([
                'title' => $request->title,
                'link' => $request->link,
                'sort' => (int) ($request->sort ?? 0),
                'status' => (int) $request->status,
            ]);
            $banner->addMedia($request->image)->toMediaCollection('app-banner');

            return $banner->fresh();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function update(AppBannerRequest $request, AppBanner $banner): AppBanner
    {
        try {
            $banner->update([
                'title' => $request->title,
                'link' => $request->link,
                'sort' => (int) ($request->sort ?? 0),
                'status' => (int) $request->status,
            ]);

            if ($request->image) {
                $banner->clearMediaCollection('app-banner');
                $banner->addMedia($request->image)->toMediaCollection('app-banner');
            }

            return $banner->fresh();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function destroy(AppBanner $banner): void
    {
        $banner->clearMediaCollection('app-banner');
        $banner->delete();
    }
}
