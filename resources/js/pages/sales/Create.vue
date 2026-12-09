<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Product } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type SaleProduct = Pick<Product, 'id' | 'name' | 'price' | 'stock'>;

type CartRow = {
    product_id: number;
    name: string;
    price: number;
    quantity: number;
};

const props = defineProps<{
    products: SaleProduct[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Sales',
        href: '/sales/create',
    },
];

const selectedProductId = ref<number | null>(null);
const selectedQuantity = ref(1);

const selectedProduct = computed(() => props.products.find((product) => product.id === selectedProductId.value));

const cart = ref<CartRow[]>([]);

const addToCart = () => {
    const product = selectedProduct.value;
    if (!product) return;

    const existing = cart.value.find((row) => row.product_id === product.id);

    if (existing) {
        existing.quantity += selectedQuantity.value;
    } else {
        cart.value.push({
            product_id: product.id,
            name: product.name,
            price: product.price,
            quantity: selectedQuantity.value,
        });
    }

    selectedProductId.value = null;
    selectedQuantity.value = 1;
};

const removeRow = (index: number) => {
    cart.value.splice(index, 1);
};

const total = computed(() => cart.value.reduce((sum, row) => sum + row.price * row.quantity, 0));

const form = useForm<{ items: { product_id: number; quantity: number }[] }>({
    items: [],
});

const canSubmit = computed(() => cart.value.length > 0 && cart.value.every((row) => Number.isInteger(row.quantity) && row.quantity >= 1));

const submit = () => {
    form.items = cart.value.map((row) => ({
        product_id: row.product_id,
        quantity: row.quantity,
    }));

    form.post(route('sales.store'), {
        preserveScroll: true,
        onSuccess: () => {
            cart.value = [];
        },
    });
};

const rowError = (index: number, field: 'product_id' | 'quantity') => (form.errors as Record<string, string>)[`items.${index}.${field}`];

const inputClass = 'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm';
</script>

<template>
    <Head title="会計" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-4">
            <h1 class="mb-4 text-xl font-bold">会計</h1>

            <div class="mb-6 grid gap-4 sm:grid-cols-[1fr_120px_auto] sm:items-end">
                <div class="grid gap-2">
                    <Label for="product">商品</Label>
                    <select id="product" v-model="selectedProductId" :class="inputClass">
                        <option :value="null" disabled>選択してください</option>
                        <option v-for="product in products" :key="product.id" :value="product.id" :disabled="product.stock === 0">
                            {{ product.name }}（{{ product.price.toLocaleString() }}円・在庫 {{ product.stock }}）
                        </option>
                    </select>
                </div>

                <div class="grid gap-2">
                    <Label for="quantity">数量</Label>
                    <input id="quantity" v-model.number="selectedQuantity" type="number" min="1" :class="inputClass" />
                </div>

                <Button type="button" variant="secondary" :disabled="!selectedProduct" @click="addToCart"> カートに追加 </Button>
            </div>

            <p v-if="cart.length === 0" class="text-sm text-muted-foreground">カートは空です。</p>

            <table v-else class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="px-3 py-2">商品名</th>
                        <th class="px-3 py-2 text-right">単価</th>
                        <th class="w-28 px-3 py-2">数量</th>
                        <th class="px-3 py-2 text-right">小計</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, index) in cart" :key="row.product_id" class="border-b align-top">
                        <td class="px-3 py-2">
                            {{ row.name }}
                            <InputError :message="rowError(index, 'product_id')" />
                        </td>
                        <td class="px-3 py-2 text-right">{{ row.price.toLocaleString() }}円</td>
                        <td class="px-3 py-2">
                            <input v-model.number="row.quantity" type="number" min="1" :class="inputClass" />
                            <InputError :message="rowError(index, 'quantity')" />
                        </td>
                        <td class="px-3 py-2 text-right">{{ (Number(row.quantity) ? row.price * row.quantity : 0).toLocaleString() }}円</td>
                        <td class="px-3 py-2 text-right">
                            <button type="button" class="text-destructive" @click="removeRow(index)">削除</button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-6 flex items-center justify-end gap-6">
                <p class="text-lg">
                    合計 <span class="text-2xl font-bold">{{ total.toLocaleString() }}</span> 円
                </p>
                <Button :disabled="!canSubmit || form.processing" @click="submit">会計を確定</Button>
            </div>
            <InputError class="mt-2 text-right" :message="form.errors.items" />
        </div>
    </AppLayout>
</template>
