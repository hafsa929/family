<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $members = User::members()
            ->withSum('contributions as expected_total', 'expected_amount')
            ->withSum('contributions as paid_total', 'paid_amount')
            ->orderBy('id')
            ->get();

        return view('members.index', compact('members'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $member = User::create($data);

            // اشتراك للعضو الجديد في كل الأشهر الموجودة
            $months = Contribution::select('month')
                ->selectRaw('MAX(expected_amount) as amount')
                ->groupBy('month')
                ->get();

            foreach ($months as $m) {
                Contribution::create([
                    'user_id' => $member->id,
                    'month' => $m->month,
                    'expected_amount' => $m->amount,
                    'paid_amount' => 0,
                    'status' => 'unpaid',
                ]);
            }
        });

        return back()->with('success', 'تمت إضافة العضو.');
    }

    public function update(Request $request, User $member)
    {
        abort_if($member->is_admin, 404);

        $member->update($this->validated($request, $member));

        return back()->with('success', 'تم حفظ بيانات العضو.');
    }

    public function statement(User $member)
    {
        abort_if($member->is_admin, 404);

        return view('members.statement', $this->statementData($member));
    }

    public function statementPdf(User $member)
    {
        abort_if($member->is_admin, 404);

        // مستند رسمي A4 يُطبع أو يُحفظ PDF من المتصفح مباشرة
        return view('reports.statement-pdf', $this->statementData($member) + ['autoPrint' => request()->boolean('print')]);
    }

    /** رابط عام موقّع يفتحه العضو من واتساب بدون تسجيل دخول */
    public function sharedStatement(User $member)
    {
        abort_if($member->is_admin, 404);

        return view('reports.statement-pdf', $this->statementData($member) + ['autoPrint' => false]);
    }

    public static function shareLink(User $member): string
    {
        return URL::temporarySignedRoute('share.statement', now()->addDays(30), ['member' => $member->id]);
    }

    private function statementData(User $member): array
    {
        $contributions = Contribution::where('user_id', $member->id)->orderBy('month')->get();

        // ما صُرف من رصيد العضو، وما وصله من أرصدة أعضاء آخرين
        $spent = Expense::where('member_id', $member->id)->orderBy('date')->orderBy('id')->get();
        $received = Expense::with('member:id,name')->where('beneficiary_user_id', $member->id)
            ->whereNotNull('member_id')->orderBy('date')->orderBy('id')->get();

        return [
            'member' => $member,
            'contributions' => $contributions,
            'transactions' => Transaction::where('user_id', $member->id)->latest()->get(),
            'expected' => $contributions->sum('expected_amount'),
            'paid' => $contributions->sum('paid_amount'),
            'spent' => $spent,
            'received' => $received,
            'balance' => round($contributions->sum('paid_amount') - $spent->sum('amount'), 2),
            'loans' => Loan::with('payments')->where('user_id', $member->id)->orderBy('issued_at')->orderBy('id')->get(),
        ];
    }

    private function validated(Request $request, ?User $member = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'digits:10', Rule::unique('users', 'phone')->ignore($member?->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'account_number' => ['nullable', 'string', 'max:50'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'iban' => ['nullable', 'string', 'max:50'],
        ], [
            'phone.unique' => 'رقم الهاتف مسجل لعضو آخر.',
            'phone.digits' => 'رقم الهاتف يجب أن يكون 10 أرقام.',
        ]);
    }
}
