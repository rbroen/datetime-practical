<?php declare(strict_types=1);

namespace DateTimePractical;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;

use function is_string;
use function sprintf;
use function var_export;

class DateEvent implements DateEventInterface
{
    protected DateTimeImmutable $start;

    protected DateTimeImmutable $end;

    protected bool $fullDay = false;

    /**
     * @throws Exception
     */
    public function __construct(DateTimeInterface $start, DateTimeInterface|DateInterval|string $end, $fullDay = false)
    {
        $this->start = DateTimeImmutable::createFromInterface($start);
        if ($end instanceof DateTimeInterface) {
            $this->end = DateTimeImmutable::createFromInterface($end);
        } elseif ($end instanceof DateInterval) {
            $interval = $end;
            $this->end = $this->start->add($interval);
        } elseif (is_string($end)) {
            $interval = new DateInterval($end);
            $this->end = $this->start->add($interval);
        } else {
            throw new Exception('Invalid end date: ' . var_export($end, true));
        }
        $this->fullDay = $fullDay;
    }

    /**
     * @throws Exception
     */
    public static function getYearEvent(int $year = null): DateEvent
    {
        $year = is_numeric($year) ? (int) $year : (int) (new DateTimeImmutable('now'))->format('Y');
        return new DateEvent(\DateTimeImmutable::createFromFormat('Y-m-d', $year . '-01-01'), \DateTimeImmutable::createFromFormat('Y-m-d', ($year + 1) . '-01-01'), true);
    }

    public function getStartDate(): DateTimeImmutable
    {
        return $this->start;
    }

    public function getEndDate(): DateTimeImmutable
    {
        return $this->end;
    }

    public function getLastFullDay(): DateTimeImmutable
    {
        return $this->end->modify('midnight')->modify('-1 seconds');
    }

    public function getDateInterval(): DateInterval|false
    {
        if ($this->fullDay) {
            return $this->start->modify('midnight')->diff($this->end->modify('midnight'), true);
        }
        return $this->start->diff($this->end, true);
    }

    public function isFullDay(bool $fullDay): void {
        $this->fullDay = $fullDay;
    }

    public function setFullDay(bool $fullDay): void {
        $this->fullDay = $fullDay;
    }

    public function __toString(): string
    {
        if ($this->fullDay) {
            return sprintf('%s - %s', $this->start->format('Y-m-d'), $this->end->modify('yesterday')->format('Y-m-d'));
        }
        return sprintf('%s - %s', $this->start->format('Y-m-d H:i:s'), $this->end->format('Y-m-d H:i:s'));
    }
}
