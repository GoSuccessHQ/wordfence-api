<?php

declare(strict_types=1);

/**
 * HTTP server for the transport tests that answers the first request of every
 * connection and keeps it open, but reads the second one completely and then
 * closes the connection without a response.
 *
 * Responds with the number of requests other than GET received so far.
 *
 * Usage: php dropping-server.php 127.0.0.1:{port}
 */

$arguments = is_array($_SERVER['argv'] ?? null) ? $_SERVER['argv'] : [];
$address = is_string($arguments[1] ?? null) ? $arguments[1] : '';
$server = stream_socket_server("tcp://{$address}");

if ($server === false) {
    exit(1);
}

/** @var array<int, resource> $connections */
$connections = [];
/** @var array<int, string> $buffers */
$buffers = [];
/** @var array<int, int> $answered */
$answered = [];
$writes = 0;

for (;;) {
    $read = [$server, ...$connections];
    $write = $except = null;
    stream_select($read, $write, $except, null);

    foreach ($read as $stream) {
        if ($stream === $server) {
            $connection = stream_socket_accept($server);

            if ($connection !== false) {
                $connections[(int) $connection] = $connection;
                $buffers[(int) $connection] = '';
                $answered[(int) $connection] = 0;
            }

            continue;
        }

        $id = (int) $stream;
        $data = fread($stream, 65536);

        if ($data === false || $data === '') {
            fclose($stream);
            unset($connections[$id]);

            continue;
        }

        $buffers[$id] .= $data;
        $end = strpos($buffers[$id], "\r\n\r\n");

        if ($end === false) {
            continue;
        }

        $length = preg_match('/^Content-Length: (\d+)/mi', $buffers[$id], $matches) === 1 ? (int) $matches[1] : 0;

        if (strlen($buffers[$id]) < $end + 4 + $length) {
            continue;
        }

        $writes += str_starts_with($buffers[$id], 'GET ') ? 0 : 1;
        $buffers[$id] = '';

        if ($answered[$id]++ > 0) {
            fclose($stream);
            unset($connections[$id]);

            continue;
        }

        $body = (string) $writes;
        fwrite($stream, "HTTP/1.1 200 OK\r\nContent-Length: " . strlen($body) . "\r\n\r\n{$body}");
    }
}
