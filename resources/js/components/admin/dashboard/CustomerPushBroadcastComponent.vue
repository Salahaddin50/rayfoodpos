<template>
    <div v-if="canBroadcast" class="db-card mb-8">
        <div class="db-card-header border-none">
            <h3 class="db-card-title flex items-center gap-2">
                <i class="lab lab-notification lab-font-size-20"></i>
                <span>{{ $t("label.customer_app_push") || "Customer app push" }}</span>
            </h3>
            <div class="text-xs text-gray-500">
                <b class="text-heading">{{ customerTokenCount }}</b>
                {{ $t("label.devices_registered") || "device(s) registered" }}
            </div>
        </div>
        <div class="db-card-body pt-0">
            <p class="text-sm text-gray-600 mb-4">
                {{ $t("message.customer_app_push_help") || "Send a notification to customers who installed the app and allowed notifications." }}
            </p>
            <div class="row">
                <div class="col-12 sm:col-6">
                    <label class="db-field-title after:hidden">{{ $t("label.title") || "Title" }}</label>
                    <input v-model="broadcastForm.title" type="text" class="db-field-control" maxlength="120" />
                </div>
                <div class="col-12 sm:col-6">
                    <label class="db-field-title after:hidden">{{ $t("label.url") || "Open URL" }}</label>
                    <input v-model="broadcastForm.url" type="text" class="db-field-control" placeholder="/online" />
                </div>
                <div class="col-12">
                    <label class="db-field-title after:hidden">{{ $t("label.message") || "Message" }}</label>
                    <textarea v-model="broadcastForm.description" class="db-field-control" rows="3" maxlength="500"></textarea>
                </div>
                <div class="col-12 flex flex-wrap gap-3 mt-2">
                    <button
                        type="button"
                        class="db-btn py-2 text-white bg-primary"
                        :disabled="sending"
                        @click.prevent="sendCustomerBroadcast"
                    >
                        <i class="lab lab-notification lab-font-size-16"></i>
                        <span>{{ $t("button.send_to_customers") || "Send to customers" }}</span>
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
</template>

<script>
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "CustomerPushBroadcastComponent",
    data() {
        return {
            sending: false,
            customerTokenCount: 0,
            broadcastForm: {
                title: "",
                description: "",
                url: "/online",
            },
        };
    },
    computed: {
        canBroadcast() {
            return appService.permissionChecker("settings") || appService.permissionChecker("dashboard");
        },
    },
    mounted() {
        if (this.canBroadcast) {
            this.loadCustomerTokenStats();
        }
    },
    methods: {
        loadCustomerTokenStats() {
            this.$store.dispatch("notification/customerTokenStats").then((res) => {
                this.customerTokenCount = Number(res?.data?.count || 0);
            }).catch(() => {
                this.customerTokenCount = 0;
            });
        },
        sendCustomerBroadcast() {
            if (!this.broadcastForm.title.trim() || !this.broadcastForm.description.trim()) {
                alertService.error(this.$t("message.fill_title_and_message") || "Please enter a title and message.");
                return;
            }
            this.sending = true;
            this.$store.dispatch("notification/broadcastCustomers", {
                title: this.broadcastForm.title.trim(),
                description: this.broadcastForm.description.trim(),
                url: (this.broadcastForm.url || "/online").trim(),
            }).then((res) => {
                this.sending = false;
                alertService.success(res?.data?.message || "Notification sent.");
                this.loadCustomerTokenStats();
            }).catch((err) => {
                this.sending = false;
                alertService.error(err?.response?.data?.message || "Failed to send notification.");
            });
        },
    },
};
</script>
