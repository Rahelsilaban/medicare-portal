import axios from 'axios';

export const api = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export function csrf() {
    return axios.get('/sanctum/csrf-cookie', { withCredentials: true, withXSRFToken: true });
}

export function errorMessage(error, fallback = 'Terjadi kesalahan. Coba lagi.') {
    const data = error?.response?.data;

    if (data?.errors) {
        const first = Object.values(data.errors)[0];

        if (Array.isArray(first) && first.length > 0) {
            return first[0];
        }
    }

    return data?.message || fallback;
}