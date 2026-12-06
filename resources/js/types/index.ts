import type { PageProps } from '@inertiajs/core';
import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData extends PageProps {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface Category {
    id: number;
    name: string;
    created_at: string;
    updated_at: string;
}

export type StockMovementType = 'initial' | 'purchase' | 'sale' | 'disposal' | 'adjustment';

export interface StockMovement {
    id: number;
    type: StockMovementType;
    user_id: number;
    quantity: number;
    note: string;
    created_at: string;
    updated_at: string;
    product: Product[];
}

export const stockMovementTypeLabels: Record<StockMovementType, string> = {
    initial: '初期在庫',
    purchase: '入荷',
    sale: '販売',
    disposal: '廃棄',
    adjustment: '調整',
};

export interface Product {
    id: number;
    category_id: number;
    name: string;
    price: number;
    stock: number;
    alert_threshold: number;
    deleted_at: string;
    created_at: string;
    updated_at: string;
    category?: Category;
    stockMovements?: StockMovement[];
    // saleItems?: SaleItem[];
}

export type BreadcrumbItemType = BreadcrumbItem;
