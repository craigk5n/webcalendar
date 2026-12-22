<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/functions.php';

/**
 * css_cacher.php must render only the requester's own style, and every
 * preference it prints into CSS must stay inside its declaration.
 */
final class CssCacherAuthTest extends TestCase
{
  private static function source(string $file): string
  {
    return (string) file_get_contents(__DIR__ . '/../' . $file);
  }

  public function test_anonymous_request_gets_public_style(): void
  {
    $this->assertSame('__public__', css_cacher_user('', '', '', ''));
  }

  public function test_identity_order(): void
  {
    $this->assertSame('tmp', css_cacher_user('tmp', 'sess', 'http', 'one'));
    $this->assertSame('sess', css_cacher_user('', 'sess', 'http', 'one'));
    $this->assertSame('http', css_cacher_user('', '', 'http', 'one'));
    $this->assertSame('one', css_cacher_user('', '', '', 'one'));
  }

  public function test_css_cacher_ignores_login_parameter(): void
  {
    $src = self::source('css_cacher.php');
    $this->assertDoesNotMatchRegularExpression(
      '/\$_(GET|POST|REQUEST)\s*\[\s*[\'"]login/', $src);
    $this->assertStringContainsString('css_cacher_user(', $src);
  }

  /**
   * @dataProvider breakouts
   */
  public function test_css_safe_value_stays_in_declaration(string $v): void
  {
    $out = css_safe_value($v);
    $this->assertDoesNotMatchRegularExpression('/[;{}<>\'"\\\\*@:]/', $out);
  }

  /**
   * @dataProvider breakouts
   */
  public function test_css_safe_url_stays_in_string(string $v): void
  {
    $out = css_safe_url($v);
    $this->assertDoesNotMatchRegularExpression('/[;{}<>\'"\\\\*()\s]/', $out);
  }

  public static function breakouts(): array
  {
    return [
      'reported' => ["x'); } body { background: red !important; } /* p */ /*"],
      'close style' => ['</style><script>alert(1)</script>'],
      'escape' => ['\\27 ); }'],
      'import' => ['red;} @import url(//evil/x.css);'],
      'newline' => ["red\n} body { color: red"],
    ];
  }

  public function test_ordinary_values_survive(): void
  {
    $this->assertSame('#FFFFFF', css_safe_value('#FFFFFF'));
    $this->assertSame('Arial, Helvetica, sans-serif',
      css_safe_value('Arial, Helvetica, sans-serif'));
    $this->assertSame('rgb(1, 2, 3)', css_safe_value('rgb(1, 2, 3)'));
    $this->assertSame('11px', css_safe_value('11px'));
    $this->assertSame('repeat fixed center',
      css_safe_value('repeat fixed center'));
    $this->assertSame('https://example.com/bg.png?a=1&b=2',
      css_safe_url('https://example.com/bg.png?a=1&b=2'));
  }

  public function test_styles_sanitizes_before_printing(): void
  {
    $src = self::source('includes/css/styles.php');
    $sanitize = strpos($src, 'css_safe_value ( $GLOBALS[$cssPref] )');
    $this->assertNotFalse($sanitize);
    $this->assertLessThan(strpos($src, "\n:root {"), $sanitize);
    $this->assertStringContainsString(
      "css_safe_url ( \$GLOBALS['BGIMAGE'] )", $src);
    $this->assertStringContainsString(
      "css_safe_value ( \$cat['cat_color'] )", $src);
    // Every preference printed raw must be in the sanitized list.
    preg_match_all('/\$GLOBALS\[\'([A-Z_]+)\'\]/', $src, $m);
    preg_match('/foreach \( \[(.*?)\] as \$cssPref/s', $src, $list);
    foreach (array_unique($m[1]) as $name) {
      if ($name === 'BGIMAGE')
        continue;
      $this->assertStringContainsString("'$name'", $list[1], $name);
    }
  }
}
