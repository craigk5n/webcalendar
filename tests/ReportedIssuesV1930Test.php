<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../wizard/WizardState.php';

/**
 * Guards for three issues reported against v1.9.30: settings.php injection
 * through the headless installer, a predictable self-registration password,
 * and remote calendars created with REMOTES_ENABLED off.
 */
final class ReportedIssuesV1930Test extends TestCase
{
  private static function source(string $file): string
  {
    return (string) file_get_contents(__DIR__ . '/../' . $file);
  }

  public function test_render_settings_file_writes_safe_values(): void
  {
    $out = WizardState::renderSettingsFile(
      ['db_type' => 'sqlite3', 'db_host' => null, 'readonly' => false],
      'header');
    $this->assertSame("<?php\n/* header\ndb_type: sqlite3\nreadonly: false\n"
      . "# end settings.php */\n?>\n", $out);
  }

  /**
   * @dataProvider unsafeValues
   */
  public function test_render_settings_file_refuses_breakout(string $value): void
  {
    $this->expectException(InvalidArgumentException::class);
    WizardState::renderSettingsFile(['install_password_hint' => $value], 'h');
  }

  public static function unsafeValues(): array
  {
    return [
      'comment close' => ['x*/ system($_GET["c"]); /*'],
      'php close' => ['x ?> <?php echo 1;'],
      'newline' => ["x\nuser_inc: evil.php"],
    ];
  }

  public function test_both_installers_use_the_checked_renderer(): void
  {
    foreach (['wizard/index.php', 'wizard/headless.php'] as $file) {
      $this->assertStringContainsString('WizardState::renderSettingsFile(',
        self::source($file), $file);
    }
    // headless.php renders before the database steps, so a bad value stops
    // the install before anything is created.
    $headless = self::source('wizard/headless.php');
    $render = strpos($headless, '$settingsContent = generateSettingsContent(');
    $this->assertNotFalse($render);
    $this->assertLessThan(strpos($headless, 'Step 2:'), $render);
  }

  public function test_registration_password_uses_csprng(): void
  {
    $src = self::source('register.php');
    $this->assertStringContainsString('random_int(', $src);
    $this->assertDoesNotMatchRegularExpression('/\b(?:mt_)?s?rand\s*\(/', $src);
  }

  public function test_edit_remotes_handler_requires_remotes_enabled(): void
  {
    $src = self::source('edit_remotes_handler.php');
    $gate = strpos($src, "\$REMOTES_ENABLED != 'Y'");
    $this->assertNotFalse($gate);
    $this->assertLessThan(strpos($src, 'dbi_execute'), $gate);
    $this->assertLessThan(strpos($src, 'dbi_execute'),
      strpos($src, 'strip_tags ( (string) $nfirstname )'));
  }
}
