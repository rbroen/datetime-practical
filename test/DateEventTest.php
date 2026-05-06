<?php declare(strict_types=1);

namespace DateTimePractical\Test;

use DateInterval;
use DateTimeImmutable;
use DateTimePractical\DateEvent;
use DateTimePractical\DateEventInterface;
use PHPUnit\Framework\TestCase;

class DateEventTest extends TestCase
{
    /**
     * @throws \Exception
     */
    public function testImplementsInterface(): void
    {
        $event = new DateEvent(new DateTimeImmutable('2024-01-01'), new DateTimeImmutable('2024-12-31'));
        $this->assertInstanceOf(DateEventInterface::class, $event);
    }

    /**
     * @throws \Exception
     */
    public function testConstructorWithDateTimeInterfaceEnd(): void
    {
        $start = new DateTimeImmutable('2024-03-01 08:00:00');
        $end   = new DateTimeImmutable('2024-03-15 17:00:00');

        $event = new DateEvent($start, $end);

        $this->assertEquals($start, $event->getStartDate());
        $this->assertEquals($end, $event->getEndDate());
    }

    /**
     * @throws \Exception
     */
    public function testConstructorWithDateIntervalEnd(): void
    {
        $start    = new DateTimeImmutable('2024-01-01 00:00:00');
        $interval = new DateInterval('P1M'); // 1 month

        $event = new DateEvent($start, $interval);

        $this->assertEquals($start, $event->getStartDate());
        $this->assertEquals(new DateTimeImmutable('2024-02-01 00:00:00'), $event->getEndDate());
    }

    /**
     * @throws \Exception
     */
    public function testConstructorWithStringEnd(): void
    {
        $start = new DateTimeImmutable('2024-01-01 00:00:00');

        $event = new DateEvent($start, 'P1Y'); // 1 year

        $this->assertEquals($start, $event->getStartDate());
        $this->assertEquals(new DateTimeImmutable('2025-01-01 00:00:00'), $event->getEndDate());
    }

    public function testConstructorWithInvalidStringThrows(): void
    {
        $this->expectException(\Exception::class);
        new DateEvent(new DateTimeImmutable('2024-01-01'), 'not-an-interval');
    }

    /**
     * @throws \Exception
     */
    public function testGetStartDateReturnsImmutable(): void
    {
        $start = new DateTimeImmutable('2024-06-01');
        $event = new DateEvent($start, new DateTimeImmutable('2024-06-30'));

        $this->assertInstanceOf(DateTimeImmutable::class, $event->getStartDate());
    }

    /**
     * @throws \Exception
     */
    public function testGetEndDateReturnsImmutable(): void
    {
        $event = new DateEvent(new DateTimeImmutable('2024-06-01'), new DateTimeImmutable('2024-06-30'));

        $this->assertInstanceOf(DateTimeImmutable::class, $event->getEndDate());
    }

    /**
     * @throws \Exception
     */
    public function testGetDateInterval(): void
    {
        $start = new DateTimeImmutable('2024-01-01');
        $end   = new DateTimeImmutable('2024-01-11');

        $event    = new DateEvent($start, $end);
        $interval = $event->getDateInterval();

        $this->assertInstanceOf(DateInterval::class, $interval);
        $this->assertSame(10, $interval->days);
    }

    /**
     * @throws \Exception
     */
    public function testGetDateIntervalIsAbsolute(): void
    {
        $start = new DateTimeImmutable('2024-01-10');
        $end   = new DateTimeImmutable('2024-01-01');

        $event    = new DateEvent($start, $end);
        $interval = $event->getDateInterval();

        $this->assertInstanceOf(DateInterval::class, $interval);
        $this->assertSame(0, $interval->invert);
    }

    /**
     * @throws \Exception
     */
    public function testGetDateIntervalFullDayNormalisesToMidnight(): void
    {
        // With fullDay=true the diff is calculated from midnight to midnight,
        // ignoring any time components on start/end.
        $start = new DateTimeImmutable('2024-01-01 09:00:00');
        $end   = new DateTimeImmutable('2024-01-11 17:00:00');

        $event    = new DateEvent($start, $end, true);
        $interval = $event->getDateInterval();

        $this->assertInstanceOf(DateInterval::class, $interval);
        $this->assertSame(10, $interval->days);
        $this->assertSame(0, $interval->h);
    }

    /**
     * @throws \Exception
     */
    public function testGetLastFullDay(): void
    {
        $start = new DateTimeImmutable('2024-01-01');
        $end   = new DateTimeImmutable('2024-01-08');

        $event = new DateEvent($start, $end);

        $this->assertSame('2024-01-07 23:59:59', $event->getLastFullDay()->format('Y-m-d H:i:s'));
    }

    /**
     * @throws \Exception
     */
    public function testToString(): void
    {
        $start = new DateTimeImmutable('2024-03-05 09:00:00');
        $end   = new DateTimeImmutable('2024-03-05 17:30:00');

        $event = new DateEvent($start, $end);

        $this->assertSame('2024-03-05 09:00:00 - 2024-03-05 17:30:00', (string) $event);
    }

    public function testToStringFullDay(): void
    {
        // FullDay events show an inclusive date range (end is shifted back one day).
        $start = new DateTimeImmutable('2024-01-01');
        $end   = new DateTimeImmutable('2024-01-08'); // exclusive end

        $event = new DateEvent($start, $end, true);

        $this->assertSame('2024-01-01 - 2024-01-07', (string) $event);
    }

    /**
     * @throws \Exception
     */
    public function testGetYearEventWithExplicitYear(): void
    {
        $event = DateEvent::getYearEvent(2023);

        $this->assertSame('2023', $event->getStartDate()->format('Y'));
        $this->assertSame('01', $event->getStartDate()->format('m'));
        $this->assertSame('01', $event->getStartDate()->format('d'));

        $this->assertSame('2024', $event->getEndDate()->format('Y'));
        $this->assertSame('01', $event->getEndDate()->format('m'));
        $this->assertSame('01', $event->getEndDate()->format('d'));
    }

    /**
     * @throws \Exception
     */
    public function testGetYearEventSpansFullYear(): void
    {
        $event    = DateEvent::getYearEvent(2024);
        $interval = $event->getDateInterval();

        // 2024 is a leap year: 366 days
        $this->assertInstanceOf(DateInterval::class, $interval);
        $this->assertSame(366, $interval->days);
    }

    /**
     * @throws \Exception
     */
    public function testGetYearEventWithNullUsesCurrentYear(): void
    {
        $currentYear = (int) (new DateTimeImmutable('now'))->format('Y');

        $event = DateEvent::getYearEvent();

        $this->assertSame((string) $currentYear, $event->getStartDate()->format('Y'));
        $this->assertSame((string) ($currentYear + 1), $event->getEndDate()->format('Y'));
    }

    /**
     * @throws \Exception
     */
    public function testStartAndEndAreCopiedFromMutableInput(): void
    {
        $start = new \DateTime('2024-01-01');
        $end   = new \DateTime('2024-06-01');

        $event = new DateEvent($start, $end);

        $this->assertInstanceOf(DateTimeImmutable::class, $event->getStartDate());
        $this->assertInstanceOf(DateTimeImmutable::class, $event->getEndDate());
    }

    /**
     * @throws \Exception
     */
    public function testConstructorFullDayFlag(): void
    {
        $start = new DateTimeImmutable('2024-01-01');
        $end   = new DateTimeImmutable('2024-01-08');

        $fullDayEvent    = new DateEvent($start, $end, true);
        $nonFullDayEvent = new DateEvent($start, $end, false);

        // fullDay affects __toString format
        $this->assertStringNotContainsString(':', (string) $fullDayEvent);
        $this->assertStringContainsString(':', (string) $nonFullDayEvent);
    }

    /**
     * @throws \Exception
     */
    public function testSetFullDay(): void
    {
        $event = new DateEvent(new DateTimeImmutable('2024-01-01'), new DateTimeImmutable('2024-01-08'));

        $event->setFullDay(true);

        $this->assertSame('2024-01-01 - 2024-01-07', (string) $event);
    }

    /**
     * @throws \Exception
     */
    public function testIsFullDayActsAsSetter(): void
    {
        $event = new DateEvent(new DateTimeImmutable('2024-01-01'), new DateTimeImmutable('2024-01-08'));

        $event->isFullDay(true);

        $this->assertSame('2024-01-01 - 2024-01-07', (string) $event);
    }

    /**
     * @throws \Exception
     */
    public function testIntervalStringVariants(): void
    {
        $start = new DateTimeImmutable('2024-01-01 00:00:00');

        $cases = [
            ['P1D',  '2024-01-02 00:00:00'],
            ['P7D',  '2024-01-08 00:00:00'],
            ['PT1H', '2024-01-01 01:00:00'],
            ['P1M',  '2024-02-01 00:00:00'],
        ];

        foreach ($cases as [$intervalSpec, $expectedEnd]) {
            $event = new DateEvent($start, $intervalSpec);
            $this->assertSame(
                $expectedEnd,
                $event->getEndDate()->format('Y-m-d H:i:s'),
                "Failed for interval $intervalSpec"
            );
        }
    }
}
