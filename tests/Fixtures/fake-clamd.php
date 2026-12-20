<?php

/*
 * A stand-in for clamd in tests (NFR-05): it speaks the same socket protocol
 * (zPING, zINSTREAM with length-prefixed chunks) and "finds" the EICAR test
 * string anywhere in a stream. Usage: php fake-clamd.php <port>
 */
$server = stream_socket_server('tcp://127.0.0.1:'.$argv[1], $errno, $error);
if (! $server) {
    fwrite(STDERR, $error);
    exit(1);
}
fwrite(STDOUT, "ready\n");

$readCommand = function ($conn): string {
    $command = '';
    while (($byte = fread($conn, 1)) !== false && $byte !== '' && $byte !== "\0") {
        $command .= $byte;
    }

    return $command;
};
$readExactly = function ($conn, int $n): string {
    $data = '';
    while (strlen($data) < $n && ! feof($conn)) {
        $data .= fread($conn, $n - strlen($data));
    }

    return $data;
};

while ($conn = stream_socket_accept($server, -1)) {
    $command = $readCommand($conn);
    if ($command === 'zPING') {
        fwrite($conn, "PONG\0");
    } elseif ($command === 'zINSTREAM') {
        $stream = '';
        while (true) {
            $length = unpack('N', $readExactly($conn, 4))[1] ?? 0;
            if ($length === 0) {
                break;
            }
            $stream .= $readExactly($conn, $length);
        }
        $eicar = 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE';
        $reply = match (true) {
            str_contains($stream, 'TOO-BIG') => 'INSTREAM size limit exceeded. ERROR',
            str_contains($stream, $eicar) => 'stream: Eicar-Test-Signature FOUND',
            default => 'stream: OK',
        };
        fwrite($conn, $reply."\0");
    } else {
        fwrite($conn, "UNKNOWN COMMAND\0");
    }
    fclose($conn);
}
