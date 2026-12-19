<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/functions.php';

/**
 * Display names and email addresses can come from LDAP, a remote calendar or
 * the user's own profile, so every page must escape them on output.
 */
final class DisplayNameEscapingTest extends TestCase
{
  private const ROOT = __DIR__ . '/../';

  public function test_application_name_escapes_the_user_name(): void
  {
    $saved = [$GLOBALS['APPLICATION_NAME'] ?? null, $GLOBALS['fullname'] ?? null];
    $GLOBALS['APPLICATION_NAME'] = 'myname';
    $GLOBALS['fullname'] = '<img src=x>';
    try {
      self::assertSame('&lt;img src=x&gt;', generate_application_name());
    } finally {
      [$GLOBALS['APPLICATION_NAME'], $GLOBALS['fullname']] = $saved;
    }
  }

  public function test_login_page_does_not_escape_the_name_twice(): void
  {
    self::assertStringNotContainsString('htmlentities($appStr)',
      file_get_contents(self::ROOT . 'login.php'));
  }

  /**
   * A name concatenated straight into a string, or echoed, is unescaped
   * output. Email-sending code builds plain text and is not listed here.
   */
  public function test_pages_do_not_print_raw_names(): void
  {
    $name = '\$(?:\w*fullname|\w+\[[^\]]+\]\[\'cal_fullname\'\]'
      . '|i\[\'cal_fullname\'\])';
    $raw = '/(?:\.\s*|echo\s+|\'XXX\',\s*|\?\s*|:\s*)' . $name
      . '\s*(?:\.(?!=)|;|,|\?>|:|\))/';
    $mailOnly = ['approve_entry.php', 'cancel_entry.php', 'del_entry.php',
      'edit_entry_handler.php', 'reject_entry.php', 'freebusy.php'];
    $found = [];
    $files = array_merge(glob(self::ROOT . '*.php'),
      [self::ROOT . 'includes/menu.php', self::ROOT . 'includes/trailer.php',
       self::ROOT . 'includes/functions.php']);
    foreach ($files as $file) {
      if (in_array(basename($file), $mailOnly, true))
        continue;
      foreach (file($file) as $n => $line) {
        // A translated label, and a variable rss.php only uses in a comment.
        if (str_contains($line, 'PUBLIC_ACCESS_FULLNAME')
            || str_contains($line, '$creator ='))
          continue;
        if (preg_match($raw, $line))
          $found[] = basename($file) . ':' . ($n + 1) . ' ' . trim($line);
      }
    }
    self::assertSame([], $found);
  }

  public function test_external_participants_are_escaped(): void
  {
    $src = file_get_contents(self::ROOT . 'includes/functions.php');
    preg_match('/^function event_get_external_users.*?^}/ms', $src, $m);
    self::assertStringContainsString('$ret .= htmlspecialchars (', $m[0]);
    self::assertStringContainsString(
      "mailto:' . htmlspecialchars ( \$row[1], ENT_QUOTES )", $m[0]);
  }

  public function test_event_page_escapes_email_addresses(): void
  {
    $src = file_get_contents(self::ROOT . 'view_entry.php');
    self::assertDoesNotMatchRegularExpression(
      '/mailto:\' \. \$\w*email/', $src);
    self::assertStringNotContainsString('$allmails[] = $tempemail', $src);
  }

  public function test_management_tables_escape_user_fields(): void
  {
    foreach (['user_mgmt.php', 'remotecal_mgmt.php', 'resourcecal_mgmt.php'] as $page) {
      $src = file_get_contents(self::ROOT . $page);
      self::assertDoesNotMatchRegularExpression(
        "/'' : u\.\w+\)|>' \+ (?:u\.login|id) \+/", $src, $page);
      self::assertStringContainsString('escapeHtml(u.', $src, $page);
    }
    self::assertStringContainsString('function escapeHtml(',
      file_get_contents(self::ROOT . 'includes/js/util.js'));
  }
}
