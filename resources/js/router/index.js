import { createRouter, createWebHistory } from "vue-router";
import ENV from '../config/env';
import appService from "../services/appService";
import NotFoundComponent from "../components/frontend/otherPage/NotFoundComponent";
import ExceptionComponent from "../components/frontend/otherPage/ExceptionComponent";
import store from "../store";
import { isCustomerSignedIn } from "../services/customerSession";
import authRoutes from "./modules/authRoutes";
import settingRoutes from "./modules/settingRoutes";
import offerRoutes from "./modules/offerRoutes";
import itemRoutes from "./modules/itemRoutes";
import customerRoutes from "./modules/customerRoutes";
import administratorRoutes from "./modules/administratorRoutes";
import employeeRoutes from "./modules/employeeRoutes";
import salesReportRoutes from "./modules/salesReportRoutes";
import itemsReportRoutes from "./modules/itemsReportRoutes";
import posRoutes from "./modules/posRoutes";
import profileRoutes from "./modules/profileRoutes";
import posOrderRoutes from "./modules/posOrderRoutes";
import transactionRoutes from "./modules/transactionRoutes";
import creditBalanceReportRoutes from "./modules/creditBalanceReportRoutes";
import tableOrderRoutes from "./modules/tableOrderRoutes";
import adminTableOrderRoutes from "./modules/adminTableOrderRoutes";
import diningTableRoutes from "./modules/diningTableRoutes";
import takeawayTypeRoutes from "./modules/takeawayTypeRoutes";
import kitchenDisplaySystemRoutes from "./modules/kitchenDisplaySystemRoutes";
import orderStatusScreenRoutes from "./modules/orderStatusScreenRoutes";
import waiterRoutes from "./modules/waiterRoutes";
import chefRoutes from "./modules/chefRoutes";
import onlineOrderRoutes from "./modules/onlineOrderRoutes";
import onlineUserRoutes from "./modules/onlineUserRoutes";
import driverRoutes from "./modules/driverRoutes";
import campaignRoutes from "./modules/campaignRoutes";
import cashbackRoutes from "./modules/cashbackRoutes";
import bannerRoutes from "./modules/bannerRoutes";
import pushNotificationRoutes from "./modules/pushNotificationRoutes";


const baseRoutes = [
    {
        path: "/",
        redirect: { name: "online.menu" },
        name: "root"
    },
    {
        path: "/:pathMatch(.*)*",
        name: "route.notFound",
        component: NotFoundComponent,
        meta: {
            isFrontend: true,
        },
    },
    {
        path: "/exception",
        name: "route.exception",
        component: ExceptionComponent,
    },
    {
        path: "/admin/dashboard",
        component: () => import("../components/admin/dashboard/DashboardComponent"),
        name: "admin.dashboard",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "dashboard",
            breadcrumb: "dashboard",
        },
    },
];

export const routes = baseRoutes.concat(
    authRoutes,
    settingRoutes,
    offerRoutes,
    itemRoutes,
    customerRoutes,
    administratorRoutes,
    employeeRoutes,
    salesReportRoutes,
    itemsReportRoutes,
    profileRoutes,
    posRoutes,
    posOrderRoutes,
    transactionRoutes,
    creditBalanceReportRoutes,
    tableOrderRoutes,
    adminTableOrderRoutes,
    diningTableRoutes,
    takeawayTypeRoutes,
    kitchenDisplaySystemRoutes,
    orderStatusScreenRoutes,
    waiterRoutes,
    chefRoutes,
    onlineOrderRoutes,
    onlineUserRoutes,
    driverRoutes,
    campaignRoutes,
    cashbackRoutes,
    bannerRoutes,
    pushNotificationRoutes
);

const permission = store.getters.authPermission;
appService.recursiveRouter(routes, permission);

const API_URL = ENV.API_URL;
const router = createRouter({
    linkActiveClass: "active",
    mode: 'history',
    history: createWebHistory(),
    routes,
});

router.beforeEach((to, from, next) => {
    const checkoutNames = ["online.checkout", "table.checkout"];
    const accountNames = ["online.account", "table.account"];
    const signedIn = isCustomerSignedIn();

    if (checkoutNames.includes(to.name) && !signedIn && String(to.query.guest || "") !== "1") {
        if (to.name === "online.checkout") {
            next({ name: "online.account", params: { branchId: to.params.branchId } });
        } else {
            next({ name: "table.account", params: { slug: to.params.slug } });
        }
        return;
    }

    if (accountNames.includes(to.name) && signedIn) {
        if (to.name === "online.account") {
            next({ name: "online.checkout", params: { branchId: to.params.branchId } });
        } else {
            next({ name: "table.checkout", params: { slug: to.params.slug } });
        }
        return;
    }

    // Customer sign-in never opens the admin panel. Staff routes still need the staff login.
    if (to.meta.auth === true) {
        if (!store.getters.authStatus) {
            next({ name: "auth.login" });
        } else {
            if (to.meta.isFrontend === false) {
                if (to.meta.access === false) {
                    next({
                        name: "route.exception",
                    });
                } else {
                    next();
                }
            } else {
                next();
            }
        }
    } else if (to.name === "auth.login" && store.getters.authStatus) {
        next({ name: "admin.dashboard" });
    } else {
        next();
    }
});
export default router;
