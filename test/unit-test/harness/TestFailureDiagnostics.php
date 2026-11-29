<?php

declare(strict_types=1);

/**
 * Menyusun informasi diagnostik kegagalan unit test agar developer langsung mengetahui
 * file aplikasi (Controller, Model, Core, Route, View) dan fungsi/prosedur terkait
 * yang berpotensi menjadi sumber bug saat sebuah test case berstatus [FAIL].
 */
class TestFailureDiagnostics
{
    private const APP_DIR_LAYERS = [
        'controllers/' => 'Controller',
        'models/'      => 'Model',
        'core/'        => 'Core',
        'routes/'      => 'Route',
        'views/'       => 'View',
        'config/'      => 'Config',
    ];

    /**
     * Konversi path absolut menjadi path relatif terhadap root repositori (slash '/').
     */
    public static function toRelativePath(string $path, string $projectRoot): string
    {
        $normPath = str_replace('\\', '/', $path);
        $normRoot = rtrim(str_replace('\\', '/', $projectRoot), '/') . '/';

        if (stripos($normPath, $normRoot) === 0) {
            return substr($normPath, strlen($normRoot));
        }

        return ltrim($normPath, '/');
    }

    /**
     * Klasifikasi layer aplikasi berdasarkan direktori file relatif.
     */
    public static function classifyLayer(string $relPath): ?string
    {
        $norm = ltrim(str_replace('\\', '/', $relPath), '/');
        foreach (self::APP_DIR_LAYERS as $prefix => $layer) {
            if (str_starts_with($norm, $prefix)) {
                return $layer;
            }
        }
        return null;
    }

    /**
     * Ekstrak asal error aplikasi dari stack trace jika exception dilempar langsung di kode aplikasi.
     *
     * @return array{file: string, layer: string, procedure: string}|null
     */
    public static function extractAppOrigin(Throwable $e, string $projectRoot): ?array
    {
        $directRel = self::toRelativePath($e->getFile(), $projectRoot);
        $directLayer = self::classifyLayer($directRel);
        if ($directLayer !== null) {
            $firstFrame = $e->getTrace()[0] ?? [];
            $proc = self::formatFrameProcedure($firstFrame);
            return [
                'file'      => $directRel,
                'layer'     => $directLayer,
                'procedure' => $proc,
            ];
        }

        foreach ($e->getTrace() as $frame) {
            $file = (string) ($frame['file'] ?? '');
            if ($file === '') {
                continue;
            }
            $rel = self::toRelativePath($file, $projectRoot);
            $layer = self::classifyLayer($rel);
            if ($layer !== null) {
                return [
                    'file'      => $rel,
                    'layer'     => $layer,
                    'procedure' => self::formatFrameProcedure($frame),
                ];
            }
        }

        return null;
    }

    /**
     * Resolusi daftar file aplikasi (Controller/Model/Core/Route) yang berpotensi terkait dengan test case.
     *
     * @param array<string, mixed> $tc
     * @param array<string, list<string>> $groupDefaultFiles
     * @return list<array{file: string, layer: string}>
     */
    public static function resolveSuspectFiles(array $tc, string $projectRoot, array $groupDefaultFiles = []): array
    {
        $target = (string) ($tc['target'] ?? '');
        $group  = (string) ($tc['group'] ?? '');
        $found  = [];

        $addFile = static function (string $rel) use (&$found): void {
            $rel = ltrim(str_replace('\\', '/', trim($rel)), '/');
            $layer = self::classifyLayer($rel);
            if ($layer !== null && !isset($found[$rel])) {
                $found[$rel] = ['file' => $rel, 'layer' => $layer];
            }
        };

        // 1. Path file eksplisit yang sudah ditulis di 'target' (mis. [controllers/admin/Dosen.php], routes/web.php)
        if (preg_match_all('/\b(?:controllers|models|core|views|routes|config)\/[A-Za-z0-9_\/.-]+\.php\b/', $target, $m)) {
            foreach ($m[0] as $rel) {
                $addFile($rel);
            }
        }

        // 2. Resolusi nama kelas / fungsi PHP di 'target' menggunakan Reflection
        $roleHint = self::inferRolePrefix($group);
        if (preg_match_all('/\b([A-Za-z_][A-Za-z0-9_]*)\s*(?:::\s*[A-Za-z0-9_\/]+|\(\))/', $target, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $pair) {
                $symbol = $pair[1];
                if (class_exists($symbol, false)) {
                    $ref = new ReflectionClass($symbol);
                    $file = $ref->getFileName();
                    if (is_string($file)) {
                        $rel = self::toRelativePath($file, $projectRoot);
                        // Hindari alias singkat lintas-role (mis. BimbinganSempro mengarah ke admin saat group=mahasiswa),
                        // namun tetap hormati nama kelas yang sudah memiliki prefix role eksplisit (Admin/Dosen/Mahasiswa).
                        $hasExplicitRole = (bool) preg_match('/^(?:Admin|Dosen|Mahasiswa)/', $symbol);
                        if (!$hasExplicitRole && $roleHint !== null && str_starts_with($rel, 'controllers/') && !str_starts_with($rel, 'controllers/' . $roleHint . '/')) {
                            $baseFile = basename($rel);
                            $roleSpecific = 'controllers/' . $roleHint . '/' . $baseFile;
                            if (is_file($projectRoot . '/' . $roleSpecific)) {
                                $addFile($roleSpecific);
                                continue;
                            }
                        }
                        $addFile($rel);
                    }
                } elseif (function_exists($symbol)) {
                    $ref = new ReflectionFunction($symbol);
                    $file = $ref->getFileName();
                    if (is_string($file)) {
                        $addFile(self::toRelativePath($file, $projectRoot));
                    }
                }
            }
        }

        // 3. Cek nama kelas standalone yang disebut tanpa '::' (mis. 'AdminBimbinganSkripsiModel')
        if (preg_match_all('/\b([A-Z][A-Za-z0-9_]+)\b/', $target, $classTokens)) {
            foreach ($classTokens[1] as $token) {
                if (class_exists($token, false)) {
                    $ref = new ReflectionClass($token);
                    $file = $ref->getFileName();
                    if (is_string($file)) {
                        $addFile(self::toRelativePath($file, $projectRoot));
                    }
                }
            }
        }

        // 4. Fallback peta file per grup jika target tidak memuat simbol kelas/path eksplisit
        if (empty($found) && isset($groupDefaultFiles[$group])) {
            foreach ($groupDefaultFiles[$group] as $rel) {
                $addFile($rel);
            }
        }

        return array_values($found);
    }

    /**
     * Format ringkasan diagnostik kegagalan untuk ditampilkan pada output CLI runner.
     *
     * @param array<string, mixed> $tc
     * @param array<string, list<string>> $groupDefaultFiles
     * @return array{target: string, suspects: string, origin: ?string, error: string}
     */
    public static function formatFailureDetails(
        array $tc,
        Throwable $e,
        string $projectRoot,
        array $groupDefaultFiles = []
    ): array {
        $origin  = self::extractAppOrigin($e, $projectRoot);
        $suspects = self::resolveSuspectFiles($tc, $projectRoot, $groupDefaultFiles);

        // Pastikan file asal exception aplikasi (jika ada) berada di urutan teratas daftar suspect
        if ($origin !== null) {
            $ordered = [$origin['file'] => ['file' => $origin['file'], 'layer' => $origin['layer']]];
            foreach ($suspects as $item) {
                $ordered[$item['file']] = $item;
            }
            $suspects = array_values($ordered);
        }

        $suspectText = empty($suspects)
            ? 'Tidak terpetakan (periksa file test case)'
            : implode(', ', array_map(
                static fn(array $s): string => "{$s['file']} [{$s['layer']}]",
                $suspects
            ));

        $rawTarget = trim((string) ($tc['target'] ?? ''));
        $cleanTarget = trim((string) preg_replace('/\s*\[[^\]]+\.php\]/', '', $rawTarget));

        $originText = null;
        if ($origin !== null) {
            $originText = $origin['procedure'] !== ''
                ? "{$origin['file']} [{$origin['layer']}] -> {$origin['procedure']}"
                : "{$origin['file']} [{$origin['layer']}]";
        }

        return [
            'target'   => $cleanTarget !== '' ? $cleanTarget : '-',
            'suspects' => $suspectText,
            'origin'   => $originText,
            'error'    => $e->getMessage(),
        ];
    }

    private static function inferRolePrefix(string $group): ?string
    {
        if (str_starts_with($group, 'admin-') || in_array($group, ['dosen-crud', 'prodi-crud'], true)) {
            return 'admin';
        }
        if (str_starts_with($group, 'dosen-')) {
            return 'dosen';
        }
        if (str_starts_with($group, 'mahasiswa-')) {
            return 'mahasiswa';
        }
        return null;
    }

    private static function formatFrameProcedure(array $frame): string
    {
        $class = (string) ($frame['class'] ?? '');
        $type  = (string) ($frame['type'] ?? '');
        $func  = (string) ($frame['function'] ?? '');
        if ($func === '' || str_starts_with($func, '{closure')) {
            return '';
        }
        return ($class !== '' ? $class . $type : '') . $func . '()';
    }
}
