<script setup lang="ts">
import Button from '@/components/ui/button/Button.vue';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Category, type Product } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface ProductDetail extends Product {
    category: Category;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Products',
        href: '/products',
    },
];

defineProps<{
    products: ProductDetail[];
}>();

const open = ref(false);
const target = ref<Product | null>(null);
const errorMessage = ref('');
const processing = ref(false);

const openDelete = (product: Product) => {
    target.value = product;
    errorMessage.value = '';
    open.value = true;
};

const destroy = () => {
    if (!target.value) return;

    router.delete(route('products.destroy', { product: target.value.id }), {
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
    <Head title="商品一覧" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <div class="mb-4 flex items-center justify-between">
                <h1 class="text-xl font-bold">商品一覧</h1>
                <Button as-child>
                    <Link :href="route('products.create')">追加</Link>
                </Button>
            </div>

            <p v-if="products.length === 0" class="text-sm text-muted-foreground">商品はまだありません。</p>

            <table v-else class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="px-3 py-2">ID</th>
                        <th class="px-3 py-2">カテゴリ</th>
                        <th class="px-3 py-2">名前</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="product in products" :key="product.id" class="border-b">
                        <td class="px-3 py-2">{{ product.id }}</td>
                        <td class="px-3 py-2">{{ product.category.name }}</td>
                        <td class="px-3 py-2">{{ product.name }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-3">
                                <Link :href="route('products.show', { product: product.id })">詳細</Link>
                                <Link :href="route('products.edit', { product: product.id })">編集</Link>
                                <button type="button" class="text-destructive" :disabled="processing" @click="openDelete(product)">削除</button>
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
