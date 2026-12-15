
<script setup>
import { computed, ref, watch } from 'vue';
import { api, errorMessage } from '../lib/api';
import { addDays, formatDate, toYmd } from '../lib/date';

const props = defineProps({
    doctorId: { type: Number, required: true },
});

const selected = defineModel({
    type: String,
    default: '',
});

const today = new Date();
const minDate = toYmd(today);
const maxDate = toYmd(addDays(today, 30));

const date = ref(minDate);
const slots = ref([]);
const loading = ref(false);
const error = ref('');

const label = computed(() => (
    date.value ? formatDate(date.value) : ''
));

let requestNo = 0;

async function load() {
    selected.value = '';
    slots.value = [];
    error.value = '';

    if (!date.value) {
        return;
    }

    const current = ++requestNo;
    loading.value = true;

    try {
        const { data } = await api.get(
            `/doctors/${props.doctorId}/slots`,
            {
                params: { date: date.value },
            }
        );

        if (current === requestNo) {
            slots.value = data.data.slots;
        }
    } catch (e) {
        if (current === requestNo) {
            error.value = errorMessage(
                e,
                'Gagal memuat slot.'
            );
        }
    } finally {
        if (current === requestNo) {
            loading.value = false;
        }
    }
}

watch(
    [() => props.doctorId, date],
    load,
    { immediate: true }
);

defineExpose({ reload: load });
</script>

<template>
    <section class="space-y-4">
        <div>
            <label
                for="appointment-date"
                class="mb-2 block font-medium text-slate-700"
            >
                Pilih Tanggal
            </label>

            <input
                id="appointment-date"
                v-model="date"
                type="date"
                :min="minDate"
                :max="maxDate"
                class="w-full rounded-lg border border-slate-300 p-3"
            />

            <p class="mt-1 text-sm text-slate-500">
                {{ label }}
            </p>
        </div>

        <div v-if="loading" class="text-sm text-slate-500">
            Memuat jadwal dokter...
        </div>

        <p v-else-if="error" class="text-sm text-red-600">
            {{ error }}
        </p>

        <div v-else-if="slots.length === 0"
             class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">
            Tidak ada slot tersedia pada tanggal ini.
        </div>

        <div v-else>
            <p class="mb-3 font-medium text-slate-700">
                Pilih Jam Praktik
            </p>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <button
                    v-for="slot in slots"
                    :key="slot.start_at"
                    type="button"
                    @click="selected = slot.start_at"
                    :class="[
                        'rounded-lg border p-3 text-sm transition',
                        selected === slot.start_at
                            ? 'border-teal-600 bg-teal-50 text-teal-700'
                            : 'border-slate-300 hover:border-teal-500'
                    ]"
                >
                    {{ slot.start }} - {{ slot.end }}
                </button>
            </div>
        </div>

        <p v-if="selected" class="text-sm text-teal-700">
            Jam terpilih: {{ selected }}
        </p>
    </section>
</template>
