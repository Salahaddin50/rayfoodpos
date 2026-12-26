<template>
    <div class="row">
        <div class="col-12">
            <BreadcrumbComponent />
        </div>
        <div class="col-12">
            <div class="db-card">
                <div class="db-card-header border-none">
                    <h3 class="db-card-title">{{ $t("menu.banners") }}</h3>
                </div>
                <div class="p-4 sm:p-5">
                    <p class="text-sm text-paragraph mb-4">{{ $t("message.banner_help") }}</p>
                    <form v-if="canSave" class="row mb-6" @submit.prevent="save">
                        <div class="col-12 sm:col-6">
                            <label class="db-field-title required">{{ $t("label.name") }}</label>
                            <input v-model="form.title" type="text" class="db-field-control" required>
                        </div>
                        <div class="col-12 sm:col-6">
                            <label class="db-field-title">{{ $t("label.link") }}</label>
                            <input v-model="form.link" type="text" class="db-field-control" placeholder="https://">
                        </div>
                        <div class="col-12 sm:col-4">
                            <label class="db-field-title">{{ $t("label.sort") }}</label>
                            <input v-model="form.sort" type="number" min="0" class="db-field-control">
                        </div>
                        <div class="col-12 sm:col-4">
                            <label class="db-field-title required">{{ $t("label.status") }}</label>
                            <select v-model="form.status" class="db-field-control">
                                <option :value="5">{{ $t("label.active") }}</option>
                                <option :value="10">{{ $t("label.inactive") }}</option>
                            </select>
                        </div>
                        <div class="col-12 sm:col-4">
                            <label class="db-field-title" :class="{ required: !editingId }">{{ $t("label.image") }}</label>
                            <input type="file" accept="image/png,image/jpeg,image/webp" class="db-field-control" @change="pickImage">
                        </div>
                        <div class="col-12 flex flex-wrap gap-3 mt-2">
                            <button class="db-btn py-2 text-white bg-primary" type="submit">
                                {{ editingId ? $t("button.update") : $t("button.add_banner") }}
                            </button>
                            <button v-if="editingId" class="db-btn py-2 text-white bg-gray-600" type="button" @click="resetForm">
                                {{ $t("button.cancel") }}
                            </button>
                        </div>
                        <p v-if="error" class="col-12 text-sm text-red-600 mt-2">{{ error }}</p>
                    </form>

                    <div class="db-table-responsive">
                        <table class="db-table stripe">
                            <thead class="db-table-head">
                                <tr class="db-table-head-tr">
                                    <th class="db-table-head-th">{{ $t("label.image") }}</th>
                                    <th class="db-table-head-th">{{ $t("label.name") }}</th>
                                    <th class="db-table-head-th">{{ $t("label.sort") }}</th>
                                    <th class="db-table-head-th">{{ $t("label.status") }}</th>
                                    <th class="db-table-head-th">{{ $t("label.action") }}</th>
                                </tr>
                            </thead>
                            <tbody class="db-table-body">
                                <tr v-for="banner in banners" :key="banner.id" class="db-table-body-tr">
                                    <td class="db-table-body-td">
                                        <img v-if="banner.image" :src="banner.image" alt="banner" class="h-12 rounded">
                                    </td>
                                    <td class="db-table-body-td">{{ banner.title }}</td>
                                    <td class="db-table-body-td">{{ banner.sort }}</td>
                                    <td class="db-table-body-td">{{ banner.status === 5 ? $t("label.active") : $t("label.inactive") }}</td>
                                    <td class="db-table-body-td">
                                        <button v-if="permissionChecker('banners_edit')" type="button" class="text-primary mr-3" @click="edit(banner)">
                                            {{ $t("button.edit") }}
                                        </button>
                                        <button v-if="permissionChecker('banners_delete')" type="button" class="text-red-600" @click="remove(banner.id)">
                                            {{ $t("button.delete") }}
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="banners.length === 0">
                                    <td class="db-table-body-td" colspan="5">{{ $t("message.no_data_available") }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import BreadcrumbComponent from "../components/BreadcrumbComponent";
import appService from "../../../services/appService";

export default {
    name: "BannerComponent",
    components: { BreadcrumbComponent },
    data() {
        return {
            editingId: null,
            image: null,
            error: "",
            form: {
                title: "",
                link: "",
                sort: 0,
                status: 5,
            },
        };
    },
    computed: {
        banners() {
            return this.$store.getters["appBanner/lists"];
        },
        canSave() {
            return this.editingId
                ? this.permissionChecker("banners_edit")
                : this.permissionChecker("banners_create");
        },
    },
    mounted() {
        this.$store.dispatch("appBanner/lists");
    },
    methods: {
        permissionChecker(name) {
            return appService.permissionChecker(name);
        },
        pickImage(event) {
            this.image = event.target.files[0] || null;
        },
        resetForm() {
            this.editingId = null;
            this.image = null;
            this.error = "";
            this.form = { title: "", link: "", sort: 0, status: 5 };
        },
        edit(banner) {
            this.editingId = banner.id;
            this.image = null;
            this.error = "";
            this.form = {
                title: banner.title,
                link: banner.link || "",
                sort: banner.sort || 0,
                status: banner.status,
            };
        },
        save() {
            if (!this.editingId && !this.image) {
                this.error = this.$t("message.banner_image_required");
                return;
            }
            const form = new FormData();
            form.append("title", this.form.title);
            form.append("link", this.form.link || "");
            form.append("sort", this.form.sort || 0);
            form.append("status", this.form.status);
            if (this.image) form.append("image", this.image);
            this.error = "";
            this.$store.dispatch("appBanner/save", { id: this.editingId, form }).then(() => {
                this.resetForm();
            }).catch((err) => {
                this.error = err.response?.data?.message || this.$t("message.something_went_wrong");
            });
        },
        remove(id) {
            this.$store.dispatch("appBanner/destroy", id).catch((err) => {
                this.error = err.response?.data?.message || this.$t("message.something_went_wrong");
            });
        },
    },
};
</script>
