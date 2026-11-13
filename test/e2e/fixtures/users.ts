/**
 * Kredensial akun seed (sumber: database/seeders/UserSeeder.php).
 * Dapat di-override via environment variable untuk lingkungan staging.
 */
export type Role = 'admin' | 'dosen' | 'mahasiswa';

export const USERS: Record<Role, { email: string; password: string }> = {
  admin: {
    email: process.env.E2E_ADMIN_EMAIL ?? 'admin@spirit.ac.id',
    password: process.env.E2E_ADMIN_PASSWORD ?? 'admin#123',
  },
  dosen: {
    email: process.env.E2E_DOSEN_EMAIL ?? 'dosen@spirit.ac.id',
    password: process.env.E2E_DOSEN_PASSWORD ?? 'dosen#123',
  },
  mahasiswa: {
    email: process.env.E2E_MAHASISWA_EMAIL ?? 'mahasiswa@spirit.ac.id',
    password: process.env.E2E_MAHASISWA_PASSWORD ?? 'mahasiswa#123',
  },
};

import path from 'path';

export const AUTH_STATE = (role: Role): string =>
  path.resolve(__dirname, '..', '.auth', `${role}.json`);

