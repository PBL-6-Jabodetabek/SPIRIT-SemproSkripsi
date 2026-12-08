import { expect, Locator, Page, Response } from '@playwright/test';

/**
 * Page Object Model (POM) untuk halaman login (views/login/index.php).
 * Mematuhi prioritas selector aksesibilitas (getByLabel, getByRole) sesuai SKILL.md.
 */
export class LoginPage {
  readonly emailInput: Locator;
  readonly passwordInput: Locator;
  readonly submitButton: Locator;
  readonly alertMessage: Locator;

  constructor(private readonly page: Page) {
    this.emailInput = page.getByLabel(/email/i);
    this.passwordInput = page.getByRole('textbox', { name: /password|kata sandi/i });
    this.submitButton = page.getByRole('button', { name: /login|masuk/i });
    this.alertMessage = page.getByRole('alert');
  }

  async goto(): Promise<void> {
    await this.page.goto('/login');
  }

  async login(email: string, password: string): Promise<void> {
    await this.emailInput.fill(email);
    await this.passwordInput.fill(password);
    await this.submitButton.click();
  }

  async expectOnLogin(): Promise<void> {
    await expect(this.page).toHaveURL(/\/login$/);
    await expect(this.emailInput).toBeVisible();
    await expect(this.passwordInput).toBeVisible();
    await expect(this.submitButton).toBeVisible();
  }

  async expectErrorMessage(pattern: string | RegExp): Promise<void> {
    await expect(this.alertMessage).toBeVisible();
    await expect(this.alertMessage).toHaveText(pattern);
  }
}

/**
 * POM bersama untuk halaman daftar Admin yang memiliki pencarian, tabel, dan tautan tambah.
 */
export class AdminCrudListPage {
  readonly heading: Locator;
  readonly searchInput: Locator;
  readonly table: Locator;

  constructor(
    protected readonly page: Page,
    protected readonly basePath: string,
    headingPattern: RegExp,
    searchSelector = 'input[name="q"]'
  ) {
    this.heading = page.locator('main').getByRole('heading', { name: headingPattern });
    this.searchInput = page.locator(searchSelector);
    this.table = page.locator('table');
  }

  async goto(query = ''): Promise<Response | null> {
    const target = query !== '' ? `${this.basePath}${query}` : this.basePath;
    return this.page.goto(target);
  }

  async gotoCreate(): Promise<Response | null> {
    return this.page.goto(`${this.basePath}/create`);
  }

  async gotoStoreDirectly(): Promise<Response | null> {
    return this.page.goto(`${this.basePath}/store`);
  }

  async gotoDetail(id: string, suffix = ''): Promise<Response | null> {
    return this.page.goto(`${this.basePath}/${id}${suffix}`);
  }
}

/**
 * POM untuk Master Lokasi Sidang Admin (/admin/lokasi).
 */
export class AdminLokasiPage extends AdminCrudListPage {
  readonly addLink: Locator;
  readonly gedungInput: Locator;
  readonly ruanganInput: Locator;
  readonly jenisPelaksanaanSelect: Locator;
  readonly linkInput: Locator;
  readonly submitButton: Locator;

  constructor(page: Page) {
    super(page, '/admin/lokasi', /manajemen lokasi/i, 'input[name="q"]');
    this.addLink = page.getByRole('link', { name: /tambah lokasi/i });
    this.gedungInput = page.locator('#gedung');
    this.ruanganInput = page.locator('#ruangan');
    this.jenisPelaksanaanSelect = page.locator('#jenis_pelaksanaan');
    this.linkInput = page.locator('#link');
    this.submitButton = page.getByRole('button', { name: /simpan data/i });
  }
}

/**
 * POM untuk Penjadwalan Sidang Admin (/admin/sempro/penjadwalan & /admin/skripsi/penjadwalan).
 */
export class AdminPenjadwalanPage extends AdminCrudListPage {
  readonly scheduleDateInput: Locator;
  readonly scheduleStartInput: Locator;
  readonly studentSelect: Locator;
  readonly calendarPrevButton: Locator;
  readonly calendarNextButton: Locator;

  constructor(
    page: Page,
    basePath: '/admin/sempro/penjadwalan' | '/admin/skripsi/penjadwalan' = '/admin/sempro/penjadwalan',
    headingPattern: RegExp = basePath.includes('skripsi')
      ? /penjadwalan sidang skripsi/i
      : /penjadwalan seminar proposal/i
  ) {
    super(page, basePath, headingPattern, '#schedule-search');
    this.scheduleDateInput = page.locator('#schedule-date');
    this.scheduleStartInput = page.locator('#schedule-start');
    this.studentSelect = page.locator('#student-name');
    this.calendarPrevButton = page.locator('#calendar-prev');
    this.calendarNextButton = page.locator('#calendar-next');
  }
}

/**
 * POM untuk Rubrik Penilaian Admin (/admin/rubrik).
 */
export class AdminRubrikPage extends AdminCrudListPage {
  readonly addLink: Locator;
  readonly namaInput: Locator;
  readonly tipeSelect: Locator;
  readonly tahunAkademikSelect: Locator;
  readonly totalBobotWrap: Locator;
  readonly submitButton: Locator;

  constructor(page: Page) {
    super(page, '/admin/rubrik', /rubrik penilaian/i, '#q');
    this.addLink = page.getByRole('link', { name: /tambah rubrik/i });
    this.namaInput = page.locator('#nama');
    this.tipeSelect = page.locator('#tipe');
    this.tahunAkademikSelect = page.locator('#tahun_akademik_id');
    this.totalBobotWrap = page.locator('#total-bobot-wrap');
    this.submitButton = page.getByRole('button', { name: /simpan/i });
  }
}

/**
 * POM untuk Topik Dosen Admin (/admin/dosen/topik).
 */
export class AdminTopikDosenPage extends AdminCrudListPage {
  readonly addLink: Locator;
  readonly dosenFilter: Locator;
  readonly tahunAkademikFilter: Locator;
  readonly judulInput: Locator;
  readonly uraianInput: Locator;
  readonly kuotaMinInput: Locator;
  readonly kuotaMaxInput: Locator;
  readonly dosenSelect: Locator;
  readonly tahunAkademikSelect: Locator;
  readonly submitButton: Locator;

  constructor(page: Page) {
    super(page, '/admin/dosen/topik', /topik dosen/i, 'input[name="q"]');
    this.addLink = page.getByRole('link', { name: /tambah topik/i });
    this.dosenFilter = page.locator('select[name="dosen_id"]');
    this.tahunAkademikFilter = page.locator('select[name="tahun_akademik_id"]');
    this.judulInput = page.locator('#judul');
    this.uraianInput = page.locator('#uraian');
    this.kuotaMinInput = page.locator('#kuota_min');
    this.kuotaMaxInput = page.locator('#kuota_max');
    this.dosenSelect = page.locator('#dosen_id');
    this.tahunAkademikSelect = page.locator('#tahun_akademik_id');
    this.submitButton = page.getByRole('button', { name: /simpan/i });
  }
}

/**
 * POM untuk Topik & Pengajuan Judul Dosen (/dosen/topik, /dosen/pengajuan-judul).
 */
export class DosenTopikPage {
  readonly topicSearchInput: Locator;
  readonly requestSearchInput: Locator;
  readonly judulInput: Locator;
  readonly uraianInput: Locator;
  readonly kuotaMinInput: Locator;
  readonly kuotaMaxInput: Locator;
  readonly tahunAkademikSelect: Locator;
  readonly saveTopicButton: Locator;
  readonly table: Locator;

  constructor(page: Page) {
    this.topicSearchInput = page.locator('#topic-search');
    this.requestSearchInput = page.locator('#request-search');
    this.judulInput = page.locator('#judul');
    this.uraianInput = page.locator('#uraian');
    this.kuotaMinInput = page.locator('#kuota_min');
    this.kuotaMaxInput = page.locator('#kuota_max');
    this.tahunAkademikSelect = page.locator('#tahun_akademik_id');
    this.saveTopicButton = page.getByRole('button', { name: /simpan topik/i });
    this.table = page.locator('table');
  }
}

/**
 * POM untuk Pengajuan Sempro & Bimbingan Dosen (/dosen/sempro/pengajuan, /dosen/sempro/bimbingan, /dosen/skripsi/bimbingan).
 */
export class DosenSemproBimbinganPage {
  readonly filterNamaInput: Locator;
  readonly filterStatusSelect: Locator;
  readonly filterTanggalInput: Locator;
  readonly table: Locator;

  constructor(page: Page) {
    this.filterNamaInput = page.locator('#filter-nama');
    this.filterStatusSelect = page.locator('#filter-status');
    this.filterTanggalInput = page.locator('#filter-tanggal');
    this.table = page.locator('table');
  }
}

/**
 * POM untuk Bimbingan & Pengajuan Judul Mahasiswa (/mahasiswa/sempro/bimbingan, /mahasiswa/skripsi/bimbingan, /mahasiswa/pengajuan-judul).
 */
export class MahasiswaPortalPage {
  readonly topikBimbinganInput: Locator;
  readonly tanggalBimbinganInput: Locator;
  readonly fileInputs: Locator;
  readonly alertBanner: Locator;
  readonly judulInput: Locator;
  readonly abstrakInput: Locator;
  readonly addReferenceButton: Locator;
  readonly referenceCards: Locator;
  readonly submitProposalButton: Locator;

  constructor(page: Page) {
    this.topikBimbinganInput = page.locator('#topik_bimbingan');
    this.tanggalBimbinganInput = page.locator('#tanggal_bimbingan');
    this.fileInputs = page.locator('input[type="file"]');
    this.alertBanner = page.locator('[role="alert"]');
    this.judulInput = page.locator('#judul');
    this.abstrakInput = page.locator('#abstrak');
    this.addReferenceButton = page.locator('#add-reference');
    this.referenceCards = page.locator('.reference-card');
    this.submitProposalButton = page.getByRole('button', { name: /kirim pengajuan/i });
  }
}

/**
 * Klik tombol Logout pada sidebar (form POST /logout).
 * PERINGATAN: Jangan panggil di dalam project yang berbagi storageState (.auth/*.json)
 * karena session_destroy() di PHP akan menghapus sesi server untuk test berikutnya.
 */
export async function logout(page: Page): Promise<void> {
  const logoutBtn = page
    .getByRole('button', { name: /logout|keluar/i })
    .or(page.locator('form[action$="/logout"] button'))
    .first();
  if (await logoutBtn.isVisible()) {
    await logoutBtn.click();
  } else {
    // Pada viewport mobile di mana sidebar disembunyikan (hidden md:flex), submit form logout langsung
    await page.locator('form[action$="/logout"]').first().evaluate((form: HTMLFormElement) => form.submit());
  }
}
