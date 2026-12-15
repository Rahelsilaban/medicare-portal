<script setup>
import { RouterView, useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';

const auth = useAuthStore();
const router = useRouter();

async function logout() {
    await auth.logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <RouterView />
</template>