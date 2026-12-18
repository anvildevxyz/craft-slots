<?php

namespace anvildev\slots\tests\Unit\Controllers;

use anvildev\slots\controllers\traits\BookingHelpersTrait;
use anvildev\slots\tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

/**
 * #30: a request ID must be one positive integer before it reaches a lookup.
 *
 * `Element::findOne()` passes an array to `Craft::configure()`, so an array
 * `serviceId` set query properties such as `where` as raw SQL. These tests pin
 * the normalizer and guard every front-end `findOne()` call against raw input.
 * The live HTTP proof is `tests/integration-live/array-id-injection.sh`.
 */
class RequestIdNormalizationTest extends TestCase
{
    private object $helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->helper = new class() {
            use BookingHelpersTrait;

            public function id(mixed $value): ?int
            {
                return $this->normalizeId($value);
            }
        };
    }

    #[DataProvider('rejectedIds')]
    public function testNormalizeIdRejectsValuesThatAreNotOnePositiveInteger(mixed $value): void
    {
        $this->assertNull($this->helper->id($value));
    }

    public static function rejectedIds(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'query-config array' => [['where' => '1=1']],
            'order-by array' => [['orderBy' => '(SELECT SLEEP(2))']],
            'list array' => [[1, 2]],
            'nested array' => [[['id' => 1]]],
            'object' => [new \stdClass()],
            'bool true' => [true],
            'zero' => [0],
            'zero string' => ['0'],
            'negative' => [-4],
            'negative string' => ['-4'],
            'not numeric' => ['abc'],
            'sql text' => ['1 OR 1=1'],
        ];
    }

    #[DataProvider('acceptedIds')]
    public function testNormalizeIdAcceptsPositiveIntegers(mixed $value, int $expected): void
    {
        $this->assertSame($expected, $this->helper->id($value));
    }

    public static function acceptedIds(): array
    {
        return [
            'int' => [12, 12],
            'numeric string' => ['12', 12],
            'large id' => ['987654', 987654],
            'decimal string' => ['12.0', 12],
        ];
    }

    public function testCreateLockNormalizesServiceIdBeforeLookup(): void
    {
        $src = $this->methodSource('anvildev\slots\controllers\SlotController', 'actionCreateLock');

        $this->assertMatchesRegularExpression(
            '/\$serviceId = \$this->normalizeId\(\$request->getRequiredBodyParam\(\'serviceId\'\)\);/',
            $src,
        );
        $this->assertLessThan(
            strpos($src, 'Service::findOne('),
            strpos($src, 'normalizeId($request->getRequiredBodyParam(\'serviceId\'))'),
            'serviceId must be normalized before Service::findOne()',
        );
        $this->assertStringContainsString('if ($serviceId === null)', $src);
    }


    /**
     * Sweep: in every front-end controller, a variable that goes into
     * `findOne()` is never a raw request value.
     */
    public function testNoFrontEndFindOneTakesARawRequestValue(): void
    {
        $dir = dirname(__DIR__, 3) . '/src/controllers';
        $checked = 0;

        foreach (glob($dir . '/*.php') as $file) {
            $src = file_get_contents($file);

            // A request call inline inside findOne() is raw by definition.
            $this->assertDoesNotMatchRegularExpression(
                '/::findOne\(\s*(Craft::\$app->|\$request->|\$this->request->)/',
                $src,
                basename($file) . ' passes a request value straight to findOne()',
            );

            preg_match_all('/::findOne\(\s*\$(\w+)/', $src, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[1] as [$var, $offset]) {
                $before = substr($src, 0, $offset);
                if (!preg_match_all('/\$' . preg_quote($var, '/') . '\s*=(?!=)\s*([^;]+);/', $before, $assignments)) {
                    continue;
                }
                $last = end($assignments[1]);
                if (!preg_match('/get\w*Param\(/', $last)) {
                    continue;
                }
                $checked++;
                $this->assertMatchesRegularExpression(
                    '/normalizeId\(|\(int\)/',
                    $last,
                    basename($file) . " assigns \${$var} from the request without normalizeId() before findOne()",
                );
            }
        }

        $this->assertGreaterThanOrEqual(1, $checked, 'the sweep found the #30 call site');
    }


    private function methodSource(string $class, string $method): string
    {
        $rm = (new ReflectionClass($class))->getMethod($method);
        $lines = file($rm->getFileName());

        return implode('', array_slice($lines, $rm->getStartLine() - 1, $rm->getEndLine() - $rm->getStartLine() + 1));
    }
}
