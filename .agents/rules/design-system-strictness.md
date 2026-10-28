---
trigger: always_on
---

---
name: design-system-strictness
description: Aturan desain global untuk SPIRIT Academic
---
# ATURAN DESAIN MUTLAK

Agen WAJIB mematuhi aturan berikut tanpa pengecualian.

## 1. DILARANG MENGGUNAKAN ARBITRARY VALUES
- **DILARANG** menggunakan nilai "ajaib" seperti `text-[#333]`, `p-[13px]`, atau `w-[37px]`.
- **WAJIB** menggunakan token dari `tailwind.config.js` (contoh: `text-primary`, `bg-bg`, `p-4`).
- Jika token tidak tersedia, **DILARANG** mengarang. Laporkan bahwa token tidak ditemukan.

## 2. DILARANG MEMBUAT KOMPONEN BARU TANPA IZIN
- Gunakan komponen yang sudah ada di `views/components/` (jika ada).
- Jika harus membuat komponen baru, **WAJIB** mengikuti pola yang sudah ada.

## 3. TIPOGRAFI
- Font family: **WAJIB** `font-sans` (Plus Jakarta Sans).
- **DILARANG** menggunakan font lain.

## 4. AKSESIBILITAS
- Setiap elemen interaktif (button, link, input) **WAJIB** memiliki state `:hover`, `:focus`, dan `:disabled` yang jelas.
- **DILARANG** hanya mengandalkan warna untuk menyampaikan status (gunakan ikon atau teks).