<?php

/** Compare localized labels and help text with the XML declarations. */

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use BR\Cloud\Datamodel\Tests\BundleFiles;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Match localized labels and explanations to the four module definitions.
 *
 * @since 0.4.0
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class TranslationTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function Languages(): iterable
    {
        foreach (['EN US', 'DE DE', 'FR FR'] as $locale) {
            yield $locale => [$locale];
        }
    }

    /**
     * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
     * @throws \RuntimeException If a required project input is missing or invalid.
     */
    #[Test]
    #[DataProvider('Languages')]
    public function ModuleVersionAndTranslations(string $sLocale): void
    {
        require_once __DIR__.'/../support/module-capture.php';
        require_once __DIR__.'/../support/bundle-files.php';
        $sRoot = dirname(__DIR__, 3);
        $descriptor = simplexml_load_file($sRoot.'/extension.xml', options: LIBXML_NONET);
        self::assertNotFalse($descriptor);
        $modules = BundleFiles::Modules($sRoot);
        self::assertCount(4, $modules);
        self::assertSame('br-cloud-datamodel', (string) $descriptor->extension_code);
        self::assertSame('false', (string) $descriptor->mandatory);
        foreach ($descriptor->modules->module as $entry) {
            self::assertSame((string) $descriptor->version, (string) $entry->version);
        }
        Dict::Reset();
        $keys = [];
        foreach ($modules as $id => $dir) {
            foreach (glob($dir.'/dictionaries/*.dict.'.$id.'.php') ?: [] as $dict) {
                require $dict;
            }
            $model = simplexml_load_file($dir.'/datamodel.'.$id.'.xml', options: LIBXML_NONET);
            self::assertNotFalse($model);
            self::assertSame('3.3', (string) $model['version']);
            foreach ($model->classes->class as $class) {
                $base = 'Class:'.$class['id'];
                $defined = (string) $class['_delta'] === 'define';
                if ($defined) {
                    $keys['classes'][$base] = true;
                }
                foreach ($class->xpath('fields/field') ?: [] as $field) {
                    if (
                        (!$defined && (string) $field['_delta'] !== 'define') ||
                        !in_array((string) $field['_delta'], ['', 'define'], true)
                    ) {
                        continue;
                    }
                    $attribute = $base.'/Attribute:'.$field['id'];
                    $keys['attributes'][$attribute] = true;
                    if (!in_array((string) $field->attributes('xsi', true)->type, ['AttributeEnum', 'AttributeEnumSet'], true)) {
                        continue;
                    }
                    foreach ($field->xpath('values/value') ?: [] as $value) {
                        $keys['values'][$attribute.'/Value:'.(string) ($value->code ?? $value['id'])] = true;
                    }
                }
            }
        }
        $dictionary = Dict::$aLanguages[$sLocale];
        $missing = [];
        foreach ($keys as $kind => $group) {
            foreach ($group as $key => $_) {
                if (trim($dictionary[$key] ?? '') === '') {
                    $missing[$kind.'Label'][] = $key;
                }
                if (
                    !array_key_exists($key.'+', $dictionary) ||
                    ($kind === 'classes' && trim($dictionary[$key.'+']) === '')
                ) {
                    $missing[$kind.'Description'][] = $key.'+';
                }
            }
        }
        self::assertSame([], $missing, 'Missing dictionary entries for '.$sLocale);
    }
}
