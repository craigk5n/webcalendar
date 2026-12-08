<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pins the PHPMailer API surface that WebCalMailer depends on.
 *
 * WebCalendar composes PHPMailer (includes/classes/WebCalMailer.php) and calls
 * a small, fixed set of methods and public properties on it. A PHPMailer
 * upgrade that renames or removes any of them would break mail delivery while
 * composer audit, the version-drift guard, and the rest of the suite all stay
 * green. This test fails loudly and specifically in that case, naming the
 * symbol WebCalMailer still expects.
 *
 * It reflects the bundled copy in includes/classes/phpmailer/ -- the code that
 * actually ships and runs -- not vendor/. Keep the two lists in step with the
 * calls in WebCalMailer.php.
 */
final class PhpMailerApiContractTest extends TestCase
{
  private const PHPMAILER = \PHPMailer\PHPMailer\PHPMailer::class;

  /** Methods WebCalMailer calls on the PHPMailer instance (case-insensitive). */
  private const METHODS = [
    'isSMTP', 'isMail', 'isSendmail',
    'setFrom', 'addAddress', 'isHTML', 'addStringAttachment', 'send',
    'clearAddresses', 'clearAllRecipients', 'clearAttachments',
    'clearCustomHeaders',
    // Used by the no-send composition test to assemble the MIME message.
    'preSend', 'getSentMIMEMessage',
  ];

  /** Public properties WebCalMailer assigns. */
  private const PROPERTIES = [
    'CharSet', 'Host', 'Port', 'SMTPAuth', 'SMTPSecure', 'SMTPDebug',
    'Username', 'Password', 'Subject', 'Body', 'ContentType', 'ErrorInfo',
  ];

  public static function setUpBeforeClass(): void
  {
    $dir = __DIR__ . '/../includes/classes/phpmailer';
    require_once $dir . '/Exception.php';
    require_once $dir . '/PHPMailer.php';
  }

  public function testBundledPhpMailerClassExists(): void
  {
    self::assertTrue(class_exists(self::PHPMAILER),
      'bundled PHPMailer\\PHPMailer\\PHPMailer must load from '
      . 'includes/classes/phpmailer/');
  }

  /** @dataProvider methods */
  public function testMethodExists(string $method): void
  {
    self::assertTrue(method_exists(self::PHPMAILER, $method),
      "PHPMailer no longer exposes $method() -- WebCalMailer calls it. "
      . 'Reconcile WebCalMailer.php with the new PHPMailer API.');
  }

  /** @dataProvider properties */
  public function testPublicPropertyExists(string $property): void
  {
    $rc = new ReflectionClass(self::PHPMAILER);
    self::assertTrue($rc->hasProperty($property),
      "PHPMailer dropped public \$$property -- WebCalMailer sets it.");
    self::assertTrue($rc->getProperty($property)->isPublic(),
      "PHPMailer::\$$property is no longer public -- WebCalMailer sets it.");
  }

  public function testAddStringAttachmentStillTakesDataNameEncodingType(): void
  {
    // IcsAttach() calls addStringAttachment($data, 'WebCalendar.ics',
    // 'base64', 'text/ical'): four positional arguments.
    $rm = new ReflectionMethod(self::PHPMAILER, 'addStringAttachment');
    self::assertGreaterThanOrEqual(4, $rm->getNumberOfParameters(),
      'addStringAttachment() must still accept (data, filename, encoding, '
      . 'type); IcsAttach() passes all four.');
  }

  public static function methods(): array
  {
    return array_map(fn($m) => [$m], self::METHODS);
  }

  public static function properties(): array
  {
    return array_map(fn($p) => [$p], self::PROPERTIES);
  }
}
