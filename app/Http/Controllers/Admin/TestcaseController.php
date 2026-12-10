<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use App\Services\TestcaseCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TestcaseController extends Controller
{
    public function index(Problem $problem)
    {
        return Inertia::render('Admin/Problems/Testcases', [
            'problem' => $problem->only('id', 'name'),
            'testcases' => $problem->testcases()->orderBy('id')->paginate(25),
            'totals' => [
                'all' => $problem->testcases()->count(),
                'samples' => $problem->testcases()->where('is_trivial', true)->count(),
            ],
        ]);
    }

    public function import(Request $request, Problem $problem)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
            'mode' => 'required|in:replace,append',
        ]);

        $result = TestcaseCsv::parse($request->file('file')->getRealPath());

        if ($result['errors']) {
            return back()->withErrors(['file' => array_slice($result['errors'], 0, 15)]);
        }

        DB::transaction(function () use ($problem, $result, $request) {
            if ($request->input('mode') === 'replace') {
                $problem->testcases()->delete();
            }
            foreach (array_chunk($result['rows'], 200) as $chunk) {
                $problem->testcases()->createMany($chunk);
            }
        });

        return back()->with('success', count($result['rows']) . ' test case(s) imported.');
    }

    public function export(Problem $problem)
    {
        return response(TestcaseCsv::export($problem->testcases()->orderBy('id')->cursor()), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="testcases-problem-' . $problem->id . '.csv"',
        ]);
    }

    public function template()
    {
        return response(TestcaseCsv::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="testcases-template.csv"',
        ]);
    }

    public function destroy(Problem $problem, int $testcase)
    {
        $problem->testcases()->whereKey($testcase)->delete();
        return back()->with('success', 'Test case deleted.');
    }
}
