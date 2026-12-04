<form method="GET" action="{{ $filterUrl }}" class="row g-2 align-items-end mb-3">
    <div class="col-md">
        <label for="q" class="form-label">Tên bài tập</label>
        <input type="search" id="q" name="q" class="form-control" maxlength="150" value="{{ $search }}" placeholder="Ví dụ: Hít đất">
    </div>

    <div class="col-md">
        <label for="muscle_group_id" class="form-label">Nhóm cơ</label>
        <select id="muscle_group_id" name="muscle_group_id" class="form-select">
            <option value="">Tất cả nhóm cơ</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}" @selected($muscleGroupId == $group->id)>{{ $group->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md">
        <label for="difficulty" class="form-label">Độ khó</label>
        <select id="difficulty" name="difficulty" class="form-select">
            <option value="">Tất cả độ khó</option>
            @foreach ($difficulties as $value => $label)
                <option value="{{ $value }}" @selected($difficulty === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-auto">
        <button type="submit" class="btn btn-ft-primary">Tìm</button>
        <a href="{{ $filterUrl }}" class="btn btn-ft-outline">Bỏ lọc</a>
    </div>
</form>