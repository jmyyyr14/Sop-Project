<?php

namespace App\Services;

use Spatie\Browsershot\Browsershot;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class BrowsershotResolver
{
    /**
     * Override flag for testing availability.
     */
    protected static ?bool $fakeAvailable = null;

    /**
     * Runtime cache for resolved binary paths keyed by config signature.
     *
     * @var array<string, array<string, ?string>>
     */
    protected static array $resolvedBinariesCache = [];

    /**
     * Fake the availability state (useful for unit/feature tests).
     */
    public static function fakeAvailable(?bool $state): void
    {
        static::$fakeAvailable = $state;
        static::$resolvedBinariesCache = [];
    }

    /**
     * Get cache signature for current browsershot config.
     */
    protected static function configSignature(): string
    {
        return md5(json_encode(config('services.browsershot', [])));
    }

    /**
     * Check if PDF generation is available (remote renderer ATAU Browsershot lokal).
     */
    public static function isAvailable(): bool
    {
        if (static::$fakeAvailable !== null) {
            return static::$fakeAvailable;
        }

        // Tombol PDF selalu aktif. Controller otomatis fallback
        // ke halaman cetak bila PDF otomatis tidak bisa dibuat.
        return true;
    }

    /**
     * Cek apakah renderer PDF remote (Browserless dll) sudah dikonfigurasi.
     */
    public static function isRemoteConfigured(): bool
    {
        return ! empty(config('services.pdf.url')) && ! empty(config('services.pdf.token'));
    }

    /**
     * Resolve Node binary path.
     */
    public static function resolveNodeBinary(): ?string
    {
        $sig = static::configSignature();
        if (isset(static::$resolvedBinariesCache[$sig]) && array_key_exists('node', static::$resolvedBinariesCache[$sig])) {
            return static::$resolvedBinariesCache[$sig]['node'];
        }

        return static::$resolvedBinariesCache[$sig]['node'] = static::doResolveNodeBinary();
    }

    protected static function doResolveNodeBinary(): ?string
    {
        $configured = config('services.browsershot.node');
        if (! empty($configured)) {
            $path = static::normalizePath($configured);
            if (file_exists($path)) {
                return $path;
            }

            return null;
        }

        if (! config('services.browsershot.auto_detect', true)) {
            return null;
        }

        // 1. PATH search via ExecutableFinder
        $finder = new ExecutableFinder;
        $node = $finder->find('node');
        if (! empty($node) && file_exists($node)) {
            return static::normalizePath($node);
        }

        // 2. which / where fallback
        $fromShell = static::findFromShell('node');
        if (! empty($fromShell) && file_exists($fromShell)) {
            return static::normalizePath($fromShell);
        }

        // 3. Common Linux paths
        if (PHP_OS_FAMILY !== 'Windows') {
            $candidates = [
                '/usr/bin/node',
                '/usr/local/bin/node',
                '/bin/node',
                '/snap/bin/node',
            ];
            foreach ($candidates as $candidate) {
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Resolve NPM binary path.
     */
    public static function resolveNpmBinary(): ?string
    {
        $sig = static::configSignature();
        if (isset(static::$resolvedBinariesCache[$sig]) && array_key_exists('npm', static::$resolvedBinariesCache[$sig])) {
            return static::$resolvedBinariesCache[$sig]['npm'];
        }

        return static::$resolvedBinariesCache[$sig]['npm'] = static::doResolveNpmBinary();
    }

    protected static function doResolveNpmBinary(): ?string
    {
        $configured = config('services.browsershot.npm');
        if (! empty($configured)) {
            $path = static::normalizePath($configured);
            if (file_exists($path)) {
                return $path;
            }

            return null;
        }

        if (! config('services.browsershot.auto_detect', true)) {
            return null;
        }

        // 1. PATH search via ExecutableFinder
        $finder = new ExecutableFinder;
        $npm = $finder->find('npm');
        if (! empty($npm) && file_exists($npm)) {
            return static::normalizePath($npm);
        }

        // 2. which / where fallback
        $fromShell = static::findFromShell('npm');
        if (! empty($fromShell) && file_exists($fromShell)) {
            return static::normalizePath($fromShell);
        }

        // 3. Common Linux paths
        if (PHP_OS_FAMILY !== 'Windows') {
            $candidates = [
                '/usr/bin/npm',
                '/usr/local/bin/npm',
                '/bin/npm',
                '/snap/bin/npm',
            ];
            foreach ($candidates as $candidate) {
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Resolve Chrome/Chromium binary path.
     */
    public static function resolveChromePath(): ?string
    {
        $sig = static::configSignature();
        if (isset(static::$resolvedBinariesCache[$sig]) && array_key_exists('chrome', static::$resolvedBinariesCache[$sig])) {
            return static::$resolvedBinariesCache[$sig]['chrome'];
        }

        return static::$resolvedBinariesCache[$sig]['chrome'] = static::doResolveChromePath();
    }

    protected static function doResolveChromePath(): ?string
    {
        $configured = config('services.browsershot.chrome');
        if (! empty($configured)) {
            $path = static::normalizePath($configured);
            if (file_exists($path)) {
                return $path;
            }

            return null;
        }

        if (! config('services.browsershot.auto_detect', true)) {
            return null;
        }

        // 1. Common Linux locations
        if (PHP_OS_FAMILY !== 'Windows') {
            $linuxCandidates = [
                '/usr/bin/chromium',
                '/usr/bin/chromium-browser',
                '/usr/bin/google-chrome-stable',
                '/usr/bin/google-chrome',
                '/snap/bin/chromium',
            ];
            foreach ($linuxCandidates as $candidate) {
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }

            $finder = new ExecutableFinder;
            foreach (['chromium', 'chromium-browser', 'google-chrome-stable', 'google-chrome'] as $name) {
                $found = $finder->find($name);
                if (! empty($found) && file_exists($found)) {
                    return static::normalizePath($found);
                }
            }
        }

        // 2. Common Windows locations
        if (PHP_OS_FAMILY === 'Windows') {
            $windowsCandidates = array_filter([
                getenv('ProgramFiles') ? getenv('ProgramFiles') . '/Google/Chrome/Application/chrome.exe' : null,
                getenv('ProgramFiles(x86)') ? getenv('ProgramFiles(x86)') . '/Google/Chrome/Application/chrome.exe' : null,
                getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '/Google/Chrome/Application/chrome.exe' : null,
                'C:/Program Files/Google/Chrome/Application/chrome.exe',
                'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
                'C:/Program Files/Chromium/Application/chrome.exe',
            ]);

            foreach ($windowsCandidates as $candidate) {
                $normalized = static::normalizePath($candidate);
                if (file_exists($normalized)) {
                    return $normalized;
                }
            }
        }

        // 3. User home puppeteer cache (Linux, Mac, Windows)
        $puppeteerChrome = static::findInPuppeteerCache();
        if ($puppeteerChrome !== null) {
            return $puppeteerChrome;
        }

        return null;
    }

    /**
     * Search Chrome in Puppeteer cache under user home directory.
     */
    protected static function findInPuppeteerCache(): ?string
    {
        $home = static::getUserHomeDirectory();
        if (empty($home)) {
            return null;
        }

        $cacheDir = rtrim(static::normalizePath($home), '/') . '/.cache/puppeteer/chrome';
        if (! is_dir($cacheDir)) {
            return null;
        }

        $binaryName = PHP_OS_FAMILY === 'Windows' ? 'chrome.exe' : 'chrome';

        $patterns = [
            $cacheDir . '/*/*/' . $binaryName,
            $cacheDir . '/*/' . $binaryName,
        ];

        $matches = [];
        foreach ($patterns as $pattern) {
            $found = glob($pattern);
            if (! empty($found)) {
                $matches = array_merge($matches, $found);
            }
        }

        if (empty($matches)) {
            return null;
        }

        // Sort newest first by mtime
        usort($matches, function ($a, $b) {
            return filemtime($b) <=> filemtime($a);
        });

        foreach ($matches as $match) {
            $norm = static::normalizePath($match);
            if (file_exists($norm)) {
                return $norm;
            }
        }

        return null;
    }

    /**
     * Get user home directory portably.
     */
    public static function getUserHomeDirectory(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $profile = getenv('USERPROFILE');
            if (! empty($profile)) {
                return $profile;
            }

            $drive = getenv('HOMEDRIVE');
            $path = getenv('HOMEPATH');
            if (! empty($drive) && ! empty($path)) {
                return $drive . $path;
            }

            return getenv('HOME') ?: null;
        }

        $home = getenv('HOME');
        if (! empty($home)) {
            return $home;
        }

        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $info = posix_getpwuid(posix_geteuid());
            if (! empty($info['dir'])) {
                return $info['dir'];
            }
        }

        return null;
    }

    /**
     * Find binary using which (Linux) or where.exe (Windows).
     */
    protected static function findFromShell(string $name): ?string
    {
        try {
            $cmd = PHP_OS_FAMILY === 'Windows' ? ['where.exe', $name] : ['which', $name];
            $process = new Process($cmd);
            $process->setTimeout(3);
            $process->run();

            if ($process->isSuccessful()) {
                $lines = explode("\n", trim($process->getOutput()));
                $first = trim($lines[0] ?? '');
                if (! empty($first) && file_exists($first)) {
                    return $first;
                }
            }
        } catch (\Throwable) {
            // Ignore failure, return null
        }

        return null;
    }

    /**
     * Normalize path to forward slashes.
     */
    public static function normalizePath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    /**
     * Get resolved timeout.
     */
    public static function resolveTimeout(): int
    {
        return (int) config('services.browsershot.timeout', 60);
    }

    /**
     * Get resolved temp directory.
     */
    public static function resolveTempDir(): string
    {
        $dir = config('services.browsershot.temp_dir') ?: storage_path('app/browsershot-tmp');

        return static::normalizePath($dir);
    }

    /**
     * Get resolved no-sandbox flag.
     */
    public static function resolveNoSandbox(): bool
    {
        return (bool) config('services.browsershot.no_sandbox', true);
    }

    /**
     * Configure a Browsershot instance with all resolved settings.
     */
    public static function configure(Browsershot $browsershot): Browsershot
    {
        $chrome = static::resolveChromePath();
        if (! empty($chrome)) {
            $browsershot->setChromePath($chrome);
        }

        $node = static::resolveNodeBinary();
        if (! empty($node)) {
            $browsershot->setNodeBinary($node);
        }

        $npm = static::resolveNpmBinary();
        if (! empty($npm)) {
            $browsershot->setNpmBinary($npm);
        }

        $timeout = static::resolveTimeout();
        if ($timeout > 0) {
            $browsershot->timeout($timeout);
        }

        $tempDir = static::resolveTempDir();
        if (! empty($tempDir)) {
            if (! file_exists($tempDir)) {
                @mkdir($tempDir, 0755, true);
            }
            $browsershot->setCustomTempPath($tempDir);
        }

        if (static::resolveNoSandbox()) {
            $browsershot->noSandbox();
        }

        return $browsershot;
    }

    /**
     * Detect version of Node binary.
     */
    public static function getNodeVersion(?string $nodePath = null): ?string
    {
        $path = $nodePath ?? static::resolveNodeBinary();
        if (empty($path)) {
            return null;
        }

        try {
            $process = new Process([$path, '-v']);
            $process->setTimeout(5);
            $process->run();

            if ($process->isSuccessful()) {
                return ltrim(trim($process->getOutput()), 'v');
            }
        } catch (\Throwable) {
            // fallback
        }

        return null;
    }

    /**
     * Detect version of NPM binary.
     */
    public static function getNpmVersion(?string $npmPath = null): ?string
    {
        $path = $npmPath ?? static::resolveNpmBinary();
        if (empty($path)) {
            return null;
        }

        try {
            $process = new Process([$path, '-v']);
            $process->setTimeout(5);
            $process->run();

            if ($process->isSuccessful()) {
                return trim($process->getOutput());
            }
        } catch (\Throwable) {
            // fallback
        }

        return null;
    }

    /**
     * Detect version of Chrome binary.
     */
    public static function getChromeVersion(?string $chromePath = null): ?string
    {
        $path = $chromePath ?? static::resolveChromePath();
        if (empty($path)) {
            return null;
        }

        // Try extracting version from path if it contains standard version pattern (e.g. puppeteer folder)
        if (preg_match('/(\d+\.\d+\.\d+\.\d+)/', $path, $matches)) {
            return $matches[1];
        }

        // On Linux or when executable supports --version directly
        if (PHP_OS_FAMILY !== 'Windows') {
            try {
                $process = new Process([$path, '--version']);
                $process->setTimeout(5);
                $process->run();

                if ($process->isSuccessful()) {
                    $out = trim($process->getOutput());
                    if (preg_match('/(\d+\.\d+\.\d+(\.\d+)?)/', $out, $matches)) {
                        return $matches[1];
                    }

                    return $out;
                }
            } catch (\Throwable) {
                // fallback
            }
        }

        // On Windows, try PowerShell VersionInfo if available
        if (PHP_OS_FAMILY === 'Windows') {
            try {
                $process = new Process(['powershell', '-NoProfile', '-Command', "(Get-Item '{$path}').VersionInfo.ProductVersion"]);
                $process->setTimeout(5);
                $process->run();

                if ($process->isSuccessful()) {
                    $version = trim($process->getOutput());
                    if (! empty($version)) {
                        return $version;
                    }
                }
            } catch (\Throwable) {
                // fallback
            }
        }

        return 'Terdeteksi';
    }
}
