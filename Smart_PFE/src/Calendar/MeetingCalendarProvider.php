<?php

namespace App\Calendar;

use App\Repository\MeetingRepository;
use CalendarBundle\CalendarEvents;
use CalendarBundle\Entity\Event;
use CalendarBundle\Event\CalendarEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Meeting Calendar Provider
 * 
 * This class provides meeting events to the FullCalendar bundle.
 * It subscribes to the CalendarEvents::SET_DATA event and populates
 * the calendar with meetings from the database.
 */
class MeetingCalendarProvider implements EventSubscriberInterface
{
    public function __construct(
        private MeetingRepository $meetingRepository,
        private UrlGeneratorInterface $router
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CalendarEvents::SET_DATA => 'onCalendarSetData',
        ];
    }

    public function onCalendarSetData(CalendarEvent $calendar): void
    {
        $start = $calendar->getStart();
        $end = $calendar->getEnd();

        // Fetch meetings within the date range
        $meetings = $this->meetingRepository->findByDateRange($start, $end);

        foreach ($meetings as $meeting) {
            // Create calendar event
            $calendarEvent = $this->createCalendarEvent($meeting);
            $calendar->addEvent($calendarEvent);
        }
    }

    private function createCalendarEvent($meeting): Event
    {
        // Create title
        $title = $meeting->getMeetingType() ? $meeting->getMeetingType()->value : 'Meeting';
        if ($meeting->getProject()) {
            $title .= ' - ' . $meeting->getProject()->getTitle();
        }

        // Calculate end time
        $startDate = $meeting->getScheduledDate();
        $endDate = (clone $startDate)->modify('+' . ($meeting->getDuration() ?? 60) . ' minutes');

        // Create event
        $event = new Event(
            $title,
            $startDate,
            $endDate
        );

        // Get first participant as organizer (if exists)
        $participants = $meeting->getParticipants();
        $organizerName = 'Unknown';
        if ($participants->count() > 0) {
            $organizerName = $participants->first()->getName();
        }

        // Set event properties including custom data
        $event->setOptions([
            'backgroundColor' => '#3788d8',
            'borderColor' => '#3788d8',
            'textColor' => '#ffffff',
            'url' => $this->router->generate('meeting_show', ['id' => $meeting->getId()]),
            // Custom data for tooltips (stored in options)
            'location' => $meeting->getLocation() ?? 'No location',
            'duration' => $meeting->getDuration() ?? 60,
            'status' => $meeting->getStatus() ? $meeting->getStatus()->value : 'UNKNOWN',
            'organizer' => $organizerName,
            'participantCount' => $participants->count(),
            'agenda' => $meeting->getAgenda() ?? 'No agenda',
        ]);

        return $event;
    }
}
