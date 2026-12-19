<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title flex items-center gap-2">
                    <i class="lab lab-customers lab-font-size-20"></i>
                    <span>{{ $t("menu.online_users") }}</span>
                </h3>
                <div class="db-card-filter">
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="text-xs text-gray-500" v-if="branch && branch.name">
                            {{ $t("label.branch") }}: <b class="font-medium">{{ branch.name }}</b>
                        </div>
                        <div class="flex items-center gap-2">
                            <input 
                                v-model="searchPhone" 
                                type="text" 
                                class="db-field-control" 
                                :placeholder="$t('label.search_phone_number') || 'Search phone number...'"
                                style="min-width: 200px;"
                                @input="filterRows" />
                            <button v-if="searchPhone" class="db-btn py-2 text-white bg-gray-600" @click.prevent="clearSearch">
                                <i class="lab lab-close lab-font-size-16"></i>
                            </button>
                        </div>
                        <div class="dropdown-group">
                            <ExportComponent />
                            <div class="dropdown-list db-card-filter-dropdown-list transition-all duration-300 scale-y-0 origin-top">
                                <ExcelComponent :method="xls" />
                            </div>
                        </div>
                        <button class="db-btn py-2 text-white bg-green-600" @click.prevent="exportContacts">
                            <i class="lab lab-phone lab-font-size-16"></i>
                            <span>{{ $t("button.export_contacts") || "Export Contacts" }}</span>
                        </button>
                        <div class="dropdown-group">
                            <ImportComponent />
                            <div class="dropdown-list db-card-filter-dropdown-list transition-all duration-300 scale-y-0 origin-top">
                                <SampleFileComponent @click="downloadSample" />
                                <UploadFileComponent :dataModal="'onlineUserUpload'" @click="uploadModal('#onlineUserUpload')" />
                            </div>
                        </div>
                        <button
                            v-if="permissionChecker('online_users_delete') && selectedIds.length > 0"
                            class="db-btn py-2 text-white bg-red-600"
                            @click.prevent="destroySelected"
                        >
                            <i class="lab lab-trash lab-font-size-16"></i>
                            <span>{{ $t("button.delete") }} ({{ selectedIds.length }})</span>
                        </button>
                        <button class="db-btn py-2 text-white bg-primary" @click.prevent="list()">
                            <i class="lab lab-refresh-line lab-font-size-16"></i>
                            <span>{{ $t("button.refresh") }}</span>
                        </button>
                        <button v-if="permissionChecker('online_users_create')" class="db-btn py-2 text-white bg-primary" @click.prevent="openCreate">
                            <i class="lab lab-add-circle-line lab-font-size-16"></i>
                            <span>{{ $t("button.add") }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th w-10 hidden-print" v-if="permissionChecker('online_users_delete')">
                                <input
                                    type="checkbox"
                                    class="w-4 h-4 cursor-pointer accent-primary"
                                    :checked="allFilteredSelected"
                                    :ref="setSelectAllIndeterminate"
                                    @change="toggleSelectAll"
                                />
                            </th>
                            <th class="db-table-head-th">{{ $t("label.whatsapp_number") }}</th>
                            <th class="db-table-head-th">{{ $t("label.location") }}</th>
                            <th class="db-table-head-th">{{ $t("menu.campaigns") }}</th>
                            <th class="db-table-head-th">{{ $t("label.campaign_status") || "Campaign Status" }}</th>
                            <th class="db-table-head-th">{{ $t("menu.cashbacks") }}</th>
                            <th class="db-table-head-th">{{ $t("label.cashback_status") || "Cashback Status" }}</th>
                            <th class="db-table-head-th">{{ $t("label.last_order") }}</th>
                            <th class="db-table-head-th hidden-print" v-if="permissionChecker('online_users_edit') || permissionChecker('online_users_delete')">
                                {{ $t("label.action") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="filteredRows.length > 0">
                        <tr class="db-table-body-tr" v-for="row in filteredRows" :key="row.id">
                            <td class="db-table-body-td hidden-print" v-if="permissionChecker('online_users_delete')">
                                <input
                                    type="checkbox"
                                    class="w-4 h-4 cursor-pointer accent-primary"
                                    :value="row.id"
                                    :checked="isSelected(row.id)"
                                    @change="toggleSelect(row.id)"
                                />
                            </td>
                            <td class="db-table-body-td">
                                <span dir="ltr">{{ row.whatsapp }}</span>
                            </td>
                            <td class="db-table-body-td">
                                {{ row.location }}
                            </td>
                            <td class="db-table-body-td">
                                <span v-if="row.campaign_name" class="text-primary font-medium">{{ row.campaign_name }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="db-table-body-td">
                                <div v-if="row.campaign_progress" class="flex items-center gap-2">
                                    <span v-if="row.campaign_progress.type === 'percentage'" class="text-sm text-blue-600">
                                        {{ row.campaign_progress.discount_value }}% {{ $t("label.off") || "off" }}
                                    </span>
                                    <span v-else-if="row.campaign_progress.type === 'item'" class="text-sm">
                                        <span v-if="row.campaign_progress.is_completed" class="text-green-600 font-medium">
                                            ✓ {{ $t("label.completed") || "Completed" }}
                                        </span>
                                        <span v-else class="text-gray-700">
                                            {{ row.campaign_progress.current_progress || 0 }} / {{ row.campaign_progress.required_purchases || 0 }}
                                        </span>
                                    </span>
                                    <button 
                                        v-if="permissionChecker('online_users_edit') && row.campaign_progress" 
                                        class="text-xs text-blue-600 hover:text-blue-800 underline"
                                        @click="openCampaignStatusModal(row)"
                                    >
                                        {{ $t("button.manage") }}
                                    </button>
                                </div>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="db-table-body-td">
                                <span v-if="row.cashback_name" class="text-primary font-medium">{{ row.cashback_name }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="db-table-body-td">
                                <div v-if="row.cashback_progress" class="flex items-center gap-2">
                                    <span class="text-sm text-gray-700">
                                        {{ formatBalance(row.cashback_progress.balance) }}
                                    </span>
                                    <span
                                        :class="row.cashback_progress.status === statusEnum.ACTIVE ? 'text-green-600' : 'text-gray-500'"
                                        class="text-xs font-medium"
                                    >
                                        {{ row.cashback_progress.status === statusEnum.ACTIVE ? ($t("label.active") || "Active") : ($t("label.inactive") || "Inactive") }}
                                    </span>
                                    <button
                                        v-if="permissionChecker('online_users_edit')"
                                        class="text-xs text-blue-600 hover:text-blue-800 underline"
                                        @click="openCashbackStatusModal(row)"
                                    >
                                        {{ $t("button.manage") }}
                                    </button>
                                </div>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="db-table-body-td">
                                {{ row.last_order_at }}
                            </td>
                            <td class="db-table-body-td hidden-print" v-if="permissionChecker('online_users_edit') || permissionChecker('online_users_delete')">
                                <div class="flex justify-start items-center gap-1.5">
                                    <SmIconModalEditComponent v-if="permissionChecker('online_users_edit')" @click="openEdit(row)" />
                                    <SmIconDeleteComponent v-if="permissionChecker('online_users_delete')" @click="destroy(row.id)" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody class="db-table-body" v-else>
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td text-center" :colspan="emptyColspan">
                                <div class="p-4">
                                    {{ $t("message.no_data_available") }}
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <OnlineUserUploadComponent v-on:list="list" />

    <!-- Create modal -->
    <div ref="createModal" class="modal ff-modal">
        <div class="modal-dialog max-w-[520px] p-0">
            <div class="modal-header p-4 border-b">
                <h3 class="text-base font-medium">{{ $t("button.add") }}</h3>
                <button class="modal-close" @click.prevent="closeCreate">
                    <i class="fa-regular fa-circle-xmark"></i>
                </button>
            </div>
            <div class="modal-body p-4">
                <form @submit.prevent="save">
                    <div class="row">
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("label.whatsapp_number") }}</label>
                            <input v-model="form.whatsapp" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("label.location") }}</label>
                            <input v-model="form.location" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("menu.campaigns") }}</label>
                            <vue-select class="db-field-control f-b-custom-select" 
                                v-model="form.campaign_id" 
                                :options="campaignsWithNone" 
                                label-by="name" 
                                value-by="id" 
                                :closeOnSelect="true" 
                                :searchable="true" 
                                :clearOnClose="true" 
                                placeholder="Select Campaign" 
                                search-placeholder="Search..." />
                        </div>
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("menu.cashbacks") }}</label>
                            <vue-select class="db-field-control f-b-custom-select"
                                v-model="form.cashback_id"
                                :options="cashbacksWithNone"
                                label-by="name"
                                value-by="id"
                                :closeOnSelect="true"
                                :searchable="true"
                                :clearOnClose="true"
                                placeholder="Select Cashback"
                                search-placeholder="Search..." />
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary" type="submit">
                                    <span>{{ $t("button.save") }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" type="button" @click.prevent="closeCreate">
                                    <span>{{ $t("button.cancel") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit modal -->
    <div ref="editModal" class="modal ff-modal">
        <div class="modal-dialog max-w-[520px] p-0">
            <div class="modal-header p-4 border-b">
                <h3 class="text-base font-medium">{{ $t("button.edit") }}</h3>
                <button class="modal-close" @click.prevent="closeEdit">
                    <i class="fa-regular fa-circle-xmark"></i>
                </button>
            </div>
            <div class="modal-body p-4">
                <form @submit.prevent="update">
                    <div class="row">
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("label.whatsapp_number") }}</label>
                            <input v-model="editForm.whatsapp" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("label.location") }}</label>
                            <input v-model="editForm.location" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("menu.campaigns") }}</label>
                            <vue-select class="db-field-control f-b-custom-select" 
                                v-model="editForm.campaign_id" 
                                :options="campaignsWithNone" 
                                label-by="name" 
                                value-by="id" 
                                :closeOnSelect="true" 
                                :searchable="true" 
                                :clearOnClose="true" 
                                placeholder="Select Campaign" 
                                search-placeholder="Search..." />
                        </div>
                        <div class="col-12">
                            <label class="db-field-title after:hidden">{{ $t("menu.cashbacks") }}</label>
                            <vue-select class="db-field-control f-b-custom-select"
                                v-model="editForm.cashback_id"
                                :options="cashbacksWithNone"
                                label-by="name"
                                value-by="id"
                                :closeOnSelect="true"
                                :searchable="true"
                                :clearOnClose="true"
                                placeholder="Select Cashback"
                                search-placeholder="Search..." />
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary" type="submit">
                                    <span>{{ $t("button.update") }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" type="button" @click.prevent="closeEdit">
                                    <span>{{ $t("button.cancel") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Cashback Status Modal -->
    <div ref="cashbackStatusModal" class="modal ff-modal">
        <div class="modal-dialog max-w-[600px] p-0">
            <div class="modal-header p-4 border-b">
                <h3 class="text-base font-medium">{{ $t("label.cashback_status") || "Cashback Status" }}</h3>
                <button class="modal-close" @click.prevent="closeCashbackStatusModal">
                    <i class="fa-regular fa-circle-xmark"></i>
                </button>
            </div>
            <div class="modal-body p-4" v-if="selectedCashbackUser">
                <div class="mb-4">
                    <p class="text-sm text-gray-600 mb-2">
                        <strong>{{ $t("label.whatsapp_number") }}:</strong> {{ selectedCashbackUser.whatsapp }}
                    </p>
                    <p class="text-sm text-gray-600 mb-2">
                        <strong>{{ $t("menu.cashbacks") }}:</strong> {{ selectedCashbackUser.cashback_name || '-' }}
                    </p>
                    <p v-if="selectedCashbackUser.cashback_joined_at" class="text-sm text-gray-600 mb-4">
                        <strong>{{ $t("label.joined_at") || "Joined At" }}:</strong> {{ selectedCashbackUser.cashback_joined_at }}
                    </p>
                    <p class="text-sm text-gray-600 mb-4">
                        <strong>{{ $t("label.redeem_pin") }}:</strong>
                        {{ selectedCashbackUser.has_redeem_pin ? "✓ " + ($t("label.active") || "Set") : ($t("label.inactive") || "Not set") }}
                    </p>
                </div>

                <div v-if="selectedCashbackUser.cashback_progress" class="space-y-4">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-blue-900">
                            {{ selectedCashbackUser.cashback_progress.cashback_percent }}% {{ $t("label.cashback_percent") || "Cashback" }}
                        </p>
                        <p class="text-sm text-blue-700 mt-1">
                            {{ $t("label.cashback_balance") || "Balance" }}: {{ formatBalance(selectedCashbackUser.cashback_progress.balance) }}
                        </p>
                        <p class="text-sm text-blue-700 mt-1">
                            {{ $t("message.cashback_min_redeem_status", { amount: formatBalance(selectedCashbackUser.cashback_progress.min_redeem_amount) }) }}
                        </p>
                        <p class="text-sm text-blue-700 mt-1">
                            {{ $t("message.cashback_claim_any_branch") }}
                        </p>
                        <p class="text-sm mt-1"
                            :class="selectedCashbackUser.cashback_progress.status === statusEnum.ACTIVE ? 'text-green-700' : 'text-gray-600'">
                            {{ $t("label.status") }}:
                            {{ selectedCashbackUser.cashback_progress.status === statusEnum.ACTIVE ? ($t("label.active") || "Active") : ($t("label.inactive") || "Inactive") }}
                        </p>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <label class="text-sm font-medium text-gray-900 mb-2 block">
                            {{ $t("label.cashback_balance") || "Cashback Balance" }}
                        </label>
                        <div class="flex items-center gap-3">
                            <input
                                type="number"
                                v-model.number="adjustCashbackBalance"
                                :min="0"
                                step="0.01"
                                class="db-field-control flex-1"
                            />
                            <button
                                class="db-btn py-2 text-white bg-blue-600"
                                type="button"
                                @click.prevent="adjustCashbackBalanceAction"
                                :disabled="adjustCashbackBalance === null || adjustCashbackBalance < 0"
                            >
                                <span>{{ $t("button.set") || "Set" }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="border border-gray-200 rounded-lg overflow-hidden">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-200">
                            <h4 class="text-sm font-medium text-gray-900">
                                {{ $t("label.cashback_activities") || "Cashback Activities" }}
                            </h4>
                        </div>
                        <div class="max-h-56 overflow-y-auto">
                            <table v-if="cashbackActivities.length" class="w-full text-xs">
                                <thead class="bg-white sticky top-0">
                                    <tr class="text-left text-gray-500 border-b">
                                        <th class="px-3 py-2 font-medium">{{ $t("label.date") || "Date" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.type") || "Type" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.amount") || "Amount" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.balance") || "Balance" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.note") || "Note" }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="activity in cashbackActivities"
                                        :key="activity.id"
                                        class="border-b border-gray-100 last:border-0"
                                    >
                                        <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ activity.created_at }}</td>
                                        <td class="px-3 py-2">
                                            <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize">
                                                {{ activityTypeLabel(activity.type) }}
                                            </span>
                                        </td>
                                        <td
                                            class="px-3 py-2 font-medium whitespace-nowrap"
                                            :class="activity.amount > 0 ? 'text-green-600' : (activity.amount < 0 ? 'text-red-600' : 'text-gray-600')"
                                        >
                                            {{ formatActivityAmount(activity.amount) }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-gray-700">
                                            {{ formatBalance(activity.balance_after) }}
                                        </td>
                                        <td class="px-3 py-2 text-gray-500">{{ activity.note || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p v-else class="text-xs text-gray-500 text-center py-4 px-3">
                                {{ $t("message.no_cashback_activities") || "No cashback activities yet." }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3 mt-6">
                    <button
                        v-if="selectedCashbackUser.cashback_progress && selectedCashbackUser.cashback_progress.status !== statusEnum.ACTIVE"
                        class="db-btn py-2 text-white bg-green-600"
                        type="button"
                        @click.prevent="activateCashback"
                    >
                        <span>{{ $t("button.activate_cashback") || "Activate" }}</span>
                    </button>
                    <button
                        v-if="selectedCashbackUser.cashback_progress && selectedCashbackUser.cashback_progress.status === statusEnum.ACTIVE"
                        class="db-btn py-2 text-white bg-yellow-600"
                        type="button"
                        @click.prevent="deactivateCashback"
                    >
                        <span>{{ $t("button.deactivate_cashback") || "Deactivate" }}</span>
                    </button>
                    <button
                        v-if="selectedCashbackUser.cashback_id"
                        class="db-btn py-2 text-white bg-yellow-600"
                        type="button"
                        @click.prevent="resetCashbackBalance"
                    >
                        <span>{{ $t("button.reset_cashback") || "Reset Balance" }}</span>
                    </button>
                    <button
                        v-if="selectedCashbackUser.cashback_id"
                        class="db-btn py-2 text-white bg-red-600"
                        type="button"
                        @click.prevent="removeCashback"
                    >
                        <span>{{ $t("button.remove_cashback") || "Remove Cashback" }}</span>
                    </button>
                    <button
                        v-if="selectedCashbackUser.has_redeem_pin"
                        class="db-btn py-2 text-white bg-slate-600"
                        type="button"
                        @click.prevent="resetRedeemPinAction('cashback')"
                    >
                        <span>{{ $t("button.reset_redeem_pin") }}</span>
                    </button>
                    <button class="db-btn py-2 text-white bg-gray-600" type="button" @click.prevent="closeCashbackStatusModal">
                        <span>{{ $t("button.close") }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Campaign Status Modal -->
    <div ref="campaignStatusModal" class="modal ff-modal">
        <div class="modal-dialog max-w-[600px] p-0">
            <div class="modal-header p-4 border-b">
                <h3 class="text-base font-medium">{{ $t("label.campaign_status") || "Campaign Status" }}</h3>
                <button class="modal-close" @click.prevent="closeCampaignStatusModal">
                    <i class="fa-regular fa-circle-xmark"></i>
                </button>
            </div>
            <div class="modal-body p-4" v-if="selectedCampaignUser">
                <div class="mb-4">
                    <p class="text-sm text-gray-600 mb-2">
                        <strong>{{ $t("label.whatsapp_number") }}:</strong> {{ selectedCampaignUser.whatsapp }}
                    </p>
                    <p class="text-sm text-gray-600 mb-2">
                        <strong>{{ $t("menu.campaigns") }}:</strong> {{ selectedCampaignUser.campaign_name || '-' }}
                    </p>
                    <p v-if="selectedCampaignUser.campaign_joined_at" class="text-sm text-gray-600 mb-4">
                        <strong>{{ $t("label.joined_at") || "Joined At" }}:</strong> {{ selectedCampaignUser.campaign_joined_at }}
                    </p>
                    <p class="text-sm text-gray-600 mb-4">
                        <strong>{{ $t("label.redeem_pin") }}:</strong>
                        {{ selectedCampaignUser.has_redeem_pin ? "✓ " + ($t("label.active") || "Set") : ($t("label.inactive") || "Not set") }}
                    </p>
                </div>

                <div v-if="selectedCampaignUser.campaign_progress" class="space-y-4">
                    <!-- Percentage Campaign -->
                    <div v-if="selectedCampaignUser.campaign_progress.type === 'percentage'" class="bg-blue-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-blue-900">
                            {{ $t("label.percentage_campaign") || "Percentage Campaign" }}
                        </p>
                        <p class="text-sm text-blue-700 mt-1">
                            {{ selectedCampaignUser.campaign_progress.discount_value }}% {{ $t("label.off") || "off" }}
                        </p>
                    </div>

                    <!-- Item Campaign -->
                    <div v-else-if="selectedCampaignUser.campaign_progress.type === 'item'" class="space-y-3">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700">{{ $t("label.progress") || "Progress" }}:</span>
                                <span class="text-sm text-gray-900 font-semibold">
                                    {{ selectedCampaignUser.campaign_progress.current_progress || 0 }} / {{ selectedCampaignUser.campaign_progress.required_purchases || 0 }} {{ selectedCampaignUser.campaign_progress.counts_exact_item ? ($t("label.purchases") || "Purchases") : ($t("label.orders") || "Orders") }}
                                </span>
                            </div>
                            <div v-if="selectedCampaignUser.campaign_progress.free_item" class="text-xs text-gray-600 mt-2">
                                <strong>{{ $t("label.free_item") || "Free Item" }}:</strong> {{ selectedCampaignUser.campaign_progress.free_item.name }}
                                <span v-if="selectedCampaignUser.campaign_progress.counts_exact_item" class="text-blue-600">
                                    {{ $t("message.only_matching_item_counts", { item: selectedCampaignUser.campaign_progress.free_item.name }) }}
                                </span>
                                <span v-else-if="selectedCampaignUser.campaign_progress.free_item.category_name" class="text-blue-600">
                                    ({{ selectedCampaignUser.campaign_progress.free_item.category_name }})
                                </span>
                            </div>
                        </div>

                        <!-- Adjust Order Count -->
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <label class="text-sm font-medium text-blue-900 mb-2 block">
                                {{ $t("message.adjust_order_count") || "Adjust Order Count" }}
                            </label>
                            <div class="flex items-center gap-3">
                                <input 
                                    type="number" 
                                    v-model.number="adjustOrderCount"
                                    :min="0"
                                    :max="selectedCampaignUser.campaign_progress.required_purchases * 10"
                                    class="db-field-control flex-1"
                                    :placeholder="$t('message.current_orders') || 'Current Orders'"
                                />
                                <button 
                                    class="db-btn py-2 text-white bg-blue-600" 
                                    type="button" 
                                    @click.prevent="adjustOrderCountAction"
                                    :disabled="adjustOrderCount === null || adjustOrderCount < 0"
                                >
                                    <span>{{ $t("message.set_order_count") || "Set" }}</span>
                                </button>
                            </div>
                            <p class="text-xs text-blue-700 mt-2">
                                {{ $t("message.current_orders") || "Current" }}: {{ selectedCampaignUser.campaign_progress.current_progress || 0 }}
                            </p>
                        </div>

                        <div class="bg-green-50 p-4 rounded-lg" v-if="selectedCampaignUser.campaign_progress.rewards_available > 0">
                            <p class="text-sm font-medium text-green-900">
                                {{ $t("label.rewards_available") || "Rewards Available" }}: {{ selectedCampaignUser.campaign_progress.rewards_available }}
                            </p>
                        </div>

                        <div class="bg-yellow-50 p-4 rounded-lg" v-if="selectedCampaignUser.campaign_progress.is_completed">
                            <p class="text-sm font-medium text-yellow-900">
                                ✓ {{ $t("label.campaign_completed") || "Campaign Completed" }}
                            </p>
                        </div>
                    </div>

                    <div class="border border-gray-200 rounded-lg overflow-hidden">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-200">
                            <h4 class="text-sm font-medium text-gray-900">
                                {{ $t("label.campaign_activities") || "Campaign Activities" }}
                            </h4>
                        </div>
                        <div class="max-h-56 overflow-y-auto">
                            <table v-if="campaignActivities.length" class="w-full text-xs">
                                <thead class="bg-white sticky top-0">
                                    <tr class="text-left text-gray-500 border-b">
                                        <th class="px-3 py-2 font-medium">{{ $t("label.date") || "Date" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.type") || "Type" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.orders") || "Orders" }}</th>
                                        <th class="px-3 py-2 font-medium">{{ $t("label.note") || "Note" }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="activity in campaignActivities"
                                        :key="activity.id"
                                        class="border-b border-gray-100 last:border-0"
                                    >
                                        <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ activity.created_at }}</td>
                                        <td class="px-3 py-2">
                                            <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize">
                                                {{ campaignActivityTypeLabel(activity.type) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-gray-700">
                                            <span v-if="activity.order_count_after !== null && activity.order_count_after !== undefined">
                                                {{ activity.order_count_after }}
                                            </span>
                                            <span v-else>-</span>
                                        </td>
                                        <td class="px-3 py-2 text-gray-500">{{ activity.note || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p v-else class="text-xs text-gray-500 text-center py-4 px-3">
                                {{ $t("message.no_campaign_activities") || "No campaign activities yet." }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3 mt-6">
                    <button 
                        v-if="selectedCampaignUser.campaign_progress && selectedCampaignUser.campaign_progress.type === 'item' && !selectedCampaignUser.campaign_progress.is_completed"
                        class="db-btn py-2 text-white bg-green-600" 
                        type="button" 
                        @click.prevent="markAsCompleted"
                    >
                        <span>{{ $t("button.mark_completed") }}</span>
                    </button>
                    <button 
                        v-if="selectedCampaignUser.campaign_progress && selectedCampaignUser.campaign_progress.type === 'item'"
                        class="db-btn py-2 text-white bg-yellow-600" 
                        type="button" 
                        @click.prevent="resetCampaignProgress"
                    >
                        <span>{{ $t("button.reset_progress") }}</span>
                    </button>
                    <button
                        v-if="selectedCampaignUser.campaign_id"
                        class="db-btn py-2 text-white bg-red-600"
                        type="button"
                        @click.prevent="removeCampaign"
                    >
                        <span>{{ $t("button.remove_campaign") }}</span>
                    </button>
                    <button
                        v-if="selectedCampaignUser.has_redeem_pin"
                        class="db-btn py-2 text-white bg-slate-600"
                        type="button"
                        @click.prevent="resetRedeemPinAction('campaign')"
                    >
                        <span>{{ $t("button.reset_redeem_pin") }}</span>
                    </button>
                    <button class="db-btn py-2 text-white bg-gray-600" type="button" @click.prevent="closeCampaignStatusModal">
                        <span>{{ $t("button.close") }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent.vue";
import ExportComponent from "../components/buttons/export/ExportComponent.vue";
import ExcelComponent from "../components/buttons/export/ExcelComponent.vue";
import ImportComponent from "../components/buttons/import/ImportComponent.vue";
import SampleFileComponent from "../components/buttons/import/SampleFileComponent.vue";
import UploadFileComponent from "../components/buttons/import/UploadFileComponent.vue";
import OnlineUserUploadComponent from "./OnlineUserUploadComponent.vue";
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent.vue";
import SmIconModalEditComponent from "../components/buttons/SmIconModalEditComponent.vue";
import statusEnum from "../../../enums/modules/statusEnum";

export default {
    name: "OnlineUserListComponent",
    components: {
        LoadingComponent,
        ExportComponent,
        ExcelComponent,
        ImportComponent,
        SampleFileComponent,
        UploadFileComponent,
        OnlineUserUploadComponent,
        SmIconDeleteComponent,
        SmIconModalEditComponent,
    },
    data() {
        return {
            loading: { isActive: false },
            rows: [],
            campaigns: [],
            cashbacks: [],
            statusEnum: statusEnum,
            form: { whatsapp: "", location: "", campaign_id: null, cashback_id: null },
            editId: null,
            editForm: { whatsapp: "", location: "", campaign_id: null, cashback_id: null },
            searchPhone: "",
            selectedCampaignUser: null,
            selectedCashbackUser: null,
            adjustOrderCount: null,
            adjustCashbackBalance: null,
            cashbackActivities: [],
            campaignActivities: [],
            selectedIds: [],
        };
    },
    computed: {
        branch() {
            return this.$store.getters["backendGlobalState/branchShow"];
        },
        onlineUsers() {
            return this.$store.getters["onlineUser/lists"];
        },
        uniqueRows() {
            const map = new Map();
            const normalize = (v) => String(v ?? "").trim().replace(/\s+/g, "");
            (this.rows || []).forEach((r) => {
                const key = normalize(r?.whatsapp);
                if (!key) return;
                if (!map.has(key)) map.set(key, r);
            });
            return Array.from(map.values());
        },
        filteredRows() {
            let rows = this.uniqueRows;
            
            // Filter by phone number search
            if (this.searchPhone && this.searchPhone.trim() !== "") {
                const searchTerm = this.searchPhone.trim().toLowerCase();
                rows = rows.filter(row => {
                    const phone = String(row.whatsapp || "").toLowerCase();
                    return phone.includes(searchTerm);
                });
            }
            
            return rows;
        },
        filteredIds() {
            return this.filteredRows.map((row) => row.id).filter((id) => id != null);
        },
        allFilteredSelected() {
            return this.filteredIds.length > 0 && this.filteredIds.every((id) => this.selectedIds.includes(id));
        },
        someFilteredSelected() {
            return this.filteredIds.some((id) => this.selectedIds.includes(id));
        },
        emptyColspan() {
            let cols = 7;
            if (this.permissionChecker("online_users_delete")) cols += 1;
            if (this.permissionChecker("online_users_edit") || this.permissionChecker("online_users_delete")) cols += 1;
            return cols;
        },
        campaignsWithNone() {
            // Add "No Campaign" option at the beginning
            const noCampaignOption = {
                id: null,
                name: this.$t("label.no_campaign") || "No Campaign"
            };
            return [noCampaignOption, ...this.campaigns];
        },
        cashbacksWithNone() {
            const noCashbackOption = {
                id: null,
                name: this.$t("label.no_cashback") || "No Cashback"
            };
            return [noCashbackOption, ...this.cashbacks];
        },
    },
    mounted() {
        this.list();
        this.loadCampaigns();
        this.loadCashbacks();
    },
    methods: {
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        formatBalance(value) {
            const amount = Number(value || 0);
            return amount.toFixed(2);
        },
        loadCampaigns() {
            this.$store.dispatch("campaign/lists", { paginate: 0, status: 5 }).then((res) => {
                this.campaigns = res.data.data || [];
            }).catch(() => {
                this.campaigns = [];
            });
        },
        loadCashbacks() {
            this.$store.dispatch("cashback/lists", { paginate: 0, status: 5 }).then((res) => {
                this.cashbacks = res.data.data || [];
            }).catch(() => {
                this.cashbacks = [];
            });
        },
        list() {
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                .then(() => {
                    this.rows = this.onlineUsers || [];
                    this.selectedIds = [];
                    this.loading.isActive = false;
                })
                .catch(() => {
                    this.loading.isActive = false;
                });
        },
        isSelected(id) {
            return this.selectedIds.includes(id);
        },
        setSelectAllIndeterminate(el) {
            if (el) {
                el.indeterminate = this.someFilteredSelected && !this.allFilteredSelected;
            }
        },
        toggleSelect(id) {
            if (this.isSelected(id)) {
                this.selectedIds = this.selectedIds.filter((selectedId) => selectedId !== id);
            } else {
                this.selectedIds = [...this.selectedIds, id];
            }
        },
        toggleSelectAll(event) {
            if (event?.target?.checked) {
                const merged = new Set([...this.selectedIds, ...this.filteredIds]);
                this.selectedIds = Array.from(merged);
            } else {
                this.selectedIds = this.selectedIds.filter((id) => !this.filteredIds.includes(id));
            }
        },
        destroySelected() {
            if (!this.selectedIds.length) return;
            appService.destroyConfirmation().then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/destroyBulk", this.selectedIds).then(() => {
                    this.loading.isActive = false;
                    alertService.successFlip(null, this.$t("menu.online_users"));
                    this.list();
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to delete");
                });
            }).catch(() => {});
        },
        uploadModal(id) {
            appService.modalShow(id);
        },
        xls() {
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/export", { paginate: 0 }).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], {
                    type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.download = this.$t("menu.online_users");
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || "Export failed");
            });
        },
        downloadSample() {
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/downloadSample").then((res) => {
                this.loading.isActive = false;
                const url = window.URL.createObjectURL(new Blob([res.data]));
                const link = document.createElement("a");
                link.href = url;
                link.download = "Online Users Import Sample.xlsx";
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        openCreate() {
            this.form = { whatsapp: "", location: "", campaign_id: null, cashback_id: null };
            appService.modalShow(this.$refs.createModal);
        },
        closeCreate() {
            appService.modalHide(this.$refs.createModal);
        },
        save() {
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/store", this.form).then(() => {
                this.loading.isActive = false;
                this.closeCreate();
                this.list();
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || "Failed to save");
            });
        },
        openEdit(row) {
            this.editId = row.id;
            this.editForm = {
                whatsapp: row.whatsapp || "",
                location: row.location || "",
                campaign_id: row.campaign_id || null,
                cashback_id: row.cashback_id || null,
            };
            appService.modalShow(this.$refs.editModal);
        },
        closeEdit() {
            appService.modalHide(this.$refs.editModal);
        },
        update() {
            if (!this.editId) return;
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/update", { id: this.editId, data: this.editForm }).then(() => {
                this.loading.isActive = false;
                this.closeEdit();
                this.list();
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || "Failed to update");
            });
        },
        destroy(id) {
            appService.destroyConfirmation().then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/destroy", id).then(() => {
                    this.loading.isActive = false;
                    this.selectedIds = this.selectedIds.filter((selectedId) => selectedId !== id);
                    this.list();
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to delete");
                });
            }).catch(() => {});
        },
        filterRows() {
            // Filtering is handled by computed property filteredRows
            // This method is called on input to trigger reactivity
        },
        clearSearch() {
            this.searchPhone = "";
        },
        exportContacts() {
            try {
                // Get unique phone numbers from ALL online users (not just filtered)
                const phoneNumbers = new Set();
                const rowsToExport = this.uniqueRows; // Use all unique rows, not filtered
                
                rowsToExport.forEach((row) => {
                    if (row.whatsapp && row.whatsapp.trim() !== "") {
                        // Normalize phone number - remove spaces and special characters except +
                        let phone = row.whatsapp.trim().replace(/[\s\-\(\)]/g, "");
                        // Ensure it starts with + if it doesn't
                        if (!phone.startsWith("+")) {
                            // If it starts with 994, add +
                            if (phone.startsWith("994")) {
                                phone = "+" + phone;
                            } else if (phone.startsWith("0")) {
                                // Replace leading 0 with +994
                                phone = "+994" + phone.substring(1);
                            } else {
                                phone = "+" + phone;
                            }
                        }
                        phoneNumbers.add(phone);
                    }
                });

                if (phoneNumbers.size === 0) {
                    alertService.error(this.$t("message.no_phone_numbers_to_export") || "No phone numbers to export");
                    return;
                }

                // Generate vCard content
                // vCard format: each contact is a separate vCard entry
                // Use CRLF line endings for better compatibility
                let vcardContent = "";
                phoneNumbers.forEach(phone => {
                    // vCard format - only phone number, no name
                    vcardContent += "BEGIN:VCARD\r\n";
                    vcardContent += "VERSION:3.0\r\n";
                    vcardContent += `TEL:${phone}\r\n`;
                    vcardContent += "END:VCARD\r\n";
                });

                // Create blob and download
                const blob = new Blob([vcardContent], { type: "text/vcard;charset=utf-8" });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.download = "contacts.vcf";
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(link.href);

                alertService.success(this.$t("message.contacts_exported") || `Exported ${phoneNumbers.size} contact(s)`);
            } catch (error) {
                console.error("Error exporting contacts:", error);
                alertService.error(this.$t("message.export_failed") || "Failed to export contacts");
            }
        },
        openCampaignStatusModal(row) {
            this.selectedCampaignUser = row;
            this.adjustOrderCount = row.campaign_progress?.current_progress || 0;
            this.campaignActivities = [];
            appService.modalShow(this.$refs.campaignStatusModal);
            this.loadCampaignActivities();
        },
        closeCampaignStatusModal() {
            appService.modalHide(this.$refs.campaignStatusModal);
            this.selectedCampaignUser = null;
            this.adjustOrderCount = null;
            this.campaignActivities = [];
        },
        adjustOrderCountAction() {
            if (!this.selectedCampaignUser || this.adjustOrderCount === null || this.adjustOrderCount < 0) {
                return;
            }

            const currentCount = this.selectedCampaignUser.campaign_progress?.current_progress || 0;
            if (this.adjustOrderCount === currentCount) {
                alertService.info(this.$t("message.order_count_unchanged") || "Order count is already at this value.");
                return;
            }

            appService.destroyConfirmation(
                this.$t("message.confirm_adjust_order_count", { 
                    current: currentCount, 
                    new: this.adjustOrderCount 
                }) || `Change order count from ${currentCount} to ${this.adjustOrderCount}?`
            ).then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/updateCampaignProgress", {
                    id: this.selectedCampaignUser.id,
                    action: 'adjust',
                    order_count: this.adjustOrderCount
                }).then(() => {
                    // Reload the list to get fresh data from DB
                    this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                        .then(() => {
                            this.rows = this.onlineUsers || [];
                            this.loading.isActive = false;
                            alertService.success(this.$t("message.order_count_adjusted") || "Order count adjusted successfully");
                            // Refresh the modal data with fresh data from DB
                            const updatedUser = this.rows.find(r => r.id === this.selectedCampaignUser.id);
                            if (updatedUser) {
                                this.selectedCampaignUser = updatedUser;
                                this.adjustOrderCount = updatedUser.campaign_progress?.current_progress || 0;
                            }
                            this.loadCampaignActivities();
                        })
                        .catch(() => {
                            this.loading.isActive = false;
                            alertService.error("Failed to refresh data");
                        });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to adjust order count");
                });
            });
        },
        resetCampaignProgress() {
            if (!this.selectedCampaignUser) return;
            
            appService.destroyConfirmation(this.$t("message.confirm_reset_campaign") || "Are you sure you want to reset campaign progress? This will start counting orders from now.").then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/updateCampaignProgress", {
                    id: this.selectedCampaignUser.id,
                    action: 'reset'
                }).then(() => {
                    // Reload the list to get fresh data
                    this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                        .then(() => {
                            this.rows = this.onlineUsers || [];
                            this.loading.isActive = false;
                            alertService.success(this.$t("message.campaign_progress_reset") || "Campaign progress reset successfully");
                            // Refresh modal if still open
                            const updatedUser = this.rows.find(r => r.id === this.selectedCampaignUser.id);
                            if (updatedUser) {
                                this.selectedCampaignUser = updatedUser;
                                this.adjustOrderCount = updatedUser.campaign_progress?.current_progress || 0;
                            }
                            this.loadCampaignActivities();
                        })
                        .catch(() => {
                            this.loading.isActive = false;
                            alertService.error("Failed to refresh data");
                        });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to reset campaign progress");
                });
            });
        },
        markAsCompleted() {
            if (!this.selectedCampaignUser) return;
            
            appService.destroyConfirmation(this.$t("message.confirm_mark_completed") || "Mark this campaign as completed? This will create a completion record.").then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/updateCampaignProgress", {
                    id: this.selectedCampaignUser.id,
                    action: 'complete'
                }).then(() => {
                    // Reload the list to get fresh data
                    this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                        .then(() => {
                            this.rows = this.onlineUsers || [];
                            this.loading.isActive = false;
                            alertService.success(this.$t("message.campaign_marked_completed") || "Campaign marked as completed successfully");
                            // Refresh modal if still open
                            const updatedUser = this.rows.find(r => r.id === this.selectedCampaignUser.id);
                            if (updatedUser) {
                                this.selectedCampaignUser = updatedUser;
                                this.adjustOrderCount = updatedUser.campaign_progress?.current_progress || 0;
                            }
                            this.loadCampaignActivities();
                        })
                        .catch(() => {
                            this.loading.isActive = false;
                            alertService.error("Failed to refresh data");
                        });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to mark campaign as completed");
                });
            });
        },
        removeCampaign() {
            if (!this.selectedCampaignUser) return;
            
            appService.destroyConfirmation(this.$t("message.confirm_remove_campaign") || "Are you sure you want to remove this campaign from the user?").then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/updateCampaignProgress", {
                    id: this.selectedCampaignUser.id,
                    action: 'remove'
                }).then(() => {
                    // Reload the list to get fresh data
                    this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                        .then(() => {
                            this.rows = this.onlineUsers || [];
                            this.loading.isActive = false;
                            alertService.success(this.$t("message.campaign_removed") || "Campaign removed successfully");
                            this.closeCampaignStatusModal();
                        })
                        .catch(() => {
                            this.loading.isActive = false;
                            alertService.error("Failed to refresh data");
                        });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to remove campaign");
                });
            });
        },
        resetRedeemPinAction(kind) {
            const user = kind === 'cashback' ? this.selectedCashbackUser : this.selectedCampaignUser;
            if (!user) return;
            appService.destroyConfirmation(this.$t("message.confirm_reset_redeem_pin") || "Clear this customer's redeem PIN? They will set a new one in the app.").then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/resetRedeemPin", { id: user.id }).then(() => {
                    this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                        .then(() => {
                            this.rows = this.onlineUsers || [];
                            const updatedUser = this.rows.find(r => r.id === user.id);
                            if (kind === 'cashback') {
                                if (updatedUser) this.selectedCashbackUser = updatedUser;
                                this.loadCashbackActivities();
                            } else {
                                if (updatedUser) this.selectedCampaignUser = updatedUser;
                                this.loadCampaignActivities();
                            }
                            this.loading.isActive = false;
                            alertService.success(this.$t("message.redeem_pin_cleared") || "Redeem PIN cleared.");
                        })
                        .catch(() => {
                            this.loading.isActive = false;
                            alertService.error("Failed to refresh data");
                        });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to reset PIN");
                });
            });
        },
        refreshCashbackModalUser() {
            return this.$store.dispatch("onlineUser/lists", { paginate: 0, order_column: "last_order_at", order_type: "desc" })
                .then(() => {
                    this.rows = this.onlineUsers || [];
                    if (this.selectedCashbackUser) {
                        const updatedUser = this.rows.find(r => r.id === this.selectedCashbackUser.id);
                        if (updatedUser) {
                            this.selectedCashbackUser = updatedUser;
                            this.adjustCashbackBalance = updatedUser.cashback_progress?.balance || 0;
                        }
                        return this.loadCashbackActivities();
                    }
                });
        },
        loadCashbackActivities() {
            if (!this.selectedCashbackUser?.id) {
                this.cashbackActivities = [];
                return Promise.resolve();
            }
            return this.$store.dispatch("onlineUser/cashbackActivities", {
                id: this.selectedCashbackUser.id,
            }).then((res) => {
                this.cashbackActivities = res?.data?.data || [];
            }).catch(() => {
                this.cashbackActivities = [];
            });
        },
        activityTypeLabel(type) {
            const key = `label.cashback_activity_${type}`;
            const translated = this.$t(key);
            return translated !== key ? translated : String(type || '').replace(/_/g, ' ');
        },
        formatActivityAmount(amount) {
            const value = Number(amount || 0);
            const formatted = this.formatBalance(Math.abs(value));
            if (value > 0) return `+${formatted}`;
            if (value < 0) return `-${formatted}`;
            return formatted;
        },
        campaignActivityTypeLabel(type) {
            const key = `label.campaign_activity_${type}`;
            const translated = this.$t(key);
            return translated !== key ? translated : String(type || '').replace(/_/g, ' ');
        },
        loadCampaignActivities() {
            if (!this.selectedCampaignUser?.id) {
                this.campaignActivities = [];
                return Promise.resolve();
            }
            return this.$store.dispatch("onlineUser/campaignActivities", {
                id: this.selectedCampaignUser.id,
            }).then((res) => {
                this.campaignActivities = res?.data?.data || [];
            }).catch(() => {
                this.campaignActivities = [];
            });
        },
        openCashbackStatusModal(row) {
            this.selectedCashbackUser = row;
            this.adjustCashbackBalance = row.cashback_progress?.balance || 0;
            this.cashbackActivities = [];
            appService.modalShow(this.$refs.cashbackStatusModal);
            this.loadCashbackActivities();
        },
        closeCashbackStatusModal() {
            appService.modalHide(this.$refs.cashbackStatusModal);
            this.selectedCashbackUser = null;
            this.adjustCashbackBalance = null;
            this.cashbackActivities = [];
        },
        adjustCashbackBalanceAction() {
            if (!this.selectedCashbackUser || this.adjustCashbackBalance === null || this.adjustCashbackBalance < 0) {
                return;
            }
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/updateCashbackStatus", {
                id: this.selectedCashbackUser.id,
                action: 'adjust',
                balance: this.adjustCashbackBalance,
            }).then(() => {
                this.refreshCashbackModalUser().then(() => {
                    this.loading.isActive = false;
                    alertService.success(this.$t("message.cashback_balance_updated") || "Cashback balance updated successfully");
                }).catch(() => {
                    this.loading.isActive = false;
                });
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || "Failed to update cashback balance");
            });
        },
        activateCashback() {
            if (!this.selectedCashbackUser) return;
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/updateCashbackStatus", {
                id: this.selectedCashbackUser.id,
                action: 'activate',
            }).then(() => {
                this.refreshCashbackModalUser().then(() => {
                    this.loading.isActive = false;
                    alertService.success(this.$t("message.cashback_activated") || "Cashback activated successfully");
                }).catch(() => {
                    this.loading.isActive = false;
                });
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || "Failed to activate cashback");
            });
        },
        deactivateCashback() {
            if (!this.selectedCashbackUser) return;
            this.loading.isActive = true;
            this.$store.dispatch("onlineUser/updateCashbackStatus", {
                id: this.selectedCashbackUser.id,
                action: 'deactivate',
            }).then(() => {
                this.refreshCashbackModalUser().then(() => {
                    this.loading.isActive = false;
                    alertService.success(this.$t("message.cashback_deactivated") || "Cashback deactivated successfully");
                }).catch(() => {
                    this.loading.isActive = false;
                });
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err?.response?.data?.message || "Failed to deactivate cashback");
            });
        },
        resetCashbackBalance() {
            if (!this.selectedCashbackUser) return;
            appService.destroyConfirmation(this.$t("message.confirm_reset_cashback") || "Reset cashback balance to 0?").then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/updateCashbackStatus", {
                    id: this.selectedCashbackUser.id,
                    action: 'reset',
                }).then(() => {
                    this.refreshCashbackModalUser().then(() => {
                        this.loading.isActive = false;
                        alertService.success(this.$t("message.cashback_reset") || "Cashback balance reset successfully");
                    }).catch(() => {
                        this.loading.isActive = false;
                    });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to reset cashback");
                });
            });
        },
        removeCashback() {
            if (!this.selectedCashbackUser) return;
            appService.destroyConfirmation(this.$t("message.confirm_remove_cashback") || "Remove this cashback from the user?").then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("onlineUser/updateCashbackStatus", {
                    id: this.selectedCashbackUser.id,
                    action: 'remove',
                }).then(() => {
                    this.refreshCashbackModalUser().then(() => {
                        this.loading.isActive = false;
                        alertService.success(this.$t("message.cashback_removed") || "Cashback removed successfully");
                        this.closeCashbackStatusModal();
                    }).catch(() => {
                        this.loading.isActive = false;
                    });
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err?.response?.data?.message || "Failed to remove cashback");
                });
            });
        },
    },
};
</script>


