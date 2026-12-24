<?php

declare(strict_types=1);

namespace Drupal\ebr_accommodation_seekda\EventSubscriber;

use Drupal\migrate_plus\Event\MigrateEvents as MigratePlusEvents;
use Drupal\migrate_plus\Event\MigratePrepareRowEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Trims the titles of rooms and packages imported from Seekda.
 *
 * Titles entered in Seekda sometimes end with a space ("Apartment "). It
 * would show up in the node title, the URL alias source, schema.org and
 * llms.txt. Done on the source row, so the migrations of existing sites
 * need no config change.
 */
class MigrationTrimTitle implements EventSubscriberInterface {

  /**
   * Source properties holding a title.
   */
  protected const TITLE_PROPERTIES = ['room_title', 'package_title'];

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      MigratePlusEvents::PREPARE_ROW => 'trimTitle',
    ];
  }

  /**
   * Trims whitespace around the title of a Seekda source row.
   */
  public function trimTitle(MigratePrepareRowEvent $event): void {
    if (!str_contains($event->getMigration()->id(), '_seekda_')) {
      return;
    }
    $row = $event->getRow();
    foreach (static::TITLE_PROPERTIES as $property) {
      $value = $row->getSourceProperty($property);
      if (!is_string($value)) {
        continue;
      }
      // Also non-breaking spaces, which trim() keeps.
      $trimmed = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $value) ?? $value;
      if ($trimmed !== $value) {
        $row->setSourceProperty($property, $trimmed);
      }
    }
  }

}
