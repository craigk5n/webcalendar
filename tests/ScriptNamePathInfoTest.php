<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/formvars.php';

/**
 * Security decisions must key on the script that runs, not on
 * basename(PHP_SELF): PATH_INFO makes /del_entry.php/login.php look like
 * login.php, which skipped the CSRF token check on every endpoint.
 */
final class ScriptNamePathInfoTest extends TestCase
{
  private array $server;

  protected function setUp(): void
  {
    $this->server = $_SERVER;
  }

  protected function tearDown(): void
  {
    $_SERVER = $this->server;
  }

  private static function source(string $file): string
  {
    return (string) file_get_contents(__DIR__ . '/../' . $file);
  }

  public function test_path_info_does_not_change_script_name(): void
  {
    $_SERVER['SCRIPT_FILENAME'] = '/var/www/html/del_entry.php';
    $_SERVER['SCRIPT_NAME'] = '/del_entry.php';
    $_SERVER['PHP_SELF'] = '/del_entry.php/login.php';
    $_SERVER['PATH_INFO'] = '/login.php';
    $this->assertSame('del_entry.php', webcal_script_name());
  }

  public function test_script_name_used_without_script_filename(): void
  {
    $_SERVER['SCRIPT_FILENAME'] = '';
    $_SERVER['SCRIPT_NAME'] = '/admin_handler.php';
    $_SERVER['PHP_SELF'] = '/admin_handler.php/register.php';
    $this->assertSame('admin_handler.php', webcal_script_name());
  }

  public function test_php_self_fallback_strips_path_info(): void
  {
    $_SERVER['SCRIPT_FILENAME'] = '';
    $_SERVER['SCRIPT_NAME'] = '';
    $_SERVER['PHP_SELF'] = '/del_entry.php/search_handler.php';
    $_SERVER['PATH_INFO'] = '/search_handler.php';
    $this->assertSame('del_entry.php', webcal_script_name());
  }

  public function test_csrf_gate_does_not_use_php_self(): void
  {
    $src = self::source('includes/formvars.php');
    $gate = substr($src, strpos($src, 'function preventHacking ('));
    $gate = substr($gate, 0, strpos($gate, 'if (empty($instr))'));
    $this->assertStringContainsString('$script = webcal_script_name();', $gate);
    $this->assertStringNotContainsString('$_SERVER[\'PHP_SELF\']', $gate);
    $this->assertStringContainsString('hash_equals(', $gate);
  }

  public function test_access_check_does_not_use_php_self(): void
  {
    $src = self::source('includes/access.php');
    $fn = substr($src, strpos($src, 'function access_can_view_page('));
    $fn = substr($fn, 0, strpos($fn, "\n}\n"));
    $this->assertStringContainsString('webcal_script_name()', $fn);
    $this->assertStringNotContainsString('$page = $PHP_SELF', $fn);
  }

  public function test_login_page_checks_do_not_use_php_self(): void
  {
    $src = self::source('includes/classes/WebCalendar.php');
    $this->assertDoesNotMatchRegularExpression(
      '/strstr\s*\(\s*\$PHP_SELF\s*,\s*[\'"]login\.php/', $src);
  }
}
