<?php

namespace App\Services;

use Exception;
use App\Models\Cashback;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\CashbackRequest;
use App\Libraries\QueryExceptionLibrary;

class CashbackService
{
    public $cashback;

    protected array $cashbackFilter = [
        'name',
        'status',
        'start_date',
        'end_date',
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_type') ?? 'desc';
            $limit = $request->get('limit') ?: '';

            return Cashback::where(function ($query) use ($requests) {
                foreach ($requests as $key => $requestValue) {
                    if (!in_array($key, $this->cashbackFilter)) {
                        continue;
                    }
                    if ($key === 'start_date') {
                        $query->whereDate($key, '>=', date('Y-m-d', strtotime($requestValue)));
                    } elseif ($key === 'end_date') {
                        $query->whereDate($key, '<=', date('Y-m-d', strtotime($requestValue)));
                    } else {
                        $query->where($key, 'like', '%' . $requestValue . '%');
                    }
                }
            })->limit($limit)->orderBy($orderColumn, $orderType)->$method($methodValue);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(CashbackRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $this->cashback = Cashback::create([
                    'name'             => $request->name,
                    'slug'             => Str::slug($request->name),
                    'description'      => $request->description,
                    'cashback_percent'  => $request->cashback_percent,
                    'min_redeem_amount' => $request->min_redeem_amount ?? 0,
                    'start_date'        => $request->start_date ? date('Y-m-d H:i:s', strtotime($request->start_date)) : null,
                    'end_date'          => $request->end_date ? date('Y-m-d H:i:s', strtotime($request->end_date)) : null,
                    'status'            => $request->status,
                ]);
            });
            return $this->cashback;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Cashback $cashback)
    {
        try {
            return $cashback;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(CashbackRequest $request, Cashback $cashback)
    {
        try {
            DB::transaction(function () use ($request, $cashback) {
                $cashback->update([
                    'name'             => $request->name,
                    'slug'             => Str::slug($request->name),
                    'description'      => $request->description,
                    'cashback_percent'  => $request->cashback_percent,
                    'min_redeem_amount' => $request->min_redeem_amount ?? 0,
                    'start_date'        => $request->start_date ? date('Y-m-d H:i:s', strtotime($request->start_date)) : null,
                    'end_date'          => $request->end_date ? date('Y-m-d H:i:s', strtotime($request->end_date)) : null,
                    'status'            => $request->status,
                ]);
                $this->cashback = $cashback->fresh();
            });
            return $this->cashback;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Cashback $cashback): void
    {
        try {
            DB::transaction(function () use ($cashback) {
                $cashback->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
