<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Category } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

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

// 削除のモーダル
const open = ref(false);
const target = ref<Category | null>(null);
const errorMessage = ref('');
const processing = ref(false);

const openDelete = (category: Category) => {
    target.value = category;
    errorMessage.value = '';
    open.value = true;
};

const destroy = () => {
    if (!target.value) return;

    router.delete(route('categories.destroy', { category: target.value.id }), {
        preserveScroll: true,
        onStart: () => {
            processing.value = true;
        },
        onSuccess: () => {
            open.value = false;
        },
        onError: (errors) => {
            errorMessage.value = errors.category ?? '削除できませんでした';
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};
</script>

<template>
    <Head title="カテゴリ一覧" />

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
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="category in categories" :key="category.id" class="border-b">
                        <td class="px-3 py-2">{{ category.id }}</td>
                        <td class="px-3 py-2">{{ category.name }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('categories.edit', { category: category.id })">編集</Link>
                                <button type="button" class="text-destructive" :disabeld="processing" @click="openDelete(category)">削除</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog v-model:open="open">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>「{{ target?.name }}」を削除しますか？</DialogTitle>
                    <DialogDescription>削除すると元に戻せません。</DialogDescription>
                </DialogHeader>

                <p v-if="errorMessage" class="text-sm text-destructive">{{ errorMessage }}</p>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button variant="secondary">キャンセル</Button>
                    </DialogClose>
                    <Button variant="destructive" @click="destroy">削除する</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
