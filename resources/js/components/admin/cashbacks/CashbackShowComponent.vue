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
                        <span class="db-list-item-text w-full sm:w-1/2">{{ cashback.name }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.cashback_percent') || 'Cashback %' }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ cashback.flat_cashback_percent }}%</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.cashback_min_redeem') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ cashback.flat_min_redeem_amount }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="cashback.description">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.description') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ cashback.description }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="cashback.start_date">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.start_date') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ cashback.convert_start_date }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5" v-if="cashback.end_date">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.end_date') }}</span>
                        <span class="db-list-item-text w-full sm:w-1/2">{{ cashback.convert_end_date }}</span>
                    </div>
                </div>
                <div class="col-12 sm:col-6 !py-1.5">
                    <div class="db-list-item p-0">
                        <span class="db-list-item-title w-full sm:w-1/2">{{ $t('label.status') }}</span>
                        <span class="db-list-item-text">
                            <span :class="statusClass(cashback.status)">{{
                                enums.statusEnumArray[cashback.status]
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

            <div class="mt-6 border border-gray-200 rounded-lg overflow-hidden bg-white">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                    <h4 class="text-sm font-medium text-gray-900">
                        {{ $t('label.cashback_activities') || 'Cashback Activities' }}
                    </h4>
                    <input
                        v-model="historySearch"
                        type="search"
                        :placeholder="$t('button.search')"
                        class="db-field-control mt-2 w-full sm:w-64"
                    />
                </div>
                <div class="overflow-x-auto max-h-[420px]">
                    <table v-if="filteredActivities.length" class="w-full text-sm">
                        <thead class="bg-white sticky top-0">
                            <tr class="text-left text-gray-500 border-b">
                                <th class="px-4 py-2 font-medium">{{ $t('label.date') || 'Date' }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.whatsapp_number') }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.type') || 'Type' }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.amount') || 'Amount' }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.balance') || 'Balance' }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.note') || 'Note' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="activity in filteredActivities"
                                :key="activity.id"
                                class="border-b border-gray-100 last:border-0"
                            >
                                <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ activity.created_at }}</td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-700">{{ activity.whatsapp || '-' }}</td>
                                <td class="px-4 py-2">
                                    <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize text-xs">
                                        {{ activityTypeLabel(activity.type) }}
                                    </span>
                                </td>
                                <td
                                    class="px-4 py-2 font-medium whitespace-nowrap"
                                    :class="activity.amount > 0 ? 'text-green-600' : (activity.amount < 0 ? 'text-red-600' : 'text-gray-600')"
                                >
                                    {{ formatActivityAmount(activity.amount) }}
                                </td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-700">
                                    {{ Number(activity.balance_after || 0).toFixed(2) }}
                                </td>
                                <td class="px-4 py-2 text-gray-500">{{ activity.note || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="text-sm text-gray-500 text-center py-6 px-4">
                        {{ activities.length ? $t('message.no_history_matches') : ($t('message.no_cashback_activities') || 'No cashback activities yet.') }}
                    </p>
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
                                <th class="px-4 py-2 font-medium">{{ $t('label.cashback_balance') }}</th>
                                <th class="px-4 py-2 font-medium">{{ $t('label.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="registration in filteredRegistrations"
                                :key="registration.id"
                                class="border-b border-gray-100 last:border-0"
                            >
                                <td class="px-4 py-2 whitespace-nowrap text-gray-700">{{ registration.whatsapp || '-' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ registration.cashback_joined_at || '-' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-700">{{ registration.flat_cashback_balance }}</td>
                                <td class="px-4 py-2">
                                    <span :class="statusClass(registration.cashback_status)">
                                        {{ registrationStatusLabel(registration.cashback_status) }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="text-sm text-gray-500 text-center py-6 px-4">
                        {{ registrations.length ? $t('message.no_history_matches') : $t('message.no_cashback_registrations') }}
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

export default {
    name: "CashbackShowComponent",
    components: {
        LoadingComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            activities: [],
            registrations: [],
            historySearch: '',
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
        cashback: function () {
            return this.$store.getters["cashback/show"];
        },
        filteredActivities: function () {
            const needle = String(this.historySearch || '').trim().toLowerCase();
            if (!needle) return this.activities;
            return this.activities.filter((activity) => {
                return [activity.created_at, activity.whatsapp, activity.type, activity.amount, activity.balance_after, activity.note, activity.source]
                    .map((value) => String(value ?? '').toLowerCase())
                    .join(' ')
                    .includes(needle);
            });
        },
        filteredRegistrations: function () {
            const needle = String(this.registrationSearch || '').trim().toLowerCase();
            if (!needle) return this.registrations;
            return this.registrations.filter((registration) => {
                return [registration.whatsapp, registration.cashback_joined_at, registration.flat_cashback_balance, registration.cashback_status_name]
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
        registrationStatusLabel: function (status) {
            return this.enums.statusEnumArray[status] || '-';
        },
        activityTypeLabel(type) {
            const key = `label.cashback_activity_${type}`;
            const translated = this.$t(key);
            return translated !== key ? translated : String(type || '').replace(/_/g, ' ');
        },
        formatActivityAmount(amount) {
            const value = Number(amount || 0);
            const formatted = Math.abs(value).toFixed(2);
            if (value > 0) return `+${formatted}`;
            if (value < 0) return `-${formatted}`;
            return formatted;
        },
        loadActivities: function () {
            return this.$store
                .dispatch("cashback/activities", this.$route.params.id)
                .then((res) => {
                    this.activities = res?.data?.data || [];
                })
                .catch(() => {
                    this.activities = [];
                });
        },
        loadRegistrations: function () {
            return this.$store
                .dispatch("cashback/registrations", this.$route.params.id)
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
                .dispatch("cashback/show", this.$route.params.id)
                .then(() => Promise.all([this.loadActivities(), this.loadRegistrations()]))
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
