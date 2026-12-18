export default [
    {
        path: '/admin/push-notifications',
        component: () => import("../../components/admin/pushNotifications/PushNotificationComponent"),
        name: 'admin.pushNotifications',
        redirect: { name: 'admin.pushNotifications.list' },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: 'push_notifications',
            breadcrumb: 'push_notifications'
        },
        children: [
            {
                path: '',
                component: () => import("../../components/admin/pushNotifications/PushNotificationListComponent"),
                name: 'admin.pushNotifications.list',
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: 'push_notifications',
                    breadcrumb: ''
                },
            },
        ]
    }
]
