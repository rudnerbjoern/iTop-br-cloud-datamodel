<?php

/**
 * Check translated dictionary keys and class artwork in a released module.
 *
 * @copyright   Copyright (C) 2026 Björn Rudner
 * @license     https://www.gnu.org/licenses/gpl-3.0.en.html
 */

declare(strict_types=1);

namespace BR\Cloud\Datamodel\Tests;

use PhpToken;
use PHPUnit\Framework\Assert;
use SimpleXMLElement;

/**
 * Check that each supported language defines every dictionary key exactly once.
 *
 * @param string $sDirectory Module directory containing its dictionaries.
 * @throws \PHPUnit\Framework\AssertionFailedError When a dictionary is missing, empty or has a missing or duplicate key.
 */
function VerifyDictionaryKeys(string $sDirectory): void
{
    $module = basename($sDirectory);
    $keys = [];
    foreach (['en', 'de', 'fr'] as $language) {
        $path = "$sDirectory/dictionaries/$language.dict.$module.php";
        if (!is_file($path)) {
            Assert::fail("$module [$language]: missing dictionary $path");
        }
        $keys[$language] = [];
        $previous = null;
        // PHP overwrites duplicate array keys at runtime. Inspect the literal keys before evaluation.
        $source = file_get_contents($path);
        Assert::assertNotFalse($source);
        foreach (PhpToken::tokenize($source, TOKEN_PARSE) as $token) {
            if ($token->isIgnorable()) {
                continue;
            }
            if ($token->id === T_DOUBLE_ARROW) {
                if ($previous?->id !== T_CONSTANT_ENCAPSED_STRING) {
                    Assert::fail("$module [$language]: expected a literal dictionary key on line $token->line");
                }
                $literal = $previous->text;
                $key = substr($literal, 1, -1);
                $key = $literal[0] === "'" ? strtr($key, ["\\'" => "'", "\\\\" => "\\"]) : stripcslashes($key);
                if (isset($keys[$language][$key])) {
                    Assert::fail("$module [$language]: duplicate dictionary key '$key' on line $previous->line");
                }
                $keys[$language][$key] = true;
            }
            $previous = $token;
        }
    }

    $all = $keys['en'] + $keys['de'] + $keys['fr'];
    if (!$all) {
        Assert::fail("$module: all three dictionaries are empty");
    }
    foreach ($keys as $language => $translated) {
        $missing = array_keys(array_diff_key($all, $translated));
        if ($missing) {
            Assert::fail("$module [$language]: missing dictionary keys: ".implode(', ', $missing));
        }
    }
}

/**
 * Check module-local artwork for new classes and explicitly overridden class icons.
 *
 * @param string $sDirectory Module directory used to resolve relative image paths.
 * @param SimpleXMLElement $model Module's iTop XML design.
 * @throws \PHPUnit\Framework\Exception If the test cannot verify the expected result.
 */
function VerifyClassIcons(string $sDirectory, SimpleXMLElement $model): void
{
    $module = basename($sDirectory);
    foreach (Nodes($model, '/itop_design/classes/class[@_delta="define" or properties/style/icon]') as $class) {
        $icon = trim((string) $class->properties->style->icon);
        if ($icon === '') {
            Assert::fail("$module: missing class icon declaration for {$class['id']}");
        }
        if (!str_starts_with($icon, 'images/') || !is_file("$sDirectory/$icon")) {
            Assert::fail("$module: missing class icon for {$class['id']}: $icon");
        }
        $svg = simplexml_load_file("$sDirectory/$icon", options: LIBXML_NONET);
        if ($svg === false || $svg->getName() !== 'svg' || (string) $svg['viewBox'] !== '0 0 48 48') {
            Assert::fail("$module: invalid 48-unit SVG icon for {$class['id']}: $icon");
        }
    }
}
