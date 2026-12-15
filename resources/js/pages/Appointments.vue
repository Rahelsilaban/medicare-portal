<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import SlotPicker from '../components/SlotPicker.vue';
import { api, errorMessage } from '../lib/api';
import { formatDateTime, parseDateTime } from '../lib/date';

const CHANGE_CUTOFF_MINUTES = 120;

const STATUS = {
    booked: {
        label: 'Terjadwal',
        class: 'bg-teal-100 text-teal-800',
    },
    checked_in: {
        label: 'Sudah check-in',
        class: 'bg-blue-100 text-blue-800',
    },
    in_progress: {
        label: 'Sedang diperiksa',
        class: 'bg-indigo-100 text-indigo-800',
    },
    done: {
        label: 'Selesai',
        class: 'bg-slate-200 text-slate-700',
    },
    cancelled: {
        label: 'Dibatalkan',
        class: 'bg-red-100 text-red-700',
    },
    no_show: {
        label: 'Tidak hadir',
        class: 'bg-amber-100 text-amber-800',
    },
};

const route = useRoute();

const appointments = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
});

const loading = ref(false);
const error = ref('');
const notice = ref(route.query.booked ? 'Janji berhasil dibuat.' : '');
const busyId = ref(null);

const rescheduling = ref(null);
const newSlot = ref('');
const picker = ref(null);

function canChange(a) {
    if (a.status !== 'booked') {
        return false;
    }

    const minutesLeft =
        (parseDateTime(a.slot_start) - new Date()) / 60000;

    return minutesLeft >= CHANGE_CUTOFF_MINUTES;
}

function replaceItem(updated) {
    appointments.value = appointments.value.map((a) =>
        a.id === updated.id ? updated : a
    );
}

async function load(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get('/patient/appointments', {
            params: { page },
        });

        appointments.value = data.data;
        meta.value = data.meta;
    } catch (e) {
        error.value = errorMessage(
            e,
            'Gagal memuat janji.'
        );
    } finally {
        loading.value = false;
    }
}

async function cancel(a) {
    if (
        !window.confirm(
            `Batalkan janji ${formatDateTime(a.slot_start)}?`
        )
    ) {
        return;
    }

    busyId.value = a.id;
    error.value = '';
    notice.value = '';

    try {
        const { data } = await api.patch(
            `/patient/appointments/${a.id}/cancel`
        );

        replaceItem(data.data);
        notice.value = 'Janji berhasil dibatalkan.';

        if (rescheduling.value?.id === a.id) {
            rescheduling.value = null;
        }
    } catch (e) {
        error.value = errorMessage(
            e,
            'Gagal membatalkan janji.'
        );
    } finally {
        busyId.value = null;
    }
}

function openReschedule(a) {
    rescheduling.value = a;
    newSlot.value = '';
    error.value = '';
    notice.value = '';
}

async function submitReschedule() {
    const a = rescheduling.value;

    if (!a || !newSlot.value) {
        error.value = 'Silakan pilih jadwal baru.';
        return;
    }

    busyId.value = a.id;
    error.value = '';

    try {
        const { data } = await api.patch(
            `/patient/appointments/${a.id}/reschedule`,
            {
                slot_start: newSlot.value,
            }
        );

        replaceItem(data.data);

        notice.value =
            `Jadwal berhasil dipindahkan ke ${formatDateTime(data.data.slot_start)}.`;

        rescheduling.value = null;
        newSlot.value = '';
    } catch (e) {
        error.value = errorMessage(
            e,
            'Gagal menjadwalkan ulang.'
        );

        if (e.response?.status === 409) {
            newSlot.value = '';
            picker.value?.reload();
        }
    } finally {
        busyId.value = null;
    }
}

function statusInfo(status) {
    return STATUS[status] || {
        label: status,
        class: 'bg-slate-100 text-slate-700',
    };
}

onMounted(() => load());
</script>

<template>
    <main class="min-h-screen bg-slate-50 px-4 py-8">
        <div class="mx-auto max-w-4xl">

            <!-- Header -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Janji Konsultasi Saya
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola jadwal konsultasi dengan dokter.
                    </p>
                </div>

                <RouterLink
                    :to="{ name: 'booking' }"
                    class="rounded-lg bg-teal-600 px-4 py-2 font-medium text-white hover:bg-teal-700"
                >
                    + Buat Janji
                </RouterLink>
            </div>

            <!-- Notification -->
            <div
                v-if="notice"
                class="mb-5 rounded-lg bg-teal-50 p-4 text-sm text-teal-800"
            >
                {{ notice }}
            </div>

            <div
                v-if="error"
                class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-700"
            >
                {{ error }}
            </div>

            <!-- Loading -->
            <div
                v-if="loading"
                class="rounded-xl border bg-white p-8 text-center text-slate-500"
            >
                Memuat data janji konsultasi...
            </div>

            <!-- Empty -->
            <div
                v-else-if="appointments.length === 0"
                class="rounded-xl border bg-white p-10 text-center"
            >
                <h2 class="text-lg font-semibold text-slate-800">
                    Belum Ada Janji Konsultasi
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Kamu belum memiliki jadwal konsultasi.
                </p>

                <RouterLink
                    :to="{ name: 'booking' }"
                    class="mt-5 inline-block rounded-lg bg-teal-600 px-5 py-2 text-white"
                >
                    Buat Janji Sekarang
                </RouterLink>
            </div>

            <!-- Appointment List -->
            <div v-else class="space-y-4">
                <article
                    v-for="a in appointments"
                    :key="a.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">

                        <div>
                            <h2 class="font-semibold text-slate-800">
                                {{ a.doctor?.name || 'Dokter' }}
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                {{ a.doctor?.specialization?.name || 'Konsultasi Dokter' }}
                            </p>
                        </div>

                        <span
                            :class="[
                                'rounded-full px-3 py-1 text-xs font-semibold',
                                statusInfo(a.status).class
                            ]"
                        >
                            {{ statusInfo(a.status).label }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                        <p class="text-sm text-slate-600">
                            <strong>Jadwal:</strong>
                            {{ formatDateTime(a.slot_start) }}
                        </p>

                        <p
                            v-if="a.complaint"
                            class="text-sm text-slate-600"
                        >
                            <strong>Keluhan:</strong>
                            {{ a.complaint }}
                        </p>

                        <p class="text-xs text-slate-400">
                            ID Janji: #{{ a.id }}
                        </p>
                    </div>

                    <!-- Actions -->
                    <div
                        v-if="canChange(a)"
                        class="mt-5 flex flex-wrap gap-3 border-t border-slate-100 pt-4"
                    >
                        <button
                            type="button"
                            @click="openReschedule(a)"
                            :disabled="busyId === a.id"
                            class="rounded-lg border border-teal-600 px-4 py-2 text-sm font-medium text-teal-700 hover:bg-teal-50 disabled:opacity-50"
                        >
                            Jadwalkan Ulang
                        </button>

                        <button
                            type="button"
                            @click="cancel(a)"
                            :disabled="busyId === a.id"
                            class="rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:opacity-50"
                        >
                            {{ busyId === a.id ? 'Memproses...' : 'Batalkan Janji' }}
                        </button>
                    </div>

                    <p
                        v-else-if="a.status === 'booked'"
                        class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500"
                    >
                        Jadwal tidak dapat diubah melalui halaman ini karena sudah mendekati waktu konsultasi.
                    </p>

                    <!-- Reschedule Panel -->
                    <div
                        v-if="rescheduling?.id === a.id"
                        class="mt-5 rounded-lg border border-teal-200 bg-teal-50 p-4"
                    >
                        <h3 class="mb-4 font-semibold text-slate-800">
                            Pilih Jadwal Baru
                        </h3>

                        <SlotPicker
                            :key="a.id"
                            ref="picker"
                            v-model="newSlot"
                            :doctor-id="Number(a.doctor_id)"
                        />

                        <div class="mt-5 flex flex-wrap gap-3">
                            <button
                                type="button"
                                @click="submitReschedule"
                                :disabled="!newSlot || busyId === a.id"
                                class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50"
                            >
                                {{ busyId === a.id ? 'Memproses...' : 'Simpan Jadwal Baru' }}
                            </button>

                            <button
                                type="button"
                                @click="rescheduling = null; newSlot = ''"
                                :disabled="busyId === a.id"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Pagination -->
            <div
                v-if="!loading && meta.last_page > 1"
                class="mt-6 flex items-center justify-between"
            >
                <button
                    type="button"
                    @click="load(meta.current_page - 1)"
                    :disabled="meta.current_page <= 1"
                    class="rounded-lg border px-4 py-2 text-sm disabled:opacity-40"
                >
                    Sebelumnya
                </button>

                <span class="text-sm text-slate-500">
                    Halaman {{ meta.current_page }} dari {{ meta.last_page }}
                </span>

                <button
                    type="button"
                    @click="load(meta.current_page + 1)"
                    :disabled="meta.current_page >= meta.last_page"
                    class="rounded-lg border px-4 py-2 text-sm disabled:opacity-40"
                >
                    Selanjutnya
                </button>
            </div>

        </div>
    </main>
</template>
