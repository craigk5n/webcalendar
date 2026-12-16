<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/functions.php';

/**
 * Category icons: the stored type comes from the file content rather than the
 * client's Content-Type, and getIcon.php serves an icon only to users who can
 * see the category it belongs to.
 *
 * @covers ::category_icon_mime
 * @covers ::category_icon_is_viewable
 */
final class CategoryIconSecurityTest extends TestCase
{
  private array $tmpFiles = [];

  protected function tearDown(): void
  {
    array_map('unlink', $this->tmpFiles);
  }

  private function fileWith(string $bytes): string
  {
    $path = tempnam(sys_get_temp_dir(), 'icon');
    file_put_contents($path, $bytes);
    $this->tmpFiles[] = $path;
    return $path;
  }

  public function test_detects_real_images(): void
  {
    self::assertSame('image/gif',
      category_icon_mime(__DIR__ . '/../wc-icons/example.gif'));
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk'
      . '+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    self::assertSame('image/png', category_icon_mime($this->fileWith($png)));
  }

  /** @dataProvider notIcons */
  public function test_rejects_other_content(string $bytes): void
  {
    self::assertFalse(category_icon_mime($this->fileWith($bytes)));
  }

  public static function notIcons(): array
  {
    return [
      'svg' => ['<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'],
      'html' => ['<html><script>alert(1)</script></html>'],
      'bmp' => ['BM' . str_repeat("\0", 60)],
      'empty' => [''],
    ];
  }

  public function test_rejects_missing_file(): void
  {
    self::assertFalse(category_icon_mime('/nonexistent/icon.gif'));
  }

  public function test_icon_visibility(): void
  {
    self::assertTrue(category_icon_is_viewable('', 'alice', false, false));
    self::assertTrue(category_icon_is_viewable(null, 'alice', false, false));
    self::assertTrue(category_icon_is_viewable('alice', 'alice', false, false));
    self::assertTrue(category_icon_is_viewable('bob', 'root', true, false));
    self::assertTrue(category_icon_is_viewable('bob', 'carol', false, true));
    self::assertFalse(category_icon_is_viewable('bob', 'alice', false, false));
    self::assertFalse(category_icon_is_viewable('bob', '__public__', false, false));
  }

  public function test_endpoints_use_the_checks(): void
  {
    $get = file_get_contents(__DIR__ . '/../getIcon.php');
    self::assertStringContainsString('category_icon_is_viewable', $get);
    self::assertStringContainsString('X-Content-Type-Options: nosniff', $get);

    $put = file_get_contents(__DIR__ . '/../category_handler.php');
    self::assertStringContainsString("category_icon_mime(\$file['tmp_name'])", $put);
    self::assertStringNotContainsString("\$file['type']", $put);
  }
}
