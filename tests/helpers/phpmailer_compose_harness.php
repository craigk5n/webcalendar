<?php

/**
 * Builds a WebCalendar email through WebCalMailer and prints the assembled
 * MIME message WITHOUT sending it. Used by tests/PhpMailerComposeTest.php as
 * the confidence check that WebCalendar still drives PHPMailer correctly after
 * a PHPMailer upgrade.
 *
 * Run in its own PHP process so the minimal global-function stubs below cannot
 * collide with the rest of the suite:
 *   php tests/helpers/phpmailer_compose_harness.php [with-ics]
 *
 * No network, no database, no mail is sent: PHPMailer::preSend() assembles and
 * validates the message, getSentMIMEMessage() returns it.
 */

declare(strict_types=1);

error_reporting(E_ALL & ~E_DEPRECATED);

$withIcs = in_array('with-ics', $argv, true);

// --- Minimal stubs for the WebCalendar globals WebCalMailer calls. ----------
// Real implementations live in includes/functions.php / translate.php and pull
// in the whole app; the glue under test only needs these to behave sanely.
function translate($key)
{
  return $key === 'charset' ? 'UTF-8' : $key;
}
function generate_application_name($short = true)
{
  return 'WebCalendar';
}
function unhtmlentities($string, $quotes = false)
{
  return html_entity_decode((string) $string, ENT_QUOTES, 'UTF-8');
}
function activate_urls($string)
{
  return $string; // linkifying is irrelevant to what we assert
}
if ($withIcs) {
  // Stub the exporter so IcsAttach() adds an attachment without a database.
  function export_ical($id, $raw = false)
  {
    return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nEND:VCALENDAR\r\n";
  }
}

// Stop WebCalMailer's optional `require xcal.php` from firing: point its
// include dir at this helper's directory, which has no xcal.php.
define('__WC_INCLUDEDIR', __DIR__);

$GLOBALS['EMAIL_MAILER'] = 'mail';

require __DIR__ . '/../../includes/classes/WebCalMailer.php';

// Drive the protected compose() seam and render the MIME without sending.
class ComposeProbe extends WebCalMailer
{
  public function mime(bool $withIcs): string
  {
    $this->compose(
      'Cal Admin',                                             // from_name
      'attendee@example.org',                                  // to_email
      'Attendee Name',                                         // to_name
      'Meeting <b>today</b>',                                  // subject
      'Visit https://example.org/ <script>alert(1)</script>',  // msg
      'Y',                                                     // html
      'admin@example.org',                                     // from_email
      $withIcs ? '42' : ''                                     // id (ics)
    );
    $this->mail->preSend();
    return $this->mail->getSentMIMEMessage();
  }
}

echo (new ComposeProbe())->mime($withIcs);
