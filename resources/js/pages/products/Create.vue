<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Category } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{
    categories: Category[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Products',
        href: '/products',
    },
    {
        title: 'Create',
        href: '/products/create',
    },
];

const form = useForm({
    category_id: null as number | null,
    name: '',
    price: '0',
    stock: '0',
    alert_threshold: '0',
});

const submit = () => {
    form.post(route('products.store'));
};
</script>

<template>
    <Head title="Product" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <h1 class="mb-4 text-xl font-bold">商品追加</h1>

            <form @submit.prevent="submit" class="space-y-6">
                <div class="grid gap-2">
                    <Label for="name">商品名</Label>
                    <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" placeholder="例：ブレスレット" />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="price">値段</Label>
                    <Input id="price" class="mt-1 block w-full" v-model="form.price" required autocomplete="price" placeholder="例：100" />
                    <InputError class="mt-2" :message="form.errors.price" />
                </div>
                <div class="grid gap-2">
                    <Label for="stock">在庫</Label>
                    <Input id="stock" class="mt-1 block w-full" v-model="form.stock" required autocomplete="stock" placeholdergtia="例：100" />
                    <InputError class="mt-2" :message="form.errors.stock" />
                </div>
                <div class="grid gap-2">
                    <Label for="alert_threshold">アラート数量</Label>
                    <Input
                        id="alert_threshold"
                        class="mt-1 block w-full"
                        v-model="form.alert_threshold"
                        required
                        autocomplete="alert_threshold"
                        placeholder="例：10"
                    />
                    <InputError class="mt-2" :message="form.errors.alert_threshold" />
                </div>
                <div class="grid gap-2">
                    <Label for="category_id">カテゴリ</Label>
                    <select 
                        id="category_id"
                        v-model="form.category_id"
                        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                        required
                    >
                        <option :value="null" disabled>選択してください</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">
                            {{ category.name }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.category_id" />
                </div>
                <div class="flex items-center gap-4">
                    <Button :disabled="form.processing">Save</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
