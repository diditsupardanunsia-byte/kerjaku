<?php

namespace App\Livewire\Admin;

use App\Livewire\Traits\AttendanceDetailTrait;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Component;
use Livewire\WithPagination;

class AttendanceComponent extends Component
{
    use AttendanceDetailTrait;
    use WithPagination, InteractsWithBanner;

    # filter
    public $startDate;
    public $endDate;
    public ?string $division = null;
    public ?string $jobTitle = null;
    public ?string $search = null;

    public function mount()
    {
        $this->startDate = now()->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
    }

    public function updating($key): void
    {
        if ($key === 'search' || $key === 'division' || $key === 'jobTitle' || $key === 'startDate' || $key === 'endDate') {
            $this->resetPage();
        }
    }

    public function deleteAttendance($id)
    {
        $attendance = Attendance::find($id);
        
        if (!$attendance) {
            $this->dangerBanner(__('Attendance record not found.'));
            return;
        }

        // Authorization check (similar to Controller)
        $user = auth()->user();
        if (!$user->isAdmin && !$user->isSuperadmin) {
            $this->dangerBanner(__('Unauthorized action.'));
            return;
        }

        // Clear cache before deleting (to get user/date info)
        Attendance::clearUserAttendanceCache($attendance->user, Carbon::parse($attendance->date));

        // Also clear the range cache for this user in the admin panel
        $adminStart = Carbon::parse($this->startDate);
        $adminEnd = Carbon::parse($this->endDate);
        // Correct order just like in render
        if ($adminStart->gt($adminEnd)) { $temp = $adminStart; $adminStart = $adminEnd; $adminEnd = $temp; }
        
        $rangeCacheKey = "attendance-{$attendance->user_id}-{$adminStart->format('Ymd')}-{$adminEnd->format('Ymd')}";
        Cache::forget($rangeCacheKey);

        // Delete physical files if any
        if ($attendance->attachment) {
            $attachments = json_decode($attendance->attachment, true);
            if (is_array($attachments)) {
                foreach ($attachments as $path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
                }
            } else {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($attendance->attachment);
                \Illuminate\Support\Facades\Storage::disk('local')->delete($attendance->attachment);
            }
        }

        $attendance->delete();

        if ($this->showDetail && ($this->currentAttendance['id'] ?? null) == $id) {
            $this->closeDetail();
        }

        $this->banner(__('Attendance record deleted successfully.'));
    }

    public function render()
    {
        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);
        
        // Validation: Prevent inverted range
        if ($start->gt($end)) {
            $temp = $start;
            $start = $end;
            $end = $temp;
        }
        
        $dates = $start->range($end)->toArray();

        $employees = User::where('group', 'user')
            ->managedBy(auth()->user())
            ->when($this->search, function (Builder $q) {
                return $q->where(function ($subQ) {
                    $subQ->where('name', 'like', '%' . $this->search . '%')
                         ->orWhere('nip', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->division, fn(Builder $q) => $q->where('division_id', $this->division))
            ->when($this->jobTitle, fn(Builder $q) => $q->where('job_title_id', $this->jobTitle))
            ->with(['division', 'jobTitle'])
            ->paginate(20)->through(function (User $user) use ($start, $end) {
                $attendances = Attendance::where('user_id', $user->id)
                    ->whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                    ->get(['id', 'status', 'date', 'latitude_in', 'longitude_in', 'attachment', 'note', 'time_in', 'time_out', 'shift_id']);

                $attendancesArray = $attendances->map(
                    function (Attendance $v) {
                        $v->setAttribute('coordinates', $v->lat_lng);
                        $v->setAttribute('lat', $v->latitude_in);
                        $v->setAttribute('lng', $v->longitude_in);
                        if ($v->attachment) {
                            $v->setAttribute('attachment', $v->attachment_url);
                        }
                        if ($v->shift) {
                            $v->setAttribute('shift', $v->shift->name);
                        }
                        return $v->getAttributes();
                    }
                )->toArray();

                $user->setRelation('attendances', Attendance::hydrate($attendancesArray));
                return $user;
            });

        return view('livewire.admin.attendance', ['employees' => $employees, 'dates' => $dates]);
    }
}
