# ERD (Dokumen A)
```mermaid
erDiagram
  users ||--o{ family_members : punya
  users ||--|| preferences : atur
  users ||--o{ meal_plans : miliki
  users ||--o{ chat_logs : kirim
  meal_plans ||--o{ meal_plan_items : berisi
  recipes ||--o{ meal_plan_items : dipakai
  recipes ||--o{ recipe_ingredients : terdiri
  ingredients ||--o{ recipe_ingredients : dipakai
```
Kolom lengkap: lihat `database.sql`.
