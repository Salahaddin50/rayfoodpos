import axios from "axios";

export const appBanner = {
    namespaced: true,
    state: {
        lists: [],
    },
    getters: {
        lists: function (state) {
            return state.lists;
        },
    },
    actions: {
        lists: function (context) {
            return axios.get("admin/app-banner").then((res) => {
                context.commit("lists", res.data.data || []);
                return res;
            });
        },
        save: function (context, payload) {
            const url = payload.id ? `/admin/app-banner/${payload.id}` : "/admin/app-banner";
            return axios.post(url, payload.form).then((res) => {
                return context.dispatch("lists").then(() => res);
            });
        },
        destroy: function (context, id) {
            return axios.delete(`admin/app-banner/${id}`).then((res) => {
                return context.dispatch("lists").then(() => res);
            });
        },
    },
    mutations: {
        lists: function (state, payload) {
            state.lists = payload;
        },
    },
};
