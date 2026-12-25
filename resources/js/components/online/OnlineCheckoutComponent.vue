<template>
    <LoadingComponent :props="loading" />
    <section class="pt-8 pb-16 min-h-[800px]">
        <div class="container max-w-[965px]">
            <router-link :to="{ name: 'online.menu', params: { branchId: this.$route.params.branchId } }"
                class="text-xs font-medium inline-flex mb-3 items-center gap-2 text-primary">
                <i class="lab lab-undo lab-font-size-16"></i>
                <span>{{ $t('label.back_to_home') }}</span>
            </router-link>

            <div class="row">
                <div class="col-12 md:col-7">
                    <div class="mb-6 rounded-2xl shadow-xs bg-white">
                        <h3 class="capitalize font-medium p-4 border-b border-gray-100">{{ $t('label.order_type') }}</h3>
                        <p class="capitalize p-4 text-heading">{{ $t('label.online_order') }}</p>
                    </div>

                    <div class="mb-6 rounded-2xl shadow-xs bg-white">
                        <h3 class="capitalize font-medium p-4 border-b border-gray-100">{{ $t('label.payment_method') }}
                        </h3>
                        <ul class="p-4 flex flex-col gap-5">
                            <li class="flex items-center gap-1.5">
                                <div class="custom-radio">
                                    <input type="radio" id="cash" v-model="paymentMethod" value="cashCard"
                                        class="custom-radio-field">
                                    <span class="custom-radio-span border-gray-400"></span>
                                </div>
                                <label for="cash" class="db-field-label text-heading">{{ $t('label.cash_card')
                                    }}</label>
                            </li>
                            <li class="flex items-center gap-1.5 opacity-50 cursor-not-allowed">
                                <div class="custom-radio">
                                    <input type="radio" id="digital" v-model="paymentMethod" value="digitalPayment"
                                        class="custom-radio-field" disabled>
                                    <span class="custom-radio-span border-gray-400"></span>
                                </div>
                                <label for="digital" class="db-field-label text-gray-400">{{ $t('label.digital_payment') }} ({{ $t('label.coming_soon') }})</label>
                            </li>
                        </ul>
                    </div>

                    <div class="mb-6 rounded-2xl shadow-xs bg-white">
                        <h3 class="capitalize font-medium p-4 border-b border-gray-100">{{ $t('label.contact_information') }}</h3>
                        <div class="p-4">
                            <label for="whatsapp" class="db-field-label required">{{ $t('label.whatsapp_number') }}</label>
                            <div class="flex gap-2">
                                <select 
                                    ref="countryCodeSelect"
                                    v-model="countryCode" 
                                    class="db-field-control w-32 flex-shrink-0 disabled:bg-gray-50 disabled:text-heading disabled:opacity-100 disabled:cursor-not-allowed"
                                    :class="errors.whatsapp_number ? 'invalid' : ''"
                                    :disabled="customerSignedIn"
                                    @change="updateWhatsAppNumber"
                                >
                                    <option v-for="country in countryCodes" :key="country.code" :value="country.dial_code">
                                        {{ country.flag }} {{ country.dial_code }}
                                    </option>
                                </select>
                                <input 
                                    type="tel" 
                                    id="whatsapp" 
                                    v-model="phoneNumber"
                                    @input="updateWhatsAppNumber"
                                    :placeholder="$t('label.enter_phone_number')"
                                    class="db-field-control flex-1 read-only:bg-gray-50 read-only:cursor-not-allowed"
                                    :class="errors.whatsapp_number ? 'invalid' : ''"
                                    :readonly="customerSignedIn"
                                    maxlength="15"
                                >
                            </div>
                            <small v-if="errors.whatsapp_number" class="db-field-alert">{{ errors.whatsapp_number[0] }}</small>
                            <small v-else-if="customerSignedIn" class="text-xs text-gray-500 mt-1 block">{{ $t('message.signed_in_as', { phone: checkoutProps.form.whatsapp_number }) }}</small>
                            <small v-else class="text-xs text-gray-500 mt-1 block">{{ $t('message.phone_number_format_hint') }}</small>
                            
                            <label for="location" class="db-field-label required mt-4">{{ $t('label.delivery_location') }}</label>
                            <div class="flex gap-2">
                                <input 
                                    type="text" 
                                    id="location" 
                                    v-model="locationUrl"
                                    :placeholder="$t('label.click_add_location_button')"
                                    class="db-field-control flex-1 cursor-not-allowed"
                                    :class="errors.location_url ? 'invalid' : ''"
                                    readonly
                                    @paste.prevent
                                    @drop.prevent
                                    @keydown.prevent
                                >
                                <button 
                                    type="button"
                                    @click="getLocation"
                                    :disabled="loadingLocation"
                                    class="db-btn px-4 py-2 text-white bg-primary whitespace-nowrap"
                                    :class="loadingLocation ? 'opacity-50 cursor-not-allowed' : ''"
                                >
                                    <i class="lab lab-location text-base mr-1"></i>
                                    {{ loadingLocation ? $t('button.getting_location') : $t('button.add_location') }}
                                </button>
                            </div>
                            <small v-if="errors.location_url" class="db-field-alert">{{ errors.location_url[0] }}</small>
                            <small v-else class="text-xs text-gray-500 mt-1 block">{{ $t('message.location_required_hint') }}</small>
                            <small v-if="distanceFromBranch && locationUrl" class="text-xs text-primary mt-1 block font-medium">
                                <i class="lab lab-location text-xs mr-1"></i>
                                {{ $t('label.distance') }}: {{ distanceFromBranch }}
                            </small>
                        </div>
                    </div>

                    <!-- Delivery cost section: show only after distance is calculated -->
                    <div v-if="distanceFromBranch && locationUrl" class="mb-6 rounded-2xl shadow-xs bg-white">
                        <h3 class="capitalize font-medium p-4 border-b border-gray-100">{{ $t('label.pickup_cost') }}</h3>
                        <div class="p-4">
                            <div v-if="isDeliveryFree">
                                <div class="text-sm text-heading">
                                    {{ yourDeliveryFreeMessage }}
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ freeDeliveryMessage }}
                                </div>
                            </div>
                            <ul v-else class="flex flex-col gap-4">
                                <li class="flex items-center gap-1.5">
                                    <div class="custom-radio">
                                        <input type="radio" id="pickup_myself" v-model="pickupOption" value="pickup_myself"
                                            class="custom-radio-field">
                                        <span class="custom-radio-span border-gray-400"></span>
                                    </div>
                                    <label for="pickup_myself" class="db-field-label text-heading flex-1">
                                        {{ $t('label.pickup_myself') }} -
                                        <span class="font-semibold">{{ currencyFormat(0, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                                    </label>
                                </li>
                                <li class="flex items-center gap-1.5">
                                    <div class="custom-radio">
                                        <input type="radio" id="pay_to_driver" v-model="pickupOption" value="pay_to_driver"
                                            class="custom-radio-field">
                                        <span class="custom-radio-span border-gray-400"></span>
                                    </div>
                                    <label for="pay_to_driver" class="db-field-label text-heading flex-1">
                                        {{ $t('label.agree_with_driver') }} -
                                        <span class="font-semibold">{{ currencyFormat(0, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                                        <span class="text-xs text-gray-500 ml-1">{{ $t('label.you_will_pay_him') }}</span>
                                    </label>
                                </li>
                                <li class="flex items-center gap-1.5">
                                    <div class="custom-radio">
                                        <input type="radio" id="pay_for_pickup_cost_now" v-model="pickupOption" value="pay_for_pickup_cost_now"
                                            class="custom-radio-field">
                                        <span class="custom-radio-span border-gray-400"></span>
                                    </div>
                                    <label for="pay_for_pickup_cost_now" class="db-field-label text-heading flex-1">
                                        {{ $t('label.pay_for_pickup_cost_now') }} -
                                        <span class="font-semibold">{{ currencyFormat(deliveryCostNowAmount, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                                        <span class="text-xs text-gray-500 ml-1">({{ distanceFromBranch }})</span>
                                    </label>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-12 md:col-5">
                    <!-- Campaign Section - Above Cart Summary -->
                    <div v-if="showCampaignCard" class="mb-4 rounded-2xl shadow-xs bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200">
                        <div class="p-4">
                            <div class="flex items-center gap-2 mb-3">
                                <span class="text-lg">🎁</span>
                                <h3 class="font-semibold text-gray-900">{{ campaignStatus.campaign_name }}</h3>
                            </div>

                            <!-- Percentage Campaign -->
                            <div v-if="campaignStatus.type === 'percentage'">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-gray-700">{{ $t('label.your_discount') }}</span>
                                    <span class="font-bold text-green-700 text-lg">{{ campaignStatus.discount_value }}% {{ $t('label.percent_off') }}</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">{{ $t('message.campaign_auto_applied') }}</p>
                            </div>

                            <!-- Campaign Completed Message -->
                            <div v-if="campaignStatus.is_completed" class="text-center py-4">
                                <div class="w-16 h-16 mx-auto rounded-full bg-green-100 flex items-center justify-center mb-3">
                                    <span class="text-3xl">🎉</span>
                                </div>
                                <p class="text-lg font-semibold text-green-600 mb-2">
                                    {{ $t('message.campaign_completed') }}
                                </p>
                                <p class="text-sm text-gray-600 mb-3">
                                    {{ $t('message.campaign_completed_description') }}
                                </p>
                                <p v-if="campaignStatus.free_item" class="text-sm text-gray-700 font-medium">
                                    {{ $t('message.you_received_free_item', { item: campaignStatus.free_item.name }) }}
                                </p>
                            </div>

                            <!-- Item Campaign (Buy X Get 1 Free) - Active -->
                            <div v-else-if="campaignStatus.type === 'item' && !campaignStatus.is_completed">
                                <!-- Gift progress appears only when the cart already has the campaign product -->
                                <div v-if="cartHasCampaignItem">
                                <!-- Zero Progress - Encouraging Message -->
                                <div v-if="campaignStatus.current_progress === 0" class="text-center py-3">
                                    <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                                        <p class="text-sm font-medium text-blue-900 leading-relaxed">
                                            {{ campaignStatus.counts_exact_item
                                                ? $t('message.campaign_start_encouragement_item', { campaign: campaignStatus.campaign_name, item: campaignStatus.free_item?.name || '' })
                                                : $t('message.campaign_start_encouragement', { campaign: campaignStatus.campaign_name, category: campaignStatus.free_item?.category_name || 'eligible' }) }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Has Progress - Show Circles -->
                                <div v-else>
                                    <!-- Progress Circles -->
                                    <div class="flex justify-center flex-wrap gap-2 mb-3">
                                        <div 
                                            v-for="n in campaignStatus.required_purchases" 
                                            :key="n"
                                            class="w-8 h-8 rounded-full border-2 flex items-center justify-center text-xs font-medium transition-all"
                                            :class="n <= campaignStatus.current_progress ? 'bg-green-500 border-green-500 text-white' : 'border-gray-300 text-gray-400 bg-white'"
                                        >
                                            <span v-if="n <= campaignStatus.current_progress">✓</span>
                                            <span v-else>{{ n }}</span>
                                        </div>
                                    </div>
                                    <p class="text-center text-sm text-gray-600 mb-2">
                                        {{ campaignStatus.current_progress }} / {{ campaignStatus.required_purchases }} {{ campaignStatus.counts_exact_item ? $t('label.purchases') : $t('label.orders') }}
                                    </p>
                                    <p v-if="campaignStatus.counts_exact_item && campaignStatus.free_item" class="text-center text-xs text-blue-600 mb-3">
                                        <i class="lab lab-info-circle"></i>
                                        {{ $t('message.only_matching_item_counts', { item: campaignStatus.free_item.name }) }}
                                    </p>
                                    <p v-else-if="campaignStatus.free_item && campaignStatus.free_item.category_name" class="text-center text-xs text-blue-600 mb-3">
                                        <i class="lab lab-info-circle"></i>
                                        {{ $t('message.only_category_orders_count', { category: campaignStatus.free_item.category_name }) }}
                                    </p>

                                    <!-- Not Yet Entitled -->
                                    <div v-if="campaignStatus.rewards_available === 0 && campaignStatus.free_item && ordersNeededForReward > 0" class="text-center">
                                        <p class="text-sm text-gray-700">
                                            {{ campaignStatus.counts_exact_item
                                                ? $t('message.buy_x_more_item_to_get_free', { count: ordersNeededForReward, item: campaignStatus.free_item.name })
                                                : $t('message.order_x_more_to_get_free', { count: ordersNeededForReward, item: campaignStatus.free_item.name }) }}
                                        </p>
                                    </div>
                                </div>
                                </div>

                                <!-- Entitled! Can Redeem -->
                                <div v-if="campaignStatus.rewards_available > 0 && campaignStatus.free_item" class="bg-green-100 rounded-lg p-3 mt-2">
                                    <p class="text-sm font-medium text-green-800 mb-2">
                                        🎉 {{ $t('message.you_are_entitled_free_item', { item: campaignStatus.free_item.name }) }}
                                    </p>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input 
                                            type="checkbox" 
                                            v-model="campaignRedeem" 
                                            class="w-5 h-5 rounded border-green-400 text-green-600 focus:ring-green-500"
                                        />
                                        <span class="text-sm text-green-900 font-medium">
                                            {{ cartHasCampaignItem
                                                ? $t('message.make_one_pizza_free_on_bill', { item: campaignStatus.free_item.name })
                                                : $t('message.add_free_item_to_order') }}
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="cashbackStatus && cashbackStatus.can_redeem" class="rounded-2xl shadow-xs bg-white p-4">
                        <p class="text-sm text-heading mb-2">
                            {{ $t('message.cashback_available_to_use', { balance: currencyFormat(cashbackStatus.balance, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }) }}
                        </p>
                        <button type="button" class="w-full rounded-3xl capitalize font-medium leading-6 py-3 text-white"
                            :class="cashbackUse ? 'bg-emerald-700' : 'bg-emerald-600'"
                            @click="cashbackUse = !cashbackUse">
                            {{ cashbackUse ? $t('button.cashback_applied') : $t('button.use_cashback') }}
                        </button>
                    </div>

                    <div v-if="redeemNeedsPin" class="rounded-2xl shadow-xs bg-white p-4">
                        <label class="text-sm font-medium text-gray-700 block mb-2">{{ $t('label.redeem_pin') }}</label>
                        <input v-model="redeemPin" type="password" inputmode="numeric" maxlength="4" placeholder="••••"
                            class="redeem-pin-input w-full" />
                        <p v-if="redeemPinNotSet" class="text-xs text-amber-700 mt-2">{{ $t('message.set_redeem_pin_first') }}</p>
                        <p v-else class="text-xs text-gray-500 mt-2">{{ $t('message.enter_redeem_pin') }}</p>
                    </div>

                    <div class="rounded-2xl shadow-xs bg-white">
                        <div class="p-4 border-b">
                            <h3 class="capitalize font-medium mb-3 text-center">
                                {{ $t('label.cart_summary') }}
                            </h3>
                            <div class="pl-3">
                                <div v-for="(cart, cartIndex) in carts" :key="cartIndex"
                                    class="mb-3 pb-3 border-b last:mb-0 last:pb-0 last:border-b-0 border-gray-2">
                                    <div class="flex items-center gap-3 relative">
                                        <h3
                                            class="absolute top-5 ltr:-left-3 rtl:-right-3 text-sm w-[26px] h-[26px] leading-[26px] text-center rounded-full text-white bg-heading">
                                            {{ cart.quantity }}</h3>
                                        <img :src="cart.image" alt="thumbnail"
                                            class="w-16 h-16 rounded-lg flex-shrink-0">
                                        <div class="w-full">
                                            <span class="text-sm font-medium capitalize transition text-heading">
                                                {{ cart.name }}
                                            </span>
                                            <p v-if="Object.keys(cart.item_variations.variations).length !== 0"
                                                class="capitalize text-xs mb-1.5">
                                                <span
                                                    v-for="(variation, variationName, index) in cart.item_variations.names">
                                                    {{ variationName }}: {{ variation }}
                                                    <span
                                                        v-if="index + 1 < Object.keys(cart.item_variations.names).length">,
                                                        &nbsp;</span>
                                                </span>
                                            </p>
                                            <h4 class="text-xs font-semibold">
                                                {{
                                                    currencyFormat(cartDisplayTotal(cart, cartIndex), setting.site_digit_after_decimal_point,
                                                        setting.site_default_currency_symbol, setting.site_currency_position)
                                                }}
                                            </h4>
                                            <p v-if="isCampaignFreeCartLine(cartIndex)" class="text-xs text-green-600 font-medium">
                                                {{ $t('label.free_campaign_reward') }}
                                            </p>
                                        </div>
                                    </div>
                                    <ul v-if="cart.item_extras.extras.length > 0 || cart.instruction !== ''"
                                        class="flex flex-col gap-1.5 mt-2">
                                        <li v-if="cart.item_extras.extras.length > 0" class="flex gap-1">
                                            <h3 class="capitalize text-xs w-fit whitespace-nowrap">
                                                {{ $t('label.extras') }}:
                                            </h3>
                                            <p class="text-xs">
                                                <span v-for="(extra, index) in cart.item_extras.names">
                                                    {{ extra }}
                                                    <span v-if="index + 1 < cart.item_extras.names.length">,
                                                        &nbsp;</span>
                                                </span>
                                            </p>
                                        </li>
                                        <li v-if="cart.instruction !== ''" class="flex gap-1">
                                            <h3 class="capitalize text-xs w-fit whitespace-nowrap">
                                                {{ $t('label.instruction') }}:
                                            </h3>
                                            <p class="text-xs">{{ cart.instruction }}</p>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <!-- Free Item (Campaign Reward) - Only show if campaign is active and not completed -->
                            <div v-if="campaignRedeem && campaignStatus && campaignStatus.free_item && !campaignStatus.is_completed && !cartHasCampaignItem" 
                                class="mb-3 pb-3 border-b border-green-200 bg-green-50 rounded-lg p-2">
                                <div class="flex items-center gap-3 relative">
                                    <h3 class="absolute top-2 ltr:-left-1 rtl:-right-1 text-xs w-[22px] h-[22px] leading-[22px] text-center rounded-full text-white bg-green-600">
                                        🎁
                                    </h3>
                                    <div class="w-10 h-10 rounded-lg flex-shrink-0 bg-green-100 flex items-center justify-center text-lg ml-4">
                                        🍕
                                    </div>
                                    <div class="w-full">
                                        <span class="text-sm font-medium capitalize text-green-800">
                                            {{ campaignStatus.free_item.name }}
                                        </span>
                                        <p class="text-xs text-green-600">{{ $t('label.free_campaign_reward') }}</p>
                                        <h4 class="text-xs font-semibold text-green-700">
                                            {{ currencyFormat(0, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}
                                        </h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="rounded-xl mb-6 border border-[#EFF0F6]">
                                <ul class="flex flex-col gap-2 p-3 border-b border-dashed border-[#EFF0F6]">
                                    <li class="flex items-center justify-between text-heading">
                                        <span class="text-sm leading-6 capitalize">
                                            {{ $t('label.subtotal') }}
                                        </span>
                                        <span class="text-sm leading-6 capitalize">
                                            {{
                                                currencyFormat(subtotal, setting.site_digit_after_decimal_point,
                                                    setting.site_default_currency_symbol, setting.site_currency_position)
                                            }}
                                        </span>
                                    </li>
                                    <li v-if="campaignFreePizzaAmount > 0" class="flex items-center justify-between text-green-600">
                                        <span class="text-sm leading-6 capitalize">
                                            {{ $t('label.free_campaign_reward') }}
                                        </span>
                                        <span class="text-sm leading-6 capitalize font-medium">
                                            -{{
                                                currencyFormat(campaignFreePizzaAmount, setting.site_digit_after_decimal_point,
                                                    setting.site_default_currency_symbol, setting.site_currency_position)
                                            }}
                                        </span>
                                    </li>
                                    <li v-if="!isDeliveryFree" class="flex items-center justify-between text-heading">
                                        <span class="text-sm leading-6 capitalize">
                                            {{ $t('label.pickup_cost') }}
                                        </span>
                                        <span class="text-sm leading-6 capitalize">
                                            {{
                                                currencyFormat(pickupCost, setting.site_digit_after_decimal_point,
                                                    setting.site_default_currency_symbol, setting.site_currency_position)
                                            }}
                                        </span>
                                    </li>
                                    <li v-if="campaignStatus && campaignStatus.type === 'percentage' && campaignDiscountPreview > 0"
                                        class="flex items-center justify-between text-heading">
                                        <span class="text-sm leading-6 capitalize">
                                            {{ $t('label.campaign') }} {{ $t('label.discount') }}
                                        </span>
                                        <span class="text-sm leading-6 capitalize font-medium text-green-700">
                                            -{{
                                                currencyFormat(campaignDiscountPreview, setting.site_digit_after_decimal_point,
                                                    setting.site_default_currency_symbol, setting.site_currency_position)
                                            }}
                                        </span>
                                    </li>
                                    <li v-if="cashbackUse && cashbackApplied > 0" class="flex items-center justify-between text-heading">
                                        <span class="text-sm leading-6 capitalize text-emerald-700">{{ $t('label.cashback_used') }}</span>
                                        <span class="text-sm leading-6 font-medium text-emerald-700">
                                            -{{ currencyFormat(cashbackApplied, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}
                                        </span>
                                    </li>
                                </ul>
                                <div class="flex items-center justify-between p-3">
                                    <h4 class="text-sm leading-6 font-semibold capitalize">
                                        {{ $t('label.total') }}
                                    </h4>
                                    <h5 class="text-sm leading-6 font-semibold capitalize">
                                        {{
                                            currencyFormat(displayTotal, setting.site_digit_after_decimal_point,
                                                setting.site_default_currency_symbol, setting.site_currency_position)
                                        }}
                                    </h5>
                                </div>
                            </div>
                            <button type="button"
                                class="hidden md:block w-full rounded-3xl capitalize font-medium leading-6 py-3 text-white bg-primary"
                                @click="orderSubmit">
                                {{ $t('button.place_order') }}
                            </button>
                            <button type="button"
                                class="block md:hidden w-full rounded-3xl capitalize font-medium leading-6 py-3 text-white bg-primary"
                                @click="orderSubmit">
                                {{ $t('button.place_order') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>


<script>

import LoadingComponent from "../table/components/LoadingComponent.vue";
import appService from "../../services/appService";
import sourceEnum from "../../enums/modules/sourceEnum";
import _ from "lodash";
import OrderTypeEnum from "../../enums/modules/orderTypeEnum";
import IsAdvanceOrderEnum from "../../enums/modules/isAdvanceOrderEnum";
import router from "../../router";
import alertService from "../../services/alertService";
import axios from "axios";
import { readCustomerSession, splitWhatsapp } from "../../services/customerSession";

export default {
    name: "OnlineCheckoutComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            placeOrderShow: false,
            paymentMethod: 'cashCard', // Default to cash payment
            pickupOption: 'pickup_myself', // Default pickup option
            errors: {},
            countryCode: '+994', // Default to Azerbaijan
            phoneNumber: '',
            locationUrl: '',
            loadingLocation: false,
            countryCodes: [
                { code: 'AZ', dial_code: '+994', flag: '🇦🇿', name: 'Azerbaijan' },
                { code: 'TR', dial_code: '+90', flag: '🇹🇷', name: 'Turkey' },
                { code: 'RU', dial_code: '+7', flag: '🇷🇺', name: 'Russia' },
                { code: 'US', dial_code: '+1', flag: '🇺🇸', name: 'United States' },
                { code: 'GB', dial_code: '+44', flag: '🇬🇧', name: 'United Kingdom' },
                { code: 'DE', dial_code: '+49', flag: '🇩🇪', name: 'Germany' },
                { code: 'FR', dial_code: '+33', flag: '🇫🇷', name: 'France' },
                { code: 'IT', dial_code: '+39', flag: '🇮🇹', name: 'Italy' },
                { code: 'ES', dial_code: '+34', flag: '🇪🇸', name: 'Spain' },
                { code: 'SA', dial_code: '+966', flag: '🇸🇦', name: 'Saudi Arabia' },
                { code: 'AE', dial_code: '+971', flag: '🇦🇪', name: 'UAE' },
                { code: 'IN', dial_code: '+91', flag: '🇮🇳', name: 'India' },
                { code: 'PK', dial_code: '+92', flag: '🇵🇰', name: 'Pakistan' },
                { code: 'CN', dial_code: '+86', flag: '🇨🇳', name: 'China' },
                { code: 'JP', dial_code: '+81', flag: '🇯🇵', name: 'Japan' },
            ],
            campaignStatus: null,
            campaignRedeem: false,
            campaignFetchTimer: null,
            cashbackStatus: null,
            cashbackUse: false,
            redeemPin: '',
            checkoutProps: {
                form: {
                    dining_table_id: null,
                    customer_id: 2,
                    branch_id: null,
                    subtotal: 0,
                    discount: 0,
                    delivery_charge: 0,
                    delivery_time: null,
                    total: 0,
                    order_type: OrderTypeEnum.DINING_TABLE,
                    is_advance_order: IsAdvanceOrderEnum.NO,
                    source: sourceEnum.WEB,
                    address_id: null,
                    whatsapp_number: "",
                    location_url: "",
                    pickup_option: null, // Initialize pickup_option in form
                    campaign_redeem: false,
                    cashback_redeem: false,
                    redeem_pin: '',
                    items: []
                }
            },
        }
    },
    mounted() {
        if (this.$store.getters['tableCart/lists'].length === 0) {
            this.$router.push({ name: 'online.menu', params: { branchId: this.$route.params.branchId } });
        }
        // Load branches if not already loaded
        if (!this.branches || this.branches.length === 0) {
            this.$store.dispatch("frontendBranch/lists", { paginate: 0 });
        }

        this.applySignedInWhatsapp();
        // If user already typed phone (e.g., browser back), refresh campaign status
        this.fetchCampaignStatus();
        this.fetchCashbackStatus();
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        customerSignedIn: function () {
            return !!readCustomerSession();
        },
        carts: function () {
            return this.$store.getters['tableCart/lists'];
        },
        subtotal: function () {
            return this.$store.getters['tableCart/subtotal'];
        },
        pickupCost: function () {
            // Calculate pickup cost based on selected option
            if (this.pickupOption === 'pickup_myself') {
                return 0;
            } else if (this.pickupOption === 'pay_to_driver') {
                return 0;
            } else if (this.pickupOption === 'pay_for_pickup_cost_now') {
                // If delivery is free (threshold + within distance), cost is 0
                if (this.isDeliveryFree) {
                    return 0;
                }
                // Otherwise, calculate cost based on distance tiers
                return this.calculateDeliveryCostByDistance();
            }
            return 0;
        },
        campaignFreeCartIndex: function () {
            if (!this.campaignRedeem || !this.campaignStatus || this.campaignStatus.is_completed) return -1;
            const freeItem = this.campaignStatus.free_item;
            if (!freeItem || !freeItem.id) return -1;
            const itemId = Number(freeItem.id);
            const variationId = freeItem.variation_id ? Number(freeItem.variation_id) : null;
            return (this.carts || []).findIndex((cart) => {
                if (Number(cart.item_id) !== itemId) return false;
                if (!variationId) return true;
                const variations = cart.item_variations && cart.item_variations.variations
                    ? Object.values(cart.item_variations.variations)
                    : [];
                return variations.some((id) => Number(id) === variationId);
            });
        },
        campaignFreePizzaAmount: function () {
            if (this.campaignFreeCartIndex < 0) return 0;
            const cart = this.carts[this.campaignFreeCartIndex];
            const quantity = Number(cart?.quantity) || 1;
            return Math.max(0, parseFloat(cart?.total || 0) / quantity);
        },
        billSubtotal: function () {
            return Math.max(0, parseFloat(this.subtotal || 0) - this.campaignFreePizzaAmount);
        },
        total: function () {
            return parseFloat(this.billSubtotal) + parseFloat(this.pickupCost);
        },
        campaignDiscountPreview: function () {
            if (!this.campaignStatus || this.campaignStatus.type !== 'percentage') return 0;
            const percent = parseFloat(this.campaignStatus.discount_value || 0);
            if (!percent) return 0;
            return parseFloat(this.subtotal) * (percent / 100);
        },
        ordersNeededForReward: function () {
            if (!this.campaignStatus || this.campaignStatus.type !== 'item') return 0;
            const required = parseInt(this.campaignStatus.required_purchases) || 8;
            const current = parseInt(this.campaignStatus.current_progress) || 0;
            // How many more orders to reach next reward (including this order)
            const remaining = required - (current % required);
            return remaining === required ? 0 : remaining;
        },
        cartHasCampaignItem: function () {
            const freeItem = this.campaignStatus && this.campaignStatus.free_item;
            if (!freeItem || !freeItem.id) return false;
            const itemId = Number(freeItem.id);
            const variationId = freeItem.variation_id ? Number(freeItem.variation_id) : null;
            return (this.carts || []).some((cart) => {
                if (Number(cart.item_id) !== itemId) return false;
                if (!variationId) return true;
                const variations = cart.item_variations && cart.item_variations.variations
                    ? Object.values(cart.item_variations.variations)
                    : [];
                return variations.some((id) => Number(id) === variationId);
            });
        },
        showCampaignCard: function () {
            if (!this.campaignStatus || !this.campaignStatus.campaign_id) return false;
            if (this.campaignStatus.type === 'percentage' || this.campaignStatus.is_completed) return true;
            if (this.campaignStatus.type !== 'item') return true;
            return this.cartHasCampaignItem || Number(this.campaignStatus.rewards_available || 0) > 0;
        },
        totalAfterCampaign: function () {
            const t = parseFloat(this.total) - parseFloat(this.campaignDiscountPreview || 0);
            return t < 0 ? 0 : t;
        },
        displayTotal: function () {
            const base = (this.campaignStatus && this.campaignStatus.type === 'percentage')
                ? this.totalAfterCampaign
                : this.total;
            return Math.max(0, parseFloat(base) - parseFloat(this.cashbackApplied || 0));
        },
        cashbackApplied: function () {
            if (!this.cashbackUse || !this.cashbackStatus || !this.cashbackStatus.can_redeem) return 0;
            const base = (this.campaignStatus && this.campaignStatus.type === 'percentage')
                ? this.totalAfterCampaign
                : this.total;
            return Math.min(parseFloat(this.cashbackStatus.balance || 0), Math.max(0, parseFloat(base) || 0));
        },
        redeemNeedsPin: function () {
            return (this.cashbackUse && this.cashbackApplied > 0)
                || !!(this.campaignRedeem && this.campaignStatus && Number(this.campaignStatus.rewards_available || 0) > 0);
        },
        redeemPinNotSet: function () {
            if (this.cashbackUse && this.cashbackApplied > 0 && this.cashbackStatus && this.cashbackStatus.has_redeem_pin === false) return true;
            if (this.campaignRedeem && this.campaignStatus && this.campaignStatus.has_redeem_pin === false) return true;
            return false;
        },
        branches: function () {
            return this.$store.getters["frontendBranch/lists"];
        },
        currentBranch: function () {
            if (!this.branches || !this.$route.params.branchId) {
                return null;
            }
            return this.branches.find(branch => branch.id === parseInt(this.$route.params.branchId));
        },
        isDeliveryFree: function () {
            // Default: show pickup options until location is filled and distance is calculated
            if (!this.locationUrl || !this.distanceFromBranch) {
                return false;
            }

            const distanceInKm = this.getDistanceInKm();
            if (distanceInKm === null) {
                return false;
            }

            // Free delivery is ONLY for orders within free_delivery_distance (km)
            const freeDeliveryDistance = parseFloat(this.currentBranch?.free_delivery_distance);
            if (!freeDeliveryDistance || isNaN(freeDeliveryDistance)) {
                return false;
            }

            // Also requires subtotal >= free_delivery_threshold
            const freeDeliveryThreshold =
                parseFloat(this.currentBranch?.free_delivery_threshold) ||
                80;

            return (this.subtotal >= freeDeliveryThreshold) && (distanceInKm <= freeDeliveryDistance);
        },
        freeDeliveryMessage: function () {
            const threshold =
                parseFloat(this.currentBranch?.free_delivery_threshold) ||
                80;
            const distance = parseFloat(this.currentBranch?.free_delivery_distance);

            const thresholdFormatted = this.currencyFormat(
                threshold,
                this.setting.site_digit_after_decimal_point,
                this.setting.site_default_currency_symbol,
                this.setting.site_currency_position
            );

            const distanceFormatted = (distance && !isNaN(distance)) ? Number(distance).toFixed(2) : '';

            return this.$t('message.delivery_free_threshold_within_distance', {
                threshold: thresholdFormatted,
                distance: distanceFormatted
            });
        },
        yourDeliveryFreeMessage: function () {
            const freeFormatted = this.currencyFormat(
                0,
                this.setting.site_digit_after_decimal_point,
                this.setting.site_default_currency_symbol,
                this.setting.site_currency_position
            );

            return this.$t('message.your_delivery_will_be_free', {
                amount: freeFormatted
            });
        },
        deliveryCostNowAmount: function () {
            // Preview amount for the "pay now" option (independent of selected pickupOption)
            if (!this.locationUrl || !this.distanceFromBranch) {
                return 0;
            }
            if (this.isDeliveryFree) {
                return 0;
            }
            return this.calculateDeliveryCostByDistance();
        },
        distanceFromBranch: function () {
            if (!this.locationUrl || !this.currentBranch) {
                return null;
            }
            
            // Extract coordinates from locationUrl (format: https://www.google.com/maps?q=lat,lng)
            const match = this.locationUrl.match(/q=([\d.-]+),([\d.-]+)/);
            if (!match) {
                return null;
            }
            
            const deliveryLat = parseFloat(match[1]);
            const deliveryLng = parseFloat(match[2]);
            
            // Get branch coordinates
            const branchLat = parseFloat(this.currentBranch.latitude);
            const branchLng = parseFloat(this.currentBranch.longitude);
            
            if (!branchLat || !branchLng || isNaN(deliveryLat) || isNaN(deliveryLng)) {
                return null;
            }
            
            // Calculate distance using Haversine formula
            const distance = this.calculateDistance(branchLat, branchLng, deliveryLat, deliveryLng);
            
            if (distance < 1) {
                return (distance * 1000).toFixed(0) + ' m';
            } else {
                return distance.toFixed(2) + ' km';
            }
        },
    },
    methods: {
        isCampaignFreeCartLine: function (cartIndex) {
            return this.campaignFreeCartIndex === cartIndex;
        },
        cartDisplayTotal: function (cart, cartIndex) {
            if (!this.isCampaignFreeCartLine(cartIndex)) return cart.total;
            const quantity = Number(cart.quantity) || 1;
            return Math.max(0, parseFloat(cart.total || 0) - (parseFloat(cart.total || 0) / quantity));
        },
        currencyFormat: function (amount, decimal, currency, position) {
            return appService.currencyFormat(amount, decimal, currency, position);
        },
        applySignedInWhatsapp: function () {
            const session = readCustomerSession();
            if (!session || !session.whatsapp) return;
            const parts = splitWhatsapp(session.whatsapp);
            this.countryCode = parts.countryCode;
            this.phoneNumber = parts.phoneNumber;
            this.checkoutProps.form.whatsapp_number = session.whatsapp;
        },
        buildWhatsAppNumber: function (selectedCode, phoneDigits) {
            const codes = ['994', '966', '971', '91', '92', '90', '86', '81', '44', '49', '39', '34', '33', '7', '1'];
            for (const code of codes) {
                if (phoneDigits.startsWith(code) && phoneDigits.length >= code.length + 6) {
                    let rest = phoneDigits.substring(code.length);
                    if (rest.startsWith('0') && rest.length >= 6) rest = rest.substring(1);
                    return '+' + code + rest;
                }
            }
            return selectedCode + phoneDigits;
        },
        updateWhatsAppNumber: function () {
            if (this.customerSignedIn) {
                this.applySignedInWhatsapp();
                return;
            }
            this.phoneNumber = this.phoneNumber.replace(/[^\d]/g, '');
            const code = (this.$refs.countryCodeSelect && this.$refs.countryCodeSelect.value) || this.countryCode;
            this.checkoutProps.form.whatsapp_number = this.buildWhatsAppNumber(code, this.phoneNumber);
            clearTimeout(this.campaignFetchTimer);
            this.campaignFetchTimer = setTimeout(() => {
                this.fetchCampaignStatus();
                this.fetchCashbackStatus();
            }, 350);
        },
        fetchCashbackStatus: function () {
            const phone = this.checkoutProps.form.whatsapp_number;
            const branchId = parseInt(this.$route.params.branchId);
            if (!phone || phone.trim() === '' || !branchId) {
                this.cashbackStatus = null;
                this.cashbackUse = false;
                return;
            }
            axios.post('frontend/cashback/progress', { phone: phone, branch_id: branchId })
                .then((res) => {
                    this.cashbackStatus = (res.data && res.data.status) ? res.data.data : null;
                    if (!this.cashbackStatus || !this.cashbackStatus.can_redeem) this.cashbackUse = false;
                })
                .catch(() => {
                    this.cashbackStatus = null;
                    this.cashbackUse = false;
                });
        },
        fetchCampaignStatus: function () {
            const phone = this.checkoutProps.form.whatsapp_number;
            const branchId = parseInt(this.$route.params.branchId);
            if (!phone || phone.trim() === '' || !branchId) {
                this.campaignStatus = null;
                this.campaignRedeem = false;
                return;
            }

            axios.post('frontend/campaign/progress', { phone: phone, branch_id: branchId })
                .then((res) => {
                    const campaign = res.data && res.data.status ? res.data.data : null;
                    if (campaign && campaign.campaign_id && (campaign.type === 'percentage' || campaign.type === 'item')) {
                        this.campaignStatus = campaign;
                        this.campaignRedeem = Number(campaign.rewards_available || 0) > 0 && this.cartHasCampaignItem;
                    } else {
                        this.campaignStatus = null;
                        this.campaignRedeem = false;
                    }
                })
                .catch(() => {
                    this.campaignStatus = null;
                    this.campaignRedeem = false;
                });
        },
        calculateDeliveryCostByDistance: function () {
            // Get distance in km
            if (!this.distanceFromBranch) {
                // If no distance, use cost 1 as default
                return parseFloat(this.currentBranch?.delivery_cost_1) || 0;
            }
            
            // Parse distance string like "1678.37 km" or "850 m" safely.
            // NOTE: we must not treat "km" as meters (it contains letter "m").
            let distance = 0;
            const trimmed = String(this.distanceFromBranch).trim();
            const unitMatch = trimmed.match(/([\d.]+)\s*(km|m)\s*$/i);
            if (unitMatch) {
                distance = parseFloat(unitMatch[1]);
                const unit = unitMatch[2].toLowerCase();
                if (unit === 'm') {
                    distance = distance / 1000;
                }
            } else {
                // Fallback: best-effort numeric extraction
                const distanceStr = trimmed.replace(/[^\d.]/g, '');
                distance = parseFloat(distanceStr);
            }
            
            // Get thresholds and costs (branch-specific)
            const threshold1 =
                parseFloat(this.currentBranch?.delivery_distance_threshold_1) ||
                0;
            const threshold2 =
                parseFloat(this.currentBranch?.delivery_distance_threshold_2) ||
                null;

            const cost1 =
                parseFloat(this.currentBranch?.delivery_cost_1) ||
                0;
            const cost2Raw =
                parseFloat(this.currentBranch?.delivery_cost_2) ||
                null;
            const cost3Raw =
                parseFloat(this.currentBranch?.delivery_cost_3) ||
                null;

            const cost2 = (cost2Raw !== null && !isNaN(cost2Raw)) ? cost2Raw : null;
            const cost3 = (cost3Raw !== null && !isNaN(cost3Raw)) ? cost3Raw : null;
            
            // If threshold2 is not set (empty), then cost3 = cost2 = cost1
            if (!threshold2 || isNaN(threshold2)) {
                return cost1;
            }
            
            // Calculate cost based on distance
            if (distance < threshold1) {
                // Distance < threshold1: use Cost 1
                return cost1;
            } else if (distance < threshold2) {
                // Distance between threshold1 and threshold2: use Cost 2 (or Cost 1 if Cost 2 is empty)
                return (cost2 !== null && !isNaN(cost2)) ? cost2 : cost1;
            } else {
                // Distance >= threshold2: use Cost 3 (or Cost 2, or Cost 1 if empty)
                if (cost3 !== null && !isNaN(cost3)) {
                    return cost3;
                } else if (cost2 !== null && !isNaN(cost2)) {
                    return cost2;
                } else {
                    return cost1;
                }
            }
        },
        calculateDistance: function (lat1, lon1, lat2, lon2) {
            // Haversine formula to calculate distance between two coordinates
            const R = 6371; // Radius of the Earth in kilometers
            const dLat = this.deg2rad(lat2 - lat1);
            const dLon = this.deg2rad(lon2 - lon1);
            const a =
                Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(this.deg2rad(lat1)) * Math.cos(this.deg2rad(lat2)) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            const distance = R * c; // Distance in kilometers
            return distance;
        },
        deg2rad: function (deg) {
            return deg * (Math.PI / 180);
        },
        getDistanceInKm: function () {
            if (!this.distanceFromBranch) {
                return null;
            }
            return this.parseDistance(this.distanceFromBranch);
        },
        parseDistance: function (distanceStr) {
            if (!distanceStr) {
                return null;
            }
            
            // Parse distance string like "1678.37 km" or "850 m" safely
            const trimmed = String(distanceStr).trim();
            const unitMatch = trimmed.match(/([\d.]+)\s*(km|m)\s*$/i);
            if (unitMatch) {
                let distance = parseFloat(unitMatch[1]);
                const unit = unitMatch[2].toLowerCase();
                if (unit === 'm') {
                    distance = distance / 1000;
                }
                return distance;
            }
            
            // Fallback: best-effort numeric extraction
            const numericStr = trimmed.replace(/[^\d.]/g, '');
            const distance = parseFloat(numericStr);
            return isNaN(distance) ? null : distance;
        },
        getLocation: function () {
            if (!navigator.geolocation) {
                alertService.error(this.$t('message.geolocation_not_supported'));
                return;
            }

            this.loadingLocation = true;
            
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    this.locationUrl = `https://www.google.com/maps?q=${lat},${lng}`;
                    this.loadingLocation = false;
                    alertService.success(this.$t('message.location_added'));
                },
                (error) => {
                    this.loadingLocation = false;
                    console.error('Location error:', error);
                    alertService.error(this.$t('message.location_permission_denied'));
                }
            );
        },
        orderSubmit: function () {
            this.errors = {};
            
            if (!this.paymentMethod) {
                return alertService.error(this.$t('message.payment_method'));
            }

            if (!this.checkoutProps.form.whatsapp_number || this.checkoutProps.form.whatsapp_number.trim() === '') {
                this.errors.whatsapp_number = [this.$t('message.whatsapp_number_required')];
                return alertService.error(this.$t('message.whatsapp_number_required'));
            }

            if (!this.locationUrl || this.locationUrl.trim() === '') {
                this.errors.location_url = [this.$t('message.location_required')];
                return alertService.error(this.$t('message.location_required'));
            }

            if (this.redeemNeedsPin) {
                if (this.redeemPinNotSet) {
                    return alertService.error(this.$t('message.set_redeem_pin_first'));
                }
                if (!/^[0-9]{4}$/.test(String(this.redeemPin || ''))) {
                    return alertService.error(this.$t('message.enter_redeem_pin'));
                }
            }

            // Security: Validate delivery radius if branch has max_delivery_radius set
            const branch = this.branches.find(b => b.id === parseInt(this.$route.params.branchId));
            if (branch && branch.max_delivery_radius && this.distanceFromBranch) {
                const distanceValue = this.parseDistance(this.distanceFromBranch);
                if (distanceValue && distanceValue > parseFloat(branch.max_delivery_radius)) {
                    this.errors.location_url = [this.$t('message.outside_service_radius')];
                    return alertService.error(
                        this.$t('message.outside_service_radius') + 
                        ` (${this.$t('label.max')}: ${branch.max_delivery_radius} km)`
                    );
                }
            }

            this.loading.isActive = true;

            this.applySignedInWhatsapp();
            const code = (this.$refs.countryCodeSelect && this.$refs.countryCodeSelect.value) || this.countryCode;
            const phone = (this.phoneNumber || '').replace(/\D/g, '');
            this.checkoutProps.form.whatsapp_number = this.customerSignedIn
                ? readCustomerSession().whatsapp
                : this.buildWhatsAppNumber(code, phone);
            this.checkoutProps.form.branch_id = parseInt(this.$route.params.branchId);
            this.checkoutProps.form.subtotal = this.subtotal;
            this.checkoutProps.form.delivery_charge = this.pickupCost; // Store pickup cost in delivery_charge field
            
            // IMPORTANT: Do NOT send campaign discount in discount field
            // Backend will calculate and apply campaign discount automatically
            // Frontend discount calculation (campaignDiscountPreview) is only for preview/display
            this.checkoutProps.form.discount = 0; // Let backend handle campaign discounts
            
            // Send original subtotal - backend will apply discount and recalculate total
            this.checkoutProps.form.total = parseFloat(this.subtotal).toFixed(this.setting.site_digit_after_decimal_point);
            // Only allow redemption if campaign is active and not completed
            this.checkoutProps.form.campaign_redeem = !!(this.campaignRedeem && this.campaignStatus && !this.campaignStatus.is_completed);
            this.checkoutProps.form.cashback_redeem = !!(this.cashbackUse && this.cashbackApplied > 0);
            this.checkoutProps.form.redeem_pin = this.redeemNeedsPin ? String(this.redeemPin || '') : '';
            this.checkoutProps.form.items = [];
            
            // Set location URL (now mandatory)
            this.checkoutProps.form.location_url = this.locationUrl;
            
            // Set pickup option type
            // If delivery is free (by distance or threshold), set pickup_option to 'free_delivery'
            if (this.isDeliveryFree) {
                this.checkoutProps.form.pickup_option = 'free_delivery';
            } else {
                this.checkoutProps.form.pickup_option = this.pickupOption;
            }
            
            // Explicitly verify pickup_option is set
            console.log('=== PICKUP OPTION DEBUG ===');
            console.log('Selected pickupOption:', this.pickupOption);
            console.log('Subtotal:', this.subtotal);
            console.log('pickup_option being set to:', this.checkoutProps.form.pickup_option);
            console.log('Form pickup_option value:', this.checkoutProps.form.pickup_option);
            console.log('=== END DEBUG ===');
            
            console.log('Submitting order with data:', {
                branch_id: this.checkoutProps.form.branch_id,
                customer_id: this.checkoutProps.form.customer_id,
                whatsapp_number: this.checkoutProps.form.whatsapp_number,
                location_url: this.checkoutProps.form.location_url,
                subtotal: this.checkoutProps.form.subtotal,
                delivery_charge: this.checkoutProps.form.delivery_charge,
                pickup_option: this.checkoutProps.form.pickup_option,
                total: this.checkoutProps.form.total
            });
            
            // Log full form to verify
            console.log('Full form object being sent:', JSON.stringify(this.checkoutProps.form, null, 2));
            
            _.forEach(this.carts, (item, index) => {
                let item_variations = [];
                if (Object.keys(item.item_variations.variations).length > 0) {
                    _.forEach(item.item_variations.variations, (value, index) => {
                        item_variations.push({
                            "id": value,
                            "item_id": item.item_id,
                            "item_attribute_id": index,
                        });
                    });
                }

                if (Object.keys(item.item_variations.names).length > 0) {
                    let i = 0;
                    _.forEach(item.item_variations.names, (value, index) => {
                        item_variations[i].variation_name = index;
                        item_variations[i].name = value;
                        i++;
                    });
                }

                let item_extras = [];
                if (item.item_extras.extras.length) {
                    _.forEach(item.item_extras.extras, (value) => {
                        item_extras.push({
                            id: value,
                            item_id: item.item_id,
                        });
                    });
                }

                if (item.item_extras.names.length) {
                    let i = 0;
                    _.forEach(item.item_extras.names, (value) => {
                        item_extras[i].name = value;
                        i++;
                    });
                }

                this.checkoutProps.form.items.push({
                    item_id: item.item_id,
                    item_price: item.convert_price,
                    branch_id: this.checkoutProps.form.branch_id,
                    instruction: item.instruction,
                    quantity: item.quantity,
                    discount: item.discount,
                    total_price: item.total,
                    item_variation_total: item.item_variation_total,
                    item_extra_total: item.item_extra_total,
                    item_variations: item_variations,
                    item_extras: item_extras
                });
            });
            this.checkoutProps.form.items = JSON.stringify(this.checkoutProps.form.items);

            // Final verification before sending
            console.log('=== FINAL CHECK BEFORE SENDING ===');
            console.log('pickup_option in form:', this.checkoutProps.form.pickup_option);
            console.log('pickup_option exists?', 'pickup_option' in this.checkoutProps.form);
            console.log('All form keys:', Object.keys(this.checkoutProps.form));
            console.log('=== END FINAL CHECK ===');

            this.$store.dispatch('tableDiningOrder/save', this.checkoutProps.form).then(orderResponse => {
                this.checkoutProps.form.subtotal = 0;
                this.checkoutProps.form.discount = 0;
                this.checkoutProps.form.delivery_charge = 0;
                this.checkoutProps.form.delivery_time = null;
                this.checkoutProps.form.total = 0;
                this.checkoutProps.form.whatsapp_number = "";
                this.checkoutProps.form.items = [];

                this.$store.dispatch('tableCart/resetCart').then(res => {
                    this.loading.isActive = false;
                    this.$store.dispatch('tableCart/paymentMethod', this.paymentMethod).then().catch();
                    router.push({ 
                        name: "online.menu.branch", 
                        params: { branchId: this.$route.params.branchId }, 
                        query: { id: orderResponse.data.data.id } 
                    });
                }).catch();
            }).catch((err) => {
                this.loading.isActive = false;
                console.error('Order submission error:', err.response);
                console.error('Error data:', err.response?.data);
                console.error('Error message:', err.response?.data?.message);
                console.error('Validation errors:', err.response?.data?.errors);
                
                if (err.response && err.response.data) {
                    if (typeof err.response.data.errors === 'object') {
                        this.errors = err.response.data.errors;
                        console.error('Detailed validation errors:', this.errors);
                        _.forEach(err.response.data.errors, (error, field) => {
                            console.error(`Field "${field}" error:`, error);
                            alertService.error(error[0]);
                        });
                    } else if (err.response.data.message) {
                        console.error('Server message:', err.response.data.message);
                        alertService.error(err.response.data.message);
                    } else {
                        alertService.error(this.$t('message.something_went_wrong'));
                    }
                } else {
                    alertService.error(this.$t('message.something_went_wrong'));
                }
            });
        }
    },
    watch: {
        carts: {
            handler(newVal) {
                if (!newVal || newVal.length === 0) {
                    this.$router.push({
                        name: 'online.menu',
                        params: { branchId: this.$route.params.branchId }
                    });
                }
            },
            deep: true,
            immediate: true
        }
    }
}
</script>

