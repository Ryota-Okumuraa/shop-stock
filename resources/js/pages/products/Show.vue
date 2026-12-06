<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    type BreadcrumbItem,
    type Category,
    type Product,
    type StockMovement,
    type StockMovementType,
    stockMovementTypeLabels,
    type User,
} from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface StockMovementDetail extends StockMovement {
    user: Pick<User, 'id' | 'name'>;
}

interface ProductDetail extends Product {
    category: Category;
    stock_movements: StockMovementDetail[];
}

const selectableTypes: StockMovementType[] = ['purchase', 'disposal', 'adjustment'];

const props = defineProps<{
    product: ProductDetail;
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

const open = ref(false);

const form = useForm({
    type: 'purchase',
    quantity: 1,
    note: '',
});

const openRecord = () => {
    form.reset();
    form.clearErrors();
    open.value = true;
};

const submit = () => {
    form.post(route('products.stock-movements.store', { product: props.product.id }), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
};

const formatDate = (value: string) => new Date(value).toLocaleString('ja-JP');
const formatQuantity = (value: number) => (value > 0 ? `+${value}` : `${value}`);
</script>

<template>
    <Head :title="`商品詳細 - ${product.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <div class="mb-4 flex items-center justify-between">
                <h1 class="text-xl font-bold">{{ product.name }}</h1>
                <div class="flex gap-2">
                    <Button @click="openRecord">在庫を記録</Button>
                    <Button as-child variant="secondary">
                        <Link :href="route('products.edit', { product: product.id })">編集</Link>
                    </Button>
                </div>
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

            <section class="mt-8">
                <h2 class="mb-4 text-lg font-bold">在庫の履歴</h2>

                <p v-if="product.stock_movements.length === 0" class="text-sm text-muted-foreground">履歴はまだありません。</p>

                <table v-else class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="px-3 py-2">日時</th>
                            <th class="px-3 py-2">種類</th>
                            <th class="px-3 py-2 text-right">数量</th>
                            <th class="px-3 py-2">記録した人</th>
                            <th class="px-3 py-2">メモ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="movement in product.stock_movements" :key="movement.id" class="border-b">
                            <td class="px-3 py-2">{{ formatDate(movement.created_at) }}</td>
                            <td class="px-3 py-2">{{ stockMovementTypeLabels[movement.type] }}</td>
                            <td class="px-3 py-2 text-right">{{ formatQuantity(movement.quantity) }}</td>
                            <td class="px-3 py-2">{{ movement.user.name }}</td>
                            <td class="px-3 py-2">{{ movement.note }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <div class="mt-6">
                <Link :href="route('products.index')" class="text-sm text-muted-foreground hover:underline"> 一覧に戻る </Link>
            </div>
        </div>
        <Dialog v-model:open="open">
            <DialogContent>
                <form class="space-y-4" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>在庫を記録</DialogTitle>
                        <DialogDescription>現在の在庫：{{ product.stock }}</DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="type">種類</Label>
                        <select id="type" v-model="form.type" class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm">
                            <option v-for="type in selectableTypes" :key="type" :value="type">
                                {{ stockMovementTypeLabels[type] }}
                            </option>
                        </select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="quantity">数量</Label>
                        <Input id="quantity" v-model="form.quantity" type="number" />
                        <InputError :message="form.errors.quantity" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="note">メモ</Label>
                        <Input id="note" v-model="form.note" placeholder="例：仕入れ先から納品" />
                        <InputError :message="form.errors.note" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="secondary">キャンセル</Button>
                        </DialogClose>
                        <Button type="submit" :disabled="form.processing">記録する</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
