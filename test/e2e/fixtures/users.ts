import path from 'path';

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

export const AUTH_STATE = (role: Role): string =>
  path.resolve(__dirname, '..', '.auth', `${role}.json`);

/**
 * Daftar rute Admin terproteksi bersama untuk pengujian RBAC eskalasi vertikal
 * pada role non-admin (dosen & mahasiswa).
 */
export const ADMIN_GET_PATHS: readonly string[] = [
  '/admin/dosen',
  '/admin/mahasiswa',
  '/admin/prodi',
  '/admin/tahun-akademik',
  '/admin/dosen/topik',
  '/admin/pengajuan-judul',
  '/admin/lokasi',
  '/admin/sempro/bimbingan',
  '/admin/sempro/pendaftaran',
  '/admin/sempro/penjadwalan',
  '/admin/sempro/penilaian',
  '/admin/sempro/hasil',
  '/admin/sempro/revisi',
  '/admin/skripsi/bimbingan',
  '/admin/skripsi/pendaftaran',
  '/admin/skripsi/penjadwalan',
  '/admin/skripsi/penilaian',
  '/admin/skripsi/hasil',
  '/admin/skripsi/revisi',
  '/admin/verifikasi',
  '/admin/rubrik',
  '/admin/jejak-audit',
];

export const ADMIN_POST_PATHS: readonly string[] = [
  '/admin/dosen/store',
  '/admin/mahasiswa/store',
  '/admin/prodi/store',
  '/admin/tahun-akademik/store',
  '/admin/dosen/topik/store',
  '/admin/pengajuan-judul/store',
  '/admin/lokasi/store',
  '/admin/sempro/bimbingan/store',
  '/admin/sempro/pendaftaran/store',
  '/admin/sempro/penjadwalan/store',
  '/admin/skripsi/bimbingan/store',
  '/admin/skripsi/penjadwalan/store',
  '/admin/rubrik/store',
  '/admin/sempro/penilaian/store',
  '/admin/sempro/revisi/store',
  '/admin/skripsi/pendaftaran/store',
  '/admin/skripsi/penilaian/store',
  '/admin/skripsi/revisi/store',
  '/admin/verifikasi/store',
  '/admin/sempro/hasil/store',
  '/admin/skripsi/hasil/store',
];
