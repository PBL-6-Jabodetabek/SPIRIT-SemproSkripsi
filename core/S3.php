<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/Env.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

class S3
{
    private static ?S3Client $client = null;
    private static ?array $config = null;

    /**
     * Mendapatkan konfigurasi S3 dari config/s3.php
     */
    public static function config(): array
    {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__) . '/config/s3.php';
        }
        return self::$config;
    }

    /**
     * Mendapatkan instance S3Client
     */
    public static function client(): S3Client
    {
        if (self::$client === null) {
            $config = self::config();

            $options = [
                'version' => $config['version'] ?? 'latest',
                'region'  => !empty($config['region']) ? $config['region'] : 'us-east-1',
                'credentials' => [
                    'key'    => (string)($config['access_key'] ?? ''),
                    'secret' => (string)($config['secret_key'] ?? ''),
                ],
            ];

            if (!empty($config['endpoint'])) {
                $options['endpoint'] = $config['endpoint'];
                $options['use_path_style_endpoint'] = (bool)($config['use_path_style_endpoint'] ?? true);
            }

            self::$client = new S3Client($options);
        }

        return self::$client;
    }

    /**
     * Nama bucket yang dikonfigurasi
     */
    public static function bucket(): string
    {
        return (string)(self::config()['bucket'] ?? '');
    }

    /**
     * Upload data/konten string atau resource ke S3
     */
    public static function put(string $key, $body, ?string $contentType = null, ?string $acl = null)
    {
        $params = [
            'Bucket' => self::bucket(),
            'Key'    => ltrim($key, '/'),
            'Body'   => $body,
        ];

        if ($acl !== null && $acl !== '') {
            $params['ACL'] = $acl;
        }

        if ($contentType !== null) {
            $params['ContentType'] = $contentType;
        }

        return self::client()->putObject($params);
    }

    /**
     * Upload file lokal ke S3
     */
    public static function uploadFile(string $key, string $sourcePath, ?string $contentType = null, ?string $acl = null)
    {
        if (!is_file($sourcePath)) {
            throw new InvalidArgumentException("File tidak ditemukan: {$sourcePath}");
        }

        $params = [
            'Bucket'     => self::bucket(),
            'Key'        => ltrim($key, '/'),
            'SourceFile' => $sourcePath,
        ];

        if ($acl !== null && $acl !== '') {
            $params['ACL'] = $acl;
        }

        if ($contentType !== null) {
            $params['ContentType'] = $contentType;
        }

        return self::client()->putObject($params);
    }

    /**
     * Hapus objek dari S3
     */
    public static function delete(string $key)
    {
        return self::client()->deleteObject([
            'Bucket' => self::bucket(),
            'Key'    => ltrim($key, '/'),
        ]);
    }

    /**
     * Dapatkan URL publik objek S3
     */
    public static function getUrl(string $key): string
    {
        return self::client()->getObjectUrl(self::bucket(), ltrim($key, '/'));
    }

    /**
     * Buat pre-signed URL untuk unduh sementara
     */
    public static function getPresignedUrl(string $key, string $expires = '+1 hour', bool $asAttachment = true): string
    {
        $params = [
            'Bucket' => self::bucket(),
            'Key'    => ltrim($key, '/'),
        ];
        if ($asAttachment) {
            $params['ResponseContentDisposition'] = 'attachment';
        }
        $cmd = self::client()->getCommand('GetObject', $params);
        
        $request = self::client()->createPresignedRequest($cmd, $expires);
        return (string)$request->getUri();
    }

    /**
     * Cek apakah objek ada di S3
     */
    public static function exists(string $key): bool
    {
        return self::client()->doesObjectExistV2(self::bucket(), ltrim($key, '/'));
    }
}
