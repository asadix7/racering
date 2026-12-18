<?php

// Real Reverb process, RFC6455 connection, Pusher private subscription and Laravel publishing.
// Intentionally uses only the existing PHP runtime and test-only credentials.
require __DIR__ . '/../bootstrap.php';

$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function verify(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function readBytes($socket, int $length): string
{
    $bytes = '';
    while (strlen($bytes) < $length) {
        $chunk = fread($socket, $length - strlen($bytes));
        if ($chunk === false || $chunk === '') {
            throw new RuntimeException('WebSocket closed or timed out');
        }
        $bytes .= $chunk;
    }
    return $bytes;
}

function writeBytes($socket, string $bytes): void
{
    while ($bytes !== '') {
        $written = fwrite($socket, $bytes);
        verify($written !== false && $written > 0, 'WebSocket write failed');
        $bytes = substr($bytes, $written);
    }
}

function connectSocket(string $origin)
{
    $socket = stream_socket_client('tcp://127.0.0.1:8080', $errno, $errstr, 3);
    verify(is_resource($socket), 'Cannot connect to Reverb');
    stream_set_timeout($socket, 4);
    $key = base64_encode(random_bytes(16));
    writeBytes($socket, "GET /app/reverb-ci-key?protocol=7&client=js&version=7.0.3 HTTP/1.1\r\n"
        . "Host: 127.0.0.1:8080\r\nUpgrade: websocket\r\nConnection: Upgrade\r\n"
        . "Sec-WebSocket-Key: {$key}\r\nSec-WebSocket-Version: 13\r\nOrigin: {$origin}\r\n\r\n");
    $status = fgets($socket);
    verify(is_string($status) && str_contains($status, ' 101 '), 'WebSocket upgrade failed');
    $headers = '';
    while (($line = fgets($socket)) !== false && $line !== "\r\n") {
        $headers .= $line;
    }
    $accept = base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
    verify(str_contains($headers, $accept), 'Invalid WebSocket handshake response');
    return $socket;
}

function receiveEvent($socket): array
{
    $header = readBytes($socket, 2);
    $opcode = ord($header[0]) & 15;
    $length = ord($header[1]) & 127;
    verify(($opcode === 1) && (ord($header[0]) & 128) !== 0 && (ord($header[1]) & 128) === 0, 'Expected one server text frame');
    if ($length === 126) {
        $length = unpack('n', readBytes($socket, 2))[1];
    }
    verify($length < 65535 && $length !== 127, 'Unexpected test frame length');
    $event = json_decode(readBytes($socket, $length), true, 512, JSON_THROW_ON_ERROR);
    if (isset($event['data']) && is_string($event['data'])) {
        $event['data'] = json_decode($event['data'], true, 512, JSON_THROW_ON_ERROR);
    }
    return $event;
}

function sendEvent($socket, string $event, array $data, ?string $channel = null): void
{
    $message = ['event' => $event, 'data' => $data];
    if ($channel !== null) {
        $message['channel'] = $channel;
    }
    $payload = json_encode($message, JSON_THROW_ON_ERROR);
    $length = strlen($payload);
    verify($length < 65536, 'Test payload too large');
    $mask = random_bytes(4);
    $header = chr(129) . ($length < 126 ? chr(128 | $length) : chr(254) . pack('n', $length));
    $masked = $payload ^ substr(str_repeat($mask, (int) ceil($length / 4)), 0, $length);
    writeBytes($socket, $header . $mask . $masked);
}

$denied = connectSocket('http://untrusted.test');
$error = receiveEvent($denied);
verify($error['event'] === 'pusher:error' && $error['data']['code'] === 4009, 'Unlisted Origin was not rejected');
fclose($denied);

$socket = connectSocket('http://atorit.test');
$hello = receiveEvent($socket);
verify($hello['event'] === 'pusher:connection_established', 'Missing Pusher connection event');
$socketId = $hello['data']['socket_id'];
$channel = 'private-App.Models.User.2';

// A forged signature must fail before an authorized subscription can succeed.
sendEvent($socket, 'pusher:subscribe', ['channel' => $channel, 'auth' => 'reverb-ci-key:invalid']);
verify(receiveEvent($socket)['event'] === 'pusher:error', 'Forged private-channel signature was accepted');
$signature = hash_hmac('sha256', $socketId . ':' . $channel, 'reverb-ci-secret');
sendEvent($socket, 'pusher:subscribe', ['channel' => $channel, 'auth' => 'reverb-ci-key:' . $signature]);
verify(receiveEvent($socket)['event'] === 'pusher_internal:subscription_succeeded', 'Signed subscription failed');

sendEvent($socket, 'client-test', ['changed' => true], $channel);
$blocked = receiveEvent($socket);
verify($blocked['event'] === 'pusher:error' && $blocked['data']['code'] === 4301, 'Browser-originated messages are not disabled');

// Publish through the real Laravel broadcaster and loopback HTTP API.
event(new \App\Events\NotificationInboxChanged(2));
$received = receiveEvent($socket);
verify($received['event'] === 'notifications.changed' && $received['channel'] === $channel
    && $received['data'] === ['changed' => true], 'Expected recipient-only invalidation was not delivered');

fclose($socket);
echo "Reverb smoke passed: Origin, signature, client events, Laravel publish and private delivery.\n";
