<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Product } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps<{
    product: Product;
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
        title: props.product.name,
        href: `/products/${props.product.id}`,
    },
];
</script>

<template>
    <Head :title="`商品詳細 - ${product.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <div class="mb-4 flex items-center justify-between">
                <h1 class="text-xl font-bold">{{ product.name }}</h1>
                <Button as-child variant="secondary">
                    <Link :href="route('products.edit', { product: product.id })">編集</Link>
                </Button>
            </div>

            <dl class="grid gap-4">
                <div>
                    <dt class="text-sm text-muted-foreground">カテゴリ</dt>
                    <dd>{{ product.category.name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">値段</dt>
                    <dd>{{ product.price.toLocaleString() }}円</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">在庫</dt>
                    <dd>{{ product.stock }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">アラート数量</dt>
                    <dd>{{ product.alert_threshold }}</dd>
                </div>
            </dl>

            <div class="mt-6">
                <Link :href="route('products.index')" class="text-sm text-muted-foreground hover:underline"> 一覧に戻る </Link>
            </div>
        </div>
    </AppLayout>
</template>
