<template>
    <aside class="db-sidebar">
        <div class="db-sidebar-header">
            <router-link class="w-24" :to="{ name: 'admin.dashboard' }">
                <img :src="setting.theme_logo" alt="logo">
            </router-link>
            <button @click.prevent="handleSidebar" class="fa-solid fa-xmark xmark-btn close-db-menu"></button>
        </div>
        <!--        {{ menus }}-->
        <nav class="db-sidebar-nav">
            <ul class="db-sidebar-nav-list" v-if="menus.length > 0" v-for="menu in menus" :key="menu">
                <li class="db-sidebar-nav-item" v-if="menu.url === '#'" @click.prevent="sidebarActive($event)">
                    <a href="javascript:void(0);" class="db-sidebar-nav-title">
                        {{ $t('menu.' + menu.language) }}
                    </a>
                </li>

                <li class="db-sidebar-nav-item" v-else @click.prevent="sidebarActive($event)">
                    <router-link :to="'/admin/' + menu.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="menu.icon"></i>
                        <span class="text-base flex-auto">{{ getMenuLabel(menu) }}</span>
                    </router-link>
                </li>

                <li class="db-sidebar-nav-item" v-if="menu.children" v-for="children in menu.children"
                    @click.prevent="sidebarActive($event)">
                    <router-link
                        :to="'/admin/' + children.url"
                        :class="[
                            'db-sidebar-nav-menu',
                            (menu?.language === 'dining_tables' && children?.language === 'table_overview') ? 'pl-12' : ''
                        ]"
                    >
                        <i class="text-sm" :class="children.icon"></i>
                        <span class="text-base flex-auto">
                            {{ $t('menu.' + children.language) }}
                            <span v-if="showOrderCount(children)" 
                                  class="ml-1 text-xs font-normal"
                                  style="color: #666;">
                                ({{ getOrderCount(children) }})
                            </span>
                        </span>
                    </router-link>
                </li>
            </ul>
        </nav>
    </aside>
</template>

<script>
export default {
    name: "BackendMenuComponent",
    data: function () {
        return {
            activeParentId: 1,
            activeChildId: 0,
            sidebarOpen: false,
            orderCounts: {
                pos_orders: { total: 0, paid: 0 },
                table_orders: { total: 0, paid: 0 }
            }
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        menus: function () {
            const menus = this.$store.getters.authMenu || [];

            // Enforce a stable top order regardless of persisted/cached menu payload
            const pinnedOrder = ["dashboard", "items", "dining_tables", "takeaway_types"];
            const pinnedIndex = (language) => {
                const idx = pinnedOrder.indexOf(language);
                return idx === -1 ? null : idx;
            };
            const fallbackIcons = {
                dining_tables: "lab lab-reserve-line",
                takeaway_types: "lab lab-bag-2",
                online_orders: "lab lab-total-orders",
                drivers: "lab lab-delivery-boys",
                online_users: "lab lab-customers",
                campaigns: "lab lab-offers",
                cashbacks: "lab lab-cash",
            };

            const sortByPriority = (a, b) => {
                const ar = pinnedIndex(a?.language);
                const br = pinnedIndex(b?.language);
                if (ar !== null || br !== null) {
                    if (ar === null) return 1;
                    if (br === null) return -1;
                    if (ar !== br) return ar - br;
                }

                const ap = typeof a?.priority === "number" ? a.priority : parseInt(a?.priority ?? 0, 10) || 0;
                const bp = typeof b?.priority === "number" ? b.priority : parseInt(b?.priority ?? 0, 10) || 0;
                if (ap !== bp) return ap - bp;
                const ai = typeof a?.id === "number" ? a.id : parseInt(a?.id ?? 0, 10) || 0;
                const bi = typeof b?.id === "number" ? b.id : parseInt(b?.id ?? 0, 10) || 0;
                return ai - bi;
            };

            const normalizeLanguage = (m) => {
                // Some environments send a menu item with language = null which renders as "menu.null".
                // We normalize known URLs to a stable translation key.
                const url = m?.url ? String(m.url) : "";
                const lang = m?.language;
                if (lang !== null && lang !== undefined && String(lang).trim() !== "") return lang;

                if (url === "online-orders") return "online_orders";
                if (url === "table-orders") return "table_orders";
                if (url === "pos-orders") return "pos_orders";
                if (url === "pos") return "pos";

                return lang;
            };

            const reorderPosChildren = (children) => {
                if (!Array.isArray(children) || children.length === 0) return children;

                const list = [...children];
                const findIdx = (predicate) => list.findIndex(predicate);

                const tableIdx = findIdx((c) => c?.url === "table-orders" || c?.language === "table_orders");
                const onlineIdx = findIdx((c) => c?.url === "online-orders" || c?.language === "online_orders");

                // Move Online Orders just below Table Orders (only when both exist)
                if (tableIdx !== -1 && onlineIdx !== -1 && onlineIdx !== tableIdx + 1) {
                    const [online] = list.splice(onlineIdx, 1);
                    const insertAt = tableIdx + 1;
                    list.splice(insertAt, 0, online);
                }

                return list;
            };

            const isValidIcon = (icon) => {
                const s = icon === null || icon === undefined ? "" : String(icon).trim();
                if (!s) return false;
                // Some menu records have icon="lab" or "lab " which renders nothing.
                if (s === "lab" || s === "fa" || s === "fa-solid" || s === "fa-regular") return false;
                // Consider it valid only if it references a concrete icon class.
                return s.includes("lab-") || s.includes("fa-");
            };

            const normalizeMenu = (m) => {
                const language = normalizeLanguage(m);
                // Force known-good icons for menus that previously shipped invalid icon classes.
                const forcedIcon = fallbackIcons[language];
                const icon = (language === 'cashbacks' && forcedIcon)
                    ? forcedIcon
                    : (isValidIcon(m?.icon) ? m.icon : (forcedIcon ?? m?.icon));

                let children = m?.children;
                if (Array.isArray(children)) {
                    children = children
                        .map((c) => normalizeMenu(c))
                        .filter((c) => {
                            // Hide Online Orders from menu
                            const cUrl = String(c?.url ?? '').toLowerCase();
                            const cLang = String(c?.language ?? '').toLowerCase();
                            return cUrl !== 'online-orders' && cLang !== 'online_orders';
                        })
                        .sort(sortByPriority);
                    children = reorderPosChildren(children);
                }

                // Add Table Overview as a child of Dining Tables
                if (language === 'dining_tables') {
                    children = children || [];
                    // Add submenu items for dining tables
                    const hasOverview = children.some(c => c?.url === 'dining-tables/overview');
                    if (!hasOverview) {
                        children = [
                            { url: 'dining-tables/overview', language: 'table_overview', icon: 'lab lab-eye-line', priority: 1 }
                        ];
                    }
                }

                return { ...m, language, icon, children };
            };

            // Return a sorted copy so menu order always matches DB priority
            const normalized = [...menus]
                .filter((m) => {
                    // Hide Online Orders if it appears as a top-level menu
                    const mUrl = String(m?.url ?? '').toLowerCase();
                    const mLang = String(m?.language ?? '').toLowerCase();
                    return mUrl !== 'online-orders' && mLang !== 'online_orders';
                })
                .sort(sortByPriority)
                .map((m) => normalizeMenu(m));

            // If Online Orders is incorrectly sent as a top-level menu item (instead of under Pos & Orders),
            // relocate it under the "pos_and_orders" group and place it just below Table Orders.
            const posGroupIndex = normalized.findIndex((m) => m?.language === "pos_and_orders");
            if (posGroupIndex !== -1) {
                const posGroup = normalized[posGroupIndex];
                const posChildren = Array.isArray(posGroup?.children) ? [...posGroup.children] : [];

                const hasOnlineInChildren = posChildren.some(
                    (c) => c?.url === "online-orders" || c?.language === "online_orders"
                );

                const onlineTopIndex = normalized.findIndex(
                    (m, idx) =>
                        idx !== posGroupIndex &&
                        (m?.url === "online-orders" || m?.language === "online_orders")
                );

                if (!hasOnlineInChildren && onlineTopIndex !== -1) {
                    const [onlineTop] = normalized.splice(onlineTopIndex, 1);
                    posChildren.push(onlineTop);
                }

                posGroup.children = reorderPosChildren(posChildren);
                normalized[posGroupIndex] = normalizeMenu(posGroup);
            }

            return normalized;
        },
        sidebar() {
            return this.$store.getters['globalState/lists'].topSidebar;
        },
    },
    mounted() {
        this.defaultSidebarActive();
        this.fetchTodayOrderCounts();
        
        // Refresh order counts every 90 seconds (and only when tab is visible)
        this.orderCountInterval = setInterval(() => {
            if (document.visibilityState === 'visible') {
                this.fetchTodayOrderCounts();
            }
        }, 90000);
        
        // Listen for order refresh events from order list pages
        window.addEventListener('rayfood:refresh-order-counts', this.fetchTodayOrderCounts);
    },
    beforeUnmount() {
        if (this.orderCountInterval) {
            clearInterval(this.orderCountInterval);
        }
        // Remove event listener
        window.removeEventListener('rayfood:refresh-order-counts', this.fetchTodayOrderCounts);
    },
    methods: {
        fetchTodayOrderCounts: function () {
            this.$store.dispatch('dashboard/todayOrderCounts').then((res) => {
                if (res.data && res.data.data) {
                    this.orderCounts = res.data.data;
                }
            }).catch((err) => {
                console.error('Error fetching order counts:', err);
            });
        },
        getMenuLabel: function (menu) {
            const baseLabel = this.$t('menu.' + menu.language);
            
            // Add counts for POS Orders
            if (menu.language === 'pos_orders' && this.orderCounts.pos_orders) {
                const total = this.orderCounts.pos_orders.total;
                const paid = this.orderCounts.pos_orders.paid;
                return `${baseLabel} (${total}/${paid})`;
            }
            
            // Add counts for Table Orders
            if (menu.language === 'table_orders' && this.orderCounts.table_orders) {
                const total = this.orderCounts.table_orders.total;
                const paid = this.orderCounts.table_orders.paid;
                return `${baseLabel} (${total}/${paid})`;
            }
            
            return baseLabel;
        },
        showOrderCount: function (menu) {
            return menu.language === 'pos_orders' || menu.language === 'table_orders';
        },
        getOrderCount: function (menu) {
            if (menu.language === 'pos_orders' && this.orderCounts.pos_orders) {
                return `${this.orderCounts.pos_orders.total}/${this.orderCounts.pos_orders.paid}`;
            }
            if (menu.language === 'table_orders' && this.orderCounts.table_orders) {
                return `${this.orderCounts.table_orders.total}/${this.orderCounts.table_orders.paid}`;
            }
            return '';
        },
        sidebarActive: function (e) {
            const activeMenu = document.querySelector('.db-sidebar-nav-item.active');
            if (activeMenu) {
                activeMenu.classList.remove('active');
            }
            e?.currentTarget?.classList?.add('active');
        },
        defaultSidebarActive: function () {
            if (document?.querySelector(".db-sidebar-nav-menu")?.classList?.contains("active")) {
                document?.querySelector('.db-sidebar-nav-menu')?.parentElement?.classList?.add('active');
            } else {
                document?.querySelector('.router-link-exact-active')?.parentElement?.classList?.add('active');
            }
        },
        handleSidebar: function () {
            this.sidebarOpen = !this.sidebar;
            this.$store.dispatch("globalState/set", { topSidebar: this.sidebarOpen });

            if (document?.querySelector(".db-sidebar")?.classList?.contains("active")) {
                document?.querySelector(".db-main")?.classList?.remove("expand");
                document?.querySelector(".db-sidebar")?.classList?.remove("active");
            } else {
                document?.querySelector(".db-sidebar")?.classList?.add("active");
                document?.querySelector(".db-main")?.classList?.add("expand");
            }
        },
        defaultSidebarActive: function () {
            const activeMenu = document.querySelector(".db-sidebar-nav-menu.active");
            if (activeMenu) {
                activeMenu.closest(".db-sidebar-nav-item")?.classList.add("active");
            }
        },
        showOrderCount: function (menu) {
            // Show counts only for POS Orders and Table Orders
            const language = menu.language || '';
            return language === 'pos_orders' || language === 'table_orders';
        },
        getOrderCount: function (menu) {
            const language = menu.language || '';
            
            if (language === 'pos_orders' && this.orderCounts.pos_orders) {
                const total = this.orderCounts.pos_orders.total || 0;
                const paid = this.orderCounts.pos_orders.paid || 0;
                return `${total}/${paid}`;
            }
            
            if (language === 'table_orders' && this.orderCounts.table_orders) {
                const total = this.orderCounts.table_orders.total || 0;
                const paid = this.orderCounts.table_orders.paid || 0;
                return `${total}/${paid}`;
            }
            
            return '';
        },
    },
    watch: {
        $route() {
            this.$nextTick(() => {
                document.querySelectorAll(".db-sidebar-nav-item").forEach(el => el.classList.remove("active"));
                this.defaultSidebarActive();
            });
        }
    },
}
</script>

