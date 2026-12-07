<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Issue #829 -- HTTP Basic authentication (use_http_auth) was broken.
 *
 * Two independent defects, fixed together here:
 *
 *   1. includes/config.php: do_config() declared the $use_http_auth global and
 *      read every other setting into its global, but never assigned
 *      $use_http_auth. It therefore stayed empty, so login.php and
 *      WebCalendar::_initValidate() always took the web-login path and the
 *      HTTP-auth path was effectively dead code.
 *
 *   2. includes/classes/WebCalendar.php: even once use_http_auth is set, the
 *      HTTP-auth branch of _initValidate() never started a PHP session. The
 *      CSRF token lives in $_SESSION (see getFormKey()/preventHacking() in
 *      includes/formvars.php), so with no session every POST died with
 *      "Invalid form request".
 */
final class HttpAuthTest extends TestCase
{
  private const REPO_ROOT = __DIR__ . '/..';

  /**
   * Bug 1 -- behavioral. Run the real do_config() through the
   * WEBCALENDAR_USE_ENV path and read back the $use_http_auth global. Before
   * the fix the global was never assigned, so a 'true' setting still produced
   * a falsey global.
   *
   * @dataProvider useHttpAuthValues
   */
  public function testDoConfigAssignsUseHttpAuth(string $value, string $expected): void
  {
    $out = $this->runDoConfig($value);
    self::assertStringContainsString(
      'USE_HTTP_AUTH=' . $expected,
      $out,
      "use_http_auth: '$value' should set \$use_http_auth to $expected.\n"
      . "--- do_config output ---\n" . $out
    );
  }

  /** @return array<string, array{0:string,1:string}> */
  public static function useHttpAuthValues(): array
  {
    return [
      // value in settings/env => expected boolean the global should hold
      "'true' (what the wizard writes)" => ['true', 'true'],
      "'1'"                             => ['1', 'true'],
      "'false'"                         => ['false', 'false'],
      "'0'"                             => ['0', 'false'],
    ];
  }

  /**
   * Run do_config(true) with WEBCALENDAR_USE_HTTP_AUTH=$value in an isolated
   * subprocess (config.php defines functions; keep the PHPUnit process clean).
   * callingFromInstall=true so the empty temp database does not redirect to
   * the wizard, letting do_config() return after the $use_http_auth
   * assignment. CWD is the includes dir for config.php's relative include.
   */
  private function runDoConfig(string $value): string
  {
    $db = sys_get_temp_dir() . '/wc-httpauth-' . getmypid() . '-' . uniqid() . '.db';
    $code = 'chdir(' . var_export(self::REPO_ROOT . '/includes', true) . ');'
      . 'require "translate.php"; require "config.php"; require "dbi4php.php";'
      . 'do_config(true);'
      . 'echo "USE_HTTP_AUTH=" . (empty($GLOBALS["use_http_auth"]) ? "false" : "true");';

    $env = [
      'WEBCALENDAR_USE_ENV'       => 'true',
      'WEBCALENDAR_DB_TYPE'       => 'sqlite3',
      'WEBCALENDAR_DB_DATABASE'   => $db,
      'WEBCALENDAR_USE_HTTP_AUTH' => $value,
      'PATH'                      => getenv('PATH') ?: '/usr/bin:/bin',
    ];

    $cmd = escapeshellarg(PHP_BINARY)
      . ' -d error_reporting=E_ALL -d display_errors=stderr'
      . ' -r ' . escapeshellarg($code);

    $desc = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $desc, $pipes, self::REPO_ROOT, $env);
    self::assertIsResource($proc, 'Could not launch PHP for do_config()');
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    if (is_file($db)) {
      @unlink($db);
    }
    return strip_tags((string) $out . (string) $err);
  }

  /**
   * Bug 2 -- structural. _initValidate() is not reachable without a full
   * request, so assert on source: a session_start() call must sit inside the
   * use_http_auth catch-all branch, between its comment and the
   * $PHP_AUTH_USER check, so the CSRF form key in $_SESSION persists.
   */
  public function testInitValidateStartsSessionForHttpAuth(): void
  {
    $src = (string) file_get_contents(
      self::REPO_ROOT . '/includes/classes/WebCalendar.php');

    self::assertMatchesRegularExpression(
      '/Catch-all for getting the username.*?session_start\s*\(\s*\).*?'
      . 'empty\s*\(\s*\$PHP_AUTH_USER/s',
      $src,
      'The use_http_auth branch of _initValidate() must start a PHP session '
      . 'so the CSRF form key in $_SESSION survives across requests (#829).'
    );
  }
}
