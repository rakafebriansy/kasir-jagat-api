<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HtaccessCompressionTest extends TestCase
{
    public function test_htaccess_wraps_json_deflate_directive_inside_nested_ifmodule_guards(): void
    {
        $path = dirname(__DIR__, 2).'/public/.htaccess';
        $this->assertFileExists($path);

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        $this->assertIsArray($lines);

        $stack = [];
        $foundDirective = false;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (preg_match('/^<IfModule\s+([^>]+)>$/i', $line, $matches) === 1) {
                $stack[] = strtolower(trim($matches[1]));

                continue;
            }

            if (preg_match('/^<\/IfModule>$/i', $line) === 1) {
                array_pop($stack);

                continue;
            }

            if (preg_match('/^AddOutputFilterByType\s+DEFLATE\b(.*)$/i', $line, $matches) === 1) {
                $types = preg_split('/\s+/', trim($matches[1])) ?: [];
                if (in_array('application/json', $types, true)) {
                    $foundDirective = true;
                    $this->assertSame(['mod_deflate.c', 'mod_filter.c'], $stack);
                    $this->assertSame(['application/json'], $types);
                }
            }
        }

        $this->assertTrue($foundDirective, 'Expected AddOutputFilterByType DEFLATE application/json in public/.htaccess.');
    }
}
