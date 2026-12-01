<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\EvaluationGrade;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EvaluationExportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReportData($request);

        if ($request->ajax()) {
            return response()->json([
                'table_html' => view('backend.evaluation_export._table', $data)->render(),
            ]);
        }

        return view('backend.evaluation_export.index', $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildReportData($request);
        $rows = $data['rows'];
        $parentCriteria = $data['parentCriteria'];
        $selectedMonth = $data['selectedMonth'];
        $selectedYear = $data['selectedYear'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Xuất đánh giá');

        $headers = ['STT', 'MNV', 'Tên NV', 'Phòng Ban'];
        foreach ($parentCriteria as $criterion) {
            $headers[] = $criterion->name;
        }
        $headers = array_merge($headers, [
            'Tổng điểm',
            'Xếp loại QL',
            'Xếp loại HR',
            'Quản lý cmt',
            'Hrm cmt',
            'Tháng',
            'Năm',
        ]);

        foreach ($headers as $idx => $heading) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col . '1', $heading);
        }

        $totalCols = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);

        $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFF3F6F9'],
            ],
        ]);

        $criteriaStartIndex = 5;
        $criteriaCount = $parentCriteria->count();

        $rowNum = 2;
        foreach ($rows as $index => $row) {
            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValueExplicit('B' . $rowNum, (string) $row['employee_code'], DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $rowNum, $row['employee_name']);
            $sheet->setCellValue('D' . $rowNum, $row['department_name']);

            foreach ($parentCriteria as $cIdx => $criterion) {
                $col = Coordinate::stringFromColumnIndex($criteriaStartIndex + $cIdx);
                $score = $row['criteria_scores'][$criterion->id] ?? null;
                if ($score !== null) {
                    $sheet->setCellValue($col . $rowNum, (float) $score);
                }
            }

            $tailStart = $criteriaStartIndex + $criteriaCount;
            $totalCol = Coordinate::stringFromColumnIndex($tailStart);
            $mgrGradeCol = Coordinate::stringFromColumnIndex($tailStart + 1);
            $hrGradeCol = Coordinate::stringFromColumnIndex($tailStart + 2);
            $mgrNoteCol = Coordinate::stringFromColumnIndex($tailStart + 3);
            $hrNoteCol = Coordinate::stringFromColumnIndex($tailStart + 4);
            $monthCol = Coordinate::stringFromColumnIndex($tailStart + 5);
            $yearCol = Coordinate::stringFromColumnIndex($tailStart + 6);

            $sheet->setCellValue($totalCol . $rowNum, (float) $row['total_score']);
            $sheet->setCellValue($mgrGradeCol . $rowNum, $row['manager_grade_name']);
            $sheet->setCellValue($hrGradeCol . $rowNum, $row['hr_grade_name']);
            $sheet->setCellValue($mgrNoteCol . $rowNum, $row['manager_note']);
            $sheet->setCellValue($hrNoteCol . $rowNum, $row['hr_note']);
            $sheet->setCellValue($monthCol . $rowNum, (int) $row['month']);
            $sheet->setCellValue($yearCol . $rowNum, (int) $row['year']);

            $sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($mgrGradeCol . $rowNum . ':' . $hrGradeCol . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($monthCol . $rowNum . ':' . $yearCol . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        $lastRow = max(1, $rowNum - 1);
        $sheet->getStyle('A1:' . $lastCol . $lastRow)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setARGB('FFDEE2E6');

        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(16);
        $sheet->getColumnDimension('C')->setWidth(24);
        $sheet->getColumnDimension('D')->setWidth(22);
        for ($i = 0; $i < $criteriaCount; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($criteriaStartIndex + $i))->setWidth(22);
        }
        $tailStart = $criteriaStartIndex + $criteriaCount;
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart))->setWidth(12);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart + 1))->setWidth(12);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart + 2))->setWidth(12);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart + 3))->setWidth(24);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart + 4))->setWidth(24);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart + 5))->setWidth(9);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($tailStart + 6))->setWidth(9);

        $sheet->freezePane('E2');

        $monthSuffix = ($selectedMonth !== 'all' && $selectedMonth !== '') ? 'T' . $selectedMonth : 'tat-ca-thang';
        $yearSuffix = ($selectedYear !== 'all' && $selectedYear !== '') ? $selectedYear : 'tat-ca-nam';
        $filename = "xuat-danh-gia-{$monthSuffix}-{$yearSuffix}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildReportData(Request $request): array
    {
        $selectedMonth = $request->has('month') ? $request->input('month') : (int) date('n');
        $selectedYear = $request->has('year') ? $request->input('year') : (int) date('Y');
        $selectedStatus = $request->input('status', 'all');
        $departmentId = $request->input('department_id');
        $q = trim((string) $request->input('q', ''));

        $parentCriteria = EvaluationCriterion::whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $query = Evaluation::with([
            'employee.department',
            'grade',
            'details.criterion',
        ]);

        if ($selectedMonth !== 'all' && $selectedMonth !== '' && $selectedMonth !== null) {
            $query->where('month', (int) $selectedMonth);
        }

        if ($selectedYear !== 'all' && $selectedYear !== '' && $selectedYear !== null) {
            $query->where('year', (int) $selectedYear);
        }

        if ($selectedStatus === 'all' || $selectedStatus === '') {
            $query->whereIn('status', ['submitted', 'manager_reviewed', 'hr_approved']);
        } elseif ($selectedStatus === 'manager_reviewed') {
            $query->where(function ($sub) {
                $sub->where('status', 'manager_reviewed')
                    ->orWhere(function ($qHr) {
                        $qHr->where('status', 'hr_approved')
                            ->where(function ($qMgr) {
                                $qMgr->where('manager_total_score', '>', 0)
                                    ->orWhereHas('details', function ($qd) {
                                        $qd->where('manager_score', '>', 0);
                                    });
                            });
                    });
            });
        } else {
            $query->where('status', $selectedStatus);
        }

        if (!empty($departmentId)) {
            $query->whereHas('employee', function ($sub) use ($departmentId) {
                $sub->where('department_id', $departmentId);
            });
        }

        if ($q !== '') {
            $query->whereHas('employee', function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('employee_code', 'like', "%{$q}%");
            });
        }

        $evaluations = $query->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        $rows = [];
        foreach ($evaluations as $eval) {
            $employee = $eval->employee;
            $evalType = $eval->evaluation_type ?: ($employee?->evaluation_type ?? 'office');

            $grouped = [];
            foreach ($eval->details as $detail) {
                $criterion = $detail->criterion;
                if (!$criterion) {
                    continue;
                }
                $parentId = $criterion->parent_id ?: $criterion->id;

                if ($selectedStatus === 'manager_reviewed') {
                    $selected = (bool) $detail->is_manager_selected;
                    $score = (float) $detail->manager_score;
                } elseif ($eval->status === 'hr_approved') {
                    $selected = (bool) $detail->is_hr_selected;
                    $score = (float) $detail->hr_score;
                } elseif ($eval->status === 'manager_reviewed') {
                    $selected = (bool) $detail->is_manager_selected;
                    $score = (float) $detail->manager_score;
                } else {
                    $selected = (bool) $detail->is_self_selected;
                    $score = (float) $detail->self_score;
                }

                if (!isset($grouped[$parentId])) {
                    $grouped[$parentId] = ['has_selected' => false, 'score' => 0.0];
                }
                if ($selected) {
                    $grouped[$parentId]['has_selected'] = true;
                    $grouped[$parentId]['score'] += $score;
                }
            }

            $criteriaScores = [];
            foreach ($parentCriteria as $parent) {
                $applies = $parent->appliesTo($evalType);
                if ($applies && !empty($grouped[$parent->id]['has_selected'])) {
                    $criteriaScores[$parent->id] = $grouped[$parent->id]['score'];
                } else {
                    $criteriaScores[$parent->id] = null;
                }
            }

            if ($selectedStatus === 'manager_reviewed') {
                $totalScore = (float) ($eval->manager_total_score ?: $eval->details->sum('manager_score'));
            } elseif ($eval->status === 'hr_approved') {
                $totalScore = (float) ($eval->final_score ?? 0);
            } elseif ($eval->status === 'manager_reviewed') {
                $totalScore = (float) ($eval->manager_total_score ?? 0);
            } else {
                $totalScore = (float) ($eval->self_total_score ?? 0);
            }

            $managerScore = (float) ($eval->manager_total_score ?: $eval->details->sum('manager_score'));
            $managerGradeName = ($managerScore > 0 && in_array($eval->status, ['manager_reviewed', 'hr_approved'], true))
                ? (EvaluationGrade::getGradeForScore($managerScore)?->name ?? '')
                : '';

            $hrScore = (float) ($eval->final_score ?? 0);
            $hrGradeName = ($eval->status === 'hr_approved' && $hrScore > 0)
                ? ($eval->grade?->name ?? (EvaluationGrade::getGradeForScore($hrScore)?->name ?? ''))
                : '';

            $rows[] = [
                'employee_code' => $employee?->employee_code ?? '',
                'employee_name' => $employee?->name ?? '',
                'department_name' => $employee?->department?->name ?? '',
                'criteria_scores' => $criteriaScores,
                'total_score' => $totalScore,
                'manager_grade_name' => $managerGradeName,
                'hr_grade_name' => $hrGradeName,
                'manager_note' => $eval->manager_note ?? '',
                'hr_note' => $eval->hr_note ?? '',
                'month' => $eval->month,
                'year' => $eval->year,
                'status' => $eval->status,
            ];
        }

        $collator = class_exists(\Collator::class) ? new \Collator('vi_VN') : null;
        usort($rows, function ($a, $b) use ($collator) {
            if ($collator) {
                $deptCmp = $collator->compare($a['department_name'], $b['department_name']);
                if ($deptCmp !== 0) {
                    return $deptCmp;
                }
                $nameCmp = $collator->compare($a['employee_name'], $b['employee_name']);
                if ($nameCmp !== 0) {
                    return $nameCmp;
                }
            } else {
                $deptCmp = strcmp(mb_strtolower($a['department_name'], 'UTF-8'), mb_strtolower($b['department_name'], 'UTF-8'));
                if ($deptCmp !== 0) {
                    return $deptCmp;
                }
                $nameCmp = strcmp(mb_strtolower($a['employee_name'], 'UTF-8'), mb_strtolower($b['employee_name'], 'UTF-8'));
                if ($nameCmp !== 0) {
                    return $nameCmp;
                }
            }

            return [$b['year'], $b['month']] <=> [$a['year'], $a['month']];
        });

        $departments = Department::orderBy('name', 'asc')->pluck('name', 'id');

        return compact(
            'rows',
            'parentCriteria',
            'departments',
            'selectedMonth',
            'selectedYear',
            'selectedStatus',
            'departmentId',
            'q'
        );
    }
}
