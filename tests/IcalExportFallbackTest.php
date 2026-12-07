<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/SourceText.php';

/**
 * Two ICS-export bugs in includes/xcal.php (originally spotted in PR #811).
 *
 *   1. export_get_attendee(): the attendee MAILTO fallback used
 *      strpos('@', $EMAIL_FALLBACK_FROM) > 0 -- needle and haystack reversed,
 *      and compared with > 0 -- so it searched for the whole fallback address
 *      inside the single character "@" and never matched. An attendee with
 *      no email address therefore got no MAILTO even when a
 *      valid EMAIL_FALLBACK_FROM was configured.
 *
 *   2. export_ical(): $description was passed to preg_replace() unguarded, but
 *      an event may have a NULL description, which is a deprecation in
 *      PHP 8.1+ (and a TypeError in PHP 9).
 *
 * export_ical()/export_get_attendee() need a database to run, so -- as with
 * CliExportImportTest -- these are source-structure assertions.
 */
final class IcalExportFallbackTest extends TestCase
{
  private string $src;

  protected function setUp(): void
  {
    $src = file_get_contents(__DIR__ . '/../includes/xcal.php');
    self::assertIsString($src);
    $this->src = $src;
  }

  public function testAttendeeFallbackUsesCorrectStrposArguments(): void
  {
    $fn = SourceText::phpFunction($this->src, 'export_get_attendee');
    self::assertIsString($fn,
      'includes/xcal.php must define export_get_attendee()');

    self::assertStringNotContainsString("strpos('@', \$EMAIL_FALLBACK_FROM)", $fn,
      'the reversed strpos() arguments must be fixed -- "@" was the haystack.');
    self::assertStringContainsString("strpos(\$EMAIL_FALLBACK_FROM, '@') !== false", $fn,
      'the fallback must test whether EMAIL_FALLBACK_FROM contains an "@".');
  }

  public function testExportIcalGuardsNullDescription(): void
  {
    $fn = SourceText::phpFunction($this->src, 'export_ical');
    self::assertIsString($fn, 'includes/xcal.php must define export_ical()');

    self::assertMatchesRegularExpression(
      "/preg_replace\(\s*\"\/\\\\r\/\"\s*,\s*' '\s*,\s*\\\$description\s*\?\?\s*''\s*\)/",
      $fn,
      'export_ical() must coalesce a NULL \$description before preg_replace().');
  }
}
