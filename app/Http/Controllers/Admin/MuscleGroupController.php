<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workout\StoreMuscleGroupRequest;
use App\Http\Requests\Workout\UpdateMuscleGroupRequest;
use App\Models\MuscleGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MuscleGroupController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $search = trim($filters['q'] ?? '');
        $query = MuscleGroup::query()->withCount('exercises');

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $groups = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('admin.muscle-groups.index', ['groups' => $groups, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.muscle-groups.create');
    }

    public function store(StoreMuscleGroupRequest $request): RedirectResponse
    {
        return $this->saveGroup($request, new MuscleGroup(), 'Đã thêm nhóm cơ.');
    }

    public function edit(MuscleGroup $muscleGroup): View
    {
        return view('admin.muscle-groups.edit', ['group' => $muscleGroup]);
    }

    public function update(UpdateMuscleGroupRequest $request, MuscleGroup $muscleGroup): RedirectResponse
    {
        return $this->saveGroup($request, $muscleGroup, 'Đã cập nhật nhóm cơ.');
    }

    private function saveGroup(FormRequest $request, MuscleGroup $group, string $message): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $image = $request->file('image');

        if ($image !== null) {
            $path = $image->store('workout/muscle-groups', 'public');

            if ($path === false) {
                return back()->withInput()->withErrors(['image' => 'Không lưu được ảnh nhóm cơ. Bạn thử chọn lại ảnh nhé.']);
            }

            $data['image'] = $path;
        }

        try {
            $oldImage = DB::transaction(function () use ($group, $data) {
                if ($group->exists) {
                    $group = MuscleGroup::query()->lockForUpdate()->findOrFail($group->id);
                }

                $oldImage = $group->image;
                $group->fill($data)->save();

                return $oldImage;
            });
        } catch (\Throwable $exception) {
            if (isset($data['image'])) {
                Storage::disk('public')->delete($data['image']);
            }

            throw $exception;
        }

        if (isset($data['image']) && $oldImage && str_starts_with($oldImage, 'workout/muscle-groups/')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.muscle-groups.index')->with('success', $message);
    }

    public function destroy(MuscleGroup $muscleGroup): RedirectResponse
    {
        $result = DB::transaction(function () use ($muscleGroup) {
            $group = MuscleGroup::query()->lockForUpdate()->findOrFail($muscleGroup->id);

            if ($group->exercises()->exists()) {
                $group->update(['is_active' => false]);

                return ['message' => 'Nhóm cơ đã có bài tập nên đã được ẩn.', 'image' => null];
            }

            $image = $group->image;
            $group->delete();

            return ['message' => 'Đã xóa nhóm cơ.', 'image' => $image];
        });

        if ($result['image'] && str_starts_with($result['image'], 'workout/muscle-groups/')) {
            Storage::disk('public')->delete($result['image']);
        }

        return redirect()->route('admin.muscle-groups.index')->with('success', $result['message']);
    }
}
