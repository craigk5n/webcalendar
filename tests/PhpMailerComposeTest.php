<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * End-to-end behavioural check of WebCalendar's PHPMailer glue: builds a real
 * message through WebCalMailer::compose() and asserts the assembled MIME, so a
 * PHPMailer upgrade that changes how messages come out is caught here rather
 * than by a user who stops receiving mail.
 *
 * The message is assembled with PHPMailer::preSend()/getSentMIMEMessage() in a
 * separate process (tests/helpers/phpmailer_compose_harness.php) -- nothing is
 * sent, and no app bootstrap, network or database is involved. Complements
 * PhpMailerApiContractTest (the API still exists) by checking it still behaves.
 */
final class PhpMailerComposeTest extends TestCase
{
  private const HARNESS = __DIR__ . '/helpers/phpmailer_compose_harness.php';

  private function build(string $arg = ''): string
  {
    $cmd = [PHP_BINARY, self::HARNESS];
    if ($arg !== '') {
      $cmd[] = $arg;
    }
    $p = proc_open(
      $cmd,
      [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
      $pipes
    );
    self::assertIsResource($p, 'could not launch the compose harness');
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($p);
    self::assertSame(0, $code,
      "compose harness exited $code; stderr:\n$err");
    self::assertNotSame('', trim((string) $out),
      "compose harness produced no MIME message; stderr:\n$err");
    return (string) $out;
  }

  public function testComposesHtmlMessageWithoutSending(): void
  {
    $mime = $this->build();

    self::assertStringContainsString('From: Cal Admin <admin@example.org>',
      $mime, 'sender name and address must survive SetFrom()');
    self::assertStringContainsString('To: Attendee Name <attendee@example.org>',
      $mime, 'recipient name and address must survive AddAddress()');
    self::assertStringContainsString('Subject: WebCalendar Notification:',
      $mime, 'WCSubject() must prefix the app name and "Notification:"');
    self::assertStringContainsString('Content-Type: text/html', $mime,
      'IsHTML(true) must yield an HTML message');
  }

  public function testHtmlBodyEscapesUserControlledContent(): void
  {
    $mime = $this->build();

    self::assertStringContainsString('&lt;script&gt;', $mime,
      'Body() must HTML-escape the message before linkifying it');
    self::assertStringNotContainsString('<script>', $mime,
      'an unescaped <script> tag must never reach the message body');
  }

  public function testComposesIcsAttachment(): void
  {
    $mime = $this->build('with-ics');

    self::assertStringContainsString('multipart/mixed', $mime,
      'an event id must produce a multipart message with the ICS part');
    self::assertStringContainsString('WebCalendar.ics', $mime,
      'IcsAttach() must name the attachment WebCalendar.ics');
    self::assertStringContainsString('text/ical', $mime,
      'the ICS attachment must carry the text/ical content type');
    self::assertStringContainsString('Content-Disposition: attachment', $mime,
      'the ICS part must be an attachment');
  }
}
