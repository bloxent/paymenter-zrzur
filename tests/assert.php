<?php
// Livewire and Filament want PHPUnit for a few of their helpers; the image of Paymenter has none. These few are enough.
namespace PHPUnit\Framework;

class Assert
{
    public static function __callStatic(string $name, array $a): void
    {
        $ok = match ($name) {
            'assertTrue' => $a[0] === true, 'assertFalse' => $a[0] === false, 'assertNull' => $a[0] === null, 'assertNotNull' => $a[0] !== null, 'assertEmpty' => empty($a[0]), 'assertNotEmpty' => ! empty($a[0]),
            'assertSame' => $a[0] === $a[1], 'assertEquals' => $a[0] == $a[1], 'assertInstanceOf' => $a[1] instanceof $a[0], 'assertContains' => in_array($a[0], [...$a[1]], true), 'assertArrayHasKey' => isset($a[1][$a[0]]), 'assertStringContainsString' => str_contains($a[1], $a[0]),
            default => throw new \Exception("no $name here"),
        };
        $ok || throw new \Exception("$name: ".(is_string(end($a)) ? end($a) : ''));
    }
}
