<script setup>
import AppButton from '@/Components/AppButton.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import DateInput from '@/Components/DateInput.vue';
import FormField from '@/Components/FormField.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'Simpan Pengeluaran',
    },
    cancelHref: {
        type: String,
        default: '',
    },
});

defineEmits(['submit', 'cancel']);
</script>

<template>
    <form class="space-y-5" @submit.prevent="$emit('submit')">
        <div class="grid gap-5 md:grid-cols-2">
            <FormField id="expense_date" label="Tanggal" :error="form.errors.expense_date">
                <DateInput id="expense_date" v-model="form.expense_date" required />
            </FormField>

            <FormField id="amount" label="Nominal" :error="form.errors.amount">
                <CurrencyInput id="amount" v-model="form.amount" required />
            </FormField>

            <FormField id="category" label="Kategori" :error="form.errors.category" class="md:col-span-2">
                <TextInput id="category" v-model="form.category" class="block w-full" placeholder="Contoh: Listrik, Plastik, Transportasi" required />
            </FormField>

            <FormField id="description" label="Deskripsi" :error="form.errors.description" class="md:col-span-2">
                <TextareaInput id="description" v-model="form.description" />
            </FormField>
        </div>

        <div class="flex justify-end gap-2">
            <AppButton type="button" variant="secondary" :href="cancelHref || null" @click="$emit('cancel')">Batal</AppButton>
            <AppButton type="submit" :loading="form.processing">{{ submitLabel }}</AppButton>
        </div>
    </form>
</template>
