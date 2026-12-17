<?php
$page = 'penjadwalan-skripsi';
$title = 'Draf Akumulasi Hasil Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatNumber = static function (float|int|string $value): string {
    $num = (float) $value;
    if (abs($num - round($num)) < 0.0001) {
        return (string) (int) round($num);
    }
    return number_format($num, 2, '.', '');
};

$session = is_array($session ?? null) ? $session : [];
$components = is_array($components ?? null) ? $components : [];
$members = is_array($session['members'] ?? null) ? $session['members'] : [];
$isChair = !empty($isChair);
$isClosed = !empty($isClosed);
$draftSentToAny = !empty($draftSentToAny);
$hasPassingMember = !empty($hasPassingMember);
$allDraftEligibleConfirmed = !empty($allDraftEligibleConfirmed);
$minimumScore = (float) ($session['minimum_score'] ?? 80);
$baseActionUrl = (string) ($baseActionUrl ?? (BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode((string) ($session['id'] ?? '')) . '/nilai'));
$backToGradingUrl = $baseActionUrl;
$allMembersAssessorsFilled = !empty($members);
foreach ($members as $mCheck) {
    if (empty($mCheck['all_assessors_filled'])) {
        $allMembersAssessorsFilled = false;
        break;
    }
}
?>

<div class="mx-auto max-w-6xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <header class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-2">
            <?php
            $backHref = $backToGradingUrl;
            $backLabel = 'Kembali ke Input Penilaian';
            require __DIR__ . '/../../components/back-button.php';
            ?>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                    <?= $escape($examinerRoleLabel ?? 'Penilai') ?>
                </span>
                <?php if ($isClosed): ?>
                    <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">
                        Hasil Resmi Ditetapkan · Berita Acara &amp; SK Terbit
                    </span>
                <?php elseif ($draftSentToAny && !$allDraftEligibleConfirmed): ?>
                    <span class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800">
                        Menunggu Konfirmasi Mahasiswa
                    </span>
                <?php elseif ($draftSentToAny && $allDraftEligibleConfirmed): ?>
                    <span class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800">
                        Mahasiswa Sudah Konfirmasi · Siap Penetapan Akhir
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                Draf Akumulasi Hasil Sidang Skripsi
            </h1>
            <p class="text-xs text-slate-500">
                <?= $escape($session['title'] ?? '-') ?> · <?= $escape($session['date'] ?? '-') ?> (<?= $escape($session['start'] ?? '-') ?> - <?= $escape($session['end'] ?? '-') ?>) · Ambang Minimum: <strong class="text-slate-700"><?= $escape($formatNumber($minimumScore)) ?></strong>
            </p>
        </div>
        <?php if (!$isClosed): ?>
            <div class="flex shrink-0 flex-col items-start gap-1.5 sm:items-end">
                <button
                    type="button"
                    id="btnRefreshDraftStatus"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                >
                    <svg id="iconRefreshDraft" class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                        <path d="M3 3v5h5"></path>
                        <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                        <path d="M16 16h5v5"></path>
                    </svg>
                    <span id="labelRefreshDraft">Segarkan Status</span>
                </button>
                <p id="draftRefreshMeta" class="text-xs text-slate-500 sm:text-right" aria-live="polite"></p>
            </div>
        <?php endif; ?>
    </header>

    <?php foreach ($members as $member): ?>
        <?php
        $memberTaId = (string) ($member['tugas_akhir_id'] ?? '');
        $assessorsSum = (float) ($member['assessors_sum'] ?? 0);
        $nrpVal = (float) ($member['nrp'] ?? 0);
        $nrbVal = (float) ($member['nrb'] ?? 0);
        $nsVal = (float) ($member['ns'] ?? ($member['assessors_average'] ?? round($assessorsSum / 4, 2)));
        $angkaMutu = (float) ($member['angka_mutu'] ?? 0);
        $hurufMutu = (string) ($member['huruf_mutu'] ?? '-');
        $meetsMin = !empty($member['meets_minimum']);
        $draftSent = !empty($member['draft_sent']);
        $studentConfirmed = !empty($member['student_confirmed']);
        $confirmAction = (string) ($member['confirmation_action'] ?? '');
        $keputusanFinal = trim((string) ($member['keputusan_final'] ?? ''));
        $assessors = is_array($member['assessors'] ?? null) ? $member['assessors'] : [];
        ?>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></h2>
                    <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?> · <?= $escape($member['prodi'] ?? '-') ?></p>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-right">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nilai Sidang</p>
                        <p class="mt-0.5 text-xl font-extrabold tabular-nums <?= $meetsMin ? 'text-emerald-700' : 'text-red-700' ?>">
                            <?= $escape($formatNumber($nsVal)) ?><span class="text-sm font-semibold text-slate-400"> / 100</span>
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">Mutu: <strong class="text-slate-700"><?= $escape($hurufMutu) ?> (<?= $escape($formatNumber($angkaMutu)) ?>)</strong> · NRP: <?= $escape($formatNumber($nrpVal)) ?> · NRB: <?= $escape($formatNumber($nrbVal)) ?></p>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <?php if (!$meetsMin): ?>
                            <span class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-800">
                                Di Bawah Minimum (&lt; <?= $escape($formatNumber($minimumScore)) ?>) · Tidak Lulus
                            </span>
                        <?php elseif ($studentConfirmed && $confirmAction === 'tolak'): ?>
                            <span class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-800">
                                Mahasiswa Menolak Draf · Ditetapkan Tidak Lulus
                            </span>
                        <?php elseif ($studentConfirmed && $confirmAction === 'terima'): ?>
                            <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">
                                <?= $escape($keputusanFinal !== '' ? $keputusanFinal : 'Lulus') ?> · Dikonfirmasi Mahasiswa
                            </span>
                        <?php elseif ($draftSent): ?>
                            <span class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800">
                                Draf Terkirim (<?= $escape($keputusanFinal) ?>) · Menunggu Mahasiswa
                            </span>
                        <?php else: ?>
                            <span class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-800">
                                Memenuhi Minimum (&ge; <?= $escape($formatNumber($minimumScore)) ?>)
                            </span>
                        <?php endif; ?>
                        <?php if ($isClosed && $memberTaId !== ''): ?>
                            <a href="<?= $escape($baseActionUrl . '/berita-acara/' . rawurlencode($memberTaId)) ?>" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Lihat Berita Acara</span>
                            </a>
                            <a href="<?= $escape($baseActionUrl . '/berita-acara/' . rawurlencode($memberTaId) . '?download=1') ?>"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <span>Unduh Berita Acara</span>
                            </a>
                            <a href="<?= $escape($baseActionUrl . '/sk/' . rawurlencode($memberTaId) . '?download=1') ?>"
                               class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <span>Unduh SK</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <!-- Transparansi Nilai 4 Penilai -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Transparansi Penilaian per Dosen</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <?php foreach ($assessors as $a): ?>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-primary"><?= $escape($a['peran'] ?? '-') ?></span>
                                    <span class="text-base font-extrabold tabular-nums text-slate-800"><?= $escape($formatNumber((float) ($a['total_score'] ?? 0))) ?></span>
                                </div>
                                <p class="truncate text-xs font-semibold text-slate-700"><?= $escape($a['nama'] ?? '-') ?></p>
                                <?php $aNote = trim((string) ($a['catatan_revisi'] ?? '')); ?>
                                <p class="text-xs leading-relaxed <?= $aNote !== '' ? 'text-slate-600' : 'italic text-slate-400' ?>">
                                    <?= $escape($aNote !== '' ? $aNote : 'Tidak ada catatan revisi.') ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Rincian Nilai per Komponen per Dosen -->
                <?php if (!empty($components) && !empty($assessors)): ?>
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 text-left w-10">No</th>
                                    <th class="px-4 py-3 min-w-52">Komponen Penilaian</th>
                                    <th class="px-3 py-3 text-left">Max</th>
                                    <?php foreach ($assessors as $aCol): ?>
                                        <th class="px-3 py-3 text-left whitespace-nowrap">
                                            <div><?= $escape($aCol['peran'] ?? '-') ?></div>
                                            <div class="text-xs font-medium normal-case text-slate-500 truncate max-w-28"><?= $escape($aCol['nama'] ?? '-') ?></div>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($components as $cIdx => $comp): ?>
                                    <?php
                                    $compId = (string) ($comp['id'] ?? '');
                                    $paramUji = trim((string) ($comp['parameter_uji'] ?? ''));
                                    ?>
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="px-4 py-3 text-center font-semibold text-slate-500"><?= $cIdx + 1 ?></td>
                                        <td class="px-4 py-3">
                                            <?php if ($paramUji !== ''): ?>
                                                <p class="text-xs font-bold uppercase tracking-wider text-primary"><?= $escape($paramUji) ?></p>
                                            <?php endif; ?>
                                            <p class="font-semibold text-slate-800"><?= $escape($comp['nama'] ?? '-') ?></p>
                                        </td>
                                        <td class="px-3 py-3 text-center font-medium text-slate-500 tabular-nums"><?= $escape($formatNumber((float) ($comp['max_nilai'] ?? 100))) ?></td>
                                        <?php foreach ($assessors as $aCol): ?>
                                            <?php
                                            $aScoresMap = is_array($aCol['scores'] ?? null) ? $aCol['scores'] : [];
                                            $rawScoreItem = $aScoresMap[$compId] ?? null;
                                            $scoreVal = is_array($rawScoreItem)
                                                ? ($rawScoreItem['skor'] ?? null)
                                                : $rawScoreItem;
                                            ?>
                                            <td class="px-3 py-3 text-right font-bold text-slate-800 tabular-nums">
                                                <?= ($scoreVal !== null && $scoreVal !== '') ? $escape($formatNumber((float) $scoreVal)) : '-' ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="border-t-2 border-slate-200 bg-slate-50/80 font-bold text-slate-800">
                                <tr>
                                    <td colspan="3" class="px-4 py-3 text-right uppercase tracking-wider text-xs text-slate-600">Total Skor per Dosen</td>
                                    <?php foreach ($assessors as $aCol): ?>
                                        <td class="px-3 py-3 text-right text-sm font-extrabold text-primary tabular-nums">
                                            <?= $escape($formatNumber((float) ($aCol['total_score'] ?? 0))) ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <!-- Panel Aksi Ketua Penguji / Status Panel -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <?php if ($isClosed): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                <p class="font-bold">Hasil Sidang Skripsi Telah Resmi Ditetapkan</p>
                <p class="mt-1 text-xs">Berita Acara dan Surat Keputusan (SK) telah diterbitkan secara otomatis. Seluruh dosen panel dapat mengunduh PDF SK pada masing-masing kartu mahasiswa di atas.</p>
            </div>
        <?php elseif ($isChair): ?>
            <?php if ($hasPassingMember && !$draftSentToAny): ?>
                <form method="POST" action="<?= $escape($baseActionUrl . '/kirim-draf') ?>" class="space-y-4">
                    <?= Auth::csrfField() ?>
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Langkah 1: Pilih Status Kelulusan &amp; Kirim Draf ke Mahasiswa</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Karena nilai akumulasi memenuhi batas minimum, pilih status kelulusan (<strong>Lulus</strong> atau <strong>Lulus dengan Revisi</strong>) lalu kirimkan draf terlebih dahulu ke mahasiswa untuk dikonfirmasi (Terima / Tolak).
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <?php foreach ($members as $mIdx => $member): ?>
                            <?php if (!empty($member['meets_minimum'])): ?>
                                <?php $mTaId = (string) ($member['tugas_akhir_id'] ?? ''); ?>
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                                    <label for="draft-dec-<?= $mIdx ?>" class="block text-xs font-bold text-slate-800">
                                        Keputusan Draf — <?= $escape($member['name'] ?? '-') ?> (NIM <?= $escape($member['nim'] ?? '-') ?>)
                                    </label>
                                    <select id="draft-dec-<?= $mIdx ?>" name="keputusan_final[<?= $escape($mTaId) ?>]" required class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800">
                                        <option value="">-- Pilih Keputusan Kelulusan --</option>
                                        <option value="Lulus">Lulus (Tanpa Revisi Skripsi)</option>
                                        <option value="Lulus dengan Revisi">Lulus dengan Revisi (Wajib Revisi Skripsi)</option>
                                    </select>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-primaryhover">
                            <span>Kirim Draf ke Mahasiswa untuk Konfirmasi</span>
                        </button>
                    </div>
                </form>
            <?php elseif ($hasPassingMember && $draftSentToAny && !$allDraftEligibleConfirmed): ?>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                    <p class="font-bold text-sm">Menunggu Konfirmasi Mahasiswa</p>
                    <p class="mt-1">Draf hasil sidang sudah dikirim ke mahasiswa. Tombol penetapan hasil akhir dan penerbitan Berita Acara / SK akan aktif setelah mahasiswa menekan <strong>Terima</strong> atau <strong>Tolak</strong> pada halaman Hasil Sidang.</p>
                </div>
                <div class="flex justify-end">
                    <button type="button" disabled class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-slate-200 px-5 py-3 text-sm font-bold text-slate-500">
                        <span>Tetapkan Hasil Akhir &amp; Kirim Berita Acara / SK</span>
                    </button>
                </div>
            <?php else: ?>
                <form method="POST" action="<?= $escape($baseActionUrl . '/tutup') ?>" class="space-y-4">
                    <?= Auth::csrfField() ?>
                    <input type="hidden" name="from_draft" value="1">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">
                            <?= $hasPassingMember ? 'Langkah 2: Tetapkan Hasil Akhir &amp; Terbitkan Berita Acara / SK' : 'Penetapan Hasil Akhir (Nilai Di Bawah Minimum — Tidak Lulus)' ?>
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            <?= $hasPassingMember
                                ? 'Mahasiswa telah mengonfirmasi draf hasil sidang. Klik tombol di bawah ini untuk menetapkan hasil akhir serta menerbitkan Berita Acara dan Surat Keputusan (SK) secara otomatis ke mahasiswa.'
                                : 'Total nilai akumulasi berada di bawah batas minimum kelulusan. Ketua Penguji dapat langsung menetapkan hasil Tidak Lulus serta menerbitkan Berita Acara dan Surat Keputusan (SK) secara otomatis.' ?>
                        </p>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-700">
                            <span><?= $hasPassingMember ? 'Tetapkan Hasil Akhir &amp; Kirim Berita Acara / SK' : 'Kirim Hasil (Tidak Lulus) &amp; Terbitkan Berita Acara / SK' ?></span>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                <p class="font-bold text-slate-800">Mode Transparansi Penilai</p>
                <p class="mt-1">Anda dapat meninjau nilai keempat penilai dan total akumulasi pada halaman ini. Pengiriman draf dan penetapan hasil akhir dilakukan oleh <strong>Ketua Penguji</strong>.</p>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if (!$isClosed): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnRefreshDraft = document.getElementById('btnRefreshDraftStatus');
    const iconRefreshDraft = document.getElementById('iconRefreshDraft');
    const labelRefreshDraft = document.getElementById('labelRefreshDraft');
    const draftRefreshMeta = document.getElementById('draftRefreshMeta');

    if (!btnRefreshDraft) return;

    const statusEndpointUrl = <?= json_encode($baseActionUrl . '/status') ?>;
    const initialAllConfirmed = <?= json_encode($allDraftEligibleConfirmed) ?>;
    const initialIsClosed = <?= json_encode($isClosed) ?>;
    const initialDraftSent = <?= json_encode($draftSentToAny) ?>;

    btnRefreshDraft.addEventListener('click', async function () {
        btnRefreshDraft.disabled = true;
        if (iconRefreshDraft) iconRefreshDraft.classList.add('animate-spin');
        if (labelRefreshDraft) labelRefreshDraft.textContent = 'Menyegarkan...';

        try {
            const response = await fetch(statusEndpointUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            const data = await response.json();
            if (!response.ok || !data || !data.ok) {
                throw new Error((data && data.message) ? data.message : 'Gagal menyegarkan status draf.');
            }

            if (
                Boolean(data.all_draft_eligible_confirmed) !== initialAllConfirmed ||
                Boolean(data.is_closed) !== initialIsClosed ||
                Boolean(data.draft_sent_to_any) !== initialDraftSent
            ) {
                window.location.reload();
                return;
            }

            if (draftRefreshMeta) {
                draftRefreshMeta.className = 'text-xs text-slate-500 sm:text-right';
                draftRefreshMeta.textContent = 'Terakhir diperbarui: ' + String(data.refreshed_at || '-') + ' · Belum ada perubahan status.';
            }
        } catch (err) {
            if (draftRefreshMeta) {
                draftRefreshMeta.className = 'text-xs text-semantic-danger sm:text-right';
                draftRefreshMeta.textContent = (err && err.message) ? err.message : 'Gagal menyegarkan status draf.';
            }
        } finally {
            btnRefreshDraft.disabled = false;
            if (iconRefreshDraft) iconRefreshDraft.classList.remove('animate-spin');
            if (labelRefreshDraft) labelRefreshDraft.textContent = 'Segarkan Status';
        }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
