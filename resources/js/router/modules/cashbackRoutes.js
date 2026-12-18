export default [
    {
        path: '/admin/cashbacks',
        component: () => import("../../components/admin/cashbacks/CashbackComponent"),
        name: 'admin.cashbacks',
        redirect: {name: 'admin.cashbacks.list'},
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: 'cashbacks',
            breadcrumb: 'cashbacks'
        },
        children: [
            {
                path: '',
                component: () => import("../../components/admin/cashbacks/CashbackListComponent"),
                name: 'admin.cashbacks.list',
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: 'cashbacks',
                    breadcrumb: ''
                },
            },
            {
                path: "show/:id",
                component: () => import("../../components/admin/cashbacks/CashbackShowComponent"),
                name: "admin.cashback.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "cashbacks",
                    breadcrumb: "view",
                },
            },
        ]
    }
]
