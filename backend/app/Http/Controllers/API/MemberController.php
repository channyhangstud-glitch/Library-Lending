<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class MemberController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Member::class);

        $query = Member::query()
            ->withCount('activeLoans')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($query) => $query->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('membership_number', 'like', $search));
            })
            ->when($request->has('active'), fn ($query) => $query->where('is_active', $request->boolean('active')))
            ->orderBy('name')
            ->orderBy('id');

        return MemberResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreMemberRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['membership_number'] ??= 'MEM-'.Str::upper(Str::random(8));

        $member = Member::create($data);

        return MemberResource::make($member->loadCount('activeLoans'))->response()->setStatusCode(201);
    }

    public function show(Member $member): MemberResource
    {
        $this->authorize('view', $member);

        return MemberResource::make($member->loadCount('activeLoans'));
    }

    public function update(UpdateMemberRequest $request, Member $member): MemberResource
    {
        $member->update($request->validated());

        return MemberResource::make($member->loadCount('activeLoans'));
    }

    public function destroy(Member $member): Response
    {
        $this->authorize('delete', $member);

        if ($member->activeLoans()->exists()) {
            throw new ConflictException('Cannot delete a member with active loans.');
        }

        $member->delete();

        return response()->noContent();
    }
}
