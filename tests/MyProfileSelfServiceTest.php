<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Issue #829 -- the non-admin "My Profile" page was broken under two
 * independent access-control defects. Both are fixed here.
 *
 *   Bug 3 (users_ajax.php): the `userlist` action rejected every
 *   non-administrator outright (ajax_send_error + exit). The My Profile menu
 *   item points at user_mgmt.php, whose load_users() fires `action=userlist`,
 *   so a non-admin's own profile never loaded. A non-administrator must now
 *   receive their OWN entry (and only that), while a user administrator still
 *   receives the full directory.
 *
 *   Bug 4 (includes/access.php): with UAC enabled, user_mgmt.php was mapped to
 *   ACCESS_USER_MANAGEMENT, whose default for a non-admin is 'N', so
 *   access_can_view_page() blocked a self-service user before the page could
 *   show their profile -- even one granted ACCESS_ACCOUNT_INFO. user_mgmt.php
 *   is a dual-use, self-gating page, so it now lives in $page_lookup_ex (like
 *   edit_template.php and register.php) and the page decides its own mode.
 */
final class MyProfileSelfServiceTest extends TestCase
{
  private const REPO_ROOT = __DIR__ . '/..';

  // ---- Bug 4: behavioral --------------------------------------------------

  /**
   * With UAC on, access_can_view_page('user_mgmt.php') must return true via
   * the $page_lookup_ex early-return -- i.e. without loading the user's
   * function bits from the database. Before the fix it fell through to the
   * ACCESS_USER_MANAGEMENT lookup and the DB-backed default, blocking a
   * non-admin self-service user.
   */
  public function testUserMgmtIsViewableAsASelfGatingPage(): void
  {
    $db = sys_get_temp_dir() . '/wc-myprof-' . getmypid() . '-' . uniqid() . '.db';
    // Require ONLY access.php: if the page-view check still needed the user's
    // function bits it would call dbi_execute() (undefined here) and fatal, so
    // reaching "VIEWABLE" proves the self-gating early-return is in effect.
    $code = 'chdir(' . var_export(self::REPO_ROOT . '/includes', true) . ');'
      . 'require "access.php";'
      . '$GLOBALS["UAC_ENABLED"] = "Y";'
      . 'echo "RESULT=" . (access_can_view_page("user_mgmt.php", "someuser")'
      . ' ? "VIEWABLE" : "BLOCKED");';

    $out = $this->runPhp($code, $db);
    self::assertStringContainsString('RESULT=VIEWABLE', $out,
      "A self-service user must be able to view user_mgmt.php under UAC.\n"
      . "--- output ---\n" . $out);
  }

  private function runPhp(string $code, string $db): string
  {
    $cmd = escapeshellarg(PHP_BINARY)
      . ' -d error_reporting=E_ALL -d display_errors=stderr'
      . ' -r ' . escapeshellarg($code);
    $desc = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $desc, $pipes, self::REPO_ROOT);
    self::assertIsResource($proc, 'Could not launch PHP');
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

  public function testUserMgmtIsRegisteredAsADualUsePage(): void
  {
    $src = (string) file_get_contents(self::REPO_ROOT . '/includes/access.php');
    self::assertMatchesRegularExpression(
      "/page_lookup_ex'?\]?\s*=\s*\[[\s\S]*?'user_mgmt\.php'\s*=>\s*1[\s\S]*?\];/",
      $src,
      'user_mgmt.php must be listed in $page_lookup_ex so its own internal '
      . 'checks, not the page-view gate, decide what a user may do (#829).');
  }

  // ---- Bug 3: source-structure (procedural endpoint) ----------------------

  /**
   * The userlist action must no longer reject non-managers outright, and must
   * restrict a non-manager to their own login.
   */
  public function testUserlistReturnsOnlyOwnEntryToNonManagers(): void
  {
    $block = $this->userlistBlock();

    // Non-managers are no longer turned away before any data is built.
    self::assertStringNotContainsString('ajax_send_error($notAuthStr);', $block,
      'the userlist action must not reject non-managers outright -- they get '
      . 'their own entry instead (#829).');

    // And they are filtered to their own login.
    self::assertMatchesRegularExpression(
      '/\$canManage\s*=\s*users_ajax_can_manage_users\(\)/',
      $block,
      'the userlist action must branch on manage rights, not deny.');
    self::assertMatchesRegularExpression(
      '/!\s*\$canManage\s*&&\s*\$user\[.cal_login.\]\s*!=\s*\$login[\s\S]{0,40}continue/',
      $block,
      'a non-manager must only ever receive their own entry (#829).');
  }

  /**
   * Isolate the `userlist` action body (from its dispatch test to the next
   * action) so the assertions cannot accidentally match another action.
   */
  private function userlistBlock(): string
  {
    $src = (string) file_get_contents(self::REPO_ROOT . '/users_ajax.php');
    if (!preg_match(
      "/if\s*\(\s*\\\$action\s*==\s*'userlist'\s*\)\s*\{[\s\S]*?"
      . "\}\s*else\s+if\s*\(\s*\\\$action\s*==\s*'save'/",
      $src, $m)) {
      self::fail('Could not locate the userlist action in users_ajax.php');
    }
    return $m[0];
  }
}
