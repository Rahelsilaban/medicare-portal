<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import SlotPicker from '../components/SlotPicker.vue';
import { api, errorMessage } from '../lib/api';
import { formatDateTime } from '../lib/date';

const router = useRouter();

// Langkah: 1 = pilih dokter, 2 = pilih slot, 3 = konfirmasi
const step = ref(1);

const specializations = ref([]);
const specializationId = ref('');
const doctors = ref([]);
const loadingDoctors = ref(false);

const doctor = ref(null);
const slotStart = ref('');
const complaint = ref('');

const submitting = ref(false);
const error = ref('');
const picker = ref(null);

const slotLabel = computed(() =>
    slotStart.value ? formatDateTime(slotStart.value) : ''
);

async function loadDoctors() {
    loadingDoctors.value = true;
    error.value = '';

    try {
        const params = specializationId.value
            ? { specialization_id: specializationId.value }
            : {};

        // Route backend: GET /api/v1/doctors
        const { data } = await api.get('/doctors', { params });

        doctors.value = data.data;

        specializations.value = collectSpecializations(doctors.value);
    } catch (e) {
        error.value = errorMessage(
            e,
            'Gagal memuat daftar dokter.'
        );
    } finally {
        loadingDoctors.value = false;
    }
}

function collectSpecializations(list) {
    const map = new Map();

    for (const d of list) {
        if (d.specialization) {
            map.set(
                d.specialization.id,
                d.specialization.name
            );
        }
    }

    return [...map]
        .map(([id, name]) => ({ id, name }))
        .sort((a, b) => a.name.localeCompare(b.name));
}

onMounted(loadDoctors);

watch(specializationId, loadDoctors);

function chooseDoctor(d) {
    doctor.value = d;
    slotStart.value = '';
    complaint.value = '';
    step.value = 2;
}

function back() {
    error.value = '';

    if (step.value > 1) {
        step.value -= 1;
    }
}

async function submit() {
    if (!doctor.value || !slotStart.value) {
        error.value = 'Silakan pilih dokter dan jadwal terlebih dahulu.';
        return;
    }

    submitting.value = true;
    error.value = '';

    try {
        await api.post('/patient/appointments', {
            doctor_id: doctor.value.id,
            slot_start: slotStart.value,
            complaint: complaint.value || null,
        });

        await router.push({
            name: 'appointments',
            query: { booked: '1' },
        });
    } catch (e) {
        error.value = errorMessage(
            e,
            'Gagal membuat janji.'
        );

        if (e.response?.status === 409) {
            step.value = 2;
            slotStart.value = '';
            picker.value?.reload();
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <main class="min-h-screen bg-slate-50 px-4 py-8">
        <div class="mx-auto max-w-3xl">

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-800">
                    Buat Janji Konsultasi
                </h1>

                <p class="mt-2 text-sm text-slate-500">
                    Pilih dokter dan jadwal konsultasi yang tersedia.
                </p>
            </div>

            <!-- Progress -->
            <div class="mb-8 flex items-center gap-3 text-sm">
                <span
                    v-for="number in 3"
                    :key="number"
                    :class="[
                        'flex h-9 w-9 items-center justify-center rounded-full font-semibold',
                        step >= number
                            ? 'bg-teal-600 text-white'
                            : 'bg-slate-200 text-slate-500'
                    ]"
                >
                    {{ number }}
                </span>

                <span class="text-slate-500">
                    {{ ['Pilih Dokter', 'Pilih Jadwal', 'Konfirmasi'][step - 1] }}
                </span>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

                <p
                    v-if="error"
                    class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ error }}
                </p>

                <!-- STEP 1: Pilih dokter -->
                <section v-if="step === 1">
                    <h2 class="mb-4 text-lg font-semibold text-slate-800">
                        Pilih Dokter
                    </h2>

                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Spesialisasi
                    </label>

                    <select
                        v-model="specializationId"
                        class="mb-5 w-full rounded-lg border border-slate-300 p-3"
                    >
                        <option value="">Semua Spesialisasi</option>

                        <option
                            v-for="item in specializations"
                            :key="item.id"
                            :value="String(item.id)"
                        >
                            {{ item.name }}
                        </option>
                    </select>

                    <div v-if="loadingDoctors" class="py-6 text-center text-slate-500">
                        Memuat daftar dokter...
                    </div>

                    <div
                        v-else-if="doctors.length === 0"
                        class="rounded-lg bg-slate-50 p-5 text-center text-slate-500"
                    >
                        Belum ada dokter yang tersedia.
                    </div>

                    <div v-else class="space-y-3">
                        <button
                            v-for="d in doctors"
                            :key="d.id"
                            type="button"
                            @click="chooseDoctor(d)"
                            class="w-full rounded-lg border border-slate-200 p-4 text-left transition hover:border-teal-500 hover:bg-teal-50"
                        >
                            <p class="font-semibold text-slate-800">
                                {{ d.name }}
                            </p>

                            <p class="mt-1 text-sm text-slate-500">
                                {{ d.specialization?.name || 'Dokter' }}
                            </p>

                            <p
                                v-if="d.bio"
                                class="mt-2 text-sm text-slate-600"
                            >
                                {{ d.bio }}
                            </p>
                        </button>
                    </div>
                </section>

                <!-- STEP 2: Pilih jadwal -->
                <section v-else-if="step === 2">
                    <h2 class="mb-2 text-lg font-semibold text-slate-800">
                        Pilih Jadwal
                    </h2>

                    <p class="mb-5 text-sm text-slate-500">
                        Dokter: {{ doctor?.name }}
                    </p>

                    <SlotPicker
                        v-if="doctor"
                        ref="picker"
                        v-model="slotStart"
                        :doctor-id="doctor.id"
                    />

                    <div class="mt-6 flex justify-between">
                        <button
                            type="button"
                            @click="back"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-slate-700"
                        >
                            Kembali
                        </button>

                        <button
                            type="button"
                            :disabled="!slotStart"
                            @click="step = 3"
                            class="rounded-lg bg-teal-600 px-5 py-2 text-white disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Lanjut
                        </button>
                    </div>
                </section>

                <!-- STEP 3: Konfirmasi -->
                <section v-else-if="step === 3">
                    <h2 class="mb-5 text-lg font-semibold text-slate-800">
                        Konfirmasi Janji
                    </h2>

                    <div class="space-y-3 rounded-lg bg-slate-50 p-4">
                        <div>
                            <p class="text-sm text-slate-500">Dokter</p>
                            <p class="font-medium text-slate-800">
                                {{ doctor?.name }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Spesialisasi</p>
                            <p class="font-medium text-slate-800">
                                {{ doctor?.specialization?.name || 'Dokter' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Jadwal</p>
                            <p class="font-medium text-slate-800">
                                {{ slotLabel }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <label
                            for="complaint"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Keluhan (opsional)
                        </label>

                        <textarea
                            id="complaint"
                            v-model="complaint"
                            rows="4"
                            maxlength="2000"
                            placeholder="Tuliskan keluhan yang ingin dikonsultasikan..."
                            class="w-full rounded-lg border border-slate-300 p-3"
                        ></textarea>
                    </div>

                    <div class="mt-6 flex flex-wrap justify-between gap-3">
                        <button
                            type="button"
                            @click="back"
                            :disabled="submitting"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-slate-700"
                        >
                            Kembali
                        </button>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="submitting"
                            class="rounded-lg bg-teal-600 px-5 py-2 font-medium text-white disabled:opacity-50"
                        >
                            {{ submitting ? 'Memproses...' : 'Buat Janji' }}
                        </button>
                    </div>
                </section>

            </div>

        </div>
    </main>
</template>
