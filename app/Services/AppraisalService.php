<?php

namespace App\Services;

use App\Models\Appraisal;
use App\Models\Attendance;
use App\Models\KpiTemplate;
use App\Models\AppraisalEvaluation;
use App\Models\User;
use App\Models\Schedule;
use App\Models\Holiday;
use Illuminate\Support\Carbon;

class AppraisalService
{
    /**
     * Calculate attendance score for a user.
     * Logic: Starts at 100. 
     * - Alpha (Missing attendance on workday): -10 points
     * - Late: -5 points
     * - Excused/Sick: -2 points
     */
    public function calculateAttendanceScore(User $user, int $month, int $year): int
    {
        // 1. Get all workdays for the user in this month/year
        // A workday is when a record exists in Schedule AND is_off is FALSE
        $workdays = Schedule::where('user_id', $user->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->where('is_off', false)
            ->pluck('date')
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'));

        // 2. Fetch existing attendance records
        $attendances = Attendance::where('user_id', $user->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get()
            ->keyBy(fn($a) => Carbon::parse($a->date)->format('Y-m-d'));

        $score = 100;
        $processedDates = [];

        // 3. Subtract for scheduled workdays
        foreach ($workdays as $date) {
            // Skip if it's a holiday
            if (Holiday::isHoliday($date)) continue;

            $att = $attendances->get($date);
            
            if (!$att) {
                // Implicit Alpha (No record on workday)
                $score -= 10;
            } else {
                if (in_array($att->status, ['absent', 'alpha'])) {
                    $score -= 10;
                } elseif ($att->status === 'late') {
                    $score -= 5;
                } elseif (in_array($att->status, ['excused', 'sick'])) {
                    $score -= 2;
                }
            }
            $processedDates[] = $date;
        }

        // 4. Check for any explicit 'absent'/'alpha' records on dates NOT in the schedule 
        // (Just in case some Alphas are manually logged on non-scheduled days)
        foreach ($attendances as $date => $att) {
            if (in_array($date, $processedDates)) continue;
            
            if (in_array($att->status, ['absent', 'alpha'])) {
                $score -= 10;
            }
        }

        return max(0, min(100, $score));
    }

    /**
     * Set/Update attendance score on an existing appraisal
     */
    public function syncAttendanceScore(Appraisal $appraisal): Appraisal
    {
        if ($appraisal->status !== 'completed') {
            $newScore = $this->calculateAttendanceScore($appraisal->user, $appraisal->period_month, $appraisal->period_year);
            $appraisal->update(['attendance_score' => $newScore]);
        }
        return $appraisal;
    }

    /**
     * Initialize Draft Appraisal for Employee's self assessment
     */
    public function initAppraisal(User $user, int $month, int $year): Appraisal
    {
        $appraisal = Appraisal::where([
            'user_id' => $user->id,
            'period_month' => $month,
            'period_year' => $year,
        ])->first();

        if ($appraisal) {
            return $this->syncAttendanceScore($appraisal);
        }

        $appraisal = Appraisal::create([
            'user_id' => $user->id,
            'period_month' => $month,
            'period_year' => $year,
            'status' => 'self_assessment',
            'attendance_score' => $this->calculateAttendanceScore($user, $month, $year),
        ]);

        $activeKpis = KpiTemplate::where('is_active', true)->get();
        foreach ($activeKpis as $kpi) {
            AppraisalEvaluation::create([
                'appraisal_id' => $appraisal->id,
                'kpi_template_id' => $kpi->id,
            ]);
        }

        return $appraisal;
    }

    /**
     * Finalize Appraisal after Manager Reviews and 1 on 1
     */
    public function finalizeAppraisal(
        Appraisal $appraisal, 
        array $managerScores, 
        array $evalComments, 
        array $evidenceDescriptions,
        ?string $managerNotes, 
        ?string $employeeNotes,
        ?string $developmentRecommendations,
        string $status, 
        ?string $meetingDate = null, 
        ?string $meetingLink = null
    ): Appraisal {

        // Step 1: Persist all evaluation data
        foreach ($appraisal->evaluations as $eval) {
            $rawScore = $managerScores[$eval->id] ?? '';
            $score = $rawScore === '' ? null : (float)$rawScore;
            
            $comment = $evalComments[$eval->id] ?? null;
            
            // PROTECTION: Only update evidence if manager actually changed it, 
            // OR if it was empty. If staff filled it and manager didn't touch it, keep staff version.
            $newEvidence = $evidenceDescriptions[$eval->id] ?? null;
            $evidenceToSave = ($newEvidence !== '' && !is_null($newEvidence)) ? $newEvidence : $eval->evidence_description;

            $eval->update([
                'manager_score' => $score,
                'comments' => $comment,
                'evidence_description' => $evidenceToSave
            ]);
        }

        // Step 2: Group-aware weighted calculation
        $appraisal->load('evaluations.kpiTemplate.kpiGroup');
        
        $groupBuckets = [];
        foreach ($appraisal->evaluations as $eval) {
            $groupId = $eval->kpiTemplate->kpi_group_id ?? 'ungrouped';
            $groupBuckets[$groupId][] = $eval;
        }

        $totalGroupWeight = 0;
        $weightedGroupScore = 0;

        foreach ($groupBuckets as $groupId => $evals) {
            $group = ($groupId !== 'ungrouped') ? \App\Models\KpiGroup::find($groupId) : null;
            $groupWeight = $group ? $group->weight : 100;

            $childTotalWeight = 0;
            $childWeightedScore = 0;

            foreach ($evals as $eval) {
                $score = $eval->manager_score;
                $templateWeight = $eval->kpiTemplate->weight;
                $childTotalWeight += $templateWeight;
                $childWeightedScore += (($score ?? 0) * ($templateWeight / 100));
            }

            if ($childTotalWeight > 0) {
                $normalizedGroupScore = $childWeightedScore / ($childTotalWeight / 100);
            } else {
                $normalizedGroupScore = 0;
            }

            $totalGroupWeight += $groupWeight;
            $weightedGroupScore += ($normalizedGroupScore * ($groupWeight / 100));
        }

        if ($totalGroupWeight > 0) {
            $overallKpiScore5 = $weightedGroupScore / ($totalGroupWeight / 100);
        } else {
            $overallKpiScore5 = 0;
        }

        $overallKpiScore100 = $overallKpiScore5 * 20;

        // Step 3: Final score
        $attendanceWeightPercent = (float) \App\Models\Setting::getValue('appraisal.attendance_weight', 30);
        $attendanceWeight = $attendanceWeightPercent / 100;
        $kpiWeight = 1.0 - $attendanceWeight;

        if (count($groupBuckets) == 0) {
            $finalScore = $appraisal->attendance_score;
        } else {
            $finalScore = ($appraisal->attendance_score * $attendanceWeight) + ($overallKpiScore100 * $kpiWeight);
        }

        $appraisal->update([
            'evaluator_id' => auth()->id(),
            'status' => $status,
            'subjective_score' => round($overallKpiScore100, 2),
            'final_score' => round($finalScore, 2),
            'notes' => $managerNotes,
            'employee_notes' => $employeeNotes,
            'development_recommendation' => $developmentRecommendations,
            'meeting_date' => $meetingDate,
            'meeting_link' => $meetingLink,
        ]);

        return $appraisal;
    }

    public function getAppraisalsForUsers(array $userIds, int $month, int $year)
    {
        return Appraisal::whereIn('user_id', $userIds)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->get()
            ->keyBy('user_id');
    }
}
