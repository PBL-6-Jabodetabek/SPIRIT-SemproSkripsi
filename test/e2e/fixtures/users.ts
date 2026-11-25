/**
 * Kredensial akun seed:
 * - admin: database/seeders/AdminSeeder.php
 * - dosen: database/seeders/DummyDosenSeeder.php (memiliki baris profil aktif di tabel `dosen`)
 * - mahasiswa: database/seeders/DummyMahasiswaSeeder.php (memiliki baris profil aktif di tabel `mahasiswa`)
 * Dapat di-override via environment variable untuk lingkungan staging.
 */
export type Role = 'admin' | 'dosen' | 'mahasiswa';

export const USERS: Record<Role, { email: string; password: string }> = {
  admin: {
    email: process.env.E2E_ADMIN_EMAIL ?? 'admin@spirit.ac.id',
    password: process.env.E2E_ADMIN_PASSWORD ?? 'admin#123',
  },
  dosen: {
    email: process.env.E2E_DOSEN_EMAIL ?? 'bambang.wahyudi@spirit.ac.id',
    password: process.env.E2E_DOSEN_PASSWORD ?? 'User#123',
  },
  mahasiswa: {
    email: process.env.E2E_MAHASISWA_EMAIL ?? 'aditya.pratama@student.spirit.ac.id',
    password: process.env.E2E_MAHASISWA_PASSWORD ?? 'User#123',
  },
};

import path from 'path';

export const AUTH_STATE = (role: Role): string =>
  path.resolve(__dirname, '..', '.auth', `${role}.json`);

