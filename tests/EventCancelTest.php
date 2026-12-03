<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Event cancellation (Option A): an event-level cal_canceled flag on
 * webcal_entry, separate from the per-participant webcal_entry_user.cal_status.
 *
 * A canceled event keeps its participants at status 'A'/'W', so every existing
 * "cal_status IN ('A','W')" filter still returns it -- it stays visible, struck
 * through, rather than being hidden like a deleted ('D') or rejected ('R') row.
 * The admin setting SHOW_CANCELED_EVENTS can hide them everywhere instead.
 *
 * These tests drive query_events() against a temporary SQLite database to lock
 * down three properties:
 *   1. a canceled event is still returned, and Event::isCanceled() reports it;
 *   2. an uncanceled event reports false;
 *   3. SHOW_CANCELED_EVENTS = 'N' drops canceled events from the results.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class EventCancelTest extends TestCase
{
  private const ROOT = __DIR__ . '/..';

  private string $dbFile;

  protected function setUp(): void
  {
    $this->dbFile = tempnam(sys_get_temp_dir(), 'wc_cancel_');

    $GLOBALS['db_type'] = 'sqlite3';
    $GLOBALS['db_persistent'] = false;

    require_once self::ROOT . '/includes/dbi4php.php';
    require_once self::ROOT . '/includes/functions.php';
    require_once self::ROOT . '/includes/classes/Event.php';

    dbi_connect('', '', '', $this->dbFile, false);

    dbi_execute('CREATE TABLE webcal_entry (
      cal_id INT NOT NULL, cal_ext_for_id INT, cal_create_by VARCHAR(25),
      cal_date INT, cal_time INT, cal_mod_date INT, cal_mod_time INT,
      cal_duration INT, cal_due_date INT, cal_due_time INT, cal_priority INT,
      cal_type CHAR(1) DEFAULT \'E\', cal_access CHAR(1) DEFAULT \'P\',
      cal_canceled CHAR(1) DEFAULT \'N\', cal_name VARCHAR(80),
      cal_location VARCHAR(100), cal_url VARCHAR(255), cal_description TEXT,
      PRIMARY KEY ( cal_id ) )');
    dbi_execute('CREATE TABLE webcal_entry_user (
      cal_id INT, cal_login VARCHAR(25), cal_status CHAR(1) DEFAULT \'A\',
      cal_percent INT DEFAULT 0 )');
    dbi_execute('CREATE TABLE webcal_entry_categories (
      cal_id INT, cat_id INT, cat_order INT, cat_owner VARCHAR(25) )');
    dbi_execute('CREATE TABLE webcal_categories (
      cat_id INT, cat_name VARCHAR(80), cat_owner VARCHAR(25) )');

    // Two timed events for the same user: one normal, one canceled. Both keep
    // participant status 'A'.
    $this->addEvent(1, 'Staff meeting', 'N');
    $this->addEvent(2, 'Canceled offsite', 'Y');

    // Globals query_events() reads.
    $GLOBALS['login'] = 'testuser';
    $GLOBALS['layers'] = [];
    $GLOBALS['PUBLIC_ACCESS_DEFAULT_VISIBLE'] = 'N';
    $GLOBALS['OVERRIDE_PUBLIC'] = 'N';
    $GLOBALS['OVERRIDE_PUBLIC_TEXT'] = '';
    $GLOBALS['jumpdate'] = 20250101;
    $GLOBALS['thismonth'] = 1;
    $GLOBALS['thisyear'] = 2025;
    $GLOBALS['max_until'] = 20251231;
    $GLOBALS['result'] = [];
  }

  protected function tearDown(): void
  {
    if (isset($GLOBALS['sqlite3_c']) && $GLOBALS['sqlite3_c'] instanceof SQLite3) {
      @$GLOBALS['sqlite3_c']->close();
    }
    if (!empty($this->dbFile) && file_exists($this->dbFile)) {
      @unlink($this->dbFile);
    }
  }

  private function addEvent(int $id, string $name, string $canceled): void
  {
    dbi_execute('INSERT INTO webcal_entry
      ( cal_id, cal_create_by, cal_date, cal_time, cal_mod_date, cal_mod_time,
        cal_duration, cal_priority, cal_type, cal_access, cal_canceled,
        cal_name, cal_description )
      VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? )',
      [$id, 'testuser', 20250115, 130000, 20250101, 0, 60, 5, 'E', 'P',
       $canceled, $name, '']);
    dbi_execute('INSERT INTO webcal_entry_user
      ( cal_id, cal_login, cal_status, cal_percent ) VALUES ( ?, ?, ?, ? )',
      [$id, 'testuser', 'A', 0]);
  }

  /** @return array<int,Event> map of cal_id => Event */
  private function runQuery(string $showCanceled): array
  {
    $GLOBALS['SHOW_CANCELED_EVENTS'] = $showCanceled;
    $events = query_events('testuser', false, '');
    $byId = [];
    foreach ($events as $e) {
      $byId[(int) $e->getID()] = $e;
    }
    return $byId;
  }

  public function testCanceledEventStaysVisibleAndIsFlagged(): void
  {
    $events = $this->runQuery('Y');

    $this->assertArrayHasKey(1, $events, 'normal event should be returned');
    $this->assertArrayHasKey(2, $events, 'canceled event should still be returned');
    $this->assertFalse($events[1]->isCanceled(), 'event 1 is not canceled');
    $this->assertTrue($events[2]->isCanceled(), 'event 2 is canceled');
  }

  public function testCanceledEventHiddenWhenSettingOff(): void
  {
    $events = $this->runQuery('N');

    $this->assertArrayHasKey(1, $events, 'normal event still returned');
    $this->assertArrayNotHasKey(2, $events,
      'canceled event hidden when SHOW_CANCELED_EVENTS = N');
  }
}
