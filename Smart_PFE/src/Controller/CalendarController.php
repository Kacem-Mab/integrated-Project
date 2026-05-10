<?php

namespace App\Controller;

use CalendarBundle\CalendarEvents;
use CalendarBundle\Event\CalendarEvent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Calendar Controller
 * 
 * Manages the calendar view for meetings using the CalendarBundle.
 * The actual event loading is handled by MeetingCalendarProvider.
 */
class CalendarController extends AbstractController
{
    #[Route('/calendar', name: 'calendar_index')]
    public function index(EventDispatcherInterface $dispatcher): Response
    {
        // Create calendar event with date range
        $start = new \DateTime('first day of this month');
        $end = new \DateTime('last day of next month');
        
        $calendar = new CalendarEvent($start, $end, []);

        // Dispatch event to load meetings
        $dispatcher->dispatch($calendar, CalendarEvents::SET_DATA);

        // Get events from calendar
        $events = $calendar->getEvents();

        return $this->render('calendar/index_bundle.html.twig', [
            'events' => $events,
        ]);
    }
}
