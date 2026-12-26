export default [
    {
        path: "/admin/banners",
        component: () => import("../../components/admin/banners/BannerComponent"),
        name: "admin.banners",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "banners",
            breadcrumb: "banners",
        },
    },
];
