<?php

namespace Tests\Feature\Lang;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class VietnameseCatalogTest extends TestCase
{
    public function test_language_files_are_nonempty_maps_with_unique_literal_keys(): void
    {
        $files = glob(lang_path('vi/*.php'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertIsArray($catalog = require $file);
            $this->assertNotEmpty($catalog);

            $tokens = array_values(array_filter(
                token_get_all(file_get_contents($file)),
                fn ($token) => ! is_array($token) || ! in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true),
            ));
            $scopes = [];

            foreach ($tokens as $index => $token) {
                if ($token === '[') {
                    $scopes[] = [];
                } elseif ($token === ']') {
                    array_pop($scopes);
                } elseif (is_array($token) && $token[0] === T_DOUBLE_ARROW) {
                    $previous = $tokens[$index - 1];
                    $this->assertSame(T_CONSTANT_ENCAPSED_STRING, $previous[0], $file);
                    $key = substr($previous[1], 1, -1);
                    $scope = array_key_last($scopes);
                    $this->assertNotSame('', trim($key), $file);
                    $this->assertArrayNotHasKey($key, $scopes[$scope], $file);
                    $scopes[$scope][$key] = true;
                }
            }

            foreach (Arr::dot($catalog) as $key => $value) {
                if ($key === 'custom' && basename($file) === 'validation.php') {
                    continue;
                }

                $this->assertIsString($value, $key);
                $this->assertNotSame('', trim($value), $key);
            }
        }
    }

    public function test_the_shared_catalog_covers_the_framework_keys_and_placeholders(): void
    {
        $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $vietnamese = require lang_path('vi/validation.php');
        $rules = Arr::dot(Arr::except($english, ['custom', 'attributes']));

        foreach ($rules as $key => $message) {
            $translated = Arr::get($vietnamese, $key);
            $this->assertIsString($translated, $key);
            $this->assertNotSame($message, $translated, $key);
            $this->assertSame($this->placeholders($message), $this->placeholders($translated), $key);
        }
    }

    public function test_khoa_catalogs_match_the_keys_referenced_by_app_code(): void
    {
        $referenced = [];
        $sources = array_merge(File::allFiles(app_path()), File::allFiles(resource_path('views/errors')));
        foreach ($sources as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            preg_match_all('/\b__\(\s*[\x27"](khoa_[a-z]+\.[a-z_.]+)[\x27"]/', $file->getContents(), $matches);
            array_push($referenced, ...$matches[1]);
        }

        $calculator = file_get_contents(app_path('Services/HealthCalculatorService.php'));
        preg_match_all('/\$labels\[\x27([a-z_]+)\x27\]/', $calculator, $matches);
        $referenced = array_unique(array_merge(
            $referenced,
            array_map(fn (string $label): string => 'khoa_health.bmi.'.$label, $matches[1]),
        ));

        $defined = [];
        foreach (glob(lang_path('vi/khoa_*.php')) as $file) {
            $module = basename($file, '.php');
            foreach (array_keys(Arr::dot(require $file)) as $key) {
                $defined[] = $module.'.'.$key;
            }
        }

        $this->assertNotEmpty($referenced);
        $this->assertEqualsCanonicalizing(array_values($referenced), $defined);
    }

    public function test_default_validation_is_vietnamese_and_replaces_rule_parameters(): void
    {
        $this->assertSame('vi', app()->getLocale());
        $errors = Validator::make(
            ['password' => 'abc', 'name' => 'abcdef'],
            ['email' => 'required', 'password' => 'string|min:6', 'name' => 'string|max:5'],
        )->errors();

        $this->assertSame('Trường email là bắt buộc.', $errors->first('email'));
        $this->assertSame('Trường mật khẩu phải dài ít nhất 6 ký tự.', $errors->first('password'));
        $this->assertSame('Trường họ và tên chỉ được dài tối đa 5 ký tự.', $errors->first('name'));
    }

    private function placeholders(string $message): array
    {
        preg_match_all('/:[a-z_]+/i', $message, $matches);
        $placeholders = array_values(array_unique($matches[0]));
        sort($placeholders);

        return $placeholders;
    }
}
