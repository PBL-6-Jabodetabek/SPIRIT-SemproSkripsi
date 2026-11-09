<?php

declare(strict_types=1);

/**
 * Exception internal untuk menangkap pemanggilan exit/die dari Controller tanpa menghentikan proses test runner.
 */
class TestExitException extends Exception {}

/**
 * Representasi respons eksekusi Controller pada lingkungan pengujian Backend.
 */
class TestResponse
{
    public int $statusCode;
    public array $headers;
    public ?string $redirectUrl;
    public string $body;
    public array $session;

    public function __construct(int $statusCode, array $headers, ?string $redirectUrl, string $body, array $session)
    {
        $this->statusCode  = $statusCode;
        $this->headers     = $headers;
        $this->redirectUrl = $redirectUrl;
        $this->body        = $body;
        $this->session     = $session;
    }
}

/**
 * Runtime hook untuk menangkap header(), http_response_code(), dan exit() dari Controller.
 */
class TestRuntime
{
    public static array $headers = [];
    public static int $statusCode = 200;

    public static function reset(): void
    {
        self::$headers    = [];
        self::$statusCode = 200;
    }

    public static function header(string $header, bool $replace = true, int $responseCode = 0): void
    {
        if ($replace) {
            $prefix = strtolower( strtok($header, ':') ?: '' );
            self::$headers = array_values(array_filter(
                self::$headers,
                fn(string $h) => strtolower(strtok($h, ':') ?: '') !== $prefix
            ));
        }
        self::$headers[] = $header;

        if ($responseCode > 0) {
            self::$statusCode = $responseCode;
        } elseif (stripos($header, 'Location:') === 0 && self::$statusCode === 200) {
            self::$statusCode = 302;
        }
    }

    public static function httpResponseCode(?int $code = null): int
    {
        if ($code !== null) {
            self::$statusCode = $code;
        }
        return self::$statusCode;
    }

    public static function terminate($status = 0): never
    {
        throw new TestExitException((string)$status);
    }

    public static function getRedirectUrl(): ?string
    {
        foreach (self::$headers as $h) {
            if (stripos($h, 'Location:') === 0) {
                return trim(substr($h, strlen('Location:')));
            }
        }
        return null;
    }

    /**
     * Mengeksekusi closure Controller dan menangkap output, redirect, status HTTP, serta session.
     */
    public static function run(callable $callback): TestResponse
    {
        self::reset();
        $level = ob_get_level();
        ob_start();
        try {
            $callback();
        } catch (TestExitException $e) {
            // Normal controller exit after redirect or error view
        } finally {
            $outputs = [];
            while (ob_get_level() > $level) {
                $outputs[] = (string)ob_get_clean();
            }
            $body = implode('', array_reverse($outputs));
        }

        return new TestResponse(
            self::$statusCode,
            self::$headers,
            self::getRedirectUrl(),
            $body,
            $_SESSION ?? []
        );
    }
}

