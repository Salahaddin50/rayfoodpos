<template>
    <LoadingComponent :props="loading" />

    <footer class="bg-white border-t border-gray-300">
        <div class="container">
            <div class="flex flex-col md:flex-row items-center justify-between gap-5 py-8">
                <div class="flex flex-col gap-3">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-sm text-gray-700">{{ setting.site_copyright }}</p>
                        <div class="flex items-center gap-4">
                        <div v-if="hasSocialLinks" class="flex items-center gap-4">
                            <a v-if="setting.site_facebook_link" :href="setting.site_facebook_link" target="_blank" rel="noopener noreferrer"
                               class="text-gray-600 hover:text-primary transition-colors">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" />
                                </svg>
                            </a>
                            <a v-if="setting.site_instagram_link" :href="setting.site_instagram_link" target="_blank" rel="noopener noreferrer"
                               class="text-gray-600 hover:text-primary transition-colors">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd" />
                                </svg>
                            </a>
                            <a v-if="setting.site_tiktok_link" :href="setting.site_tiktok_link" target="_blank" rel="noopener noreferrer"
                               class="text-gray-600 hover:text-primary transition-colors">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z" />
                                    </svg>
                                </a>
                            </div>
                            <a v-if="selectedBranch && branchMapLink" :href="branchMapLink" target="_blank" rel="noopener noreferrer"
                               class="text-gray-600 hover:text-primary transition-colors">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                    </div>
                    <p v-if="setting.site_our_message" class="text-sm text-gray-600 max-w-md">{{ setting.site_our_message }}</p>
                    <div class="flex flex-wrap items-center gap-4 gap-y-2">
                        <a href="#" @click.prevent="trackOrder" class="text-sm capitalize text-gray-600 hover:text-primary transition-colors">
                            {{ $t('button.track_order') }}
                        </a>
                        <a href="#" @click.prevent="openCampaignModal" class="text-sm capitalize text-gray-600 hover:text-primary transition-colors">
                            {{ $t('button.join_campaign') }}
                        </a>
                        <a href="#" @click.prevent="openCashbackModal" class="text-sm capitalize text-gray-600 hover:text-primary transition-colors">
                            {{ $t('button.join_cashback') }}
                        </a>
                        <a v-if="!isPwaInstalled" href="#" @click.prevent="installApp" class="text-sm capitalize text-gray-600 hover:text-primary transition-colors">
                            {{ $t('button.install_app') }}
                        </a>
                        <a
                            v-if="isOnlineOrder && showEnableNotifications"
                            href="#"
                            @click.prevent="enableCustomerNotifications"
                            class="text-sm capitalize text-primary font-medium hover:text-primary-dark transition-colors"
                        >
                            {{ notificationsBlocked ? $t('button.notifications_blocked_enable') : $t('button.enable_notifications') }}
                        </a>
                    </div>
                </div>
                <nav v-if="pages.length > 0" class="flex flex-wrap items-center gap-6">
                    <router-link v-for="page in pages" :key="page.id" class="text-sm capitalize text-gray-700 hover:text-primary transition-colors"
                        :to="getPageRoute(page.slug)">
                        {{ page.title }}
                    </router-link>
                </nav>
            </div>
        </div>
    </footer>

    <!-- Sticky prompt: phones often miss the footer link -->
    <div
        v-if="isOnlineOrder && showEnableNotifications && !(notificationsBlocked && blockedHintDismissed)"
        class="fixed bottom-0 inset-x-0 z-[90] px-3 pb-3 safe-area-bottom"
    >
        <div class="w-full max-w-lg mx-auto flex items-stretch gap-2">
            <button
                type="button"
                class="flex-1 flex items-center justify-center gap-2 rounded-xl text-white text-sm font-semibold py-3 px-4 shadow-lg"
                :class="notificationsBlocked ? 'bg-amber-500' : 'bg-primary'"
                @click.prevent="enableCustomerNotifications"
            >
                {{ notificationsBlocked ? $t('button.notifications_blocked_enable') : $t('button.enable_notifications') }}
            </button>
            <button
                v-if="notificationsBlocked"
                type="button"
                class="rounded-xl bg-white text-heading text-lg font-semibold px-4 shadow-lg"
                @click.prevent="dismissBlockedHint"
            >×</button>
        </div>
    </div>

    <!-- How to unblock notifications (browsers cannot re-prompt once blocked) -->
    <div v-if="showBlockedHelp" class="fixed inset-0 z-[210] flex items-end sm:items-center justify-center bg-black/50 p-3" @click.self="showBlockedHelp = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
            <h3 class="text-base font-semibold text-heading mb-3">{{ $t('label.notifications_unblock_title') }}</h3>
            <ol class="list-decimal pl-5 space-y-2 text-sm text-heading">
                <li>{{ $t('message.notifications_unblock_step1') }}</li>
                <li>{{ $t('message.notifications_unblock_step2') }}</li>
                <li>{{ $t('message.notifications_unblock_step3') }}</li>
                <li>{{ $t('message.notifications_unblock_step4') }}</li>
            </ol>
            <button type="button" class="mt-4 w-full rounded-xl bg-primary text-white text-sm font-semibold py-3" @click="showBlockedHelp = false">
                {{ $t('button.got_it') }}
            </button>
        </div>
    </div>

    <!-- Push diagnostics: open /online?pushtest=1 on the phone -->
    <div v-if="pushDebug.visible" class="fixed top-2 inset-x-2 z-[200] max-w-lg mx-auto rounded-xl bg-white shadow-2xl border border-gray-200 p-3 text-xs text-heading">
        <div class="flex items-center justify-between mb-2">
            <strong class="text-sm">Push test</strong>
            <button type="button" class="px-2 text-lg leading-none" @click="pushDebug.visible = false">×</button>
        </div>
        <div v-for="(line, i) in pushDebug.info" :key="'i' + i" class="break-all">{{ line }}</div>
        <div class="flex flex-wrap gap-2 my-2">
            <button type="button" class="rounded-lg bg-primary text-white px-3 py-2" @click="pushDebugRefresh">Refresh</button>
            <button type="button" class="rounded-lg bg-primary text-white px-3 py-2" @click="pushDebugReregister">Re-register</button>
            <button type="button" class="rounded-lg bg-green-600 text-white px-3 py-2" @click="pushDebugLocal">1. Local test</button>
            <button type="button" class="rounded-lg bg-green-600 text-white px-3 py-2" @click="pushDebugServer">2. Server test</button>
        </div>
        <div v-for="(line, i) in pushDebug.log" :key="'l' + i" class="break-all border-t border-gray-100 pt-1 mt-1">{{ line }}</div>
    </div>

    <!-- Track Order Modal -->
    <div ref="trackOrderModal" id="track-order-modal" class="modal ff-modal">
        <div class="modal-dialog max-w-[500px] relative">
            <button class="modal-close fa-regular fa-circle-xmark absolute top-5 right-5"
                @click.prevent="closeTrackModal"></button>
            <div class="modal-body">
                <h3 class="capitalize text-lg font-medium text-center mt-2 mb-4">
                    {{ $t('button.track_order') }}
                </h3>
                <form @submit.prevent="searchOrders" class="space-y-4">
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-gray-700">{{ $t('label.whatsapp_number') }}</label>
                        <div class="flex gap-2">
                            <select v-model="trackForm.prefix" class="w-[100px] text-sm rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                <option value="+994">+994</option>
                            </select>
                            <input 
                                v-model="trackForm.number" 
                                type="text" 
                                placeholder="50xxxxxx" 
                                class="flex-1 text-sm rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                required
                                maxlength="12"
                            />
                        </div>
                    </div>
                    <button type="submit" :disabled="trackLoading.isActive" 
                        class="w-full rounded-3xl text-center font-medium leading-6 py-3 bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        {{ trackLoading.isActive ? $t('button.loading') : $t('button.check') }}
                    </button>
                </form>

                <!-- Orders List -->
                <div v-if="trackOrders.length > 0" class="mt-6 space-y-4 max-h-[360px] overflow-y-auto">
                    <div v-if="activeTrackOrders.length > 0">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">{{ $t('label.current_orders') }}</h4>
                        <div class="space-y-2">
                            <a 
                                v-for="order in activeTrackOrders" 
                                :key="'active-' + order.id"
                                :href="getOrderUrl(order)"
                                @click="closeTrackModal"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block p-3 rounded-lg border border-gray-200 hover:border-primary hover:bg-primary/5 transition-colors"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $t('label.order') }} #{{ order.order_serial_no }}</p>
                                        <p class="text-xs text-gray-500 mt-1">{{ order.order_datetime }}</p>
                                        <p class="text-xs text-primary mt-1">{{ trackStatusLabel(order.status) }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-semibold text-primary">{{ order.total_currency_price }}</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>

                    <div v-if="pastTrackOrders.length > 0">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">{{ $t('label.past_orders') }}</h4>
                        <div class="space-y-2">
                            <a 
                                v-for="order in pastTrackOrders" 
                                :key="'past-' + order.id"
                                :href="getOrderUrl(order)"
                                @click="closeTrackModal"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block p-3 rounded-lg border border-gray-200 hover:border-primary hover:bg-primary/5 transition-colors"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $t('label.order') }} #{{ order.order_serial_no }}</p>
                                        <p class="text-xs text-gray-500 mt-1">{{ order.order_datetime }}</p>
                                        <p class="text-xs text-gray-500 mt-1">{{ trackStatusLabel(order.status) }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-semibold text-primary">{{ order.total_currency_price }}</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- No Orders Found -->
                <div v-if="trackOrders.length === 0 && trackSearched" class="mt-6 text-center py-4">
                    <p class="text-sm text-gray-600">{{ $t('message.no_orders_found') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- PWA Install Modal: promo = mandatory short message + Install only; footer = optional with instructions -->
    <div ref="installAppModal" id="install-app-modal" class="modal ff-modal">
        <div class="modal-dialog max-w-[500px] relative">
            <button
                type="button"
                class="absolute top-4 right-4 z-20 flex items-center justify-center w-9 h-9 rounded-full text-red-500 hover:bg-red-50 transition-colors"
                aria-label="Close"
                @click.prevent="dismissInstallModal"
            >
                <i class="fa-regular fa-circle-xmark text-2xl leading-none"></i>
            </button>
            <div class="modal-body">
                <h3 class="capitalize text-lg font-medium text-center mt-2 mb-4 pr-8">
                    {{ $t('button.install_app') }}
                </h3>

                <!-- Promo banners: mandatory, no extra instructions -->
                <template v-if="installRequiredForPromo">
                    <p class="text-sm text-primary font-medium text-center mb-3">
                        {{ $t('message.pwa_required_for_promo') }}
                    </p>
                    <button
                        type="button"
                        class="w-full mt-6 rounded-3xl text-center font-medium leading-6 py-3 bg-primary text-white hover:bg-primary-dark transition-colors"
                        @click.prevent="installFromPromoModal"
                    >
                        {{ $t('button.install_app') }}
                    </button>
                </template>

                <!-- Footer Install App: keep platform instructions -->
                <template v-else>
                    <p class="text-sm text-gray-700 whitespace-pre-line">
                        {{ installInstructions }}
                    </p>
                    <button
                        type="button"
                        class="w-full mt-6 rounded-3xl text-center font-medium leading-6 py-3 bg-primary text-white hover:bg-primary-dark transition-colors"
                        @click.prevent="installFromPromoModal"
                    >
                        {{ $t('button.install_app') }}
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- Join Campaign Modal -->
    <div ref="campaignModal" id="campaign-modal" class="modal ff-modal">
        <div class="modal-dialog max-w-[400px] relative">
            <button class="modal-close fa-regular fa-circle-xmark absolute top-5 right-5"
                @click.prevent="closeCampaignModal"></button>
            <div class="modal-body">
                <h3 class="capitalize text-lg font-medium text-center mt-2 mb-4">
                    {{ $t('button.join_campaign') }}
                </h3>

                <p v-if="customerSignedIn" class="text-center text-sm text-heading mb-4">
                    {{ $t('message.signed_in_as', { phone: customerWhatsapp }) }}
                </p>

                <!-- Phone Number Form -->
                <div v-if="!customerSignedIn">
                    <form @submit.prevent="checkUserCampaign" class="space-y-4 mb-6">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-gray-700">{{ $t('label.whatsapp_number') }}</label>
                            <div class="flex gap-2">
                                <select v-model="campaignForm.prefix" class="w-[100px] text-sm rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                    <option value="+994">+994</option>
                                </select>
                                <input 
                                    v-model="campaignForm.number" 
                                    type="text" 
                                    placeholder="50xxxxxx" 
                                    class="flex-1 text-sm rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    required
                                    maxlength="12"
                                />
                            </div>
                        </div>
                        <button type="submit" :disabled="campaignLoading.isActive"
                            class="w-full rounded-3xl text-center font-medium leading-6 py-3 bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            {{ campaignLoading.isActive ? $t('button.loading') : $t('button.check') }}
                        </button>
                    </form>
                </div>

                <!-- Redeem PIN (protects spending credits) -->
                <div v-if="hasSearchedCampaign && !customerSignedIn" class="mb-6 p-3 rounded-lg border border-amber-200 bg-amber-50">
                    <p v-if="campaignPinSet" class="text-xs font-medium text-amber-900">🔒 {{ $t('message.redeem_pin_protected') }}</p>
                    <template v-else>
                        <label class="text-sm font-medium text-gray-700 block mb-2">{{ $t('label.redeem_pin') }}</label>
                        <div class="flex gap-2">
                            <input v-model="campaignForm.pin" type="password" inputmode="numeric" maxlength="4" placeholder="••••"
                                class="redeem-pin-input flex-1" />
                            <button type="button" @click="setPromoPin('campaign')" :disabled="campaignLoading.isActive"
                                class="px-3 py-2 rounded-full bg-primary text-white text-xs font-medium disabled:opacity-50">
                                {{ $t('button.set_pin') }}
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-2">{{ $t('message.redeem_pin_hint') }}</p>
                    </template>
                </div>

                <!-- Campaigns List -->
                <div>
                    <h4 class="text-sm font-medium text-gray-700 mb-3">{{ $t('label.available_campaigns') }}</h4>
                    <div v-if="campaigns.length > 0" class="space-y-2 max-h-[300px] overflow-y-auto">
                        <div 
                            v-for="campaign in campaigns" 
                            :key="campaign.id"
                            class="p-3 rounded-lg border border-gray-200 hover:border-primary transition-colors"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <h5 class="text-sm font-semibold text-gray-900 truncate">{{ campaign.name }}</h5>
                                    <p v-if="campaign.description" class="text-xs text-gray-500 truncate">{{ campaign.description }}</p>
                                    <!-- Campaign dates -->
                                    <p class="text-xs text-gray-400 mt-1">
                                        <span v-if="campaign.start_date">{{ formatCampaignDate(campaign.start_date) }}</span>
                                        <span v-if="campaign.start_date && campaign.end_date"> - </span>
                                        <span v-if="campaign.end_date">{{ formatCampaignDate(campaign.end_date) }}</span>
                                        <span v-if="!campaign.start_date && !campaign.end_date">{{ $t('label.ongoing') }}</span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span 
                                        class="text-xs px-2 py-0.5 rounded-full whitespace-nowrap"
                                        :class="campaign.type_name === 'percentage' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700'"
                                    >
                                        {{ campaign.type_name === 'percentage' ? campaign.discount_value + '%' : $t('label.buy_x_get_free', { count: campaign.required_purchases }) }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="toggleCampaignInfo(campaign.id)"
                                        class="text-xs px-2 py-0.5 rounded-full border border-gray-200 text-gray-600 hover:border-primary hover:text-primary transition-colors"
                                    >
                                        {{ expandedCampaignId === campaign.id ? $t('button.hide') : $t('button.info') }}
                                    </button>
                                </div>
                            </div>

                            <!-- Campaign Info -->
                            <div v-if="expandedCampaignId === campaign.id" class="mt-3 text-xs text-gray-600 space-y-1">
                                <div v-if="campaign.description" class="text-gray-700">
                                    <span class="font-medium">{{ $t('label.description') }}:</span>
                                    <span class="break-words">{{ campaign.description }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">{{ $t('label.end_date') }}:</span>
                                    {{ campaign.end_date ? formatCampaignDate(campaign.end_date) : $t('label.ongoing') }}
                                </div>
                                <div v-if="campaign.type_name === 'percentage'">
                                    <span class="font-medium">{{ $t('label.discount') }}:</span>
                                    {{ campaign.discount_value }}%
                                </div>
                                <div v-else>
                                    <div>
                                        <span class="font-medium">{{ $t('label.required_purchases') }}:</span>
                                        {{ campaign.required_purchases }}
                                    </div>
                                    <div v-if="campaign.free_item && campaign.free_item.name">
                                        <span class="font-medium">{{ $t('label.free_item') }}:</span>
                                        {{ campaign.free_item.name }}
                                    </div>
                                    <div v-if="campaign.counts_exact_item && campaign.free_item && campaign.free_item.name" class="text-xs text-blue-600 mt-1">
                                        <i class="lab lab-info-circle"></i>
                                        {{ $t('message.only_matching_item_counts', { item: campaign.free_item.name }) }}
                                    </div>
                                    <div v-else-if="campaign.free_item && campaign.free_item.category_name" class="text-xs text-blue-600 mt-1">
                                        <i class="lab lab-info-circle"></i>
                                        {{ $t('message.only_category_orders_count', { category: campaign.free_item.category_name }) }}
                                    </div>
                                    <div v-else class="text-gray-500 italic">
                                        {{ $t('message.approach_branch') }}
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 flex items-center gap-2">
                                <!-- Show message to search first if not searched yet -->
                                <span 
                                    v-if="!hasSearchedCampaign"
                                    class="text-xs text-gray-400 italic"
                                >
                                    {{ $t('message.enter_phone_to_join') }}
                                </span>

                                <!-- After search: Show joined status or action buttons -->
                                <template v-else>
                                    <!-- User has joined THIS campaign -->
                                    <span 
                                        v-if="userCampaignId && userCampaignId === campaign.id"
                                        class="text-xs px-3 py-1 rounded-full bg-green-100 text-green-700 font-medium"
                                    >
                                        ✓ {{ $t('label.joined') }}
                                    </span>

                                    <!-- For percentage campaigns: show approach branch message if not joined -->
                                    <span 
                                        v-else-if="campaign.type_name === 'percentage'"
                                        class="text-xs text-gray-500 italic"
                                    >
                                        {{ $t('message.approach_branch') }}
                                    </span>

                                    <!-- For item campaigns: show Join button if not joined -->
                                    <button 
                                        v-else-if="campaign.type_name === 'item'"
                                        type="button"
                                        @click="joinCampaign(campaign)"
                                        :disabled="campaignLoading.isActive"
                                        class="text-xs px-3 py-1 rounded-full bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-50"
                                    >
                                        {{ $t('button.join') }}
                                    </button>

                                    <!-- Status button: show for joined campaign (item type only) -->
                                    <button 
                                        v-if="userCampaignId && userCampaignId === campaign.id && campaign.type_name === 'item'"
                                        type="button"
                                        @click="viewCampaignStatus(campaign)"
                                        class="text-xs px-3 py-1 rounded-full border border-primary text-primary hover:bg-primary hover:text-white transition-colors"
                                    >
                                        {{ $t('button.status') }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-4">
                        <p class="text-sm text-gray-600">{{ $t('message.no_campaigns_available') }}</p>
                    </div>
                </div>

                <div v-if="hasSearchedCampaign" class="mt-5 border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-3 py-2 bg-gray-50 border-b border-gray-200">
                        <h5 class="text-xs font-semibold text-gray-800">{{ $t('label.campaign_branch_history') }}</h5>
                        <input
                            v-model="campaignHistorySearch"
                            type="search"
                            :placeholder="$t('button.search')"
                            class="mt-2 w-full text-xs rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                        />
                    </div>
                    <div class="max-h-44 overflow-y-auto">
                        <div v-if="filteredCampaignHistory.length" class="divide-y divide-gray-100">
                            <div v-for="activity in filteredCampaignHistory" :key="'ch-' + activity.id" class="px-3 py-2">
                                <p class="text-xs font-medium text-gray-800 capitalize">{{ campaignActivityTypeLabel(activity.type) }}</p>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    {{ activity.created_at }}
                                    <span v-if="activity.campaign_name"> · {{ activity.campaign_name }}</span>
                                    <span v-if="activity.note"> · {{ activity.note }}</span>
                                </p>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-500 text-center py-3 px-2">{{ campaignHistory.length ? $t('message.no_history_matches') : $t('message.no_campaign_activities') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Campaign Progress Modal (separate overlay) -->
    <div v-if="showProgressModal && campaignProgress" class="fixed inset-0 z-[9999] flex items-center justify-center">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="closeProgressModal"></div>
        <!-- Modal Content -->
        <div class="relative bg-white rounded-lg shadow-xl max-w-[350px] w-full mx-4 p-6">
            <button 
                type="button"
                @click="closeProgressModal"
                class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 text-xl"
            >
                ✕
            </button>
            
            <div class="text-center mb-4">
                <h4 class="text-lg font-semibold text-gray-900">
                    {{ campaignProgress.is_completed ? $t('label.campaign_completed') : $t('label.campaign_progress') }}
                </h4>
                <p class="text-sm text-gray-600 mt-1">{{ campaignProgress.campaign_name }}</p>
                <p class="text-xs text-gray-500 mt-1">
                    {{ $t('label.end_date') }}:
                    {{ campaignProgress.end_date ? formatCampaignDate(campaignProgress.end_date) : $t('label.ongoing') }}
                </p>
            </div>

            <!-- Campaign Completed Message -->
            <div v-if="campaignProgress.is_completed" class="mt-4 text-center">
                <div class="mb-4">
                    <div class="w-20 h-20 mx-auto rounded-full bg-green-100 flex items-center justify-center mb-3">
                        <span class="text-4xl">🎉</span>
                    </div>
                    <p class="text-lg font-semibold text-green-600 mb-2">
                        {{ $t('message.campaign_completed') }}
                    </p>
                    <p class="text-sm text-gray-600">
                        {{ $t('message.campaign_completed_description') }}
                    </p>
                    <p v-if="campaignProgress.free_item" class="text-sm text-gray-700 mt-3 font-medium">
                        {{ $t('message.you_received_free_item', { item: campaignProgress.free_item.name }) }}
                    </p>
                </div>
            </div>

            <!-- For percentage campaigns -->
            <p v-else-if="campaignProgress.type === 'percentage'" class="text-sm text-gray-600 text-center">
                {{ $t('message.approach_branch_for_discount') }}
            </p>

            <!-- Progress Circles (for active item type campaigns) -->
            <div v-else-if="showsCampaignStampProgress(campaignProgress)" class="mt-4">
                <!-- Zero Progress - Encouraging Message -->
                <div v-if="campaignStampFilled(campaignProgress) === 0" class="text-center py-3">
                    <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                        <p class="text-sm font-medium text-blue-900 leading-relaxed">
                            {{ campaignProgress.counts_exact_item
                                ? $t('message.campaign_start_encouragement_item', { campaign: campaignProgress.campaign_name, item: campaignProgress.free_item?.name || '' })
                                : $t('message.campaign_start_encouragement', { campaign: campaignProgress.campaign_name, category: campaignProgress.free_item?.category_name || campaignProgress.free_item_category_name || 'eligible' }) }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="campaignStampTotal(campaignProgress) > 0"
                    class="flex justify-center flex-wrap gap-2 mb-4"
                    role="img"
                    :aria-label="`${campaignStampFilled(campaignProgress)} / ${campaignStampTotal(campaignProgress)}`"
                >
                    <div
                        v-for="n in campaignStampTotal(campaignProgress)"
                        :key="n"
                        class="w-8 h-8 shrink-0 flex-none box-border rounded-full border-2 transition-all"
                        :class="n <= campaignStampFilled(campaignProgress) ? 'bg-primary border-primary' : 'bg-white border-gray-300'"
                    ></div>
                </div>
                <p v-if="campaignProgress.counts_exact_item && campaignProgress.free_item" class="text-center text-xs text-blue-600 mt-2">
                    <i class="lab lab-info-circle"></i>
                    {{ $t('message.only_matching_item_counts', { item: campaignProgress.free_item.name }) }}
                </p>
                <p v-else-if="campaignProgress.free_item && campaignProgress.free_item.category_name" class="text-center text-xs text-blue-600 mt-2">
                    <i class="lab lab-info-circle"></i>
                    {{ $t('message.only_category_orders_count', { category: campaignProgress.free_item.category_name }) }}
                </p>
                <p v-else-if="campaignProgress.free_item_category_name" class="text-center text-xs text-blue-600 mt-2">
                    <i class="lab lab-info-circle"></i>
                    {{ $t('message.only_category_orders_count', { category: campaignProgress.free_item_category_name }) }}
                </p>
                <p v-if="campaignProgress.is_complete && campaignProgress.rewards_available > 0" class="text-center text-sm text-green-600 font-medium mt-2">
                    🎉 {{ $t('message.campaign_reward_ready') }}
                </p>
                <p v-if="campaignProgress.rewards_available > 0" class="text-center text-sm text-green-600 mt-1">
                    {{ $t('label.rewards_available') }}: {{ campaignProgress.rewards_available }}
                </p>
            </div>

            <div class="mt-4 border border-gray-200 rounded-lg overflow-hidden text-left">
                <div class="px-3 py-2 bg-gray-50 border-b border-gray-200">
                    <h5 class="text-xs font-semibold text-gray-800">
                        {{ $t('label.campaign_activities') }}
                    </h5>
                    <input
                        v-model="campaignHistorySearch"
                        type="search"
                        :placeholder="$t('button.search')"
                        class="mt-2 w-full text-xs rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                    />
                </div>
                <div class="max-h-40 overflow-y-auto">
                    <div
                        v-if="filteredCampaignProgressActivities.length"
                        class="divide-y divide-gray-100"
                    >
                        <div
                            v-for="activity in filteredCampaignProgressActivities"
                            :key="activity.id"
                            class="px-3 py-2"
                        >
                            <p class="text-xs font-medium text-gray-800 capitalize">
                                {{ campaignActivityTypeLabel(activity.type) }}
                            </p>
                            <p class="text-[11px] text-gray-500 mt-0.5">
                                {{ activity.created_at }}
                                <span v-if="activity.note"> · {{ activity.note }}</span>
                            </p>
                        </div>
                    </div>
                    <p v-else class="text-xs text-gray-500 text-center py-3 px-2">
                        {{ (campaignProgress.activities || []).length ? $t('message.no_history_matches') : $t('message.no_campaign_activities') }}
                    </p>
                </div>
            </div>

            <p v-if="campaignProgress.has_redeem_pin" class="text-center text-xs font-medium text-amber-700 mt-4">🔒 {{ $t('message.redeem_pin_protected') }}</p>
            <p v-else class="text-center text-xs text-amber-700 mt-4">{{ $t('message.set_redeem_pin_first') }}</p>

            <button
                type="button"
                @click="closeProgressModal"
                class="w-full mt-6 rounded-3xl text-center font-medium leading-6 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors"
            >
                {{ $t('button.close') }}
            </button>
        </div>
    </div>

    <!-- Join Cashback Modal -->
    <div ref="cashbackModal" id="cashback-modal" class="modal ff-modal">
        <div class="modal-dialog max-w-[400px] relative">
            <button class="modal-close fa-regular fa-circle-xmark absolute top-5 right-5"
                @click.prevent="closeCashbackModal"></button>
            <div class="modal-body">
                <h3 class="capitalize text-lg font-medium text-center mt-2 mb-4">
                    {{ $t('button.join_cashback') }}
                </h3>

                <p v-if="customerSignedIn" class="text-center text-sm text-heading mb-4">
                    {{ $t('message.signed_in_as', { phone: customerWhatsapp }) }}
                </p>

                <div v-if="!customerSignedIn">
                    <form @submit.prevent="checkUserCashback" class="space-y-4 mb-6">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-gray-700">{{ $t('label.whatsapp_number') }}</label>
                            <div class="flex gap-2">
                                <select v-model="cashbackForm.prefix" class="w-[100px] text-sm rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                    <option value="+994">+994</option>
                                </select>
                                <input
                                    v-model="cashbackForm.number"
                                    type="text"
                                    placeholder="50xxxxxx"
                                    class="flex-1 text-sm rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    required
                                    maxlength="12"
                                />
                            </div>
                        </div>
                        <button type="submit" :disabled="cashbackLoading.isActive"
                            class="w-full rounded-3xl text-center font-medium leading-6 py-3 bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            {{ cashbackLoading.isActive ? $t('button.loading') : $t('button.check') }}
                        </button>
                    </form>
                </div>

                <!-- Redeem PIN (protects spending credits) -->
                <div v-if="hasSearchedCashback && !customerSignedIn" class="mb-6 p-3 rounded-lg border border-amber-200 bg-amber-50">
                    <p v-if="cashbackPinSet" class="text-xs font-medium text-amber-900">🔒 {{ $t('message.redeem_pin_protected') }}</p>
                    <template v-else>
                        <label class="text-sm font-medium text-gray-700 block mb-2">{{ $t('label.redeem_pin') }}</label>
                        <div class="flex gap-2">
                            <input v-model="cashbackForm.pin" type="password" inputmode="numeric" maxlength="4" placeholder="••••"
                                class="redeem-pin-input flex-1" />
                            <button type="button" @click="setPromoPin('cashback')" :disabled="cashbackLoading.isActive"
                                class="px-3 py-2 rounded-full bg-primary text-white text-xs font-medium disabled:opacity-50">
                                {{ $t('button.set_pin') }}
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-2">{{ $t('message.redeem_pin_hint') }}</p>
                    </template>
                </div>

                <div>
                    <h4 class="text-sm font-medium text-gray-700 mb-3">{{ $t('label.available_cashbacks') }}</h4>
                    <div v-if="cashbacks.length > 0" class="space-y-2 max-h-[300px] overflow-y-auto">
                        <div
                            v-for="cashback in cashbacks"
                            :key="cashback.id"
                            class="p-3 rounded-lg border border-gray-200 hover:border-primary transition-colors"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <h5 class="text-sm font-semibold text-gray-900 truncate">{{ cashback.name }}</h5>
                                    <p v-if="cashback.description" class="text-xs text-gray-500 truncate">{{ cashback.description }}</p>
                                    <p class="text-xs text-gray-400 mt-1">
                                        <span v-if="cashback.start_date">{{ formatCampaignDate(cashback.start_date) }}</span>
                                        <span v-if="cashback.start_date && cashback.end_date"> - </span>
                                        <span v-if="cashback.end_date">{{ formatCampaignDate(cashback.end_date) }}</span>
                                        <span v-if="!cashback.start_date && !cashback.end_date">{{ $t('label.ongoing') }}</span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs px-2 py-0.5 rounded-full whitespace-nowrap bg-emerald-100 text-emerald-700">
                                        {{ cashback.cashback_percent }}%
                                    </span>
                                    <button
                                        type="button"
                                        @click="toggleCashbackInfo(cashback.id)"
                                        class="text-xs px-2 py-0.5 rounded-full border border-gray-200 text-gray-600 hover:border-primary hover:text-primary transition-colors"
                                    >
                                        {{ expandedCashbackId === cashback.id ? $t('button.hide') : $t('button.info') }}
                                    </button>
                                </div>
                            </div>

                            <div v-if="expandedCashbackId === cashback.id" class="mt-3 text-xs text-gray-600 space-y-1">
                                <div v-if="cashback.description" class="text-gray-700">
                                    <span class="font-medium">{{ $t('label.description') }}:</span>
                                    <span class="break-words">{{ cashback.description }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">{{ $t('label.cashback_percent') }}:</span>
                                    {{ cashback.cashback_percent }}%
                                </div>
                                <div>
                                    <span class="font-medium">{{ $t('label.end_date') }}:</span>
                                    {{ cashback.end_date ? formatCampaignDate(cashback.end_date) : $t('label.ongoing') }}
                                </div>
                                <p class="text-gray-500 italic">
                                    {{ $t('message.cashback_philosophy') }}
                                </p>
                            </div>

                            <div class="mt-2 flex items-center gap-2">
                                <span
                                    v-if="!hasSearchedCashback"
                                    class="text-xs text-gray-400 italic"
                                >
                                    {{ $t('message.enter_phone_to_join') }}
                                </span>

                                <template v-else>
                                    <span
                                        v-if="userCashbackId && userCashbackId === cashback.id"
                                        class="text-xs px-3 py-1 rounded-full bg-green-100 text-green-700 font-medium"
                                    >
                                        ✓ {{ $t('label.joined') }}
                                    </span>

                                    <button
                                        v-else
                                        type="button"
                                        @click="joinCashback(cashback)"
                                        :disabled="cashbackLoading.isActive"
                                        class="text-xs px-3 py-1 rounded-full bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-50"
                                    >
                                        {{ $t('button.join') }}
                                    </button>

                                    <button
                                        v-if="userCashbackId && userCashbackId === cashback.id"
                                        type="button"
                                        @click="viewCashbackStatus(cashback)"
                                        class="text-xs px-3 py-1 rounded-full border border-primary text-primary hover:bg-primary hover:text-white transition-colors"
                                    >
                                        {{ $t('button.status') }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-4">
                        <p class="text-sm text-gray-600">{{ $t('message.no_cashbacks_available') }}</p>
                    </div>
                </div>

                <div v-if="hasSearchedCashback" class="mt-5 border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-3 py-2 bg-gray-50 border-b border-gray-200">
                        <h5 class="text-xs font-semibold text-gray-800">{{ $t('label.cashback_branch_history') }}</h5>
                        <input
                            v-model="cashbackHistorySearch"
                            type="search"
                            :placeholder="$t('button.search')"
                            class="mt-2 w-full text-xs rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                        />
                    </div>
                    <div class="max-h-44 overflow-y-auto">
                        <div v-if="filteredCashbackHistory.length" class="divide-y divide-gray-100">
                            <div v-for="activity in filteredCashbackHistory" :key="'bh-' + activity.id" class="px-3 py-2 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-gray-800 capitalize">{{ cashbackActivityTypeLabel(activity.type) }}</p>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        {{ activity.created_at }}
                                        <span v-if="activity.cashback_name"> · {{ activity.cashback_name }}</span>
                                        <span v-if="activity.note"> · {{ activity.note }}</span>
                                    </p>
                                </div>
                                <p class="text-xs font-semibold flex-shrink-0" :class="activity.amount > 0 ? 'text-green-600' : (activity.amount < 0 ? 'text-red-600' : 'text-gray-600')">
                                    {{ formatCashbackActivityAmount(activity.amount) }}
                                </p>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-500 text-center py-3 px-2">{{ cashbackHistory.length ? $t('message.no_history_matches') : $t('message.no_cashback_activities') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cashback Status Modal -->
    <div v-if="showCashbackProgressModal && cashbackProgress" class="fixed inset-0 z-[9999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50" @click="closeCashbackProgressModal"></div>
        <div class="relative bg-white rounded-lg shadow-xl max-w-[380px] w-full mx-4 p-6">
            <button
                type="button"
                @click="closeCashbackProgressModal"
                class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 text-xl"
            >
                ✕
            </button>

            <div class="text-center mb-4">
                <h4 class="text-lg font-semibold text-gray-900">
                    {{ $t('label.cashback_status') }}
                </h4>
                <p class="text-sm text-gray-600 mt-1">{{ cashbackProgress.cashback_name }}</p>
                <p class="text-xs text-gray-500 mt-1">
                    {{ $t('label.end_date') }}:
                    {{ cashbackProgress.end_date ? formatCampaignDate(cashbackProgress.end_date) : $t('label.ongoing') }}
                </p>
            </div>

            <div class="mt-4 space-y-3">
                <div class="bg-emerald-50 rounded-lg p-4 border border-emerald-200 text-center">
                    <p class="text-sm font-medium text-emerald-900">
                        {{ cashbackProgress.cashback_percent }}% {{ $t('label.cashback_percent') }}
                    </p>
                    <p class="text-lg font-semibold text-emerald-700 mt-2">
                        {{ $t('label.cashback_balance') }}: {{ formatCashbackBalance(cashbackProgress.balance) }}
                    </p>
                    <p class="text-xs text-emerald-700 mt-2">
                        {{ $t('message.cashback_philosophy') }}
                    </p>
                    <p class="text-xs text-emerald-800 mt-2">
                        {{ $t('message.cashback_min_redeem_status', { amount: formatCashbackBalance(cashbackProgress.min_redeem_amount) }) }}
                    </p>
                    <p class="text-xs text-emerald-800 mt-1">
                        {{ $t('message.cashback_claim_any_branch') }}
                    </p>
                </div>
                <p v-if="cashbackProgress.cashback_joined_at" class="text-xs text-gray-500 text-center">
                    {{ $t('label.joined_at') }}: {{ cashbackProgress.cashback_joined_at }}
                </p>

                <div class="border border-gray-200 rounded-lg overflow-hidden text-left">
                    <div class="px-3 py-2 bg-gray-50 border-b border-gray-200">
                        <h5 class="text-xs font-semibold text-gray-800">
                            {{ $t('label.cashback_activities') }}
                        </h5>
                        <input
                            v-model="cashbackHistorySearch"
                            type="search"
                            :placeholder="$t('button.search')"
                            class="mt-2 w-full text-xs rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                        />
                    </div>
                    <div class="max-h-44 overflow-y-auto">
                        <div
                            v-if="filteredCashbackProgressActivities.length"
                            class="divide-y divide-gray-100"
                        >
                            <div
                                v-for="activity in filteredCashbackProgressActivities"
                                :key="activity.id"
                                class="px-3 py-2 flex items-start justify-between gap-2"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-gray-800 capitalize">
                                        {{ cashbackActivityTypeLabel(activity.type) }}
                                    </p>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        {{ activity.created_at }}
                                        <span v-if="activity.note"> · {{ activity.note }}</span>
                                    </p>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <p
                                        class="text-xs font-semibold"
                                        :class="activity.amount > 0 ? 'text-green-600' : (activity.amount < 0 ? 'text-red-600' : 'text-gray-600')"
                                    >
                                        {{ formatCashbackActivityAmount(activity.amount) }}
                                    </p>
                                    <p class="text-[11px] text-gray-500">
                                        {{ formatCashbackBalance(activity.balance_after) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-500 text-center py-3 px-2">
                            {{ (cashbackProgress.activities || []).length ? $t('message.no_history_matches') : $t('message.no_cashback_activities') }}
                        </p>
                    </div>
                </div>
            </div>

            <p v-if="cashbackProgress.has_redeem_pin" class="text-center text-xs font-medium text-amber-700 mt-4">🔒 {{ $t('message.redeem_pin_protected') }}</p>
            <p v-else class="text-center text-xs text-amber-700 mt-4">{{ $t('message.set_redeem_pin_first') }}</p>

            <button
                type="button"
                @click="closeCashbackProgressModal"
                class="w-full mt-6 rounded-3xl text-center font-medium leading-6 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors"
            >
                {{ $t('button.close') }}
            </button>
        </div>
    </div>
</template>


<script>
import axios from "axios";
import { initializeApp, getApps } from "firebase/app";
import { getMessaging, getToken, isSupported, onMessage } from "firebase/messaging";
import statusEnum from "../../../enums/modules/statusEnum";
import orderStatusEnum from "../../../enums/modules/orderStatusEnum";
import menuSectionEnum from "../../../enums/modules/menuSectionEnum";
import LoadingComponent from "../../frontend/components/LoadingComponent";
import { readCustomerSession, splitWhatsapp } from "../../../services/customerSession";

export default {
    name: "TableFooterComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            deferredPrompt: null,
            showInstallButton: false,
            installRequiredForPromo: false,
            pendingPromoAction: null,
            pwaInstalledFlag: false,
            customerPushRegistering: false,
            customerPushRegistered: false,
            showEnableNotifications: false,
            customerPushLastError: '',
            notificationsBlocked: false,
            blockedHintDismissed: false,
            showBlockedHelp: false,
            pushDebug: {
                visible: false,
                info: [],
                log: [],
            },
            trackForm: {
                prefix: '+994',
                number: ''
            },
            trackOrders: [],
            trackLoading: {
                isActive: false,
            },
            trackSearched: false,
            // Campaign data
            campaigns: [],
            campaignForm: {
                prefix: '+994',
                number: '',
                pin: ''
            },
            campaignPinSet: false,
            campaignLoading: {
                isActive: false,
            },
            campaignProgress: null,
            showProgressModal: false, // Controls progress modal visibility
            userCampaignId: null, // Campaign the user has joined
            hasSearchedCampaign: false, // Whether user has clicked Search
            expandedCampaignId: null, // Campaign card info toggle
            campaignHistory: [],
            campaignHistorySearch: '',
            customerSignedIn: false,
            customerWhatsapp: '',
            // Cashback data
            cashbacks: [],
            cashbackForm: {
                prefix: '+994',
                number: '',
                pin: ''
            },
            cashbackPinSet: false,
            cashbackLoading: {
                isActive: false,
            },
            cashbackProgress: null,
            showCashbackProgressModal: false,
            userCashbackId: null,
            hasSearchedCashback: false,
            expandedCashbackId: null,
            cashbackHistory: [],
            cashbackHistorySearch: '',
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        pages: function () {
            return this.$store.getters['frontendPage/lists'];
        },
        installInstructions: function () {
            return this.getInstallInstructions();
        },
        isOnlineOrder: function () {
            return this.$route.name && this.$route.name.startsWith('online.');
        },
        activeTrackOrders: function () {
            const finished = [
                orderStatusEnum.DELIVERED,
                orderStatusEnum.CANCELED,
                orderStatusEnum.REJECTED,
                orderStatusEnum.RETURNED,
            ];
            return this.trackOrders.filter((order) => !finished.includes(Number(order.status)));
        },
        pastTrackOrders: function () {
            const finished = [
                orderStatusEnum.DELIVERED,
                orderStatusEnum.CANCELED,
                orderStatusEnum.REJECTED,
                orderStatusEnum.RETURNED,
            ];
            return this.trackOrders.filter((order) => finished.includes(Number(order.status)));
        },
        hasSocialLinks: function () {
            return this.setting.site_facebook_link || this.setting.site_instagram_link || this.setting.site_tiktok_link;
        },
        filteredCampaignHistory: function () {
            return this.filterHistory(this.campaignHistory, this.campaignHistorySearch);
        },
        filteredCashbackHistory: function () {
            return this.filterHistory(this.cashbackHistory, this.cashbackHistorySearch);
        },
        filteredCampaignProgressActivities: function () {
            return this.filterHistory(this.campaignProgress?.activities || [], this.campaignHistorySearch);
        },
        filteredCashbackProgressActivities: function () {
            return this.filterHistory(this.cashbackProgress?.activities || [], this.cashbackHistorySearch);
        },
        isStandalone: function () {
            // Running inside the installed PWA window (any app display mode)?
            return ['standalone', 'fullscreen', 'minimal-ui', 'window-controls-overlay']
                       .some((mode) => window.matchMedia(`(display-mode: ${mode})`).matches)
                   || window.navigator.standalone === true
                   || document.referrer.includes('android-app://');
        },
        isPwaInstalled: function () {
            // Installed PWA, even if this page is still a normal browser tab:
            // - the appinstalled event remembered the install (set in mounted/app.js), or
            // - getInstalledRelatedApps() confirmed it (checked on banner click).
            return this.isStandalone
                || this.pwaInstalledFlag
                || (function () {
                    try { return localStorage.getItem('pwa-app-installed') === '1'; } catch (e) { return false; }
                })();
        },
        onlineBranchId: function () {
            return this.$store.getters['tableCart/onlineBranchId'];
        },
        tableBranchId: function () {
            const table = this.$store.getters['tableCart/table'];
            return table && table.branch_id ? Number(table.branch_id) : null;
        },
        branches: function () {
            return this.$store.getters['frontendBranch/lists'];
        },
        selectedBranch: function () {
            if (!this.onlineBranchId || !this.branches || this.branches.length === 0) {
                return null;
            }
            return this.branches.find(branch => branch.id === this.onlineBranchId) || null;
        },
        branchMapLink: function () {
            if (!this.selectedBranch) {
                return null;
            }
            const branch = this.selectedBranch;
            
            // If latitude and longitude are available, use them for more accurate location
            if (branch.latitude && branch.longitude) {
                return `https://www.google.com/maps?q=${branch.latitude},${branch.longitude}`;
            }
            
            // Otherwise, use the address
            if (branch.address) {
                return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(branch.address)}`;
            }
            
            return null;
        }
    },
    methods: {
        getDeferredPrompt: function () {
            // Prefer local, fallback to global (captured early during app boot).
            return this.deferredPrompt || window.__deferredPwaPrompt || null;
        },
        isIOSDevice: function () {
            // iOS Safari does not support the native beforeinstallprompt flow.
            // (Chrome on iOS is also Safari under the hood.)
            return /iphone|ipad|ipod/i.test(window.navigator.userAgent || '');
        },
        isAndroidDevice: function () {
            return /android/i.test(window.navigator.userAgent || '');
        },
        goToPlayStore: function () {
            window.location.href = 'https://play.google.com/store/apps/details?id=az.rayyanscorner.app';
        },
        getInstallInstructions: function () {
            if (this.isIOSDevice()) {
                return this.$t('message.pwa_install_ios');
            }
            if (this.isAndroidDevice()) {
                return this.$t('message.pwa_install_android');
            }
            return this.$t('message.pwa_install_instructions');
        },
        openInstallModal: function (requiredForPromo = false) {
            this.installRequiredForPromo = !!requiredForPromo;
            const modalTarget = this.$refs.installAppModal;
            if (modalTarget) {
                modalTarget.classList.add("active");
                document.body.style.overflowY = "hidden";
            }
        },
        closeInstallModal: function () {
            const modalTarget = this.$refs.installAppModal;
            if (modalTarget) {
                modalTarget.classList.remove("active");
                document.body.style.overflowY = "";
            }
            this.installRequiredForPromo = false;
        },
        /** X button: close without installing; clear any pending cashback/campaign join. */
        dismissInstallModal: function () {
            this.pendingPromoAction = null;
            this.closeInstallModal();
        },
        openPromoAction: function (action) {
            if (action === 'campaign') {
                this.openCampaignModal();
            } else if (action === 'cashback') {
                this.openCashbackModal();
            }
        },
        rememberWhatsapp: function (phone) {
            if (!phone) return;
            try { localStorage.setItem('online-whatsapp', String(phone)); } catch (e) { /* ignore */ }
            // Refresh token metadata with phone when possible.
            this.customerPushRegistered = false;
            this.$nextTick(() => this.registerCustomerPushIfReady());
        },
        isCustomerPushConfigured: function () {
            const s = this.setting || {};
            return !!(
                s.notification_fcm_api_key &&
                s.notification_fcm_auth_domain &&
                s.notification_fcm_project_id &&
                s.notification_fcm_storage_bucket &&
                s.notification_fcm_messaging_sender_id &&
                s.notification_fcm_app_id &&
                s.notification_fcm_public_vapid_key
            );
        },
        refreshEnableNotificationsVisibility: function () {
            // Customer PWA (and mobile/browser on /online): do not hide behind
            // installed-detection — that detection is unreliable and was
            // preventing PWA devices from ever registering.
            if (!this.isOnlineOrder) {
                this.showEnableNotifications = false;
                return;
            }
            if (!('Notification' in window)) {
                this.showEnableNotifications = false;
                return;
            }
            this.notificationsBlocked = Notification.permission === 'denied';
            if (this.notificationsBlocked) {
                this.showEnableNotifications = true;
                return;
            }
            this.showEnableNotifications = !this.customerPushRegistered || Notification.permission !== 'granted';
        },
        dismissBlockedHint: function () {
            this.blockedHintDismissed = true;
            try { localStorage.setItem('push-blocked-hint-dismissed', '1'); } catch (e) { /* ignore */ }
        },
        requestNotificationPermissionNow: function () {
            // Chrome only shows the prompt while the tap is still "fresh", so this
            // must run before any other await in the click handler.
            if (typeof Notification === 'undefined') return Promise.resolve('unsupported');
            if (Notification.permission !== 'default') return Promise.resolve(Notification.permission);
            try {
                return Promise.resolve(Notification.requestPermission()).catch(() => Notification.permission);
            } catch (e) {
                return Promise.resolve(Notification.permission);
            }
        },
        enableCustomerNotifications: async function () {
            // Must be called from a user tap so browsers allow the permission prompt.
            if (this.isIOSDevice() && !this.isStandalone) {
                alert(this.$t('message.notifications_open_installed_app') || 'Open the app from your home screen, then tap Enable notifications.');
                return;
            }
            if (typeof Notification !== 'undefined' && Notification.permission === 'denied') {
                this.showBlockedHelp = true;
                return;
            }
            await this.requestNotificationPermissionNow();
            const ok = await this.registerCustomerPushIfReady(true);
            if (ok) {
                alert(this.$t('message.notifications_enabled') || 'Notifications enabled. You can receive offers now.');
            } else if (typeof Notification !== 'undefined' && Notification.permission === 'denied') {
                this.refreshEnableNotificationsVisibility();
                this.showBlockedHelp = true;
            } else {
                alert(this.$t('message.notifications_enable_failed') || 'Could not enable notifications. Open the installed app and try again.');
            }
        },
        attachCustomerPushForegroundHandler: function (messaging) {
            // CRITICAL: when the PWA is open in the foreground, FCM delivers
            // to the page (onMessage), NOT to the service worker. Without
            // this handler the message arrives silently — no banner, no sound.
            if (this._customerOnMessageRegistered) return;
            this._customerOnMessageRegistered = true;
            try {
                onMessage(messaging, async (payload) => {
                    const topicName = payload.data?.topicName || payload.data?.topicname || '';
                    const targetUrl = payload.data?.url || '/online';
                    // Customer PWA shows promo pushes only. Admin new-order alerts stay in the admin panel.
                    if (topicName === 'new-order-found' || topicName === 'order-polling' || String(targetUrl).indexOf('/admin') === 0) {
                        return;
                    }
                    const title = payload.notification?.title || payload.data?.title || 'Notification';
                    const body = payload.notification?.body || payload.data?.body || '';
                    const options = {
                        body,
                        icon: '/images/default/firebase-logo.png',
                        badge: '/images/default/firebase-logo.png',
                        silent: false,
                        vibrate: [200, 100, 200],
                        renotify: true,
                        requireInteraction: true,
                        tag: 'customer-push-' + Date.now(),
                        data: { url: targetUrl },
                    };
                    try {
                        const reg = await this.getCustomerPushServiceWorker();
                        await reg.showNotification(title, options);
                    } catch (e) {
                        try { new Notification(title, options); } catch (err) { /* ignore */ }
                    }
                    try { navigator.vibrate && navigator.vibrate([200, 100, 200]); } catch (e) { /* ignore */ }
                    try {
                        const audio = new Audio('/audio/notification.mp3');
                        audio.play().catch(() => {});
                    } catch (e) { /* ignore */ }
                });
            } catch (e) {
                this._customerOnMessageRegistered = false;
            }
        },
        ensureCustomerPushSettings: async function () {
            if (this.isCustomerPushConfigured()) return true;
            try {
                await this.$store.dispatch('frontendSetting/lists');
            } catch (e) { /* ignore */ }
            return this.isCustomerPushConfigured();
        },
        getCustomerPushServiceWorker: async function () {
            // Use the controlling PWA SW (/sw.js). A separate FCM-only SW often fails on phones (esp. iOS).
            let registration = await navigator.serviceWorker.getRegistration('/');
            if (!registration) {
                registration = await navigator.serviceWorker.register('/sw.js');
            }
            if (!registration.active) {
                await new Promise((resolve) => {
                    const sw = registration.installing || registration.waiting;
                    if (!sw) return resolve();
                    const done = () => resolve();
                    sw.addEventListener('statechange', () => {
                        if (sw.state === 'activated' || sw.state === 'redundant') done();
                    });
                    setTimeout(done, 10000);
                });
            }
            return navigator.serviceWorker.ready;
        },
        registerCustomerPushIfReady: async function (forcePermission = false) {
            if (!this.isOnlineOrder) return false;
            if (this.customerPushRegistering) return false;
            // iOS only allows web push inside the installed home-screen app.
            if (this.isIOSDevice() && !this.isStandalone && forcePermission) {
                this.refreshEnableNotificationsVisibility();
                return false;
            }
            if (this.customerPushRegistered && !forcePermission && typeof Notification !== 'undefined' && Notification.permission === 'granted') {
                this.refreshEnableNotificationsVisibility();
                return true;
            }
            if (!('Notification' in window) || !('serviceWorker' in navigator)) {
                this.customerPushLastError = 'This browser has no notification / service worker support';
                return false;
            }

            const configured = await this.ensureCustomerPushSettings();
            if (!configured) {
                console.warn('Customer push: Firebase settings missing from frontend setting');
                this.customerPushLastError = 'Firebase settings missing in admin Notification settings';
                this.refreshEnableNotificationsVisibility();
                return false;
            }

            try {
                const supported = await isSupported();
                if (!supported) {
                    this.customerPushLastError = 'Firebase messaging not supported in this browser';
                    this.refreshEnableNotificationsVisibility();
                    return false;
                }
            } catch (e) {
                this.customerPushLastError = 'Firebase support check failed: ' + (e?.message || e);
                return false;
            }

            if (Notification.permission === 'denied') {
                this.customerPushLastError = 'Notifications are BLOCKED for this site in Chrome settings';
                this.refreshEnableNotificationsVisibility();
                return false;
            }

            // Auto path: only continue if already granted, unless user tapped Enable.
            if (!forcePermission && Notification.permission !== 'granted') {
                this.refreshEnableNotificationsVisibility();
                return false;
            }

            this.customerPushRegistering = true;
            try {
                if (Notification.permission !== 'granted') {
                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') {
                        this.customerPushLastError = 'Permission not granted (' + permission + '). Chrome did not show or you dismissed the Allow prompt.';
                        this.refreshEnableNotificationsVisibility();
                        return false;
                    }
                }

                const s = this.setting;
                const senderIdFromAppId = String(s.notification_fcm_app_id || '').split(':')[1] || '';
                const firebaseConfig = {
                    apiKey: s.notification_fcm_api_key,
                    authDomain: s.notification_fcm_auth_domain,
                    projectId: s.notification_fcm_project_id,
                    storageBucket: s.notification_fcm_storage_bucket,
                    messagingSenderId: senderIdFromAppId || s.notification_fcm_messaging_sender_id,
                    appId: s.notification_fcm_app_id,
                    measurementId: s.notification_fcm_measurement_id || undefined,
                };

                if (!getApps().length) {
                    initializeApp(firebaseConfig);
                }

                const messaging = getMessaging();
                this.attachCustomerPushForegroundHandler(messaging);
                const vapidKey = String(s.notification_fcm_public_vapid_key || '').replace(/\s+/g, '').trim();
                if (!vapidKey || vapidKey.length < 50) {
                    console.warn('Customer push: VAPID key missing or too short');
                    this.customerPushLastError = 'VAPID key missing or too short in admin Notification settings';
                    this.refreshEnableNotificationsVisibility();
                    return false;
                }

                const registration = await this.getCustomerPushServiceWorker();
                const token = await getToken(messaging, {
                    vapidKey,
                    serviceWorkerRegistration: registration,
                });
                if (!token) {
                    this.customerPushLastError = 'Firebase returned no token';
                    this.refreshEnableNotificationsVisibility();
                    return false;
                }

                let whatsapp = null;
                try {
                    whatsapp = readCustomerSession()?.whatsapp || localStorage.getItem('online-whatsapp') || null;
                } catch (e) { /* ignore */ }

                await axios.post('frontend/customer-device-token', {
                    token,
                    branch_id: this.promoBranchId() || this.onlineBranchId || null,
                    whatsapp,
                    platform: this.isIOSDevice() ? 'ios-pwa' : (this.isAndroidDevice() ? 'android-pwa' : 'web-pwa'),
                });

                this.customerPushRegistered = true;
                console.log('Customer PWA token saved:', token.substring(0, 20) + '...');
                try { localStorage.setItem('customer-push-token', token); } catch (e) { /* ignore */ }
                this.refreshEnableNotificationsVisibility();
                return true;
            } catch (err) {
                console.warn('Customer push registration failed:', err?.message || err);
                this.customerPushLastError = 'Registration error: ' + (err?.response?.data?.message || err?.message || err);
                this.refreshEnableNotificationsVisibility();
                return false;
            } finally {
                this.customerPushRegistering = false;
            }
        },
        pushDebugLog: function (line) {
            this.pushDebug.log.unshift(new Date().toLocaleTimeString() + ' ' + line);
        },
        pushDebugRefresh: async function () {
            const info = [];
            info.push('Permission: ' + (typeof Notification !== 'undefined' ? Notification.permission : 'not supported'));
            info.push('Installed app (standalone): ' + (this.isStandalone ? 'yes' : 'no'));
            info.push('Page controlled by: ' + (navigator.serviceWorker?.controller?.scriptURL || 'none'));
            try {
                const regs = await navigator.serviceWorker.getRegistrations();
                regs.forEach((r) => info.push('SW: ' + (r.active?.scriptURL || '(not active)') + ' scope ' + r.scope));
                const reg = await navigator.serviceWorker.getRegistration('/');
                const sub = reg ? await reg.pushManager.getSubscription() : null;
                info.push('Push subscription on /sw.js: ' + (sub ? 'yes' : 'NO'));
            } catch (e) {
                info.push('SW check failed: ' + (e?.message || e));
            }
            let token = '';
            try { token = localStorage.getItem('customer-push-token') || ''; } catch (e) { /* ignore */ }
            info.push('Saved token: ' + (token.length > 30 ? token.substring(0, 20) + '...' : 'none - tap Re-register'));
            this.pushDebug.info = info;
        },
        pushDebugReregister: async function () {
            const permission = await this.requestNotificationPermissionNow();
            this.pushDebugLog('Permission after prompt: ' + permission);
            this.customerPushLastError = '';
            this.customerPushRegistered = false;
            const ok = await this.registerCustomerPushIfReady(true);
            this.pushDebugLog(ok ? 'Registered: token saved on server.' : 'Register FAILED: ' + (this.customerPushLastError || 'unknown reason'));
            await this.pushDebugRefresh();
        },
        pushDebugLocal: async function () {
            try {
                const reg = await this.getCustomerPushServiceWorker();
                await reg.showNotification('Local test', {
                    body: 'Shown by the phone itself, without Firebase.',
                    icon: '/images/default/firebase-logo.png',
                    badge: '/images/default/firebase-logo.png',
                    silent: false,
                    vibrate: [200, 100, 200],
                    tag: 'local-test-' + Date.now(),
                    data: { url: '/online' },
                });
                this.pushDebugLog('Local test sent to the system. Did a notification appear?');
            } catch (e) {
                this.pushDebugLog('Local test FAILED: ' + (e?.message || e));
            }
        },
        pushDebugServer: async function () {
            let token = '';
            try { token = localStorage.getItem('customer-push-token') || ''; } catch (e) { /* ignore */ }
            if (token.length < 30) {
                this.pushDebugLog('No full token saved yet. Tap Re-register first.');
                return;
            }
            this.pushDebugLog('Asking server to push to this device... lock the phone or go to home screen now.');
            try {
                const res = await axios.post('frontend/customer-device-token/test', { token });
                this.pushDebugLog('Server: ' + (res.data?.message || 'ok'));
            } catch (e) {
                this.pushDebugLog('Server FAILED: ' + (e?.response?.data?.message || e?.message || e));
            }
        },
        markPwaInstalled: function () {
            this.pwaInstalledFlag = true;
            try { localStorage.setItem('pwa-app-installed', '1'); } catch (e) { /* ignore */ }
            this.refreshEnableNotificationsVisibility();
            this.$nextTick(() => this.registerCustomerPushIfReady(false));
        },
        detectInstalledPwa: async function () {
            if (this.isStandalone) {
                this.markPwaInstalled();
                return true;
            }
            if (this.pwaInstalledFlag) {
                return true;
            }
            try {
                if (localStorage.getItem('pwa-app-installed') === '1') {
                    this.pwaInstalledFlag = true;
                    return true;
                }
            } catch (e) { /* ignore */ }

            // Chrome/Edge: confirm THIS PWA is already installed (even from a browser tab).
            if (typeof navigator.getInstalledRelatedApps === 'function') {
                try {
                    const apps = await navigator.getInstalledRelatedApps();
                    if (apps && apps.length > 0) {
                        this.markPwaInstalled();
                        return true;
                    }
                } catch (e) { /* ignore */ }
            }
            return false;
        },
        /**
         * Banner tap: if app already installed → open join.
         * Otherwise show the mandatory install modal (message + Install only).
         * iPhone/iPad cannot show that install prompt, so the join opens directly.
         */
        requirePwaThen: async function (action) {
            if (await this.detectInstalledPwa()) {
                this.openPromoAction(action);
                return;
            }
            if (this.isIOSDevice()) {
                this.openPromoAction(action);
                return;
            }
            this.pendingPromoAction = action;
            this.openInstallModal(true);
        },
        /**
         * Install button on the install modal.
         * Uses the browser install prompt when available. Only a real install
         * (or confirmed installed app) unlocks join — no skip / Continue bypass.
         */
        installFromPromoModal: async function () {
            // Already installed since the modal opened?
            if (await this.detectInstalledPwa()) {
                this.closeInstallModal();
                this.runPendingPromoAction(true);
                return;
            }

            // Android: send to the Play Store app instead of the PWA install flow.
            if (this.isAndroidDevice()) {
                this.goToPlayStore();
                return;
            }

            const promptEvent = this.getDeferredPrompt();
            if (!promptEvent) {
                // No browser install API yet (common on iOS). Keep the mandatory modal open.
                return;
            }

            this.deferredPrompt = promptEvent;
            try {
                promptEvent.prompt();
                const choiceResult = await promptEvent.userChoice;
                this.deferredPrompt = null;
                window.__deferredPwaPrompt = null;

                if (choiceResult.outcome === 'accepted') {
                    this.markPwaInstalled();
                    this.closeInstallModal();
                    this.$nextTick(() => this.runPendingPromoAction(true));
                }
                // Dismissed: stay on the modal — install remains mandatory for promo.
            } catch (error) {
                console.error('Error showing install prompt:', error);
                this.deferredPrompt = null;
                window.__deferredPwaPrompt = null;
            }
        },
        runPendingPromoAction: function (force = false) {
            const action = this.pendingPromoAction;
            this.pendingPromoAction = null;
            if (!action) {
                return;
            }
            if (!force && !this.isPwaInstalled) {
                return;
            }
            this.openPromoAction(action);
        },
        getPageRoute: function (pageSlug) {
            if (this.isOnlineOrder) {
                return { 
                    name: 'online.page', 
                    params: { 
                        branchId: this.$route.params.branchId, 
                        pageSlug: pageSlug 
                    } 
                };
            }
            return { 
                name: 'table.page', 
                params: { 
                    slug: this.$route.params.slug, 
                    pageSlug: pageSlug 
                } 
            };
        },
        formatCampaignDate: function (dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            return date.toLocaleDateString(this.$i18n.locale || 'en', {
                day: 'numeric',
                month: 'short',
                year: 'numeric'
            });
        },
        normalizeCampaignProgress: function (data, campaign) {
            if (!data) return null;

            const normalized = { ...data };
            if (!normalized.type && campaign?.type_name) {
                normalized.type = campaign.type_name;
            }
            normalized.required_purchases = Number(
                normalized.required_purchases ?? campaign?.required_purchases ?? 0
            );
            normalized.current_progress = Number(normalized.current_progress ?? 0);
            normalized.is_completed = normalized.is_completed === true
                || normalized.is_completed === 1
                || normalized.is_completed === '1';

            return normalized;
        },
        showsCampaignStampProgress: function (progress) {
            if (!progress || progress.is_completed) return false;
            if (progress.type === 'percentage' || Number(progress.type) === 5) return false;
            if (progress.type === 'item' || Number(progress.type) === 10) return true;
            return this.campaignStampTotal(progress) > 0;
        },
        campaignStampTotal: function (progress) {
            const total = Number(progress?.required_purchases);
            return Number.isFinite(total) && total > 0 ? total : 0;
        },
        campaignStampFilled: function (progress) {
            const total = this.campaignStampTotal(progress);
            if (!total) return 0;

            const current = Number(progress?.current_progress);
            const filled = Number.isFinite(current) && current > 0 ? current : 0;
            return filled > total ? total : filled;
        },
        toggleCampaignInfo: function (campaignId) {
            this.expandedCampaignId = (this.expandedCampaignId === campaignId) ? null : campaignId;
        },
        trackOrder: function () {
            // Reset form and results
            this.trackForm.prefix = '+994';
            this.trackForm.number = '';
            this.trackOrders = [];
            this.trackSearched = false;
            
            // Show modal
            const modalTarget = this.$refs.trackOrderModal;
            if (modalTarget) {
                modalTarget.classList.add("active");
                document.body.style.overflowY = "hidden";
            }
        },
        closeTrackModal: function () {
            const modalTarget = this.$refs.trackOrderModal;
            if (modalTarget) {
                modalTarget.classList.remove("active");
                document.body.style.overflowY = "";
            }
            this.trackOrders = [];
            this.trackSearched = false;
        },
        searchOrders: function () {
            const phoneNumber = this.trackForm.prefix + this.trackForm.number;
            
            // Normalize: if number starts with 0, remove it (handles +9940503531437)
            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }
            
            this.trackLoading.isActive = true;
            this.trackSearched = false;
            
            // Debug: log the request URL
            console.log('Requesting URL:', axios.defaults.baseURL + '/table/dining-order/track?phone_number=' + normalizedNumber);
            
            // Fetch orders from API (axios already has /api in baseURL)
            axios.get('table/dining-order/track', {
                params: {
                    phone_number: normalizedNumber
                }
            }).then((response) => {
                console.log('Track order API response:', response.data);
                if (response.data.status && response.data.data) {
                    this.trackOrders = response.data.data;
                    if (response.data.debug) {
                        console.log('Debug info:', response.data.debug);
                    }
                } else {
                    this.trackOrders = [];
                }
                this.trackSearched = true;
                this.trackLoading.isActive = false;
            }).catch((error) => {
                console.error('Error searching orders:', error);
                if (error.response) {
                    console.error('Error response:', error.response.data);
                }
                this.trackOrders = [];
                this.trackSearched = true;
                this.trackLoading.isActive = false;
            });
        },
        trackStatusLabel: function (status) {
            const labels = {
                [orderStatusEnum.PENDING]: this.$t('label.pending'),
                [orderStatusEnum.ACCEPT]: this.$t('label.accept'),
                [orderStatusEnum.PREPARING]: this.$t('label.preparing'),
                [orderStatusEnum.PREPARED]: this.$t('label.prepared'),
                [orderStatusEnum.OUT_FOR_DELIVERY]: this.$t('label.out_for_delivery'),
                [orderStatusEnum.DELIVERED]: this.$t('label.delivered'),
                [orderStatusEnum.CANCELED]: this.$t('label.canceled'),
                [orderStatusEnum.REJECTED]: this.$t('label.rejected'),
                [orderStatusEnum.RETURNED]: this.$t('label.returned'),
            };
            return labels[Number(status)] || '';
        },
        getOrderUrl: function (order) {
            if (order.is_table_order && order.dining_table_slug) {
                return `/table-order/${order.dining_table_slug}/${order.id}`;
            } else {
                return `/online/order/${order.branch_id}/${order.id}`;
            }
        },
        installApp: function (requiredForPromo = false) {
            // Android: send to the Play Store app instead of the PWA install flow.
            if (this.isAndroidDevice()) {
                this.goToPlayStore();
                return;
            }

            const promptEvent = this.getDeferredPrompt();
            if (promptEvent) {
                // Keep a local reference too (useful if component logic relies on it)
                this.deferredPrompt = promptEvent;
                if (requiredForPromo) {
                    this.installRequiredForPromo = true;
                }
                // Show the install prompt - this starts the installation process
                promptEvent.prompt();
                
                // Wait for the user to respond to the prompt
                promptEvent.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User accepted the install prompt');
                        // Install is finishing: mark it now; the appinstalled event fires
                        // right after and opens the pending promo modal (see mounted()).
                        this.markPwaInstalled();
                        this.$nextTick(() => this.runPendingPromoAction(true));
                    } else {
                        console.log('User dismissed the install prompt');
                        this.pendingPromoAction = null;
                        // Still show instructions so install remains mandatory for promo banners.
                        if (requiredForPromo) {
                            this.openInstallModal(true);
                        }
                    }
                    // Clear the deferred prompt so it can only be used once
                    this.deferredPrompt = null;
                    window.__deferredPwaPrompt = null;
                }).catch((error) => {
                    console.error('Error showing install prompt:', error);
                    this.deferredPrompt = null;
                    window.__deferredPwaPrompt = null;
                    if (requiredForPromo) {
                        this.openInstallModal(true);
                    }
                });
            } else {
                // Fallback for mobile browsers (notably iOS) where beforeinstallprompt never fires.
                this.openInstallModal(requiredForPromo);
            }
        },
        // Campaign methods
        openCampaignModal: function () {
            this.campaignForm.prefix = '+994';
            this.campaignForm.number = '';
            this.campaignForm.pin = '';
            this.campaignPinSet = false;
            this.campaignProgress = null;
            this.showProgressModal = false;
            this.userCampaignId = null;
            this.hasSearchedCampaign = false;
            this.campaignHistory = [];
            this.campaignHistorySearch = '';
            this.refreshCustomerSession();
            if (this.fillSignedInPromoForm('campaign')) {
                this.loadCampaigns(this.customerWhatsapp, this.promoBranchId());
                this.checkUserCampaign();
            } else {
                this.loadCampaigns();
            }
            
            const modalTarget = this.$refs.campaignModal;
            if (modalTarget) {
                modalTarget.classList.add("active");
                document.body.style.overflowY = "hidden";
            }
        },
        closeCampaignModal: function () {
            const modalTarget = this.$refs.campaignModal;
            if (modalTarget) {
                modalTarget.classList.remove("active");
                document.body.style.overflowY = "";
            }
            this.campaignProgress = null;
            this.showProgressModal = false;
        },
        loadCampaigns: function (phone = null, branchId = null) {
            this.campaignLoading.isActive = true;
            
            // Build query parameters
            const params = {};
            if (phone) {
                params.phone = phone;
            }
            if (branchId) {
                params.branch_id = branchId;
            }
            
            // Build URL with query string
            let url = 'frontend/campaign';
            if (Object.keys(params).length > 0) {
                const queryString = new URLSearchParams(params).toString();
                url += '?' + queryString;
            }
            
            axios.get(url).then((response) => {
                if (response.data.status && response.data.data) {
                    // Normalize numeric fields so strict equality checks work reliably
                    this.campaigns = (response.data.data || []).map((c) => {
                        return {
                            ...c,
                            id: c?.id !== undefined && c?.id !== null ? Number(c.id) : c.id,
                            required_purchases: c?.required_purchases !== undefined && c?.required_purchases !== null
                                ? Number(c.required_purchases)
                                : c.required_purchases,
                        };
                    });
                } else {
                    this.campaigns = [];
                }
                this.campaignLoading.isActive = false;
            }).catch((error) => {
                console.error('Error loading campaigns:', error);
                this.campaigns = [];
                this.campaignLoading.isActive = false;
            });
        },
        loadCampaignProgress: function () {
            const phoneNumber = this.campaignForm.prefix + this.campaignForm.number;
            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );
            if (!branchId) {
                console.error('No branch selected');
                return;
            }

            this.campaignLoading.isActive = true;
            axios.post('frontend/campaign/progress', {
                phone: normalizedNumber,
                branch_id: branchId
            }).then((response) => {
                if (response.data.status && response.data.data) {
                    this.campaignProgress = this.normalizeCampaignProgress(response.data.data);
                    // Set the user's joined campaign ID
                    if (response.data.data.campaign_id) {
                        this.userCampaignId = Number(response.data.data.campaign_id);
                    }
                } else {
                    this.campaignProgress = null;
                    this.userCampaignId = null;
                }
                this.campaignLoading.isActive = false;
            }).catch((error) => {
                console.error('Error loading campaign progress:', error);
                this.campaignProgress = null;
                this.userCampaignId = null;
                this.campaignLoading.isActive = false;
            });
        },
        checkUserCampaign: function () {
            const phoneNumber = this.campaignForm.prefix + this.campaignForm.number;
            if (!phoneNumber || phoneNumber.length < 10) return;

            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            // Get branch ID from multiple sources
            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );
            
            if (!branchId) {
                console.error('No branch ID available');
                return;
            }

            this.campaignLoading.isActive = true;
            axios.post('frontend/campaign/progress', {
                phone: normalizedNumber,
                branch_id: branchId
            }).then((response) => {
                console.log('=== Campaign Search Response ===');
                console.log('Response data:', response.data);
                if (response.data.status && response.data.data && response.data.data.campaign_id) {
                    this.userCampaignId = Number(response.data.data.campaign_id);
                    console.log('User joined campaign ID:', this.userCampaignId);
                    console.log('Available campaigns:', this.campaigns.map(c => `ID: ${c.id} (${c.name})`).join(', '));
                } else {
                    this.userCampaignId = null;
                    console.log('No campaign found for this user');
                }
                this.campaignHistory = (response.data.data && response.data.data.activities) ? response.data.data.activities : [];
                this.campaignPinSet = !!(response.data.data && response.data.data.has_redeem_pin);
                this.hasSearchedCampaign = true;
                this.campaignLoading.isActive = false;
                
                // Reload campaigns to filter out completed ones
                this.loadCampaigns(normalizedNumber, branchId);
            }).catch((error) => {
                this.userCampaignId = null;
                this.hasSearchedCampaign = false;
                this.campaignLoading.isActive = false;

                const msg = error?.response?.data?.message
                    || (error?.response?.data?.errors ? JSON.stringify(error.response.data.errors) : null)
                    || 'Failed to check campaign status';
                console.error('Campaign progress error:', error?.response?.data || error);
                alert(msg);
            });
        },
        viewCampaignStatus: function (campaign) {
            const phoneNumber = this.campaignForm.prefix + this.campaignForm.number;
            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );
            if (!branchId) return;

            this.campaignLoading.isActive = true;
            axios.post('frontend/campaign/progress', {
                phone: normalizedNumber,
                branch_id: branchId
            }).then((response) => {
                if (response.data.status && response.data.data) {
                    this.campaignProgress = this.normalizeCampaignProgress(response.data.data, campaign);
                    this.showProgressModal = true;
                }
                this.campaignLoading.isActive = false;
            }).catch((error) => {
                console.error('Error loading campaign progress:', error);
                this.campaignLoading.isActive = false;
                const msg = error?.response?.data?.message
                    || (error?.response?.data?.errors ? JSON.stringify(error.response.data.errors) : null)
                    || 'Failed to load campaign status';
                alert(msg);
            });
        },
        closeProgressModal: function () {
            this.showProgressModal = false;
        },
        joinCampaign: function (campaign) {
            const phoneNumber = this.campaignForm.prefix + this.campaignForm.number;
            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            if (!normalizedNumber || normalizedNumber.length < 10) {
                alert(this.$t('message.enter_phone_first'));
                return;
            }

            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );
            
            if (!branchId || isNaN(branchId)) {
                console.error('No valid branch ID found', {
                    onlineBranchId: this.onlineBranchId,
                    routeParams: this.$route.params.branchId,
                    branches: this.branches
                });
                alert(this.$t('message.branch_required') || 'Please select a branch first.');
                return;
            }

            if (!campaign || !campaign.id) {
                console.error('Invalid campaign data', campaign);
                alert('Invalid campaign. Please try again.');
                return;
            }

            // Log what we're sending for debugging
            console.log('Joining campaign:', {
                campaign_id: Number(campaign.id),
                phone: normalizedNumber,
                branch_id: branchId
            });

            this.campaignLoading.isActive = true;
            axios.post('frontend/campaign/join', {
                campaign_id: Number(campaign.id),
                phone: normalizedNumber,
                branch_id: branchId,
                redeem_pin: this.campaignForm.pin || undefined
            }).then((response) => {
                if (response.data.status) {
                    // Set joined campaign ID immediately
                    this.userCampaignId = Number(campaign.id);
                    this.rememberWhatsapp(normalizedNumber);
                    this.campaignLoading.isActive = false;
                    this.checkUserCampaign();
                } else {
                    alert(response.data.message || 'Failed to join campaign');
                    this.campaignLoading.isActive = false;
                }
            }).catch((error) => {
                console.error('Error joining campaign:', error);
                let errorMessage = 'Failed to join campaign';
                
                if (error.response?.data) {
                    // Check for validation errors
                    if (error.response.data.errors) {
                        const errors = error.response.data.errors;
                        const errorMessages = Object.values(errors).flat();
                        errorMessage = errorMessages.join('\n');
                    } else if (error.response.data.message) {
                        errorMessage = error.response.data.message;
                    }
                }
                
                alert(errorMessage);
                this.campaignLoading.isActive = false;
            });
        },
        promoBranchId: function () {
            return Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || this.tableBranchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );
        },
        refreshCustomerSession: function () {
            const session = readCustomerSession();
            this.customerSignedIn = !!session;
            this.customerWhatsapp = session?.whatsapp || '';
        },
        onCustomerSessionChanged: function () {
            this.refreshCustomerSession();
            this.customerPushRegistered = false;
            this.$nextTick(() => this.registerCustomerPushIfReady(false));
        },
        fillSignedInPromoForm: function (kind) {
            const session = readCustomerSession();
            if (!session || !session.whatsapp) return false;
            const parts = splitWhatsapp(session.whatsapp);
            const form = kind === 'campaign' ? this.campaignForm : this.cashbackForm;
            form.prefix = parts.countryCode;
            form.number = parts.phoneNumber;
            form.pin = '';
            return true;
        },
        setPromoPin: function (kind) {
            const isCampaign = kind === 'campaign';
            const form = isCampaign ? this.campaignForm : this.cashbackForm;
            const pin = String(form.pin || '').replace(/\D/g, '');
            if (!/^[0-9]{4}$/.test(pin)) {
                alert(this.$t('message.enter_redeem_pin'));
                return;
            }
            let phoneNumber = form.prefix + form.number;
            if (phoneNumber.startsWith('+9940')) {
                phoneNumber = '+994' + phoneNumber.substring(5);
            }
            if (!phoneNumber || phoneNumber.length < 10) {
                alert(this.$t('message.enter_phone_first'));
                return;
            }
            const branchId = this.promoBranchId();
            if (!branchId || isNaN(branchId)) {
                alert(this.$t('message.branch_required') || 'Please select a branch first.');
                return;
            }
            const loading = isCampaign ? this.campaignLoading : this.cashbackLoading;
            loading.isActive = true;
            axios.post('frontend/redeem-pin/set', {
                phone: phoneNumber,
                branch_id: branchId,
                pin: pin
            }).then((response) => {
                loading.isActive = false;
                if (response.data.status) {
                    if (isCampaign) this.campaignPinSet = true; else this.cashbackPinSet = true;
                    form.pin = '';
                    alert(this.$t('message.redeem_pin_set'));
                } else {
                    alert(response.data.message || 'Failed to set PIN');
                }
            }).catch((error) => {
                loading.isActive = false;
                const data = error.response?.data;
                const msg = data?.errors ? Object.values(data.errors).flat().join('\n') : (data?.message || 'Failed to set PIN');
                alert(msg);
            });
        },
        // Cashback methods
        openCashbackModal: function () {
            this.cashbackForm.prefix = '+994';
            this.cashbackForm.number = '';
            this.cashbackForm.pin = '';
            this.cashbackPinSet = false;
            this.cashbackProgress = null;
            this.showCashbackProgressModal = false;
            this.userCashbackId = null;
            this.hasSearchedCashback = false;
            this.expandedCashbackId = null;
            this.cashbackHistory = [];
            this.cashbackHistorySearch = '';
            this.refreshCustomerSession();
            if (this.fillSignedInPromoForm('cashback')) {
                this.loadCashbacks();
                this.checkUserCashback();
            } else {
                this.loadCashbacks();
            }

            const modalTarget = this.$refs.cashbackModal;
            if (modalTarget) {
                modalTarget.classList.add("active");
                document.body.style.overflowY = "hidden";
            }
        },
        closeCashbackModal: function () {
            const modalTarget = this.$refs.cashbackModal;
            if (modalTarget) {
                modalTarget.classList.remove("active");
                document.body.style.overflowY = "";
            }
            this.cashbackProgress = null;
            this.showCashbackProgressModal = false;
        },
        toggleCashbackInfo: function (cashbackId) {
            this.expandedCashbackId = (this.expandedCashbackId === cashbackId) ? null : cashbackId;
        },
        formatCashbackBalance: function (value) {
            return Number(value || 0).toFixed(2);
        },
        formatCashbackActivityAmount: function (amount) {
            const value = Number(amount || 0);
            const formatted = this.formatCashbackBalance(Math.abs(value));
            if (value > 0) return `+${formatted}`;
            if (value < 0) return `-${formatted}`;
            return formatted;
        },
        cashbackActivityTypeLabel: function (type) {
            const key = `label.cashback_activity_${type}`;
            const translated = this.$t(key);
            return translated !== key ? translated : String(type || '').replace(/_/g, ' ');
        },
        filterHistory: function (items, query) {
            const list = Array.isArray(items) ? items : [];
            const needle = String(query || '').trim().toLowerCase();
            if (!needle) return list;
            return list.filter((activity) => {
                const haystack = [
                    activity.type,
                    activity.note,
                    activity.created_at,
                    activity.whatsapp,
                    activity.campaign_name,
                    activity.cashback_name,
                    activity.amount,
                    activity.balance_after,
                    activity.source,
                ].map((value) => String(value ?? '').toLowerCase()).join(' ');
                return haystack.includes(needle);
            });
        },
        campaignActivityTypeLabel: function (type) {
            const key = `label.campaign_activity_${type}`;
            const translated = this.$t(key);
            return translated !== key ? translated : String(type || '').replace(/_/g, ' ');
        },
        loadCashbacks: function () {
            this.cashbackLoading.isActive = true;
            axios.get('frontend/cashback').then((response) => {
                if (response.data.status && response.data.data) {
                    this.cashbacks = (response.data.data || []).map((c) => {
                        return {
                            ...c,
                            id: c?.id !== undefined && c?.id !== null ? Number(c.id) : c.id,
                            cashback_percent: c?.cashback_percent !== undefined && c?.cashback_percent !== null
                                ? Number(c.cashback_percent)
                                : c.cashback_percent,
                        };
                    });
                } else {
                    this.cashbacks = [];
                }
                this.cashbackLoading.isActive = false;
            }).catch((error) => {
                console.error('Error loading cashbacks:', error);
                this.cashbacks = [];
                this.cashbackLoading.isActive = false;
            });
        },
        checkUserCashback: function () {
            const phoneNumber = this.cashbackForm.prefix + this.cashbackForm.number;
            if (!phoneNumber || phoneNumber.length < 10) return;

            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );

            if (!branchId) {
                console.error('No branch ID available');
                return;
            }

            this.cashbackLoading.isActive = true;
            axios.post('frontend/cashback/progress', {
                phone: normalizedNumber,
                branch_id: branchId
            }).then((response) => {
                if (response.data.status && response.data.data && response.data.data.cashback_id) {
                    this.userCashbackId = Number(response.data.data.cashback_id);
                } else {
                    this.userCashbackId = null;
                }
                this.cashbackHistory = (response.data.data && response.data.data.activities) ? response.data.data.activities : [];
                this.cashbackPinSet = !!(response.data.data && response.data.data.has_redeem_pin);
                this.hasSearchedCashback = true;
                this.cashbackLoading.isActive = false;
            }).catch((error) => {
                this.userCashbackId = null;
                this.hasSearchedCashback = false;
                this.cashbackLoading.isActive = false;

                const msg = error?.response?.data?.message
                    || (error?.response?.data?.errors ? JSON.stringify(error.response.data.errors) : null)
                    || 'Failed to check cashback status';
                alert(msg);
            });
        },
        viewCashbackStatus: function () {
            const phoneNumber = this.cashbackForm.prefix + this.cashbackForm.number;
            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );
            if (!branchId) return;

            this.cashbackLoading.isActive = true;
            axios.post('frontend/cashback/progress', {
                phone: normalizedNumber,
                branch_id: branchId
            }).then((response) => {
                if (response.data.status && response.data.data) {
                    this.cashbackProgress = response.data.data;
                    this.showCashbackProgressModal = true;
                }
                this.cashbackLoading.isActive = false;
            }).catch((error) => {
                this.cashbackLoading.isActive = false;
                const msg = error?.response?.data?.message
                    || (error?.response?.data?.errors ? JSON.stringify(error.response.data.errors) : null)
                    || 'Failed to load cashback status';
                alert(msg);
            });
        },
        closeCashbackProgressModal: function () {
            this.showCashbackProgressModal = false;
        },
        joinCashback: function (cashback) {
            const phoneNumber = this.cashbackForm.prefix + this.cashbackForm.number;
            let normalizedNumber = phoneNumber;
            if (normalizedNumber.startsWith('+9940')) {
                normalizedNumber = '+994' + normalizedNumber.substring(5);
            }

            if (!normalizedNumber || normalizedNumber.length < 10) {
                alert(this.$t('message.enter_phone_first'));
                return;
            }

            const branchId = Number(
                this.onlineBranchId
                || this.$route.params.branchId
                || (this.branches && this.branches.length > 0 ? this.branches[0].id : null)
            );

            if (!branchId || isNaN(branchId)) {
                alert(this.$t('message.branch_required') || 'Please select a branch first.');
                return;
            }

            if (!cashback || !cashback.id) {
                alert('Invalid cashback. Please try again.');
                return;
            }

            this.cashbackLoading.isActive = true;
            axios.post('frontend/cashback/join', {
                cashback_id: Number(cashback.id),
                phone: normalizedNumber,
                branch_id: branchId,
                redeem_pin: this.cashbackForm.pin || undefined
            }).then((response) => {
                if (response.data.status) {
                    this.userCashbackId = Number(cashback.id);
                    this.rememberWhatsapp(normalizedNumber);
                    this.cashbackLoading.isActive = false;
                    this.checkUserCashback();
                } else {
                    alert(response.data.message || 'Failed to join cashback');
                    this.cashbackLoading.isActive = false;
                }
            }).catch((error) => {
                let errorMessage = 'Failed to join cashback';
                if (error.response?.data) {
                    if (error.response.data.errors) {
                        const errors = error.response.data.errors;
                        const errorMessages = Object.values(errors).flat();
                        errorMessage = errorMessages.join('\n');
                    } else if (error.response.data.message) {
                        errorMessage = error.response.data.message;
                    }
                }
                alert(errorMessage);
                this.cashbackLoading.isActive = false;
            });
        }
    },
    mounted() {
        this.refreshCustomerSession();
        window.addEventListener('customer-session-changed', this.onCustomerSessionChanged);
        this.loading.isActive = true;
        this.$store.dispatch("frontendPage/lists", {
            paginate: 0,
            order_column: "id",
            order_type: "asc",
            menu_section_id: menuSectionEnum.FOOTER,
            status: statusEnum.ACTIVE
        }).then(res => {
            this.loading.isActive = false;
        }).catch((err) => {
            this.loading.isActive = false;
        });

        try {
            if (new URLSearchParams(window.location.search).get('pushtest') === '1') {
                this.pushDebug.visible = true;
                this.pushDebugRefresh();
            }
        } catch (e) { /* ignore */ }

        // Sync from global prompt if it was captured before this component mounted.
        this.deferredPrompt = window.__deferredPwaPrompt || null;
        try { this.pwaInstalledFlag = localStorage.getItem('pwa-app-installed') === '1'; } catch (e) { /* ignore */ }
        try { this.blockedHintDismissed = localStorage.getItem('push-blocked-hint-dismissed') === '1'; } catch (e) { /* ignore */ }
        if (this.isStandalone) {
            this.markPwaInstalled();
        } else {
            this.refreshEnableNotificationsVisibility();
            // Auto path only continues when permission is already granted.
            this.$nextTick(() => this.registerCustomerPushIfReady(false));
        }

        // Header promo banners: mandatory install modal first, then join.
        this._onOpenCampaignModal = () => this.requirePwaThen('campaign');
        this._onOpenCashbackModal = () => this.requirePwaThen('cashback');
        this._onAppInstalled = () => {
            this.deferredPrompt = null;
            window.__deferredPwaPrompt = null;
            this.showInstallButton = false;
            this.markPwaInstalled();
            this.closeInstallModal();
            this.$nextTick(() => {
                this.runPendingPromoAction(true);
                this.refreshEnableNotificationsVisibility();
                this.registerCustomerPushIfReady(false);
            });
        };
        // If the user installs / opens the installed app and comes back, unlock join.
        this._onPromoVisibility = async () => {
            if (!this.installRequiredForPromo && !this.pendingPromoAction) {
                return;
            }
            if (await this.detectInstalledPwa()) {
                this.closeInstallModal();
                this.runPendingPromoAction(true);
            }
        };
        // After the user unblocks notifications in Chrome settings and comes back,
        // register automatically.
        this._onPushVisibility = () => {
            if (document.visibilityState !== 'visible') return;
            const wasBlocked = this.notificationsBlocked;
            this.refreshEnableNotificationsVisibility();
            if (wasBlocked && !this.notificationsBlocked) {
                this.showBlockedHelp = false;
                this.customerPushRegistered = false;
            }
            this.registerCustomerPushIfReady(false);
        };
        document.addEventListener('visibilitychange', this._onPushVisibility);
        window.addEventListener('focus', this._onPushVisibility);
        window.addEventListener('open-campaign-modal', this._onOpenCampaignModal);
        window.addEventListener('open-cashback-modal', this._onOpenCashbackModal);
        this._onOpenTrackOrderModal = () => this.trackOrder();
        window.addEventListener('open-track-order-modal', this._onOpenTrackOrderModal);
        window.addEventListener('appinstalled', this._onAppInstalled);
        document.addEventListener('visibilitychange', this._onPromoVisibility);
        window.addEventListener('focus', this._onPromoVisibility);
    },
    beforeUnmount() {
        if (this._onPushVisibility) {
            document.removeEventListener('visibilitychange', this._onPushVisibility);
            window.removeEventListener('focus', this._onPushVisibility);
        }
        if (this._onOpenCampaignModal) {
            window.removeEventListener('open-campaign-modal', this._onOpenCampaignModal);
        }
        if (this._onOpenCashbackModal) {
            window.removeEventListener('open-cashback-modal', this._onOpenCashbackModal);
        }
        if (this._onOpenTrackOrderModal) {
            window.removeEventListener('open-track-order-modal', this._onOpenTrackOrderModal);
        }
        if (this._onAppInstalled) {
            window.removeEventListener('appinstalled', this._onAppInstalled);
        }
        if (this._onPromoVisibility) {
            document.removeEventListener('visibilitychange', this._onPromoVisibility);
            window.removeEventListener('focus', this._onPromoVisibility);
        }
        window.removeEventListener('customer-session-changed', this.onCustomerSessionChanged);
    }
}
</script>