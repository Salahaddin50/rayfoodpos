<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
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
    },
    methods: {
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        show: function () {
            this.loading.isActive = true;
            this.$store
                .dispatch("cashback/show", this.$route.params.id)
                .then((res) => {
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response.data.message);
                });
        },
    },
};
</script>
