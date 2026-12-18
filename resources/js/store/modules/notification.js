import axios from 'axios'


export const notification = {
    namespaced: true,
    state: {
        lists: [],
    },

    getters: {
        lists: function (state) {
            return state.lists;
        }
    },

    actions: {
        lists: function (context) {
            return new Promise((resolve, reject) => {
                axios.get('admin/setting/notification').then((res) => {
                    context.commit('lists', res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        save: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.post(`/admin/setting/notification`, payload.form).then(res => {
                    context.commit('lists', payload);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        testPush: function () {
            return new Promise((resolve, reject) => {
                axios.post(`/admin/setting/notification/test`).then(res => {
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        customerTokenStats: function () {
            return new Promise((resolve, reject) => {
                axios.get(`/admin/setting/notification/customer-tokens`).then(res => {
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        broadcastCustomers: function (context, payload) {
            return new Promise((resolve, reject) => {
                axios.post(`/admin/setting/notification/broadcast-customers`, payload).then(res => {
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
    },

    mutations: {
        lists: function (state, payload) {
            state.lists = payload
        }
    },
}
