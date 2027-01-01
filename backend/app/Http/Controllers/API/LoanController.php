<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\RenewLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LoanController extends Controller
{
    private const RELATIONS = ['member', 'copy.book', 'processedBy'];

    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Loan::class);

        $query = Loan::query()
            ->with(self::RELATIONS)
            ->when($request->filled('member_id'), fn ($query) => $query->where('member_id', $request->integer('member_id')))
            ->when($request->filled('copy_id'), fn ($query) => $query->where('copy_id', $request->integer('copy_id')))
            ->when($request->string('status')->toString() === 'active', fn ($query) => $query->active())
            ->when($request->string('status')->toString() === 'returned', fn ($query) => $query->whereNotNull('return_date'))
            ->when($request->string('status')->toString() === 'overdue', fn ($query) => $query->overdue())
            ->orderByDesc('issue_date')
            ->orderByDesc('loan_id');

        return LoanResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $loan = $this->loans->borrow($request->validated(), $request->user());

        return LoanResource::make($loan->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function show(Loan $loan): LoanResource
    {
        $this->authorize('view', $loan);

        return LoanResource::make($loan->load(self::RELATIONS));
    }

    public function update(UpdateLoanRequest $request, Loan $loan): LoanResource
    {
        return LoanResource::make($this->loans->update($loan, $request->validated())->load(self::RELATIONS));
    }

    public function destroy(Loan $loan): Response
    {
        $this->authorize('delete', $loan);

        $this->loans->delete($loan);

        return response()->noContent();
    }

    public function returnLoan(Loan $loan): LoanResource
    {
        $this->authorize('return', $loan);

        return LoanResource::make($this->loans->returnLoan($loan)->load(self::RELATIONS));
    }

    public function renew(RenewLoanRequest $request, Loan $loan): LoanResource
    {
        $days = $request->integer('days', 14);

        return LoanResource::make($this->loans->renew($loan, $days)->load(self::RELATIONS));
    }
}
