<?php

namespace App\Domain\Reservations\Services;

use App\Domain\Reservations\Models\Booking;

class CalendarIcsService
{
    public function generateForBooking(Booking $booking): string
    {
        $dtStart = $booking->check_in_date->format('Ymd').'T150000';
        $dtEnd = $booking->check_out_date->format('Ymd').'T120000';
        $now = now('UTC')->format('Ymd\THis\Z');
        $roomName = $booking->bookingRooms->first()?->roomType?->name ?? 'Luxury Suite';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Maison Aurelia//Hotel Reservations//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:{$booking->uuid}@maisonaurelia.com",
            "DTSTAMP:{$now}",
            "DTSTART:{$dtStart}",
            "DTEND:{$dtEnd}",
            "SUMMARY:Maison Aurelia Stay — {$roomName} ({$booking->reference})",
            "DESCRIPTION:Reservation Reference {$booking->reference} for {$booking->guest->full_name}. Check-in from 15:00\\, check-out by 12:00.",
            'LOCATION:Maison Aurelia\\, 14 Bourdillon Crescent\\, Ikoyi\\, Lagos',
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }
}
