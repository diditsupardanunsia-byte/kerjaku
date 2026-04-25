<?php

namespace App\Livewire;

use App\Models\Announcement;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class UpcomingEventsWidget extends Component
{
    public function render()
    {
        // 1. Active Announcements (Priority > Normal)
        $announcements = Announcement::visibleForUser(Auth::id())
            ->take(3)
            ->get();

        // 2. Upcoming Holidays (Next 14 days)
        $today = Carbon::today();
        $twoWeeksLater = $today->copy()->addDays(14);
        
        $holidays = Holiday::whereBetween('date', [$today->format('Y-m-d'), $twoWeeksLater->format('Y-m-d')])
            ->orderBy('date', 'asc')
            ->get();

        // 3. Upcoming Birthdays (Next 7 days)
        $dates = [];
        for ($i = 0; $i <= 7; $i++) {
            $dates[] = $today->copy()->addDays($i)->format('m-d');
        }
        $placeholders = implode(',', array_fill(0, count($dates), '?'));

        $birthdays = User::whereNotNull('birth_date')
            ->whereRaw("DATE_FORMAT(birth_date, '%m-%d') IN ($placeholders)", $dates)
            ->get()
            ->sortBy(function ($user) use ($today) {
                $birthday = Carbon::parse($user->birth_date)->year($today->year);
                if ($birthday->isPast() && !$birthday->isToday()) {
                    $birthday->addYear();
                }
                return $birthday->timestamp;
            })
            ->take(5);

        // Determine active tab or state
        $hasEvents = $announcements->isNotEmpty() || $holidays->isNotEmpty() || $birthdays->isNotEmpty();

        return view('livewire.upcoming-events-widget', [
            'announcements' => $announcements,
            'holidays' => $holidays,
            'birthdays' => $birthdays,
            'hasEvents' => $hasEvents,
        ]);
    }
}
