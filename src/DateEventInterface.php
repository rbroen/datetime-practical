<?php declare(strict_types=1);

namespace DateTimePractical;

use DateInterval;
use DateTimeInterface;

/**
 * This interface resembles the DatePeriod class, but always has one recurrence.
 *
 * This interface can be used for Event entities.
 */
interface DateEventInterface
{
    public function getStartDate(): DateTimeInterface;

    public function getEndDate(): DateTimeInterface;

    public function getDateInterval(): DateInterval|false;
}
