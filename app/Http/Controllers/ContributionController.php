<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Services\ContributionService;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class ContributionController extends Controller
{
    public function __construct(private ContributionService $service)
    {
    }

    public function index(Request $request)
    {
        $months = Contribution::query()
            ->select('month')
            ->selectRaw('MAX(expected_amount) as amount')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count")
            ->selectRaw('SUM(expected_amount) as expected_sum')
            ->selectRaw('SUM(paid_amount) as paid_sum')
            ->groupBy('month')
            ->orderByDesc('month')
            ->get();

        $years = $months->map(fn ($m) => substr($m->month, 0, 4))->unique()->values();

        // بدون أي فلتر: نعرض الشهر الحالي (أو آخر شهر موجود)
        if ($request->query->count() === 0) {
            $current = Format::now()->format('Y-m');
            $request->merge(['month' => $months->contains('month', $current) ? $current : $months->first()?->month]);
        }

        $filters = [
            'search' => trim((string) $request->input('search')),
            'month' => (string) $request->input('month'),
            'year' => (string) $request->input('year'),
            'status' => (string) $request->input('status'),
            'from_month' => (string) $request->input('from_month'),
            'to_month' => (string) $request->input('to_month'),
        ];
        $range = $filters['from_month'] && $filters['to_month'] && ! $filters['month'];

        $contributions = Contribution::with('user:id,name')
            ->when($filters['month'], fn ($q, $m) => $q->where('month', $m))
            ->when($range, fn ($q) => $q->whereBetween('month', [$filters['from_month'], $filters['to_month']]))
            ->when(! $filters['month'] && ! $range && $filters['year'], fn ($q) => $q->where('month', 'like', $filters['year'].'-%'))
            ->when(in_array($filters['status'], ['paid', 'partial', 'unpaid']), fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['search'], fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")))
            ->orderByDesc('month')
            ->orderBy('user_id')
            ->get();

        // إجمالي المتبقي على كل عضو (لنافذة الدفع)
        $due = Contribution::selectRaw('user_id, SUM(expected_amount - paid_amount) as due')
            ->groupBy('user_id')
            ->pluck('due', 'user_id');

        // الأشهر غير المسددة لكل عضو (لاختيار الأشهر في نافذة الدفع)
        $thisMonth = Format::now()->format('Y-m');
        $openMonths = Contribution::whereIn('status', ['unpaid', 'partial'])
            ->orderBy('month')
            ->get(['id', 'user_id', 'month', 'expected_amount', 'paid_amount'])
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->map(fn ($c) => [
                'id' => $c->id,
                'label' => Format::month($c->month),
                'due' => round($c->expected_amount - $c->paid_amount, 2),
                'late' => $c->month < $thisMonth,
            ])->values());

        $reports = $this->reportLinks($months->pluck('month'), $years);

        // عنوان المجموع حسب نوع الفلترة (كما في النظام القديم)
        $totalTitle = match (true) {
            (bool) $filters['month'] => 'مجموع الشهر',
            $range => 'مجموع الفترة',
            (bool) $filters['year'] => 'مجموع السنة',
            default => 'المجموع الكلي',
        };

        return view('contributions.index', compact('months', 'years', 'filters', 'contributions', 'due', 'openMonths', 'reports', 'totalTitle', 'range'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'from_month' => ['required', 'date_format:Y-m'],
            'to_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:from_month'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $r = $this->service->generate($data['from_month'], $data['to_month'] ?? null, (float) $data['amount']);

        $msg = "تم: {$r['created']} اشتراك جديد، {$r['updated']} محدّث";
        if ($r['skipped']) {
            $msg .= "، و{$r['skipped']} لم يُعدّل لأن المدفوع فيه أكبر من القيمة الجديدة";
        }

        return redirect()->route('contributions', ['month' => $data['from_month']])->with('success', $msg.'.');
    }

    public function pay(Request $request, Contribution $contribution)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['nullable', 'in:cash,bank'],
            'mode' => ['nullable', 'in:auto,single,select'],
            'months' => ['required_if:mode,select', 'array'],
            'months.*' => ['integer'],
        ], [
            'months.required_if' => 'اختر شهراً واحداً على الأقل.',
        ]);

        // طريقة الدفع: توزيع تلقائي / هذا الشهر فقط / أشهر يختارها المدير
        $onlyIds = match ($data['mode'] ?? 'auto') {
            'single' => [$contribution->id],
            'select' => array_map('intval', $data['months']),
            default => null,
        };

        $paid = $this->service->pay($contribution->user_id, (float) $data['amount'], $data['payment_method'] ?? null, $onlyIds);

        return back()->with('success', 'تم تسجيل دفعة '.Format::money($paid).' د.ل.');
    }

    public function updatePayment(Request $request, Contribution $contribution)
    {
        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0', 'max:'.$contribution->expected_amount],
        ], [
            'paid_amount.max' => 'المبلغ المدفوع لا يمكن أن يكون أكبر من المبلغ المطلوب',
        ]);

        $this->service->adjust($contribution, (float) $data['paid_amount']);

        return back()->with('success', 'تم تعديل الدفع بنجاح');
    }

    public function print(string $period, string $value)
    {
        return view('reports.print', $this->reportData($period, $value) + ['autoPrint' => true]);
    }

    public function downloadPdf(string $period, string $value)
    {
        return view('reports.print', $this->reportData($period, $value) + ['autoPrint' => true]);
    }

    /** نسخة عامة موقعة للمشاركة */
    public function shared(string $period, string $value)
    {
        return view('reports.print', $this->reportData($period, $value) + ['autoPrint' => false]);
    }

    private function reportData(string $period, string $value): array
    {
        $query = Contribution::with('user:id,name')->orderBy('month')->orderBy('user_id');

        $period === 'month'
            ? $query->where('month', $value)
            : $query->where('month', 'like', $value.'-%');

        $contributions = $query->get();

        return [
            'title' => $period === 'month' ? 'اشتراكات '.Format::month($value) : 'اشتراكات سنة '.$value,
            'period' => $period,
            'value' => $value,
            'contributions' => $contributions,
            'expected' => $contributions->sum('expected_amount'),
            'paid' => $contributions->sum('paid_amount'),
        ];
    }

    private function reportLinks($months, $years): array
    {
        $make = fn ($period, $value, $label) => [
            'label' => $label,
            'print' => route('reports.print', [$period, $value]),
            'pdf' => route('reports.pdf', [$period, $value]),
            'share' => URL::temporarySignedRoute('share.report', now()->addDays(30), [$period, $value]),
        ];

        return [
            'month' => $months->map(fn ($m) => $make('month', $m, Format::month($m)))->values(),
            'year' => $years->map(fn ($y) => $make('year', $y, $y))->values(),
        ];
    }
}
