<?php

/**
 * Bikram Sambat (B.S.) Nepali Calendar & Devanagari Date Formatter.
 */
class NepaliDate
{
    public const MONTHS_NP = [
        1 => 'बैशाख',
        2 => 'जेठ',
        3 => 'असार',
        4 => 'साउन',
        5 => 'भदौ',
        6 => 'असोज',
        7 => 'कार्तिक',
        8 => 'मंसिर',
        9 => 'पुस',
        10 => 'माघ',
        11 => 'फागुन',
        12 => 'चैत',
    ];

    public const WEEKDAYS_NP = [
        0 => 'आइतबार',
        1 => 'सोमबार',
        2 => 'मंगलबार',
        3 => 'बुधबार',
        4 => 'बिहिबार',
        5 => 'शुक्रबार',
        6 => 'शनिबार',
    ];

    private const DEVANAGARI_DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    /**
     * Verified BS year anchors: [ad_start_date, [12 month day counts (Baisakh..Chaitra)]]
     */
    private const YEAR_DATA = [
        2075 => ['2018-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2076 => ['2019-04-14', [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30]],
        2077 => ['2020-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]],
        2078 => ['2021-04-14', [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30]],
        2079 => ['2022-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2080 => ['2023-04-14', [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30]],
        2081 => ['2024-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31]],
        2082 => ['2025-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2083 => ['2026-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2084 => ['2027-04-14', [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30]],
        2085 => ['2028-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]],
        2086 => ['2029-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2087 => ['2030-04-14', [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30]],
        2088 => ['2031-04-14', [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30]],
        2089 => ['2032-04-13', [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30]],
        2090 => ['2033-04-14', [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30]],
    ];

    private const FALLBACK_MONTH_DAYS = [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30];

    public static function toDevanagariDigits(string|int $value): string
    {
        return str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], self::DEVANAGARI_DIGITS, (string)$value);
    }

    public static function getYearDays(int $bsYear): array
    {
        return self::YEAR_DATA[$bsYear][1] ?? self::FALLBACK_MONTH_DAYS;
    }

    /**
     * Parse an AD timestamp/string into a DateTimeImmutable in Asia/Kathmandu timezone.
     */
    private static function parseAdDateTime(string|int|null $adDate): ?DateTimeImmutable
    {
        $tz = new DateTimeZone('Asia/Kathmandu');
        try {
            if ($adDate === null || $adDate === '') {
                return new DateTimeImmutable('now', $tz);
            }
            if (is_int($adDate) || ctype_digit((string)$adDate)) {
                return (new DateTimeImmutable('@' . (int)$adDate))->setTimezone($tz);
            }
            return new DateTimeImmutable((string)$adDate, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Convert a Gregorian (AD) date into Bikram Sambat (BS) components.
     */
    public static function adToBs(string|int|null $adDate = null): ?array
    {
        $dt = self::parseAdDateTime($adDate);
        if (!$dt) {
            return null;
        }

        $targetDay = $dt->setTime(0, 0, 0);
        $tz = $targetDay->getTimezone();

        // Find matching BS year anchor
        $bsYear = null;
        $daysOffset = 0;
        $years = array_keys(self::YEAR_DATA);

        for ($i = count($years) - 1; $i >= 0; $i--) {
            $yr = $years[$i];
            $startDt = new DateTimeImmutable(self::YEAR_DATA[$yr][0], $tz);
            if ($targetDay >= $startDt) {
                $bsYear = $yr;
                $daysOffset = (int)$startDt->diff($targetDay)->days;
                break;
            }
        }

        // Handle dates prior to 2075 BS (2018-04-14) smoothly via offset stepping
        if ($bsYear === null) {
            $firstYr = $years[0];
            $cursor = new DateTimeImmutable(self::YEAR_DATA[$firstYr][0], $tz);
            $bsYear = $firstYr;
            while ($targetDay < $cursor && $bsYear > 1970) {
                $bsYear--;
                $yrDays = array_sum(self::getYearDays($bsYear));
                $cursor = $cursor->modify("-{$yrDays} days");
            }
            $daysOffset = max(0, (int)$cursor->diff($targetDay)->days);
        }

        $monthDays = self::getYearDays($bsYear);
        $bsMonth = 1;
        while ($daysOffset >= $monthDays[$bsMonth - 1]) {
            $daysOffset -= $monthDays[$bsMonth - 1];
            $bsMonth++;
            if ($bsMonth > 12) {
                $bsYear++;
                $bsMonth = 1;
                $monthDays = self::getYearDays($bsYear);
            }
        }

        $bsDay = $daysOffset + 1;
        $weekdayIdx = (int)$dt->format('w');

        return [
            'year' => $bsYear,
            'month' => $bsMonth,
            'day' => $bsDay,
            'year_np' => self::toDevanagariDigits($bsYear),
            'month_name' => self::MONTHS_NP[$bsMonth] ?? '',
            'day_np' => self::toDevanagariDigits($bsDay),
            'weekday' => self::WEEKDAYS_NP[$weekdayIdx] ?? '',
            'weekday_index' => $weekdayIdx,
            'time_hm' => $dt->format('H:i'),
            'time_hm_np' => self::toDevanagariDigits($dt->format('H:i')),
        ];
    }

    /**
     * Convert Bikram Sambat (BS) Y-M-D to Gregorian (AD) Y-m-d string.
     */
    public static function bsToAd(int $bsYear, int $bsMonth, int $bsDay): ?string
    {
        if ($bsMonth < 1 || $bsMonth > 12 || $bsDay < 1 || $bsDay > 32) {
            return null;
        }

        $tz = new DateTimeZone('Asia/Kathmandu');
        $years = array_keys(self::YEAR_DATA);
        $firstYr = $years[0];

        if (isset(self::YEAR_DATA[$bsYear])) {
            $startDt = new DateTimeImmutable(self::YEAR_DATA[$bsYear][0], $tz);
        } elseif ($bsYear < $firstYr) {
            $startDt = new DateTimeImmutable(self::YEAR_DATA[$firstYr][0], $tz);
            for ($y = $firstYr - 1; $y >= $bsYear; $y--) {
                $yrDays = array_sum(self::getYearDays($y));
                $startDt = $startDt->modify("-{$yrDays} days");
            }
        } else {
            $lastYr = $years[count($years) - 1];
            $startDt = new DateTimeImmutable(self::YEAR_DATA[$lastYr][0], $tz);
            for ($y = $lastYr; $y < $bsYear; $y++) {
                $yrDays = array_sum(self::getYearDays($y));
                $startDt = $startDt->modify("+{$yrDays} days");
            }
        }

        $monthDays = self::getYearDays($bsYear);
        $offset = 0;
        for ($m = 1; $m < $bsMonth; $m++) {
            $offset += $monthDays[$m - 1];
        }
        $offset += min($bsDay, $monthDays[$bsMonth - 1]) - 1;

        return $startDt->modify("+{$offset} days")->format('Y-m-d');
    }

    /**
     * Format an AD date into Nepali Devanagari BS text (e.g. "२०८३ मंसिर २८").
     */
    public static function format(string|int|null $adDate, bool $withWeekday = false, bool $withTime = false): string
    {
        if ($adDate === null || $adDate === '') {
            return '';
        }

        $bs = self::adToBs($adDate);
        if (!$bs) {
            return '';
        }

        $text = "{$bs['year_np']} {$bs['month_name']} {$bs['day_np']}";
        if ($withWeekday && $bs['weekday'] !== '') {
            $text = "{$bs['weekday']}, {$text}";
        }
        if ($withTime) {
            $text .= " • {$bs['time_hm_np']}";
        }
        return $text;
    }

    /**
     * Get current live Nepali BS date string.
     */
    public static function currentBsDate(bool $withWeekday = true): string
    {
        return self::format(time(), $withWeekday, false);
    }

    /**
     * Return BS calendar metadata JSON for frontend/admin JS consumers.
     */
    public static function toJsConfig(): array
    {
        return [
            'months' => array_values(self::MONTHS_NP),
            'weekdays' => array_values(self::WEEKDAYS_NP),
            'years' => self::YEAR_DATA,
            'fallbackMonthDays' => self::FALLBACK_MONTH_DAYS,
        ];
    }
}
