<template>
    <LoadingComponent :props="loading" />

    <header class="shadow-xs bg-white ff-header" :class="{ 'checkout-header': isCheckout }" ref="ffHeader">
        <div class="container flex flex-col lg:flex-row lg:flex-wrap items-center justify-between">
            <div class="w-full flex flex-col items-start gap-0 lg:w-fit">
                <!-- Logo + actions share one row so buttons center on the logo only -->
                <div class="w-full flex items-center justify-between gap-3 xl:gap-8 lg:justify-start">
                    <router-link :to="homeRoute"
                        class="flex-shrink-0 min-w-0 leading-none">
                        <img class="w-28 sm:w-40 block" :src="setting.theme_logo" alt="logo">
                    </router-link>

                    <!-- This code for mobile device -->
                    <div class="flex items-center gap-2 lg:hidden">
                        <div v-if="setting.site_language_switch === enums.activityEnum.ENABLE"
                            class="block relative z-[130] dropdown-group w-full sm:w-fit">
                            <button
                                class="flex items-center justify-center gap-1.5 w-fit rounded-3xl capitalize text-sm font-medium h-8 px-3 border transition text-heading bg-white border-gray-200 dropdown-btn">
                                <img :src="language.image" alt="flag" class="w-4 h-4 rounded-full">
                                <span class="whitespace-nowrap uppercase">{{ language.code }}</span>
                            </button>
                            <ul v-if="languages.length > 0"
                                class="p-2 min-w-[180px] rounded-lg shadow-xl absolute top-14 ltr:right-0 rtl:left-0 z-[130] border border-gray-200 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list">
                                <li @click="changeLanguage(language.id, language.code)" v-for="language in languages"
                                    class="flex items-center gap-2 py-1.5 px-2.5 rounded-md cursor-pointer hover:bg-gray-100">
                                    <img :src="language.image" alt="flag" class="w-4 h-4 rounded-full">
                                    <span class="text-heading capitalize text-sm uppercase">{{ language.code }}</span>
                                </li>
                            </ul>
                        </div>

                        <button v-if="customerSignedIn" type="button" @click.prevent="signOutCustomer"
                            class="flex items-center justify-center gap-1.5 w-fit rounded-3xl text-xs font-medium h-8 px-2.5 border border-gray-200 text-heading bg-white">
                            <i class="fa-solid fa-right-from-bracket text-sm" aria-hidden="true"></i>
                            <span class="whitespace-nowrap">{{ $t('button.sign_out') }}</span>
                        </button>
                        <button @click.prevent="openCanvas('cart')" type="button"
                            class="webcart flex items-center justify-center gap-1.5 w-fit rounded-3xl capitalize text-sm font-medium h-8 px-2.5 transition text-white bg-primary hover:bg-primary-dark">
                            <i class="fa-solid fa-bag-shopping text-sm"></i>
                            <span class="whitespace-nowrap text-sm">
                                {{ currencyFormat(subtotal, setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol, setting.site_currency_position) }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Compact online branch picker under logo -->
                <button
                    v-if="isOnlineOrder"
                    type="button"
                    @click.prevent="openBranchModal"
                    class="online-branch-trigger -mt-1.5 flex items-center gap-1.5 max-w-[220px] sm:max-w-[280px] rounded-full pl-2 pr-2.5 py-0.5 text-left transition bg-[#F7F7FC] hover:bg-[#EFF0F6]"
                >
                    <i class="fa-solid fa-location-dot text-[11px] text-primary flex-shrink-0"></i>
                    <span class="text-[11px] sm:text-xs font-medium text-heading truncate">
                        {{ selectedBranchLabel }}
                    </span>
                    <i class="fa-solid fa-chevron-down text-[9px] text-paragraph flex-shrink-0"></i>
                </button>
            </div>

            <!-- Promo banners: cashback + campaigns, horizontally scrollable.
                 Fixed height 56px: icon + 2 text lines with a small gap above/below. -->
            <div v-if="!isCheckout" class="promo-banner-scroll w-full flex flex-nowrap gap-3 mt-3 lg:order-last lg:mt-2 overflow-x-auto pb-1 snap-x">
                <button
                    type="button"
                    @click.prevent="openCashbackBanner"
                    class="promo-banner promo-banner--cashback relative overflow-hidden flex items-center gap-3 flex-shrink-0 snap-start w-auto h-[56px] rounded-[14px] pl-3 pr-3 py-0 text-left transition active:scale-[0.98]"
                >
                    <span class="promo-banner__deco" aria-hidden="true"></span>
                    <span class="relative flex items-center justify-center w-[38px] h-[38px] rounded-[10px] bg-white/20 flex-shrink-0">
                        <i class="fa-solid fa-wallet text-white text-[17px]"></i>
                    </span>
                    <span class="relative">
                        <span class="block text-base font-bold text-white leading-[1.15] whitespace-nowrap">
                            {{ $t('label.cashback_banner_title') }}
                        </span>
                        <span class="block text-[13px] text-white/85 leading-[1.2] whitespace-nowrap mt-[3px]">
                            {{ $t('label.cashback_banner_subtitle') }}
                        </span>
                    </span>
                </button>
                <button
                    type="button"
                    @click.prevent="openCampaignBanner"
                    class="promo-banner promo-banner--campaign relative overflow-hidden flex items-center gap-3 flex-shrink-0 snap-start w-auto h-[56px] rounded-[14px] pl-3 pr-3 py-0 text-left transition active:scale-[0.98]"
                >
                    <span class="promo-banner__deco" aria-hidden="true"></span>
                    <span class="relative flex items-center justify-center w-[38px] h-[38px] rounded-[10px] bg-white/15 flex-shrink-0">
                        <i class="fa-solid fa-gift text-white text-[17px]"></i>
                    </span>
                    <span class="relative">
                        <span class="block text-base font-bold text-white leading-[1.15] whitespace-nowrap">
                            {{ $t('label.campaign_banner_title') }}
                        </span>
                        <span class="block text-[13px] text-white/85 leading-[1.2] whitespace-nowrap mt-[3px]">
                            {{ $t('label.campaign_banner_subtitle') }}
                        </span>
                    </span>
                </button>
                <button
                    type="button"
                    @click.prevent="openFollowOrderBanner"
                    class="promo-banner promo-banner--follow relative overflow-hidden flex items-center gap-3 flex-shrink-0 snap-start w-auto h-[56px] rounded-[14px] pl-3 pr-3 py-0 text-left transition active:scale-[0.98]"
                >
                    <span class="promo-banner__deco" aria-hidden="true"></span>
                    <span class="relative flex items-center justify-center w-[38px] h-[38px] rounded-[10px] bg-white/20 flex-shrink-0">
                        <i class="fa-solid fa-location-crosshairs text-white text-[17px]"></i>
                    </span>
                    <span class="relative">
                        <span class="block text-base font-bold text-white leading-[1.15] whitespace-nowrap">
                            {{ $t('label.follow_order_banner_title') }}
                        </span>
                        <span class="block text-[13px] text-white/85 leading-[1.2] whitespace-nowrap mt-[3px]">
                            {{ $t('label.follow_order_banner_subtitle') }}
                        </span>
                    </span>
                </button>
            </div>

            <div class="flex flex-col items-center justify-end gap-3 w-full mt-2 lg:flex-row lg:w-fit lg:mt-0 lg:ml-auto"
                :class="{ 'hidden lg:flex': isCheckout }">
                <form v-if="!isCheckout" @submit.prevent="search"
                    class="header-search-group group flex items-center justify-center border border-solid gap-2 px-2 w-full lg:w-52 h-8 rounded-3xl transition border-[#EFF0F6] bg-[#EFF0F6] focus-within:bg-white focus-within:border-primary relative z-10">
                    <button type="submit" class="header-search-submit">
                        <i class="lab lab-search-normal"></i>
                    </button>
                    <input type="search" v-model="searchItem" :placeholder="$t('button.search')"
                        class="header-search-field w-full h-full text-xs appearance-none placeholder:font-normal placeholder:text-paragraph text-heading">
                    <button v-if="searchItem" type="button" @click.prevent="searchReset"
                        class="header-search-button transition invisible group-focus-within:visible">
                        <i class="lab lab-close-circle-line lab-font-size-16 lab-font-weight-600 text-red-500"></i>
                    </button>
                </form>

                <!-- Branch / Table info (hidden) -->
                <!-- <div v-if="table && (table.branch_name || table.name)" class="relative dropdown-group w-full sm:w-fit">
                    <button
                        class="flex items-center justify-center gap-1.5 w-fit rounded-3xl capitalize text-sm font-medium h-8 px-3 border transition text-heading bg-white border-gray-200 dropdown-btn">
                        <i class="fa-solid fa-store text-sm"></i>
                        <span class="whitespace-nowrap">{{ table.branch_name ? table.branch_name : table.name }}</span>
                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                    </button>
                    <ul
                        class="p-2 min-w-[220px] rounded-lg shadow-xl absolute top-14 ltr:right-0 rtl:left-0 z-10 border border-gray-200 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list">
                        <li v-if="table.name" class="py-1.5 px-2.5 rounded-md">
                            <div class="text-xs font-semibold text-heading">{{ table.name }}</div>
                        </li>
                        <li v-if="table.branch_address" class="py-1.5 px-2.5 rounded-md">
                            <div class="text-xs text-paragraph">{{ table.branch_address }}</div>
                        </li>
                        <li v-if="table.branch_phone" class="py-1.5 px-2.5 rounded-md">
                            <div class="text-xs text-paragraph">{{ table.branch_phone }}</div>
                        </li>
                    </ul>
                </div> -->

                <div v-if="setting.site_language_switch === enums.activityEnum.ENABLE"
                    class="hidden lg:block relative z-[130] dropdown-group w-full sm:w-fit">
                    <button
                        class="flex items-center justify-center gap-1.5 w-fit rounded-3xl capitalize text-sm font-medium h-8 px-3 border transition text-heading bg-white border-gray-200 dropdown-btn">
                        <img :src="language.image" alt="flag" class="w-4 h-4 rounded-full">
                        <span class="whitespace-nowrap uppercase">{{ language.code }}</span>
                    </button>
                    <ul v-if="languages.length > 0"
                        class="p-2 min-w-[180px] rounded-lg shadow-xl absolute top-14 ltr:right-0 rtl:left-0 z-[130] border border-gray-200 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list">
                        <li @click="changeLanguage(language.id, language.code)" v-for="language in languages"
                            class="flex items-center gap-2 py-1.5 px-2.5 rounded-md cursor-pointer hover:bg-gray-100">
                            <img :src="language.image" alt="flag" class="w-4 h-4 rounded-full">
                            <span class="text-heading capitalize text-sm uppercase">{{ language.code }}</span>
                        </li>
                    </ul>
                </div>

                <button v-if="customerSignedIn" type="button" @click.prevent="signOutCustomer"
                    class="hidden lg:flex items-center justify-center gap-1.5 w-fit rounded-3xl text-sm font-medium h-8 px-3 border border-gray-200 text-heading bg-white">
                    <i class="fa-solid fa-right-from-bracket text-sm" aria-hidden="true"></i>
                    <span class="whitespace-nowrap">{{ $t('button.sign_out') }}</span>
                </button>
                <button @click.prevent="openCanvas('cart')"
                    class="webcart hidden lg:flex items-center justify-center gap-1.5 w-fit rounded-3xl capitalize text-sm font-medium h-8 px-3 transition text-white bg-primary hover:bg-primary-dark">
                    <i class="fa-solid fa-bag-shopping text-sm"></i>
                    <span class="whitespace-nowrap">
                        {{ currencyFormat(subtotal, setting.site_digit_after_decimal_point,
                            setting.site_default_currency_symbol, setting.site_currency_position) }}
                    </span>
                </button>
            </div>
        </div>
    </header>

    <!-- Online branch selection modal -->
    <div
        v-if="isOnlineOrder && branchModalOpen"
        class="fixed inset-0 z-[120] flex items-end sm:items-center justify-center"
    >
        <div class="absolute inset-0 bg-black/40" @click="closeBranchModal"></div>
        <div class="relative w-full sm:max-w-md mx-0 sm:mx-4 rounded-t-2xl sm:rounded-2xl bg-white shadow-xl max-h-[80vh] flex flex-col">
            <div class="flex items-center justify-between px-4 py-3 border-b border-[#EFF0F6]">
                <h3 class="text-sm font-semibold text-heading">{{ $t('label.select_branch') }}</h3>
                <button type="button" class="w-8 h-8 rounded-full hover:bg-[#F7F7FC] transition" @click="closeBranchModal">
                    <i class="fa-solid fa-xmark text-paragraph"></i>
                </button>
            </div>
            <div class="overflow-y-auto p-3 space-y-2">
                <button
                    v-for="branch in branches"
                    :key="branch.id"
                    type="button"
                    @click="selectBranch(branch.id)"
                    class="w-full text-left rounded-xl border px-3 py-3 transition"
                    :class="Number(branch.id) === Number(selectedBranchId)
                        ? 'border-primary bg-primary/5'
                        : 'border-[#EFF0F6] hover:border-primary/40 hover:bg-[#F7F7FC]'"
                >
                    <div class="flex items-start gap-2.5">
                        <i class="fa-solid fa-store text-sm mt-0.5"
                           :class="Number(branch.id) === Number(selectedBranchId) ? 'text-primary' : 'text-paragraph'"></i>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-heading truncate">{{ branch.name }}</div>
                            <div v-if="branch.address" class="text-xs text-paragraph mt-0.5 leading-4">{{ branch.address }}</div>
                        </div>
                        <i v-if="Number(branch.id) === Number(selectedBranchId)"
                           class="fa-solid fa-check text-primary text-sm ml-auto mt-0.5"></i>
                    </div>
                </button>
                <div v-if="!branches.length" class="text-center text-sm text-paragraph py-8">
                    {{ $t('message.no_data_available') }}
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import statusEnum from "../../../enums/modules/statusEnum";
import appService from "../../../services/appService";
import axios from "axios";
import { clearCustomerSession, isCustomerSignedIn } from "../../../services/customerSession";
import LoadingComponent from "../../frontend/components/LoadingComponent";
import activityEnum from "../../../enums/modules/activityEnum";

export default {
    name: "TableNavbarComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            searchItem: "",
            branchModalOpen: false,
            customerSignedIn: false,
            enums: {
                activityEnum: activityEnum,
            },
            languageProps: {
                paginate: 0,
                order_column: "id",
                order_type: "asc",
                status: statusEnum.ACTIVE
            },
            branchProps: {
                search: {
                    paginate: 0,
                    order_column: "id",
                    order_type: "asc",
                    status: statusEnum.ACTIVE
                }
            }
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        language: function () {
            return this.$store.getters['frontendLanguage/show'];
        },
        languages: function () {
            return this.$store.getters['frontendLanguage/lists'];
        },
        subtotal: function () {
            return this.$store.getters['tableCart/subtotal'];
        },
        table: function () {
            return this.$store.getters['tableCart/table'];
        },
        branches: function () {
            return this.$store.getters['frontendBranch/lists'] || [];
        },
        selectedBranchId: function () {
            return this.$route.params.branchId ? parseInt(this.$route.params.branchId) : null;
        },
        selectedBranch: function () {
            if (!this.selectedBranchId || !this.branches.length) return null;
            return this.branches.find((b) => Number(b.id) === Number(this.selectedBranchId)) || null;
        },
        selectedBranchLabel: function () {
            if (this.selectedBranch?.name) return this.selectedBranch.name;
            return this.$t('label.select_branch');
        },
        isOnlineOrder: function () {
            return this.$route.name && this.$route.name.startsWith('online.');
        },
        isCheckout: function () {
            return this.$route.name === 'online.checkout' || this.$route.name === 'table.checkout'
                || this.$route.name === 'online.account' || this.$route.name === 'table.account';
        },
        homeRoute: function () {
            if (this.isOnlineOrder) {
                if (this.$route.params.branchId) {
                    return { name: 'online.menu.branch', params: { branchId: this.$route.params.branchId } };
                }
                return { name: 'online.menu' };
            }
            if (this.$route.params.slug) {
                return { name: 'table.menu.table', params: { slug: this.$route.params.slug } };
            }
            // Fallback to prevent errors
            return { path: '/' };
        }
    },
    mounted() {
        this.refreshCustomerSession();
        window.addEventListener('customer-session-changed', this.refreshCustomerSession);
        if (this.isOnlineOrder && (!this.branches || this.branches.length === 0)) {
            this.$store.dispatch('frontendBranch/lists', this.branchProps.search).catch(() => {});
        }

        window.addEventListener('scroll', () => {
            const resetRoutes = [
                'table.tableOrder.details',
                'table.page',
                'table.checkout',
                'online.order.details',
                'online.page',
                'online.checkout'
            ];
            if (this.$refs.ffHeader) {
                if (!resetRoutes.includes(this.$route.name)) {
                    if (window.scrollY > 0) {
                        this.$refs.ffHeader.classList.add('active');
                    } else {
                        this.$refs.ffHeader.classList.remove('active');
                    }
                } else {
                    this.$refs.ffHeader.classList.remove('active');
                }
            }
        });

        // Never freeze the header/page while settings load.
        this.loading.isActive = false;

        const settingLoaded = this.setting && typeof this.setting === 'object' && Object.keys(this.setting).length > 0;
        const settingPromise = settingLoaded
            ? Promise.resolve({ data: { data: this.setting } })
            : this.$store.dispatch('frontendSetting/lists');

        settingPromise.then(res => {
            const globalState = this.$store.getters['globalState/lists'];
            const siteDefaultLanguage = res?.data?.data?.site_default_language;

            if (globalState?.language_id && globalState.language_id > 0) {
                this.defaultLanguage = globalState.language_id;
            } else {
                this.defaultLanguage = siteDefaultLanguage;
            }

            if (!this.languages || this.languages.length === 0) {
                this.$store.dispatch('frontendLanguage/lists', this.languageProps).then().catch(() => {});
            }

            const languageLoaded = this.language && typeof this.language === 'object' && Object.keys(this.language).length > 0;
            if (!languageLoaded && this.defaultLanguage) {
                this.$store.dispatch('frontendLanguage/show', this.defaultLanguage).then(langRes => {
                    if (langRes.data && langRes.data.data && langRes.data.data.code) {
                        this.$i18n.locale = langRes.data.data.code;
                        this.$store.dispatch("globalState/init", {
                            language_id: this.defaultLanguage,
                            language_code: langRes.data.data.code
                        });
                    }
                }).catch(() => {
                    if (siteDefaultLanguage && siteDefaultLanguage !== this.defaultLanguage) {
                        this.$store.dispatch('frontendLanguage/show', siteDefaultLanguage).then(langRes => {
                            if (langRes.data && langRes.data.data && langRes.data.data.code) {
                                this.$i18n.locale = langRes.data.data.code;
                                this.$store.dispatch("globalState/init", {
                                    language_id: siteDefaultLanguage,
                                    language_code: langRes.data.data.code
                                });
                            }
                        }).catch(() => {});
                    }
                });
            }

            if (!this.isOnlineOrder && this.$route.params.slug) {
                this.$store.dispatch('tableDiningTable/show', this.$route.params.slug).then(res => {
                    this.$store.dispatch('tableCart/initTable', res.data.data);
                }).catch(() => {});
            }
        }).catch(() => {});
    },
    beforeUnmount() {
        window.removeEventListener('customer-session-changed', this.refreshCustomerSession);
    },
    methods: {
        refreshCustomerSession: function () {
            this.customerSignedIn = isCustomerSignedIn();
        },
        signOutCustomer: function () {
            axios.post('frontend/customer/logout').catch(() => {});
            clearCustomerSession();
            this.customerSignedIn = false;
            window.dispatchEvent(new Event('customer-session-changed'));
        },
        changeLanguage: function (id, code) {
            this.defaultLanguage = id;
            this.$store.dispatch("globalState/set", { language_id: id, language_code: code }).then(res => {
                this.$store.dispatch('frontendLanguage/show', id).then(res => {
                    this.$i18n.locale = res.data.data.code;
                }).catch();
            }).catch();
        },
        currencyFormat(amount, decimal, currency, position) {
            return appService.currencyFormat(amount, decimal, currency, position);
        },
        openCashbackBanner: function () {
            window.dispatchEvent(new CustomEvent('open-cashback-modal'));
        },
        openCampaignBanner: function () {
            window.dispatchEvent(new CustomEvent('open-campaign-modal'));
        },
        openFollowOrderBanner: function () {
            window.dispatchEvent(new CustomEvent('open-track-order-modal'));
        },
        search: function () {
            if (typeof this.searchItem !== "undefined" && this.searchItem !== "") {
                if (this.isOnlineOrder) {
                    this.$router.push({ 
                        name: "online.search", 
                        params: { branchId: this.$route.params.branchId },
                        query: { s: this.searchItem } 
                    });
                } else {
                    this.$router.push({ 
                        name: "table.search", 
                        params: { slug: this.$route.params.slug },
                        query: { s: this.searchItem } 
                    });
                }
                this.searchItem = "";
            }
        },
        searchReset: function () {
            this.searchItem = "";
        },
        openCanvas: function (id) {
            return appService.openCanvas(id);
        },
        openBranchModal: function () {
            this.branchModalOpen = true;
            document.body.style.overflowY = 'hidden';
            if (!this.branches || this.branches.length === 0) {
                this.$store.dispatch('frontendBranch/lists', this.branchProps.search).catch(() => {});
            }
        },
        closeBranchModal: function () {
            this.branchModalOpen = false;
            document.body.style.overflowY = 'auto';
        },
        selectBranch: function (branchId) {
            const id = parseInt(branchId);
            if (!id) return;
            this.closeBranchModal();
            this.$store.dispatch('tableCart/initOnlineBranch', id).catch(() => {});
            this.$router.push({
                name: 'online.menu.branch',
                params: { branchId: id }
            }).catch(() => {});
        },
    }
}
</script>

<style scoped>
/* Colors sampled from the mockup: orange #cd7b27 -> #e9ae5c, navy #171b38 -> #262856 */
.promo-banner--cashback {
    background: linear-gradient(90deg, #cd7b27 0%, #db9040 48%, #e9ae5c 100%);
    box-shadow: 0 4px 12px rgba(205, 123, 39, 0.25);
}
.promo-banner--campaign {
    background: linear-gradient(90deg, #171b38 0%, #1c1f47 55%, #262856 100%);
    box-shadow: 0 4px 12px rgba(23, 27, 56, 0.25);
}
.promo-banner--follow {
    background: linear-gradient(90deg, #0f6e8c 0%, #1489a8 55%, #1aa3c4 100%);
    box-shadow: 0 4px 12px rgba(15, 110, 140, 0.25);
}
/* Faint large circle watermark on the right edge, as in the mockup */
.promo-banner__deco {
    position: absolute;
    right: -34px;
    top: 50%;
    transform: translateY(-50%);
    width: 110px;
    height: 110px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.08);
    pointer-events: none;
}
.promo-banner:hover {
    filter: brightness(1.04);
}
/* Horizontally scrollable promo banners: hide scrollbar, keep swipe */
.promo-banner-scroll {
    scrollbar-width: none;
    -ms-overflow-style: none;
    -webkit-overflow-scrolling: touch;
}
.promo-banner-scroll::-webkit-scrollbar {
    display: none;
}
</style>
