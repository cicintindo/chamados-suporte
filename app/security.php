<?php

declare(strict_types=1);

/**
 * Controles auxiliares de segurança.
 *
 * O limite de tentativas é gravado em arquivo (fora de public/) porque o MVP
 * não possui tabela de auditoria. O objetivo é frear automação e força bruta,
 * não substituir um WAF.
 */

/**
 * IP da requisição atual. Usado apenas como chave de limitação.
 */
function request_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    return is_string($ip) && $ip !== '' ? $ip : 'desconhecido';
}

function throttle_dir(): string
{
    $dir = BASE_PATH . '/storage/ratelimit';

    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    return $dir;
}

function throttle_file(string $key): string
{
    return throttle_dir() . '/' . hash('sha256', $key) . '.json';
}

/**
 * Verifica se a chave ainda pode tentar.
 *
 * @return array{allowed: bool, retry: int} retry em segundos
 */
function throttle_check(string $key, int $max, int $window): array
{
    $file = throttle_file($key);

    if (!is_file($file)) {
        return ['allowed' => true, 'retry' => 0];
    }

    $raw = @file_get_contents($file);
    $data = is_string($raw) ? json_decode($raw, true) : null;

    if (!is_array($data)) {
        return ['allowed' => true, 'retry' => 0];
    }

    $count = (int) ($data['count'] ?? 0);
    $first = (int) ($data['first'] ?? 0);
    $elapsed = time() - $first;

    if ($first <= 0 || $elapsed > $window) {
        @unlink($file);

        return ['allowed' => true, 'retry' => 0];
    }

    if ($count >= $max) {
        return ['allowed' => false, 'retry' => max(1, $window - $elapsed)];
    }

    return ['allowed' => true, 'retry' => 0];
}

/**
 * Registra uma tentativa malsucedida.
 */
function throttle_hit(string $key, int $window): void
{
    $file = throttle_file($key);
    $now = time();
    $data = ['count' => 0, 'first' => $now];

    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $stored = is_string($raw) ? json_decode($raw, true) : null;

        if (is_array($stored) && isset($stored['count'], $stored['first'])) {
            $first = (int) $stored['first'];

            if ($first > 0 && ($now - $first) <= $window) {
                $data = ['count' => (int) $stored['count'], 'first' => $first];
            }
        }
    }

    $data['count']++;

    @file_put_contents($file, json_encode($data), LOCK_EX);
}

/**
 * Zera o contador após sucesso.
 */
function throttle_clear(string $key): void
{
    $file = throttle_file($key);

    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Mensagem amigável para o tempo restante de bloqueio.
 */
function throttle_message(int $retry): string
{
    $minutes = max(1, (int) ceil($retry / 60));

    return 'Muitas tentativas. Aguarde cerca de ' . $minutes . ' minuto(s) e tente novamente.';
}
