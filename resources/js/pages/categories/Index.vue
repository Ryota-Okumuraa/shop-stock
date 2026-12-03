<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Category } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Categories',
        href: '/categories',
    },
];

defineProps<{
    categories: Category[];
}>();
</script>

<template>
    <Head title="Category" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <div class="mb-4 flex items-center justify-between">
                <h1 class="text-xl font-bold">カテゴリ一覧</h1>
                <Button as-child>
                    <Link :href="route('categories.create')">追加</Link>
                </Button>
            </div>

            <!-- 0件のとき -->
            <p v-if="categories.length === 0" class="text-sm text-muted-foreground">カテゴリはまだありません。</p>

            <!-- 1件以上のとき -->
            <table v-else class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="px-3 py-2">ID</th>
                        <th class="px-3 py-2">名前</th>
                        <th class="px-3 pu-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="category in categories" :key="category.id" class="border-b">
                        <td class="px-3 py-2">{{ category.id }}</td>
                        <td class="px-3 py-2">{{ category.name }}</td>
                        <td class="px-3 py-3 text-right">
                          <Link :href="route('categories.edit', { category: category.id })">編集</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
