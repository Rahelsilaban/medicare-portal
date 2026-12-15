
<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { errorMessage } from '../lib/api';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const form = ref({ email: '', password: '' });
const loading = ref(false);
const error = ref('');

function safeRedirect(value) {
    return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//')
        ? value
        : '/';
}

async function submit() {
    loading.value = true;
    error.value = '';

    try {
        await auth.login(form.value.email, form.value.password);
        await router.push(safeRedirect(route.query.redirect));
    } catch (e) {
        error.value = errorMessage(e, 'Login gagal.');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <main class="mx-auto max-w-md p-6">
        <h1 class="mb-6 text-2xl font-bold">Login Medicare</h1>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="email">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    class="w-full rounded border p-2"
                />
            </div>

            <div>
                <label for="password">Password</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    class="w-full rounded border p-2"
                />
            </div>

            <p v-if="error" class="text-red-600">{{ error }}</p>

            <button
                type="submit"
                :disabled="loading"
                class="rounded bg-blue-600 px-4 py-2 text-white"
            >
                {{ loading ? 'Memproses...' : 'Login' }}
            </button>
        </form>
    </main>
</template>
