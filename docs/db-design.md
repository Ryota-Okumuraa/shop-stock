```mermaid
erDiagram
    categories ||--o{ products : "has"
    users ||--o{ sales : ""
    users ||--o{ stock_movements : ""
    sales ||--|{ sale_items : ""
    products ||--o{ stock_movements : ""
    products ||--o{ sale_items : ""

users {
  bigint id PK
  string name
  string email UK
  timestamp email_verified_at "nullable"
  string remember_token "nullable"
  string password
  string role
  timestamp created_at
  timestamp updated_at
}

categories {
  bigint id PK
  string name UK
  timestamp created_at
  timestamp updated_at
}

products {
  bigint id PK
  bigint category_id FK
  string name
  int price
  int stock
  int alert_threshold
  timestamp deleted_at "nullable"
  timestamp created_at
  timestamp updated_at
}

stock_movements {
  bigint id PK
  bigint product_id FK
  bigint user_id FK
  string type
  int quantity "入荷はプラス、出庫・売上はマイナス"
  string note "nullable"
  timestamp created_at
  timestamp updated_at
}

sales {
  bigint id PK
  bigint user_id FK
  int total
  timestamp sold_at
  timestamp created_at
  timestamp updated_at
}

sale_items {
  bigint id PK
  bigint sale_id FK
  bigint product_id FK
  int quantity
  int unit_price
  timestamp created_at
  timestamp updated_at
}
```

sale_itemsはsale_idとproduct_idの組み合わせを一意にする。
sale_items.unit_priceは販売した時点の価格を記録する。
productsは論理削除（deleted_at）。商品名の重複は、削除されていない商品の中でだけ禁止する。
