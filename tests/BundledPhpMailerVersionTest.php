<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * WebCalendar ships a bundled copy of PHPMailer in includes/classes/phpmailer/
 * -- plain copies of vendor/phpmailer/phpmailer/src produced by the Makefile
 * `_phpmailer` target. That bundled copy (not vendor/) is what WebCalMailer
 * actually loads and runs, so it must stay in step with composer.lock.
 *
 * Otherwise a `composer update` that clears `composer audit` leaves the old,
 * vulnerable code shipping: exactly what happened when #832 bumped the lock to
 * 7.5.0 but did not regenerate the bundle, which was still 7.0.2. This test
 * fails if the two ever drift again -- run `composer install && make`, then
 * commit includes/classes/phpmailer/.
 */
final class BundledPhpMailerVersionTest extends TestCase
{
  private const ROOT = __DIR__ . '/..';

  public function testBundledPhpMailerMatchesComposerLock(): void
  {
    $lock = json_decode(
      (string) file_get_contents(self::ROOT . '/composer.lock'), true);
    self::assertIsArray($lock, 'composer.lock must parse');

    $locked = null;
    foreach (($lock['packages'] ?? []) as $p) {
      if (($p['name'] ?? '') === 'phpmailer/phpmailer') {
        $locked = ltrim((string) ($p['version'] ?? ''), 'v');
      }
    }
    self::assertNotNull($locked,
      'phpmailer/phpmailer must be present in composer.lock');

    $src = (string) file_get_contents(
      self::ROOT . '/includes/classes/phpmailer/PHPMailer.php');
    self::assertSame(1,
      preg_match("/const\s+VERSION\s*=\s*'([^']+)'/", $src, $m),
      'could not read VERSION from the bundled PHPMailer');
    $bundled = $m[1];

    self::assertSame($locked, $bundled,
      "The bundled PHPMailer (includes/classes/phpmailer = $bundled) is out of "
      . "step with composer.lock ($locked). Run `composer install && make` to "
      . 'regenerate the bundled copy, then commit includes/classes/phpmailer/.');
  }
}
