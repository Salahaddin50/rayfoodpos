<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card db-tab-div active">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t("menu.cashbacks") }}</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent @click.prevent="handleSlide('cashback-filter')" />
                    <CashbackCreateComponent :props="props" v-if="permissionChecker('cashbacks_create')" />
                </div>
            </div>
            <div class="table-filter-div" id="cashback-filter">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchName" class="db-field-title after:hidden">{{
                                $t("label.name")
                                }}</label>
                            <input id="searchName" v-model="props.search.name" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStatus" class="db-field-title after:hidden">{{
                                $t("label.status")
                                }}</label>
                            <vue-select class="db-field-control f-b-custom-select" id="searchStatus"
                                v-model="props.search.status" :options="[
                                    { id: enums.statusEnum.ACTIVE, name: $t('label.active') },
                                    { id: enums.statusEnum.INACTIVE, name: $t('label.inactive') },
                                ]" label-by="name" value-by="id" :closeOnSelect="true" :searchable="true"
                                :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-search-line lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                                    <span>{{ $t("button.clear") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="db-table-responsive">
                <table class="db-table stripe" id="print" :dir="direction">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">{{ $t("label.name") }}</th>
                            <th class="db-table-head-th">{{ $t("label.cashback_percent") || "Cashback %" }}</th>
                            <th class="db-table-head-th">{{ $t("label.start_date") }}</th>
                            <th class="db-table-head-th">{{ $t("label.end_date") }}</th>
                            <th class="db-table-head-th">{{ $t("label.status") }}</th>
                            <th class="db-table-head-th hidden-print"
                                v-if="permissionChecker('cashbacks_show') || permissionChecker('cashbacks_edit') || permissionChecker('cashbacks_delete')">
                                {{ $t("label.action") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="cashbacks.length > 0">
                        <tr class="db-table-body-tr" v-for="cashback in cashbacks" :key="cashback">
                            <td class="db-table-body-td">
                                <div v-if="cashback.name.length < 40">{{ cashback.name }}</div>
                                <div v-else>{{ cashback.name.substring(0, 40) + ".." }}</div>
                            </td>
                            <td class="db-table-body-td">{{ cashback.flat_cashback_percent }}%</td>
                            <td class="db-table-body-td">{{ cashback.convert_start_date || '-' }}</td>
                            <td class="db-table-body-td">{{ cashback.convert_end_date || '-' }}</td>
                            <td class="db-table-body-td">
                                <span :class="statusClass(cashback.status)">
                                    {{ enums.statusEnumArray[cashback.status] }}
                                </span>
                            </td>
                            <td class="db-table-body-td hidden-print"
                                v-if="permissionChecker('cashbacks_show') || permissionChecker('cashbacks_edit') || permissionChecker('cashbacks_delete')">
                                <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                    <SmIconViewComponent :link="'admin.cashback.show'" :id="cashback.id"
                                        v-if="permissionChecker('cashbacks_show')" />
                                    <SmIconSidebarModalEditComponent @click="edit(cashback)"
                                        v-if="permissionChecker('cashbacks_edit')" />
                                    <SmIconDeleteComponent @click="destroy(cashback.id)"
                                        v-if="permissionChecker('cashbacks_delete')" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody class="db-table-body" v-else>
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td text-center" colspan="6">
                                <div class="p-4">
                                    <div class="max-w-[300px] mx-auto mt-2">
                                        <img class="w-full h-full" :src="ENV.API_URL + '/images/default/not-found.png'"
                                            alt="Not Found">
                                    </div>
                                    <span class="d-block mt-3 text-lg">{{ $t('message.no_data_available') }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
                v-if="cashbacks.length > 0">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>

        <div class="db-card mt-4">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t('label.cashback_branch_history') }}</h3>
                <input
                    v-model="historySearch"
                    type="search"
                    :placeholder="$t('button.search')"
                    class="db-field-control w-full sm:w-64"
                />
            </div>
            <div class="overflow-x-auto max-h-[480px]">
                <table v-if="filteredBranchActivities.length" class="w-full text-sm">
                    <thead class="bg-white sticky top-0">
                        <tr class="text-left text-gray-500 border-b">
                            <th class="px-4 py-2 font-medium">{{ $t('label.date') }}</th>
                            <th class="px-4 py-2 font-medium">{{ $t('label.whatsapp_number') }}</th>
                            <th class="px-4 py-2 font-medium">{{ $t('label.name') }}</th>
                            <th class="px-4 py-2 font-medium">{{ $t('label.type') }}</th>
                            <th class="px-4 py-2 font-medium">{{ $t('label.amount') }}</th>
                            <th class="px-4 py-2 font-medium">{{ $t('label.balance') }}</th>
                            <th class="px-4 py-2 font-medium">{{ $t('label.note') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="activity in filteredBranchActivities" :key="activity.id" class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ activity.created_at }}</td>
                            <td class="px-4 py-2 whitespace-nowrap text-gray-700">{{ activity.whatsapp || '-' }}</td>
                            <td class="px-4 py-2 text-gray-700">{{ activity.cashback_name || '-' }}</td>
                            <td class="px-4 py-2 capitalize">{{ activity.type }}</td>
                            <td class="px-4 py-2">{{ formatAmount(activity.amount) }}</td>
                            <td class="px-4 py-2">{{ Number(activity.balance_after || 0).toFixed(2) }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ activity.note || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="text-sm text-gray-500 px-4 py-6">{{ branchActivities.length ? $t('message.no_history_matches') : $t('message.no_cashback_activities') }}</p>
            </div>
        </div>
    </div>
</template>
<script>
import LoadingComponent from "../components/LoadingComponent";
import CashbackCreateComponent from "./CashbackCreateComponent";
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import statusEnum from "../../../enums/modules/statusEnum";
import TableLimitComponent from "../components/TableLimitComponent";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent";
import SmIconSidebarModalEditComponent from "../components/buttons/SmIconSidebarModalEditComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import displayModeEnum from "../../../enums/modules/displayModeEnum";
import ENV from "../../../config/env";

export default {
    name: "CashbackListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        CashbackCreateComponent,
        LoadingComponent,
        SmIconDeleteComponent,
        SmIconSidebarModalEditComponent,
        FilterComponent,
        SmIconViewComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            branchActivities: [],
            historySearch: '',
            enums: {
                statusEnum: statusEnum,
                statusEnumArray: {
                    [statusEnum.ACTIVE]: this.$t("label.active"),
                    [statusEnum.INACTIVE]: this.$t("label.inactive"),
                },
            },
            props: {
                form: {
                    name: "",
                    description: "",
                    cashback_percent: "",
                    min_redeem_amount: "",
                    status: statusEnum.ACTIVE,
                    start_date: "",
                    end_date: "",
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                    name: "",
                    status: null,
                },
            },
            ENV: ENV
        };
    },
    mounted() {
        this.list();
        this.loadBranchActivities();
    },
    computed: {
        cashbacks: function () {
            return this.$store.getters["cashback/lists"];
        },
        pagination: function () {
            return this.$store.getters["cashback/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["cashback/page"];
        },
        direction: function () {
            return this.$store.getters['frontendLanguage/show'].display_mode === displayModeEnum.RTL ? 'rtl' : 'ltr';
        },
        filteredBranchActivities: function () {
            const needle = String(this.historySearch || '').trim().toLowerCase();
            if (!needle) return this.branchActivities;
            return this.branchActivities.filter((activity) => {
                return [activity.created_at, activity.whatsapp, activity.cashback_name, activity.type, activity.amount, activity.balance_after, activity.note, activity.source]
                    .map((value) => String(value ?? '').toLowerCase())
                    .join(' ')
                    .includes(needle);
            });
        },
    },
    methods: {
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        handleSlide: function (id) {
            return appService.handleSlide(id);
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.name = "";
            this.props.search.status = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("cashback/lists", this.props.search).then((res) => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        edit: function (cashback) {
            appService.sideDrawerShow();
            this.loading.isActive = true;
            this.$store
                .dispatch("cashback/edit", cashback.id)
                .then((res) => {
                    this.loading.isActive = false;
                    this.props.errors = {};
                    this.props.form = {
                        name: cashback.name,
                        description: cashback.description,
                        cashback_percent: cashback.cashback_percent,
                        min_redeem_amount: cashback.min_redeem_amount,
                        status: cashback.status,
                        start_date: cashback.start_date,
                        end_date: cashback.end_date,
                    };
                })
                .catch((err) => {
                    alertService.error(err.response.data.message);
                });
        },
        formatAmount: function (amount) {
            const value = Number(amount || 0);
            const formatted = Math.abs(value).toFixed(2);
            if (value > 0) return '+' + formatted;
            if (value < 0) return '-' + formatted;
            return formatted;
        },
        loadBranchActivities: function () {
            this.$store.dispatch('cashback/branchActivities').then((res) => {
                this.branchActivities = res?.data?.data || [];
            }).catch(() => {
                this.branchActivities = [];
            });
        },
        destroy: function (id) {
            appService
                .destroyConfirmation()
                .then((res) => {
                    try {
                        this.loading.isActive = true;
                        this.$store
                            .dispatch("cashback/destroy", { id: id, search: this.props.search })
                            .then((res) => {
                                this.loading.isActive = false;
                                alertService.successFlip(null, this.$t("menu.cashbacks"));
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                                alertService.error(err.response.data.message);
                            });
                    } catch (err) {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    }
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
    },
};
</script>
<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>
