<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title flex items-center gap-2">
                    <i class="lab lab-notification lab-font-size-20"></i>
                    <span>{{ $t("menu.push_notifications") }}</span>
                </h3>
                <div class="text-xs text-gray-500 text-right">
                    <div>
                        <b class="text-heading">{{ customerTokenCount }}</b>
                        {{ $t("label.customer_pwa_devices") }}
                    </div>
                    <div>
                        <b class="text-heading">{{ adminDeviceCount }}</b>
                        {{ $t("label.admin_devices") }}
                    </div>
                </div>
            </div>
            <div class="db-card-body pt-0">
                <p class="text-sm text-gray-600 mb-4">
                    {{ $t("message.customer_app_push_help") }}
                </p>
                <div class="row">
                    <div class="col-12 sm:col-6">
                        <label class="db-field-title after:hidden">{{ $t("label.title") }}</label>
                        <input v-model="broadcastForm.title" type="text" class="db-field-control" maxlength="120" />
                    </div>
                    <div class="col-12 sm:col-6">
                        <label class="db-field-title after:hidden">{{ $t("label.open_url") }}</label>
                        <input v-model="broadcastForm.url" type="text" class="db-field-control" placeholder="/online" />
                    </div>
                    <div class="col-12">
                        <label class="db-field-title after:hidden">{{ $t("label.message") }}</label>
                        <textarea v-model="broadcastForm.description" class="db-field-control" rows="4" maxlength="500"></textarea>
                    </div>
                    <div class="col-12 flex flex-wrap gap-3 mt-2">
                        <button
                            type="button"
                            class="db-btn py-2 text-white bg-primary"
                            :disabled="sending"
                            @click.prevent="sendCustomerBroadcast"
                        >
                            <i class="lab lab-notification lab-font-size-16"></i>
                            <span>{{ $t("button.send_to_customers") }}</span>
                        </button>
                        <button
                            type="button"
                            class="db-btn py-2 text-white bg-emerald-600"
                            :disabled="sending"
                            @click.prevent="sendTestToThisDevice"
                        >
                            <i class="lab lab-notification lab-font-size-16"></i>
                            <span>{{ $t("button.send_test_to_this_device") }}</span>
                        </button>
                        <button
                            type="button"
                            class="db-btn py-2 text-white bg-gray-600"
                            :disabled="sending"
                            @click.prevent="loadCustomerTokenStats"
                        >
                            <i class="lab lab-refresh-line lab-font-size-16"></i>
                            <span>{{ $t("button.refresh") }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent.vue";
import alertService from "../../../services/alertService";

export default {
    name: "PushNotificationListComponent",
    components: {
        LoadingComponent,
    },
    data() {
        return {
            loading: { isActive: false },
            sending: false,
            customerTokenCount: 0,
            adminDeviceCount: 0,
            broadcastForm: {
                title: "",
                description: "",
                url: "/online",
            },
        };
    },
    mounted() {
        this.loadCustomerTokenStats();
    },
    methods: {
        loadCustomerTokenStats() {
            this.loading.isActive = true;
            this.$store.dispatch("notification/customerTokenStats").then((res) => {
                this.customerTokenCount = Number(res?.data?.customer_pwa_count ?? res?.data?.count ?? 0);
                this.adminDeviceCount = Number(res?.data?.admin_device_count ?? 0);
                this.loading.isActive = false;
            }).catch(() => {
                this.customerTokenCount = 0;
                this.adminDeviceCount = 0;
                this.loading.isActive = false;
            });
        },
        sendTestToThisDevice() {
            // Sends to the logged-in admin/staff token saved by THIS browser/PWA
            // (users.web_token) — proves push works on this device. It is NOT
            // a customer PWA broadcast.
            this.sending = true;
            this.loading.isActive = true;
            this.$store.dispatch("notification/testPush").then((res) => {
                this.sending = false;
                this.loading.isActive = false;
                alertService.success(res?.data?.message || this.$t("message.notification_sent"));
            }).catch((err) => {
                this.sending = false;
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || this.$t("message.notification_send_failed"));
            });
        },
        sendCustomerBroadcast() {
            if (!this.broadcastForm.title.trim() || !this.broadcastForm.description.trim()) {
                alertService.error(this.$t("message.fill_title_and_message"));
                return;
            }
            this.sending = true;
            this.loading.isActive = true;
            this.$store.dispatch("notification/broadcastCustomers", {
                title: this.broadcastForm.title.trim(),
                description: this.broadcastForm.description.trim(),
                url: (this.broadcastForm.url || "/online").trim(),
            }).then((res) => {
                this.sending = false;
                this.loading.isActive = false;
                alertService.success(res?.data?.message || this.$t("message.notification_sent"));
                this.loadCustomerTokenStats();
            }).catch((err) => {
                this.sending = false;
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || this.$t("message.notification_send_failed"));
            });
        },
    },
};
</script>
