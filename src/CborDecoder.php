<?php

namespace App;

/**
 * Minimal CBOR (Concise Binary Object Representation) decoder.
 * Used for parsing WebAuthn attestation objects and COSE keys.
 *
 * Reference: RFC 8949
 */
class CborDecoder
{
    private string $data;
    private int $offset = 0;
    private int $length;

    public function __construct(string $data)
    {
        $this->data = $data;
        $this->length = strlen($data);
    }

    /**
     * Decode the entire CBOR data and return the PHP value.
     *
     * @return mixed
     */
    public function decode(): mixed
    {
        return $this->decodeItem();
    }

    /**
     * Decode a single CBOR item at the current offset.
     *
     * @return mixed
     */
    private function decodeItem(): mixed
    {
        if ($this->offset >= $this->length) {
            return null;
        }

        $byte = ord($this->data[$this->offset]);
        $this->offset++;

        $majorType = ($byte >> 5) & 0x07;
        $additionalInfo = $byte & 0x1F;

        $value = $this->readAdditionalInfo($additionalInfo);

        switch ($majorType) {
            case 0: // Unsigned integer
                return $value;
            case 1: // Negative integer
                return -1 - $value;
            case 2: // Byte string
                return $this->readBytes($value);
            case 3: // Text string
                return $this->readBytes($value);
            case 4: // Array
                return $this->decodeArray($value);
            case 5: // Map
                return $this->decodeMap($value);
            case 7: // Simple values / floats
                return $this->decodeSimple($value, $byte);
            default:
                throw new \RuntimeException("Unsupported CBOR major type: {$majorType}");
        }
    }

    /**
     * Read the additional info value (which may be an inline value or a length prefix).
     */
    private function readAdditionalInfo(int $info): int
    {
        if ($info < 24) {
            return $info;
        }

        switch ($info) {
            case 24: // 1-byte unsigned
                return $this->readUint8();
            case 25: // 2-byte unsigned
                return $this->readUint16();
            case 26: // 4-byte unsigned
                return $this->readUint32();
            case 27: // 8-byte unsigned
                return $this->readUint64();
            default:
                throw new \RuntimeException("Invalid CBOR additional info: {$info}");
        }
    }

    /**
     * Decode a simple value or float.
     */
    private function decodeSimple(int $value, int $byte): mixed
    {
        // Check for float types
        if ($byte & 0x1F === 25) {
            // Half-precision float (16-bit)
            $raw = $this->readUint16();
            return $this->decodeHalfFloat($raw);
        }
        if ($byte & 0x1F === 26) {
            // Single-precision float (32-bit)
            $raw = $this->readUint32();
            $bytes = pack('N', $raw);
            $unpacked = unpack('f', $bytes);
            return $unpacked[1];
        }
        if ($byte & 0x1F === 27) {
            // Double-precision float (64-bit)
            $raw = $this->readUint64();
            $bytes = pack('J', $raw);
            $unpacked = unpack('d', $bytes);
            return $unpacked[1];
        }

        // Simple values
        return match ($value) {
            20 => false,
            21 => true,
            22 => null, // null
            23 => null, // undefined
            default => $value,
        };
    }

    /**
     * Decode a half-precision (16-bit) float.
     */
    private function decodeHalfFloat(int $raw): float
    {
        $sign = ($raw >> 15) & 0x01;
        $exponent = ($raw >> 10) & 0x1F;
        $mantissa = $raw & 0x3FF;

        if ($exponent === 0) {
            $value = $mantissa / 1024.0;
        } elseif ($exponent === 31) {
            $value = $mantissa === 0 ? INF : NAN;
        } else {
            $value = ($mantissa + 1024.0) * pow(2, $exponent - 25);
        }

        return $sign ? -$value : $value;
    }

    /**
     * Decode an array of items.
     */
    private function decodeArray(int $count): array
    {
        $result = [];
        for ($i = 0; $i < $count; $i++) {
            $result[] = $this->decodeItem();
        }
        return $result;
    }

    /**
     * Decode a map (associative array).
     */
    private function decodeMap(int $count): array
    {
        $result = [];
        for ($i = 0; $i < $count; $i++) {
            $key = $this->decodeItem();
            $val = $this->decodeItem();
            $result[$key] = $val;
        }
        return $result;
    }

    /**
     * Read a byte string of the given length.
     */
    private function readBytes(int $length): string
    {
        if ($this->offset + $length > $this->length) {
            throw new \RuntimeException('CBOR: Not enough data to read byte string');
        }
        $result = substr($this->data, $this->offset, $length);
        $this->offset += $length;
        return $result;
    }

    private function readUint8(): int
    {
        if ($this->offset >= $this->length) {
            throw new \RuntimeException('CBOR: Not enough data to read uint8');
        }
        return ord($this->data[$this->offset++]);
    }

    private function readUint16(): int
    {
        if ($this->offset + 2 > $this->length) {
            throw new \RuntimeException('CBOR: Not enough data to read uint16');
        }
        $value = unpack('n', substr($this->data, $this->offset, 2))[1];
        $this->offset += 2;
        return $value;
    }

    private function readUint32(): int
    {
        if ($this->offset + 4 > $this->length) {
            throw new \RuntimeException('CBOR: Not enough data to read uint32');
        }
        $value = unpack('N', substr($this->data, $this->offset, 4))[1];
        $this->offset += 4;
        return $value;
    }

    private function readUint64(): int
    {
        if ($this->offset + 8 > $this->length) {
            throw new \RuntimeException('CBOR: Not enough data to read uint64');
        }
        $value = unpack('J', substr($this->data, $this->offset, 8))[1];
        $this->offset += 8;
        return $value;
    }
}
