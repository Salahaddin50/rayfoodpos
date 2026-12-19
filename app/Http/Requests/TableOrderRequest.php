<?php

namespace App\Http\Requests;

use App\Enums\Activity;
use App\Enums\OrderType;
use App\Rules\ValidJsonOrder;
use Illuminate\Validation\Rule;
use Dipokhalder\Settings\Facades\Settings;
use Illuminate\Foundation\Http\FormRequest;

class TableOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            // dining_table_id is required for table orders, nullable for online orders (which have whatsapp_number)
            'dining_table_id'  => request('whatsapp_number') ? ['nullable', 'numeric'] : ['required', 'numeric'],
            'customer_id'      => ['required', 'numeric'],
            'branch_id'        => ['required', 'numeric'],
            'subtotal'         => ['required', 'numeric'],
            'discount'         => ['nullable', 'numeric'],
            'delivery_charge'  => ['nullable'],
            'total'            => ['required', 'numeric'],
            'order_type'       => ['required', 'numeric'],
            'is_advance_order' => ['required', 'numeric'],
            'address_id'       => ['nullable'],
            'delivery_time'    => ['nullable'],
            'source'           => ['required', 'numeric'],
            'whatsapp_number'  => ['nullable', 'string', 'max:20'],
            'location_url'     => ['nullable', 'string', 'max:255'],
            'pickup_option'    => ['nullable', 'string', 'in:pickup_myself,pay_to_driver,pay_for_pickup_cost_now,free_delivery'],
            'campaign_redeem'  => ['nullable', 'boolean'],
            'cashback_redeem'  => ['nullable', 'boolean'],
            'redeem_pin'       => ['nullable', 'string', 'max:4'],
            'items'            => ['required', 'json', new ValidJsonOrder]
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (request('order_type') == OrderType::DELIVERY && Settings::group('order_setup')->get("order_setup_delivery") == Activity::DISABLE) {
                $validator->errors()->add('order_type', 'This order type is disabled now you can try another order type right now or call the management.');
            } else if (request('order_type') == OrderType::TAKEAWAY && Settings::group('order_setup')->get("order_setup_takeaway") == Activity::DISABLE) {
                $validator->errors()->add('order_type', 'This order type is disabled now you can try another order type right now or call the management.');
            } else if (blank(request('order_type'))) {
                $validator->errors()->add('order_type', 'This order type is disabled now you can try another order type right now or call the management.');
            }
        });
    }
}
