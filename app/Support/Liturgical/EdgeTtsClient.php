<?php

declare(strict_types=1);

namespace App\Support\Liturgical;

/**
 * Pure-PHP Microsoft Edge Neural TTS WebSocket client.
 * Allows server-side human neural voices without Python or pip dependencies.
 */
class EdgeTtsClient
{
    private const HOST = 'speech.platform.bing.com';
    private const PORT = 443;
    private const BASE_PATH = '/consumer/speech/synthesize/readaloud/edge/v1';
    private const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F4';
    private const CHROMIUM_FULL_VERSION = '143.0.3650.75';
    private const CHROMIUM_MAJOR_VERSION = '143';
    private const SEC_MS_GEC_VERSION = '2-143.0.3650.75';
    private const WIN_EPOCH = 11644473600;
    private const U32_MASK = 0xFFFFFFFF;

    private const SHA256_INITIAL = [
        0x6A09E667, 0xBB67AE85, 0x3C6EF372, 0xA54FF53A,
        0x510E527F, 0x9B05688C, 0x1F83D9AB, 0x5BE0CD19,
    ];

    private const SHA256_STATE = [
        0xFD9FBEA2, 0x91243CE7, 0xBE499094, 0xCD2E1E0A,
        0x6C006F49, 0x04BD35AB, 0xFEB0A7E4, 0x03EFFBD2,
    ];

    private const SHA256_SCHEDULE = [
        0xEB24BF9E, 0x1558691F, 0xA0C09EE2, 0x0CFA32BA,
        0xA622EE8C, 0xD1DD9491, 0xC0DD25A0, 0xF9E70AB6,
        0xF0C31573, 0x7058CE4E, 0x7188E606, 0x00E5AB33,
        0xD258B060, 0x72766564,
    ];

    private const SHA256_ROUND_CONSTANTS = [
        0x428A2F98, 0x71374491, 0xB5C0FBCF, 0xE9B5DBA5,
        0x3956C25B, 0x59F111F1, 0x923F82A4, 0xAB1C5ED5,
        0xD807AA98, 0x12835B01, 0x243185BE, 0x550C7DC3,
        0x72BE5D74, 0x80DEB1FE, 0x9BDC06A7, 0xC19BF174,
        0xE49B69C1, 0xEFBE4786, 0x0FC19DC6, 0x240CA1CC,
        0x2DE92C6F, 0x4A7484AA, 0x5CB0A9DC, 0x76F988DA,
        0x983E5152, 0xA831C66D, 0xB00327C8, 0xBF597FC7,
        0xC6E00BF3, 0xD5A79147, 0x06CA6351, 0x14292967,
        0x27B70A85, 0x2E1B2138, 0x4D2C6DFC, 0x53380D13,
        0x650A7354, 0x766A0ABB, 0x81C2C92E, 0x92722C85,
        0xA2BFE8A1, 0xA81A664B, 0xC24B8B70, 0xC76C51A3,
        0xD192E819, 0xD6990624, 0xF40E3585, 0x106AA070,
        0x19A4C116, 0x1E376C08, 0x2748774C, 0x34B0BCB5,
        0x391C0CB3, 0x4ED8AA4A, 0x5B9CCA4F, 0x682E6FF3,
        0x748F82EE, 0x78A5636F, 0x84C87814, 0x8CC70208,
        0x90BEFFFA, 0xA4506CEB, 0xBEF9A3F7, 0xC67178F2,
    ];

    private const SHA256_ADJUSTMENT = 0xC9DC06A7;
    private const SHA256_SIGMA0_ADJUSTMENT = 0x059C0B80;
    private const SHA256_SIGMA1_ADJUSTMENT = 0x000B92C0;

    private const CS64_COEFFICIENTS = [
        [0xE82E91B1, 0xB32700D0],
        [0x44DE24C6, 0x88DFF51D],
        [0x3BEB65BC, 0x29514038],
        [0xC89C5933, 0xB328CBDF],
        [0x8D1EC211, 0xD405B4D5],
        [0x314EF5D5, 0x26E55F3C],
        [0xE92491B1, 0x607801C6],
        [0xF0A5B9D5, 0x82B2C1FB],
        [0x06064CF3, 0xFA51A3DA],
        [0xDA79FA60, 0x207CC464],
        [0xBED20560, 0x3C3C74F3],
        [0x89F9C9F8, 0xD2D14B61],
        [0x35FA38C6, 0xBB04A2C1],
        [0xCB49E3C6, 0xC5626167],
    ];

    private const CS64_FACTOR = 0x82893933;
    private const CS64_ADJUSTMENT0 = 0xF2F90B1A;
    private const CS64_ADJUSTMENT1 = 0x0B1A0000;

    /**
     * Synthesize speech to raw MP3 bytes, or null on failure.
     */
    public function synthesize(string $text, string $voice, string $rateStr = '+0%'): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $connId = bin2hex(random_bytes(16));
        $secMsGec = $this->generateSecMsGecV2();
        $path = self::BASE_PATH
            .'?TrustedClientToken='.self::TRUSTED_CLIENT_TOKEN
            .'&ConnectionId='.$connId
            .'&Sec-MS-GEC='.$secMsGec
            .'&Sec-MS-GEC-Version='.self::SEC_MS_GEC_VERSION;

        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
            ],
        ]);

        $sock = @stream_socket_client(
            'tls://'.self::HOST.':'.self::PORT,
            $errno,
            $errstr,
            10,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if (! is_resource($sock)) {
            return null;
        }

        stream_set_timeout($sock, 15);

        try {
            $wsKey = base64_encode(random_bytes(16));
            $muid = strtoupper(bin2hex(random_bytes(16)));
            $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/'
                .self::CHROMIUM_MAJOR_VERSION.'.0.0.0 Safari/537.36 Edg/'.self::CHROMIUM_MAJOR_VERSION.'.0.0.0';

            $headers = [
                "GET {$path} HTTP/1.1",
                'Host: '.self::HOST,
                'Upgrade: websocket',
                'Connection: Upgrade',
                "Sec-WebSocket-Key: {$wsKey}",
                'Sec-WebSocket-Version: 13',
                'Origin: chrome-extension://jdiccldimpdaibmpdkjnbmckianbfold',
                'Pragma: no-cache',
                'Cache-Control: no-cache',
                "User-Agent: {$ua}",
                'Accept-Language: en-US,en;q=0.9',
                "Cookie: muid={$muid};",
                '',
                '',
            ];

            fwrite($sock, implode("\r\n", $headers));

            $respHeaders = '';
            while (! feof($sock)) {
                $line = fgets($sock, 4096);
                if ($line === false) {
                    return null;
                }
                $respHeaders .= $line;
                if (str_ends_with($respHeaders, "\r\n\r\n")) {
                    break;
                }
            }

            if (! str_contains($respHeaders, '101 Switching Protocols')) {
                return null;
            }

            $ts = gmdate('D M d Y H:i:s').' GMT+0000 (Coordinated Universal Time)';
            $configPayload = "X-Timestamp:{$ts}\r\n"
                ."Content-Type:application/json; charset=utf-8\r\n"
                ."Path:speech.config\r\n\r\n"
                .'{"context":{"synthesis":{"audio":{"metadataoptions":{"sentenceBoundaryEnabled":"false","wordBoundaryEnabled":"false"},"outputFormat":"audio-24khz-48kbitrate-mono-mp3"}}}}'."\r\n";

            $this->writeFrame($sock, 0x1, $configPayload);

            $reqId = bin2hex(random_bytes(16));
            $escapedText = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $ssml = "<speak version='1.0' xmlns='http://www.w3.org/2001/10/synthesis' xml:lang='en-US'>"
                ."<voice name='{$voice}'>"
                ."<prosody pitch='+0Hz' rate='{$rateStr}' volume='+0%'>{$escapedText}</prosody>"
                .'</voice></speak>';

            $ssmlPayload = "X-RequestId:{$reqId}\r\n"
                ."Content-Type:application/ssml+xml\r\n"
                ."X-Timestamp:{$ts}Z\r\n"
                ."Path:ssml\r\n\r\n"
                .$ssml;

            $this->writeFrame($sock, 0x1, $ssmlPayload);

            $audioBytes = '';
            while (! feof($sock)) {
                $frame = $this->readFrame($sock);
                if ($frame === null) {
                    break;
                }

                [$opcode, $payload] = $frame;

                if ($opcode === 0x8) {
                    break;
                }
                if ($opcode === 0x9) {
                    $this->writeFrame($sock, 0xA, $payload);
                    continue;
                }
                if ($opcode === 0x1) {
                    if (str_contains($payload, 'Path:turn.end')) {
                        break;
                    }
                    continue;
                }
                if ($opcode === 0x2 && strlen($payload) >= 2) {
                    $hdrLen = unpack('nlen', substr($payload, 0, 2))['len'] ?? 0;
                    if ($hdrLen > 0 && (2 + $hdrLen) <= strlen($payload)) {
                        $hdr = substr($payload, 2, $hdrLen);
                        $data = substr($payload, 2 + $hdrLen);
                        if (str_contains($hdr, 'Path:audio') && str_contains($hdr, 'Content-Type:audio/mpeg') && $data !== '') {
                            $audioBytes .= $data;
                        }
                    }
                }
            }

            return $audioBytes !== '' ? $audioBytes : null;
        } finally {
            @fclose($sock);
        }
    }

    public function generateSecMsGecV2(?int $unixTimestamp = null): string
    {
        $ticks = $unixTimestamp ?? time();
        $ticks += self::WIN_EPOCH;
        $ticks -= $ticks % 300;
        $winTicks = (string) ($ticks * 10000000);
        $data = $winTicks.self::TRUSTED_CLIENT_TOKEN;

        $digest = $this->sha256Digest($data);
        $cs64 = $this->cs64Digest($data, $digest);
        $cs64Hex = strtoupper(bin2hex(pack('VV', $cs64[0], $cs64[1])));
        $shaHex = strtoupper(bin2hex($digest));

        return "{$cs64Hex}-{$shaHex}";
    }

    /**
     * @param resource $sock
     */
    private function writeFrame($sock, int $opcode, string $payload): void
    {
        $len = strlen($payload);
        $head = chr(0x80 | ($opcode & 0x0F));
        if ($len <= 125) {
            $head .= chr(0x80 | $len);
        } elseif ($len <= 65535) {
            $head .= chr(0x80 | 126).pack('n', $len);
        } else {
            $head .= chr(0x80 | 127).pack('J', $len);
        }

        $mask = random_bytes(4);
        $masked = '';
        for ($i = 0; $i < $len; $i++) {
            $masked .= $payload[$i] ^ $mask[$i & 3];
        }

        @fwrite($sock, $head.$mask.$masked);
    }

    /**
     * @param resource $sock
     * @return array{0: int, 1: string}|null
     */
    private function readFrame($sock): ?array
    {
        $hdr = $this->readExact($sock, 2);
        if ($hdr === null) {
            return null;
        }

        $b0 = ord($hdr[0]);
        $b1 = ord($hdr[1]);
        $opcode = $b0 & 0x0F;
        $masked = ($b1 & 0x80) !== 0;
        $len = $b1 & 0x7F;

        if ($len === 126) {
            $ext = $this->readExact($sock, 2);
            if ($ext === null) {
                return null;
            }
            $len = unpack('nlen', $ext)['len'];
        } elseif ($len === 127) {
            $ext = $this->readExact($sock, 8);
            if ($ext === null) {
                return null;
            }
            $len = unpack('Jlen', $ext)['len'];
        }

        $maskKey = $masked ? $this->readExact($sock, 4) : '';
        if ($masked && $maskKey === null) {
            return null;
        }

        $payload = $len > 0 ? $this->readExact($sock, $len) : '';
        if ($payload === null) {
            return null;
        }

        if ($masked && $len > 0) {
            $unmasked = '';
            for ($i = 0; $i < $len; $i++) {
                $unmasked .= $payload[$i] ^ $maskKey[$i & 3];
            }
            $payload = $unmasked;
        }

        return [$opcode, $payload];
    }

    /**
     * @param resource $sock
     */
    private function readExact($sock, int $bytes): ?string
    {
        $buf = '';
        while (strlen($buf) < $bytes) {
            $chunk = @fread($sock, $bytes - strlen($buf));
            if ($chunk === false || $chunk === '') {
                return null;
            }
            $buf .= $chunk;
        }

        return $buf;
    }

    private function rotr32(int $x, int $n): int
    {
        $x &= self::U32_MASK;

        return (($x >> $n) | ($x << (32 - $n))) & self::U32_MASK;
    }

    private function rol16(int $x): int
    {
        $x &= self::U32_MASK;

        return (($x << 16) | ($x >> 16)) & self::U32_MASK;
    }

    private function sigma0(int $x): int
    {
        return ($this->rotr32($x, 7) ^ $this->rotr32($x, 18) ^ (($x & self::U32_MASK) >> 3)) & self::U32_MASK;
    }

    private function sigma1(int $x): int
    {
        return ($this->rotr32($x, 17) ^ $this->rotr32($x, 19) ^ (($x & self::U32_MASK) >> 10)) & self::U32_MASK;
    }

    /**
     * @param array<int, int> $words
     */
    private function expandSha256Schedule(array &$words, int $firstWord = 16): void
    {
        for ($i = $firstWord; $i < 64; $i++) {
            $x = $words[$i - 2];
            $y = $words[$i - 15];
            $words[$i] = ($this->sigma1($x) + $words[$i - 7] + $this->sigma0($y) + $words[$i - 16]) & self::U32_MASK;
        }
    }

    /**
     * @param array<int, int> $state
     * @param array<int, int> $words
     * @return array<int, int>
     */
    private function sha256Rounds(array $state, array $words, int $firstRound = 0): array
    {
        [$a, $b, $c, $d, $e, $f, $g, $h] = $state;
        $constants = self::SHA256_ROUND_CONSTANTS;
        if ($firstRound === 14) {
            $constants[14] = self::SHA256_ADJUSTMENT;
        }

        for ($i = $firstRound; $i < 64; $i++) {
            $s1 = $this->rotr32($e, 6) ^ $this->rotr32($e, 11) ^ $this->rotr32($e, 25);
            $ch = $g ^ ($e & ($f ^ $g));
            $t1 = $h + $s1 + $ch + $constants[$i] + $words[$i];
            $s0 = $this->rotr32($a, 2) ^ $this->rotr32($a, 13) ^ $this->rotr32($a, 22);
            $maj = ($a & $b) | ($c & ($a | $b));
            $t2 = $s0 + $maj;

            $h = $g;
            $g = $f;
            $f = $e;
            $e = ($d + $t1) & self::U32_MASK;
            $d = $c;
            $c = $b;
            $b = $a;
            $a = ($t1 + $t2) & self::U32_MASK;
        }

        return [$a, $b, $c, $d, $e, $f, $g, $h];
    }

    /**
     * @return array<int, int>
     */
    private function sha256Init(string $salt7): array
    {
        $words = array_fill(0, 14, 0);
        $words[14] = (ord($salt7[0]) << 16) | (ord($salt7[1]) << 8) | ord($salt7[2]);
        $words[15] = (ord($salt7[3]) << 24) | (ord($salt7[4]) << 16) | (ord($salt7[5]) << 8) | ord($salt7[6]);

        for ($i = 16; $i < 30; $i++) {
            $val = self::SHA256_SCHEDULE[$i - 16];
            if ($i - 2 >= 14) {
                $s1 = $this->sigma1($words[$i - 2]);
                $val += ($i === 16) ? ($s1 ^ self::SHA256_SIGMA1_ADJUSTMENT) : $s1;
            }
            if ($i - 7 >= 14) {
                $val += $words[$i - 7];
            }
            if ($i - 15 >= 14) {
                $s0 = $this->sigma0($words[$i - 15]);
                $val += ($i === 29) ? ($s0 ^ self::SHA256_SIGMA0_ADJUSTMENT) : $s0;
            }
            $words[$i] = $val & self::U32_MASK;
        }

        $words[30] = (
            $this->sigma1($words[28])
            + $words[23]
            + $this->sigma0($words[15])
            + $words[14]
            + self::SHA256_ADJUSTMENT
            - self::SHA256_ROUND_CONSTANTS[14]
        ) & self::U32_MASK;

        $this->expandSha256Schedule($words, 31);
        $working = $this->sha256Rounds(self::SHA256_STATE, $words, 14);

        $out = [];
        for ($i = 0; $i < 8; $i++) {
            $out[] = (self::SHA256_INITIAL[$i] + $working[$i]) & self::U32_MASK;
        }

        return $out;
    }

    private function sha256Digest(string $data): string
    {
        $len = 57 + strlen($data);
        $padZeros = (55 - ($len % 64) + 64) % 64;
        $padded = substr($data, 7)."\x80".str_repeat("\x00", $padZeros).pack('J', $len * 8);
        $state = $this->sha256Init(substr($data, 0, 7));

        $paddedLen = strlen($padded);
        for ($offset = 0; $offset < $paddedLen; $offset += 64) {
            $words = array_values(unpack('N16', substr($padded, $offset, 64)));
            $this->expandSha256Schedule($words);
            $working = $this->sha256Rounds($state, $words);
            for ($i = 0; $i < 8; $i++) {
                $state[$i] = ($state[$i] + $working[$i]) & self::U32_MASK;
            }
        }

        return pack('N8', ...$state);
    }

    private function mul32(int $a, int $b): int
    {
        $a &= self::U32_MASK;
        $b &= self::U32_MASK;
        $lo = ($a & 0xFFFF) * $b;
        $hi = ((($a >> 16) & 0xFFFF) * $b) & 0xFFFF;

        return ($lo + ($hi << 16)) & self::U32_MASK;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function cs64Digest(string $data, string $digest): array
    {
        $keys = unpack('V2', substr($digest, 0, 8));
        $keyA = $keys[1] | 1;
        $keyB = $keys[2] | 1;
        $factors = [
            $this->mul32($keyA, self::CS64_FACTOR),
            $this->mul32($keyB, self::CS64_FACTOR),
        ];

        $terms = [];
        $offsets = [];
        foreach (self::CS64_COEFFICIENTS as $idx => [$coeff, $off]) {
            $terms[] = $this->mul32($coeff, $factors[$idx % 2]);
            $offsets[] = $off;
        }

        $raw = "\x00".$data;
        $rem = (4 - (strlen($raw) % 4)) % 4;
        $padded = $raw.str_repeat("\x00", $rem);
        $words = $padded !== '' ? array_values(unpack('V*', $padded)) : [];
        if (count($words) % 2 === 1) {
            $words[] = 0;
        }

        foreach ($words as $idx => $word) {
            $term = $this->mul32($word, $idx % 2 === 0 ? $keyA : $keyB);
            $offset = $this->mul32($this->rol16($word), $idx % 2 === 0 ? 0xEF0569FB : 0xC31713DB);
            if ($idx === 0) {
                $term = ($term + $this->mul32(self::CS64_ADJUSTMENT0, $factors[0])) & self::U32_MASK;
                $offset = ($offset + self::CS64_ADJUSTMENT1) & self::U32_MASK;
            }
            $terms[] = $term;
            $offsets[] = $offset;
        }

        $swapAcc = 0;
        $swapLast = 0;
        $state = 0;
        $acc = 0;
        $count = count($terms);

        for ($i = 0; $i < $count; $i += 2) {
            $x = $terms[$i];
            $y = $terms[$i + 1];

            $t = $this->rol16(($offsets[$i] + $x) & self::U32_MASK);
            $q = $this->mul32($t, 0x76F50F34);
            $swapAcc = ($swapAcc + (($this->mul32($this->rol16($q), 0xC3EFEA97) + $q) & self::U32_MASK)) & self::U32_MASK;

            $t = $this->rol16(($offsets[$i + 1] + $y) & self::U32_MASK);
            $q = $this->mul32($t, 0x1881CE3C);
            $swapLast = ($this->mul32($this->rol16($q), 0x35BD1EC9) + $q) & self::U32_MASK;
            $swapAcc = ($swapAcc + $swapLast) & self::U32_MASK;

            $state = ($this->mul32($state, $keyA) + $x) & self::U32_MASK;
            $state = $this->mul32($this->rol16($state), 0xCF98B111);
            $state = $this->mul32($this->rol16($state), 0x87085B9F);
            $state = $this->mul32($this->rol16($state), 0x12CEB96D);
            $state = $this->mul32($this->rol16($state), 0x257E1D83);
            $acc = ($acc + $state) & self::U32_MASK;

            $t = ($this->mul32($state, $keyB) + $y) & self::U32_MASK;
            $t = $this->mul32($this->rol16($t), 0xA27416F5);
            $t = $this->mul32($this->rol16($t), 0xD38396FF);
            $state = $this->mul32($this->rol16($this->mul32($this->rol16($t), 0x7C932B89)), 0xBFA49F69);
            $acc = ($acc + $state) & self::U32_MASK;
        }

        return [($swapLast ^ $state) & self::U32_MASK, ($swapAcc ^ $acc) & self::U32_MASK];
    }
}
