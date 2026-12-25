<template>
    <section class="pt-8 pb-16 min-h-[70vh]">
        <div class="container max-w-[420px]">
            <div class="rounded-2xl shadow-xs bg-white p-5 sm:p-6">
                <h2 class="text-center text-[22px] font-semibold text-heading mb-2">
                    {{ $t('label.customer_account') }}
                </h2>
                <p class="text-center text-sm text-paragraph mb-5">
                    {{ $t('message.checkout_account_intro') }}
                </p>

                <div v-if="errorMessage" class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-3 py-2 mb-4">
                    {{ errorMessage }}
                </div>

                <div class="grid grid-cols-2 gap-2 mb-5">
                    <button type="button" @click="mode = 'signin'"
                        class="h-11 rounded-3xl text-sm font-medium border"
                        :class="mode === 'signin' ? 'bg-primary text-white border-primary' : 'bg-white text-heading border-gray-200'">
                        {{ $t('button.sign_in') }}
                    </button>
                    <button type="button" @click="mode = 'signup'"
                        class="h-11 rounded-3xl text-sm font-medium border"
                        :class="mode === 'signup' ? 'bg-primary text-white border-primary' : 'bg-white text-heading border-gray-200'">
                        {{ $t('button.sign_up') }}
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="text-sm font-medium text-heading block mb-1">{{ $t('label.whatsapp_number') }}</label>
                        <div class="flex gap-2">
                            <select v-model="prefix" class="w-[100px] h-12 text-sm rounded-lg border border-[#D9DBE9] px-2">
                                <option value="+994">+994</option>
                            </select>
                            <input v-model="number" type="tel" inputmode="numeric" maxlength="12" placeholder="50xxxxxxx"
                                class="flex-1 h-12 rounded-lg border border-[#D9DBE9] px-4 text-heading" required>
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium text-heading block mb-1">{{ $t('label.redeem_pin') }}</label>
                        <input v-model="pin" type="password" inputmode="numeric" maxlength="4" placeholder="••••"
                            class="redeem-pin-input w-full" required>
                    </div>

                    <div v-if="mode === 'signup'">
                        <label class="text-sm font-medium text-heading block mb-1">{{ $t('label.repeat_pin') }}</label>
                        <input v-model="pinConfirmation" type="password" inputmode="numeric" maxlength="4" placeholder="••••"
                            class="redeem-pin-input w-full" required>
                    </div>

                    <button type="submit" :disabled="loading"
                        class="w-full h-12 rounded-3xl text-white bg-primary font-medium disabled:opacity-50">
                        {{ loading ? $t('button.loading') : (mode === 'signup' ? $t('button.sign_up') : $t('button.sign_in')) }}
                    </button>
                </form>

                <button type="button" @click="continueWithoutSignIn" :disabled="loading"
                    class="w-full h-12 mt-3 rounded-3xl border border-gray-200 text-heading font-medium">
                    {{ $t('button.continue_without_sign_in') }}
                </button>
            </div>
        </div>
    </section>
</template>

<script>
import axios from 'axios';
import { isCustomerSignedIn, saveCustomerSession } from '../../services/customerSession';

export default {
    name: 'CustomerAccountComponent',
    data() {
        return {
            mode: 'signin',
            prefix: '+994',
            number: '',
            pin: '',
            pinConfirmation: '',
            branchId: null,
            loading: false,
            errorMessage: '',
        };
    },
    mounted() {
        if (isCustomerSignedIn()) {
            this.goToCheckout();
            return;
        }
        this.resolveBranch();
    },
    methods: {
        checkoutTarget(guest) {
            const query = guest ? { guest: '1' } : {};
            if (this.$route.name === 'table.account') {
                return { name: 'table.checkout', params: { slug: this.$route.params.slug }, query };
            }
            return { name: 'online.checkout', params: { branchId: this.$route.params.branchId }, query };
        },
        goToCheckout(guest) {
            this.$router.replace(this.checkoutTarget(!!guest));
        },
        continueWithoutSignIn() {
            this.goToCheckout(true);
        },
        resolveBranch() {
            if (this.$route.name === 'online.account') {
                this.branchId = Number(this.$route.params.branchId) || null;
                return;
            }
            const table = this.$store.getters['tableCart/table'];
            if (table && table.branch_id) {
                this.branchId = Number(table.branch_id);
                return;
            }
            this.$store.dispatch('tableDiningTable/show', this.$route.params.slug).then((res) => {
                const data = res?.data?.data || {};
                this.branchId = Number(data.branch_id) || null;
                if (data.id) {
                    this.$store.dispatch('tableCart/initTable', data).catch(() => {});
                }
            }).catch(() => {
                this.errorMessage = this.$t('message.something_went_wrong');
            });
        },
        submit() {
            this.errorMessage = '';
            const phone = this.prefix + String(this.number || '').replace(/\D/g, '');
            const pin = String(this.pin || '').replace(/\D/g, '');
            if (!this.branchId) {
                this.errorMessage = this.$t('message.branch_required');
                return;
            }
            if (!/^[0-9]{4}$/.test(pin)) {
                this.errorMessage = this.$t('message.enter_redeem_pin');
                return;
            }
            if (this.mode === 'signup' && pin !== String(this.pinConfirmation || '').replace(/\D/g, '')) {
                this.errorMessage = this.$t('message.pin_mismatch');
                return;
            }

            const payload = {
                phone,
                branch_id: this.branchId,
                pin,
            };
            if (this.mode === 'signup') {
                payload.pin_confirmation = String(this.pinConfirmation || '').replace(/\D/g, '');
            }

            this.loading = true;
            const url = this.mode === 'signup' ? 'frontend/customer/signup' : 'frontend/customer/signin';
            axios.post(url, payload).then((res) => {
                saveCustomerSession(res.data.data);
                window.dispatchEvent(new Event('customer-session-changed'));
                this.loading = false;
                this.goToCheckout(false);
            }).catch((error) => {
                this.loading = false;
                const data = error?.response?.data;
                this.errorMessage = data?.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data?.message || this.$t('message.something_went_wrong'));
            });
        },
    },
};
</script>
