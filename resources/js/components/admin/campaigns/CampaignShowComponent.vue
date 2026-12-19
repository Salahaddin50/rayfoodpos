<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 mb-4 sm:mb-0">
            <button type="button" @click="handleTab($event, '#information', '.db-tabBtn', '.db-tabDiv', 'active')"
                class="db-tabBtn !justify-start active">
                <i class="lab lab-information lab-font-size-16"></i>
                {{ $t('label.information') }}
            </button>
            <button type="button" @click="handleTab($event, '#registrations', '.db-tabBtn', '.db-tabDiv', 'active')"
                class="db-tabBtn !justify-start">
                <i class="lab lab-users lab-font-size-16"></i>
                {{ $t('label.registrations') }}
            </button>
        </div>
        <div class="db-tabDiv active" id="information">
            <div class="row py-2">
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.name') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.name }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.type') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaignTypeLabel }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.type === campaignTypeEnum.PERCENTAGE">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.discount_percentage') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.flat_discount_value }}%</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.type === campaignTypeEnum.ITEM">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.required_purchases') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ $t('label.buy_x_get_free', { count: campaign.required_purchases }) }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.type === campaignTypeEnum.ITEM && campaign.free_item_label">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.free_item') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.free_item_label }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.type === campaignTypeEnum.ITEM && campaign.free_item_size">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.size') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.free_item_size }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.description">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.description') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.description }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.start_date">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.start_date') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.convert_start_date }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="campaign.end_date">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.end_date') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ campaign.convert_end_date }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.status') }}</span>
                        <span class="db-list-item-text">
                            <span :class="statusClass(campaign.status)">{{
                                enums.statusEnumArray[campaign.status]
                            }}</span>
                        </span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.total_registrations') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ registrations.length }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="db-tabDiv" id="registrations">
            <div class="mt-2 border border-gray-200 rounded-lg overflow-hidden bg-white">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                    <h4 class="text-sm font-medium text-gray-900">
                        {{ $t('label.registrations') }}
                    </h4>
                    <input
                        v-model="registrationSearch"
                        type="search"
                        :placeholder="$t('button.search')"
                        class="db-field-control mt-2 w-full sm:w-64"
                    />
                </div>
                <div class="overflow-x-auto max-h-[520px]">
                    <table v-if="filteredRegistrations.length" class="w-full text-sm">
                        <thead class="bg-white sticky top-0">
                            <tr class="text-left text-gray-500 border-b">
                                <th class="px-4 py-2 font-medium">{{ $t('label.whatsapp_number') }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.joined') }}</th>
                                <th class="px-4 py-2 font-medium" v-if="campaign.type === campaignTypeEnum.ITEM">{{ $t('label.progress') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="registration in filteredRegistrations"
                                :key="registration.id"
                                class="border-b border-gray-100 last:border-0"
                            >
                                <td class="px-4 py-2 whitespace-nowrap text-gray-700">{{ registration.whatsapp || '-' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ registration.campaign_joined_at || '-' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-700" v-if="campaign.type === campaignTypeEnum.ITEM">
                                    {{ registration.current_progress ?? 0 }} / {{ registration.required_purchases ?? campaign.required_purchases }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="text-sm text-gray-500 text-center py-6 px-4">
                        {{ registrations.length ? $t('message.no_history_matches') : $t('message.no_campaign_registrations') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import statusEnum from "../../../enums/modules/statusEnum";

const campaignTypeEnum = {
    PERCENTAGE: 5,
    ITEM: 10
};

export default {
    name: "CampaignShowComponent",
    components: {
        LoadingComponent,
    },
    data() {
        return {
            campaignTypeEnum: campaignTypeEnum,
            loading: {
                isActive: false,
            },
            registrations: [],
            registrationSearch: '',
            enums: {
                statusEnum: statusEnum,
                statusEnumArray: {
                    [statusEnum.ACTIVE]: this.$t("label.active"),
                    [statusEnum.INACTIVE]: this.$t("label.inactive"),
                },
            },
        };
    },
    mounted() {
        this.show();
    },
    computed: {
        campaign: function () {
            return this.$store.getters["campaign/show"];
        },
        campaignTypeLabel: function () {
            if (this.campaign.type === campaignTypeEnum.PERCENTAGE) return this.$t('label.percentage');
            if (this.campaign.type === campaignTypeEnum.ITEM) return this.$t('label.item');
            return this.campaign.type_name || '-';
        },
        filteredRegistrations: function () {
            const needle = String(this.registrationSearch || '').trim().toLowerCase();
            if (!needle) return this.registrations;
            return this.registrations.filter((registration) => {
                return [registration.whatsapp, registration.campaign_joined_at, registration.current_progress, registration.required_purchases]
                    .map((value) => String(value ?? '').toLowerCase())
                    .join(' ')
                    .includes(needle);
            });
        },
    },
    methods: {
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        handleTab: function (event, id, btnClass, divClass, activeClass) {
            return appService.handleTab(event, id, btnClass, divClass, activeClass);
        },
        loadRegistrations: function () {
            return this.$store
                .dispatch("campaign/registrations", this.$route.params.id)
                .then((res) => {
                    this.registrations = res?.data?.data || [];
                })
                .catch(() => {
                    this.registrations = [];
                });
        },
        show: function () {
            this.loading.isActive = true;
            this.$store
                .dispatch("campaign/show", this.$route.params.id)
                .then(() => this.loadRegistrations())
                .then(() => {
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response?.data?.message || err.message);
                });
        },
    },
};
</script>
