<?php

namespace App\Support;

use Carbon\CarbonInterface;

class RelativeTime
{
    public static function label(CarbonInterface $datetime): string
    {
        $local = $datetime->copy()->setTimezone('Asia/Jakarta');
        $now = now('Asia/Jakarta');
        $seconds = max(0, $local->diffInSeconds($now));

        if ($seconds < 60) {
            return 'Baru saja';
        }

        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return $minutes.' menit yang lalu';
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return $hours.' jam yang lalu';
        }

        $days = intdiv($hours, 24);
        if ($days <= 7) {
            return $days.' hari yang lalu';
        }

        return $local->year === $now->year
            ? $local->locale('id')->translatedFormat('j F')
            : $local->locale('id')->translatedFormat('j F Y');
    }

    public static function title(CarbonInterface $datetime): string
    {
        return $datetime->copy()
            ->setTimezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('l, d F Y').' · '.$datetime->copy()
            ->setTimezone('Asia/Jakarta')
            ->format('H.i').' WIB';
    }

    public static function iso8601(CarbonInterface $datetime): string
    {
        return $datetime->copy()->setTimezone('UTC')->toIso8601String();
    }
}
